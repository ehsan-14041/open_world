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
| F default mode from research, docs, guide, ZIP | done | `a5015f3` | `LF_RECOMMENDED_MODE = deep`; 133 checks |
| E5 evidence arms | done | research `bec3ab1` | grounding up, quality not better; default unchanged |
| G UI 2.1 for ordinary users | done | `7c223f7` and the next commit | front end only; backend, database and MCP unchanged |
| H temporary test connection, longer model replies | done | this commit | `tools/site_test.py`; model timeout 40 to 110 s, output limit 3000 to 8000 tokens |
| I dated forecasts, plain wording (2.1.1) | done | this commit | prompts changed after the 2.0 study; not re-evaluated against it |
| J outside-world forecasts, own trial kept apart (2.1.2) | done | this commit | no schema change; new forecast kind `own_test` |
| K daily limit in Settings (2.1.3) | done | this commit | front end only; the tool existed |
| L citation check (2.1.4) | done | this commit | no extra model call, no schema change; only runs that use evidence |

## Tests (latest run)

| suite | result |
|---|---|
| tests/world_php/living.php (new) | PASS, 162 checks |
| dynamics, foresight, general, hybrid, reactions, runs, sensitivity, strategy (existing) | PASS, unchanged |
| research/foresight_methods_2_0/tests/run.php | PASS, 37 checks (research branch) |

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
- **Screenshots:** `reports/living_foresight/screenshots/` (01 to 09 show the 2.0 UI, 10 to 15 the 2.1 UI).

### UI 2.1 check

- **What changed:** one question box as the home page; five places instead of nine tabs; the short answer, first step,
  top opportunity and top risk come first and the full report is collapsed; one "look into this" button per claim
  instead of seven; a bar that counts sourced, assumed and model-only claims; consequences drawn as waves; plain
  labels; in-app dialogs instead of browser prompts; due forecasts on the home page.
- **Checked:** home and all nine views at 360 px in Persian and English, with every section open; six views at 768 px;
  home, waves, report and depth picker by eye at 1280 px; the dark theme on report and waves. No horizontal overflow.
- **Run flow:** a full `deep` run used a scripted fake provider in a throwaway copy, including one simulated failure and
  "continue from here" (9 calls counted: 8 stages and 1 retry). No real model was called.
- **Forms:** a 20-step click-through in the browser covered adding, verifying and importing evidence, creating,
  revising, committing and resolving a forecast, recording and reviewing a decision, adding and replacing an
  assumption, the free refresh check, tracking a claim, following an opportunity, duplicating and archiving. All passed.
- **Older pages** (worlds, hybrid simulation, lab, settings) now share the 2.1 palette. Nine of them and all 2.1 views
  were scanned at 360 px in both themes: no overflow, no text below 4.4:1 contrast (SVG text not scanned).
- **Not checked:** a real phone, a screen reader, a test with real users, or the paid update buttons against a model.

## Inference used

- **Product code:** 0 model calls. All tests use fixtures, and the browser check used the offline demo.
- **Research:** 171 of 200 budgeted session-subagent calls, 68 of them for the evidence arms. There were **0 additional
  paid API calls**. Token totals are in the research branch, `reports/foresight_methods_2_0/COSTS.md`.

## Known problems and limits

- **No live provider test in this branch.** Running a real AvalAI or Gemini analysis needs the owner's key and
  approval. The provider transport is the existing, previously tested `llm()`.
- **Adapters.** Data Scout, AtlasCore and DashNews adapters are placeholders marked *unverified*, because their
  endpoints and formats are unknown. Only the generic JSON feed is implemented and tested with an injected transport.
- **Evidence-based mode.** Measured in E5: grounding rose (3.50 to 4.67), judged quality did not (4.14 to 4.13), over six
  scenarios with model judges. It stays optional.
- **PDF export.** PDF comes from the printable HTML through the browser's print dialog. There is no server-side PDF
  library.
- **Model and research text.** Model output and research documents are in English unless the project language is
  Persian; the UI is fully bilingual.
- **Performance metrics** exist but stay empty until real forecasts are resolved.

## Next exact step

With the owner's approval, run one live `deep` analysis on a real question with the configured provider. Check the
call count, stage resumption and output parsing against real model replies.

### First hosted run with a real model (2026-12-24)

One question, one run per mode, on the owner's host (PHP 8.3, LiteSpeed) with `gpt-6.1-sol` through AvalAI, version 2.1.0.

| mode | calls | wall time | longest call |
|---|---|---|---|
| quick | 2 | about 2 min | 62 s |
| deep | 7 (the causal critic found nothing, so one revision was skipped) | about 5 min | 77 s |

- Both runs finished without errors or retries. The discovery critic raised five points and all five appear in the final report.
- Weak points: none of the forecasts had a date, and the wording was dense. Version 2.1.1 addresses both in the prompts.
- 2.1.1, two more deep runs of the same question (6 and 8 calls, 3 and 5 min): the average sentence fell from 23 to 11-12 words
  and every forecast had a date. But all six forecasts were about a trial in the user's own office, even when the country,
  industry and horizon were given, so the prompt was at fault, not the question.
- 2.1.2 makes outside-world forecasts and the single own trial separate fields, and the parser moves or drops misplaced
  claims. Checked offline with two Claude models on the demo report, then on the host (next item).
- 2.1.2 on the host (deep, 7 calls, 4.5 min): four forecasts about the Iranian market and one labelled own trial. Each
  outside forecast still needs only "at least one" case to come true. The causal critic was empty in 3 of 4 deep runs.
- One question, run a few times, is a functional check, not evidence about quality or forecast accuracy.
- 2.1.4: in evidence runs the critic and the final extraction each list citations the source text does not support; code removes
  them and keeps a record on the statement. Offline with Claude Sonnet, one question: 16 of 51 citations removed from the old
  2.1.3 final report. Full new run (4 calls): draft 47, critic removed 23, revision ended with 37, final check removed 10, 27
  left on 20 of 42 statements. Removed items were read by Claude, not by a person; some weak citations may remain. Not run on the host.
