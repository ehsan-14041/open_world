# Foresight methods 2.0: results

Branch `research/foresight-methods-2-0`. The protocol was committed before any output existed (`1fc63ff`; amendment 1
in `ba12b04` corrected the criterion count from 14 to 15). The full machine output is in
[analysis_all.md](analysis_all.md); the pilot-only analysis is in [pilot_analysis.md](pilot_analysis.md).

## Question

How much reasoning structure should a foresight answer get? Is one general critique round enough, do more rounds
help, and do specialised critics beat general ones at the same cost?

## Design (summary of PROTOCOL.md)

- **Model and length.** One generator model (`claude-opus-5-5`, Claude Code session subagents). Every final report is
  held to 900–1100 words, all in range. A pre-registered length-fix call ran when a draft was short.
- **Arms:**
  - E0: direct answer;
  - E1–E3: 1–3 general critique-and-revise rounds;
  - E4: three specialised critics (S1 evidence/causal, S2 discovery, S3 counterforces/strategy) with revisions.
- **Nested design.** All arms share the same draft per scenario, so differences are due to the critique steps only.
- **Scenarios.** 6 of the 12 frozen scenarios:
  - pilot: software, stable_market, smb_agents;
  - expansion: free_video, water_agriculture, platform_terms.
  The 6 reserve scenarios were not run.
- **Judging:**
  - Primary: `claude-sonnet-5-5`, judging each scenario's five documents in two counterbalanced orders, 15 criteria
    scored 1–5, plus a ranking.
  - Secondary: `claude-haiku-5-5`, one more order.
  - Judges saw only the documents labelled P–T, never the method names.

## Results (Sonnet, mean of 15 criteria, averaged over both orders)

| method | calls | quality | gain vs E0 | gain per extra call | mean rank | Haiku quality | Haiku rank |
|---|---|---|---|---|---|---|---|
| E0 direct | 1 | 3.43 | — | — | 4.96 | 3.52 | 4.92 |
| E1 one critique | 3 | 3.92 | +0.49 | +0.24 | 3.63 | 3.76 | 3.83 |
| E2 two critiques | 5 | 4.19 | +0.76 | +0.19 | 2.79 | 3.97 | 2.58 |
| E3 three critiques | 7 | 4.36 | +0.92 | +0.15 | 2.00 | 4.09 | 2.17 |
| E4 specialised critics | 7 | **4.45** | **+1.02** | +0.17 | **1.63** | **4.20** | **1.50** |

Best method per scenario (Sonnet):

| scenario | best | E4−E3 |
|---|---|---|
| free_video | E4 | +0.50 |
| smb_agents | E4 | +0.47 |
| software | E3 = E4 | 0.00 |
| stable_market | E3 | −0.20 |
| water_agriculture | E3 | −0.13 |
| platform_terms | E2 | −0.07 |

Haiku picked E4 in 5 of 6 scenarios.

**Criteria.** Critique raised every discovery criterion. From E0 to E4:

| criterion | E0 | E4 |
|---|---|---|
| indirect consequences | 3.08 | 4.83 |
| emerging actors | 2.33 | 4.17 |
| original insights | 2.08 | 4.67 |
| counterforces | 3.17 | 4.75 |

Two criteria moved the other way:

- **Clarity fell** steadily, from 4.67 (E0) to 3.83 (E4). Critique makes reports denser.
- **Unsupported claims** were flat to slightly worse for E4: 4.00, against 4.17 for E3 and 4.08 for E0. A higher
  score is better.
- **Factual grounding** did not change (3.75 → 4.00). Without evidence, critique adds reasoning, not facts.

## Pre-registered hypotheses

| | rule | outcome |
|---|---|---|
| M1 | E1 captures ≥ 80% of the E3 gain | **Not supported** (53%) |
| M2 | E2 captures ≥ 80% of the E3 gain | **Supported** (83%) |
| M3 | E4 above E3 in ≥ 2/3 of scenarios **and** discovery criteria +0.25 | **Not supported**: E4 above E3 in only 3/6, although the discovery gain was +0.29 |
| M4 | E3 − E0 ≥ +0.25 at equal length, in ≥ 2/3 of scenarios | **Supported**: +0.92, 6/6 |
| M5 | effect of an evidence packet | Tested later under amendment 2: **not supported** (see the last section) |

## Reliability

- **Order effect.** The mean difference between the two Sonnet orders is 0.23 per document (maximum 0.87). The
  pooled spread between methods is 1.02, so method differences are larger than order noise. Single-scenario
  differences of ±0.2 are not.
- **Judge agreement.** Haiku agreed with Sonnet on the best method in 3/6 scenarios. Both judges rank E4 first when
  pooled. Both rank E0 last (Haiku sometimes tied for last) in every scenario.

## Selection (PROTOCOL §9)

- The near-best set is {E4, E3}. E2 is 0.26 below E4, outside the 0.15 margin.
- E3 and E4 cost the same (7 calls), so the cheapest near-best method is E4. It is also the best, so
  **Standard = Deep = E4** under the pre-registered rule.

## What this means

1. **Critique is the effective ingredient.** Every added round improved the judged report at constant length. This
   replicates the 1.9 finding with a stronger control: a nested draft and length held to the same band.
2. **Returns diminish.** The first round gives the most per call (+0.24), the third the least (+0.15). M2 shows that
   two rounds capture most of the three-round gain.
3. **Specialised critics are not clearly better than general ones.** E4 has the best pooled score and wins on
   discovery, but it beats E3 in only half the scenarios. Treat E3 and E4 as tied in quality. E4 is preferred only
   because it is the same cost and scores slightly higher on discovery.
4. **Critique does not add facts.** Factual grounding stayed flat. This is the gap the evidence arm (M5) was
   designed to test.

## Product decision

- **Default analysis mode = `deep`** (the E4 pipeline: 3 specialised critics plus extraction, 8 calls).
  `LF_RECOMMENDED_MODE` is set to this on `feature/living-foresight-2-0`.
- **`standard`** (E1, 4 calls) stays available as the cheaper option. It recovers about half the gain.
- **`quick`** (E0, 2 calls) is labelled as a first draft. It was last in every scenario.

## Limitations

- **Scale.** 6 scenarios with one draft each. There are no significance tests; the protocol does not allow them at
  this sample size.
- **Same model family.** One model family generates and judges, so a shared stylistic bias is possible. The owner's
  blind review ([compare.html](compare.html)) is the planned check.
- **Not accuracy.** Judged quality is not forecast accuracy. No outcome data exists for these scenarios.
- **Small length confound.** Length is controlled within a band, but E4 averaged 1036 words against 965 for E0.
- **Evidence arm.** It ran after this section was written; see the next section.

## Evidence arms (amendment 2, run 2026-12-23)

The owner approved web retrieval on 2026-12-23. Each of the 6 scenarios got a frozen packet of 10–12 dated public
items. Two arms used it: **E0+ev** (direct answer with the packet) and **E5** (the E4 critique chain with the packet).
A new blind panel scored E0, E0+ev, E4 and E5 together. Full tables: [analysis_ev.md](analysis_ev.md).

| method | quality | mean rank | factual grounding | unsupported claims | contradictions | Haiku quality |
|---|---|---|---|---|---|---|
| E0 | 3.44 | 3.92 | 3.33 | 4.42 | 4.67 | 3.24 |
| E0+ev | 3.51 | 3.08 | 4.00 | 3.92 | 3.83 | 3.87 |
| E4 | **4.14** | 1.63 | 3.50 | **4.42** | **4.42** | 3.70 |
| E5 | 4.13 | **1.38** | **4.67** | 4.08 | 4.17 | **4.10** |

Higher is better in every column except rank.

| | rule | outcome |
|---|---|---|
| M5a | E0+ev beats E0 on grounding by ≥ 0.25 **and** on quality in ≥ 4/6 | **Not supported**: grounding +0.67, but quality higher in only 3/6 |
| M5b | E5 beats E4 on quality by ≥ 0.25 **and** ranks above it in ≥ 4/6 | **Not supported**: −0.02, 3/6 |
| M5c | E5 against E0+ev (descriptive) | +0.62: critique helps with the packet too |
| Failure check | an evidence arm worse by ≥ 0.25 on unsupported claims or contradictions | **Triggered on all four comparisons** |

What this means:

1. **Evidence made reports look better grounded, not better overall.** Grounding rose by 0.67 without critique and
   1.17 with it. Overall quality did not move.
2. **It came with a cost.** Judges saw more unsupported claims and more contradictions in both evidence arms. One
   possible reason is that a cited document gives a judge something concrete to check it against. This was not tested.
3. **The judges disagree here.** Haiku scored both evidence arms higher than their counterparts (+0.63 and +0.40).
   It chose the same best method as Sonnet in only 2/6 scenarios. The pre-registered rule uses Sonnet.
4. **Citations were mechanically clean.** No invalid ids, and about 56–63 citations per report. Valid ids do not show
   that an item supports the sentence that cites it.

**Product decision (rule 2f):** Deep (E4) stays the default. Evidence mode stays optional and is labelled as not shown
to improve quality. The value of evidence in the product is that a reader can check a claim, not a better score.

Limits specific to this part: about 1 in 6 spot-checked packet items had a material error (both found were removed);
the judges saw the packet; E0 and E4 were scored again in a new four-document panel, so their numbers differ from the
tables above and should not be mixed with them.
