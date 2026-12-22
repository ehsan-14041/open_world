# Foresight methods 2.0 — pre-registered analysis

Scenarios: free_video, platform_terms, smb_agents, software, stable_market, water_agriculture. Primary judge: claude-sonnet-5-5, two counterbalanced orders per scenario. Secondary: claude-haiku-5-5, one order. Quality = mean of 15 criteria (1-5).

## Per scenario (Sonnet, mean of two orders)

| scenario | E0 | E1 | E2 | E3 | E4 | best |
|---|---|---|---|---|---|---|
| free_video | 3.70 (r5) | 3.83 (r3.75) | 4.20 (r3) | 4.27 (r2.25) | 4.77 (r1) | E4 |
| platform_terms | 3.20 (r5) | 3.80 (r4) | 4.47 (r2) | 4.37 (r2) | 4.30 (r2) | E2 |
| smb_agents | 3.17 (r5) | 3.90 (r3.75) | 3.90 (r3) | 4.07 (r2.25) | 4.53 (r1) | E4 |
| software | 3.70 (r4.75) | 3.87 (r4) | 4.23 (r2.75) | 4.47 (r2) | 4.47 (r1.5) | E3 |
| stable_market | 3.37 (r5) | 3.90 (r3.75) | 4.07 (r3.25) | 4.57 (r1.25) | 4.37 (r1.75) | E3 |
| water_agriculture | 3.47 (r5) | 4.23 (r2.5) | 4.30 (r2.75) | 4.40 (r2.25) | 4.27 (r2.5) | E3 |

## Pooled

| method | calls | quality | gain vs E0 | gain per extra call | mean rank (Sonnet) | Haiku quality | Haiku rank | mean words |
|---|---|---|---|---|---|---|---|---|
| E0 | 1 | 3.43 | — | — | 4.96 | 3.52 | 4.92 | 965 |
| E1 | 3 | 3.92 | +0.49 | +0.244 | 3.63 | 3.76 | 3.83 | 982 |
| E2 | 5 | 4.19 | +0.76 | +0.190 | 2.79 | 3.97 | 2.58 | 1013 |
| E3 | 7 | 4.36 | +0.92 | +0.154 | 2.00 | 4.09 | 2.17 | 1003 |
| E4 | 7 | 4.45 | +1.02 | +0.169 | 1.63 | 4.20 | 1.50 | 1036 |

## Per criterion (Sonnet, pooled)

| criterion | E0 | E1 | E2 | E3 | E4 |
|---|---|---|---|---|---|
| fidelity | 4.08 | 4.17 | 4.50 | 4.67 | 4.58 |
| factual_grounding | 3.75 | 4.00 | 4.00 | 4.00 | 4.00 |
| causal_coherence | 3.67 | 4.08 | 4.50 | 4.75 | 4.58 |
| counterforces | 3.17 | 3.83 | 4.33 | 4.58 | 4.75 |
| indirect_consequences | 3.08 | 3.92 | 4.08 | 4.42 | 4.83 |
| emerging_actors | 2.33 | 3.00 | 3.50 | 3.83 | 4.17 |
| original_insights | 2.08 | 3.50 | 3.83 | 4.33 | 4.67 |
| decision_usefulness | 3.17 | 4.00 | 4.25 | 4.42 | 4.75 |
| opportunity_quality | 3.00 | 3.83 | 4.00 | 4.17 | 4.42 |
| clarity | 4.67 | 4.33 | 4.33 | 4.17 | 3.83 |
| actionability | 3.50 | 3.92 | 4.33 | 4.50 | 4.75 |
| traceability | 3.33 | 4.00 | 4.08 | 4.08 | 4.25 |
| uncertainty_communication | 3.50 | 4.08 | 4.58 | 4.83 | 4.83 |
| unsupported_claims | 4.08 | 4.17 | 4.25 | 4.17 | 4.00 |
| contradictions | 4.08 | 4.00 | 4.33 | 4.42 | 4.33 |

## Hypotheses (rules from PROTOCOL §2)

- M1 (E1 captures ≥ 80% of E3 gain): E1 gain / E3 gain = 53% → NOT SUPPORTED
- M2 (E2 captures ≥ 80% of E3 gain): E2 gain / E3 gain = 83% → SUPPORTED
- M3 (E4 beats E3): E4 ranks above E3 in 3/6 scenarios (need ≥ 2/3), discovery-criteria mean E4−E3 = +0.29 (need ≥ +0.25) → NOT SUPPORTED
- M4 (critique helps at equal length): E3−E0 = +0.92 (need ≥ +0.25), E3 above E0 in 6/6 (need ≥ 2/3) → SUPPORTED
- M5 (evidence): NOT TESTED — evidence arms did not run (PROTOCOL §4: requires owner approval to retrieve web sources).

## Reliability checks

- Order effect (|Sonnet order A − order B| per document): mean 0.23, max 0.87. Largest between-method difference (pooled): 1.02. Method differences exceed the mean order effect.
- Haiku names the same best method as Sonnet in 3/6 scenarios.
- Pooled best: Sonnet E4, Haiku E4.

## Selection rule (PROTOCOL §9)

- Best by quality: E4 (4.45). Near-best set: E4, E3.
- Standard = cheapest near-best method: E4 (7 calls). Deep = E4 (same).

Caveats: 6 scenarios, one draft each, nested chains share the draft, one model family generates and judges. Judge preference is not forecast accuracy.
