# Open World scenario playground

A Persian mobile web game and an MCP server backed by the same SQLite timelines.
The first playable case is a hypothetical NVIDIA CEO departure. The three
decision rounds are days 1, 3 and 7. A branch can revisit any unfinished turn,
change one assumption and play onward. The initial guess stays visible in the
final comparison with the simulated outcome.

## Run locally

From the repository root, use Python 3.10+ and an isolated environment:

```sh
python -m pip install -r playground/requirements.txt
python -m playground.server
```

Open http://127.0.0.1:5082/ for the game. A compatible MCP client on the
same machine can connect to http://127.0.0.1:5082/mcp using Streamable HTTP.
For a stdio client, use the same Python executable with arguments
`-m playground.server --stdio` and the repository root as its working directory.
Call `scenario_rules` to discover the cards, then `start_scenario`.
Save the returned branch ID to resume with `get_scenario`.
The web client uses the same MCP endpoint. For example, advance the parent once,
fork it at turn zero with a different agreement level, advance the child, then
call `compare_branches`. Comparisons align completed turns only.

The local server binds to loopback. Hosted multi-user authentication and public
deployment are outside this prototype. The SQLite database defaults to
`~/.open-world/play.sqlite3`; override with `OPEN_WORLD_PLAY_DB`.
Evidence is a user-supplied note with a source label. It stays on its turn and
does not automatically change game rules. Timelines model explicit,
hand-authored succession rules. They do not estimate real-world probabilities
or import live news.
