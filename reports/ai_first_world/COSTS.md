# Costs and inference use: Open World 1.9

## What was spent

- **Additional paid API cost: $0.** No AvalAI, Gemini, Anthropic API or other paid API was called. No production
  credential was used.
- **Inference was not zero.** Each model call ran as a separate Claude Code session subagent under the user's Claude
  Code account. It used Claude Opus 5.5 for generation, Claude Sonnet 5.5 for judging and Claude Haiku 5.5 for the
  secondary judge and for anchoring. That usage counts against the account's Claude Code allowance, not against an API
  bill. Its money value depends on the plan and is not reported here.
- **Calls:** 275 of the 280-call cap, all answered. Every prompt and reply is in `research/ai_first_world/calls/`, and
  every call's usage is one row of `usage.jsonl`.
- **Tokens:** 21.83 million subagent tokens in total. This is the subagent total reported by Claude Code for each call:
  input, including each subagent's fixed system context, plus output. About 70–75 thousand tokens per call are fixed
  overhead, so the numbers mostly track call count, not prompt length.
- **Agent wall time:** about 2.2 hours of summed subagent run time. Calls ran in parallel, so elapsed time was shorter.

## By arm (all 10 scenarios)

| item | calls | subagent tokens | prompt characters | reply characters |
|---|---|---|---|---|
| A: direct answer | 10 | 0.74 M | 18,670 | 73,084 |
| B: 1.8 hybrid (4 holdout runs × 3 calls + 10 format calls) | 22 | 1.67 M | 154,169 | 100,419 |
| C: AI-first simulation (5 per scenario) | 50 | 4.03 M | 888,611 | 324,231 |
| D: critique and revision on top of C (2 per scenario + 1 retry) | 21 | 1.91 M | 932,960 | 181,558 |
| **D total (C + D)** | **71** | **5.93 M** | | |
| E: direct answer + 3 self-reviews (7 per scenario) | 70 | 5.45 M | 728,463 | 526,266 |
| Anchoring ablation | 48 | 3.76 M | 440,100 | 89,778 |
| Judges (34 pairwise, 10 panel, 10 audit) | 54 | 4.29 M | 1,173,881 | 61,586 |
| **Total** | **275** | **21.83 M** | | |

D and E are budget-matched by call count: 71 against 70. D used about 9% more subagent tokens and about 2.5 times the prompt
characters (1.82 M against 0.73 M), because every simulation step carries the world state. A answers in 1 call, so D and E each cost about 7 times A's calls.

The 1.8 runs for arm B on the six original questions were recorded in the 1.8 live study and reused. Their cost is in
`reports/hybrid_world/LIVE.md`, not here.

## Calls that were planned but not made

| item | calls | reason |
|---|---|---|
| Haiku second judge on 3 pilot scenarios | 6 | budget cap; PROTOCOL §9 sacrifice step 2 |
| C/D correction prompts | 0 used of ≤ 20 allowed | no main-run proposal was rejected |
| 2 correction prompts in the pilot | deleted, never sent | produced by the id-length bug (FAILURES.md 7) |

## Cost per useful result

E ranked first in all 10 panels at 7 calls per question. A, at 1 call, ranked 2.8 on average, ahead of C at 5 calls
(3.8) and close to D at 7 calls (2.4). For a product, the cheapest effective option is a direct answer. If more budget
is spent, review rounds give more preferred output per call than a simulation.
