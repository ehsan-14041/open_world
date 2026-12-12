# Open World 1.2 beta

Upload the PHP, JS, CSS and .htaccess files in this directory to one folder. For first install rename config-start.php to config.php and set a random admin password of at least 16 characters. Keep config.php and private storage when upgrading. Back up the database first. Use HTTPS, PHP 8.1+, sessions, PDO SQLite and curl for providers. The storage folder must be writable and outside the public web root. Keep the installation path stable for automatic storage discovery. Use Settings for AvalAI, Gemini and the MCP bearer token. Use mcp.php for Streamable HTTP. Never commit secrets.

Start from a scenario with world_create, world_demo, or supply a model without provider access via world_import. Inspect menus and gaps in world_preview. Send id and revision for writes. world_design turns a note into a proposed edit using the configured model. Pass edit to world_edit for a free preview. Set commit=true to fork, execute=true to run a custom action once alongside choices for other actors. Other actions added with world_edit stay pinned across refreshes (up to 4). Existing events already queued retain their original effects. Use world_review and world_apply_review to select changes or world_step with evolve=true for automatic paid reviews. Use world_compare on branches at equal times.

Test from repository root with php tests/world_php/general.php. It exercises four hypothetical domains using in-memory SQLite. Example models and the API share the same validation. Initial worlds have 3–12 variables and 2–6 actors. Growth caps are 20 variables, 40 links, 10 actors and 8 actions per actor plus waiting. Impacts are illustrative index movements. Scores consider immediate goals, network, risk, resource cost and recent repetition. Delays affect transitions but actors do not optimize the full future. Gap flags are prompts for review, not evidence. Compare uncertain assumptions before using results.

## Reproducible experiments

[GPT-6 Luna review and goal semantics](../../reports/luna_world/RESULTS.md) covers the 20-week replay, limitations and offline regression checks.
