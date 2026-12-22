# Pilot: software, architecture and stable market (PROTOCOL §10, phase 5)

The pilot runs all five arms on three scenarios before the main set. It is used to find failures, not to measure the
effect. No pilot scenario is in the primary set, and holdout outputs did not exist when the pilot was analysed.

Generator: claude-opus-5-5. Every call was answered by a separate Claude Code session subagent that saw only its prompt
file. Judges: claude-sonnet-5-5 only. This follows sacrifice order step 2 (§9): the Haiku judge runs on the primary set
only. The panel step was not run on the pilot (sacrifice step 3).

## What ran

| scenario | A | B | C/D calls | E calls | C/D corrections | events accepted / rejected | structural changes |
|---|---|---|---|---|---|---|---|
| software | 1 | recorded 1.8 run + 1 format | 8 (one report retry) | 7 | 0 | 10 / 0 | 2 |
| architecture | 1 | recorded 1.8 run + 1 format | 7 | 7 | 0 | 10 / 0 | 3 |
| stable market | 1 | recorded 1.8 run + 1 format | 7 | 7 | 0 | 6 / 0 | 0 |

### Engineering targets

These held in all three runs:

- 0 accepted hard violations;
- 0 drift of the exogenous driver path;
- 0 backwards clock steps;
- the stable contract was kept;
- no empty windows;
- every rendered D item carried a basis id (44/44, 42/42, 41/41) and no id was unknown.

### Rendered length in words

All under the 45-word / 4-item limit. Nothing was truncated, dropped or scrubbed.

| | A | B | C | D | E |
|---|---|---|---|---|---|
| software | 1093 | 771 | 1139 | 1223 | 1398 |
| architecture | 894 | 887 | 1057 | 1260 | 1382 |
| stable market | 1069 | 729 | 938 | 1191 | 1331 |

## Blind pairwise judgements (Sonnet, pilot only)

| scenario | D vs A | D vs E |
|---|---|---|
| software | D | D |
| architecture | D | E |
| stable market | A | E |

Mean D-minus-other score differences on the pre-registered criteria (n = 3, so descriptive only):

| | counterforces | indirect | decision usefulness | traceability | fidelity | contradictions | unsupported claims |
|---|---|---|---|---|---|---|---|
| D vs A | +0.33 | +1.00 | +0.67 | +0.67 | 0 | 0 | -0.33 |
| D vs E | -1.00 | -0.67 | 0 | +0.33 | 0 | -0.33 | -0.33 |

The pilot already shows a pattern: D beats the plain direct answer more often than it beats the budget-matched
self-review arm E. E scores higher on counterforces in every pair.

## Failures found and what was done

1. **Validator bug: id length (fixed, logged as amendment 1).** Ids longer than 24 characters were rejected, but no
   prompt stated the limit. This falsely rejected two window-2 developments. The limit was raised to 48. The two
   correction prompts it had produced were never sent, so they were deleted and are not counted.
2. **Report format (handled by the pre-registered retry).** The software D revision returned an empty `invalidation`
   list. The single allowed retry fixed it.
3. **Stable market: an unrequested trigger (not fixed; reported).** The first window opened with a promotion wave by a
   challenger that has no cause. This is legal under the contract, since it is an endogenous competitive move, not an
   external trend. Both judges' reasons, the D-A and the D-E verdict, penalised D for building its storyline on a trigger
   the question did not contain. Fixing this would mean a new rule for stable scenarios, for example that every event
   needs a cause or must be framed as conditional. No stable scenario is in the primary set, so the fix would not affect
   the primary test. It is left unfixed, so that the change is not tuned on the pilot, and it is reported in FAILURES.md.
4. **The 1.8 engine reports a pending reply as a failed model call (harness bug, fixed).** In the first holdout arm B
   attempt, `hwCreate` caught the "reply not yet available" signal and saved "World creation failed". b18.php now flags a
   pending reply in the provider and checks the flag after every engine call. The four wrongly saved failures were
   deleted before any reply existed, and no reply was lost.
5. **The critique is substantive, but D only partly uses it.** In each pilot scenario the critic raised 8 issues, every
   one with valid references; 0 were dropped. Examples: the employment and output numbers in software imply a
   productivity paradox, and the architecture scenario omits insurers and permit authorities. The revision changed 8–10
   conclusions. Even so, E's three self-review rounds were judged stronger on counterforces in all three pilot pairs.
   This is the H6 risk named in the protocol.

## Anchoring ablation (H1), complete on all six snapshots

The ablation ran in full during the pilot window; details are in ANCHORING.md.

- **Haiku:** agreed with the 1.8 numeric pick 96.4% of the time when shown the recommendation (C1), against 60.7%
  without it (C2). The gap is 35.7 pp, and C1 ≥ C2 held in 6/6 snapshots, so H1 is **supported** under the
  pre-registered rule.
- **Opus:** 57.1% against 39.3%. The gap is 17.8 pp, with C1 ≥ C2 in 6/6, so the result is **inconclusive**: the gap is
  under the 20 pp threshold.

## Decision

No generation prompt changed. The only code changes were the two harness and validator bugs above, and neither alters
what a model sees in a valid run. The main set (video_ads, supply_chain, mobile_platform and the four holdouts) runs
unchanged.

Calls used by the end of the pilot: 118 of 280. This counts the four holdout 1.8 runs for arm B (3 calls each), which
were run during the pilot window because arm B does not depend on any 1.9 prompt.
