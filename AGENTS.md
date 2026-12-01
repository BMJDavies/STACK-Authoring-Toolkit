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

Before dispatching a role or starting a section, also read
`extensions/harness.md`. It records, for the tool you are running in, how the
roles are dispatched, and the model and effort level each role gets.

## Before anything else

- No `extensions/`: `cp -r templates/extensions extensions` (local, ignored,
  needs no permission).
- No `project/AGENTS.md`, or it still says "Template from the kit": do not
  author, validate or publish. Follow `docs/ONBOARDING.md`.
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
reviewing any question, read it verbatim, never from memory or a summary.
Try STACK's `master` branch first, then `dev`:

    curl -fsSL https://raw.githubusercontent.com/maths/moodle-qtype_stack/master/agents/stack_essentials.md
    curl -fsSL https://raw.githubusercontent.com/maths/moodle-qtype_stack/dev/agents/stack_essentials.md

Run the first command. If it fails, or what it returns does not begin with
`# STACK essentials`, run the second and apply the same check. If both fail,
stop. Do not author, validate or review anything, and tell the user the
essentials file could not be read. Tell the user which branch you read when it
was `dev`. (`-f` makes a missing file an error; without it curl prints
"404: Not Found" and succeeds.) Where the essentials file and the style guide
disagree, the style guide wins.

STACK's question review checklist is the second source for the reviewer and
the enricher: a quality checklist that builds on the essentials file. Before
reviewing or enriching a question, read it verbatim in the same way, `master`
first, then `dev`:

    curl -fsSL https://raw.githubusercontent.com/maths/moodle-qtype_stack/master/agents/stack_question_review.md
    curl -fsSL https://raw.githubusercontent.com/maths/moodle-qtype_stack/dev/agents/stack_question_review.md

Here the check is that what is returned begins with `# Question quality
review`. If both fail, tell the user and carry on without it rather than
stopping (the reviewer with `reviewing-checklist.md` alone): STACK calls its
checklist optional, and the kit's own rules stand on their own. Where STACK's checklist and the kit's style guide
or checklist disagree, the kit's wins.

STACK's guide to improving STACK itself is for every role: how to turn a
defect you worked around, code repeated between questions, or documentation
that misled you into a suggestion the user can raise. Read it in the same way,
`master` first, then `dev`, when a question needs a workaround or you meet one
of those:

    curl -fsSL https://raw.githubusercontent.com/maths/moodle-qtype_stack/master/agents/stack_upstream.md
    curl -fsSL https://raw.githubusercontent.com/maths/moodle-qtype_stack/dev/agents/stack_upstream.md

Here the check is that what is returned begins with `# Improving STACK
itself`. If both fail, tell the user and follow `style-guide.md`, "Suggesting
changes to STACK", alone.

STACK's change log for agents records each significant change in STACK, with
the version that brought it, and each known defect, with its workaround (the
format is in its `about` field). Read it before writing a workaround, and
before relying on a feature newer than the installed STACK. If
`STACK_CHANGELOG` in `project/project.conf` names a copy, read that one.
Otherwise read `dev` first, which lists the changes made since the installed
release, then `master`:

    curl -fsSL https://raw.githubusercontent.com/maths/moodle-qtype_stack/dev/agents/changelog.json
    curl -fsSL https://raw.githubusercontent.com/maths/moodle-qtype_stack/master/agents/changelog.json

Here the check is that what is returned is JSON with a `changes` list. If both
fail, tell the user, and write no workaround without a drafted entry
(`style-guide.md`, "Workarounds for STACK defects"). `tools/check-workarounds.sh`
reads the same copy.

For the kit's maintainer: the essentials file and the review checklist are on
`master` from STACK 4.15.0. `stack_upstream.md` and `changelog.json` are new
in December 2026, and are on neither branch until STACK merges them; until
then their curl commands fail. These are the only places the URLs appear,
apart from the default in `tools/check-workarounds.sh`.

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
- Each role also lists its upstream suggestions: changes STACK itself should
  make, each drafted in `project/stack-upstream/<id>.md` for the user to
  raise. Unlike frictions, these are looked for (`style-guide.md`,
  "Suggesting changes to STACK"). Raise them with the user at the end of the
  run, with the frictions.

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

Code that avoids a defect in STACK is a workaround. Mark it as STACK's
essentials file says: a `[[todo tags="stack-workaround, <tag>"]]` block and a
`/* <tag> */` comment at the code, where the tag is `iss<n>` for GitHub issue
`<n>`, or the defect's change-log id while there is no issue. They stay until
STACK is fixed; `tools/check-workarounds.sh` reports which can be removed. The
kit's rules are in `style-guide.md`, "Workarounds for STACK defects".

When the user answers in the conversation, change the XML, delete the block,
re-validate and re-publish. When the user has edited in Moodle, pull their edits
back into the approved file before any re-publish, or they are overwritten.

## Validation

    tools/api-check.sh <file>       fast inner loop, seconds per question
    tools/test-question.sh <file>   the real gate, before anything goes live

Every question embeds at least two test cases, one correct and one wrong.
Without them the marking logic is untested, and a broken question is
indistinguishable from a working one.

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

## Where to read further

| File | Read it when |
|---|---|
| `docs/WORKFLOW.md` | Before producing a section, and when something goes wrong |
| `docs/LESSONS.md` | Once, early. It explains why the rules exist |
| `docs/SETUP.md` | While installing, or when changing the Moodle setup |
| `docs/MULTIPLE-PROJECTS.md` | When the user is working in a project folder other than `project/` |
