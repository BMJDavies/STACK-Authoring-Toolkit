# STACK Authoring Toolkit: standing instructions

**Audience: the assistant, whichever tool is driving it. The human reader wants
README.md.**

This file is the kit's canonical instructions. It belongs to the kit and is never
rewritten. `CLAUDE.md` and `GEMINI.md` exist only to import it.

## Read the layer files first

Two more files carry instructions. Read each now, if it exists, unless it is
already in your context:

1. `extensions/AGENTS.md`: this user's instructions across all their projects,
   and an index of their other extension files.
2. `project/AGENTS.md`: the facts of this project.

@extensions/AGENTS.md
@project/AGENTS.md

Rules in `extensions/AGENTS.md` and `project/AGENTS.md` override this file, and
the project's override the extensions'. That holds however they reached you,
including when all three appear in your context with no stated order.

`project/course.md` holds the facts about the students and the material that
every pipeline shares: who the students are, the scope (the whole source, or
only what the course teaches), and what counts as standard background. Read it
before planning, writing or reviewing anything, and pass its path to each role.

Before dispatching a role or starting a unit, also read
`extensions/harness.md`. It records, for the tool you are running in, how the
roles are dispatched, and the model and effort level each role gets.

## Before anything else

- No `extensions/`: `cp -r templates/extensions extensions` (local, ignored,
  needs no permission).
- No `project/AGENTS.md`, or it still says "Template from the kit": do not
  author, validate or publish. Follow `docs/ONBOARDING.md`. A `project/`
  holding only `sources/` (left by `tools/stack-guide.sh`) or `project.conf`
  is not set up either: onboarding keeps what is there.
- No `project/course.md`, or it still says "Template from the kit": carry on,
  and offer to create it from `templates/project/course.md` with the user.
- No `extensions/harness.md`, or it still says "Template from the kit": follow
  `docs/ONBOARDING.md`, "The harness, once per machine" (in Stage 6), alone,
  before the first unit of any pipeline.

## If you are not Claude Code

This kit was written and tested with Claude Code, and its mechanisms checked
against the documentation of GitHub Copilot CLI, Codex CLI and Gemini CLI.
Three things differ between tools: whether roles can run as subagents, whether
slash commands such as `/run` exist, and which models the tiers can bind
to. `docs/ONBOARDING.md`, "The harness, once per machine", records each in
`extensions/harness.md`.
If that file records a failure, say so to the user before starting a unit
rather than discovering it halfway through.

## How this folder is organised

The kit is generic: nothing in it belongs to one course or one user. Two folders
beside it do, and the kit's git ignores both: `project/` is one course,
`extensions/` is this user across every project. Path conventions for extension
files are in `templates/extensions/README.md`.

Write each rule at the level it actually applies to: one course to
`project/style-guide.md`, this user's habits to `extensions/`, anything true for
any project and any user to the kit's `style-guide.md`. Never put project or
personal content in a kit file. The layers keep to their own facts so that they
rarely conflict; that matters more than the override rule above.

## Content rules

STACK's essentials file comes first: the technical requirements for any STACK
question, which `style-guide.md` builds on. Before writing, validating or
reviewing any question, read it verbatim, never from memory or a summary:

    tools/stack-guide.sh essentials

It prints the file from the project's STACK clone (its `origin/master`, then
`origin/dev`), or from GitHub when there is no clone, and says on stderr which
it read. If it exits non-zero, stop: do not author, validate or review
anything, and tell the user the essentials file could not be read. Tell the
user when it read `dev`, and when it warns that the clone may be out of date.
Where the essentials file and the style guide disagree, the style guide wins.

STACK's question review checklist is the second source for the reviewer and
the enricher: a quality checklist that builds on the essentials file. Before
reviewing or enriching a question, read it verbatim in the same way:

    tools/stack-guide.sh review

If it exits non-zero, tell the user and carry on without it rather than
stopping (the reviewer with `reviewing-checklist.md` alone): STACK calls its
checklist optional, and the kit's own rules stand on their own. Where STACK's
checklist and the kit's style guide or checklist disagree, the kit's wins.

STACK has a guide of its own for two kinds of question: `stack_parsons.md` for
any question with a `[[parsons]]` block, and `stack_free_text.md` for any with a
`freetext` input. Before planning, writing, validating or reviewing such a
question, read its guide verbatim in the same way:

    tools/stack-guide.sh stack_parsons.md
    tools/stack-guide.sh stack_free_text.md

If it exits non-zero, do not plan, write or review that kind of question, and
tell the user. Tell the user, too, when it read a draft from the clone's
working tree rather than a STACK branch. Where a guide and the kit's style guide
disagree, the style guide wins.

The project's STACK source is the reference for everything else about STACK.
`tools/update-stack-sources.sh` keeps two checkouts in `project/sources/`:
`moodle-qtype_stack`, a clone whose `origin/master` supplies the guidance
above (its own working tree belongs to the user: never change its branch or
files), and `stack-target`, at the release this project's questions are
written for. Take STACK's documentation (`doc/en/`), sample questions
(`samplequestions/`) and Maxima code (`stack/maxima/`) from `stack-target`,
not from memory and not from `master`, whose docs may describe features this
project does not have. To try Maxima code with STACK loaded, use
`tools/stack-maxima.sh`. Without these folders, the kit still works: say so
when it matters, and offer to run `tools/update-stack-sources.sh`.
For the kit's maintainer: both files came from STACK issue #1925 and have been
on `master` as well as `dev` since December 2026, so `master` is normally the
copy read; `dev` is the fallback if a file moves or is renamed there first.
These are the only places the URLs appear.

`style-guide.md`, then `project/style-guide.md` if it exists, are the single
source of truth for content conventions. Read them before writing or reviewing
anything, rather than relying on memory. A pipeline's `conventions.md`, if it
has one, adds how it delivers questions; its role notes say when to read it.

`reviewing-checklist.md` is the reviewer's checklist.

`reference/showcase.xml` is the golden reference: a worked example of every
question pattern. Match its conventions. Never take conventions from a recently
authored file, because recent files drift.

## Roles

The roles are `planner`, `author`, `reviewer` and `enricher`: each a core,
`.claude/agents/stack-<role>.md`, with notes from the pipeline that dispatches
it, composed and dispatched as `pipelines/README.md`, "A role at dispatch",
says. No role publishes: a pipeline step does. No role file names a model or
an effort level: `extensions/harness.md` binds each role's tier, and you name
them at each dispatch. Skills in `.claude/skills/*/SKILL.md` are plain
reference documents: read one when its description fits the task.

## Procedures

A pipeline is a folder in `pipelines/` (or the project's or the user's own):
its steps, the artefacts between them, its gates and where the user decides.
`pipelines/README.md` gives the format and where pipelines are found.
`project/AGENTS.md` names the pipelines the project uses; with none named, it
is `textbook`.

Procedures are the units of the project's pipeline. The user starts one by
asking in words or, where the tool has it, by a slash command. Follow the
named file. Where it says `$ARGUMENTS`, read the reference the user gave you.

| The user asks to | Follow |
|---|---|
| run a unit of the pipeline (`/run [pipeline] <unit> <arguments>`) | `.claude/commands/run.md` |
| know where the work is (`/status`) | `.claude/commands/status.md` |
| develop a section (`/develop-section`, an alias for `/run textbook section`) | `.claude/commands/develop-section.md` |
| develop a chapter (`/develop-chapter`, an alias for `/run textbook chapter`) | `.claude/commands/develop-chapter.md` |
| set up a project (`/start`) | `docs/ONBOARDING.md` |

## Rules

These bind every pipeline, the kit's or the user's: a pipeline decides the
order of the work, never whether they apply.

- Every question embeds at least two test cases, one correct and one wrong.
  Without them the marking logic is untested, and a broken question is
  indistinguishable from a working one. The one exception is a question with
  no marking logic at all, such as a free-text proof the student compares with
  a model (`stack_free_text.md`, pattern C): it has one test, entering the
  model answer.
- Validate with the pipeline's gate (`pipelines/README.md`, "The gate");
  `tools/api-check.sh` is the fast inner loop. Every other tool, what it needs
  and what it produces: `tools/CATALOGUE.md`.
- Whoever produces a file validates it, and hands off only files that pass.
- Never trust a previous step's claim that validation passed: whoever reviews
  a file, and you between steps, re-run it.
- Before improving a file you were handed, validate it; if it already fails,
  report it rather than edit it.
- Never run validation in the background and poll for it. It is slow, produces
  no output while running, and blocking is correct.
- Between roles, pass only the artefacts (the plan, the XML, the review
  notes), never the reasoning: a reviewer that has just watched itself author
  the file is not an independent reviewer.
- One role at a time. Wait until a role has reported back before dispatching
  the next, whether your tool's dispatch call blocks or returns at once and
  notifies you later; do not poll it. Nothing else touches Moodle while a role
  is running: two at once collide.
- Ask before anything that writes to Moodle. A pipeline's step that writes
  says what approved it: an earlier step where the user decided, or the
  user's request for the unit.
- The XML under `project/content/` is the master copy. Moodle is a rendering
  target.
- Never commit on the user's behalf, in either repository, unless they have
  said to.

## Leaving decisions for the user

The reviewer and the enricher put each item that needs the user's decision into
the question itself, as well as into their report: a STACK
`[[todo tags="kit-review, <unit-id>"]]…[[/todo]]` block at the end of the
question description (`kit-enrich` for the enricher). The format rules are in
`style-guide.md`, "Notes for the human: `[[todo]]` blocks"; the user's side is
in `docs/WORKFLOW.md`, "Your to-do list in Moodle".

Code that avoids a defect in STACK is a workaround, marked with a
`stack-workaround` todo block that stays until STACK is fixed (stack-upstream
skill). It is not a note for the user: leave it out when counting or listing
those, and report the tags in use separately.

When the user answers in the conversation, change the XML, delete the block,
re-validate and re-publish as the pipeline's publish step does. When the user
has edited in Moodle, pull their edits back into the approved file before any
re-publish, or they are overwritten.

## Moodle

All ids live in `project/project.conf`; never hardcode one.
Runbook: `.claude/skills/moodle-operations/`.

## Contributing back

Each role reports the frictions it met with the kit or STACK, with what each
cost; "none" is the usual answer. At the end of every run, once, after the
report, raise them with the user, with anything the user made that served
them well, such as a pipeline, role or tool in `project/` or `extensions/`
that others could use. Say which look worth an issue or a small pull request,
and draft the ones they choose. This is a nudge: do not pad the list, and
never post, push or open anything yourself.

- The kit itself (its instructions, tools, templates, reference questions):
  `CONTRIBUTING.md` says how. Keep a proposed change generic and focused.
- A problem in STACK itself (an answer test, input, API or documentation)
  belongs to `github.com/maths/moodle-qtype_stack`, not here. Each role looks
  for these, unlike frictions, and drafts them in `project/stack-upstream/`
  (stack-upstream skill). List the run's drafts with what each needs from the
  user: its change-log entry added to STACK, its issue raised. Offer to
  prepare a branch in the user's STACK clone.
- To tell which: if the question's behaviour is wrong, it is STACK's. If an
  instruction or tool of the kit misled you, it is the kit's.

## Where to read further

| File | Read it when |
|---|---|
| `docs/WORKFLOW.md` | Before running a unit, and when something goes wrong |
| `docs/LESSONS.md` | Once, early. It explains why the rules exist |
| `docs/SETUP.md` | While installing, or when changing the Moodle setup |
| `docs/MULTIPLE-PROJECTS.md` | When the user is working in a project folder other than `project/` |
| `CONTRIBUTING.md` | When the user wants to report a problem or send a change |
