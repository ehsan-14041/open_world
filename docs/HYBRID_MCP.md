# Open World 1.8 MCP tools

Server version `1.8.0-beta` at `mcp.php` (Streamable HTTP, Bearer token). Web and MCP call the same `executeTool`, so
validation, ownership isolation and revision checks are identical. Writes need `id` and the current `revision`; a stale
revision is rejected. Earlier snapshots are read-only; branch from them with `world_fork` or a counterfactual.

| tool | cost | writes | purpose |
|---|---|---|---|
| `world_hybrid_preview` | free | no | Read a question into a scenario contract and estimate calls per mode |
| `world_hybrid_create` | 1 paid call | new world | Build a world bound to a confirmed contract; driver checked and repaired |
| `world_hybrid_setup` | free | new branch with `commit=true` | Attach or change contract, mode, budget, auto-accept kinds; `repair=true` sets the driver trend |
| `world_hybrid_step` | paid only when triggered and budget remains | current world | One period; `choices` stay manual; optional `request` token blocks duplicates |
| `world_hybrid_run` | as above | current world | Up to 12 periods in one short request; returns `remaining` to continue |
| `world_actor_profile` | free | current period with `dossier` | Read or edit a dossier; every item has a status; `verified` needs an evidence id |
| `world_actor_memory` | free | no | Bounded episodic memory (10 items) at a period |
| `world_review_changes` | free | new branch on accept | List proposals and their lifecycle; accept or reject validated ones |
| `world_explain_event` | free | no | Causes of a period's changes, with decision source and link provenance |
| `world_counterfactual` | free | new branch | Replay without an action or event to the same period, with comparison |
| `world_evidence_add` | free | current period | Add evidence; optional claim checked for conflicts; conflicts create proposals |
| `world_evidence_list` | free | no | Evidence, current conflicts, declared adapters (none connected) |
| `world_futures` | free | new branches | Reference plus up to 3 futures with the same driver, run offline and compared |
| `world_compare_futures` | free | no | Compare 2–4 branches of one world; no probabilities |
| `world_validate` | free | no | Contract and reality checks |
| `world_export_report` | free | no | Structured report and Markdown |

`readOnlyHint` is set for preview, memory, explain, evidence list, compare, validate and export. `openWorldHint` (may
call an external model and cost money) is set for create, step and run.

## Modes and budget

| mode | default calls | scheduled review | other triggers |
|---|---|---|---|
| offline | 0 | none | none |
| economical | 4 | every 6 periods | shocks of 15+ index points, new conflicting evidence |
| balanced | 10 | every 3 periods | shocks of 10+, evidence conflicts, exhaustion, missing actions, stagnation, broken structure, priority thresholds |
| deep | 24 | every period | as balanced, plus repeated ineffective actions |

The budget can be set from 0 to 40 per world. It counts attempts, including failed and malformed replies. A call that
would exceed it is logged as `skipped_budget`. Guests follow the 1.7 gate (administrator must enable guest AI; 10 calls
per hour) and a blocked call is logged as `blocked` without using the budget. Provider errors are logged without
request text or credentials; key-like strings are redacted.

## Example

```text
world_hybrid_preview {"prompt":"What if software production costs fall by 90% over three years?","lang":"en"}
→ contract {direction:"down", magnitude_pct:90, change:"gradual", duration:{value:3,unit:"year"}, time_unit:"month", horizon_periods:36}
world_hybrid_create {"prompt":"...","lang":"en","mode":"economical","contract":{...,"driver":{"label":"Software production cost"},"confirmed":true}}
world_hybrid_run {"id":"...","revision":1,"periods":12}
world_explain_event {"id":"...","turn":6}
world_export_report {"id":"..."}
```
