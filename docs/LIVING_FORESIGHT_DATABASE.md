# Living Foresight 2.0: database

SQLite, same file as earlier versions. The migration is **additive only**:

- `lfMigrate()` runs `CREATE TABLE IF NOT EXISTS` / `CREATE INDEX IF NOT EXISTS` on first use;
- it records `lf_meta.schema = 1`;
- no existing table is altered or dropped.

To roll back, deploy the previous application files. The `lf_*` tables are then simply unused.

| Table | Contents | Notes |
|---|---|---|
| lf_meta | schema version | |
| lf_projects | question, scope, mode, status, interpretation, monitor settings, parent (fork), current version, revision | `revision` is used for optimistic concurrency |
| lf_versions | report JSON (sections A–P), extras (consequences, opportunities, reverse, value migration), evidence hash, assumption ids, usage | `UNIQUE(project,n)`; never updated after insert |
| lf_jobs | staged run: stages, current stage, intermediate state, calls used/max, error, idempotency key | `UNIQUE(owner,idem)` |
| lf_assumptions | text, origin (user/model), status, note, superseded_by | statuses: USER_PROVIDED, SUPPORTED, PARTIALLY_SUPPORTED, UNVERIFIED, CHALLENGED, INVALIDATED, SUPERSEDED |
| lf_evidence | kind, title, content, source, url (http/https only), dates, adapter, content hash, human verification | dedup by hash per project |
| lf_conflicts | two evidence ids, origin, note, open/resolved | |
| lf_forecasts | statement, condition, resolution rule, deadline, user probability, status, frozen snapshot + sha256, revises, outcome | statuses: DRAFT … SUPERSEDED |
| lf_decisions | decision, rationale, assumptions, expected outcome, risks, review date, outcome, lessons | |
| lf_updates | refresh classification, summary, affected claims, versions, calls | |
| lf_calls | one row per model call: stage, provider, model, chars, ms, ok, error | basis for cost reporting |

Key-value settings stored in the existing `kv` table:

- `lf_daily_calls`: default 30, maximum 500;
- `lf_default_mode`;
- `lf_guest_paid`;
- `lf_adapter_<name>`: adapter endpoint and optional header. This is admin-only and never returned to the client.
