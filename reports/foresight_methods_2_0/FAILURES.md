# Foresight methods 2.0: failures and problems

Recorded as they happened. Nothing was discarded or re-run selectively.

## Generation

1. **All six E0 drafts came in short (808–862 words).** The pre-registered length fix (one call) brought them into
   900–1100. As a result, E0 is "draft + length fix" (2 calls), not a single call. The model consistently
   under-shoots a word band it is given.
2. **One length-fix reply was invalid JSON** (software: a surplus closing brace). The single format retry fixed it.
   The product parser now tolerates this specific error (`lfJson`).
3. **One draft broke list limits** (free_video: 4 indicators and 4 actions against a maximum of 3). The single format
   retry fixed it.
4. **Scrubbed words.** The renderer removes method-revealing words ("critique", "revised", "draft") from final
   documents and logs each removal, so judges cannot infer the method. The removals are in the result files.

## Design and harness

5. **The S chain originally needed the finished G chain.** It was changed before any S output existed, so that S
   replays the shared draft and length fix from the call files. G and S then ran in parallel. This is covered by
   offline test 25.
6. **Protocol amendment 1** (before any output) corrected the criterion count from 14 to 15.

## Findings that count against the method

7. **Specialised critics did not reliably beat general ones** (M3 not supported). E4 lost to E3 in 3 of 6 scenarios.
8. **Critique lowers clarity** (4.67 → 3.83) and did not improve factual grounding.
9. **The judges disagree on single scenarios.** Haiku and Sonnet chose the same best method in only 3 of 6. One
   Sonnet order differed from the other by up to 0.87 on the same document.

## Not done

10. **Evidence arms (E0+ev, E5)** were not run. They need web retrieval, which needs the owner's approval under the
    project rules. The harness supports them; the `evidence/` folder is empty.
11. **The 6 reserve scenarios** were not run, to stay well under the 120-call cap.
12. **No human judgement yet.** `compare.html` is ready for the owner's blind review.
