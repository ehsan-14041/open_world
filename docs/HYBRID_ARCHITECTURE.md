# Open World 1.8 hybrid architecture

Branch `feature/hybrid-world-1-8`, based on `feature/industry-foresight` at `d43dc06` (Open World 1.7.0 beta), the
newest application branch on 2026-12-22.

## Assessment before implementation

**Existing capabilities reused.** The PHP engine (`deploy/world/`) already has: worlds of 3–20 index variables with
weighted, delayed links (`generative.php`); per-actor goals, budgets, resource flows, temporary priorities and a
numeric option scorer with peer responses (`dynamics.php`, `strategy.php`, `reactions.php`); gradual trends with
curves (`dynTrends`); validated structural reviews for factors, actors, actions, assumptions and events
(`evolution.php`: `evCheck`, `evInstall`, `world_review`, `world_discover`); immutable per-period snapshots and forks
(`gwSave`, `world_frames`); branch comparison (`evCompare`); sensitivity screens; a qualitative three-path industry
foresight tool (`foresight.php`); a run journal with secret-free diagnostics (`runs.php`); and one tool registry used by
both the web API and MCP (`toolspec` → `executeTool`).

**Limitations found.** Model calls happen on explicit requests or `evolve=true`, with no scheduler, no per-run budget
and no record of skipped calls. Decisions are purely numeric; a model cannot select, propose or decline. Actors have a
four-entry action memory and free-text beliefs, with no information boundaries. Nothing checks that a built world
answers the question asked (the Luna case turned a three-year decline into a time-zero shock). Causal weights have
no provenance or status. There is no evidence registry, no counterfactual tool, and foresight paths cannot be run.

**Historical constraints carried into the design.** The engine did not improve forecasts (Brier 0.280 against 0.270
for the model alone); calibrated coefficients did worse than simple regression; separate actor seats lost to one
narrator; better narratives did not mean better predictions. So: one central call, never one per actor; the model
proposes and the deterministic layer disposes; no new numeric machinery is presented as accuracy; nothing is called a
probability.

## Layers

| layer | role | where |
|---|---|---|
| generative | one central model call per triggered period: actor decisions, structural proposals, consequences, uncertainties | `hwPrompt`, `hwCall` |
| deterministic | the only path that changes state: `gwMenus` scores, `gwAdvance` executes, trends, delays, budgets | unchanged 1.7 code |
| evidence and validation | scenario contract, proposal validation, evidence registry and conflicts, reality checks | `hwContract*`, `hwValidate*`, `hwEvidence`, `hwChecks` |

Offline mode (the default for existing and imported worlds) makes zero calls and gives exactly the 1.7 result (tested).

## Main pieces (`deploy/world/hybrid.php`)

- **Scenario contract.** `world_hybrid_preview` reads driver, direction, magnitude, gradual or instant, duration and
  time unit from the question (English and Persian, number words included) without a model call. The user corrects and
  confirms it. `world_hybrid_create` requires a confirmed contract, asks the model to mark the driver, then checks the
  trajectory and repairs it deterministically (for example a time-zero shock becomes the contract's 36-period trend).
  Checks: missing driver, missing trajectory, duration, magnitude and direction mismatch, unit mismatch, double counting,
  index-versus-percent confusion.
- **Scheduler.** Each period is classified: equilibrium, waiting for delayed effects, rational waiting, resource
  exhaustion, missing actions, repeated actions, unexplained stagnation, broken structure, active. Modes decide which
  states and events trigger a call (scheduled reviews every 6 / 3 / 1 periods, shocks, evidence conflicts, thresholds).
  Waiting is never a trigger by itself. A hard call budget per world (defaults 4 / 10 / 24, maximum 40); skipped calls
  are logged, never silently exceeded.
- **Hybrid decisions.** The model sees, per actor, its own private view (objectives, budget, beliefs, known and unknown
  information, observed memories, options with deterministic scores) plus a public section without anyone's private
  data. It may accept, select another option, propose an affordable new action, wait or change objectives. Each decision
  is validated: actor exists, no duplicates, affordable, valid schema, no duplicate action names, menu limits, manual
  user choices win, and reasons that quote another actor's private objective are rejected as knowledge violations.
  Rejections are recorded with reasons; the numeric pick is used instead.
- **Dossiers and memory.** Optional dossiers with every item labelled verified, user, ai_hypothesis, simulated,
  inferred or unknown; "verified" requires an evidence id. Bounded episodic memory (10 items: period, event,
  interpretation, consequence, relevance, observed) with deterministic compaction by relevance.
- **Structural evolution.** Proposals (factor, actor, action, assumption, event, relationship, qualitative) go through
  PROPOSED → VALIDATED or REJECTED → ACCEPTED → APPLIED, carrying why, contributors, affected actors, support,
  speculative flag and what would invalidate them. User acceptance applies them on a new branch; configured
  auto-accept kinds apply in place and are logged. Relationship changes (strengthen, weaken, reverse, deactivate,
  obsolete) take effect from a stated later period; earlier snapshots keep their weights. Qualitative links stay
  qualitative. Edge provenance: measured, user_defined, estimated or ai_hypothesis.
- **Consequences.** Model-proposed consequences of order 1–3 with cause, mechanism, affected entity, time range,
  assumption, competing explanation, indicator and uncertainty; bounded at 24 and labelled as hypotheses.
- **Evidence.** Registry with source, date, description, affected assumptions, reliability, scope, time relevance and
  verification status. Optional claims (link sign, variable direction) are checked against the world; a conflict
  creates a validated revision proposal and never edits the world by itself. Adapters for Data Scout, AtlasCore and
  DashNews are declared as not connected; no endpoints are assumed.
- **Explanations and counterfactuals.** `world_explain_event` decomposes a period's change into trends, delayed effects
  (with link provenance), events and actions (with who decided and why). `world_counterfactual` replays from the period
  before, without an action or event, on a new branch, using the recorded choices of everyone else.
- **Alternative futures.** `world_futures` builds a reference and up to three branches that differ in assumptions
  (link weights, non-driver trends, budgets, flows, events) while the primary driver stays fixed, runs them offline and
  compares common and divergent outcomes, turning points, assumption differences, goal distances and options that help
  in every branch. No probabilities.
- **Reports and checks.** `world_validate` and `world_export_report` (JSON plus Markdown).

## Compatibility and storage

No database migration: everything new lives in the per-period JSON snapshot and is filled with defaults on load
(`hwEnsure`). Existing worlds, revision checks, ownership isolation, the journal and the provider settings are
unchanged. The only edits to existing files are the tool registration in `generative.php` and a `mode` enum in the
shared schema in `core.php`.
