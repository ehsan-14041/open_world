# Open World 1.9 research: AI-first event-driven simulation

A research prototype, separate from production. Nothing here is loaded by `deploy/world/`, and no production file was
changed.

Results: `reports/ai_first_world/RESULTS.md`. Persian summary: `SUMMARY_FA.md`. Decision:
`PRODUCT_RECOMMENDATION.md`.

## Files

| file | role |
|---|---|
| PROTOCOL.md | Pre-registered design, hypotheses, arms, decision rules and budget (frozen in commit 4de84de) |
| STATUS.md | Phase checklist, resume commands, skipped evaluations |
| scenarios/scenarios.json | 10 frozen questions: 3 pilot and 7 primary |
| scenario_contract.php | Extracts and checks the scenario contract: drivers, paths and stable flag |
| world_state.php | World state, entities and id rules |
| event_engine.php | Event-driven clock and event windows; applies validated developments |
| validator.php | Deterministic checks: time order, resources, exogenous drift, stable contract |
| critic.php | Independent critique parsing and reference checks |
| renderer.php | Common report schema, rendering, scrubbing and trace check |
| prompts.php | All prompts: direct answer, world build, events, synthesis, critique, revision, self-review |
| runner.php | Runs arm A, B, CD or E for one scenario |
| b18.php | Harness that runs the existing 1.8 engine (arm B) without changing it |
| anchoring.php | H1 ablation on replayed 1.8 snapshots |
| judge.php | Blind pairwise, panel and audit judges |
| analyze.py | Tables and pre-registered verdicts |
| debug_cd.php | Read-only debug view of a C/D run; replays saved replies and writes nothing |
| compare_page.php | Builds `reports/ai_first_world/compare.html` |
| historical/ | Prepared but not run: registry schema, cutoff guard, empty registry |
| tests/run.php | 66 offline checks, no model calls |
| calls/ | Every prompt and reply, with `.meta.json` |
| results/ | Parsed results per scenario and arm, judges and analysis |
| usage.jsonl | One row per answered call: subagent tokens, time, tool uses |

## How model calls work

`afAsk()` writes `calls/<group>/<id>.prompt.txt`. If the matching `.response.txt` is missing, the run stops with exit
code 3. In this study each prompt was answered by a fresh Claude Code session subagent that read only that prompt file.

Reruns replay saved replies deterministically. A hard cap (`AF_CALL_LIMIT = 280`) counts prompt files, and the runner
refuses to issue more.

## Commands

```
php tests/run.php                       # offline checks
php historical/cutoff_guard.php         # registry check + guard self-test
php pending.php                         # prompts waiting for a reply
php runner.php <scenario> <A|B|CD|E>
php judge.php <scenario> <pair|panel|audit|all> [sonnet|haiku]
python analyze.py --set primary|pilot|all
php compare_page.php                    # rebuild the comparison page
```
