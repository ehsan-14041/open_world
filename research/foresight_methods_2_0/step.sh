#!/bin/sh
# Advance every pilot chain as far as stored replies allow, then list prompts still waiting for a reply.
cd "$(dirname "$0")"
for k in ${FM_SCENARIOS:-software stable_market smb_agents}; do for c in G S; do php fm.php $k $c >/dev/null 2>&1; done; done
php pending.php | sed 's#.*/calls/\([^ ]*\)\.prompt\.txt .*#\1#'
