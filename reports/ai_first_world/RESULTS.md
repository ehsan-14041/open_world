# Results: Open World 1.9 AI-first event-driven simulation

Branch `research/ai-first-world-1-9`. Protocol: `research/ai_first_world/PROTOCOL.md`, frozen in commit 4de84de, before
any 1.9 output existed. The full analysis output is in `analysis_primary.txt` and `analysis_all.txt`, and the owner's
blind comparison page is `compare.html`.

## Bottom line

**H6 is not supported.** Under the pre-registered rule, the simulation-plus-critique arm (D) is not promising against
either comparator.

- **Against the direct answer (A):** D wins the overall preference 5 of 7 times. It fails the rule on two counts: it
  clears only 2 of the 4 target criteria, and it is worse on unsupported claims by −0.86.
- **Against the budget-matched direct answer with three self-review rounds (E):**
  - E wins 6 of 7 with the primary judge and 6 of 7 (plus one tie) with the secondary judge.
  - In the five-document panel, E ranks first in **10 of 10** scenarios.
  - Under the protocol, this is the main finding.

The most useful pattern for product work is this: an independent critique clearly improves a simulated answer (D
ranks above C in 10 of 10 panels). Spending the same number of calls on critique and revision of a plain answer,
without a simulation, does better still.

All judgements are model preferences: Claude Sonnet 5.5 is the primary judge and Claude Haiku 5.5 the secondary. They
are not human preference and not forecasting accuracy. The conditional questions cannot be resolved against reality.

## Setup in one paragraph

Ten "what happens if…" questions were used:

- six repeat the 1.8 study;
- four are new holdouts frozen before any output;
- three are pilots (software, architecture, stable market);
- seven are primary (video ads, supply chain, mobile platform, construction, entertainment, energy storage, ad
  regulation).

Five arms answer each question with the same information and the same report schema, and the same renderer produces the
document that judges read. The arms are:

- **A:** direct answer, 1 call;
- **B:** the existing 1.8 hybrid engine;
- **C:** AI-first event-driven simulation, 5 calls;
- **D:** C plus an independent critique and a revision, 2 more calls;
- **E:** a direct answer plus three rounds of independent critique and revision, 7 calls, which matches D's call count.

Every generating call used Claude Opus 5.5. Each call ran in a fresh Claude Code session subagent that saw only its
prompt file.

## Primary result (7 primary scenarios)

### Pairwise, overall preference

| scenario | D vs A (Sonnet) | D vs A (Haiku) | D vs E (Sonnet) | D vs E (Haiku) |
|---|---|---|---|---|
| video_ads | A | D | E | E |
| supply_chain | D | A | E | E |
| mobile_platform | D | D | E | E |
| construction | tie | tie | E | E |
| entertainment | D | D | E | tie |
| energy_storage | D | D | **D** | E |
| ad_regulation | D | D | E | E |
| **D wins / other / ties** | **5 / 1 / 1** | **5 / 1 / 1** | **1 / 6 / 0** | **0 / 6 / 1** |

### Mean score difference, D minus comparator (1–5 scale, primary judge Sonnet)

| | counterforces | indirect | decision usefulness | traceability | fidelity | contradictions | unsupported claims |
|---|---|---|---|---|---|---|---|
| D − A | +0.14 | +0.29 | **+0.86** | **+0.86** | 0 | −0.29 | **−0.86** |
| D − E | −1.14 | −1.29 | −0.57 | −0.14 | −0.29 | −0.14 | −0.71 |

The secondary judge (Haiku) agrees in direction. For D − A it gives counterforces −0.29, decision usefulness +0.14,
traceability +0.57 and unsupported claims −0.14. For D − E it gives counterforces −0.71, indirect −1.00 and unsupported
claims −0.71.

### Pre-registered rule (PROTOCOL §8)

| condition | D vs A | D vs E |
|---|---|---|
| 1. D wins ≥ 5 of 7 (Sonnet) | yes (5) | no (1) |
| 2. ≥ +0.5 on ≥ 3 of 4 targets | no (2 of 4) | no (0 of 4) |
| 3. no degradation worse than −0.5 on fidelity, contradictions, unsupported | **no** (unsupported −0.86) | **no** (unsupported −0.71) |
| 4. secondary judge: D wins ≥ 4 of 7 | yes (5) | no (0) |
| **promising** | **no** | **no** |
| comparator wins or ties ≥ 4 of 7 | no | **yes: main finding** |

No significance test is claimed with 7 scenarios.

## Five-document panel (Sonnet, all 10 scenarios)

Mean rank, where 1 is best:

| E | D | A | C | B |
|---|---|---|---|---|
| **1.0** | 2.4 | 2.8 | 3.8 | 5.0 |

E ranks first and B last in every one of the 10 scenarios. D ranks above C in every scenario. D ranks above A in 6 of
10.

| arm | fidelity | counterforces | indirect | structural adaptation | traceability | unsupported claims | contradictions | decision usefulness |
|---|---|---|---|---|---|---|---|---|
| A direct | 4.1 | 4.3 | 4.1 | 3.7 | 4.0 | 4.1 | 4.2 | 4.1 |
| B 1.8 hybrid | 2.8 | 2.5 | 2.2 | 1.7 | 3.3 | 3.3 | 2.8 | 2.0 |
| C AI-first sim | 3.5 | 3.7 | 3.8 | 4.1 | 4.1 | **3.0** | 3.6 | 3.8 |
| D sim + critique | 4.1 | 4.4 | 4.2 | 4.2 | 4.3 | 3.4 | 4.0 | 4.1 |
| E direct + 3 reviews | 4.2 | **5.0** | **5.0** | **4.7** | 4.3 | 4.2 | 4.0 | **5.0** |

## Hypotheses

| | hypothesis | verdict | evidence |
|---|---|---|---|
| H1 | Showing the numeric recommendation anchors the decision | **Haiku: supported. Opus: inconclusive.** | Agreement with the engine's pick, recommendation shown vs hidden: Haiku 96.4% vs 60.7% (+35.7 pp, 6/6 snapshots); Opus 57.1% vs 39.3% (+17.8 pp, under the 20 pp threshold). See ANCHORING.md. |
| H2 | Free AI events give more relevant structural developments than fixed menus | **Supported against 1.8 only** | Structural adaptation: C 4.1 vs B 1.7 (panel, n = 10). The audit rated 14 of 17 new primary-set entities plausible and 3 weak speculation. But A, with no simulation, scored 3.7 and E 4.7, so free events beat the 1.8 menu without beating a good direct answer. |
| H3 | Event-driven time reduces waiting without forcing activity | **Half supported** | 0 of 30 windows was empty: no meaningless "all wait" periods, unlike 1.8, where energy_storage had 24 rational waits. But no window ever chose "no event", and in the stable-market pilot the model opened with an uncaused competitor move. Activity looks partly forced. |
| H4 | A deterministic validator improves consistency without suppressing reasoning | **Not demonstrated** | 0 hard violations accepted, 0 drift and 0 backwards time. But the validator rejected nothing in the main run; its only rejections were 2 false rejections from a format bug in the pilot. The audit still found 12 contradictions in the 7 validated histories. C scored lowest of the four LLM arms on unsupported claims (3.0), because simulated numbers create false precision. |
| H5 | An independent critique finds counterforces and unsupported assumptions | **Supported (D vs C)** | D > C in 10/10 panels. Counterforces 3.7 → 4.4, unsupported 3.0 → 3.4, fidelity 3.5 → 4.1. The critic found concrete issues, for example "the numbers do not reconcile" in video_ads. |
| H6 | D beats A and a budget-matched E | **Not supported; E beats D** | See above. |

## Confounds that limit every conclusion

1. **Length.** Mean rendered words: E 1408, D 1180, A 1052, C 1039, B 890. Every arm had the same per-item limit, but E
   used more of it. E was the longest document in all 10 scenarios and also the panel's first choice in all 10. D is
   longer than A and beats A 5 of 7. Model judges are known to prefer longer answers, so this study cannot separate
   "better" from "more". A length-matched rerun is the cheapest test that would.
2. **One model family.** Claude generates, critiques and judges. Self-preference cannot be excluded.
3. **One run per arm and scenario.** Run-to-run variance is unknown.
4. **The experimenter wrote everything.** The questions, prompts, rubric and holdouts were all written by the same
   model family as the generator.
5. **Judges disagree with each other.** In energy_storage the Sonnet pairwise judge preferred D over E, while the Sonnet
   panel ranked E first.

## What this means

The study asked whether a language model can generate a useful evolving world when the mathematics only validates.
Mechanically it can:

- the event engine kept time, resources and the external driver consistent in all 10 runs;
- it produced plausible structural change;
- the 1.8 waiting problem disappeared.

On usefulness, the evidence goes the other way. The same model, given the same number of calls, produced a more
preferred document by critiquing and revising its own direct answer than by simulating a world first. The simulation's
main measurable side effect was more unsupported precision.

See PRODUCT_RECOMMENDATION.md for the decision, FAILURES.md for what went wrong, and COSTS.md for inference use.
