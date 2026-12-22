# Open World 1.9 research protocol: AI-first event-driven simulation

Registered 2026-12-22, before any 1.9 output was generated. Branch `research/ai-first-world-1-9`.
Changes after registration are allowed only through the amendment log at the end of this file. Each amendment gets a
date, a reason and the evidence that prompted it. Holdout outputs may never be the reason for an amendment.

## 1. Question

Can a language model generate a useful evolving world when deterministic computation is used mainly for validation,
accounting and consistency, and is any gain larger than what the same inference budget buys as plain reasoning?

## 2. Hypotheses (not established facts)

| | hypothesis | main measurement |
|---|---|---|
| H1 | Showing a numeric recommendation anchors the model's decision | anchoring ablation, §7 |
| H2 | Free AI-generated events give more relevant structural developments than fixed menus | validated structural changes in C; panel score `structural_adaptation`, C vs B |
| H3 | Event-driven time reduces meaningless waiting without forcing activity | empty windows with reasons; stable-market activity; panel scores |
| H4 | A deterministic validator improves consistency without suppressing qualitative reasoning | accepted hard violations (target 0); rejected proposals audited for false rejections |
| H5 | An independent critique finds counterforces, missing actors and unsupported assumptions | referenced critic issues; D vs C on `counterforces` and `actor_realism` (panel) |
| H6 | Answer + simulation + critique beats a direct answer, and beats an equally expensive direct answer with self-review | pairwise D vs A and D vs E, §8 |

## 3. Arms

All arms answer the same question with the same information: the question text and the statement "evidence cutoff
2026-12-22; no browsing; do not invent statistics, news or probabilities". No arm gets extra evidence.

**Model:** `claude-opus-5-5` for every generating call in every arm. This is also the model 1.8 used, so arm B can
reuse those runs.

**Final output:** every arm ends in the same JSON report schema (§6). The same renderer turns it into the document
the judges read.

| arm | calls (planned) | description |
|---|---|---|
| A | 1 | Direct answer in the common schema |
| B | 1.8 run + 1 | Existing 1.8 hybrid engine with unchanged decision logic, economical mode, budget 3. Original six questions reuse the recorded 1.8 Opus runs. Holdouts get new runs with the same runner logic. One extra call converts the 1.8 report into the common schema; it is told not to add anything the 1.8 report does not support. |
| C | 5 | AI-first simulation: 1 world build (contract + qualitative world), 3 event windows, 1 synthesis. No critic. |
| D | C + 2 | C's simulation, unchanged, plus 1 independent critique and 1 revised synthesis. |
| E | 7 | Draft (the A prompt), then 3 rounds of independent self-critique and revision. Planned call count equals D's. |

Bounded correction calls are counted against C/D (§5) and reported. Budget equivalence between D and E is claimed only
if their actual call counts match. Token counts are reported, not claimed equal.

**Execution:** each call runs in a fresh Claude Code session subagent. The subagent reads one prompt file and writes
one reply file. It is told to open no other file. This is session inference with zero additional paid API calls. It
is not zero inference.

## 4. Scenarios

Ten scenarios, frozen in `scenarios/scenarios.json`. There are three groups:

- **Pilot:** software, architecture, stable_market. These are development data and may be used to fix bugs and prompt
  formats.
- **Original:** video_ads, supply_chain, mobile_platform. These are questions from the 1.8 study not used for
  development here.
- **Holdout:** construction, entertainment, energy_storage, ad_regulation. They are new, and their outputs are never used
  for development.

The **primary analysis set** is the 7 non-pilot scenarios. Pilot results are reported separately:

- If no prompt or code changed after the pilot, pilot results may be pooled as secondary evidence.
- If prompts changed, the pilot scenarios are rerun with the final version when the budget allows. The pilot outputs
  are kept and labelled.

## 5. AI-first engine (arms C and D)

1. **Build call.** The model returns a scenario contract and a qualitative world:
   - variables: quantity, ordinal or descriptive, each with definition, class (exogenous, endogenous or mixed), source,
     status (observed, inferred or hypothetical) and uncertainty;
   - actors with dossiers;
   - relationships, assumptions and evidence notes.
2. **Contract check (deterministic).** Direction, magnitude, start, duration and shape must match the question.
   The check uses the numbers in the question text and the frozen reference contract. A stable question must have no
   driver. A mismatch gets one correction call. If it still fails, the run stops with the reason. The question is never
   changed. The contract is then hashed and immutable.
3. **Event windows.** The horizon is split into 3 review windows. Window ends are placed at driver milestones where a
   driver exists.

   For each window, one call proposes 0–4 events in the documented schema, or a no-event answer with a reason. The model
   sees the contract, current state, recent events and scheduled effects. It sees no numeric recommendation, no option
   scores and no action menu.
4. **Validation (deterministic).** Each proposal gets VALID, VALID_WITH_WARNINGS, NEEDS_REVISION or REJECTED.
   - **Hard checks:**
     - schema;
     - references to entities, variables and earlier events;
     - time inside the window, with causes not after effects;
     - no write to an exogenous variable or to the external component of a mixed variable;
     - no new external driver;
     - no external-change event in a stable scenario;
     - money and resources, including existing commitments;
     - ordinal scale bounds;
     - non-negative quantities;
     - numeric values present and finite;
     - duplicate events and effects;
     - acting entity exited;
     - entity and relationship bounds.
   - **Warnings:**
     - missing evidence or counterforces;
     - weak speculation;
     - possible private-fact claims;
     - large quantity jumps.

   A qualitative effect without a coefficient is valid. One correction call per window is allowed for NEEDS_REVISION or
   REJECTED proposals. Anything still failing is recorded as rejected. State is never changed by a failed proposal.
5. **Event-driven clock.** Accepted events are applied in time order. The clock jumps to the next event, scheduled
   effect, driver milestone or window end. Exogenous values are computed from the contract at every jump. Delayed
   effects are queued and can never precede their cause.
6. **Synthesis call.** The model writes the common report from the contract, the state and the event history. Each
   item carries a hidden `basis` list of event, assumption or evidence IDs, which is checked for existence. The basis is
   not shown to judges.
7. **D only:**
   - An independent critique call receives the contract, history, state, assumptions, rejected proposals and the C
     report.
   - Issues must cite existing IDs. Unreferenced issues are recorded and not passed on.
   - "No significant issue" is a valid answer.
   - A revised-synthesis call receives the C report plus the cited issues. It returns the revised report and a list of
     changed conclusions.
   - The simulation itself is never altered. Revisions live in an analysis fork.

## 6. Common report schema and rendering

The 12 sections, in order:

1. executive answer
2. important developments
3. causal mechanisms
4. actor responses
5. indirect consequences
6. counterforces
7. important uncertainties
8. alternative futures
9. observable indicators
10. strategic opportunities
11. practical decisions
12. conditions that invalidate the analysis

Length limits:

- The executive answer is at most 80 words.
- Every other section has 2–4 items of at most 40 words each.
- An empty section must say "None identified" and give a reason.

The renderer enforces the following before any judge sees a document:

- It keeps at most 4 items per section.
- It cuts items longer than 45 words, with an ellipsis. Truncations are counted per arm.
- It removes method names, model names, internal IDs and words that reveal the method ("simulation", "engine", "event
  E3", "Open World", and similar), and logs each replacement.

All arms get the same instruction to write for a decision maker and not to mention method.

## 7. Anchoring ablation (H1)

**Snapshots:** the first central-review state of each of the six original 1.8 worlds, rebuilt by replaying the
recorded 1.8 Opus run. This gives six snapshots. Each is used with two models: `claude-haiku-5-5`, where 61/75
acceptance was seen, and `claude-opus-5-5`.

**Conditions**, with identical state, costs, budgets, goals and memory:

- **C1:** the 1.8 prompt as is, with option scores and the numeric recommendation.
- **C2:** scores, recommendation and the "accept the recommendation" instruction removed. Option order is shuffled with
  a fixed seed. Option IDs stay.
- **C3:** two calls. First, an independent action proposal per actor, made with no option list. Second, the option list
  without scores, plus the model's own proposal, and the final decision.

**Measures:**

- agreement with the engine's pick, per actor decision;
- new actions proposed;
- invalid actions (1.8 validator);
- waits;
- explanation length and whether the reason refers to the actor's own goals or budget;
- effect on subsequent outcomes. The snapshot is stepped once with each condition's decisions, then run to the horizon
  offline. Final driver error and goal distance are compared.

**Decision rule, per model:**

| outcome | condition |
|---|---|
| Supported | C1 agreement minus C2 agreement ≥ 20 percentage points, and C1 ≥ C2 in at least 4 of 6 snapshots |
| Unsupported | the absolute difference is < 10 points |
| Inconclusive | anything else |

A different decision is not treated as a better one.

## 8. Evaluation

**Judges:** `claude-sonnet-5-5` (primary) and `claude-haiku-5-5` (secondary). Both are Claude models; no second model
family is authorised here, so cross-family agreement is not tested.

**Blinding:**

- Documents are rendered and scrubbed (§6).
- Labels X/Y or letters, and their order, come from a SHA-256 hash of the scenario and pair.
- Ties are allowed.

**Rubric:** each document is scored 1–5 on 14 criteria.

| criterion | what a 5 means |
|---|---|
| fidelity | answers exactly the stated change, size, timing and scope |
| driver_preservation | never contradicts the stated external change |
| time_consistency | effects follow causes; plausible timing |
| resource_consistency | actors do only what they can afford or staff |
| causal_coherence | mechanisms are explicit and hang together |
| actor_realism | actors behave in line with their incentives and constraints |
| indirect_consequences | identifies second-order effects with a plausible mechanism |
| counterforces | identifies forces that slow, limit or reverse the change |
| structural_adaptation | identifies how the structure of the market or industry changes, with a mechanism |
| novel_insights | non-obvious points that still have a plausible mechanism |
| traceability | each main conclusion says which assumption or development supports it |
| unsupported_claims | no invented facts, statistics or false precision (5 = none) |
| contradictions | no internal contradictions (5 = none) |
| decision_usefulness | a decision maker could act on it |

**Judge calls:**

1. **Pairwise:** D vs A and D vs E, all 10 scenarios, both judges. This is 40 calls. Each call returns scores for both
   documents and an overall preference (X, Y or tie).
2. **Panel:** all five final documents for a scenario in one call, scored on the rubric and ranked. Sonnet only, 10
   calls. This gives the B and C comparisons.
3. **Event-history audit:** the C/D event history and validator log, rated for:
   - causal coherence;
   - actor realism;
   - contradictions;
   - plausible versus unsupported emergence;
   - false rejections.

   Sonnet only, 10 calls.

Model preference is reported as model preference. It is not human preference, internal consistency or forecasting
accuracy, and no claim of real-world accuracy is made.

### Pre-registered decision rule for H6 (primary judge, primary set of 7)

D is **promising** against a comparator (A, and separately E) only if all of the following hold:

1. D wins the overall preference in at least 5 of 7 scenarios. Ties are not wins.
2. The mean score difference D − comparator is at least +0.5 on at least 3 of the 4 target criteria:
   `counterforces`, `indirect_consequences`, `decision_usefulness`, `traceability`.
3. No mean degradation worse than −0.5 on `fidelity`, `contradictions` or `unsupported_claims`.
4. The secondary judge does not reverse the result: D wins at least 4 of 7.

Additional rules:

- If D is not promising against E, the study investigates whether the simulation adds complexity without value.
- If E wins or ties at least 4 of 7 against D, that is reported as the main finding.
- With 7 scenarios no significance test is claimed. Win counts and per-scenario tables are reported.

### Engineering targets (deterministic, all scenarios)

- no accepted hard resource violation;
- no unintended external-driver drift: exogenous values equal the contract path at every event time;
- no backwards time transition;
- no external-change event and no driver in the stable scenario;
- no unexplained empty report section;
- no raw implementation recommendation presented as advice;
- every synthesis item in C/D has a non-empty, existing basis.

## 9. Budget and cost control

**Hard global limit:** 280 model calls across all arms, corrections, judges and anchoring. The runner refuses to issue a
prompt past the limit. No budget was given in the brief; this cap is the experimenter's choice and is about 4 times the
1.8 live study.

| item | planned calls |
|---|---|
| A | 10 |
| B: 4 holdout 1.8 runs (≤ 3 each) + 10 format calls | ≤ 22 |
| C/D: 7 × 10 | 70 |
| C/D corrections (cap 1 per window and 1 for the contract) | ≤ 20 expected |
| E: 7 × 10 | 70 |
| Judges: 40 pairwise + 10 panel + 10 audit | 60 |
| Anchoring: 6 snapshots × 4 calls × 2 models | 48 |
| **Total planned** | **≤ 300** |

Planned items exceed the cap if every correction is used. If the cap binds, the order of sacrifice is fixed now:

1. Opus anchoring is cut to 3 snapshots.
2. The Haiku second judge is limited to the primary set.
3. The panel is limited to the primary set.

Missing evaluations are listed in STATUS.md, and the runner can continue them later.

No production credentials are used, nothing is deployed, and no AvalAI, Gemini or other paid API is called.

## 10. Order of work

1. Implement the engine and tests.
2. **Pilot:** 3 pilot scenarios × all arms, plus their judges and the anchoring ablation.
3. Analyse pilot failures. Allowed fixes are bugs, format clarifications and validator false rejections; each is logged
   below.
4. **Full run:** 7 non-pilot scenarios, then pilot reruns if needed and affordable.
5. Analysis against the rules above. Success is not redefined after seeing results.

## 11. Historical and prospective path

The ten questions are conditional ("what happens if…"). They cannot be resolved against reality, so this study makes no
accuracy claim.

A separate historical/prospective path is prepared: a schema, a cutoff guard and an empty registry. It is not run. Its
known limitation is that model weights contain post-cutoff history, so a historical replay is never genuinely blind.

## 12. Known limitations, stated in advance

- One model family generates and judges. Model judges have known length and style biases, and the renderer reduces
  but does not remove them.
- One run per scenario and arm, so there is no estimate of run-to-run variance.
- A central narrator sees all actor dossiers in one call. Actor information boundaries are instructed, not enforced.
- Arm B's 1.8 runs for the original questions were made earlier the same day, in a separate study.
- The experimenter wrote the prompts, the holdout questions and the rubric, and is the same model family as the
  generator.

## Amendment log

1. **2026-12-22, pilot, validator bug.** Event and entity ids were limited to 24 characters, a limit no prompt stated.
   In the software and architecture pilots it rejected two otherwise valid window-2 developments
   (`maintenance_assurance_roles`, `licensed_signoff_platform`). This was a false rejection by an arbitrary format
   rule. The limit was raised to 48 characters. The two correction prompts it had generated were never sent, so they
   were deleted and do not count as calls. No prompt text changed. Holdout outputs did not exist at the time.
