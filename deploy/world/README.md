# Open World 1.8.0 beta

Upload the PHP, JS, CSS and .htaccess files in this directory to one folder. For first install rename config-start.php to config.php and set a random admin password of at least 16 characters. Keep config.php and private storage when upgrading. Back up the database first. Use HTTPS, PHP 8.1+, sessions, PDO SQLite and curl for providers. The storage folder must be writable and outside the public web root. Keep the installation path stable for automatic storage discovery. Use Settings for AvalAI, Gemini and the MCP bearer token. Use mcp.php for Streamable HTTP. Never commit secrets.

Start from a scenario with world_create, world_demo, or supply a model without provider access via world_import. Inspect menus and gaps in world_preview. Send id and revision for writes. world_design turns a note into a proposed edit using the configured model. Pass edit to world_edit for a free preview. Set commit=true to fork, execute=true to run a custom action once alongside choices for other actors. Other actions added with world_edit stay pinned across refreshes (up to 4). Existing events already queued retain their original effects. Use world_review and world_apply_review to select changes or world_step with evolve=true for automatic paid reviews. Use world_compare on branches at equal times.

Test from repository root with php tests/world_php/general.php. It exercises four hypothetical domains using in-memory SQLite. Example models and the API share the same validation. Initial worlds have 3–12 variables and 2–6 actors. Growth caps are 20 variables, 40 links, 10 actors and 8 actions per actor plus waiting. Impacts are illustrative index movements. Scores consider immediate goals, network, risk, resource cost and recent repetition. Delays affect transitions but actors do not optimize the full future. Gap flags are prompts for review, not evidence. Compare uncertain assumptions before using results.

## Upgrade from 1.7

1. Back up the storage folder (the SQLite database) and `config.php`.
2. Upload every file from this package over the old ones. The package contains no `config.php`, database or keys, so
   your password, provider keys, MCP token, invite code and saved worlds are untouched.
3. Open the site and sign in. No migration runs: 1.8 stores its new fields inside each period's JSON and fills defaults
   when an older world is opened. Older worlds open in offline mode and behave exactly as in 1.7.
4. Rollback: upload the 1.7 files again. Worlds saved by 1.8 open and advance in 1.7 (tested), which ignores the extra
   fields. Relationship changes that 1.8 scheduled for a later period are not applied by 1.7.

## 1.8 hybrid research

"New research" asks one question. The free first step reads it into a scenario contract (driver, direction, size,
gradual or instant, duration, period unit) that you correct before anything runs. Building the world costs one model
call; alternatively attach the contract to a saved world at no cost. Modes set a hard call budget per world: offline 0,
economical 4, balanced 10, deep 24 (maximum 40). The model is consulted only when the scheduler sees a reason (scheduled
review, shock, conflicting evidence, stagnation in deeper modes), proposes decisions and structural changes in one central
call, and every proposal is validated before the deterministic engine executes it. Failed or malformed replies leave the
period deterministic and are recorded. The result page answers what happened, why, what next, which assumptions matter,
what to monitor and which decisions are available, with expandable timeline, causal links, actors, emerging changes,
alternative futures, evidence and diagnostics, plus print, Markdown and JSON export. Results are conditional
simulations, not forecasts. Architecture: [docs/HYBRID_ARCHITECTURE.md](../../docs/HYBRID_ARCHITECTURE.md). MCP:
[docs/HYBRID_MCP.md](../../docs/HYBRID_MCP.md). Evaluation: [reports/hybrid_world/RESULTS.md](../../reports/hybrid_world/RESULTS.md).
Run `php tests/world_php/hybrid.php` for the offline checks.

## Reproducible experiments

[GPT-6 Luna review and goal semantics](../../reports/luna_world/RESULTS.md) covers the 20-week replay, limitations and offline regression checks.

## 1.3 rules

Try the island example without a key. At four periods the operator trains staff. At one period it waits. Compare both by previewing and saving a new branch. Existing snapshots retain exact goals, horizon one and +1/+4 resource recovery unless edited.

Use world_rules with id, revision, horizon (1–5), actors and trends. Preview is free. Repeat with commit=true to fork. Each actor row is [index, goals, [income, upkeep, waitBonus]]. Goal forms are [index, target, "min" | "max" | "exact"] and [index, low, "range", high]. Flows settle after action costs, budgets clamp to 0–100. Each trend [node, totalDelta, periods, curve] starts next period. Curves include linear, early, late and step at the end. Use zero delta to stop it. Other effects can offset it. Trends preserve previous queued effects.

Scores use discounted mean goal progress (factor 0.85) for one action then waiting versus waiting throughout. Other actors hold still during scoring. Actual choices remain simultaneous. This does not optimize future sequences. No news or live calibration is implied.

Run php tests/world_php/dynamics.php and php tests/world_php/general.php plus python3 research/luna_world/replay.py. The replay now passes goal modes directly to the production scorer. Six new mechanical test cases exercise trends, four prior worlds test compatibility and the five Luna variants replay stored responses. These are not independent forecasts.

## 1.4 peer responses

Try Two shops without a key. Compare advertising with waiting, then switch peer behavior in World rules. Newly AI-generated worlds enable responses. Older worlds and imports without responses retain the passive mode. Set responses=true in world_rules and use a horizon of 2–5. Preview first, then commit=true to fork.

For scoring, peers wait on the first step. They then see the resulting state and use one-step choices each period, including budgets and memory. The focal actor waits after the initial action. Both the action and wait paths allow responses. Actual decisions still resolve simultaneously. passive_pick shows what the old model would recommend in the same state. This is a deterministic sensitivity check, not an equilibrium solver.

world_reactions accepts id, revision, actor and option. Optional peers pairs override the first step for other actors in both paths. It returns trial, control, changed_responses and final index delta without writes or model calls. First-step overrides apply to this comparison only. Indices refer to world_preview menus.

Run php tests/world_php/reactions.php. With the archived Luna inputs and horizon four, the two 20-step paths had 59 and 57 waits. Eight of the 80 recommendations on the response path differed from passive recommendations evaluated at those same states. No new model calls were made. These differences do not demonstrate improved predictive accuracy.

## 1.5 decisions and discovery

The island example now switches the operator's goal at demand 115. In World rules use a temporary goal per actor. For world_import set actor.priority to [triggerNode,"gte" or "lte",threshold,replacementGoal]. In world_rules append it to the actor row, or append [] to clear it. At each decision the current priority stays fixed while scoring that actor's alternatives. It is checked again at the next decision. Threshold crossings are recorded in record.priority_changes.

Menus show active_goals, wait_cost and opportunity_cost per available choice. These are differences from the best affordable score including friction, repetition and relationships. Waiting has zero opportunity cost whenever it ties for best. This is a score, not a cash loss.

world_plan compares a single step with manual choices hidden or announced. Use world_step with the same choices and announce=true to commit announcements. Without pre-step review, values should match the preview. If evolve=true changes the world first, decisions are recalculated. Announcements expire after the step. Manual choices remain simultaneous by default.

world_outlook compares an opening move with sustained waiting by that actor over 1–5 periods. Optional peers are manual choices for step one. Everyone free to choose recalculates each step, including resource settlement, trends, queued effects and changing priorities. This preview does not call a model or save state. It is a rollout, not an exhaustive strategy search. world_reactions still isolates a single action.

world_preview signals highlight indices without active stakeholder goals that moved by at least five points or could move that far under waiting. This threshold is a heuristic. world_discover requests a paid model hypothesis or no actor, subject to normal review limits. Inspect the proposed actor before world_apply_review. The offline checks do not measure live provider quality.

Run php tests/world_php/strategy.php for threshold crossing and reversion, hidden vs announced orders, score gaps, emerging stakeholder signals and multi-period planning. Existing general, dynamics, reactions and archived Luna tests remain separate.

## 1.6 sensitivity and uncertainty

Open the Persian Luna example for a six-week offline replay. In any current world choose a target, period count and threshold, then screen links or enter 1–3 assumptions. The browser can export all results and fork the chosen settings at the original period. For exact replay advance with automatic decisions and AI reviews off. The scenario starts after the cost change. It does not model the preceding three-year transition.

- world_screen tests causal weights separately within ±0.25, clipped to [-1, 1]. Follow next as start until null. The UI screens all pages and selects up to three positive spans. Screening can miss interactions. It does not screen delays, budgets or flows automatically.
- world_sensitivity takes id, revision, target, periods (1–12), threshold (integer 0–200) and axes. Each row contains kind, zero-based index, low, high and optional source text. Use weight or delay for edges and budget, income or upkeep for actors. Ranges must include the current value. Unique low, current and high values form a full grid with at most 27 paths. Each run reuses the actual transition and planning rules. Pinned options remain available. No manual overrides or AI calls. Previously queued impacts keep their original size and arrival time.
- world_variant takes id, revision and the settings from a run. It previews by default. With commit=true it forks if something changes. The source note is retained in the audit trail. The browser disables automatic AI calls when opening this branch.

For each assumption, fix all other levels, compute the max minus min final index, then average these spreads over matched groups. A flip means both sides of the final >= threshold test occur in a matched group. Counts represent deterministic scenarios, not probabilities. Estimates depend on ranges, horizon, available actions and assumptions about others. Endpoint ranks may mask transient impacts. An eight-second computation guard rejects incomplete analyses. Reduce horizon, page size or axis count when needed.

Run php tests/world_php/sensitivity.php for an analytically checkable two-batch example and a replay of the archived Luna data. The archived inputs are duplicated in sensitivity.js for standalone PHP hosting.

## 1.6.1 diagnostics and reading view

The default view shows the largest changes, contributing actions and the next pending effect. Advanced view exposes the full controls. Model review is opt-in. Simple advances run locally on the PHP host. Creating a world still calls the selected model.

Run history shows up to 60 entries for the current owner. MCP operations share the admin history. The SQLite journal in private storage is created automatically. Entries expire after seven days and are pruned on the next logged operation, with a shared cap of 1000. JSON exports contain operation, time, stage, provider/model, transport timing and error codes. They omit scenario text, model output and keys. Check metadata before sharing.

HTTP 0 means no HTTP status was received. Inspect cURL and timing in the report. Provider HTTP 429 and the installation limit (40 model attempts per hour, including failed attempts) are separate. No automatic retry. Connection and total limits are 8 and 40 seconds. A shorter hosting timeout can interrupt processing. Stage polling uses the same PHP host without contacting the model and requires a free PHP worker.

## Industry futures

The home screen opens with a question and a horizon. Free simulation remains in the adjacent tab. The bilingual video advertising example is static and needs no provider. For a custom comparison, configure the existing provider and call the paid MCP tool once, for example:

    world_foresight {"question":"How would a halving of production costs affect small video studios in Iran?","years":3,"lang":"en"}

Choose 1, 3, 5 or 10 years. Optional context accepts 800 characters of observations or assumptions. The result is a qualitative model response, with no external retrieval or calibrated probabilities. The client keeps the latest report in memory until reload or logout. Print to retain a copy. Transferring a path prepares an editable scenario with its condition. Creating the world requires a separate call. The simulation defines its own time step and does not verify the forecast.
