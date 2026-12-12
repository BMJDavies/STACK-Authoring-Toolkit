#!/usr/bin/env bash
#
# Export questions from Moodle as Moodle XML (the latest version of each).
#
#   tools/export-questions.sh <what> -o <file.xml>
#   tools/export-questions.sh <what> --split <dir>     one file per question
#
# <what> is one of
#   --quiz=<quizid>                    every question in the quiz, in slot order
#   --ids=<id>,<id>,...                these questions, in this order
#   --course=<shortname> [--bank=<name>] [--category=<name>], or --categoryid=<n>
#                                      every question in the category, in the order added
#
# Reads Moodle only. The output is Moodle's own export format.

set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
# shellcheck source=lib/project.sh
source "$SCRIPT_DIR/lib/project.sh"
load_project_conf

OUT=""; SPLIT=""; ARGS=()
while [ "$#" -gt 0 ]; do
    case "$1" in
        -o) OUT="${2:-}"; shift 2 ;;
        --out=*) OUT="${1#--out=}"; shift ;;
        --split) SPLIT="${2:-}"; shift 2 ;;
        --split=*) SPLIT="${1#--split=}"; shift ;;
        *) ARGS+=("$1"); shift ;;
    esac
done
if { [ -z "$OUT" ] && [ -z "$SPLIT" ]; } || { [ -n "$OUT" ] && [ -n "$SPLIT" ]; } || [ "${#ARGS[@]}" -eq 0 ]; then
    sed -n '3,14p' "$0" | sed 's/^# \{0,1\}//' >&2
    exit 1
fi

if [ -n "$OUT" ]; then
    CPATH="$(kit_container_tmp "$LIVE_CONTAINER" .xml)"
    trap 'docker exec "$LIVE_CONTAINER" rm -f "$CPATH" >/dev/null 2>&1 || true' EXIT
    kit_php "$LIVE_CONTAINER" export-questions.php "${ARGS[@]}" "--out=$CPATH"
    docker cp "$LIVE_CONTAINER:$CPATH" "$OUT" >/dev/null
    echo "Wrote $OUT"
else
    mkdir -p "$SPLIT"
    CDIR="$(kit_container_tmp "$LIVE_CONTAINER" /)"
    trap 'docker exec "$LIVE_CONTAINER" rm -rf "$CDIR" >/dev/null 2>&1 || true' EXIT
    docker exec "$LIVE_CONTAINER" chmod 777 "$CDIR"
    kit_php "$LIVE_CONTAINER" export-questions.php "${ARGS[@]}" "--split=$CDIR"
    docker cp "$LIVE_CONTAINER:$CDIR/." "$SPLIT" >/dev/null
    echo "Wrote $(find "$SPLIT" -maxdepth 1 -name '*.xml' | wc -l) file(s) in $SPLIT"
fi
