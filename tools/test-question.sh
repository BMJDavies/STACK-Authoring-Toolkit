#!/bin/bash
# The final gate before publishing. Imports the XML into a real Moodle, runs the
# question variables through Maxima, uses the XML's <deployedseed> values (5
# defaults if a question has none), and runs every embedded
# <qtest> case against every seed.
#
#   tools/test-question.sh path/to/questions.xml [--sandbox]
#
# Exit 0 = everything passed. Exit 1 = at least one failure.
#
# --sandbox runs against the optional second Moodle stack (SANDBOX_CONTAINER in
# project/project.conf), so a long validation can run while a push-to-live is happening
# on the main stack. STACK's grading is plugin-level and identical across the
# two, so results transfer. Leave the flag off if you only have one stack.

set -uo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
# shellcheck source=lib/project.sh
source "$SCRIPT_DIR/lib/project.sh"
load_project_conf

XML_FILE="${1:-}"
shift 2>/dev/null

USE_SANDBOX=0
for arg in "$@"; do
    case "$arg" in
        --sandbox) USE_SANDBOX=1 ;;
    esac
done

if [ -z "$XML_FILE" ] || [ ! -f "$XML_FILE" ]; then
    echo "Usage: $0 <path-to-xml-file> [--sandbox]"
    exit 1
fi

if [ "$USE_SANDBOX" = "1" ]; then
    if [ -z "${SANDBOX_CONTAINER:-}" ]; then
        echo "--sandbox requested but SANDBOX_CONTAINER is empty in $PROJECT_DIR/project.conf" >&2
        exit 1
    fi
    CONTAINER="$SANDBOX_CONTAINER"
    CAT_ARGS=("--categoryid=$SANDBOX_CATEGORYID" "--contextid=$SANDBOX_CONTEXTID")
else
    CONTAINER="$LIVE_CONTAINER"
    CAT_ARGS=("--categoryid=$DEV_CATEGORYID" "--contextid=$DEV_CONTEXTID")
fi

# Route-style tests need STACK 4.13.0 or later in this Moodle.
if ! "$SCRIPT_DIR/check-stack-version.sh" --moodle "$CONTAINER"; then
    exit 1
fi

# Unique stage filename so two validations at once cannot clobber each other.
STAGE="$(kit_container_tmp "$CONTAINER" .xml)"
docker cp "$XML_FILE" "$CONTAINER:$STAGE" >/dev/null
RC=0
kit_php "$CONTAINER" validate-questions.php "$STAGE" "${CAT_ARGS[@]}" || RC=$?
docker exec "$CONTAINER" rm -f "$STAGE"
exit $RC
