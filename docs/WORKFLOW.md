# Using the kit day to day

**Audience: your assistant, and you if you want to understand what it is doing.**

Setup is done. This is what applies whichever pipeline you run: choosing
models, the to-do list in Moodle, frictions, and what goes wrong. The steps of
each pipeline are in its own folder, `pipelines/<name>/`, and are not repeated
here. You run a pipeline a unit at a time, `/run [pipeline] <unit>
<arguments>`, and `/status` says where a unit stands; with no slash commands,
ask in words. The textbook pipeline also has a guide for you,
`pipelines/textbook/GUIDE.md`.

---

## Choosing models and effort

The kit names no models. Which ones exist, what they cost and how good they are
changes every few months and differs between tools, so you choose, and
`extensions/harness.md` records your choice. Your assistant asks you at
onboarding and again before a long run. This section is what to weigh.

Two settings matter for each role: the model, and the effort (some tools call it
reasoning effort or thinking). They matter about equally. A strong model at a
low effort setting plans like a weaker one: it answers quickly and plausibly,
and skips the checking that catches a wrong answer key. A good default is to
leave no role below your tool's middle setting, and to put the planner at the
top.

What each role needs:

- The planner (`deepest`) decides everything downstream: which items, which
  misconception, which data, which answers. An error here, such as a
  mistranscribed data value, survives every later stage, because the author
  builds the plan faithfully and validation only checks that the questions
  agree with themselves. Give it your strongest model at the highest effort.
  It runs once per unit, so this is cheap.
- The reviewer (`rigorous`) is the only stage that reads the whole file against
  the source with fresh eyes. Give it a strong model at high effort. If you can,
  make it a different model from the author's, or at least a fresh session: a
  reviewer shares the blind spots of whatever wrote the file.
- The author (`standard`) executes a plan and iterates against the validators.
  It makes the most calls by far, so it dominates the cost. A capable model at
  medium or high effort is usually enough, because the validators catch its
  mechanical errors. They do not catch content errors, which is what the
  reviewer is for.
- The enricher (`rigorous`) is an independent second read of existing
  questions. Prefer a different model from the one that authored and reviewed
  the file, but not at any price: cost comes first.

When the strong model is rationed (a monthly quota, a credit limit, a cost you
care about), economise on the author first, then the enricher. Keep the planner
and the reviewer strong. Running out partway through a unit is worse than
choosing modestly at the start: the work stops between roles, often after the
author and before the review. Before a long run, check that your allowance
covers it.

Revisit the choice when a new model appears, when your tool changes, when your
quota or budget changes, and whenever a unit's review finds errors the plan
should have prevented.

---

## Your to-do list in Moodle

When something in a question needs your decision, the assistant leaves a note
in the question itself as well as in its report. The note is a STACK
`[[todo]]` block at the end of the question description:

```
[[todo tags="kit-review, Ch5A"]]The source asks for "the" eigenvector; any
non-zero multiple is accepted here. Keep, or ask for a normalised one?[[/todo]]
```

Students never see it. The question description is not shown to them, and
STACK replaces the block with an HTML comment in any case. The first tag says
who raised the note: `kit-review` for the reviewer, `kit-enrich` for the
enricher. The second tag is the unit.

**Finding them.** Log in to Moodle and open

    <your-moodle>/question/type/stack/adminui/todo.php

The page is also linked as "Find [[todo]] blocks" from STACK's admin page at
`<your-moodle>/question/type/stack/adminui/index.php`. It lists every question
with a todo block in every course where you can edit questions, grouped by tag.
So `Ch5A` is your list for one unit, and `kit-review` is everything the
reviewer has raised. Each question name opens STACK's question dashboard, and
the preview icon shows the question as a student sees it.

**What to look for.** Open the question for editing and scroll to the question
description: the note says what the issue is, where it is (a PRT node, a test
case, a sentence of the worked solution) and what the assistant suggests.
While a note remains, STACK's edit form shows a warning at the top, "You have
un-resolved todo blocks in "Question description"", so a note is hard to
overlook. Decide, then either:

- **fix it yourself in Moodle:** make the change, delete the whole
  `[[todo]]…[[/todo]]` block, save, and tell the assistant which quiz you
  edited, so it can pull your edits back into `project/content/approved/`
  ("Pulling hand edits back out of Moodle" in the moodle-operations skill); or
- **reply to the assistant:** delete nothing, and tell it what you decided.
  It changes the XML, removes the note, and re-publishes.

Do one or the other for each question, not both. A re-publish replaces the
question in Moodle with the version on disk, so edits you have made in Moodle
and not yet pulled back are lost.

**Keeping count.** A question is finished when the page no longer lists it.
To see the outstanding notes on disk:

```bash
grep -l '\[\[todo' project/content/approved/*.xml
```

STACK's bulk tester reports any question with a todo block as needing
attention. That is deliberate, and it is one more reminder.

**If you run the bulk tester with `addtags`.** With `--addtags`, or
`&addtags=true` in the web page's URL, STACK's bulk tester writes its own
todo blocks into each question with a problem, with tags beginning `bulktest-`
(for example `bulktest-20261111`). These are not edits you made, but Moodle now
differs from the files on disk just as if you had. Tell the assistant you ran
it, and on which quizzes: it pulls them back, fixes each defect and removes the
block before it next publishes. Otherwise the next publish replaces the
questions with the files on disk and the blocks are lost.

---

## Doing it by hand

The roles are available individually, without a pipeline:

- "Run the planner on <the source, with what to plan>"
- "Run the author on project/content/plans/<unit-id>.md"
- "Run the reviewer on project/content/drafts/<file>.xml"
- "Publish project/content/approved/<file>.xml" (no role publishes)

Useful when you are fixing one thing, or when a run died partway and you want to
pick it up rather than start again.

If your assistant has no subagents, it runs each role as a separate process
with `tools/run-role.sh` instead. You do not need to run it yourself.

---

## The commands you will actually type

```bash
tools/api-check.sh project/content/drafts/file.xml      # fast check, seconds
tools/render-sweep.sh project/content/drafts/file.xml   # display check, every seed
tools/test-question.sh project/content/drafts/file.xml  # the real gate, minutes
tools/audit-test-inputs.sh project/content/drafts/file.xml
tools/push-review.sh project/content/drafts/file.xml    # preview as a student
tools/push-live.sh project/content/approved/file.xml <quiz-id> --course=<key>
tools/render-check.sh project/content/approved/file.xml # does it look right on screen
```

Full runbook: `.claude/skills/moodle-operations/SKILL.md`.

---

## Where things live

The folders of the kit, `extensions/` and `project/`: `README.md`, "What is in
the box".

The XML under `project/content/` is the master copy of your work. Commit it, in
the project's repository. Moodle is a rendering target that can be rebuilt from
these files; the reverse is not true.

---

## The feedback loop

The reviewer writes `project/feedback/<unit-id>.md` after every unit, with a
"lessons for the next unit" list. Whoever is coordinating reads it and feeds
those lessons into the next author spawn, which is why the fifth unit comes
out better than the first.

When the same issue turns up in two or more units, it stops being a lesson
and becomes a rule: promote it to `project/feedback/lessons-learned.md`, and migrate it
into `style-guide.md` at the next natural boundary.

Do not edit `style-guide.md` mid-run. Changing the conventions while a run is
in production makes author and reviewer behaviour drift between units, and
you end up with material that is subtly inconsistent in ways that
are tedious to unpick.

---

## Frictions: problems with the kit and with STACK

Each role reports anything in the kit or STACK that got in its way, with what
it cost. At the end of a run the assistant offers to draft an issue or pull
request for those worth one, and for anything you made that could serve
others; nothing is filed unless you ask. The rules it follows: `AGENTS.md`,
"Contributing back".

---

## Enrichment: the later quality pass

Once questions have passed review, the enricher goes back over them as a unit
of its own (textbook's `enrich`, bank-improve's batches): better feedback,
diagnostic nodes, missing tests, and an adversarial hunt for answers marked
wrongly. It only edits; the pipeline validates and publishes what passes.
Prefer a different model from the one that wrote and reviewed the file, where
cost allows. Run one at a time, like every role: parallel runs queue for
Maxima, and one times out.

---

## Things that will go wrong, and what they mean

**A question passes validation but marks students wrong.** Almost always a
hardcoded test input in a randomised question: the test value matches seed 1, so
the validator is happy, while every other seed is broken. Run
`tools/audit-test-inputs.sh` on the file.

**A test fails with an EMPTY score rather than a wrong one.** The question never
set up. Look at the question variables block, not the marking tree. A common
cause is `questionsimplify=0` combined with list indexing.

**A question fails on scattered seeds but passes on others, with blank scores.**
That is a CAS timeout under load, not a defect. A real defect fails the same test
on every seed with an actual wrong score. Isolate the question into its own file
and re-run before changing anything.

**A push seems to have worked but the quiz has the wrong content.** Two pushes
ran at once. Verify imported question NAMES after every push, not just the count:
a wrong-content import keeps the count identical, which is what makes it easy to
miss.

**An agent reports that it failed or was rejected.** Check the disk before
believing it. Agents reported as dead have frequently carried on and written
their file successfully.

**Validation seems to have hung.** It produces no output while running, so
silence is normal and can last a long time. Wait. Do not background it and poll:
that is the most reliable way to lose a run that was about to succeed.

Silence is also what a genuinely wedged run looks like, so if you need to tell
them apart, check for a live process rather than guessing from elapsed time:

```bash
docker exec <webserver-container> ps -eo pid,etime,cmd | grep -E 'php|maxima'
```

Work in progress shows a process. A wedged run shows one with a long elapsed
time and nothing to show for it, or none at all.
