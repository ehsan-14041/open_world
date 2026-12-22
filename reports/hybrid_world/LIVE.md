# Open World 1.8: live runs (Opus, Haiku) and blind rating

Date: 2026-12-22. Branch `feature/hybrid-world-1-8`. Approved by the owner in chat with a cap of about 30 calls.
Runner: [research/hybrid_world/live.php](../../research/hybrid_world/live.php). Prompts, raw replies and per-question
results are in [research/hybrid_world/live/](../../research/hybrid_world/live/); the table source is
[live/summary.json](../../research/hybrid_world/live/summary.json).

## Summary

The live calls were made with Claude Code session models, not the production provider. In total there were 66:

- 30 with Opus
- 30 with Haiku
- 6 for a blind rating by Sonnet

The run found and fixed an incomplete creation prompt. It also added two warnings for ways the driver can leave the
requested path. On the question that matters, the result is negative:

- A blind model judge preferred the model's direct answer to the 1.8 report in 6 of 6 questions, on every criterion.
- With Opus, the hybrid layer changed the simulation slightly.
- With Haiku, it changed nothing.

## How it was run, and what that limits

- **Model:** `claude-opus-5-5`, the Claude Code session model. Each call ran in a fresh subagent that was told to read
  one prompt file and write one reply file, with no other files, search or browsing.
- **Not the production provider.** The owner's AvalAI/Gemini keys exist only in the production database, and using
  them would have meant deploying 1.8, which is not authorised. Results with the production model may differ.
- **Cost:** zero additional paid API calls. The calls did use session inference. Each subagent reported 71–77 thousand
  tokens, about 2.2 million in total, mostly its fixed agent context rather than the prompt.
- **Isolation limits:** subagents had file tools and could in principle have read other files. They were told not to,
  and each reported two tool uses (read prompt, write reply). The exception was the first supply-chain build, which
  used four; its reply still failed validation and was not used. The model that wrote the prompts and the runner, and
  that judges the results here, is the same model family that answered. **No blind or human rating was done.**
- **Same world for B and C.** Arm B runs the 1.7 engine on the world the model built for C (driver key removed,
  horizon 3, responses on, as the 1.7 creation path does). B and C therefore differ only in the hybrid layer.
- **Economical mode.** Each question had 4 calls, including creation. Failed builds counted against that budget, so
  five questions got 2 review calls and the stable market got 1.

## Call accounting (Opus run; Haiku in Finding 4, judge in Finding 5)

| purpose | calls | valid |
|---|---|---|
| A, direct answer | 6 | 6 |
| World build, first prompt | 6 | 0 |
| World build, corrected prompt | 6 | 5 |
| World build, third attempt (stable market) | 1 | 1 |
| Central review | 11 | 11 |
| **Total** | **30** | |

No decision or proposal from a review was rejected by validation.

## Finding 1: the 1.8 creation prompt was incomplete (fixed)

All six first builds failed the engine's validation. The cause was a defect in the 1.8 prompt, not in the model: it
omitted formats the 1.7 prompt states. The errors were:

- link delays of 0 or 6 (allowed: 1–5), in 3 worlds;
- trends written as objects instead of arrays, in 2 worlds;
- priority rules in two different orders and nesting, in all six. The 1.7 instruction text is ambiguous here, so 1.7
  shares this weakness.

The model chose the correct driver variable in all six.

The prompt now states every format with an example, and a failed build returns a readable error (nothing saved, one
call used). The second round produced 5 valid worlds out of 6. The failure was a `range` goal written as
`[node, low, high, "range"]` instead of the documented `[node, low, "range", high]`, a genuine model error.

Failed replies and their diagnosis are kept in `live/failed_create_v1/` and `live/failed_create_v2/`.

## Finding 2: links into the driver make it drift (new warning added)

| question | links into driver | max distance from requested path, B | C |
|---|---|---|---|
| software, −90% over 3 years | 0 | 0 | 0 |
| architecture, −70% over 5 years | 1 | 15.5 | 15.5 |
| video ads, −50% over 3 years | 0 | 0 | 0 |
| supply-chain disruption, instant | 0 | 0 | 3.0 |
| mobile platform, +80% over 2 years | 1 | 37.2 | 34.5 |
| stable market | 3 | 4.1 | 4.1 |

(Distances are in index points.)

Every world got the trend right: correct size, duration and shape, so no contract repair was needed. But in two
worlds the model added a causal link from another variable into the driver, and the engine then moved the driver away
from the stated change. The 1.8 contract check did not catch this.

A `driver_feedback` warning now lists such links and suggests removing them when the change is meant to be external.
It is tested and changes no numbers; the offline results are unchanged.

In supply chain, the 3-point distance appears only in C. It has no incoming links, so it must come from an action
with a direct effect on the driver; C took two such extra actions that B did not. This was not traced further.

## Finding 3: the hybrid layer changed little in economical mode

| question | periods | waits B / C | actions B / C | all-wait periods B / C | final all-wait run B / C | distinct actions B / C |
|---|---|---|---|---|---|---|
| software | 36 | 152 / 152 | 28 / 28 | 17 / 19 | 2 / 2 | 6 / 6 |
| architecture | 20 | 64 / 60 | 16 / 20 | 8 / 7 | 2 / 1 | 5 / 6 |
| video ads | 36 | 153 / 152 | 27 / 28 | 19 / 18 | 12 / 12 | 6 / 6 |
| supply chain | 18 | 88 / 86 | 2 / 4 | 16 / 15 | 14 / 11 | 2 / 4 |
| mobile platform | 24 | 103 / 102 | 17 / 18 | 13 / 14 | 11 / 11 | 5 / 6 |
| stable market | 24 | 83 / 82 | 13 / 14 | 15 / 15 | 3 / 3 | 5 / 6 |

With 1–2 reviews per run, C made 52 model decisions and the engine made the other 52:

| model decision | count |
|---|---|
| wait | 23 |
| select another option | 15 |
| accept the engine's pick | 13 |
| propose a new action | 1 |

C ended with slightly more actions in five of six runs, and one or two more distinct actions in four. These differences are small and
come from single runs; they do not show better reasoning.

- **No resource violations** in either arm, and no unexplained stagnation.
- **Every report was flagged** with `unsupported_causal_claims`, which is correct: link weights come from the model,
  not from evidence.
- **Stable market:** the model built slow drift trends into what the question called a stable market. The run was
  therefore classified as waiting for delayed effects, not equilibrium, which is a fair reading of the world it got.
- **Waiting reasons:** the reviews mostly gave plausible, state-based reasons (budget too low, value above the floor,
  effects pending). This was not rated blind.

## Finding 4: with a weaker model the hybrid layer did nothing

The same six questions were run with `claude-haiku-5-5` (Agent tool alias `haiku`), with the same isolation and the
corrected creation prompt. The rule was fixed before the run: one creation attempt per question, budget 4 (creation
plus 3 reviews), and an invalid world recorded as a failure, never retried. It used 30 calls: 6 direct answers,
6 builds and 18 reviews. Raw data is in [live_haiku/](../../research/hybrid_world/live_haiku/) and
[live_haiku/summary.json](../../research/hybrid_world/live_haiku/summary.json).

- **All 6 worlds were valid on the first attempt.** With the corrected prompt, the weaker model built valid worlds
  more reliably than Opus had with the incomplete one.
- **B and C were identical in all six questions:** every wait, action and driver value matched. Of 75 model decisions,
  61 accepted the engine's pick, 13 waited (also the engine's pick) and 1 selected another option, which happened to
  give the same result.
- **No proposals, no consequences and no rejections.** Haiku used the generative layer only to agree with the
  deterministic one.

| question | contract warnings | waits B=C | actions B=C | max distance from path |
|---|---|---|---|---|
| software | none | 108 | 36 | 0 |
| architecture | driver_actions | 66 | 14 | 4.0 |
| video ads | driver_actions | 117 | 27 | 3.0 |
| supply chain | driver_feedback, driver_actions | 75 | 15 | 10.2 |
| mobile platform | driver_actions | 62 | 34 | 36.0 |
| stable market | driver_feedback, driver_actions | 75 | 21 | 11.4 |

Haiku's mobile world had no link into the driver, but still drifted 36 points. The cause was actor options that act
on the driver directly ("Subsidise top studio launches"). A second warning, `driver_actions`, now flags those. It is
tested and changes no numbers.

## Finding 5: a blind model judge preferred the direct answer in all six questions

Each question had one pairwise rating of A (the direct answer, rendered as headed lists) against the C report (the
Markdown export of 1.8).

- **Judge:** Claude Sonnet (Agent tool alias `sonnet`), one fresh context per question. It is a different model from
  the one that wrote both documents, but the same family.
- **Blinding:** the order X/Y was set by a hash of the question key and saved in
  [judge/key.json](../../research/hybrid_world/judge/key.json); it was never shown to the judge. The C report's format
  ("conditional simulation", index values) makes it recognisable, so blinding is partial.
- **Rubric:** fixed before any rating; see [judge/make.py](../../research/hybrid_world/judge/make.py).
- **Raw output:** [judge/results.json](../../research/hybrid_world/judge/results.json).

**Preference: A 6, C 0, tie 0.**

| criterion (1–5) | A mean | C mean |
|---|---|---|
| fidelity to the question | 3.83 | 2.67 |
| consistency | 4.67 | 2.00 |
| grounding (few unsupported claims) | 4.50 | 2.00 |
| traceability | 3.83 | 2.50 |
| actors | 3.83 | 2.33 |
| indirect consequences | 3.17 | 2.00 |
| usefulness | 4.00 | 2.00 |

I checked the judge's specific complaints against the reports.

**These are correct and are defects in 1.8's report or world:**

1. **"Why" section empty.** In several reports the "Why (recent actions)" section is empty, because no actor acted in
   the last five periods. The report gives no reason.
2. **Every actor shows "recommended Wait".** "Decisions available" shows the engine's recommendation at the final
   period, which was Wait for every actor in all six. Read as advice, it says "do nothing" after a 90% cost collapse.
3. **The requested size is missed.** Architecture's driver ends at −85.5% instead of −70%, and mobile platform's at
   +100% (clipped at the 200 bound) instead of +80%. This is the driver-feedback drift in Finding 2.
4. **A no-change premise is broken.** In the stable market, input costs rise 11 points and price falls about 3.6,
   because the model's world contains drift trends. No check flags trends on non-driver variables when the question
   says nothing changes.
5. **False precision.** Values such as 29.224 are printed to three decimals from hypothesised link weights.
6. **Unsorted next-step list.** "What might happen next" is a long, unsorted list of raw pending effects (for example,
   "Software prices -0.813 from Software production cost" repeated per period).

**This one is a judge error:** it called "cost → supply, weight −0.6, supply rises" a sign inconsistency. Cost falls,
so a negative weight raises supply; the sign is correct.

**What this means:** with this model and in economical mode, the 1.8 report is a worse answer to the question than
the model's own direct reply, by a wide margin and on every criterion. This repeats the earlier repository finding
that the engine did not improve on a direct model answer.

**Limits:** one model judge, six questions, partial blinding, and the judge and the authors share a model family. No
human rating was done.

## What this run does not show

- It does not include a human rating. The model-judge result above points against C, not for it.
- It does not test the production provider (AvalAI/Gemini).
- It does not touch accuracy. Earlier results (forecast test, event backtest) showed the engine did not improve
  forecasts, and this run does not change that.

## Next steps (each needs approval)

1. Fix the report defects listed in Finding 5 before any further rating. They are presentation and checking problems,
   and fixing them does not make the engine more accurate.
2. Rerun with the production provider after an approved deployment. The weaker-model run is done (Finding 4).
3. Make the first-build validation failure cheaper: show the specific invalid field to the user and offer to fix it
   deterministically, instead of spending another call.
