#!/bin/sh
# usage.sh <call id> <subagent tokens> <ms> <tool uses>   -> appends one row to usage.jsonl
printf '{"id":"%s","tokens":%s,"ms":%s,"tools":%s}\n' "$1" "$2" "$3" "$4" >> "$(dirname "$0")/usage.jsonl"
