# project.sh: locate the project folder and load its settings.
#
# Sourced by the kit's shell tools after they set SCRIPT_DIR. It sets:
#   KIT_DIR      the kit's root folder (the parent of tools/)
#   PROJECT_DIR  the project folder: $STACK_PROJECT if set (a path relative to
#                the kit root, or absolute), otherwise project/
# and provides load_project_conf, which sources $PROJECT_DIR/project.conf or
# stops with a clear message.

KIT_DIR="$(cd "$SCRIPT_DIR/.." && pwd)"
_stack_project="${STACK_PROJECT:-project}"
case "$_stack_project" in
    /*) PROJECT_DIR="$_stack_project" ;;
    *)  PROJECT_DIR="$KIT_DIR/$_stack_project" ;;
esac
unset _stack_project

load_project_conf() {
    if [ ! -f "$PROJECT_DIR/project.conf" ]; then
        echo "No project settings at $PROJECT_DIR/project.conf." >&2
        if [ -f "$KIT_DIR/tools/project.conf" ]; then
            echo "This kit still has the old layout (tools/project.conf). See docs/UPGRADING.md." >&2
        else
            echo "Set up a project first: see docs/ONBOARDING.md (or run /start)." >&2
        fi
        exit 1
    fi
    # shellcheck source=/dev/null
    source "$PROJECT_DIR/project.conf"
}

# kit_php <container> <script.php> [args...]
# Run one of the kit's PHP scripts (in tools/) inside a Moodle container, with
# the shared library tools/lib/qbank.php beside it as <script>_lib.php, and
# remove both afterwards. Returns the script's exit status. Copy any files the
# script reads or writes in and out yourself (kit_container_tmp gives a path).
kit_php() {
    local container="$1" script="$2"; shift 2
    local stem="/tmp/kit_$$_${RANDOM}_${script%.php}"
    docker cp "$KIT_DIR/tools/$script" "$container:$stem.php" >/dev/null
    docker cp "$KIT_DIR/tools/lib/qbank.php" "$container:${stem}_lib.php" >/dev/null
    local rc=0
    docker exec "$container" php "$stem.php" "$@" || rc=$?
    docker exec "$container" rm -f "$stem.php" "${stem}_lib.php" >/dev/null 2>&1 || true
    return "$rc"
}

# kit_container_tmp <container> [suffix]: a new empty temporary file or (with
# suffix "/") directory inside the container; prints its path.
kit_container_tmp() {
    if [ "${2:-}" = "/" ]; then
        docker exec "$1" mktemp -d /tmp/kit_XXXXXX
    else
        docker exec "$1" mktemp "/tmp/kit_XXXXXX${2:-}"
    fi
}
