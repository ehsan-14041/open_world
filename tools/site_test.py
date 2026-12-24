"""Check a hosted Open World through its temporary test connection.

  python tools/site_test.py path/to/open-world-test.json                      free checks only
  python tools/site_test.py path/to/open-world-test.json --deep "question"    one real deep analysis (8 calls, at most 10)

The access file comes from Settings in the app. Its token is never printed. Standard library only.
"""
import argparse, json, sys, time, urllib.error, urllib.request
from urllib.parse import urljoin, urlparse

sys.stdout.reconfigure(encoding='utf-8')
class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, *a): return None          # never forward the token to another address
OPEN = urllib.request.build_opener(NoRedirect).open
failed = 0

def report(ok, label, extra=''):
    global failed
    failed += not ok
    print(('PASS  ' if ok else 'FAIL  ') + label + (f'  ({extra})' if extra else ''))

def http(url, data=None, headers=None, timeout=30):
    req = urllib.request.Request(url, data=data, headers={'User-Agent': 'open-world-site-test', **(headers or {})})
    try:
        with OPEN(req, timeout=timeout) as r: return r.status, r.read().decode('utf-8', 'replace')
    except urllib.error.HTTPError as e: return e.code, e.read().decode('utf-8', 'replace')

def rpc(method, params=None, token=None, timeout=30):
    h = {'Content-Type': 'application/json', 'Accept': 'application/json'}
    if token: h['Authorization'] = 'Bearer ' + token
    status, body = http(URL, json.dumps({'jsonrpc': '2.0', 'id': 1, 'method': method, 'params': params or {}}).encode(), h, timeout)
    try: return status, json.loads(body)
    except ValueError: return status, {'error': {'message': 'not JSON: ' + body[:160]}}

def tool(name, args=None, timeout=30):
    status, j = rpc('tools/call', {'name': name, 'arguments': args or {}}, TOKEN, timeout)
    if 'result' not in j: raise RuntimeError(f"{name}: HTTP {status} {j.get('error', {}).get('message')}")
    text = j['result']['content'][0]['text']
    if j['result'].get('isError'): raise RuntimeError(f'{name}: {text}')
    return json.loads(text)

ap = argparse.ArgumentParser()
ap.add_argument('access'); ap.add_argument('--deep', metavar='QUESTION'); ap.add_argument('--lang', default='fa', choices=['fa', 'en'])
ap.add_argument('--out', default='site_test_report.md')
a = ap.parse_args()
access = json.load(open(a.access, encoding='utf-8-sig')); URL, TOKEN = access['url'], access['token']
u = urlparse(URL); local = u.hostname in ('localhost', '127.0.0.1')
if u.scheme != 'https' and not local: sys.exit('The address is not https, so the token would travel unprotected. Open the site with https and create the file again.')

status, page = http(urljoin(URL, './')); report(status == 200 and 'living.js' in page, 'home page opens', f'HTTP {status}')
status, _ = rpc('ping'); report(status == 401, 'a request without the token is refused', f'HTTP {status}')
for f in ('config.php', 'core.php', 'living_pipeline.php'):
    status, body = http(urljoin(URL, f)); report(status in (403, 404) or (local and not body), f'{f} is blocked', f'HTTP {status}')
status, j = rpc('initialize', {'protocolVersion': '2025-11-25', 'capabilities': {}, 'clientInfo': {'name': 'site-test', 'version': '1'}}, TOKEN)
report('result' in j, 'the test connection works', '' if 'result' in j else f"HTTP {status} {j.get('error', {}).get('message')}")
if 'result' not in j: sys.exit(1)
names = [t['name'] for t in rpc('tools/list', {}, TOKEN)[1]['result']['tools']]
report('research_run' in names and 'foresight_settings' not in names, 'only test tools are available', f'{len(names)} tools')
c = tool('site_check'); print(json.dumps(c, ensure_ascii=False, indent=1))
report(all(c['extensions'].values()) and c['storage_writable'], 'PHP extensions and storage')
report(c['https'] or local, 'PHP sees https')
report(c['model_connected'], 'an AI model is connected')
d = tool('research_demo', {'lang': a.lang}); pid = d['id']
report(bool(d.get('report')), 'the demo report is created')
g = tool('research_consequences', {'project': pid}); report(bool(g.get('nodes')), 'consequences load')
f = tool('forecast_create', {'project': pid, 'statement': 'site test', 'kind': 'hypothesis'}); report(f['status'] == 'DRAFT', 'a forecast is saved')
md = tool('research_export', {'project': pid, 'format': 'markdown'}); report(len(md['content']) > 200, 'the report exports')

if a.deep:
    if not c['model_connected'] or c['test'] is None or c['test']['calls_left'] < 8: sys.exit('Deep run skipped: no model connected or not enough test calls left.')
    p = tool('research_create', {'question': a.deep, 'lang': a.lang}); t0 = time.time()
    step = lambda name, args: tool(name, args, timeout=150)
    try:
        r = step('research_run', {'project': p['id'], 'revision': p['revision'], 'mode': 'deep', 'idempotency_key': 'site-test-' + p['id']})
        for _ in range(12):
            print(f"  {time.time() - t0:5.0f}s  " + json.dumps({k: r.get(k) for k in ('progress', 'done', 'failed', 'error') if k in r}, ensure_ascii=False))
            if r.get('done') or r.get('failed'): break          # a failed stage is reported, never retried silently
            r = step('research_continue', {'project': p['id']})
    except (RuntimeError, OSError) as e: print('  stopped:', e)
    p = tool('research_get', {'project': p['id']}); job = p.get('job') or {}
    report(job.get('status') == 'done', 'deep analysis finished', f"{job.get('calls_used')} calls, {time.time() - t0:.0f}s, {job.get('error') or 'no error'}")
    if p.get('report'):
        open(a.out, 'w', encoding='utf-8').write(tool('research_export', {'project': p['id'], 'format': 'markdown'})['content']); print('Report saved to', a.out)
print('RESULT:', 'all checks passed' if not failed else f'{failed} check(s) failed'); sys.exit(bool(failed))
