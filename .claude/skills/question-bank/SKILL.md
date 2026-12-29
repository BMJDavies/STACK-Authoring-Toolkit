---
name: question-bank
description: Import a Moodle XML file into a named question category, and export questions from Moodle (a category, a quiz, or chosen question ids), with no quiz needed. Use for round trips through Moodle (put questions in a bank, let a person edit them there, bring the edits back) and for work outside a pipeline, such as reviewing someone else's question files.
---

# Question banks: import and export

Two wrappers, `tools/import-questions.sh` and `tools/export-questions.sh`, move
questions between files and any question category on the site. Neither needs a
quiz. They share their code with the publishing tools (`tools/lib/qbank.php`),
so a question is matched, versioned and exported the same way everywhere.

To validate, preview and publish into quizzes, use the
`moodle-operations` skill: `push-review.sh` and `push-live.sh` also place
questions in a quiz.

For a category with its subcategories, such as a whole bank, use
`tools/moodle-php.sh question-bank.php` instead: `list`, `export`, `import` and
`update` keep the category tree (its header has the usage).

## Naming a category

Both wrappers take the category in one of two ways:

    --course=<shortname> [--bank=<name>] [--category=<name>]
    --categoryid=<n>

- `--course` is the course's shortname. In Moodle 5 a course holds its questions
  in question banks (activities); `--bank` names one, and can be left out when
  the course has only one.
- `--category` is the name of a category directly inside the bank. Left out,
  it is the bank's first category (Moodle makes "Default for ..." with each
  bank).
- `--categoryid` is an id from this site. Ids are machine-local: never take one
  from a plan, a log, or another machine's `project.conf`. Prefer names.

A category that does not exist, or the hidden top category of a bank, is
refused with a message before anything is written.

## Importing

```bash
tools/import-questions.sh <file.xml> --course=<shortname> [--category=<name>] [--create] [--new]
```

It writes to Moodle, so ask the user first, as for any push (a test import into
the sandbox course needs no permission).

- A question whose **name** matches one already in the category becomes a **new
  version** of it if its content has changed, and is left alone if not. The
  output names the fields that changed. Earlier versions stay in the bank.
- Any other question is a **new bank entry**. So is a question whose name
  occurs twice in the category (with a warning), and one whose type has changed.
- `--new` imports every question as a new entry, as Moodle's own import does.
- `--create` makes whatever is missing: the course (hidden, in the default
  course category), a bank named "<shortname> question bank", and the category.

It prints each question's id and a link to the category in the question bank.

## Exporting

```bash
tools/export-questions.sh --course=<shortname> [--category=<name>] -o <file.xml>
tools/export-questions.sh --quiz=<quizid> -o <file.xml>
tools/export-questions.sh --ids=<id>,<id> --split <dir>
```

- `--quiz` exports a quiz's questions in slot order; a category's questions
  come in the order they were added (subcategories are not included); `--ids`
  in the order given.
- An id of any version exports the question's **latest** version.
- `-o` writes one file. `--split <dir>` writes one file per question, named from
  the question name, which is what Moodle's "Import as new version" accepts.

It reads Moodle only.

## Round trip: a person edits in Moodle

1. Import the files into a category of their own (`--create` for a new course).
2. The person edits the questions in Moodle.
3. Export the category to a temporary folder, never straight over the source
   files.
4. Merge each changed question back into its source file (below), then show
   the user the diff.

Re-importing an unchanged export reports every question as unchanged: a quick
check that nothing was lost on the way.

## What an export changes

An export is Moodle's own format, not a copy of the file that was imported.
Compared with a hand-written or library file, expect:

- a `<!-- question: <id> -->` comment before each question;
- empty elements written as `<x></x>` where the file had `<x/>`;
- every field present, including ones the file left out, filled from the
  site's settings (for example `<prtcorrect>` and `<decimals>`);
- `<metadata>` wrapped in CDATA;
- the `<stackversion>` of the site that saved the question, if the person saved
  it in the editing form.

None of these is a change to the question. So when the source files keep their
own formatting (STACK's question library, another project's files), merge by
content: copy across only the fields the person actually changed, and leave
the file's own formatting alone. The project's master copies
(`project/content/`) are the exception: there an export may replace the file,
after reading the diff ("Pulling hand edits back out of Moodle" in
`moodle-operations`).

## Housekeeping

Imports with `--new`, and repeated test imports, leave duplicates. Remove them
with `cleanup-duplicates.php` (`moodle-operations`, "Cleaning up the sandbox").
Delete a whole scratch category in Moodle's question bank when its work is done.
