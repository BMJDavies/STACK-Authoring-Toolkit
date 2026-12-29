#!/usr/bin/env bash
# run-role.sh: run one pipeline role as its own non-interactive process, for an
# assistant tool without subagents. The coordinating session runs it; the user
# normally does not.
#
#   tools/run-role.sh [--pipeline <name>] <role> <input...>   run the role
#   tools/run-role.sh --dry-run [--pipeline <name>] <role> <input...>
#                                    print the command and prompt only
#   tools/run-role.sh --check        can a role edit files and run tools unattended
#
# <role> is planner, author, reviewer, enricher, or a role of your own. The
# prompt is the role as pipelines/README.md, "A role at dispatch", composes
# it: its core, stack-<role>.md, the first found in the project's agents/
# (project/, or $STACK_PROJECT), extensions/agents/, .claude/agents/; then
# the pipeline's notes, roles/<role>.md and the option notes the run's options
# select (roles/<role>.<option>-<value>.md), from each folder the pipeline is
# read from, base first (pipelines/, extensions/pipelines/, the project's
# pipelines/). The pipeline is --pipeline, else the default on the
# Pipelines: line of the project's AGENTS.md, else textbook. Its options are
# the header defaults, then the project's Options: line. The files used are
# named on stderr. <input> is free text: what the pipeline's step names.
#
# A role run this way may validate and preview (push-review.sh, then
# render-check.sh), and is told not to publish or change quizzes: no role
# publishes; the coordinating session does, as its pipeline says. Nothing
# enforces this, so do not give a role run this way permissions you would not
# give it unwatched.
#
# Settings, as lines in extensions/harness.md:
#
#   run-role.cli: claude | copilot | codex | gemini
#   run-role.args: flags for every role, split on spaces, no shell quoting
#   run-role.args.planner: extra flags for that role: its model and effort
#   run-role.args.author, run-role.args.reviewer, run-role.args.enricher: likewise
#
# Nobody is present to approve anything, so run-role.args must allow editing
# files and running tools/*, docker, pdftotext, git and grep. Use the narrowest
# flags that make --check pass. Starting points (only Claude Code tested):
#
#   claude   --permission-mode acceptEdits --allowedTools Bash(tools/*)
#            Bash(docker:*) Bash(pdftotext:*) Bash(git:*) Bash(grep:*)
#   copilot  --allow-tool=write --allow-tool=shell(tools/*) --allow-tool=shell(docker:*) ...
#   codex    --sandbox workspace-write  (its sandbox may block docker)
#   gemini   --approval-mode=auto_edit, or yolo if shell commands are refused
#
# Each run is a fresh process with a fresh context, so a role sees only its
# inputs and the files on disk, never an earlier role's reasoning.
set -euo pipefail
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
# shellcheck source=lib/project.sh
source "$SCRIPT_DIR/lib/project.sh"

HARNESS="$KIT_DIR/extensions/harness.md"

die() { echo "run-role: $*" >&2; exit 1; }

usage() {
    sed -n '2,/^set -euo/p' "${BASH_SOURCE[0]}" | sed '$d; s/^# \{0,1\}//' >&2
    exit 2
}

# The value of a run-role.<key> line in harness.md, or empty. A value still
# holding a template placeholder (<...>) counts as unset.
setting() {
    local v
    v="$(sed -n "s/^run-role\.$1:[[:space:]]*//p" "$HARNESS" | head -n 1)"
    case "$v" in "<"*) v="" ;; esac
    printf '%s' "$v"
}

load_harness() {
    local fix="Ask your assistant to follow \"The harness, once per machine\" in docs/ONBOARDING.md."
    [ -f "$HARNESS" ] || die "no $HARNESS. $fix"
    if grep -q "Template from the kit" "$HARNESS"; then
        die "$HARNESS is still the template. $fix"
    fi
    CLI="$(setting cli)"
    [ -n "$CLI" ] || die "no run-role.cli line in $HARNESS."
    ARGS="$(setting args)"
}

# Build CMD: the tool's non-interactive invocation, the prompt and the extra
# arguments, split on spaces as harness.md says. Claude's prompt goes before
# the extras, because options such as --allowedTools take any number of values
# and would swallow a prompt placed after them.
build_cmd() {
    local prompt="$1" extra="$2"
    local -a ex=()
    [ -n "$extra" ] && read -r -a ex <<< "$extra"
    case "$CLI" in
        claude)  CMD=(claude -p "$prompt" ${ex[@]+"${ex[@]}"}) ;;
        copilot) CMD=(copilot -s --no-ask-user ${ex[@]+"${ex[@]}"} -p "$prompt") ;;
        codex)   CMD=(codex exec ${ex[@]+"${ex[@]}"} "$prompt") ;;
        gemini)  CMD=(gemini ${ex[@]+"${ex[@]}"} -p "$prompt") ;;
        *) die "run-role.cli is '$CLI'; expected claude, copilot, codex or gemini." ;;
    esac
    command -v "$CLI" >/dev/null || die "'$CLI' is not on PATH."
}

DRY_RUN=0
PIPELINE=""
PIPELINE_FROM="--pipeline"
case "${1:-}" in
    --check)
        # Proves what a role needs with nobody present: the tool answers, may
        # create a file, and may run a kit tool. The file is checked on disk;
        # the tool run is checked from the reply, as api-check.sh with no
        # arguments prints a usage line and touches nothing.
        load_harness
        nonce="check-$$-$RANDOM"
        probe="extensions/.run-role-check"
        rm -f "$KIT_DIR/$probe"
        build_cmd "This is a permissions check; do nothing else. 1. Using your file-writing tool, create the file $probe containing exactly: $nonce
2. Run this shell command from the current folder: tools/api-check.sh
3. Reply with the first line that command printed, or with DENIED if you were not allowed to do step 1 or step 2." "$ARGS"
        echo "Tool: $CLI ($("$CLI" --version 2>/dev/null | head -n 1 || echo "version unknown"))"
        echo "Asking it to create a file and run a kit tool..."
        out="$(cd "$KIT_DIR" && "${CMD[@]}" 2>&1)" || die "$CLI exited with an error:
$out"
        wrote=no; ran=no
        grep -qx "$nonce" "$KIT_DIR/$probe" 2>/dev/null && wrote=yes
        rm -f "$KIT_DIR/$probe"
        printf '%s' "$out" | grep -q "Usage:" && ran=yes
        echo "  answers:            yes"
        echo "  may create files:   $wrote"
        echo "  may run kit tools:  $ran"
        if [ "$wrote" = yes ] && [ "$ran" = yes ]; then
            echo "OK: roles can run unattended with these settings."
            exit 0
        fi
        die "roles would stall or fail with these settings: change run-role.args in $HARNESS (see --help). $CLI said:
$out"
        ;;
    --dry-run) DRY_RUN=1; shift ;;
    ""|-h|--help) usage ;;
esac
if [ "${1:-}" = --pipeline ]; then
    [ $# -ge 2 ] || usage
    PIPELINE="$2"; shift 2
fi

[ $# -ge 2 ] || usage
ROLE="$1"; shift
INPUT="$*"

case "$ROLE" in
    *[![:lower:][:digit:]-]*|"") die "bad role name '$ROLE': lower-case letters, digits and hyphens only." ;;
esac

# A file's body without its YAML header, and one field of that header.
body() { awk 'NR==1 && $0=="---" {h=1; next} h && $0=="---" {h=0; next} !h' "$1"; }
field() {
    awk -v k="$2" 'NR==1 && $0=="---" {h=1; next} h && $0=="---" {exit}
        h && index($0, k ":") == 1 {
            sub("^" k ":[[:space:]]*", ""); sub("[[:space:]]+$", ""); print; exit
        }' "$1"
}

# The pipeline: --pipeline, else the default on the project's Pipelines: line
# (the entry marked "(default)", else the first), else textbook.
if [ -z "$PIPELINE" ]; then
    line="$(sed -n 's/^Pipelines:[[:space:]]*//p' "$PROJECT_DIR/AGENTS.md" 2>/dev/null | head -n 1 || true)"
    case "$line" in "<"*) line="" ;; esac
    if [ -n "$line" ]; then
        PIPELINE="$(printf '%s\n' "$line" | tr ',' '\n' | grep '(default)' | head -n 1 || true)"
        [ -n "$PIPELINE" ] || PIPELINE="$(printf '%s\n' "$line" | cut -d, -f1)"
        PIPELINE="$(printf '%s' "${PIPELINE%%(*}" | tr -d '[:space:]')"
        PIPELINE_FROM="the Pipelines: line of $PROJECT_DIR/AGENTS.md"
    else
        PIPELINE=textbook
        PIPELINE_FROM="no Pipelines: line, so the default"
    fi
fi
case "$PIPELINE" in
    *[![:lower:][:digit:]-]*|"") die "bad pipeline name '$PIPELINE': lower-case letters, digits and hyphens only." ;;
esac

CORE=""
for dir in "$PROJECT_DIR/agents" "$KIT_DIR/extensions/agents" "$KIT_DIR/.claude/agents"; do
    if [ -f "$dir/stack-$ROLE.md" ]; then CORE="$dir/stack-$ROLE.md"; break; fi
done
[ -n "$CORE" ] || die "no stack-$ROLE.md in the project's agents/, extensions/agents/ or .claude/agents/."

# The folders the pipeline is read from, first match first: a folder with no
# pipeline.md, or one whose pipeline.md says extends:, adds to the next one
# down the list.
FOLDERS=()
for dir in "$PROJECT_DIR/pipelines/$PIPELINE" "$KIT_DIR/extensions/pipelines/$PIPELINE" "$KIT_DIR/pipelines/$PIPELINE"; do
    [ -d "$dir" ] || continue
    FOLDERS=("$dir" ${FOLDERS[@]+"${FOLDERS[@]}"})
    [ -f "$dir/pipeline.md" ] && [ -z "$(field "$dir/pipeline.md" extends)" ] && break
done
[ ${#FOLDERS[@]} -gt 0 ] || die "no pipeline '$PIPELINE' in the project's pipelines/, extensions/pipelines/ or pipelines/."

# The run's options, one "<option> <value>" per line: each pipeline.md
# header's defaults, base first, then this pipeline's part of the project's
# Options: line ("textbook: output xml, preview api; bank-improve: ...").
header_options() {
    awk 'NR==1 && $0=="---" {h=1; next} h && $0=="---" {exit}
        h && /^options:/ {o=1; next}
        o && /^[[:space:]]+[a-z-]+:/ {
            sub(/#.*/, ""); gsub(/[[:space:]]/, ""); sub(":", " "); print; next
        }
        o {o=0}' "$1"
}
OPTIONS="$(
    for dir in "${FOLDERS[@]}"; do
        [ -f "$dir/pipeline.md" ] && header_options "$dir/pipeline.md"
    done
    sed -n 's/^Options:[[:space:]]*//p' "$PROJECT_DIR/AGENTS.md" 2>/dev/null | head -n 1 |
        tr ';' '\n' | sed -n "s/^[[:space:]]*$PIPELINE:[[:space:]]*//p" | tr ',' '\n' |
        sed 's/^[[:space:]]*//; s/[[:space:]]*$//' | grep ' ' || true
)"
OPTIONS="$(printf '%s\n' "$OPTIONS" | awk 'NF == 2 {
    if (!($1 in v)) k[++n] = $1; v[$1] = $2 } END { for (i = 1; i <= n; i++) print k[i], v[k[i]] }')"

echo "run-role: pipeline $PIPELINE ($PIPELINE_FROM)" >&2
echo "run-role: options $(printf '%s' "$OPTIONS" | tr '\n' ',' | sed 's/,/, /g')" >&2
echo "run-role: core $CORE" >&2
BODY="$(body "$CORE")"
NOTES=""
for dir in "${FOLDERS[@]}"; do
    while IFS= read -r note; do
        [ -f "$note" ] || continue
        echo "run-role: note $note" >&2
        NOTES="${NOTES:+$NOTES, }\`${note#"$KIT_DIR"/}\`"
        BODY="$BODY

$(body "$note")"
    done < <(echo "$dir/roles/$ROLE.md"
             printf '%s\n' "$OPTIONS" | while read -r opt val; do
                 [ -n "$val" ] && echo "$dir/roles/$ROLE.$opt-$val.md"
             done)
done
[ -n "$NOTES" ] || echo "run-role: warning: pipeline $PIPELINE has no note for $ROLE" >&2

load_harness

PROJECT_NOTE=""
if [ -n "${STACK_PROJECT:-}" ]; then
    PROJECT_NOTE="
The project folder for this run is \`$STACK_PROJECT\`, not \`project/\`: read its
AGENTS.md instead of \`project/AGENTS.md\`, and take every project path from it."
fi

PROMPT="$BODY

## This run

You are running as a separate, non-interactive process, started by
\`tools/run-role.sh\` from the kit's root folder. Nobody will answer questions
during the run. Read the kit's \`AGENTS.md\` and the layer files it names first,
if they are not already in your context.$PROJECT_NOTE

The pipeline is \`$PIPELINE\`. Its notes for your role are already above,
after your role's own text: ${NOTES:-none}. They are the notes your dispatch
names; you need not read them again.

Where your role says to ask or escalate to the user, stop at that point and put
the question in your final report instead of waiting.

Validating and previewing are allowed (\`tools/api-check.sh\`,
\`tools/test-question.sh\`, \`tools/push-review.sh\`,
\`tools/render-check.sh\`): previewing is not publishing. Publishing
(\`tools/push-live.sh\`) and creating or changing quizzes are not: where your
role says to do one, skip it and say so in your report.

Your final output is your hand-off report.

Your input: $INPUT"

ROLE_ARGS="$(setting "args.$ROLE")"
build_cmd "$PROMPT" "${ARGS:+$ARGS }$ROLE_ARGS"

if [ "$DRY_RUN" = 1 ]; then
    shown=()
    for a in "${CMD[@]}"; do
        if [ "$a" = "$PROMPT" ]; then shown+=("<prompt below>"); else shown+=("$a"); fi
    done
    echo "Role: $ROLE, tool: $CLI"
    echo "Command: ${shown[*]}"
    echo "----- prompt -----"
    printf '%s\n' "$PROMPT"
    exit 0
fi

echo "run-role: $ROLE via $CLI, input: $INPUT" >&2
cd "$KIT_DIR"
exec "${CMD[@]}"
