# Status: Open World 1.9 AI-first research

**Complete.** All phases are done. Calls used: 275 of 280, all answered.

- [x] Phase 1: baseline reproduced (reports/ai_first_world/BASELINE.md)
- [x] Phase 2: protocol and scenarios registered before any 1.9 output (commit 4de84de)
- [x] Phase 3: prototype (commit 7816449)
- [x] Phase 4: tests, 66 offline checks, passing
- [x] Phase 5: pilot, anchoring ablation and holdout 1.8 runs (commit 65c3c7e, PILOT.md)
- [x] Phase 6: full run on the primary set, 7 scenarios × arms A/B/CD/E, plus primary pairwise judges (commit 5e36fe5)
- [x] Phase 7: panel and audit judges on all 10 scenarios, analysis, reports, comparison page, historical path

## Skipped or reduced evaluations

| item | calls | reason |
|---|---|---|
| Haiku second judge on the 3 pilot scenarios | 6 | 280-call cap; PROTOCOL §9 sacrifice step 2 |

Nothing else was skipped. The panel and the audit ran on all 10 scenarios.

## Known problems

See reports/ai_first_world/FAILURES.md. In short:

- the video_ads/E/04_review2 subagent reported one unexplained extra tool use, so its isolation is unverified;
- the audit judge's numeric scores did not vary;
- E's documents were always the longest, a length confound.

## Resume or extend

Every model call is a file pair. A run stops with exit 3 when a reply is missing, and a rerun replays everything already
answered.

```
cd research/ai_first_world
php pending.php                      # prompts still waiting for a reply: prompt path, reply path, model
php runner.php <key> <A|B|CD|E>
php judge.php <key> <pair|panel|audit> [sonnet|haiku]
python analyze.py --set all
php compare_page.php
```

To answer a pending prompt, give its prompt file to a fresh model session that has no other context, and save the
reply to the reply path. The model to use is listed in the prompt's `.meta.json`.

The cap is 280. Any extension, such as the 6 pilot Haiku pairs or a length-matched rerun, needs the cap raised in
`common.php` and logged as a protocol amendment.
