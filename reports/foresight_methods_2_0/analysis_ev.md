# M5 evidence analysis (amendment 2), 6 scenarios: free_video, platform_terms, smb_agents, software, stable_market, water_agriculture

| method | quality | mean rank | factual grounding | unsupported claims | contradictions | Haiku quality | citations (mean) | invalid ids |
|---|---|---|---|---|---|---|---|---|
| E0 | 3.44 | 3.92 | 3.33 | 4.42 | 4.67 | 3.24 | 0.00 | 0 |
| E0ev | 3.51 | 3.08 | 4.00 | 3.92 | 3.83 | 3.87 | 55.67 | 0 |
| E4 | 4.14 | 1.63 | 3.50 | 4.42 | 4.42 | 3.70 | 0.00 | 0 |
| E5 | 4.13 | 1.38 | 4.67 | 4.08 | 4.17 | 4.10 | 63.17 | 0 |

Per scenario (quality, Sonnet two-order mean):
| scenario | E0 | E0ev | E4 | E5 | E0ev−E0 grounding | E5−E4 |
|---|---|---|---|---|---|---|
| free_video | 3.37 | 3.67 | 4.10 | 4.30 | +1.00 | +0.20 |
| platform_terms | 3.53 | 3.53 | 4.30 | 4.23 | +0.00 | -0.07 |
| smb_agents | 3.60 | 3.50 | 4.37 | 3.93 | +1.00 | -0.43 |
| software | 3.40 | 3.47 | 3.90 | 4.03 | +1.00 | +0.13 |
| stable_market | 3.23 | 3.37 | 3.97 | 4.10 | +1.00 | +0.13 |
| water_agriculture | 3.53 | 3.53 | 4.23 | 4.17 | +0.00 | -0.07 |

## Hypotheses
- M5a (information): E0ev−E0 factual grounding +0.67 (need ≥ +0.25); E0ev above E0 on quality in 3/6 (need ≥ 4) → NOT SUPPORTED
- M5b (evidence beyond reasoning, equal calls): E5−E4 quality -0.02 (need ≥ +0.25); E5 ranked above E4 in 3/6 (need ≥ 4) → NOT SUPPORTED
- M5c (reasoning given the same information, descriptive): E5−E0ev quality +0.62, rank -1.71
- unsupported_claims E0ev−E0: -0.50  ← FAILURE (amendment 2e: evidence arm worse by ≥ 0.25)
- contradictions E0ev−E0: -0.83  ← FAILURE (amendment 2e: evidence arm worse by ≥ 0.25)
- unsupported_claims E5−E4: -0.33  ← FAILURE (amendment 2e: evidence arm worse by ≥ 0.25)
- contradictions E5−E4: -0.25  ← FAILURE (amendment 2e: evidence arm worse by ≥ 0.25)

## Reliability
- Sonnet order effect: mean 0.16, max 0.40; spread of method means 0.70
- Haiku picks the same best method as Sonnet in 2/6 scenarios

## Product rule (amendment 2f)
- M5b not supported: Evidence mode stays optional, labelled as not shown to improve quality; Deep (E4) stays the default.
