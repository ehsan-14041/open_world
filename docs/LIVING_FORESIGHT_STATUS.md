# Living Foresight 2.0: implementation status

Branch `feature/living-foresight-2-0`, started from `feature/hybrid-world-1-8` at 40b6de8. The research branch is
`research/foresight-methods-2-0`. This file is updated after every phase.

## Phase C: backend, models and services (done)

- **Added files:**
  - `deploy/world/living.php`: tables, projects, assumptions, decisions, comparison and tool dispatch;
  - `living_pipeline.php`: modes, budgeted calls, staged jobs, validation, interpretation, reverse foresight,
    opportunities, refresh and counterfactual;
  - `living_ledger.php`: forecast ledger and performance;
  - `living_evidence.php`: evidence registry, import, adapters and conflicts;
  - `living_export.php`: exports and the offline demo;
  - `living_demo.json`;
  - `tests/world_php/living.php`.
- **Changed files:**
  - `core.php`: lfSpec is merged into toolspec, with new schema types and `number` validation. Paid Living tools run
    outside a long write transaction. `llm()` takes an optional max-tokens argument, which is backward compatible.
  - `mcp.php`: read-only and open-world hints, instructions, and version 2.0.0-beta.
- **Tests:** all 9 suites pass. The new suite has 131 checks. The 8 existing suites are unchanged and pass.
- **Inference used by the product code:** 0. All tests use fixtures.

## Known problems and remaining work

See the sections below as they are added.
