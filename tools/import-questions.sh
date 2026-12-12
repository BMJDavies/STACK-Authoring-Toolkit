#!/usr/bin/env bash
#
# Import a Moodle XML file into a named question category, with no quiz.
#
#   tools/import-questions.sh <xml> --course=<shortname> [--bank=<name>] [--category=<name>] [--create] [--new]
#   tools/import-questions.sh <xml> --categoryid=<n> [--new]
#
# A question with the same name as one already in the category becomes a new
# version of it if its content has changed, and is left alone if not; any
# other question is a new bank entry. --new imports everything as new entries.
# --create makes the course (hidden), its bank and the category if missing.
# With no --bank, the course's only bank; with no --category, the bank's first
# category. Writes to Moodle: ask first, as for any push.

set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
# shellcheck source=lib/project.sh
source "$SCRIPT_DIR/lib/project.sh"
load_project_conf

XML="${1:-}"
if [ -z "$XML" ] || [ ! -f "$XML" ] || [ "$#" -lt 2 ]; then
    sed -n '3,13p' "$0" | sed 's/^# \{0,1\}//' >&2
    exit 1
fi
shift

CPATH="$(kit_container_tmp "$LIVE_CONTAINER" .xml)"
trap 'docker exec "$LIVE_CONTAINER" rm -f "$CPATH" >/dev/null 2>&1 || true' EXIT
docker cp "$XML" "$LIVE_CONTAINER:$CPATH" >/dev/null

kit_php "$LIVE_CONTAINER" import-questions.php "$CPATH" "$@" "--url=$MOODLE_URL"
