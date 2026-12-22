# Foresight methods 2.0 — pre-registered analysis

Scenarios: smb_agents, software, stable_market. Primary judge: claude-sonnet-5-5, two counterbalanced orders per scenario. Secondary: claude-haiku-5-5, one order. Quality = mean of 15 criteria (1-5).

## Per scenario (Sonnet, mean of two orders)

| scenario | E0 | E1 | E2 | E3 | E4 | best |
|---|---|---|---|---|---|---|
| smb_agents | 3.17 (r5) | 3.90 (r3.75) | 3.90 (r3) | 4.07 (r2.25) | 4.53 (r1) | E4 |
| software | 3.70 (r4.75) | 3.87 (r4) | 4.23 (r2.75) | 4.47 (r2) | 4.47 (r1.5) | E3 |
| stable_market | 3.37 (r5) | 3.90 (r3.75) | 4.07 (r3.25) | 4.57 (r1.25) | 4.37 (r1.75) | E3 |

## Pooled

| method | calls | quality | gain vs E0 | gain per extra call | mean rank (Sonnet) | Haiku quality | Haiku rank | mean words |
|---|---|---|---|---|---|---|---|---|
| E0 | 1 | 3.41 | — | — | 4.92 | 3.56 | 5.00 | 987 |
| E1 | 3 | 3.89 | +0.48 | +0.239 | 3.83 | 3.78 | 3.50 | 997 |
| E2 | 5 | 4.07 | +0.66 | +0.164 | 3.00 | 4.11 | 2.67 | 994 |
| E3 | 7 | 4.37 | +0.96 | +0.159 | 1.83 | 4.31 | 1.83 | 1000 |
| E4 | 7 | 4.46 | +1.04 | +0.174 | 1.42 | 4.24 | 2.00 | 1028 |

## Per criterion (Sonnet, pooled)

| criterion | E0 | E1 | E2 | E3 | E4 |
|---|---|---|---|---|---|
| fidelity | 4.00 | 4.00 | 4.17 | 4.50 | 4.50 |
| factual_grounding | 3.83 | 4.00 | 4.00 | 4.00 | 4.00 |
| causal_coherence | 3.67 | 4.00 | 4.33 | 4.67 | 4.50 |
| counterforces | 3.17 | 3.83 | 4.17 | 4.67 | 4.83 |
| indirect_consequences | 3.17 | 4.00 | 4.00 | 4.33 | 5.00 |
| emerging_actors | 2.00 | 2.83 | 3.50 | 4.00 | 4.17 |
| original_insights | 2.17 | 3.33 | 3.67 | 4.33 | 5.00 |
| decision_usefulness | 3.17 | 4.00 | 4.00 | 4.50 | 4.83 |
| opportunity_quality | 3.00 | 3.67 | 4.00 | 4.33 | 4.33 |
| clarity | 4.67 | 4.33 | 4.33 | 4.17 | 3.67 |
| actionability | 3.67 | 4.17 | 4.17 | 4.50 | 4.83 |
| traceability | 3.33 | 4.00 | 4.00 | 4.17 | 4.17 |
| uncertainty_communication | 3.50 | 4.00 | 4.33 | 4.83 | 5.00 |
| unsupported_claims | 4.00 | 4.17 | 4.17 | 4.17 | 3.83 |
| contradictions | 3.83 | 4.00 | 4.17 | 4.33 | 4.17 |

## Hypotheses (rules from PROTOCOL §2)

- M1 (E1 captures ≥ 80% of E3 gain): E1 gain / E3 gain = 50% → NOT SUPPORTED
- M2 (E2 captures ≥ 80% of E3 gain): E2 gain / E3 gain = 69% → NOT SUPPORTED
- M3 (E4 beats E3): E4 ranks above E3 in 2/3 scenarios (need ≥ 2/3), discovery-criteria mean E4−E3 = +0.25 (need ≥ +0.25) → SUPPORTED
- M4 (critique helps at equal length): E3−E0 = +0.96 (need ≥ +0.25), E3 above E0 in 3/3 (need ≥ 2/3) → SUPPORTED
- M5 (evidence): NOT TESTED — evidence arms did not run (PROTOCOL §4: requires owner approval to retrieve web sources).

## Reliability checks

- Order effect (|Sonnet order A − order B| per document): mean 0.18, max 0.53. Largest between-method difference (pooled): 1.04. Method differences exceed the mean order effect.
- Haiku names the same best method as Sonnet in 2/3 scenarios.
- Pooled best: Sonnet E4, Haiku E3.

## Selection rule (PROTOCOL §9)

- Best by quality: E4 (4.46). Near-best set: E4, E3.
- Result is INCONCLUSIVE under §9 (judges disagree on the best method): Standard = E1 (conservative default), configurable.

Caveats: 3 scenarios, one draft each, nested chains share the draft, one model family generates and judges. Judge preference is not forecast accuracy.
