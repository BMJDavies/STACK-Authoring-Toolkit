---
name: bank-improve
description: Improve an existing question bank, a batch at a time: more tests, better feedback, expanded PRTs and small fixes, within a scope the user approves.
for: STACK authors with a bank of questions, as a Moodle XML export or in a Moodle the kit can reach.
needs: api
gate: tools/api-check.sh
based-on:
scope: course
units:
  triage: "<export file, or a Moodle category or course>"
  batch: "[batch number; the next unfinished one if none]"
  write-back: ""
options:
  output: xml
  preview: none
  user-review: none
---

# The bank-improve pipeline

    triage:     get the bank -> split -> baseline -> triage and specs [user]
    batch:      enricher -> validate -> reviewer -> re-validate -> report
    write-back: merge -> import or update [user] -> hand over

Many questions, already written, improved without becoming many unreviewed
rewrites. The triage is the step that prevents that: nothing is edited until
the user has approved a scope. After that, each question goes through the
enricher and an independent reviewer, a batch at a time.

`scope` is `course`: what `project/course.md` says, often "None: the bank's
own questions". The bank itself says much of what `course.md` would
(subject, level, locale, conventions): show the user what you infer from it
rather than asking.

## The gate

The gate is `tools/api-check.sh`, with `tools/render-sweep.sh` and
`tools/audit-draft.py` (`pipelines/README.md`, "The gate"): the default
output is a file, which needs only the API. The options that write to Moodle
add batch step 7, `tools/test-question.sh`. Check that the API runs the
STACK version of the bank's Moodle (`tools/stackapi/.env`,
`docs/SETUP.md` section 8). A different version can change variants and
grading, and every verdict below depends on it.

## Options

This pipeline supports:

- `output: xml` (the default): write-back step 2, "Merge". The improved bank
  is one Moodle XML file, for the user to import. Needs only the API.
- `output: moodle-copy`: batch step 7, and write-back steps 2 and 3 for a
  copy, imported under a new category, the originals untouched. Needs Moodle
  and `project.conf`.
- `output: moodle`: batch step 7, and write-back step 2, "Merge", and step 3,
  "Update in place": each improved question a new version of its original,
  in the category it came from. Needs Moodle, `project.conf`, and a bank
  exported by the kit from that Moodle.
- `preview: none` (the default), or `api`: batch step 8.
- `user-review: none` (the default), or `per-unit`: batch step 10, a stop
  after each batch report.

Preferences that need no option go in `project/AGENTS.md` as notes, which the
roles read: for example "PRT changes: make them; I review each batch".

## Who runs it

As `pipelines/README.md`, "Who runs a pipeline", says. The kit's rule that a
file which already fails is reported rather than edited is why broken
questions are listed, not fixed.

## Where things are

A bank keeps the lifecycle every pipeline does (`pipelines/README.md`,
"Where a unit's files go"), with a short id, `<bank>`, chosen in triage
step 1 (`algebra-1`). The units are `<bank>` for triage and write-back, and
`<bank>-b<n>` for batch `n`. Paths are under `project/`:

| Path | What | Written by |
|---|---|---|
| `sources/<bank>/export.xml` | the bank as received | triage 1; never edited |
| `sources/<bank>/original/` | one file per question, and `index.tsv` | triage 2; never edited |
| `sources/<bank>/baseline/` | each question's baseline output, and `baseline.tsv` | triage 3 |
| `content/plans/<bank>.md` | the triage: counts, the approved scope, the batches, "Left alone" | triage 4, batch 4 and 5 |
| `content/plans/<bank>-b<n>.md` | batch `n`'s specs, one per question | triage 4 |
| `content/drafts/<bank>/` | copies being improved | batch 2, the enricher |
| `content/approved/<bank>/` | questions that passed review | the reviewer |
| `content/approved/<bank>.xml` | the improved bank | write-back 2 |
| `feedback/<bank>-b<n>-enricher.md` | the enricher's report | batch 3, you |
| `feedback/<bank>-b<n>.md` | the reviewer's feedback document | the reviewer |

A question's state is read from these files, so a bank can be stopped and
resumed at any point. The first row that matches wins:

| On disk | State | Resume at |
|---|---|---|
| listed under "Left alone" in `plans/<bank>.md` | left alone | skip it |
| `approved/<bank>/<file>` | done | nothing to do |
| `drafts/<bank>/<file>`, and `feedback/<bank>-b<n>.md` has a revision request for it | sent back | batch step 3, with the requests |
| `drafts/<bank>/<file>` and `feedback/<bank>-b<n>-enricher.md` | enriched | batch step 4 |
| `drafts/<bank>/<file>`, no enricher report | cut off while being edited | delete the draft; batch step 2 |
| neither | not started | batch step 2 |

Trust the files over the log: a role can stop after its last log line, or
finish after it. The log only says when. Its lines carry the unit id
(`pipelines/README.md`, "Progress log").

## Unit: triage

### 1. Get the bank [user]
Coordinator, or tool `tools/question-bank.php`. In: `$ARGUMENTS`. Out:
`sources/<bank>/export.xml`.

Choose `<bank>` with the user, then `tools/log.sh "MANAGER [<bank>]:
starting"` (never `--clear`). The bank comes in one of three ways:

- **A file:** copy it to `export.xml`.
- **A Moodle the kit can reach** (`project.conf`): list the categories, agree
  the one to export with the user, and export it with its subcategories.
  Reading the bank writes nothing to Moodle.

      docker cp tools/question-bank.php <container>:/tmp/question-bank.php
      docker exec <container> php /tmp/question-bank.php list --courseid=<n>
      docker exec <container> php /tmp/question-bank.php export <categoryid> /tmp/bank.xml
      docker cp <container>:/tmp/bank.xml project/sources/<bank>/export.xml

- **A site the kit cannot reach:** ask the user to export it. In the course,
  More, then Question bank (Moodle 5: Question banks, then the bank), then
  Export from the page's menu. Format "Moodle XML format"; choose the category;
  leave "Write category to file" and "Write context to file" ticked; "Export
  questions to file". Hidden questions are not exported, and only the latest
  version of each question is.

### 2. Split
Tool `tools/extract-question.py --split`. In: `export.xml`. Out: `original/`
with `index.tsv`. Gate: as many files as `extract-question.py export.xml --list`
lists questions.

    python3 tools/extract-question.py project/sources/<bank>/export.xml --split project/sources/<bank>/original

### 3. Baseline
Tool `tools/bank-baseline.py`. In: `original/`. Out: `baseline/` and
`baseline.tsv`. Gate: none; this is the evidence for the triage.

    python3 tools/bank-baseline.py project/sources/<bank>/original project/sources/<bank>/baseline --limit 15

It runs `api-check.sh`, `render-sweep.sh`, `audit-test-inputs.sh` and
`audit-draft.py` on every STACK question, and skips any already done. Under
emulation a question takes 10 to 30 seconds, so `--limit` keeps each run
inside a command's time limit: repeat it, in the foreground, until it exits 0.
Exit 3 means it stopped because the API is not answering, not because of
the question: nothing was written for that question. Fix the API
(`docs/SETUP.md`, section 8) and run it again; it retries that question.

A question whose `api` column is FAIL or ERROR is broken: its own tests fail, or
the API cannot process it, before anyone has touched it. List it, with the first
line of its failure from `baseline/<file>.txt`, and leave it alone.

### 4. Triage and specs [user]
Coordinator. In: `baseline.tsv`, and the baseline outputs where a row needs a
closer look. Out: `content/plans/<bank>.md` with the user's approval
recorded, and `content/plans/<bank>-b<n>.md` for each batch.

Write `plans/<bank>.md`, titled `# Plan: <bank>: triage`, in this order:

1. **Counts.** STACK questions, other items (carried through unchanged),
   broken, and for each kind of problem the number of questions:
   - too few tests: fewer than `min_tests`, the fewest that could reach
     every route through its largest PRT;
   - hard-coded test inputs (`hardcoded`);
   - terminal false branches with no feedback (`empty_false`);
   - no worked solution (`no_solution`);
   - display flags (`sweep`);
   - one-node PRTs (`prts` equal to `nodes`): candidates for a diagnostic
     node, the enricher's judgement;
   - near-duplicates (the same name with a suffix, such as "(pruned)"):
     worth knowing before the user decides the scope.
2. **Broken**: each with its first failure line. Not edited.
3. **Proposed scope**: which kinds of improvement (more tests, better
   feedback, expanded PRTs, small fixes) and which questions. Propose
   everything with a problem; the user narrows it. A question with fewer
   than two tests always has "more tests" in scope: `audit-draft.py` fails
   it otherwise.
4. **Batches**: in bank order, each up to five questions and about fifteen
   PRTs, whichever comes first, so that one enricher and one reviewer can hold
   a batch in mind. Number them from 1, each with its questions' files.
5. **Left alone**: empty for now; batch steps 4 and 5 add to it.

Then one plan per batch, `plans/<bank>-b<n>.md`: a spec for each of its
questions in the format of `reference/spec-format.md`, "A spec for an
existing question". The Notes line gives what the baseline found and what is
in scope. "More tests" is as `reviewing-checklist.md`, "Test cases", and the
enricher's "Missing tests" say.

Show the user the counts, the broken list and the proposed scope in a few
lines, with the path to `plans/<bank>.md`, and ask them to approve or change
it; carry any change into the batch plans. Record the answer at the top of
`plans/<bank>.md`: `Approved: <date>, <changes or "as proposed">`. No batch
runs without that line.

## Unit: batch

### 1. Find where it stands
Coordinator. In: `plans/<bank>.md`, the files on disk, the progress log.
Out: the batch's questions and the step each resumes at.

With no batch number, take the first batch with a question not in
`approved/<bank>/` and not left alone. Read each question's state from
"Where things are". Start the log: `tools/log.sh "MANAGER [<bank>-b<n>]:
starting"`, or `resuming at <step>`.

### 2. Copy
Coordinator. In: `sources/<bank>/original/<file>` for each question still to
enrich. Out: `content/drafts/<bank>/<file>`.

Copy, never move: the original stays as the reviewer's reference.

### 3. Enrich
Role `stack-enricher`, with this pipeline's note. In: the batch's plan, the
drafts, their originals, `project/course.md`, the gate. Out: the drafts
improved, the enricher's report. Gate: the gate and `tools/render-sweep.sh`,
by the enricher.

Save its report as `feedback/<bank>-b<n>-enricher.md`, then log
`received stack-enricher hand-off`. That file is what marks the batch as
enriched if the session stops here.

### 4. Validate it yourself
Tools `tools/audit-draft.py`, then the gate. In: each draft. Out: pass or
fail. Gate: both, by you, in the foreground.

A failure goes back to the enricher once, then the question is left alone:
delete its draft and list it under "Left alone" in `plans/<bank>.md`, with
why.

### 5. Review
Role `stack-reviewer`, with this pipeline's note. In: the drafts, the
batch's plan, their originals, the enricher's report, the gate. Out:
`approved/<bank>/<file>` for each pass, `feedback/<bank>-b<n>.md`. Gate: the
gate, `tools/render-sweep.sh`, `tools/audit-test-inputs.sh` and
`tools/audit-draft.py`, re-run by the reviewer. Writes nothing to Moodle.

A REVISE goes to the enricher, not an author, with the reviewer's requests.
Two rounds, then the question is left alone as in step 4.

### 6. Re-validate
Tool: the gate. In: each file in `approved/<bank>/` from this batch. Out:
pass or fail. Gate: by you.

Do not take the reviewer's word for it. A failure here means the file changed
after review: move it back to `drafts/<bank>/` and tell the user.

### 7. Validate in Moodle (output: moodle, moodle-copy)
Tool `tools/test-question.sh`. In: each file in `approved/<bank>/` from this
batch. Out: pass or fail. Gate: by you, in the foreground.

It imports each question into the sandbox category, which the API check
cannot. On a failure, move the file back to `drafts/<bank>/` and send the
failure to the enricher as a revision request, then step 4.

### 8. Preview (preview: api)
As `pipelines/steps/preview-api.md`, for one improved question of the batch.

### 9. Report [user]
Coordinator. In: the two reports, `baseline.tsv`. Out: a report to the user.

For each question, before and after: tests, PRT nodes, empty false branches,
and the grading defects found. Then the `[[todo]]` blocks left, anything left
alone, and the frictions from the reports. Log `complete`.

### 10. Go-ahead [user] (user-review: per-unit)
Coordinator. In: the report. Out: the user's go-ahead.

Wait for the user's go-ahead before the next batch. For each question the
user wants changed, move its file back to `drafts/<bank>/`, send their
changes to the enricher as revision requests, then batch step 4.

### 11. Next
Coordinator. Offer the next batch, or run it if the user asked for the whole
bank.

## Unit: write-back

### 1. Check the batches
Coordinator. In: `plans/<bank>.md` and the folders. Out: what goes into the
bank.

Every batch should be done. Each question not in `approved/<bank>/` is
carried through as it was: list them (broken, out of scope, left alone) for
the user. If a batch is unfinished, say so and ask whether to write back
anyway.

### 2. Merge (output: xml, moodle)
Tool `tools/merge-questions.py`. In: `original/index.tsv`,
`approved/<bank>/`. Out: `approved/<bank>.xml`. Gate:
`extract-question.py --list` on the result lists as many questions as
`index.tsv` has rows.

    python3 tools/merge-questions.py project/sources/<bank>/original/index.tsv --from project/content/approved/<bank> -o project/content/approved/<bank>.xml

Every question in it is a byte-for-byte copy of a file that passed, so the
merged file needs no second validation.

### 2. Merge into a new category (output: moodle-copy)
As the step above, adding `--into "<new category>"`, which keeps the bank's
`$course$/` (or `$module$/`) prefix. It puts the whole bank under that
category, its own categories nested below: with
`--into "$course$/top/Algebra (improved 2026-12-13)"`,
`$course$/top/Algebra/Surds` becomes
`$course$/top/Algebra (improved 2026-12-13)/Algebra/Surds`.

### 3. Import a copy [user] (output: moodle-copy)
Tool `tools/question-bank.php import`. In: the merged file. Out: a new
category holding the improved bank. Writes to Moodle: ask first, naming the
category it creates.

    docker cp tools/question-bank.php <container>:/tmp/question-bank.php
    docker cp project/content/approved/<bank>.xml <container>:/tmp/bank-improved.xml
    docker exec <container> php /tmp/question-bank.php import /tmp/bank-improved.xml --categoryid=<a category in the same bank>

The categories are created in the bank that holds `--categoryid`, whether
the file says `$course$/` or `$module$/`. A Moodle whose STACK is older than
the one the bank was saved with drops the fields it does not know (STACK
4.13 drops `metadata`), so check its version first.

Then tell the user the new category, and ask them to run STACK's bulk tester
on it (the question bank's "STACK question tests" page): that checks the
import on their site.

### 3. Update in place [user] (output: moodle)
Tool `tools/question-bank.php update`. In: the merged file. Out: a new
version of each improved question. Writes to Moodle: dry run first.

    docker cp tools/question-bank.php <container>:/tmp/question-bank.php
    docker cp tools/lib/publish.php <container>:/tmp/question-bank_lib.php
    docker cp project/content/approved/<bank>.xml <container>:/tmp/bank-improved.xml
    docker exec <container> php /tmp/question-bank.php update /tmp/bank-improved.xml --categoryid=<the exported category> --dry-run

It matches each question by its category and name (its idnumber, if it has
one) under `--categoryid`. Show the user the dry run's lines: new versions
should be the approved questions, the rest unchanged. Not found, ambiguous,
hidden or a changed type are skipped: explain each, and never pass
`--create-missing` without asking. On the user's yes, run it again without
`--dry-run`, and re-run it to check that everything is now unchanged.

Tell the user which questions have new versions, and what in place means for
students:

- An attempt already started keeps the version it started with.
- A quiz slot set to "Always latest" (the default) uses the new version in
  every attempt started after the update. A slot pinned to a version keeps
  it until someone changes it in the quiz.
- The old versions stay in the bank, so nothing is lost; Moodle's history
  page shows both.

Then ask the user to run STACK's bulk tester on the category, as for a copy.

### 4. Hand over [user]
As `pipelines/steps/hand-over-xml.md`, for `approved/<bank>.xml`, with the
batches' reports. Also tell the user:

- On import, tick "Get category from file": the questions land in the
  categories the file names, beside any questions already there, not over
  them.
- The totals across batches: questions improved, tests added, grading defects
  fixed and flagged, questions left alone and why.
- The `[[todo]]` tags: the enricher's `kit-enrich, <bank>`, the reviewer's
  `kit-review, <bank>-b<n>`.

Committing is the user's call.
