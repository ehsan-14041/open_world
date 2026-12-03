"""Local web and MCP entry points for the scenario playground."""
import sys
from pathlib import Path

from mcp.server.fastmcp import FastMCP
from starlette.requests import Request
from starlette.responses import FileResponse

from . import game

mcp = FastMCP("Open World", host="127.0.0.1", port=5082, stateless_http=True, json_response=True,
              instructions="Hypothetical succession game, not a probability estimator. Read scenario_rules first.")
for operation in (game.start_scenario, game.get_scenario, game.advance_turn, game.fork_scenario,
                  game.compare_branches, game.add_evidence):
    mcp.tool()(operation)


@mcp.tool()
def scenario_rules():
    """Get localized card labels and ordered choices (indices 0..2), turn days and game objective."""
    return dict(cards=game.CARDS, days=game.DAYS, status=game.STATUS, question=game.QUESTION)


@mcp.custom_route("/", methods=["GET"])
async def index(request: Request):
    return FileResponse(Path(__file__).with_name("index.html"))


if __name__ == "__main__":
    mcp.run(transport="stdio" if "--stdio" in sys.argv else "streamable-http")
