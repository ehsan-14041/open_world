# Evidence packet spot check (PROTOCOL amendment 2b)

2 items per scenario, chosen by seeded draw (`sha256("spot:<scenario>:<id>")`, lowest two). A separate web-fetch
subagent re-opened each page on 2026-12-23. It was asked whether the page supports the claim (being strict about
numbers) and whether the publication date matches. Ids below use the original numbering.

| scenario | item | result | note |
|---|---|---|---|
| software | ev3 METR uplift update | **FAIL (removed)** | page reports speedups of −18% and −4% (negative); the claim stated them as positive |
| software | ev8 IDC via InfoWorld | pass | 16% on application development in 2024; date matches |
| stable_market | ev12 BSCAI town hall | pass | reporter's account, not a poll; date matches |
| stable_market | ev7 Kastle via GCN | pass | 55.4%; Tuesday peaks 64.7–65.5%; date matches |
| smb_agents | ev4 Goldman survey via Fortune | pass | numbers exact; sample is participants in Goldman's programme |
| smb_agents | ev9 Karbon via CPA Practice Advisor | pass | "2% uncomfortable", paraphrased as "oppose"; numbers exact |
| free_video | ev9 YouTube via TheWrap | pass | $100B over four years; Veo 3 free in 5 countries |
| free_video | ev11 Bentley-Gallup | pass | 49% / 19% / 62%; n = 3,270; date matches |
| water_agriculture | ev3 UC Berkeley via Ag Alert | **FAIL (removed)** | $242M is a cost to city and county budgets, not lost economic activity; the job losses are tied to SGMA plus surface-water cuts |
| water_agriculture | ev1 Turlock Subbasin via Ag Alert | pass | 1.6 acre-feet; 40% cut; about 10,000 acres; date matches |
| platform_terms | ev5 Epic v. Apple via MacRumors | pass | the court reversed and the case was remanded; Apple had stopped collecting commission |
| platform_terms | ev3 Etsy via TechCrunch | pass | 5% → 6.5%; 14,000 sellers; 48,000 signatures |

**Result:** 10 of 12 passed. The 2 failed items were removed and the remaining items renumbered:
- software: 10 items;
- water_agriculture: 11 items.

Both packets still pass `evidence_check.php`.

**Implication, stated as a limitation:** about 1 in 6 sampled items had a material error in a number or its
attribution. The unchecked items probably carry a similar error rate.

**Process note:** the packets were frozen and committed after this check and before any evidence-arm call.
