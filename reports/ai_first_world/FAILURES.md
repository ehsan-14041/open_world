# Failures and problems: Open World 1.9

These are failures of method, engineering and evaluation. Results that went against the hypotheses are listed too:
they are failures of the idea, not of the run, and are reported, not hidden.

## Failures of the idea

1. **D lost to the budget-matched self-review arm E.** E won 6 of 7 primary pairs with each judge, and D won 1 with
   Sonnet and 0 with Haiku. E ranked first in all 10 panels. The simulation cost about the same number of calls as E
   (71 against 70) and more tokens (5.93M against 5.45M), and was preferred less.
2. **D's win over the direct answer A does not pass the pre-registered rule.** D wins 5 of 7, but clears only 2 of 4
   target criteria and loses 0.86 points on unsupported claims.
3. **Simulated numbers create false precision.** C and D scored lowest of the four LLM arms on unsupported claims (3.0
   and 3.4, against 4.1 for A and 4.2 for E). The simulation tracks numeric variables, and those numbers end up in the
   report as if they were estimates. In video_ads the critic found that the simulated unit cost, volume and revenue
   could not all be true together.
4. **The validator caught nothing substantive.** It rejected 0 proposals in the main run. Its only rejections in the
   whole study were the 2 false rejections in failure 7. It checks time, resources and the external driver, and those
   were never violated. The audit judge still found 12 contradictions in the 7 validated primary histories, which shows
   that logical contradictions pass a numeric validator.
5. **No event window was ever empty, so activity may be forced.** The prompt allowed "no event" with a reason. In 30
   windows the model never used it. In the stable-market pilot it opened with a competitor promotion that had no cause
   in the question, and both judges penalised D for building on it.
6. **Free structural emergence is plausible but not better than a direct answer.** It beats 1.8's fixed menu (4.1
   against 1.7), but A scored 3.7 and E 4.7 on the same criterion with no simulation at all.

## Engineering failures (pilot, fixed or handled before the main run)

7. **The id-length validator rejected valid events.** Ids were capped at 24 characters, a limit no prompt stated. This
   falsely rejected two window-2 developments in the pilot. The cap was raised to 48 (PROTOCOL amendment 1). The two
   correction prompts had never been sent, so they were deleted and not counted.
8. **Report format retry.** The software D revision returned an empty `invalidation` list. The one pre-registered retry
   fixed it, and the call is counted.
9. **1.8 harness: a pending reply was misreported as a failure.** `hwCreate` caught the "reply not yet available"
   signal and saved "World creation failed". The fix was in b18.php, the research harness, not in production code. Four
   wrongly saved failures were deleted before any reply existed.
10. **The stable-market uncaused trigger was left unfixed on purpose.** Fixing it would have tuned the prompts on pilot
    output, and no stable scenario was in the primary set.

## Evaluation problems

11. **Isolation of one call could not be verified.** The subagent that answered `video_ads/E/04_review2` reported 3
    tool uses where 2 were expected: one read and one write. Its transcript file was empty (0 bytes), so what the extra
    use was is unknown. The reply was well-formed and accepted.

    The other 274 calls each reported exactly 2 tool uses (usage.jsonl). If the extra use read another file, that would
    affect one E review in one scenario. The E result does not depend on that scenario: without video_ads, E still
    wins 5 of 6 with Sonnet and 5 of 6 with Haiku, and still ranks first in 9 of 9 panels.
12. **The audit judge did not discriminate.** It rated causal coherence 4 and actor realism 4 in all 7 primary
    scenarios. Its contradiction lists and emergence verdicts carry information, but its numeric scores do not.
13. **The two judges disagree on one scenario.** In energy_storage, the Sonnet pairwise judge preferred D over E, while
    the Sonnet panel ranked E first and D second.
14. **Length confound.** E's documents were the longest in all 10 scenarios (mean 1408 words, against D's 1180 and A's
    1052), and E won the panel in all 10. The judges' length bias could explain part or all of E's lead, and part of
    D's lead over A. This was not controlled.
15. **Some evaluations were dropped under the budget cap (PROTOCOL §9, step 2).** The Haiku second judge was not run on
    the 3 pilot scenarios: 6 calls. The panel and the audit did run on all 10 scenarios.
16. **There are no human judgements.** Every preference is from a Claude model judging Claude output.
    `compare.html` lets the owner add blind preferences locally, but none has been recorded.

## Inherited 1.8 problems

17. **Arm B was last in all 10 panels.** This matches the 1.8 live study, where the direct answer beat 1.8 6 of 6.
    1.9 does not fix 1.8; it tested a different design.
