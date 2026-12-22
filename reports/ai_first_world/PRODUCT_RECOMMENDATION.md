# Product recommendation after Open World 1.9

## Decision: path C, direct LLM analysis with independent critique and deterministic validation

| path | recommendation | why, from this study |
|---|---|---|
| A. Adopt AI-first event-driven simulation | **No** | D lost to the budget-matched E 6/7 with each judge; E ranked first in 10/10 panels. Simulation raised unsupported precision (C 3.0, D 3.4 against E 4.2). It did not pass the pre-registered rule even against the 1-call direct answer. |
| B. Keep the 1.8 hybrid and improve it | **No** | B ranked last in 10/10 panels. In 1.8 the direct answer already beat it 6/6. With Haiku the AI layer copied the engine's pick 96% of the time (ANCHORING.md). |
| **C. Direct analysis + independent critique + deterministic validation** | **Yes** | E, a direct answer with three independent critique-and-revise rounds, was the most preferred arm on every scenario and every target criterion. Critique on its own also measurably improved the simulated arm (D over C in 10/10). Deterministic checks stay as a cheap guard, but this study did not show they add value (FAILURES.md 4). |
| D. Reposition as a scenario-exploration and assumption-testing platform | Not on this evidence | Nothing here tested whether users explore or value an event timeline. Traceability was tied (D 4.3, E 4.3). It could be tested later with real users, not with model judges. |
| E. Combine separately proven components | Partly; this is path C | The component with measured value is the independent critique loop. The event engine, free emergence and validator have no measured value beyond a direct answer. |

## What to build, if anything

1. **The answer pipeline:**
   1. a draft;
   2. two to three rounds of critique by a fresh model call that sees only the draft and the question, aimed at
      counterforces, missing actors, unsupported numbers and contradictions;
   3. a revision after each round.

   This is arm E. Its prompts are `afPromptDirect`, `afPromptSelfCritique` and `afPromptSelfRevise` in
   `research/ai_first_world/prompts.php`.
2. **Deterministic checks only where arithmetic is claimed.** If an answer states numbers, recompute the totals,
   shares and growth rates in code and flag mismatches. Do not let the model produce simulated numbers that look like
   estimates.
3. **No event engine, actor seats or numeric recommendation shown to the AI.** If any numeric engine stays in the
   product, the AI must propose before it sees the engine's pick (ANCHORING.md).

## What would change this decision

- **A length-matched rerun in which D beats E.** Length is the main confound: E was the longest document every time.
  This is the cheapest next test, about 30–40 calls: rerun D and E with a hard total word cap, plus pairwise judges.
- **Human preference.** The owner, or people who would use the product, preferring D or the timeline view in blind
  reading on `compare.html`.
- **Accuracy evidence.** A prospective test on resolvable questions (`historical/registry.json`, empty) in which
  simulation improves calibration. The earlier forecast test went the other way: direct 0.270 Brier against
  engine-assisted 0.280.

Until one of these exists, more simulation machinery is not justified by evidence.
