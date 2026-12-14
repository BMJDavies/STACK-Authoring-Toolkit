#!/bin/bash
# render-check.sh: load each question through Moodle's renderer and grep the
# resulting HTML for known-bad signatures: raw [[jsxgraph]] / [[input:]] text
# that never got processed, <p>-with-validation-<div> stacking, substitution
# failures. Catches the class of bug that validation cannot see, because the
# question grades fine but looks wrong on screen.
#
# Usage:
#   tools/render-check.sh path/to/file.xml...    # check these files
#   tools/render-check.sh path/to/folder         # every *.xml in the folder
#
# Exit 0 = no flags. Exit 1 = at least one flag. Exit 2 = bad invocation.
#
# IMPORTANT: this reads the DATABASE (highest-id question of each name), not the
# file on disk. After editing XML you must re-import (validate or push) before
# re-running, or you will be checking the stale version.

set -e

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
# shellcheck source=lib/project.sh
source "$SCRIPT_DIR/lib/project.sh"
load_project_conf

if [ "$#" -lt 1 ]; then
    echo "Usage: $0 <xml-file-or-folder>..." >&2
    exit 2
fi

# Run from the kit root, so a file argument such as
# project/content/approved/Ch1_A.xml works as before.
cd "$KIT_DIR"

CONTAINER="$LIVE_CONTAINER"

docker cp tools/render-check.php "$CONTAINER:/opt/render-check.php" >/dev/null

stage_batch() {
    docker exec "$CONTAINER" bash -c "rm -rf /tmp/rc-all && mkdir -p /tmp/rc-all" >/dev/null
    for f in "$@"; do
        docker cp "$f" "$CONTAINER:/tmp/rc-all/$(basename "$f")" >/dev/null
    done
    docker exec "$CONTAINER" php /opt/render-check.php --all
}

shopt -s nullglob
FILES=()
for a in "$@"; do
    if [ -d "$a" ]; then
        FILES+=("$a"/*.xml)
    elif [ -f "$a" ]; then
        FILES+=("$a")
    else
        echo "Not a file or folder: $a" >&2
        exit 2
    fi
done
if [ "${#FILES[@]}" -eq 0 ]; then
    echo "No XML files in: $*" >&2
    exit 2
fi

if [ "${#FILES[@]}" -gt 1 ]; then
    stage_batch "${FILES[@]}"
    exit $?
fi
docker cp "${FILES[0]}" "$CONTAINER:/tmp/rc-target.xml" >/dev/null
docker exec "$CONTAINER" php /opt/render-check.php /tmp/rc-target.xml
exit $?
