# Open World 1.8 hybrid engine: offline evaluation

Date: 2026-12-22. Branch `feature/hybrid-world-1-8`. Raw output: [results.json](results.json).
Reproduce from the repository root: `php research/hybrid_world/evaluate.php > reports/hybrid_world/results.json`.

> **Update, same day:** a first live run with 30 model calls is reported separately in [LIVE.md](LIVE.md). This file
> still describes the offline evaluation only.

## What this evaluation can and cannot show

**Live model calls made: 0.** No external model provider was called, because using one needs the owner's explicit
approval each time. Every "model" reply below is a scripted fixture written to exercise validation, budgets and failure
handling. The six worlds are authored by hand for this test ([scenarios.json](../../research/hybrid_world/scenarios.json));
they are not model output and not calibrated to data. The only real model output used is the archived Luna world from
the earlier experiment.

So this evaluation measures **mechanical properties**: scenario fidelity against the stated question, time and resource
consistency, causal traceability, how waiting is explained, budget enforcement, failure handling and speed. It does
**not** measure realism, usefulness, emergent insight, cross-industry reasoning or forecasting accuracy. Arm A (direct
model answer) was not run. Those comparisons remain **pending a live, approved run**; nothing here supports a claim that
1.8 answers questions better than 1.7 or than a model alone.

## Arms

| arm | what runs |
|---|---|
| A, direct model answer | not run (pending approval of live calls) |
| B, 1.7 engine, faithful build | `gwAdvance` on the authored world with the driver trend the 1.7 prompt asks for |
| B, 1.7 engine, shock build | the same world built the way Luna was: full change applied at time zero, no trend |
| C, 1.8 offline | contract check on the shock build, deterministic repair, then hybrid steps with zero calls |
| C, 1.8 balanced + fixture | balanced mode, budget 10, scripted replies cycling valid / malformed / outage / invalid content |

## 1. The archived Luna world would have been stopped

The real model output for "software production costs fall 90% over three years" has seven variables and **no
production-cost variable**: the change was baked into starting levels (demand 145, retraining need 155, access 150,
employment 85). 1.8 reports `driver_missing` and `world_hybrid_create` refuses to save a world whose driver the model
does not identify. This is the clearest benefit found: the historical failure is now detected, not repaired silently.

## 2. Scenario fidelity and time consistency

Mean and maximum absolute gap between the driver and the contract's path (index points):

| scenario | periods | B shock build | contract issue on shock build | C after repair | B faithful |
|---|---|---|---|---|---|
| software −90% / 3 years | 36 months | 43.8 / 87.5 | trajectory_missing | 0 / 0 | 0 / 0 |
| architecture −70% / 5 years | 20 quarters | 33.3 / 66.5 | trajectory_missing | 0 / 0 | 0 / 0 |
| video ads −50% / 3 years | 36 months | 24.3 / 48.6 | trajectory_missing | 0 / 0 | 0 / 0 |
| supply-chain shock +60%, instant | 18 months | n/a | none | 0 / 0 | 0 / 0 |
| mobile platform share +80% / 2 years | 24 months | 37.5 / 76.7 | trajectory_missing | 6.4 / 9.0 | 6.4 / 9.0 |
| stable market, no change | 24 months | n/a | none | 0 / 0 | 0 / 0 |

In the mobile-platform world, actors' own actions also move the driver (studios ship on the new platform, the incumbent
signs exclusives), so the 6.4 gap is endogenous behaviour on top of the exogenous trend, not a contract error. The repair
reproduces the faithful build exactly because both use the same trend; the gain is detection plus a logged correction,
not a better model of the world.

## 3. Waiting and stagnation

Offline, 1.8 makes exactly the 1.7 decisions (tested), so waiting counts are identical: for example software 102 waits,
6 actions, 30 all-wait periods in 36. What changes is the explanation. Each period is classified:

| scenario | 1.8 classification of the 36/20/36/18/24/24 periods |
|---|---|
| software | active 6, rational waiting 30 (goals met while the trend continues) |
| architecture | active 4, rational waiting 16 |
| video ads | active 6, rational waiting 28, waiting for delayed effects 2 |
| supply chain | active 1, equilibrium 13, rational waiting 4 |
| mobile platform | active 3, rational waiting 13, repeated actions 3, waiting for delayed effects 5 |
| stable market | equilibrium 24 |

The stable market is classified as equilibrium in every period and triggers no model call beyond scheduled reviews,
which is the expected behaviour. No period was classified as unexplained stagnation or broken structure, and no period
had an unexplained change. The heavy waiting is mostly a property of these small authored worlds, whose goals are met
early; it is not evidence about real actors. The 1.8 shock-build comparison also shows how the Luna failure produced
long all-wait tails (video ads: 34-period tail on the shock build, 2 on the faithful one).

## 4. Validation, budgets and failures (scripted replies)

| scenario | calls used / budget | ok / malformed / failed / skipped | model decisions applied | rejected | proposals validated / rejected |
|---|---|---|---|---|---|
| software | 10 / 10 | 5 / 3 / 2 / 1 | 7 | 6 | 1 / 2 |
| architecture | 7 / 10 | 3 / 2 / 2 / 0 | 5 | 3 | 1 / 1 |
| video ads | 10 / 10 | 5 / 3 / 2 / 1 | 7 | 6 | 1 / 2 |
| supply chain | 8 / 10 | 4 / 2 / 2 / 0 | 5 | 5 | 1 / 1 |
| mobile platform | 8 / 10 | 4 / 2 / 2 / 0 | 5 | 5 | 1 / 1 |
| stable market | 7 / 10 | 3 / 2 / 2 / 0 | 4 | 4 | 1 / 1 |

No run exceeded its budget; one software and one video-ads period was skipped for budget. Every malformed reply and
outage left the period to run deterministically and set the degraded flag. All rejections were planted defects or
repeats of them, across the six runs: nonexistent actor 14, out-of-range option 10, repeated structural proposal 8,
action name already on the menu 3 (the scripted over-budget plan, once affordable, was proposed again), action above
budget 2. There were zero resource violations
(no action above budget, no budget outside 0–100) in any arm. These numbers show the guards work; the "applied model
decisions" are scripted and say nothing about decision quality.

## 5. Speed

Engine only: 0.1–0.3 ms per period. Through the full tool path (schema validation, SQLite frames, revision checks),
12 offline periods took 4.0–5.0 ms per world on this machine with in-memory SQLite. Hosted SQLite on disk will be slower;
`world_hybrid_run` stops after about 6 seconds and reports the remaining periods so the client continues in another
request. A live call adds the provider's latency (the existing client allows up to 40 s).

## 6. Comparison with 1.7

| question | 1.7 | 1.8 |
|---|---|---|
| Is the built world checked against the question? | no | contract checks: missing driver, missing or wrong trajectory, duration, magnitude, direction, unit, double counting |
| Can a model choose or propose an actor's action? | no | yes, one central call; validated before execution; manual choices win |
| Are model calls bounded per run? | hourly provider limit only | per-world budget, scheduler, logged skips, never exceeded |
| Is waiting explained? | gap flags | per-period state: equilibrium, rational waiting, delayed effects, exhaustion, missing actions, repeated, stagnation, broken structure |
| Provenance of causal links | none | measured / user / estimated / AI hypothesis, status and history |
| Evidence | none in worlds | registry, conflicts, revision proposals |
| Why and what-if | branch comparison | per-period explanation; counterfactual branch replay |
| Alternative futures | qualitative foresight only | executable branches with the same driver and a comparison without probabilities |
| Offline results | — | identical to 1.7 (tested) |

## Pending

1. ~~Arm A and live arm C on the six questions~~ done with the session model, see [LIVE.md](LIVE.md); still pending
   with the production provider and a weaker model.
2. Blind rating of realism, usefulness, unsupported claims and emergent consequences by people who did not build the
   worlds.
3. Any accuracy claim, which needs prospective questions with real outcomes (see the evidence-dossier pilot); earlier
   results showed the engine did not improve forecasts, and nothing here changes that.
