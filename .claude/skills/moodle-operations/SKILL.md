---
name: moodle-operations
description: Runbook for the validate, preview, publish and sync workflow. Wraps every script under tools/ so agents know what to run when.
---

# Moodle operations runbook

Every operation runs inside the Moodle Docker container. Container names, ids
and URLs all come from `project/project.conf`. The shell wrappers read that file
for you: do not hardcode an id into a command.

To import into, or export from, a question category by name, with no quiz
(round trips through Moodle, files from outside the project), see the
`question-bank` skill. Scripts with no wrapper of their own run with
`tools/moodle-php.sh <script.php> [args]`, which puts the shared library
`tools/lib/qbank.php` beside them.

Every tool that imports checks first that its category exists and belongs to
the context it is paired with, and stops otherwise. Ids are machine-local: a
`project.conf` copied from another machine fails here rather than leaving
questions in a category nobody can see.

## Fast check, during authoring

```bash
tools/api-check.sh path/to/file.xml
```

Posts each question to a standalone STACK API. Seconds per question, no Moodle
import, safe to run while other work is happening. This is the inner loop.

It has two known false-failure modes, both documented in the style guide: some
multiple choice items whose test inputs use `first(mcq_correct(opts))`, and
questions whose test input is a teacher expression rather than a literal. If a
failure makes no sense after one honest look, confirm with `test-question.sh`
before changing anything.

The first run brings up two Docker containers and takes a minute. After that it
is fast.

Both validators first run `tools/check-stack-version.sh` and stop if a STACK is
older than `tools/stack-version` allows, or if the validation service is still
running images older than its pin. The message gives the command to fix it; ask
the user before recreating containers.

## Trying Maxima code with STACK loaded

```bash
tools/stack-maxima.sh -e 'string(-1/2);'
tools/stack-maxima.sh --moodle snippet.mac
tools/stack-maxima.sh --stack=project/sources/moodle-qtype_stack snippet.mac
```

Runs desktop Maxima with STACK's Maxima libraries, from STACK's own
`stack/maxima/sandbox.wxm` copied to a temporary folder. About five seconds, no
question XML. Use it to try question-variable code, helpers and validators over
many values, and to check how a STACK version behaves before writing a
workaround or an issue. By default it uses `project/sources/stack-target`, the
release the questions are written for (`tools/update-stack-sources.sh` makes
it). `--moodle` copies the libraries out of the Moodle container: the exact
STACK the questions run on, including any local patches. `--stack=DIR` tests
another checkout, such as the clone's `master` or `dev`.

It is not validation: it runs no CASText, inputs, PRTs or question tests, and
no plots. It uses this machine's Maxima, which may differ from the CAS
server's, so read the version line it prints first. Exit 1 means Maxima
reported an error; exit 3 means Maxima is not installed here.

## Completeness audit, before hand-off

```bash
tools/audit-draft.py path/to/file.xml
```

No Maxima, no Moodle, about a second. Catches an unfinished file that still
grades its own tests: placeholder text a student would see, marked questions
with fewer than two test cases, and page codes that are missing from some names
or out of order. FAIL blocks the hand-off; WARN (an empty terminal false branch,
no worked solution, no provenance note) needs a look.

## Display check, before hand-off

```bash
tools/render-sweep.sh path/to/file.xml
tools/render-sweep.sh path/to/file.xml -- --verbose   # list every source warning
```

Renders every deployed seed of every STACK question through the same STACK API
and flags defects that grade correctly but display wrongly. Neither
`api-check.sh` nor `test-question.sh` looks for these:

- `\\` straight before `{@...@}`, which shows a column vector as `{-5}\{3}`;
- 0, 1 or −1 printed as the coefficient of a symbol ("1 v₁", "(−1) e₂");
- `+ -` inside mathematics;
- two deployed seeds with the same question note (a repeated variant).

It also scans the source of every CASText field, including PRT feedback, which
the API cannot render. Missing `<deployedseed>` is reported as a warning, and
the default seeds are used. Exit 0 means no flags; exit 1 means at least one
flag; exit 2 means the API failed to render something.

## Full validation, the real gate

```bash
tools/test-question.sh path/to/file.xml
tools/test-question.sh path/to/file.xml --sandbox   # second stack, if configured
```

Three stages: XML import, then Maxima checks on the question variables, then
test the question's own `<deployedseed>` values (5 defaults if it has none) and
run every embedded `<qtest>` against every seed. Exit 0 means
everything passed, exit 1 means something failed.

Nothing is published until this returns 0. Run it yourself rather than trusting
an agent's report that it passed.

Run it in the FOREGROUND and let it block. It can run for a long time under
load, and much longer on a big file. Backgrounding it and polling is the single
most common way an agent loses its work: the poll gets murky, the agent gives
up, and the run is wasted. Just wait.

The script produces no streamed output while it runs, so silence is not a hang.
If you want to confirm progress, check for Maxima processes in the container.

## Auditing test inputs

```bash
tools/audit-test-inputs.sh path/to/file.xml
```

Flags `<testinput>` values that are hardcoded literals inside randomised
questions. Those silently mark students wrong on every seed except the one the
literal happens to match, while the validator reports a pass. This is a triage
report, not a gate: some hits are legitimate. Check whether the referenced
`<tans>` actually varies with the seed.

## Previewing a draft as a student

```bash
tools/push-review.sh path/to/draft.xml
```

Imports into the review question bank and appends any new questions to the
preview quiz. Dedupes by question name, so re-pushing after edits does not stack
duplicate pages. New questions with page codes in their names (`_P03_`) share
pages as the plan groups them; questions already in the quiz keep their page,
so a question added on a later push lands on a page of its own. No Maxima or
PRT validation happens here: that is `test-question.sh`'s job.

The script prints the preview URL when it finishes.

## Cleaning up the sandbox

Every validation run re-imports the same questions, so the sandbox category
fills with duplicates. Periodically:

```bash
docker cp tools/cleanup-duplicates.php <container>:/tmp/cleanup.php
docker exec <container> php /tmp/cleanup.php --categoryid=<DEV_CATEGORYID>
```

Keeps the highest id of each name, which is the most recent import.

## Creating a quiz

See the `quiz-settings` skill for the full option list.

```bash
docker cp tools/quiz-admin.php <container>:/tmp/qa.php
docker exec <container> php /tmp/qa.php create \
    --courseid=<id> --name="<quiz name>" --section=<N>
```

**Always pass `--section=N`.** Omitting it drops the quiz into section 0
(General), which is wrong, and moving it afterwards is fiddly.

## Publishing

```bash
tools/push-live.sh path/to/approved.xml <quiz-id> --course=<key>
```

Publishes into the target course's question bank, question by question. A
question already in the quiz, matched BY NAME, gets a new version of its
existing bank entry if its content has changed (Moodle's "Import as new
version", from the `qbank_importasversion` plugin that STACK requires), and is
left alone if not; the output names the fields that changed. Nothing is
deleted: the version history stays in the bank, and a student part-way through
an attempt finishes on the version they started with. New questions are added
on fresh pages. It also reorders slots to match the XML sequence, regroups
pages, deploys 5 unvalidated seeds to any STACK question whose XML has none
(with a warning), and runs a verification pass checking slot order, lonely
pages and orphaned descriptions.

A question whose type changed under the same name (a description that became a
STACK question, say) cannot be a new version. It is imported as a new bank
entry, the slot is pointed at it, and a warning says the old one is still in
the bank.

Safe to re-run on the same file: unchanged questions are reported as such.
Create the target quiz first if it does not exist. `push-review.sh` works the
same way for the review quiz.

If someone has edited a question in Moodle, pull the edit back first (below).
A re-push from a file without it makes a newer version that drops the edit; the
edit survives only in the history. The same holds after a run of STACK's bulk
tester with `addtags`, which writes `[[todo]]` blocks into the questions
without anyone editing them ("Questions with `[[todo]]` blocks", below).

Two things to know:

- **Matching is by question name, and the file must hold the whole quiz.** If
  the quiz has a question the file does not (another section's, or the old name
  of a renamed one), the push refuses and changes nothing, because it would
  move that question to the end. Treat `<name>` as immutable, publish each
  section into its own quiz, and push the whole section file rather than one
  extracted question.
- **After every push, verify the imported question NAMES**, not just the slot
  count. A wrong-content import keeps the same count, which is exactly why it is
  easy to miss.

Each new version is a new question id, so a re-push changes the id of every
question it versions. If you are about to send someone preview links, query for
the ids again after the push, not before.

## Checking what the page actually looks like

```bash
tools/render-check.sh path/to/file.xml
tools/render-check.sh --match Ch6
tools/render-check.sh --all
```

Loads each question through Moodle's renderer and greps the resulting HTML for
known bad signatures: raw `[[jsxgraph]]` or `[[input:]]` text that never got
processed, `<p>`-with-validation-`<div>` stacking, substitution failures. Exit 0
is clean.

This reads the DATABASE, not the file on disk. After editing XML you must
re-import before re-running it, or you are checking the old version.

Browser spot-checks are still needed for what this cannot see: visual layout,
whether a JSXGraph figure is mathematically right, dropdown usability.

For a free-text question, also print the model working (the teacher's answer
of its freetext input) on every seed, as the `[[ascii]]` block receives it:

```bash
tools/show-ta.sh path/to/file.xml ans1          # the file's deployed seeds
tools/show-ta.sh path/to/file.xml ans1 1,42,137 # chosen seeds
```

It too reads the database, so import the file first (`tools/test-question.sh`).
Read every line: a lone `-(2*x)`, a `+-`, a coefficient 1, reversed term order.

## Pulling hand edits back out of Moodle

If someone edits a question in the Moodle UI, the repo is now stale:

```bash
tools/export-questions.sh --quiz=<quizid> -o project/content/approved/<filename>.xml
git diff project/content/approved/<filename>.xml
```

The export is the latest version of each question in the quiz, in slot order,
in Moodle's own format (the `question-bank` skill, "What an export changes").

Use this only to reconcile hand edits. Read the diff before accepting it.

## Exporting one question

Section files hold every question in the section. To get one question as a
Moodle XML file of its own (to share it, import it by hand, or use Moodle's
"Import as new version", which takes one question per file):

```bash
tools/extract-question.py project/content/approved/<file>.xml --list
tools/extract-question.py project/content/approved/<file>.xml "<question name>" -o <out>.xml
```

The question is copied unchanged from the master copy, so no Moodle access is
needed. To export questions as they now stand in Moodle, one file each:

```bash
tools/export-questions.sh --quiz=<quizid> --split <dir>
tools/export-questions.sh --ids=<questionid>,<questionid> --split <dir>
```

## Questions with `[[todo]]` blocks

Notes for the user are `[[todo]]` blocks in the question description (style
guide, "Notes for the human: `[[todo]]` blocks"). STACK lists every question
with one, grouped by tag, at

    <moodle>/question/type/stack/adminui/todo.php

and the same list is on disk:

```bash
grep -l '\[\[todo' project/content/approved/*.xml
```

A todo block does not stop validation, publishing or rendering, and students
never see it. STACK's bulk tester reports each one as needing attention, which
is intended.

**Blocks the bulk tester writes.** Run with `--addtags` (command line) or
`&addtags=true` (web page), STACK's bulk tester (4.10.0 and later) appends a
block to the question description of each question with a problem: an error
loading or upgrading it, a validation problem, no deployed seeds, no question
tests, or failing question tests. Its tags begin with `bulktest-`, for example
`bulktest-20261111,question_tests`. It writes straight to the database, so the
repo is stale and nobody has made an edit to report. If the user has run it,
or might have, check before any push:

```bash
tools/export-questions.sh --quiz=<quizid> -o /tmp/export.xml
grep -c 'todo tags="bulktest' /tmp/export.xml
```

A count above 0 means: pull the quiz back ("Pulling hand edits back out of
Moodle"), fix each defect in the approved file, re-validate, delete the block,
and then publish. A `bulktest-` block reports a defect, not a decision for the
user. Never begin a kit tag with `bulktest`: the bulk tester adds nothing to a
question that already has such a block.

**Blocks tagged `stack-workaround`** mark code that avoids a STACK defect, and
stay until STACK is fixed (stack-upstream skill). Whenever the project's
target STACK changes (`tools/update-stack-sources.sh`), and whenever asked, run

```bash
tools/check-workarounds.sh
```

It finds every workaround tag (`iss<n>` or a change-log id) in the project's
questions and style guide and in the kit, and looks each up in STACK's change
log: the copy that `STACK_CHANGELOG` in `project/project.conf` names, or else
STACK's `dev` branch on GitHub, then `master`. For each it reports whether the
fix is released, on `master` or `dev` only, or not made, with the STACK
version the project targets (`project/sources/stack-target`) and where the tag
is used. A tag with no entry needs a draft in `project/stack-upstream/`. An entry marked READY TO REMOVE is handed to the
enricher to restore the plain code; ask before re-publishing.

## Removing questions from a quiz

```bash
docker cp tools/remove-from-quiz.php <container>:/tmp/rfq.php
docker exec <container> php /tmp/rfq.php <quizid> "<name-pattern>"
```

The pattern uses `fnmatch`, so it needs wildcards: `"%Ch6%"` style patterns will
not work, `"*Ch6*"` will.

## Adding a file to a course page

```bash
docker cp <file>.pdf <container>:/tmp/upload.pdf
docker cp tools/add-resource.php <container>:/tmp/add-resource.php
docker exec <container> php /tmp/add-resource.php \
    --courseid=<n> --section=<N> --name="Source: Chapter 2" --file=/tmp/upload.pdf
```

## The whole pipeline

```
(1) write XML into project/content/drafts/<file>.xml
(2) tools/api-check.sh          -> fast green light while authoring
    tools/render-sweep.sh       -> displayed maths is right on every seed
(3) tools/test-question.sh      -> the real gate
(4) reviewer approves           -> file moves to project/content/approved/
(5) tools/push-live.sh          -> live course
(6) tools/render-check.sh       -> confirm it renders
(7) the file stays in project/content/approved/ as the source of truth
```

## Querying the database (read-only)

For lookups no tool covers (a quiz id, a question's deployed seeds, which
version a slot uses), query the database directly. Never write to it: change
Moodle only through the kit's tools.

- **Credentials** are in `project/project.conf`: `DB_CONTAINER`, `DB_NAME`,
  `DB_USER`, `DB_PASS`. Read them from there; do not guess a password.
- **The engine** is MariaDB on the setup `docs/SETUP.md` describes
  (`MOODLE_DOCKER_DB=mariadb`). Recent MariaDB images (11 and later) ship
  only the `mariadb` client, not `mysql`; there is no `psql`.
- **The table prefix** on a moodle-docker install is `m_`, not `mdl_`.
- The webserver container has no SQL client, so run the query in the database
  container.
- **A Moodle not built with moodle-docker** may differ in all of these: the
  prefix (usually `mdl_`), the engine and the containers. Use the PHP fallback
  below, which applies the prefix itself.

```bash
source project/project.conf
docker exec "$DB_CONTAINER" mariadb -u"$DB_USER" -p"$DB_PASS" "$DB_NAME" -e \
  "SELECT id, name FROM m_quiz WHERE course=<n> AND name LIKE '%10A%' ORDER BY id"
```

The deployed seeds of a question (by question id) are in
`m_qtype_stack_deployed_seeds`:
`SELECT seed FROM m_qtype_stack_deployed_seeds WHERE questionid=<id> ORDER BY id`.

A PHP fallback that works from the webserver container, useful if the database
container is not responding:

```bash
docker exec <container> php -r "
define('CLI_SCRIPT', true);
require('/var/www/html/config.php');
global \$DB;
foreach (\$DB->get_records_sql(\"SELECT id, name FROM {quiz} WHERE course=7\") as \$q) {
  echo \$q->id.' - '.\$q->name.PHP_EOL;
}
"
```

Moodle's `$DB` API applies the table prefix itself, so use the brace form
`{quiz}` rather than spelling out `m_quiz`.

## Two things that will bite you

**Concurrency.** Two scripts hitting Moodle at once is how content gets
corrupted. `push-live.sh` and `push-review.sh` protect themselves by staging to a
unique container filename, but validation and pushes still contend for Maxima.
Run one Moodle-touching operation at a time unless you have a second stack.

**Container recreation.** Restarting the containers is safe. Recreating them
(`docker compose down` then `up`, or a rebuild) wipes anything installed by hand
inside them, including Maxima and any custom theme. See docs/SETUP.md for what to
reinstall.
