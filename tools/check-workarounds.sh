#!/usr/bin/env bash
#
# Report on every workaround for a STACK defect that the project's questions,
# or the kit itself, carry.
#
#   tools/check-workarounds.sh
#
# The facts about each defect are in STACK's change log for agents,
# agents/changelog.json: what changed, the workaround, the GitHub issue and the
# version of the first release with the fix ("master" or "dev" until it is
# released, empty while it is not fixed). It is read from $STACK_CHANGELOG, a
# path or URL, set in project.conf or the environment. By default it is read
# from STACK's dev branch on GitHub, which lists fixes made since the installed
# release, or from master if dev has no copy.
#
# A workaround is found by its tag: "iss<n>" for GitHub issue <n>, or the
# change log entry's id while there is no issue (STACK's convention), or the
# kit's older "stack-wa-<id>" and "stack-<n>". The script looks in the
# project's approved and draft XML, the project's style guide, and the kit's
# style guide and tools. A bare id counts only in a stack-workaround todo
# block's tags or alone in a /* */ comment.
#
# An entry is READY TO REMOVE when its version is a release number and the
# STACK installed in this Moodle is at least that version: then restore the
# plain code where it is used (style guide, "Workarounds for STACK defects").
# Nothing is written anywhere.

set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
# shellcheck source=lib/project.sh
source "$SCRIPT_DIR/lib/project.sh"
load_project_conf

# One or more sources, separated by spaces, tried in turn.
RAW="https://raw.githubusercontent.com/maths/moodle-qtype_stack"
CHANGELOG="$RAW/dev/agents/changelog.json $RAW/master/agents/changelog.json"
if [ -n "${STACK_CHANGELOG:-}" ]; then
    # A relative path is relative to the project folder.
    case "$STACK_CHANGELOG" in
        http://*|https://*|/*) CHANGELOG="$STACK_CHANGELOG" ;;
        *) CHANGELOG="$PROJECT_DIR/$STACK_CHANGELOG" ;;
    esac
fi

# The installed STACK version, from the Moodle container (Moodle 5.1+ keeps
# plugins under public/).
INSTALLED=""
MR="${MOODLE_ROOT:-/var/www/html}"
for f in "$MR/question/type/stack/version.php" \
         "$MR/public/question/type/stack/version.php"; do
    INSTALLED="$(docker exec "$LIVE_CONTAINER" sed -n 's/.*plugin->version *= *\([0-9]*\).*/\1/p' "$f" 2>/dev/null || true)"
    [ -n "$INSTALLED" ] && break
done

exec python3 "$SCRIPT_DIR/check_workarounds.py" "$CHANGELOG" "${INSTALLED:-}" \
    "$PROJECT_DIR" "$KIT_DIR" "$LIVE_CONTAINER"
