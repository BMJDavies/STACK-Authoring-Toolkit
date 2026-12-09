# Changelog

What changed in each release of the kit, newest first. The version in `VERSION`
matches the newest entry here, and each release is tagged in git as `v<version>`.
When a release needs you to change an existing project, `docs/UPGRADING.md` says how.

## Unreleased

- New `question-bank` skill, with `tools/import-questions.sh` and
  `tools/export-questions.sh`: import a file into a question category named by
  course, bank and category, and export a category, a quiz or chosen questions,
  with no quiz needed.
- Exports now include the whole STACK question. `sync-from-moodle.php`, which
  it replaces, wrote STACK questions without their question variables, inputs,
  PRTs or version stamp (`docs/UPGRADING.md`).
- Every tool that imports checks that its category exists before it writes, so
  a `project.conf` copied from another machine stops with a message instead of
  leaving questions in a category that is not there.

## 0.1.0

The first public release, under the GNU GPL v3 or later (`LICENSE`).

- The four-role pipeline (planner, author, reviewer, enricher), with
  `/develop-section` and `/develop-chapter`, and `/start` for setting up a
  project.
- Works from any assistant CLI that reads `AGENTS.md`; tested end to end with
  Claude Code only.
- Your work lives in `project/` and `extensions/`, which the kit never changes.
- Validation: fast checks with `api-check.sh`, the full gate with
  `test-question.sh`, and `audit-test-inputs.sh` for questions that validate but
  mark wrongly.
- Publishing to Moodle as new question versions, with review and live courses,
  quiz administration, render checks and a question export tool.
- The style guide, the reviewing checklist, `reference/showcase.xml` and the
  pattern prototypes.
- A Boost child theme that makes quizzes read as textbook pages.
- Publishing refuses to change a quiz that holds questions the file does not,
  so pushing one section cannot reorder another.
- Needs Moodle 5.0 or later and STACK 4.13.0 or later.
