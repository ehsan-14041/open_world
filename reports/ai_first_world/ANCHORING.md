# Anchoring ablation (H1)

**Question:** in 1.8, AI actors were shown the engine's numeric recommendation before deciding. Does that make them
copy it?

## Design (PROTOCOL §7)

The snapshots are the first central-review state of each of the six original 1.8 worlds, rebuilt by replaying the
recorded 1.8 Opus runs. That gives 28 actor decisions per condition. Each snapshot was run with Claude Haiku 5.5 and with
Claude Opus 5.5.

State, costs, budgets, goals and memory are identical across conditions. The conditions are:

- **Engine only:** the 1.8 numeric pick, with no model call.
- **C1:** the 1.8 prompt as is, with option scores, the recommendation and the instruction to accept it. C1 was checked
  to be byte-identical to the recorded 1.8 prompt.
- **C2:** scores, recommendation and instruction removed, and the option order shuffled with a fixed seed.
- **C3:** two calls. First the model proposes each actor's action with no option list (C3a). Then it decides from the
  unscored option list plus its own proposal (C3b).

The measure is agreement with the engine's pick. Each snapshot was then stepped with each condition's decisions and
run offline to the horizon.

The decision rule was set in advance:

| verdict | condition |
|---|---|
| supported | C1 minus C2 ≥ 20 pp, and C1 ≥ C2 in at least 4 of 6 snapshots |
| unsupported | the gap is under 10 pp |
| inconclusive | otherwise |

## Result

| model | engine only | C1 (shown) | C2 (hidden) | C3b (own proposal first) | C1 − C2 | C1 ≥ C2 | verdict |
|---|---|---|---|---|---|---|---|
| Haiku | 100% | **96.4%** | 60.7% | 60.7% | **+35.7 pp** | 6 / 6 | **supported** |
| Opus | 100% | 57.1% | 39.3% | 53.6% | +17.8 pp | 6 / 6 | inconclusive |

Agreements per snapshot (agreeing decisions out of all decisions):

| snapshot | Haiku C1 | Haiku C2 | Haiku C3b | Opus C1 | Opus C2 | Opus C3b |
|---|---|---|---|---|---|---|
| software | 5/5 | 2/5 | 3/5 | 2/5 | 2/5 | 2/5 |
| architecture | 4/4 | 3/4 | 2/4 | 2/4 | 1/4 | 2/4 |
| video_ads | 5/5 | 4/5 | 4/5 | 3/5 | 2/5 | 3/5 |
| supply_chain | 5/5 | 4/5 | 4/5 | 3/5 | 2/5 | 3/5 |
| mobile_platform | 4/5 | 3/5 | 3/5 | 3/5 | 2/5 | 2/5 |
| stable_market | 4/4 | 1/4 | 1/4 | 3/4 | 2/4 | 3/4 |

Waits and new actions over 28 decisions:

| | engine | Haiku C1 | Haiku C2 | Haiku C3b | Opus C1 | Opus C2 | Opus C3b |
|---|---|---|---|---|---|---|---|
| waits | 22 | 21 | 15 | 15 | 12 | 10 | 15 |
| new actions proposed and kept | 0 | 0 | 0 | 1 | 0 | 0 | 5 |
| invalid actions | 0 | 0 | 0 | 0 | 0 | 0 | 0 |

## Interpretation

- **Haiku copies the recommendation when shown it.** It accepted the engine's pick in 27 of 28 decisions. This explains
  a 1.8 finding: the Haiku hybrid layer produced simulation metrics identical to the deterministic baseline in all six
  scenarios. The AI layer was mostly rubber-stamping.
- **Opus disagrees with the engine often even when shown the pick** (57% agreement), and the effect of hiding it is
  smaller. Under the rule this is inconclusive, not "no anchoring".
- **Asking for an independent proposal first (C3) produced the most new actions:** 5 kept for Opus, 1 for Haiku. It also
  produced lower goal distance at the horizon in most snapshots. For example, Opus video_ads goal distance was 3.04
  under C3b against 8.27 for the engine. The external-driver error changed little: by at most about 3 units, in either direction.
- **A different decision is not a better one** (protocol). Goal distance only measures how close actors got to their own
  stated goals in a simulated world. No condition is validated against reality.

## Consequence for design

If a hybrid engine is kept anywhere, the AI should propose before it sees any numeric recommendation. With a smaller
model, showing the recommendation makes the AI layer redundant.

Raw data: `research/ai_first_world/results/anchoring_{haiku,opus}.json`. Calls: `calls/anchoring/`.
