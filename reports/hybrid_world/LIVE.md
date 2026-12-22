# Open World 1.8: first live run (six questions, 30 model calls)

Date: 2026-12-22. Branch `feature/hybrid-world-1-8`. Approved by the owner in chat with a cap of about 30 calls.
Runner: [research/hybrid_world/live.php](../../research/hybrid_world/live.php). Prompts, raw replies and per-question
results are in [research/hybrid_world/live/](../../research/hybrid_world/live/); the table source is
[live/summary.json](../../research/hybrid_world/live/summary.json).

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

## Call accounting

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

## What this run does not show

- It does not show that C answers the questions better than A or B. A is a structured list of 4–6 items per heading;
  C is a traced simulation with decisions and checks. Comparing them needs a blind rating, which was not done.
- It does not test a weaker model or the production provider.
- It does not touch accuracy. Earlier results (forecast test, event backtest) showed the engine did not improve
  forecasts, and this run does not change that.

## Next steps (each needs approval)

1. Blind rating of A against the C report by someone who did not build the worlds.
2. Rerun with the production provider after an approved deployment, or with a weaker model.
3. Make the first-build validation failure cheaper: show the specific invalid field to the user and offer to fix it
   deterministically, instead of spending another call.
