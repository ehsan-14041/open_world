# Living Foresight 2.0: MCP

The endpoint is `mcp.php` (Streamable HTTP, JSON-RPC 2.0), as in 1.8. Authenticate with the bearer token from Settings.
The server version is `2.1.1-beta`.

## Temporary test connection

In Settings, "Let Claude test this site" downloads `open-world-test.json` (address, token, expiry). It is meant for a tester
who should not hold the admin token:

- it expires after 24 hours, and creating a new file or revoking it ends the old one at once;
- it works in its own empty workspace and cannot read the owner's projects;
- it can use the research, evidence, opportunity, forecast and decision tools plus `site_check`, but not settings, keys or
  the older engines;
- it can make at most 10 model calls in total, failed calls included, inside the normal daily budget.

`python tools/site_test.py open-world-test.json` runs the free checks. `--deep "question"` adds one real deep analysis.

## Conventions

- Tools marked **paid** call the configured provider (AvalAI or Gemini) and count against the daily call budget.
  Their descriptions start with `PAID` and state the number of calls.
  - `research_refresh` is free unless `paid=true`.
  - `research_change_assumption` is free; the re-analysis it prepares is paid.
- Free tools carry `readOnlyHint` when they do not write. Paid tools carry `openWorldHint`.
- Before `research_run`, call `research_preview`. It is free and returns the expected and maximum calls for each mode,
  the remaining daily budget and any blockers.
- `research_run` executes the first stage. Call `research_continue` until `done:true`. Each call runs at most one
  stage, so a client can stop at any point. A failed stage leaves the job `failed` and resumable.
- Pass `idempotency_key` to `research_run` so a retried request cannot start a second job.
- Write tools that change a project take `revision`. A stale revision is rejected, so concurrent edits never
  overwrite each other.
- Forecast probabilities are accepted only from the caller (`forecast_create`). The system never generates them.
  Resolve forecasts only with observed outcomes.

## Typical flow

1. `research_create {question}`
2. `research_preview {project}`
3. `research_run {project, revision, mode, idempotency_key}`, then `research_continue` until done
4. `research_get` / `research_export {format: markdown}`
5. `research_explain_claim {project, section, index}`
6. `evidence_add` / `evidence_import`, then `research_refresh {paid: true, apply: true}`
7. `forecast_create` → `forecast_review {action: open}` → later `forecast_resolve`
8. `decision_record` → later `decision_review`

## Tools

| Tool | Cost | Description |
|---|---|---|
| `research_create` | free | Create a research project (DRAFT) from a question. Free. Optional user assumptions are recorded as USER_PROVIDED. |
| `research_interpret` | paid | PAID: calls the configured model. 1 call. Interpret the question: scope, horizon, proposed assumptions and only the follow-up questions that would materially change the analysis. Proposed assumptions are stored as UNVERIFIED. |
| `research_preview` | free | Free. Show interpretation, assumptions, mode, the exact number of model calls the run will use (expected and maximum) and remaining budget. |
| `research_run` | paid | PAID: calls the configured model. Start an analysis job and execute its first stage. The call count is fixed by the mode (see research_preview). Continue with research_continue. idempotency_key prevents duplicate jobs. |
| `research_continue` | paid | PAID: calls the configured model. Execute the next stage of the latest job (one model call at most). Resumes after interruption. |
| `research_get` | free | Free. Full project: assumptions, versions, current report, job progress and counts. |
| `research_list` | free | Free. List projects, newest first. 25 per page. |
| `research_archive` | free | Free. Archive (or restore) a project. Nothing is deleted. |
| `research_duplicate` | free | Free. Copy a project with its assumptions and current analysis. fork=true marks it for re-analysis under changed assumptions. |
| `research_compare` | free | Free. Deterministic section-by-section comparison of two versions of one project (default: previous vs current). |
| `research_export` | free | Free. Export the current analysis: html (printable, print to PDF), markdown, json, or csv (forecast ledger). |
| `research_assumptions` | free | Free. List assumptions, or add one (USER_PROVIDED) or set the status of one. |
| `research_change_assumption` | free | Free to record; the re-analysis it prepares is PAID. Supersede or invalidate an assumption (optionally replacing it). The project moves to NEEDS_REVIEW; run research_run with the returned trigger to create a new version. History is never overwritten. |
| `research_explain_claim` | free | Free. Why a claim was made: its stated basis, resolved evidence and assumption references, and what would change it. |
| `research_counterfactual` | paid | PAID: calls the configured model. Fork the project with one assumption reversed or replaced, then analyse the fork (Quick mode, 2 calls) and compare. The original is unchanged. |
| `research_reverse` | paid | PAID: calls the configured model. 1 call. Reverse foresight: preconditions, pathways, signposts and blockers for a desired or feared future state. Saved to the project as a new version extra. |
| `research_consequences` | free | Free. Consequence graph of the current version: nodes (direct, second, third order) and links. |
| `research_monitor` | free | Free. Turn monitoring on or off and choose what to watch. Monitoring never triggers paid calls by itself. |
| `research_refresh` | paid | Check whether project evidence changed since the current version. No new evidence → NO_MATERIAL_CHANGE with 0 calls. With new evidence and paid=true: 1 call classifies the update; apply=true adds a partial revision (1 more call) as a new version. |
| `research_changes` | free | Free. Update history of a project (what changed, why, which version). |
| `research_demo` | free | Free. Create an offline demonstration project from a bundled fixture (no model call; clearly labelled as a demo). |
| `opportunity_discover` | paid | PAID: calls the configured model. 1 call. Discover opportunities from the current analysis under your constraints (skills, budget, geography, time). No invented market sizes or scores. Saved as a new version. |
| `opportunity_list` | free | Free. Opportunities in the current version. |
| `opportunity_compare` | free | Free. Side-by-side fields of selected opportunities (by index). No aggregate score. |
| `opportunity_experiment` | free | Free. Turn an opportunity's first experiment into a falsifiable DRAFT forecast and a decision-journal entry. |
| `evidence_add` | free | Free. Add one evidence item. Model output is never verified automatically; kind model_inference and hypothetical stay unverified. |
| `evidence_import` | free | Free. Import up to 100 items from JSON or CSV text (columns: title,content,source,url,published,kind). Imported text is stored as untrusted data and never executed. |
| `evidence_search` | free | Free. Search evidence titles and content. |
| `evidence_list` | free | Free. List evidence, newest first. |
| `evidence_verify` | free | Free. Record a human verification decision for an evidence item. |
| `evidence_conflicts` | free | Free. List conflicts, or record one between two items. Conflicts stay visible until resolved by a person. |
| `forecast_create` | free | Free. Add a forecast to the ledger as DRAFT. Probability is optional and only ever user-entered. |
| `forecast_list` | free | Free. List forecasts with status filter. |
| `forecast_review` | free | Free. Change a forecast's state: open (freezes it), under_review, unresolvable, expired, or revise (creates a linked new forecast and supersedes the original). |
| `forecast_resolve` | free | Free. Resolve an open forecast with a real observed outcome and a note on the evidence. |
| `forecast_performance` | free | Free. Track record from resolved forecasts only: counts, directional accuracy, Brier (user probabilities only) against base-rate and 0.5 baselines, by industry, horizon, mode and model. |
| `decision_record` | free | Free. Record a decision with rationale, assumptions, expected outcome, risks and a review date. |
| `decision_review` | free | Free. Add the observed outcome and lessons to a decision. |
| `decision_list` | free | Free. Decisions for a project, with due reviews first. |
| `site_check` | free | Installation health for the owner or a test connection. Never shows keys. |
| `foresight_settings` | free | Admin. Read or set the daily call budget and the default mode. Never shows keys. |
