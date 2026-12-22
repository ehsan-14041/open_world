# Open World 1.9 research: baseline before the experiment

Date: 2026-12-22. Branch `research/ai-first-world-1-9`, created from `feature/hybrid-world-1-8` at `40b6de8`.
No newer remote commit existed when the branch was created. No production code is changed by this study.

## Reproduced offline baseline

Every existing PHP suite in `tests/world_php/` was run on this branch before any new code:

| suite | result |
|---|---|
| dynamics | OK |
| foresight | OK |
| general | OK |
| hybrid | OK |
| reactions | OK; Luna replay still 57 waits, 8 changes |
| runs | OK |
| sensitivity | OK, same spans as recorded |
| strategy | OK |

`php research/hybrid_world/evaluate.php` reproduces `research/hybrid_world/results.json` with no diff.

## What earlier work established (not re-run here)

| study | result |
|---|---|
| Event backtest | simple regression RMSE 11.9; no-effect 18.4; engine 22.6 (estimated) and 23.3 (fitted) |
| Forecast test, 298 resolved questions | direct LLM Brier 0.270; LLM with engine 0.280; engine alone 0.361 |
| Harness vs chat | independent actor seats lost to one narrator; dossiers helped judged quality, not accuracy |
| Luna replay | 57 of 80 decisions were waits; six all-wait periods at the end |
| 1.8 live, Opus | the hybrid layer changed waits by 0–4 per run; 1 proposed action in 52 model decisions |
| 1.8 live, Haiku | the hybrid run was identical to the deterministic engine in 6 of 6 questions; 61 of 75 decisions accepted the engine's pick |
| 1.8 blind model rating | the direct answer was preferred to the 1.8 report in 6 of 6 questions, on all 7 criteria |

## Failure mechanisms carried into the design of 1.9

1. **Anchoring.** In 1.8 the review prompt shows each actor's option scores and a `numeric_recommendation` before asking
   the model to decide (`hwViews`/`hwPrompt` in `deploy/world/hybrid.php`). With Haiku, 61 of 75 decisions accepted
   that pick. Whether this is anchoring or plain agreement is untested; the ablation in this study tests it.
2. **Fixed menus.** Model decisions are limited to accept, select, wait or one new action in the engine's numeric
   format. Structural proposals were possible but almost never made (0 with Haiku, 1 with Opus).
3. **Per-period decisions.** Every actor decides every period, so most decisions are waits (152 of 180 in the software
   run). Waiting is counted even when nothing meaningful could happen.
4. **Driver drift.** Model-written links or actor options that act on the driver moved it up to 37 index points away
   from the requested path (mobile platform). 1.8 only warns about this.
5. **Unrequested trends.** The stable-market world received slow drift trends the question excluded.
6. **Report form, not only content, lost the rating.** The 1.8 report had empty "why" sections, a final-period
   "recommended: Wait" list read as advice, three-decimal values from guessed weights, and raw pending effects.
   The direct answer was a polished text. The rating therefore mixed presentation with substance.
7. **No budget-matched control.** 1.8 used 3–4 calls per question against 1 for the direct answer, and no arm spent
   the same budget on plain reasoning.

## Existing live data reused

- `research/hybrid_world/live/` (Opus): six 1.8 runs with prompts, replies and the 1.8 report. Arm B of this study reuses
  these runs for the six original questions; only a format conversion to the common report schema is added.
- `research/hybrid_world/live_haiku/` and `live/prompts/*central_review*`: the review prompts used to build the
  anchoring snapshots.
