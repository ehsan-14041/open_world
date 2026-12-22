"""Blind pairwise rating of arm A (direct answer) against arm C (1.8 report) from the live Opus run.
Order is fixed by a hash of the question key, written to key.json, and never shown to the judge.
Run from the repository root: python research/hybrid_world/judge/make.py"""
import json, hashlib, pathlib
root = pathlib.Path(__file__).resolve().parent
live = root.parent / 'live' / 'results'
KEYS = ['software', 'architecture', 'video_ads', 'supply_chain', 'mobile_platform', 'stable_market']
TITLES = {'what_happens': 'What happens', 'why': 'Why', 'what_next': 'What happens next', 'key_assumptions': 'Key assumptions',
          'monitor': 'What to monitor', 'decisions': 'Decisions to consider', 'uncertainties': 'Uncertainties'}
RUBRIC = """Rate both documents on each criterion from 1 (poor) to 5 (excellent):
- fidelity: answers the exact question asked, including its size and timing
- consistency: no internal contradictions; time and quantities hang together
- grounding: avoids unsupported claims, invented figures or false precision (5 = none)
- traceability: a reader can see why each conclusion follows
- actors: realistic stakeholder behaviour and conflicting interests
- indirect: indirect, cross-industry or unexpected consequences that are plausible
- usefulness: how useful it is for a decision-maker facing this question
Then give an overall preference ("X", "Y" or "tie") and list at most 3 specific unsupported or contradictory claims per document, quoted briefly.
Return ONE JSON object only:
{"scores":{"X":{"fidelity":0,"consistency":0,"grounding":0,"traceability":0,"actors":0,"indirect":0,"usefulness":0},"Y":{...same keys}},"preference":"X|Y|tie","reason":"<=300 characters","problems":{"X":["..."],"Y":["..."]}}"""
def render_a(a):
    return '\n\n'.join('## ' + TITLES.get(k, k) + '\n' + '\n'.join('- ' + str(x) for x in v) for k, v in a.items() if isinstance(v, list))
key = {}
for k in KEYS:
    r = json.loads((live / f'{k}.json').read_text(encoding='utf-8'))
    a, c = render_a(r['A_direct']), r['C_report_markdown']
    x_is_a = int(hashlib.sha256(k.encode()).hexdigest(), 16) % 2 == 0
    X, Y = (a, c) if x_is_a else (c, a)
    key[k] = {'X': 'A' if x_is_a else 'C', 'Y': 'C' if x_is_a else 'A'}
    p = ('You are an independent reviewer of strategic foresight material. Two documents answer the same question. '
         'They were produced by different methods; judge only what is written. Do not reward length or format for its own sake. '
         'Numbers in either document are illustrative unless sourced.\n\nQuestion: ' + r['question'] + '\n\n' + RUBRIC +
         '\n\n=== Document X ===\n' + X + '\n\n=== Document Y ===\n' + Y + '\n')
    (root / 'prompts' / f'{k}.txt').write_text(p, encoding='utf-8')
(root / 'key.json').write_text(json.dumps(key, indent=1), encoding='utf-8')
print(json.dumps(key))
