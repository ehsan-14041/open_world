# Protocol: Open World 2.0 foresight-methods experiment

Registered on 2026-12-22, before any 2.0 output was generated. Branch `research/foresight-methods-2-0`, started from
research commit c7dbe49. Changes after registration go in the amendment log at the end, with a date and reason.

## 1. Purpose

Choose the default reasoning pipeline for the Open World 2.0 product. The choice should be the cheapest method that
captures most of the quality, not the longest or most expensive one.

1.9 found that a direct answer with three critique-and-revise rounds beat a simulation with critique. That result had
four limits:

- the winning documents were always the longest (no length control);
- every judge was a Claude model;
- each document was generated once;
- critique rounds were never varied, so their marginal value is unknown.

This study controls length, varies the number and kind of critique rounds, and separates the effect of extra evidence
from the effect of extra reasoning.

## 2. Hypotheses (not established facts)

Quality is the mean primary-judge rubric score on the 15 quality criteria in §6. The "gain" of a method is its quality
minus E0's.

| | hypothesis | test |
|---|---|---|
| M1 | One critique round (E1) is enough for common questions | E1 gain ≥ 80% of E3 gain, pooled across scenarios |
| M2 | Two rounds (E2) capture most of the value of three (E3) | E2 gain ≥ 80% of E3 gain, pooled |
| M3 | Specialized critics (E4) beat general critique at the same call count (E3) | E4 ranks above E3 in ≥ 2/3 of scenarios, and mean E4 − E3 ≥ +0.25 on the discovery criteria (indirect consequences, emerging actors, counterforces, opportunity quality) |
| M4 | Critique still helps when length is held constant | E3 − E0 ≥ +0.25 quality, and E3 ranks above E0 in ≥ 2/3 of scenarios |
| M5 | An evidence packet improves grounding beyond extra reasoning | Only if evidence arms run (§4): E0+ev − E0 isolates information; E5 − E0+ev isolates specialized reasoning given the same information |

Gain ratios are computed only if the E3 gain is at least +0.10. Otherwise M1 and M2 are reported as "not estimable",
because there is no gain to capture.

## 3. Methods

All methods use the same model (`claude-opus-5-5`), the same question, the same evidence statement ("evidence cutoff
2026-12-22; no browsing; do not invent statistics, news or probabilities") and the same report schema (§5).

| method | calls | chain |
|---|---|---|
| E0 direct | 1 | draft |
| E1 single critique | 3 | draft → general critique 1 → revision 1 |
| E2 double critique | 5 | E1 → general critique 2 → revision 2 |
| E3 triple critique (1.9 winner) | 7 | E2 → general critique 3 → revision 3 |
| E4 specialized critique | 7 | draft → critic S1 → revision → critic S2 → revision → critic S3 → final revision |
| E0+ev direct with evidence | 1 | draft with evidence packet (conditional, §4) |
| E5 specialized critique with evidence | 7 | E4 chain where every call gets the same evidence packet (conditional, §4) |

The three specialized critics are:

- **S1:** evidence, unsupported assumptions, factual consistency, causal reasoning, contradictions.
- **S2:** indirect consequences, cross-industry effects, emerging actors, opportunities, missing mechanisms.
- **S3:** counterforces, failure conditions, feasibility, decision usefulness, alternative futures.

The general critic uses the 1.9 self-critique checklist, adapted to the new schema.

**Nested design (a deliberate deviation from separate runs).** E0 to E3 are stages of one chain: E1's document is the
first revision on the way to E3. E4 starts from the same E0 draft.

- Benefit: differences between methods are exactly the marginal effect of the extra rounds, and generation costs 13
  calls per scenario instead of 30.
- Cost: the methods are not independent samples. Run-to-run variance is still unmeasured, and any draft-specific luck
  is shared by all of them.

Every critic call is a fresh model call. It sees only the question and the current report: no earlier critiques, and
no other method's output.

**Reproducing 1.9.** E3 reuses the 1.9 E-arm logic (draft, then three rounds of independent critique and revision). The
prompts were adapted to the 2.0 report schema and the length rule. This is a necessary change, so E3 is a close
reproduction, not an exact one.

## 4. Evidence arms (conditional)

E0+ev and E5 need a frozen evidence packet per scenario. A packet holds genuine, dated, sourced items collected before
any evidence-arm output, with publication dates on or before the cutoff.

- Packets are never written from model memory. Each item needs a URL or citation, a publication date and a retrieval
  date. The packet is identical for E0+ev and E5.
- Collecting packets means retrieving third-party web pages, which needs the owner's explicit approval. **Until that
  approval exists, the evidence arms do not run**, M5 is reported as "not tested", and the arms stay implemented and
  tested offline.

## 5. Report schema and length control

Every method ends in one JSON report with an executive answer and 15 sections:

- current situation;
- primary drivers;
- direct consequences;
- indirect consequences;
- cross-industry effects;
- winners and losers;
- counterforces;
- alternative futures;
- timeline;
- strategic opportunities;
- risks;
- uncertainties;
- indicators;
- practical actions;
- invalidation conditions.

The rules:

- **Section budget:** 1–3 items per section and 25–75 words per section. The executive answer is 60–100 words.
- **Total length:** the rendered body must be **900–1100 English words**, counted in code by the common renderer and
  excluding headings.
- **Length fix:** if a method's final document is out of range, one bounded length-fix call asks the model to rewrite
  it to the range. It must condense or expand evenly across sections and keep every conclusion. If the document is
  still out of range, it is judged as is and flagged, and the analysis is repeated without flagged documents as a
  sensitivity check. Nothing is truncated in code.
- **Same version for judging and chaining:** the length-fixed version is the method's final document, and it is also
  what the next critique round receives.
- **Common renderer:** one renderer produces every judged document, with identical headings and order. Words that reveal
  the method ("critique", "revised", "reviewer", "round", "simulation") are scrubbed and every scrub is logged.

## 6. Evaluation

**Judges:**

- `claude-sonnet-5-5` is primary. It runs two panels per scenario, with the five documents E0–E4 in two
  counterbalanced orders (a seeded shuffle, then its reverse). Labels are P–T, assigned by position.
- `claude-haiku-5-5` is secondary. It runs one panel, in a third seeded order.
- No other model family is authorised in this environment, so cross-family agreement is not tested. This is a stated
  limitation.

**Rubric:** each criterion is scored 1–5.

- fidelity;
- factual grounding;
- causal coherence;
- counterforces;
- indirect consequences;
- emerging actors;
- plausible original insights;
- decision usefulness;
- opportunity quality;
- clarity;
- actionability;
- traceability;
- uncertainty communication;
- unsupported claims and contradictions (two criteria, where 5 means none).

The judge also gives a full ranking, and ties are allowed. Latency and inference use are measured, not judged.

**Primary metric:** mean quality, which is the mean of the 15 criteria averaged over the two Sonnet orders.

**Secondary metrics:**

- mean rank;
- per-criterion means;
- quality gain per extra call;
- order effect, the absolute difference between the two Sonnet orders;
- Haiku agreement.

**Human review:** a blind comparison page (`reports/foresight_methods_2_0/compare.html`) stores the owner's choices
locally. Model ratings are preliminary evidence. Report preference is not forecast accuracy, and no accuracy claim is
made.

## 7. Run order and stopping rules

1. **Pilot:** software (regression), stable_market (regression) and smb_agents (holdout). Every method and every judge
   runs on these three.
2. **Engineering gate:** the pilot must have no parse failures left after the one allowed retry, at most 2 of 15
   final documents still out of range after length fixing, and a judge JSON valid for every panel. If the gate fails,
   only bug and format fixes are allowed. Prompt content stays as registered. Each fix is logged as an amendment and the
   pilot is rerun.
3. **Expansion:** free_video, water_agriculture and platform_terms, all holdouts. These run only if the gate passes and
   the budget allows.
4. Reserve scenarios are frozen and are not planned within this budget.

## 8. Budget

**Hard cap:** 120 model calls in total, counted from prompt files and refused beyond the cap.

| item | per scenario | 6 scenarios |
|---|---|---|
| generation, E0–E4 nested | 13 | 78 |
| length fixes, at most one per final document | ≤ 5 | ≤ 30, expected about 6 |
| format retries, at most one per call | expected 0–1 | ≤ 6 |
| judges: 2 Sonnet panels and 1 Haiku panel | 3 | 18 |
| **expected** | | **about 108** |

The token budget is estimated before each phase and recorded afterwards. A generation call is expected to use about 3–12
thousand prompt tokens, plus fixed agent overhead.

**Measured for every call:**

- prompt and reply characters, with tokens estimated at 4 characters per token;
- the subagent-reported total, which includes fixed agent overhead;
- elapsed milliseconds.

The study keeps two numbers apart: the prompt-and-reply size, which a product pays for through an API, and the agent
overhead, which only this research setup pays.

**Billing:** every call is a Claude Code session subagent under the owner's account. There are no paid API calls and no
production credentials. This is session inference, not zero inference.

If the cap binds, sacrifices follow a fixed order:

1. the Haiku panel on expansion scenarios;
2. the second Sonnet order on expansion scenarios;
3. the last expansion scenario.

## 9. Selection rule for the product default

1. Find the best method by mean quality.
2. A method is "near-best" if:
   - its quality is within 0.15 of the best;
   - its unsupported-claims and contradictions scores are each no more than 0.25 below the best;
   - its mean rank is no more than 0.5 worse than the best.
3. The default "Standard" mode is the **cheapest near-best method**. "Deep" is the best method, if it differs from
   Standard.
4. **Inconclusive results:** if the methods are within the order effect of each other, or the two judges disagree on
   the best method, the result is inconclusive. Then Standard is E1, the conservative cheap default, and the setting
   stays user-configurable. The uncertainty is documented.

## 10. Failure criteria

- **Fatal:** any fabricated output or evaluation, or any call made outside the cap.
- **Engineering failure:** the gate in §7 is not met after fixes.
- **Evaluation failure:** the order effect is larger than the largest between-method difference. If so, it is reported
  as such and no method is declared better.

## 11. Known limitations, stated in advance

- One model family generates and judges.
- The nested design shares the draft across methods.
- One draft per scenario.
- The experimenter wrote the questions and the rubric.
- Six scenarios at most.
- No human ratings unless the owner adds them.

## Amendment log

1. **2026-12-22, before any output, counting typo.** The rubric list in §6 has 15 criteria (unsupported claims and
   contradictions are two). Two sentences said "14". They now say 15. No criterion was added or removed.

2. **2026-12-23, before any evidence packet or evidence-arm output: evidence arms (E0+ev, E5) approved and specified.**
   The owner approved web retrieval for evidence packets in chat on 2026-12-23 ("E5 رو شروع کن"). §4 left the packet
   size, the collection procedure, the judging of the evidence arms and the M5 thresholds open. They are fixed here,
   before any packet exists, before any evidence-arm call, and without looking at new outputs. Nothing in §1–§10
   about E0–E4 changes, and the E0–E4 results stay as reported.

   **2a. Scenarios.** The same six judged scenarios: software, stable_market, smb_agents, free_video,
   water_agriculture and platform_terms. The reserve scenarios stay unrun.

   **2b. Packet rules** (file `evidence/<key>.json`, `{"scenario","cutoff","collected","collector","items":[...]}`):
   - 8–12 items. Each item has:
     - `id` (`ev1`, `ev2`, …);
     - `claim`: the collector's own paraphrase, at most 45 words, with no long quotations;
     - `kind`: `observation` (measured or reported fact), `statement` (an attributed public statement or decision) or
       `estimate` (a published third-party estimate or projection, attributed);
     - `source` (publisher and title), `url` (https), `published` (YYYY-MM-DD, on or before the cutoff 2026-12-22),
       `retrieved` (the date the page was read), `relevance` (which driver of the question it bears on) and
       `counter` (true when the item cuts against the question's most obvious storyline).
   - Every item comes from a page the collector actually opened and read. No item is written from model memory. If a
     publication date cannot be found on the page, the item is dropped.
   - Mix: at least 2 items must cut against the question's most obvious storyline (counterforces, limits, contrary
     data). Prediction-market prices are excluded. Items describe the real present, because the questions are
     hypothetical; no item may claim the hypothetical has already happened unless a source says so.
   - Collector: one Claude Code general-purpose subagent per scenario, with web search and fetch. It sees only the
     question and these rules, never any report, critique or judge output.
   - Validation in code (`evidence_check.php`): schema, id uniqueness, item count, claim length, https url, dates
     not after the cutoff, and at least 2 items marked `counter: true`. A failing packet is fixed by the collector
     before freezing.
   - Independent spot check: 2 items per scenario (12 in total), chosen by seeded draw, are re-opened by a separate
     fetch, and the claim and date are confirmed. The result is recorded in `evidence/spotcheck.md`. An item that
     fails is removed, and its packet is re-validated (still 8–12 items).
   - The packets are committed (**frozen**) before the first evidence-arm call. They are identical for E0+ev and E5.

   **2c. Generation.** This is the existing EV chain in `fm.php`, with one change: models and judges see each item's
   `id`, `claim`, `kind`, `source` and `published` fields only. The url, retrieval date, relevance note and counter
   flag are provenance and are not shown, so the collector's framing does not steer the analysis. The chain:
   - E0+ev: draft with the packet, then the length fix if needed;
   - E5: the S1/S2/S3 specialised chain where every call receives the packet.

   The rules are the same as for E0–E4: one format retry per call, the 900–1100 word band, and the common renderer.
   Citation markers such as `[ev3]` or `[ev1, ev4]` are excluded from the word count. This changes no earlier count,
   because E0–E4 contain no markers.

   **2d. Judging (M5 panel).** A new four-document panel per scenario:
   - Documents: E0, E0+ev, E4 and E5, labelled P–S by position.
   - Judges: Sonnet in two counterbalanced orders (a seeded shuffle and its reverse), and Haiku in one seeded order.
     The 15 criteria and ranking are unchanged.
   - Judges receive the packet as a REFERENCE, introduced only as "dated, sourced facts collected at the cutoff", for
     checking factual claims. They are not told which documents saw it. They are told that a claim absent from the
     reference is not wrong for that reason alone.
   - These panels are separate from the E0–E4 panels; scores are not mixed across panels.
   - Deterministic checks per document: the number of citations, invalid citation ids (must be 0), and the share of
     sections with at least one citation.

   **2e. Hypotheses** (Sonnet two-order means, M5 panel only):
   - **M5a (information):** E0+ev − E0 ≥ +0.25 on factual grounding, **and** E0+ev above E0 on quality in ≥ 4 of 6
     scenarios.
   - **M5b (evidence beyond reasoning at equal calls):** E5 − E4 ≥ +0.25 on quality, **and** E5 ranks above E4 in
     ≥ 4 of 6 scenarios.
   - **M5c (reasoning given the same information), descriptive:** E5 − E0+ev. It is reported, with no threshold.
   - The unsupported-claims and contradictions criteria are reported for every pair. A rise in unsupported claims,
     meaning a lower score, of 0.25 or more for an evidence arm is reported as a failure even if the other criteria
     improve.

   **2f. Product rule.**
   - **If M5b is supported:** the product recommends Evidence mode whenever a project has at least 5 evidence items,
     and the evidence-mode pipeline is aligned to E5.
   - **Otherwise:** Evidence mode stays optional and is labelled as not shown to improve quality. Deep (E4) remains the
     default.

   **2g. Budget.**
   - Expected: about 8–10 generation calls per scenario (draft, a possible length fix, six critique and revision calls,
     possible retries) plus 3 judge calls, so about 66–80 in total.
   - The global hard cap `FM_LIMIT` rises from 120 to 200, which also covers the 103 calls already used.
   - Packet collection uses 6 collector subagents and 12 spot-check fetches. These are web retrieval, not research
     calls, and are counted separately in COSTS.

   **2h. Stated in advance:**
   - The packets are small, selected by one model family, and could favour some storylines.
   - The judges see the packet, which may reward visible citation over substance. The deterministic citation checks
     and the unsupported-claims criterion are the partial guard.
   - Better judged grounding is still not forecast accuracy.
