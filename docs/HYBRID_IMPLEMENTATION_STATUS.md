# Open World 1.8 implementation status

Updated 2026-12-22. Branch `feature/hybrid-world-1-8` from `feature/industry-foresight` at `d43dc06` (1.7.0 beta, the
newest application branch at the start).

## Phase A: baseline (done)

All seven existing PHP suites passed before any change; the Luna replay reproduced the historical 57 waits and six
all-wait tail periods. Assessment in [HYBRID_ARCHITECTURE.md](HYBRID_ARCHITECTURE.md).

## Phases B–F: what was built

| requirement | status | where |
|---|---|---|
| Scenario contract, preview, checks, repair | done | `hwParse`, `hwContract`, `hwContractIssues`, `hwRepairDriver` |
| Hybrid decisions (accept, select, propose, wait, objective), validation, manual priority | done | `hwStep`, `hwValidateDecisions` |
| Actor dossiers with epistemic status; verified needs evidence | done | `hwDefaultDossier`, `hwDossierUpdate` |
| Bounded memory with deterministic compaction | done | `hwRemember` (10 items) |
| One central call with per-actor information boundaries | done | `hwPrompt`, `hwViews` |
| Scheduler, state classification, modes, hard budget, degradation | done | `hwState`, `hwTriggers`, `hwCall` |
| Structural proposals with lifecycle; relationship and qualitative kinds | done | `hwValidateProposal`, `hwAddProposals`, `hwInstall` |
| Dynamic relationships with effective period and history | done | `edge_schedule`, `edge_meta` |
| Consequence discovery (order 1–3), bounded | done, model-dependent | `hwAddConsequences` |
| Evidence registry, conflicts, revision proposals, adapter interface | done; adapters not connected | `hwEvidence`, `hwAdapters` |
| Reality checks | done | `hwChecks` |
| Why did this happen / what if not | done | `hwExplain`, `hwCounterfactual` |
| Executable alternative futures and comparison | done for user-defined futures | `hwFutures`, `hwCompareFutures` |
| Report export (JSON, Markdown, print) | done | `hwReport`, web export buttons |
| MCP tools, annotations, version | done | `hwSpec`, `mcp.php`, [HYBRID_MCP.md](HYBRID_MCP.md) |
| Web interface, Persian-first, English, RTL, mobile | done | `hybrid.js`, `style.css` |
| Guest gate, revision checks, duplicate requests, time guard, redaction | done | `hwCall`, `hwStep`, `world_hybrid_run` |
| Backward compatibility, no migration | done, tested both ways | `hwEnsure`; 1.7 opens 1.8 worlds |
| Six-scenario evaluation | offline only | [RESULTS.md](../reports/hybrid_world/RESULTS.md) |
| Deployable ZIP | done, not committed | built with `git archive` from `deploy/world` |

## Tests (2026-12-22)

`php tests/world_php/<suite>.php` from the repository root: dynamics, foresight, general, reactions, runs, sensitivity,
strategy (existing, unchanged expectations) and hybrid (new, 62 checks) all pass. Luna replay unchanged: 57 waits, six
all-wait tail periods. Browser: the research view was exercised end to end (preview, attach, run, why, futures,
counterfactual) and checked for horizontal overflow at 360, 390, 430, 768 and 1280 px in Persian and English: none.

## Not done

1. **Live evaluation.** No external model was called. Arm A, live hybrid runs, weaker-model runs and blind ratings need
   the owner's approval of a provider and a call budget.
2. **Automatic conversion of qualitative foresight paths into futures.** Futures are built from user-set assumptions;
   the 1.7 `world_foresight` output is not yet mapped to branch changes.
3. **Localised diagnostic messages.** Contract issues and reality checks are English in both interfaces.
4. **Evidence adapters.** Declared as not connected.

## Next steps

1. With approval, run the six questions live in economical mode (about 4 calls each plus 1 creation, 30 calls total) and
   arm A once per question, then have someone blind to the arms rate the outputs.
2. Localise diagnostic messages.
3. Map `world_foresight` paths to `world_futures` changes behind a preview the user confirms.
