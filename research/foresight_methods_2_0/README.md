# Foresight methods 2.0 (research)

This study compares reasoning methods for Living Foresight at a controlled length. The pre-registration is
[PROTOCOL.md](PROTOCOL.md). Results are in `reports/foresight_methods_2_0/`:

- [RESULTS.md](../../reports/foresight_methods_2_0/RESULTS.md)
- [COSTS.md](../../reports/foresight_methods_2_0/COSTS.md)
- [FAILURES.md](../../reports/foresight_methods_2_0/FAILURES.md)
- [SUMMARY_FA.md](../../reports/foresight_methods_2_0/SUMMARY_FA.md)
- [compare.html](../../reports/foresight_methods_2_0/compare.html): blind owner review

## Files

| file | role |
|---|---|
| `scenarios/scenarios.json` | 12 frozen scenarios (pilot, expansion, reserve), evidence cutoff 2026-12-22 |
| `fm.php` | prompts, parsing, rendering, length control, G/S/EV chains, file-based call layer with a hard cap (120, raised to 200 by amendment 2) |
| `judge.php` | blind panel prompts (labels P–T, seeded counterbalanced orders), parsing to `results/<key>/judge.json` |
| `analyze.php` | pre-registered analysis: hypotheses M1–M4, reliability checks, selection rule |
| `compare_page.php` | builds the blind comparison page |
| `step.sh`, `pending.php`, `usage.sh` | advance chains, list pending calls, log usage |
| `calls/` | every prompt, response and meta file (replayable; a changed prompt fails the replay) |
| `results/` | final documents per chain, judge outputs |
| `evidence/`, `evidence_check.php` | frozen evidence packets, spot check, packet validator (amendment 2) |
| `judge_ev.php`, `analyze_ev.php` | evidence panel (E0, E0+ev, E4, E5) and its pre-registered analysis |
| `tests/run.php` | offline checks (37) |

## Reproduce from stored calls (no inference)

```powershell
php research/foresight_methods_2_0/tests/run.php
```

```powershell
php research/foresight_methods_2_0/analyze.php
```

```powershell
php research/foresight_methods_2_0/compare_page.php
```

## Run new scenarios

1. Set `FM_SCENARIOS` to the scenario keys.
2. Run `sh step.sh`. It writes pending prompt files and lists them.
3. Answer each prompt in isolation. In this study, one fresh Claude Code subagent answered each file.
4. Log usage with `usage.sh`, then repeat until nothing is pending.
5. Run `php judge.php <key>`.
