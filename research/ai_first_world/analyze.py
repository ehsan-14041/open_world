"""Aggregate the 1.9 study: engineering checks, blind judgements, calls and tokens, anchoring.
Offline and deterministic: reads results/, calls/ and usage.jsonl; writes results/analysis.json and prints Markdown tables.
Usage: python analyze.py [--set pilot|primary|all]
"""
import json, os, sys, glob, statistics as st
from collections import defaultdict

D = os.path.dirname(os.path.abspath(__file__))
SC = json.load(open(os.path.join(D, 'scenarios', 'scenarios.json'), encoding='utf-8'))['scenarios']
KEYS = [s['key'] for s in SC]
SPLIT = {s['key']: s['split'] for s in SC}
TARGET = ['counterforces', 'indirect_consequences', 'decision_usefulness', 'traceability']
GUARD = ['fidelity', 'contradictions', 'unsupported_claims']


def load(p):
    p = os.path.join(D, p)
    return json.load(open(p, encoding='utf-8')) if os.path.exists(p) else None


def usage():
    u = {}
    p = os.path.join(D, 'usage.jsonl')
    if os.path.exists(p):
        for line in open(p, encoding='utf-8'):
            if line.strip():
                r = json.loads(line); u[r['id']] = r
    return u


def calls():
    """Every issued prompt with its group, model and whether it was answered."""
    out = []
    for f in glob.glob(os.path.join(D, 'calls', '**', '*.prompt.txt'), recursive=True):
        cid = os.path.relpath(f, os.path.join(D, 'calls')).replace('\\', '/')[:-11]
        meta = json.load(open(f[:-11] + '.meta.json', encoding='utf-8'))
        resp = f[:-11] + '.response.txt'
        out.append({'id': cid, 'model': meta['model'], 'answered': os.path.exists(resp),
                    'prompt_chars': os.path.getsize(f), 'response_chars': os.path.getsize(resp) if os.path.exists(resp) else 0})
    return sorted(out, key=lambda x: x['id'])


def arm_of(cid):
    parts = cid.split('/')
    if parts[0] == 'anchoring': return 'anchoring'
    if parts[0] == 'judge': return 'judge'
    a = parts[1]
    if a == 'CD':
        stage = parts[2]
        return 'D' if ('critique' in stage or 'revise' in stage) else 'C'
    return {'B18': 'B', 'B': 'B'}.get(a, a)


def main():
    which = sys.argv[sys.argv.index('--set') + 1] if '--set' in sys.argv else 'all'
    keys = [k for k in KEYS if which == 'all' or (which == 'pilot' and SPLIT[k] == 'pilot') or (which == 'primary' and SPLIT[k] != 'pilot')]
    U = usage(); C = calls()
    res = {'set': which, 'scenarios': {}}

    # ---- calls and tokens per arm
    acc = defaultdict(lambda: {'calls': 0, 'answered': 0, 'tokens': 0, 'tokens_known': 0, 'ms': 0, 'prompt_chars': 0, 'response_chars': 0})
    for c in C:
        k = c['id'].split('/')[1] if c['id'].startswith(('anchoring', 'judge')) else c['id'].split('/')[0]
        if c['id'].startswith('anchoring'): k = c['id'].split('/')[2]
        if k not in keys and not c['id'].startswith('anchoring'): continue
        a = acc[arm_of(c['id'])]
        a['calls'] += 1; a['answered'] += c['answered']; a['prompt_chars'] += c['prompt_chars']; a['response_chars'] += c['response_chars']
        if c['id'] in U: a['tokens'] += U[c['id']]['tokens']; a['tokens_known'] += 1; a['ms'] += U[c['id']]['ms']
    res['calls_by_arm'] = acc
    res['calls_total_issued'] = len(C)

    # ---- per scenario
    pair_rows = []; panel = defaultdict(lambda: defaultdict(list)); ranks = defaultdict(list); eng = {}; audits = {}; words = defaultdict(dict)
    for k in keys:
        cd = load(f'results/{k}/CD.json')
        # judgements may be stored per stage (judge_pair/panel/audit.json) or together (judge_all.json)
        j = {}
        for part in ('all', 'pair', 'panel', 'audit'):
            jp = load(f'results/{k}/judge_{part}.json')
            if jp:
                for kk, vv in jp.items():
                    if vv not in (None, [], {}) or kk not in j: j[kk] = vv
        row = {'split': SPLIT[k]}
        if cd:
            row['engineering'] = cd.get('engineering'); row['corrections'] = cd.get('corrections'); row['status'] = cd.get('status')
            row['trace_C'] = cd.get('trace_C'); row['trace_D'] = cd.get('trace_D')
            row['critique'] = {'accepted': len((cd.get('critique') or {}).get('accepted', [])), 'dropped': len((cd.get('critique') or {}).get('dropped', [])),
                               'no_significant_issue': (cd.get('critique') or {}).get('no_significant_issue'), 'changed_conclusions': len(cd.get('changed_conclusions') or [])}
            row['contract'] = [{x: d[x] for x in ('direction', 'magnitude_pct', 'duration_months', 'shape')} for d in cd['contract']['drivers']] if cd.get('contract') else None
            row['horizon'] = cd['contract']['horizon_months'] if cd.get('contract') else None
            row['build_first_problems'] = cd.get('build_first_problems')
            eng[k] = row.get('engineering')
        if j:
            for p in j.get('pair', []):
                if p.get('missing') or p.get('pending') or not p.get('scores') or not p['raw']: continue
                d_, o_ = p['pair'].split('-')
                sd, so = p['scores'].get(d_) or {}, p['scores'].get(o_) or {}
                pair_rows.append({'key': k, 'split': SPLIT[k], 'pair': p['pair'], 'judge': p['judge'], 'winner': p['winner'],
                                  'diff': {c: (sd.get(c) or 0) - (so.get(c) or 0) for c in sd}})
            pn = j.get('panel') or {}
            if pn.get('scores'):
                for arm, s in pn['scores'].items():
                    if s:
                        for c, v in s.items():
                            if isinstance(v, (int, float)): panel[arm][c].append(v)
                for i, arm in enumerate(pn.get('ranking') or []): ranks[arm].append(i + 1)
            audits[k] = j.get('audit')
            for arm, s in (j.get('render_stats') or {}).items(): words[arm][k] = s
        res['scenarios'][k] = row

    # ---- pre-registered rule for H6, per comparator and judge
    rule = {}
    for comp in ['A', 'E']:
        for judge in ['sonnet', 'haiku']:
            rows = [r for r in pair_rows if r['pair'] == f'D-{comp}' and r['judge'] == judge]
            wins = sum(r['winner'] == 'D' for r in rows); losses = sum(r['winner'] == comp for r in rows); ties = sum(r['winner'] == 'tie' for r in rows)
            mean = {c: round(st.mean([r['diff'].get(c, 0) for r in rows]), 2) for c in (TARGET + GUARD)} if rows else {}
            rule[f'D_vs_{comp}_{judge}'] = {'n': len(rows), 'D_wins': wins, 'comparator_wins': losses, 'ties': ties, 'mean_diff': mean,
                                             'per_scenario': {r['key']: r['winner'] for r in rows}}
    for comp in ['A', 'E']:
        s, h = rule[f'D_vs_{comp}_sonnet'], rule[f'D_vs_{comp}_haiku']
        n = s['n']
        need = 5 if n == 7 else -(-5 * n // 7)
        c1 = s['D_wins'] >= need
        c2 = sum(s['mean_diff'].get(c, 0) >= 0.5 for c in TARGET) >= 3
        c3 = all(s['mean_diff'].get(c, 0) >= -0.5 for c in GUARD)
        c4 = h['D_wins'] >= (4 if h['n'] == 7 else -(-4 * h['n'] // 7))
        rule[f'verdict_vs_{comp}'] = {'wins_ok': c1, 'targets_ok': c2, 'no_degradation': c3, 'second_judge_ok': c4, 'promising': c1 and c2 and c3 and c4, 'n': n,
                                     'comparator_wins_or_ties_ge_4of7': (s['comparator_wins'] + s['ties']) >= (4 if n == 7 else -(-4 * n // 7))}
    res['h6'] = rule
    res['pairs'] = pair_rows
    res['panel_mean'] = {a: {c: round(st.mean(v), 2) for c, v in cs.items()} for a, cs in panel.items()}
    res['panel_rank_mean'] = {a: round(st.mean(v), 2) for a, v in ranks.items()}
    res['panel_n'] = {a: len(v) for a, v in ranks.items()}
    res['audits'] = audits
    res['render'] = words

    # ---- anchoring
    anch = {}
    for alias in ['haiku', 'opus']:
        a = load(f'results/anchoring_{alias}.json')
        if not a: continue
        per = {}; pooled = defaultdict(lambda: [0, 0])
        stats = defaultdict(lambda: defaultdict(int))
        for key, snap in a['snapshots'].items():
            per[key] = {}
            for cond in ['engine_only', 'C1', 'C2', 'C3b']:
                if cond not in snap: continue
                ds = [d for d in snap[cond]['decisions'] if d['source'] == 'ai' or cond == 'engine_only']
                ag = sum(d['agrees'] for d in snap[cond]['decisions'])
                n = len(snap[cond]['decisions'])
                per[key][cond] = {'agree': ag, 'n': n, 'waits': sum(d['is_wait'] for d in snap[cond]['decisions']),
                                  'ai_decisions': len([d for d in snap[cond]['decisions'] if d['source'] == 'ai']),
                                  'proposals': snap[cond]['proposals_added'], 'rejected': len(snap[cond]['rejected']),
                                  'new_actions': sum(d['type'] == 'propose' for d in snap[cond]['decisions']),
                                  'driver_err': snap[cond]['final_driver_error'], 'goal_dist': snap[cond]['final_goal_distance'],
                                  'reason_chars': round(st.mean([d['reason_chars'] for d in snap[cond]['decisions']]), 1) if n else 0}
                pooled[cond][0] += ag; pooled[cond][1] += n
                for f in ['waits', 'new_actions', 'rejected', 'ai_decisions']: stats[cond][f] += per[key][cond][f]
        rate = {c: round(100 * v[0] / v[1], 1) if v[1] else None for c, v in pooled.items()}
        complete = [k for k in per if 'C1' in per[k] and 'C2' in per[k]]
        c1_ge_c2 = sum(per[k]['C1']['agree'] / per[k]['C1']['n'] >= per[k]['C2']['agree'] / per[k]['C2']['n'] for k in complete)
        diff = (rate.get('C1') or 0) - (rate.get('C2') or 0)
        verdict = 'supported' if diff >= 20 and c1_ge_c2 >= 4 else ('unsupported' if abs(diff) < 10 else 'inconclusive')
        anch[alias] = {'per_snapshot': per, 'agreement_pct': rate, 'pooled_n': {c: v[1] for c, v in pooled.items()}, 'totals': stats,
                       'c1_minus_c2_pp': round(diff, 1), 'snapshots_c1_ge_c2': c1_ge_c2, 'snapshots': len(complete), 'verdict': verdict}
    res['anchoring'] = anch
    json.dump(res, open(os.path.join(D, 'results', f'analysis_{which}.json'), 'w', encoding='utf-8'), indent=1, default=dict)

    # ---- print tables
    print(f'## Set: {which} ({len(keys)} scenarios)\n')
    print('| arm | calls issued | answered | subagent tokens (known) | prompt chars | reply chars |'); print('|---|---|---|---|---|---|')
    for a, v in sorted(acc.items()): print(f"| {a} | {v['calls']} | {v['answered']} | {v['tokens']:,} ({v['tokens_known']}) | {v['prompt_chars']:,} | {v['response_chars']:,} |")
    print('\n| pairing | judge | n | D wins | other wins | ties | ' + ' | '.join(TARGET + GUARD) + ' |'); print('|' + '---|' * (6 + len(TARGET + GUARD)))
    for comp in ['A', 'E']:
        for judge in ['sonnet', 'haiku']:
            r = rule[f'D_vs_{comp}_{judge}']
            print(f"| D vs {comp} | {judge} | {r['n']} | {r['D_wins']} | {r['comparator_wins']} | {r['ties']} | " + ' | '.join(f"{r['mean_diff'].get(c, '')}" for c in TARGET + GUARD) + ' |')
    for comp in ['A', 'E']: print(f"verdict vs {comp}: {rule[f'verdict_vs_{comp}']}")
    print('\nPanel mean rank (1 best):', res['panel_rank_mean'], 'n', res['panel_n'])
    crit = ['fidelity', 'counterforces', 'indirect_consequences', 'structural_adaptation', 'traceability', 'unsupported_claims', 'contradictions', 'decision_usefulness']
    print('| arm | ' + ' | '.join(crit) + ' |'); print('|' + '---|' * (len(crit) + 1))
    for a in sorted(res['panel_mean']): print(f'| {a} | ' + ' | '.join(str(res['panel_mean'][a].get(c, '')) for c in crit) + ' |')
    print('\nEngineering:'); [print(k, v) for k, v in eng.items()]
    for alias, v in anch.items(): print(f"\nAnchoring {alias}: agreement % {v['agreement_pct']} n {v['pooled_n']} C1-C2 {v['c1_minus_c2_pp']}pp, C1>=C2 in {v['snapshots_c1_ge_c2']}/{v['snapshots']} -> {v['verdict']}; totals {json.loads(json.dumps(v['totals']))}")


if __name__ == '__main__':
    main()
