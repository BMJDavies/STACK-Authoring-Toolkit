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
every workflow shares: who the students are, the scope (the whole source, or
only what the course teaches), and what counts as standard background. Read it
before planning, writing or reviewing anything, and pass its path to each role.

Before dispatching a role or starting a section, also read
`extensions/harness.md`. It records, for the tool you are running in, how the
roles are dispatched, and the model and effort level each role gets.

## Before anything else

- No `extensions/`: `cp -r templates/extensions extensions` (local, ignored,
  needs no permission).
- No `project/AGENTS.md`, or it still says "Template from the kit": do not
  author, validate or publish. Follow `docs/ONBOARDING.md`.
- No `project/course.md`, or it still says "Template from the kit": carry on,
  and offer to create it from `templates/project/course.md` with the user.
- No `extensions/harness.md`, or it still says "Template from the kit": follow
  Stage 0 of `docs/ONBOARDING.md` before the first section.

## If you are not Claude Code

This kit was written and tested with Claude Code, and its mechanisms checked
against the documentation of GitHub Copilot CLI, Codex CLI and Gemini CLI.
Three things differ between tools: whether roles can run as subagents, whether
`/develop-section` exists as a command, and which models the tiers can bind
to. Stage 0 of `docs/ONBOARDING.md` records each in `extensions/harness.md`.
If that file records a failure, say so to the user before starting a section
rather than discovering it halfway through.

## How this folder is organised

The kit is generic: nothing in it belongs to one course or one user. Two folders
beside it do, and the kit's git ignores both: `project/` is one course,
`extensions/` is this user across every project. Path conventions for extension
files are in `templates/extensions/README.md`.

Write each rule at the level it actually applies to: one course to
`project/style-guide.md`, this user's habits to `extensions/`, anything true for
any textbook and any user to the kit's `style-guide.md`. Never put project or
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

For the kit's maintainer: both files are on `master` from STACK 4.15.0. These
are the only places their URLs appear; STACK's change log and its guide to
improving STACK are fetched as the stack-upstream skill says.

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
anything, rather than relying on memory.

`reviewing-checklist.md` is the reviewer's checklist.

`reference/showcase.xml` is the golden reference: a worked example of every
question pattern. Match its conventions. Never take conventions from a recently
authored file, because recent files drift.

## The pipeline

    develop-section -> planner -> author -> validate -> reviewer -> approved -> live

| Role | Definition | Reasoning tier | Produces |
|---|---|---|---|
| planner | `.claude/agents/textbook-planner.md` | `deepest` | a plan document, no code |
| author | `.claude/agents/textbook-author.md` | `standard` | validated Moodle XML |
| reviewer | `.claude/agents/textbook-reviewer.md` | `rigorous` | an approved file, published |
| enricher | `.claude/agents/textbook-enricher.md` | `rigorous` | improved feedback on live content |

Each role file is a plain markdown prompt. Its YAML header holds only a name and
a description, which Claude Code uses to register the role; the body is
portable. No role file names a model or an effort level: those come from
`extensions/harness.md` and are named at each dispatch.
Skills in `.claude/skills/*/SKILL.md` are plain reference documents: read one
when its description fits the task.

The value is in the separation, not the mechanism. The planner must name the
misconception before any code exists. The author cannot hand off a file that
fails validation. The reviewer re-runs validation instead of trusting the
author, which is the single habit that catches the most defects.

- Dispatch each role the way `extensions/harness.md` says. With no subagents,
  run each role as its own process with `tools/run-role.sh <role> <input>`; such
  a run is told not to publish, so publish yourself afterwards, asking first. Carry
  only the artefacts between roles (the plan, the XML, the review notes), never
  the reasoning: a reviewer that has just watched itself author the file is not
  an independent reviewer.
- If neither works, perform the roles yourself in this conversation, in
  sequence, re-reading each role file as you start it. That loses some of the
  independence, so keep the hand-offs as files and re-run validation as the
  reviewer rather than trusting your own earlier result.
- One role at a time. Wait until a role has reported back before dispatching
  the next, whether your tool's dispatch call blocks or returns at once and
  notifies you later; do not poll it. Nothing else touches Moodle while a role
  is running: two at once collide.
- The author validates its own work and hands off only files that pass.
- The reviewer re-runs validation rather than trusting the author.
- Each role reports the frictions it met with the kit or STACK, usually none.
  At the end of the run, raise them with the user and offer to discuss them or
  draft an issue or pull request (`docs/WORKFLOW.md`, "Frictions").
- Each role also lists its upstream suggestions for STACK, drafted in
  `project/stack-upstream/`; raise them at the end of the run too
  (stack-upstream skill).

## Procedures

The user starts these by asking in words or, where the tool has it, by a slash
command of the same name. Follow the named file. Where it says `$ARGUMENTS`,
read the reference the user gave you.

| The user asks to | Follow |
|---|---|
| develop a section ("develop Ch5 Section B", `/develop-section`) | `.claude/commands/develop-section.md` |
| develop a chapter ("develop Ch4", `/develop-chapter`) | `.claude/commands/develop-chapter.md` |
| set up a project (`/start`) | `docs/ONBOARDING.md` |

## Leaving decisions for the user

The reviewer and the enricher put each item that needs the user's decision into
the question itself, as well as into their report: a STACK
`[[todo tags="kit-review, <section-id>"]]…[[/todo]]` block at the end of the
question description (`kit-enrich` for the enricher). The format rules are in
`style-guide.md`, "Notes for the human: `[[todo]]` blocks"; the user's side is
in `docs/WORKFLOW.md`, "Your to-do list in Moodle".

Code that avoids a defect in STACK is a workaround, marked with a
`stack-workaround` todo block that stays until STACK is fixed (stack-upstream
skill).

When the user answers in the conversation, change the XML, delete the block,
re-validate and re-publish. When the user has edited in Moodle, pull their edits
back into the approved file before any re-publish, or they are overwritten.

## Validation

    tools/api-check.sh <file>       fast inner loop, seconds per question
    tools/test-question.sh <file>   the real gate, before anything goes live

Every question embeds at least two test cases, one correct and one wrong.
Without them the marking logic is untested, and a broken question is
indistinguishable from a working one. The one exception is a question with no
marking logic at all, such as a free-text proof the student compares with a
model (`stack_free_text.md`, pattern C): it has one test, entering the model
answer.

## Moodle

All ids live in `project/project.conf`; never hardcode one.
Publish with `tools/push-live.sh <xml> <quiz-id> --course=<key>`.
Runbook: `.claude/skills/moodle-operations/`.

## Standing rules

- Never run validation in the background and poll for it. It is slow, produces
  no output while running, and blocking is correct.
- Never trust a previous step's claim that validation passed. Re-run it.
- Never commit on the user's behalf, in either repository, unless they have said
  to.
- The XML under `project/content/` is the master copy. Moodle is a rendering
  target.
- Ask before doing anything that writes to Moodle. Approving a section or
  chapter plan is approval to publish what it produces, unless the user has
  asked to approve publishing separately; then tell the reviewer to stop
  before publishing, and ask.

## Contributing back

A problem you meet is worth reporting once the user agrees. Say what it cost,
and draft the issue or pull request for them. You never post, push or open
anything yourself.

- The kit itself (its instructions, tools, templates, reference questions):
  `CONTRIBUTING.md` says how. Keep a proposed change generic and focused.
- A problem in STACK itself (an answer test, input, API or documentation)
  belongs to `github.com/maths/moodle-qtype_stack`, not here.
- To tell which: if the question's behaviour is wrong, it is STACK's. If an
  instruction or tool of the kit misled you, it is the kit's.
- `docs/WORKFLOW.md` ("Frictions") says when to mention what came up.

## Where to read further

| File | Read it when |
|---|---|
| `docs/WORKFLOW.md` | Before producing a section, and when something goes wrong |
| `docs/LESSONS.md` | Once, early. It explains why the rules exist |
| `docs/SETUP.md` | While installing, or when changing the Moodle setup |
| `docs/MULTIPLE-PROJECTS.md` | When the user is working in a project folder other than `project/` |
| `CONTRIBUTING.md` | When the user wants to report a problem or send a change |
