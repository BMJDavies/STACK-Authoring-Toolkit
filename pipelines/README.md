# Pipelines

**Audience: the assistant, and anyone writing or adapting a pipeline.**

A pipeline is a process that combines the kit's roles (`.claude/agents/`) and
tools (`tools/CATALOGUE.md`) into a tested way of doing one job. It is a
folder of files, so that a process survives the session that designed it.
The rules in the kit's `AGENTS.md`, "Rules", bind every pipeline: a pipeline
decides the order of the work, never whether those rules apply.

The user runs a pipeline one unit at a time: `/run <unit> <args>`, or in
words. `/status` reports where the current unit is.

## Where pipelines live

A pipeline is a folder, `<name>/`, holding:

- `pipeline.md`: the process (below).
- `roles/<role>.md`: a note for each role it dispatches (below), and
  `roles/<role>.<option>-<value>.md` for what one option value adds
  ("Options").
- `conventions.md`, if it needs one: how it delivers questions (quiz
  settings, pages), read after the style guide where its role notes say.

Looked up by name, first match wins:

1. `project/pipelines/<name>/`: designed or adapted for this project. The
   project is its own repository, so the process travels with what it made.
2. `extensions/pipelines/<name>/`: this user's, for every project.
3. `pipelines/<name>/`: shipped with the kit. Never edit these for one
   project or one user: adapt them in one of the folders above ("Adapting a
   part").

`project/AGENTS.md` names the pipelines the project uses, the first being the
default for a bare `/run`, and any option settings:

    Pipelines: textbook (default), bank-improve
    Options: textbook: output xml, preview api; bank-improve: user-review per-unit

On the `Options:` line, each pipeline's settings follow its name and a colon,
as `<option> <value>` pairs separated by commas; a semicolon separates
pipelines. An option not set keeps the header's default; `Options: none` sets
nothing. With no such lines, the pipeline is `textbook` with its default
options.

## Who runs a pipeline

You coordinate, in the main conversation, and dispatch each role the way
`extensions/harness.md` says. A subagent cannot spawn subagents, so the
coordination stays there rather than being delegated. You do not author
questions or make substantive edits: that is the roles' work, except where a
pipeline's step says otherwise. Verify each step's output yourself rather
than trusting a role's report of success, and keep the progress log
("Progress log"). The rules in the kit's `AGENTS.md` apply throughout. End
every unit with the offer in `AGENTS.md`, "Contributing back". A pipeline's
own "Who runs it" adds only what is particular to it.

## A role at dispatch: its core, then notes

A step names a role as "Role `stack-<role>`, with this pipeline's note". The
role it dispatches is, in this order:

1. **The core**, `stack-<role>.md`: what the role does in every pipeline,
   straight through. The first found in `project/agents/`,
   `extensions/agents/`, `.claude/agents/`.
2. **The notes**, `roles/<role>.md` and the option notes the run's options
   select, from each folder the pipeline is read from, base first: the
   kit's, then the user's, then the project's. A note says what this
   pipeline gives the role and wants back, in its own words: the unit id,
   the spec, the inputs, the outputs, the gate, the preview target, where
   reports go, and any step of its own.

Where they disagree, the later wins, as with the layer files. Neither holds
branches on a pipeline or an option ("if there is no Moodle", "for a bank"):
a pipeline that needs a role to work differently has its own note.

Each core and note is a plain markdown prompt; a core's YAML header holds
only a name and a description, which Claude Code uses to register the role.
Dispatch the way `extensions/harness.md` says:

- **Claude Code subagents** are registered from `.claude/agents/`, the kit's
  cores. Name the note paths in the dispatch prompt: the core tells the role
  to read them first. A core found elsewhere is passed, with its notes, as
  the prompt to a general-purpose subagent.
- **`tools/run-role.sh --pipeline <name> <role> <input>`**, with no
  subagents, runs the role as its own process: it puts the core and the notes
  into one prompt, and names the files on stderr.
- **In the conversation**, if neither works: read the core and its notes as
  you start the role. That loses some of the independence, so keep the
  hand-offs as files and re-run validation as the reviewer rather than
  trusting your own earlier result.

## Where a unit's files go

Every pipeline that produces questions keeps one lifecycle, in the project
folder: input, spec, draft, approved, then delivered or handed over.

| What | Where |
|---|---|
| Inputs: a book, a bank export, a brief | `sources/` |
| The unit's specs, in the format of `reference/spec-format.md` | `content/plans/<unit-id>.md` |
| Drafts | `content/drafts/` |
| Approved files, the master copy | `content/approved/` |
| Reviews and reports | `feedback/`, named from the unit id |
| Drafted suggestions for STACK | `stack-upstream/`, named by change-log id |

A pipeline may add a subfolder (`bank-improve` keeps a bank's questions in
`<bank>/` in each), never a folder of its own beside these. A pipeline that
produces nothing, such as a review, writes only its report to `feedback/`.

## The gate

The header's `gate` is the strongest validator the pipeline uses with its
default options. An option value that changes `needs` may name another in the
pipeline's "Options". Steps and notes call it "the gate", and the coordinator
names the one in force at each dispatch. `tools/test-question.sh` needs a Moodle.
`tools/api-check.sh`, with `tools/render-sweep.sh` and
`tools/audit-draft.py`, is the strongest check without one: a pipeline whose
gate it is says at the start of the run, and at the hand-over, what it cannot
catch (`tools/CATALOGUE.md`, "What the API check cannot catch"). Where an
option brings in Moodle, a step tagged with that value runs
`tools/test-question.sh`.

The author's inner loop is the fast `tools/api-check.sh`, which can
false-fail. Its confirmation for a failure that makes no sense is
`tools/test-question.sh` on that one file where the gate is
`test-question.sh`, and escalation, with the specific error, where it is the
API check. Name it at dispatch as "the confirmation".

## Tools are found the same way

A step names a tool by name, looked up in `project/tools/`,
`extensions/tools/`, `tools/`, first match wins.

## Adapting a part

A pipeline, core or tool found outside the kit is one of:

- **new**: a name the kit does not have.
- **an addition**: its header says `extends: <name>`, and it holds only what
  it changes. Read the part of that name from the next folder down the list,
  then the addition: its header fields and any `## ` section it repeats
  replace the original's, and anything else is added. A pipeline addition may
  have no `pipeline.md` at all, only role notes. It keeps getting the kit's
  fixes: prefer it. A core has no additions: to change what a role does in
  one pipeline, write a note.
- **a replacement**: a full copy, its header saying `based-on:` and the kit
  commit it was copied at (`<name>@<kit commit>` for a pipeline). The kit's
  later fixes do not reach it; if the kit's file has changed since that
  commit, say so to the user.

An adapted pipeline keeps the name it adapts, so that it shadows the kit's and
the aliases (`/develop-section`) still reach it. If a step's gate tool is
found outside the kit, say so to the user at the start of every run: a
replaced gate can weaken validation without anyone noticing.

## Progress log

Keep `project/content/progress.log` current, with `tools/log.sh`, so the user
can check status (`/status`) without interrupting you. Every line carries the
unit id in brackets, so entries stay identifiable when more than one unit is
in flight:

- At the start of a unit: `tools/log.sh "MANAGER [<unit-id>]: starting"`.
  Never `--clear`: the log is the project's running record, read by `/status`
  until the user has finished with every unit in it, and may hold another
  pipeline's lines.
- Before dispatching a role: `dispatching <role>`
- After a hand-off: `received <role> hand-off`
- Before a publish: `publishing`, so a push cut short can be traced
- On completion or escalation: `complete` or `escalating: <reason>`

Use `tools/log.sh`, not a raw `echo` with an inline `$(date)`: the subshell
triggers a permission prompt on every new message.

## The header

A new pipeline starts from `templates/pipeline/`: `pipeline.md`, this header
with every field commented and a skeleton body, and `roles/`, with an example
note.

```yaml
---
name: textbook
description: One sentence: what the pipeline produces.
for: Who it suits.
needs: moodle              # file | project | api | maxima | moodle (tools/CATALOGUE.md)
gate: tools/test-question.sh   # the strongest validator the pipeline uses
extends:                   # an addition to the pipeline of this name, or:
based-on:                  # a copy of <name>@<kit commit>
scope: from-course-md      # book | course | from-course-md | none
units:
  section: "<chapter> <section> [source path]"
options:                   # each with its default; set in project/AGENTS.md
  output: moodle
  preview: moodle
  user-review: none
---
```

- `needs` is the highest group, in `tools/CATALOGUE.md`'s order, among the
  tools the pipeline uses with its options set. The header gives it for the
  defaults; the body's Options says how other values change it. Every
  pipeline needs at least a project folder, for `tools/stack-guide.sh`.
- `scope` is the scope of `project/course.md` that applies: `from-course-md`
  means the one `course.md` records for STACK questions; `none` means there is
  no course to apply.
- `units` maps each unit's name to its arguments. Each unit has a section of
  the body, `## Unit: <name>`.
- `extends` and `based-on` are for adapted pipelines ("Adapting a part"); a
  shipped one leaves both empty. `based-on` makes drift visible.

## Options

Options are only for what changes which steps and notes a run uses. Anything
else the user wants goes into `project/AGENTS.md` as a plain note, which the
roles read.

| Option | Values | Means |
|---|---|---|
| `output` | `xml` | Results stay as files under `project/content/`, handed over to the user. |
| | `moodle` | Published in place; questions in attempted quizzes get a new version. |
| | `moodle-copy` | Published to a new category; the originals are untouched. |
| `preview` | `none` | No preview. |
| | `api` | STACK's demonstration page, served by the API container at `http://localhost:3080/stack.php`: load the file, answer as a student. No Moodle, no theme or quiz behaviour. |
| | `moodle` | Drafts pushed to the review quiz, not live. Previewing is not publishing. |
| `user-review` | `none` | No stop beyond the pipeline's own `[user]` steps. |
| | `per-unit` | A stop for the user after each unit, before anything is published. |

An option never branches inside a step or a note. Its value selects which
parts are used, and each part reads straight through:

- **A tagged step.** A heading that ends with `(<option>: <value>)`, or
  several values, `(output: moodle, moodle-copy)`, is used only when the
  option has one of those values; otherwise the step, or the section under
  that heading, is left out whole. Alternatives share a number:
  `### 10. Publish (output: moodle)` and `### 10. Hand over (output: xml)`.
  An untagged step is always used, and is written to read the same on every
  route through it.
- **An option note.** `roles/<role>.<option>-<value>.md` is added after
  `roles/<role>.md` only when the option has that value. For example,
  `textbook/roles/reviewer.preview-moodle.md` gives the reviewer its preview
  quiz; with `preview: api` the reviewer never sees it.

The selecting is done before anyone reads: by you, as `/run` says, and by
`tools/run-role.sh`. Name to each role only the notes its options select.

A pipeline's header lists the default for each option it has. Its body's
"Options" lists the values it supports, each with what it selects and what
it needs; any other value is an error, reported before the run starts. A
shared step that more than one pipeline uses lives in `pipelines/steps/`,
and a step uses it by naming it.

## The body

First what every unit shares: the gate and what a weaker one cannot catch, the
option values supported, anything particular about who coordinates. Then one
`## Unit: <name>` section per unit. Each step is a heading, then a line naming
what it uses, then its instructions:

```markdown
### 4. Author
Role `stack-author`, with this pipeline's note. In: the plan. Out:
`content/drafts/<file>.xml`. Gate: `tools/api-check.sh`, by the author.
```

- A step names one role or tool, or says the coordinator does it. A role it
  names has a note in the pipeline's `roles/`.
- `In` and `Out` are artefacts: files, or a short report. Never reasoning.
- `Gate`: the check a step's output must pass before the next step, and who
  runs it.
- `[user]` in a step's heading marks a step where the user decides; an
  option tag at its end, a step used only with that value ("Options").
- A step that writes to Moodle says so, and says what approved it: an
  earlier `[user]` step, or the request for the unit.

## Checks a pipeline must pass

Run them on any new or adapted pipeline before its first run, and report each
error or warning to the user.

Errors:

- `output: moodle` or `moodle-copy`, or `preview: moodle`, with `needs` below
  `moodle`.
- An option value the body does not support.
- A step that writes a draft with no later step re-running the gate on it.
  A review step counts: it re-runs the gate before its own trivial fixes.
- A review step that does not re-run validation itself.
- A step that writes to Moodle with no approval first: a `[user]` step, or
  the user's request for the unit where the pipeline says that is approval.
- A hand-off that passes reasoning rather than artefacts.
- A step or note that branches on an option or a pipeline ("with
  `output: xml`...", "if there is no plan"). Make it a tagged step or an
  option note.
- No step that reads STACK's guidance (`tools/stack-guide.sh`) and
  `project/course.md` before planning, writing or reviewing. The kit's cores
  count: they read both as the kit's `AGENTS.md`, "Content rules", says.

Warnings:

- `output: moodle` or `moodle-copy` with `gate: tools/api-check.sh` and no
  step tagged with that value that runs `tools/test-question.sh`. The API
  check does not import the question into Moodle, so publishing it is the
  first real import. Say what that risks.
- A gate tool found outside the kit (above).
- `based-on` naming a pipeline that has changed since the copy.
