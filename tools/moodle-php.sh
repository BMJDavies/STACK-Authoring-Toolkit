#!/usr/bin/env bash
#
# Run one of the kit's PHP scripts inside a Moodle container, with the shared
# library tools/lib/qbank.php beside it.
#
#   tools/moodle-php.sh [--container=<name>] <script.php> [args...]
#
# For scripts with no wrapper of their own, such as create-live-course.php.
# The container is LIVE_CONTAINER from project.conf unless --container names
# one (during setup, before project.conf is filled in). Arguments are passed
# through unchanged; paths in them are paths inside the container.

set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
# shellcheck source=lib/project.sh
source "$SCRIPT_DIR/lib/project.sh"

CONTAINER=""
case "${1:-}" in
    --container=*) CONTAINER="${1#--container=}"; shift ;;
esac
if [ -z "$CONTAINER" ]; then
    load_project_conf
    CONTAINER="${LIVE_CONTAINER:-}"
fi

SCRIPT="${1:-}"
if [ -z "$CONTAINER" ] || [ -z "$SCRIPT" ] || [ ! -f "$SCRIPT_DIR/${SCRIPT##*/}" ]; then
    sed -n '3,11p' "$0" | sed 's/^# \{0,1\}//' >&2
    exit 1
fi
shift
kit_php "$CONTAINER" "${SCRIPT##*/}" "$@"
