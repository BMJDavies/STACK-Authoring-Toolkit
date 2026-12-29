---
name: textbook
description: Turn source material, such as a book, into an interactive textbook in Moodle, one section at a time.
for: STACK authors with a book, notes or worksheets who want them as interactive quizzes, published to a Moodle they can reach from the command line or handed over as XML.
needs: moodle
gate: tools/test-question.sh
based-on:
scope: from-course-md
units:
  section: "<chapter> <section> [source path]"
  chapter: "<chapter> [source path]"
  enrich: "<section-id>"
options:
  output: moodle
  preview: moodle
  user-review: none
---

# The textbook pipeline

    section: planner -> author -> validate -> reviewer -> published or handed over
    chapter: chapter plan [user] -> each section as above -> summary
    enrich:  enricher -> validate -> published or handed over

The gate is `tools/test-question.sh` (`pipelines/README.md`, "The gate").
The author's loop uses the fast `tools/api-check.sh`; the gate, run by you
and again by the reviewer, is the check that counts.

How it delivers (quiz settings, quiz pages, page codes, end-of-topic quizzes)
is in `conventions.md`, which its role notes read after the style guide; the
same pipeline from the user's side is in `GUIDE.md`.

## Options

This pipeline supports:

- `output: moodle` (the default): the steps tagged with it, which choose
  each section's quiz and publish to it, and the enricher's option note, a
  render check through Moodle. Needs Moodle.
- `output: xml`: the hand-over steps instead. Nothing is published. With
  `preview: api` or `none` it needs only the API (`needs: api`), and the gate
  is `tools/api-check.sh`, with `tools/render-sweep.sh` and
  `tools/audit-draft.py`.
- `preview: moodle` (the default): the reviewer's option note,
  `roles/reviewer.preview-moodle.md`, which previews in the review quiz.
  Needs Moodle.
- `preview: api`: the steps tagged with it, which show the user STACK's
  demonstration page. `preview: none` selects nothing.
- `user-review: none` (the default): no stop beyond the `[user]` steps.
  Asking for a unit approves publishing what it produces (each unit says so).
- `user-review: per-unit`: the steps tagged with it, a stop for the user
  after each section's review, before it goes on.

## Who runs it

As `pipelines/README.md`, "Who runs a pipeline", says. You also do not read
XML or make detailed structural decisions: review the roles' output at a
summary level, make go or no-go calls, and involve the user only when genuine
editorial judgement is needed. Log as `pipelines/README.md`, "Progress
log", says, with the section id as the unit id. Besides the kit's
`AGENTS.md`, "Rules":

- If Docker is down, or a validator fails for infrastructure rather than
  content, pause and say so.
- Send the reviewer's revision requests to the author. Never shortcut them by
  rewriting the file yourself.
- Retry a failed spawn once, then escalate. Do not loop.
- If a role appears to have failed, check the disk before concluding anything:
  roles reported as failed have often carried on and written their file.
- In the chapter unit: never skip the canary check, never go past the chapter
  plan without approval (the user may waive it by saying "run unattended"),
  and print a status line before each step.

The roles can also be run one at a time, outside a unit: `docs/WORKFLOW.md`,
"Doing it by hand".

## Unit: section

One section through three roles in sequence: planner, author, reviewer.
Asking for a section approves publishing what it produces.

### 1. Gather the spec [user]
Coordinator. In: the section reference (`$ARGUMENTS`). Out: the section spec.

Ask the user, in a single compact turn, for anything not clear from the section
reference they gave you or from the conversation:

1. Topic or book identifier
2. Chapter number and name
3. Section letter, or "Test Yourself" / "Mixed"
4. Source path and page range
5. Page range, if source-led
6. Output filename under `project/content/drafts/` (suggest one from the naming
   convention and let the user accept or override)
7. Any overrides to quiz defaults or special pedagogic notes
8. Anything unusual about this section: past-paper questions, discussion
   questions, starred exercises, figures needing attention

Do not start until you have 1 to 6. Items 7 and 8 can be "none".

### 2. The quiz [user] (output: moodle)
Coordinator. In: the section reference, `project/AGENTS.md`. Out: the target
quiz.

In the same turn as step 1, ask for the target quiz: new, with its name and
course section number, or existing, with its id. Do not start without it:
step 10 publishes to it. Course ids and `--course=` keys are in
`project/project.conf`, summarised in `project/AGENTS.md`: read them rather
than assuming.

### 3. Plan
Role `stack-planner`, with this pipeline's note. In: the spec, any
constraints the user gave, and pointers to relevant feedback documents. Out:
`project/content/plans/<section-id>.md`.

Wait for the plan. If the planner escalates (garbled source, pedagogic
ambiguity), surface it to the user and pause.

### 4. Review the plan [user]
Coordinator. In: the plan. Out: an approved plan, or concerns for the planner.

Read the plan at a high level. You are checking:

- Does it cover everything in the source? Compare the item count.
- Does it have a source-data table, marked as reconciled with the items?
  Spot-check two or three values against the source page yourself.
- Does every item have a name with a page code that matches its page?
- Are there flagged items needing the user's input?
- Do the editorial decisions look reasonable?
- Is at least a third of the section randomised?
- Is anything marked unadaptable? That always needs a justification.

You do not evaluate XML structure, PRT design or variable schemes. That is
between the planner and the author.

Good plan: proceed. Flagged items: surface them to the user, get answers,
update the plan file first. Something wrong: send it back to the planner with
specific concerns.

For most sections you should be able to approve without involving the user.

### 5. Author
Role `stack-author`, with this pipeline's note. In: the plan path, the output
filename, the gate and the confirmation. Out:
`project/content/drafts/<file>.xml`. Gate: `tools/api-check.sh`, by the
author.

The author executes, validates, and hands off a green file. If it escalates:
validation issues get up to three rounds; a genuine plan problem means either
adjusting the plan or explaining why it stands.

### 6. Validate it yourself
Tools `tools/audit-draft.py`, then the gate. In: the draft. Out: pass or
fail. Gate: both, by you.

Run `tools/audit-draft.py <path>`, then the gate on `<path>`. The audit
catches an unfinished file that still grades its own tests. Do not skip
either because the author said it passed. An audit FAIL goes straight back to
the author.

Foreground, blocking. Do not background and poll.

### 7. Review
Role `stack-reviewer`, with this pipeline's note. In: the draft path, the plan
path, the section spec, the author's hand-off notes and the gate. Out:
`project/content/approved/<file>.xml`, the feedback document. Gate: the gate,
re-run by the reviewer. Writes to Moodle only at its preview target, approved
by the request for the unit.

If the reviewer returns REVISE, forward the requests to the author, then
review again. Cap at two rounds, then escalate to the user regardless of state.

### 8. Preview (preview: api)
As `pipelines/steps/preview-api.md`, for the approved file.

### 9. Approve going on [user] (user-review: per-unit)
Coordinator. In: the approved file, the reviewer's report. Out: the user's
go-ahead, or their changes.

Show the user the reviewer's outcome and the approved file, and ask whether
it goes on to step 10. On a no, move the file back to `drafts/`, take the
user's changes to the author (step 5), then step 6 again.

### 10. Publish (output: moodle)
Tools `tools/quiz-admin.php`, `tools/add-resource.php`, `tools/push-live.sh`,
then `tools/render-check.sh`. In: the approved file, its quiz, `--course=<key>`.
Out: the file live, and its quiz URL. Gate: `tools/render-check.sh`, by you.
Writes to Moodle, approved by the request for the unit and any step 9.

1. **The quiz and its course section.** Copy the scripts in, then create the
   quiz if step 2 chose a new one. Always pass `--section=N`: the default,
   section 0, is wrong.

       docker cp tools/quiz-admin.php <container>:/tmp/qa.php
       docker cp tools/add-resource.php <container>:/tmp/add-resource.php
       docker exec <container> php /tmp/qa.php create \
           --courseid=<n> --name="<name>" --section=<N>

   The chapter's course section should have the learning objectives from the
   source intro as its summary, and the chapter source attached at its
   bottom (`add-resource.php`). Check, and add what is missing.
2. Log `publishing`, then `tools/push-live.sh
   project/content/approved/<file>.xml <quiz-id> --course=<key>`. Check the
   output shows deployed variants and the question names, not just the slot
   count. If the push fails, stop and report it.
3. Run `tools/render-check.sh project/content/approved/<file>.xml`. A flag
   goes back to the reviewer as a revision (to the author, if more than a
   trivial fix); then publish again.
4. Give the user the quiz URL.

### 10. Hand over [user] (output: xml)
As `pipelines/steps/hand-over-xml.md`, for the approved file.

### 11. Report [user]
Coordinator. In: the reviewer's report. Out: a report to the user.

- Pass: path to the approved file, path to the feedback document, one-line
  summary, minor fixes the reviewer made, any new rules for the style guide,
  and the todo blocks the reviewer left, under the tag `<section-id>` on
  STACK's todo page, `<moodle>/question/type/stack/adminui/todo.php`
  (`docs/WORKFLOW.md`, "Your to-do list in Moodle"). Then the STACK
  workarounds the section uses: each tag and its number of questions.
- Revise or escalate: what is blocked and what the user needs to decide.
- Either way: the offer in the kit's `AGENTS.md`, "Contributing back", with
  the frictions and upstream suggestions from the hand-offs and reports.

### 12. When the user has worked through the todo list [user]
Coordinator, or role `stack-author`, with this pipeline's note, for anything
beyond a trivial edit. In: the user's answers or Moodle edits. Out: the
approved file, re-validated, and step 10 run again.

The user resolves each note either in Moodle or by answering you.

- **Answered in the conversation:** make the change in
  `project/content/approved/<file>.xml` (dispatch the author for anything
  beyond a trivial edit), delete that todo block, re-validate, then step 10.
- **Edited in Moodle:** take only the user's edits into the approved file
  first, from the quiz (`moodle-operations` skill, "Pulling hand edits back
  out of Moodle") or from an export the user gives you. Step 10 before this
  would overwrite their edits.

Then count the section's notes left, which should be 0 or the number the user
has chosen to leave open (`stack-workaround` blocks stay):

    grep -o '\[\[todo[^]]*' project/content/approved/<file>.xml | grep -vc stack-workaround

## Unit: chapter

A whole chapter: one plan for the user to approve, then every section run to
first draft, then one summary. Asking for a chapter approves publishing what
it produces, as for a section.

### 1. Gather the chapter spec [user]
Coordinator. In: the chapter reference (`$ARGUMENTS`). Out: the chapter spec.

From the chapter reference the user gave you, or by asking:

1. Topic or book identifier
2. Chapter number and name
3. Source path and page range
4. Which sections are already done, if resuming
5. Any special notes (questions to skip, editorial preferences, figures needing
   attention)

Do not start without at least 1 to 3.

Then show the user the model and effort level for each role from
`extensions/harness.md`, and ask in one line whether they still suit this
chapter: a newer model, a quota or budget that may not cover a whole chapter,
or review findings from the last chapter that the plan should have prevented.
`docs/WORKFLOW.md`, "Choosing models and effort", has the trade-offs. Record any
change in `extensions/harness.md` before starting.

### 2. Plan the chapter
Coordinator. In: the source, the style guide, earlier feedback documents. Out:
the chapter plan, `project/content/plans/<chapter-id>.md` (`Ch4`), where
`/status` finds it.

1. **Read the source.** Identify every section, its page range, and a rough item
   count (key points, examples, development questions, exercises).
2. **Read the style guide**, `conventions.md`, and any feedback documents
   from earlier sections of this chapter.
3. **Write the chapter plan.** For each section: letter and topic name, source
   range, estimated item count, output filename, and any flags.
4. **Plan the Mixed and Test Yourself quizzes** if the user wants them.

### 3. The quizzes (output: moodle)
Coordinator. In: the chapter plan, `project/AGENTS.md`. Out: the plan with a
quiz for each section.

Course ids, question bank ids and `--course=` keys are in
`project/project.conf` and summarised in `project/AGENTS.md`. Read them
rather than assuming. Give each section of the plan its quiz: new, with its
name and course section number, or existing, with its id.

### 4. Approve the plan [user]
Coordinator. In: the chapter plan. Out: the plan the user has approved.

Show the plan as a compact table and wait for approval. The user may adjust
section boundaries, flag questions to skip, or add notes.

#### Cadence: run to first draft

After approval, run every section (plan, author, validate, review) to completion
without pausing, then hand back one consolidated sign-off list. The plan
approval is the single human checkpoint, besides the section unit's step 9
where the options select it.

- **Decide routine editorial calls yourself:** figure adaptation, question type
  substitutions within the plan, page grouping, minor wording, diagnostic
  choices. Apply the style guide, pick the sensible default, keep moving. Do not
  stop to ask about these.
- **Batch every editorial flag into ONE end-of-run list**, as numbered "for your
  review" items in the final summary. Not a mid-run interruption.
- **Only stop mid-run for a genuine blocker:** an irreversible and ambiguous
  editorial choice that changes correctness, a source ambiguity where guessing
  wrong corrupts the mathematics, or a hard failure the protocol already
  escalates on (a spawn failing twice, validation failing twice, the reviewer
  exceeding two rounds). Never silently skip a source question.
- The user may say "run unattended": that waives even the plan gate, and the
  plan goes inside the final summary.

Print a short status line before each step regardless, so the user can
watch if they want to.

### 5. Section by section
For each section of the approved plan, the section unit's steps 3 to 10, as
the options select them, with the section's spec and quiz from the chapter
plan. Step 4's flagged items wait for the wrap-up, unless they are a genuine
blocker (Cadence). Besides each step's own checks:

#### Canary check, first section only

Spawn a trivial agent task ("read the first line of `style-guide.md` and report
it"). If spawning is broken, you want to know now, not three sections in.

#### After the plan (step 3)

Give the planner any lessons from the previous section's feedback document.
On return, verify: no source items skipped (compare against your own
estimate), question type choices are reasonable, flags make sense, at least a
third randomised.

#### After authoring (steps 5 and 6)

Step 6 is the gate's first run, as the author's loop uses the fast API check;
it stays mandatory. With a second Moodle stack configured
(`SANDBOX_CONTAINER`), `tools/test-question.sh --sandbox` keeps validation
from contending with a push on the main stack. If validation fails, send the
error back for one fix attempt, then escalate.

#### After review (step 7)

Verify: the file moved to `project/content/approved/` and the feedback
document exists. If either is missing, say what was skipped. Record the
section as complete after step 10.

#### Between sections

- Print a one-line summary.
- List accumulated issues.
- **Collect frictions and upstream suggestions:** note both from this
  section's hand-offs and reports, merging repeats and dropping any that name no
  concrete cost. The feedback document records the author's and reviewer's
  frictions, and `project/stack-upstream/` holds the drafts, so those survive
  compaction.
- **Carry feedback forward:** read the feedback document the reviewer just
  wrote, and include its "lessons for the next unit" items in the next author
  spawn.
- **Promote recurring issues:** an issue that appears in two or more
  sections' feedback goes into `project/feedback/lessons-learned.md`. One-off
  quirks stay per-section; patterns get promoted.
- **Compact your context.** You do not need the detailed checkpoint output from
  finished sections, and a long chapter will exhaust your context if you keep it.

### 6. Wrap up [user]
Coordinator. In: the sections' reports and feedback documents. Out: the
chapter summary.

```
CHAPTER COMPLETE: Chapter <N>: <name>

Sections produced:
- <letter>: <topic>, <approved file>, <N> items
- ...

For your review:
1. <items needing a decision or a spot check>

Notes left in the questions: <N>, on STACK's todo page
<moodle>/question/type/stack/adminui/todo.php, one tag per section
(<section-ids>); tag kit-review lists them all.

STACK workarounds used: <tags, with the number of questions each, or "none">
Upstream suggestions: <files in project/stack-upstream/, a line each, or "none">

Feedback docs written:
- project/feedback/<section-id>.md
```

Then the offer in the kit's `AGENTS.md`, "Contributing back", with the
frictions and upstream suggestions from your notes and the feedback documents.

Every "for your review" item that belongs to a single question also has a todo
block in that question (style guide, "Notes for the human: `[[todo]]` blocks").
The user can work through the list in Moodle or answer here. Resolve them as
the section unit's step 12 describes.

Do not commit. That is the user's call.

## Unit: enrich

A later quality pass over a section that is already approved, usually live
(`docs/WORKFLOW.md`, "Enrichment"). Asking for it approves publishing what
passes, as asking for a section does.

### 1. Enrich
Role `stack-enricher`, with this pipeline's note. In: the section id, a copy of
`project/content/approved/<file>.xml` in `project/content/drafts/`, the source
reference, the gate. Out: the copy improved in place, the enricher's report.
Gate: the gate and `tools/render-sweep.sh`, by the enricher. Writes nothing
to Moodle.

Copy the approved file to `drafts/` first. The enricher works on the copy, so
a failure leaves the approved file and the live quiz untouched.

Dispatch it as `extensions/harness.md` says; a different model from the one
that authored and reviewed the section is preferred, not required. Log
`dispatching stack-enricher` and `received stack-enricher hand-off`, with
`[<section-id>]`.

### 2. Validate it yourself
Tools `tools/audit-draft.py`, then the gate. In: the copy in `drafts/`. Out:
pass or fail. Gate: both, by you.

A failure goes back to the enricher, once; then escalate, leaving the copy in
`drafts/` for the user to inspect. It goes no further.

### 3. Approve going on [user] (user-review: per-unit)
Coordinator. In: the enricher's report. Out: the user's go-ahead.

Show the user the report and ask whether the copy replaces the approved file.
On a no, stop: the copy stays in `drafts/`, the approved file as it is.

### 4. Promote
Coordinator. In: the copy. Out: `project/content/approved/<file>.xml`.

Move the copy over the approved file.

### 5. Publish (output: moodle)
Tools `tools/push-live.sh`, then `tools/render-check.sh`. In: the approved
file, its quiz id, `--course=<key>`. Out: new versions live. Writes to
Moodle, approved by asking for this unit and any step 3.

As items 2 to 4 of the section unit's step 10, logging `publishing` first so
a push cut short can be traced. A render-check flag goes back to the
enricher.

### 5. Hand over [user] (output: xml)
As `pipelines/steps/hand-over-xml.md`, for the approved file. An enriched
file is imported as a new version.

### 6. Report [user]
Coordinator. In: the enricher's report. Out: a report to the user.

The counts, the grading-defect sweep, each `[[todo]]` block it left (tag
`kit-enrich, <section-id>`), and any frictions, as in the section unit's
step 11.
