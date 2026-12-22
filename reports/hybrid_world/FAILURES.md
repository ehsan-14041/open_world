# Open World 1.8: failures, limits and known weaknesses

Found while building and testing on 2026-12-22. Fixed items are listed because they show where the design is fragile.

## Found and fixed during development

1. **Gradual change from number words was not read.** "Over three years" produced no duration, so the user's own example
   would have needed manual correction. The parser now reads English and Persian number words before units.
2. **Emerging-actor proposals were always rejected.** The reused review validator requires a summary field the hybrid
   path did not send, so every model-proposed actor, factor or event would have been rejected. Caught by a test.
3. **Relationship changes took effect one period late.** A change "after 1 period" only governed the second transition.
4. **"Equilibrium" while a three-year trend was still running.** Goals were met, so periods were labelled equilibrium even
   though the driver was still moving. Equilibrium now requires no active trend or pending effects; otherwise the period
   is "rational waiting".
5. **Hybrid calls bypassed the guest gate.** Real calls went straight to the provider, so a guest could have spent the
   administrator's account. They now follow the same gate and hourly limit as the 1.7 engine, and a blocked call does not
   use the world's budget.
6. **Attaching a monthly contract to a weekly world.** Now uses the world's own period unit, and the unit check reports a
   mismatch when the contract is attached through MCP.

## Found in the first live run (see LIVE.md)

- **Incomplete creation prompt (fixed).** All six first builds failed validation (link delays outside 1–5, trends as
  objects, priority rules in the wrong shape) because the 1.8 prompt omitted formats. Now stated with examples; a
  failed build gives a readable error. The priority-rule wording in the 1.7 instructions is ambiguous too.
- **Driver feedback (warning added).** Links into the driver let other variables pull it up to 37 index points off the
  requested path. The contract check now warns; it does not remove the links automatically.
- **Driver moved by actor options (warning added).** Options that act on the driver directly made Haiku's mobile world
  drift 36 points with no incoming link. `driver_actions` now warns.
- **The report loses to a direct answer.** A blind model judge preferred the direct model answer in 6 of 6 questions.
  The report has an empty "Why" when no one acted recently, shows final-period "Wait" for every actor as if it were
  advice, prints three-decimal values from hypothesised weights, lists raw pending effects unsorted, and no check
  covers drift in non-driver variables when the question says nothing changes. None of this is fixed yet.
- **The hybrid layer adds nothing with a weak model.** With Haiku, every review agreed with the engine, so B and C were
  identical.
- **A failed build costs a call.** One build in the second round still failed (a `range` goal in the wrong order).
  Repairing such a field deterministically is not implemented.

## Known weaknesses (not fixed)

1. **No live evaluation.** Arm A and live hybrid runs were not executed; realism, usefulness and accuracy are untested.
   The scripted replies test plumbing only.
2. **The authored worlds are small and wait a lot.** 1.8 explains waiting but does not reduce it offline, by design. A
   live model may add actions; whether those are better is unknown.
3. **Contract parsing is rule-based.** Driver detection uses a keyword list ("cost", "price", "هزینه" ...). "Foot
   traffic rises 40%" leaves the driver blank and asks the user. Compound questions ("costs fall and regulation
   tightens") are read as one change.
4. **The model still writes the world at creation.** The contract check can catch a missing or mis-shaped driver, not
   wrong links or invented actors. Those remain AI hypotheses and are labelled as such.
5. **Knowledge-violation detection is literal.** A decision is rejected only when its reason quotes another actor's
   private objective. A paraphrase passes. Private data never enters another actor's view in the prompt, but one central
   call sees all views, so leakage inside the model cannot be ruled out.
6. **Diagnostic messages are English.** Contract issues, reality checks and parser rejections appear in English inside the
   Persian interface. The main interface, labels and parser notes are bilingual.
7. **Futures are deterministic branches.** They differ only in the assumptions the user sets (link weights, events,
   budgets, flows, non-driver trends); the model-generated foresight paths are not yet converted automatically.
8. **Counterfactual replay matches actions by name.** If a removed action changes later menus, other actors' recorded
   choices may no longer be affordable; those actors then fall back to the numeric pick, which the branch records.
9. **Consequences and qualitative links are not simulated.** They are stored with indicators and uncertainty, but nothing
   numeric moves until a user accepts a structural proposal.
10. **Evidence adapters are declared, not connected.** Data Scout, AtlasCore and DashNews show as not connected; no
    endpoint or authentication is assumed.
11. **Timing measured on in-memory SQLite.** Shared hosting with disk SQLite will be slower; long runs rely on the
    6-second guard and client continuation.

## Earlier findings that still apply

The engine did not improve forecasts (Brier 0.280 with the engine against 0.270 for the model alone; 0.361 engine
alone). Calibrated coefficients did worse than a simple regression. Separate actor seats lost to a single narrator.
Better narratives were not more accurate. 1.8 adds checks and traceability; it does not change these results.
