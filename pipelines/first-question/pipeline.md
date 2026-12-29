---
name: first-question
description: Write one STACK question from a short brief, validated without Moodle.
for: Newcomers trying STACK; anyone prototyping a single question.
needs: api
gate: tools/api-check.sh
based-on:
scope: none
units:
  question: "<topic or brief>"
options:
  output: xml
  preview: api
  user-review: none
---

# The first-question pipeline

    question: brief [user] -> spec [user] -> author -> validate -> reviewer -> preview -> hand over

One question, from a brief such as "eigenvectors of a 2 by 2 matrix, first
year", to a Moodle XML file that has passed every check the kit can run without
Moodle. It needs Docker and the STACK API, nothing else: no Moodle, no
`project.conf`, no STACK clone, no repository. Bring up Moodle only at the
hand-over, or when the user asks.

## The gate

The gate is `tools/api-check.sh`, with `tools/render-sweep.sh` and
`tools/audit-draft.py` (`pipelines/README.md`, "The gate"). Without Docker and
the API the pipeline stops at setup, says what is missing, and never hands
over an unchecked draft.

## Options

This pipeline supports:

- `output: xml` only: step 7 hands the file over.
- `preview: api` (the default), which selects step 6, or `none`.
- `user-review: none` only. The unit is one question, and steps 1 and 2 are
  already the user's.

## Who runs it

As `pipelines/README.md`, "Who runs a pipeline", says. For a newcomer, say in
a sentence what each step is for as you start it, and take the defaults the
user would not know how to choose (models, locale) without asking: state each
one instead. The STACK version is the exception (Needs).

## Needs

`api`: Docker and the STACK API, set up by onboarding (`docs/ONBOARDING.md`,
Stage 6) with a minimal `project/`, at the STACK version of the Moodle the
question is for, or the newest if the user does not know; the hand-over says
which. A `project/` that already serves another pipeline takes
`first-question` on its `Pipelines:` line, or the question gets a folder of
its own (`docs/MULTIPLE-PROJECTS.md`).

## Unit: question

### 1. The brief [user]
Coordinator. In: `$ARGUMENTS`. Out: the brief, and a question id.

Ask, in a single turn, only for what the arguments and the conversation do not
already say:

1. What the student should be able to do (the topic alone is not enough:
   "find an eigenvector for a given eigenvalue", not "eigenvectors").
2. Who the students are, if `project/course.md` does not say. Write the
   answer into its "Students" and "Standard background".
3. Anything particular: a mistake to catch, a kind of answer (a vector, a
   number, a choice), a figure.

Choose a short id from the topic, such as `eigenvector-2x2`. It names the files
and marks the progress log: `tools/log.sh "MANAGER [<id>]: starting"`.

### 2. The spec [user]
Coordinator. In: the brief. Out: `project/content/plans/<id>.md`.

The planner role is not used. It exists for a unit of source material: page
grouping, transcribing the source's data, coherence across many items. One
question from a brief has none of that. Its essential habit is kept here: the
spec names the misconception before any code exists.

Read first: STACK's essentials file (`tools/stack-guide.sh essentials`, as the
kit's `AGENTS.md` says), `style-guide.md`, `project/course.md`, the
`stack-question-types` skill, the showcase question whose pattern fits, and
`reference/spec-format.md`. Then write the plan: `# Plan: <id>: <topic>`, and
under `## Items` one spec, `#### Item 1: brief. <what it asks>`, in that
format. Its reference is the brief, its Provenance `original`, and its name
has no page code.

Show the user the spec in a few lines (what the student sees, what is
randomised, which mistakes get feedback), and ask whether to go ahead. One
round of changes, then go on.

### 3. Author
Role `stack-author`, with this pipeline's note. In: the spec path, the
output file `project/content/drafts/<id>.xml`, the gate and the confirmation.
Out: the draft and the
author's hand-off. Gate: `tools/api-check.sh`, `tools/render-sweep.sh` and
`tools/audit-draft.py`, by the author.

### 4. Validate it yourself
Tools `tools/audit-draft.py`, `tools/api-check.sh` and `tools/render-sweep.sh`.
In: the draft. Out: pass or fail. Gate: all three, by you.

Do not trust the author's report. An audit FAIL or a failing test goes straight
back to the author. Foreground, blocking.

### 5. Review
Role `stack-reviewer`, with this pipeline's note. In: the draft path, the
spec path, and the author's hand-off notes. Out:
`project/content/approved/<id>.xml`, `project/feedback/<id>.md`, the
reviewer's report. Gate: `tools/api-check.sh`, `tools/render-sweep.sh`,
`tools/audit-test-inputs.sh` and `tools/audit-draft.py`, re-run by the
reviewer. Writes nothing to Moodle.

If the reviewer returns REVISE, forward the requests to the author, then
review again. Cap at two rounds, then escalate to the user.

### 6. Preview (preview: api)
As `pipelines/steps/preview-api.md`, for `project/content/approved/<id>.xml`.

### 7. Hand over [user]
As `pipelines/steps/hand-over-xml.md`, for `project/content/approved/<id>.xml`.

### 8. Next steps
Coordinator. Offer, in a line each, and do not push:

- another question: `/run question <brief>`;
- a Moodle of their own, to publish and preview in a real quiz:
  `docs/SETUP.md`, sections 2 to 4, then `/start` to switch pipeline;
- a whole book or set of notes: the `textbook` pipeline, through `/start`.
