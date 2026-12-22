# Living Foresight 2.0: implementation status

- **Product branch:** `feature/living-foresight-2-0`, started from `feature/hybrid-world-1-8` at 40b6de8.
- **Research branch:** `research/foresight-methods-2-0`, started from `research/ai-first-world-1-9` at c7dbe49.
- Nothing is merged or deployed.

## Phase log

| Phase | State | Commit | Notes |
|---|---|---|---|
| A/B research protocol | done | research `1fc63ff`, `ba12b04` | pre-registered before any output |
| Research pilot (3 scenarios) | done | research `e28d0ec` | engineering gate passed |
| Research expansion (6 scenarios) + reports | done | research `9e6fcce` | 103 of 120 calls; E4 selected |
| C backend: projects, versions, pipeline, assumptions, evidence, ledger, decisions, monitoring, exports, MCP | done | `1f790d6` | 131 offline checks at the time |
| D/E UI: Persian-first, mobile, claim actions, graph, all tabs | done | `f37c159` | browser-checked |
| F default mode from research, docs, guide, ZIP | done | this commit | `LF_RECOMMENDED_MODE = deep`; 133 checks |

## Tests (latest run)

| suite | result |
|---|---|
| tests/world_php/living.php (new) | PASS, 133 checks |
| dynamics, foresight, general, hybrid, reactions, runs, sensitivity, strategy (existing) | PASS, unchanged |
| research/foresight_methods_2_0/tests/run.php | PASS, 25 checks |

## Browser checks

These ran on the local PHP server with the offline demo and manual entries. No model was called.

- **Widths:** 360, 390, 430, 768, 1280 and 1440 px. There is no horizontal page overflow at any width; wide tables
  and the graph scroll inside their own containers.
- **Directions and themes:** RTL Persian and LTR English, light and dark.
- **Flows exercised:** sign-in, demo, every tab, claim explanations, adding evidence, creating and opening a
  forecast, adding an assumption, recording a decision, and the free refresh check (0 calls).
- **Bugs found and fixed during the check:**
  - claim action parameters were truncated by the shared router;
  - RTL SVG text anchoring was wrong;
  - "because because" appeared twice;
  - English status labels showed in the Persian UI.
- **Screenshots:** `reports/living_foresight/screenshots/`.

## Inference used

- **Product code:** 0 model calls. All tests use fixtures, and the browser check used the offline demo.
- **Research:** 103 session-subagent calls (8.13M subagent tokens). There were **0 additional paid API calls**.

## Known problems and limits

- **No live provider test in this branch.** Running a real AvalAI or Gemini analysis needs the owner's key and
  approval. The provider transport is the existing, previously tested `llm()`.
- **Adapters.** Data Scout, AtlasCore and DashNews adapters are placeholders marked *unverified*, because their
  endpoints and formats are unknown. Only the generic JSON feed is implemented and tested with an injected transport.
- **Evidence-based mode.** It works, but its benefit is unmeasured: research arm E5 was not run.
- **PDF export.** PDF comes from the printable HTML through the browser's print dialog. There is no server-side PDF
  library.
- **Model and research text.** Model output and research documents are in English unless the project language is
  Persian; the UI is fully bilingual.
- **Performance metrics** exist but stay empty until real forecasts are resolved.

## Next exact step

With the owner's approval, run one live `deep` analysis on a real question with the configured provider. Check the
call count, stage resumption and output parsing against real model replies. Then decide on the evidence arm (E5).
