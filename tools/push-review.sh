#!/usr/bin/env bash
#
# Push a draft into the review preview quiz so you can see it as a student.
#
#   tools/push-review.sh <xml-path> [quiz-id]
#
# If quiz-id is omitted, REVIEW_QUIZID from project/project.conf is used.
# Prints a preview URL when it finishes.

set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
# shellcheck source=lib/project.sh
source "$SCRIPT_DIR/lib/project.sh"
load_project_conf

XML="${1:-}"
QUIZ="${2:-${REVIEW_QUIZID:-}}"

if [ -z "$XML" ] || [ ! -f "$XML" ]; then
    echo "Usage: $0 <xml-path> [quiz-id]" >&2
    exit 1
fi
if [ -z "$QUIZ" ]; then
    echo "No quiz id given and REVIEW_QUIZID is unset in $PROJECT_DIR/project.conf." >&2
    exit 1
fi

CPATH="$(kit_container_tmp "$LIVE_CONTAINER" .xml)"
trap 'docker exec "$LIVE_CONTAINER" rm -f "$CPATH" >/dev/null 2>&1 || true' EXIT
docker cp "$XML" "${LIVE_CONTAINER}:${CPATH}" >/dev/null

kit_php "$LIVE_CONTAINER" push-to-review.php "$CPATH" "$QUIZ" \
    "--categoryid=$REVIEW_CATEGORYID" "--contextid=$REVIEW_CONTEXTID" "--url=$MOODLE_URL"
