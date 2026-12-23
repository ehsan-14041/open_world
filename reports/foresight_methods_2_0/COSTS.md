# Foresight methods 2.0: costs

All inference ran as **Claude Code session subagents**. Each call was one fresh subagent that read one prompt file and
wrote one response file.

- **Additional paid API calls: 0 ($0).** No AvalAI, Gemini or Anthropic API key was used.
- **Session inference was not zero.** It is counted below.

| | calls | subagent tokens | wall time (summed) |
|---|---|---|---|
| Generation (claude-opus-5-5) | 85 | 6,591,423 | 50.9 min |
| Judges, Sonnet (claude-sonnet-5-5) | 12 | 1,018,972 | 2.4 min |
| Judges, Haiku (claude-haiku-5-5) | 6 | 519,965 | 1.2 min |
| **Total** | **103** | **8,130,360** | **54.4 min** |

- **Budget.** The pre-registered hard cap was 120 calls and the expected use about 108. **103** were used.
- **Subagent tokens are not the model's output tokens.** They include each subagent's system context, which is about
  70k tokens per call. The research prompts themselves are 2–9k characters. For comparison, the 1.9 study used 275 calls.
- **Calls beyond the nominal design** (included above):
  - 6 length fixes: E0 drafts under 900 words;
  - 1 format retry on a length fix (software, a surplus closing brace);
  - 1 format retry on a draft (free_video: more than 3 indicators and 3 actions).
- **Nominal cost per method** in the product, per analysis:

| method | research calls | product mode | product calls |
|---|---|---|---|
| E0 | 1 | quick | 2 |
| E1 | 3 | standard | 4 |
| E4 | 7 | deep | 8 |

  The product adds one extraction call that turns the report into the consequence graph, opportunities and forecast
  drafts. It also allows at most 2 retries per job.

Source: `research/foresight_methods_2_0/usage.jsonl`, one row per call (id, tokens, ms, tool uses).

## Evidence arms (amendment 2)

Also Claude Code session subagents: **$0 additional paid API, non-zero session inference.** The cap was raised to 200
calls in amendment 2g before the run. **171 of 200** were used in total.

| | calls | subagent tokens | wall time (summed) |
|---|---|---|---|
| Generation (Opus) | 50 | 4,166,786 | 31.4 min |
| Judges, Sonnet | 12 | 1,069,907 | 2.2 min |
| Judges, Haiku | 6 | 543,730 | 1.1 min |
| **Counted calls** | **68** | **5,780,423** | **34.7 min** |
| Packet collectors (web) | 6 agents | 663,229 | not recorded |
| Spot-check fetches (web) | 3 agents | 137,159 | not recorded |

Generation is 42 nominal calls plus 5 length fixes and 3 format retries. The collector and spot-check agents are not
part of the call cap.
