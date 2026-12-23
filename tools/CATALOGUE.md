# Tool catalogue

Every tool in `tools/`, grouped by what it needs to run, then the roles and
skills, so that whoever designs a pipeline sees every part. What a tool needs
decides who can use it: a pipeline's `needs` is the highest group among the
tools it uses. Each script's own header has the full usage; this page is for
choosing.

The groups, from least to most:

- **file**: nothing but the XML file and Python 3 or bash.
- **project**: a project folder (`project/`, or `$STACK_PROJECT`), and a network
  connection the first time.
- **api**: Docker and the STACK API containers (`docs/SETUP.md`, section 8). No
  Moodle.
- **maxima**: desktop Maxima and a STACK source folder.
- **moodle**: a Moodle site in Docker, and its ids in `project/project.conf`.
- **plumbing**: the kit's own machinery, not a step in a pipeline.

Run every tool from the kit's root folder.

## file

| Tool | Does | Inputs | Outputs |
|---|---|---|---|
| `audit-draft.py` | Static check that a draft is finished: placeholder text a student can see, fewer than two tests, page codes, empty false-branch feedback, no worked solution | one XML file | FAIL and WARN lines; exit 1 on any FAIL |
| `extract-question.py` | Copies one question out of a file, byte for byte, into a file of its own; or splits a whole bank | XML file, question name or `--list`, optional `-o <out>`; or `--split <dir>` | a one-question XML file, or stdout; with `--split`, one file per question and `index.tsv` (number, file, type, category, name) |
| `merge-questions.py` | Puts a split bank back together in its original order and categories, taking each question from the first folder that has it | `index.tsv`, `-o <out>`, `[--from <dir>]...`, `[--into <category>]` to put the whole bank under a new category | one Moodle XML file, with category entries |
| `audit-test-inputs.sh` | Flags hard-coded test inputs in randomised questions, which pass on one seed and mark students wrong on the others | files or folders (a folder means its `*.xml`) | TSV: file, line, question, input, value; exit 0, or 2 if a file given does not exist. A triage list, not a gate |

## project

| Tool | Does | Inputs | Outputs |
|---|---|---|---|
| `stack-guide.sh` | Prints one of STACK's guidance files verbatim: from the clone, then a saved copy, then GitHub | `essentials`, `review`, or a file name such as `stack_parsons.md` | the file on stdout, its source on stderr; saves a GitHub copy in the project's `sources/stack-guidance/` |
| `update-stack-sources.sh` | Clones STACK (about 0.5 GB) and keeps a worktree at the release the project targets | `--version=<n>` or `--ref=<tag>`; with neither, reads the version from the Moodle in `project.conf`. `--no-fetch` | `sources/moodle-qtype_stack` and `sources/stack-target` in the project folder |
| `check-workarounds.sh` | Reports each STACK workaround in the project's questions and the kit, and whether STACK has fixed it (`stack-upstream` skill) | none; `STACK_CHANGELOG` in `project.conf` for a local change log | a report; exit 2 if the change log cannot be read |

## api

| Tool | Does | Inputs | Outputs |
|---|---|---|---|
| `api-check.sh` | Fast validation: runs every question's tests on every deployed seed through the STACK API. Starts the containers if needed and refuses a validator below the minimum STACK | one XML file, `[-- --retries n --timeout s]` | a line per question, then a tally; exit 0 pass, 1 fail |
| `render-sweep.sh` | Renders every deployed seed and flags display defects that grade correctly: a dropped `\\`, a bare `<`, coefficients 0, 1 and -1, `+ -`, repeated variants | one XML file, `[-- --verbose]` | flagged lines; exit 0 clean, 1 flags, 2 API failure |
| `bank-baseline.py` | Runs `api-check.sh`, `render-sweep.sh`, `audit-test-inputs.sh` and `audit-draft.py` on every question of a split bank, skipping those already done | the `--split` folder, an output folder, `[--limit n]` | each question's output, and `baseline.tsv` (one row per question: verdict, tests, PRTs, nodes, findings); exit 0 when all are done, 1 if some remain, 3 if it stopped because the API was not answering (nothing written for that question) |

The API container also serves STACK's demonstration page,
`http://localhost:3080/stack.php`: load an XML file, answer the question as a
student, see the feedback (`preview: api` in `pipelines/README.md`).

### What the API check cannot catch

With `render-sweep.sh` and `audit-draft.py`, `api-check.sh` is the strongest
check there is without Moodle. It does not:

- import the question into a Moodle question bank, so an import can still fail
  there, for example on a STACK older than the version stamped in the file;
- guarantee the same variants in another Moodle: random sequences change
  between STACK versions, so the deployed seeds can give different variants on
  the user's site;
- use Moodle's renderer, theme or quiz behaviour (tries, penalties, the Check
  button), or draw JSXGraph figures in a real page.

A pipeline whose gate is `api-check.sh` says so at the hand-over, with what to
run after an import: STACK's question tests, or its bulk tester.

## maxima

| Tool | Does | Inputs | Outputs |
|---|---|---|---|
| `stack-maxima.sh` | Runs Maxima code with STACK's libraries loaded, for trying question variables and helpers. No CASText, inputs or PRTs | `<file.mac>` or `-e '<code>'`; STACK from `--stack=DIR`, `--moodle` (needs `project.conf`), `STACK_SRC`, or the project's `sources/stack-target` | Maxima's output; exit 1 on a Maxima error, 3 if Maxima is not installed |

## moodle

All need Docker, a running Moodle with STACK, and `project/project.conf`. The
`.sh` wrappers read the ids from it. The `.php` scripts run inside the
container (`tools/moodle-php.sh <script.php> ...`) and take ids as arguments;
copy any file they read or write with `docker cp`.
`validate-questions.php`, `push-to-live.php`, `push-to-review.php`,
`import-questions.php`, `export-questions.php`, `render-check.php` and `show-ta.php` are the in-container halves of the
`.sh` wrappers, not called directly.

### Validation and preview

| Tool | Does | Inputs | Outputs |
|---|---|---|---|
| `test-question.sh` | The real gate: imports into the sandbox category, runs the variables through Maxima, and runs every test on every deployed seed | one XML file, `[--sandbox]` | a report; exit 0 pass, 1 fail. Leaves copies in the sandbox category |
| `render-check.sh` | Renders questions through Moodle and flags raw `[[...]]` text and broken layouts | XML files or folders (a folder means its `*.xml`) | flagged questions; exit 0 clean, 1 flags. Reads the database, so validate or push first |
| `show-ta.sh` | Prints the teacher's answer for one input on each seed, as STACK evaluates it | XML file, `[input] [seeds]` | the answer per question and seed. Reads the database |
| `push-review.sh` | Imports a draft into the review quiz to preview it as a student. Not publishing | XML file, `[quiz-id]` (default `REVIEW_QUIZID`) | a preview URL |
| `setup-workspace.php` | Creates the hidden sandbox and review courses and the review quiz. Idempotent | none | the lines to paste into `project.conf` |
| `cleanup-duplicates.php` | Deletes older copies of each question in a category, keeping the newest. For the sandbox only | `--categoryid=<n>` | the questions deleted |

### Delivery: Moodle quizzes

For a pipeline that publishes into a course's quizzes.

| Tool | Does | Inputs | Outputs |
|---|---|---|---|
| `push-live.sh` | Publishes: imports into a live course's bank and quiz, as new versions where the question exists | XML file, quiz id, `[--course=<key>]` | questions in the quiz; counts of new, unchanged and added, and the quiz URL |
| `create-live-course.php` | Creates a course to publish into, with a question bank | `--key --shortname [--fullname --visible]` | the `COURSES` entry for `project.conf` |
| `quiz-admin.php` | Creates, changes or shows a quiz with the kit's defaults (`quiz-settings` skill) | `create`, `update` or `show`, with `--key=value` settings | the quiz; its settings |
| `remove-from-quiz.php` | Removes questions from a quiz by name | quiz id, SQL `LIKE` pattern, `[--dry-run]` | the slots removed or matched |
| `add-resource.php` | Adds a file, such as a PDF, to a course section | `--courseid --section --name --filepath --filename` | a resource in the course |

### Delivery: Moodle question banks

For a pipeline that delivers into a question bank, with no quiz, and for
pulling questions back to disk.

| Tool | Does | Inputs | Outputs |
|---|---|---|---|
| `import-questions.sh` | Imports a file into one category, as new versions of the questions already there by name (`question-bank` skill) | XML file, `--course [--bank --category]` or `--categoryid`, `[--create --new]` | each question's id; a link to the category |
| `export-questions.sh` | Exports a category (no subcategories), a quiz or chosen questions, such as hand edits | the category as above, `--quiz=<id>` or `--ids=<id>,...`; `-o <file>` or `--split <dir>` | one XML file, or one per question |
| `question-bank.php` | Lists question categories; exports a category and its subcategories; imports a file into new categories named in it (a copy of a bank); updates a category in place, as new versions of the questions it matches | `list [--courseid]`, `export <categoryid> <out>`, `import <file> --categoryid`, or `update <file> --categoryid [--dry-run] [--create-missing]` (import and update write to Moodle) | the list; one XML file with category entries; the new questions; a line per question: new version, unchanged, not found, ambiguous or skipped |

## plumbing

| Tool | Does | Inputs | Outputs |
|---|---|---|---|
| `log.sh` | Appends a timestamped line to the project's `content/progress.log` | `[--clear] <message>` | the log line; with no project folder, prints it and writes nothing |
| `run-role.sh` | Runs one role as its own non-interactive process, for an assistant without subagents. Composes the role as a pipeline step does: its core, then the pipeline's notes for it | `[--pipeline <name>] <role> <input...>`, `--dry-run`, or `--check`; settings in `extensions/harness.md` | the role's hand-off report; the core and notes used, on stderr |
| `moodle-php.sh` | Runs one of the `.php` scripts inside the Moodle container, with `lib/qbank.php` beside it | `[--container=<name>] <script.php> [args]` | the script's |
| `check-stack-version.sh` | Checks the validator and each Moodle against the minimum STACK in `stack-version`, and that they agree | none, `--validator` or `--moodle <container>` | ok, warn and FAIL lines; exit 1 on a FAIL |
| `migrate-to-project-folder.sh` | Moves a project from the pre-October 2026 layout into `project/` (`docs/UPGRADING.md`) | `[--dry-run --checkout --no-update --no-commit --backup-dir]` | `project/` as its own repository, and a backup archive |

Also here: `stack-version` (the minimum STACK, read by `check-stack-version.sh`),
`lib/` (shared code for the shell and Moodle tools) and `stackapi/` (the
API's compose file, configuration and Python checkers).

## Roles

Each in `.claude/agents/`, composed with a pipeline's notes as
`pipelines/README.md`, "A role at dispatch", says.

- `stack-planner.md`: designs every question from source material, naming its
  misconceptions, as a plan of specs (`reference/spec-format.md`); no code.
- `stack-author.md`: builds validated Moodle XML from an approved spec.
- `stack-reviewer.md`: re-validates a draft and reviews it against its spec;
  approves it or sends it back.
- `stack-enricher.md`: improves existing questions' feedback, diagnostics and
  tests, and hunts for grading defects.

## Skills

Each in `.claude/skills/<name>/SKILL.md`, read when a task fits.

- `stack-question-types`: building each question type.
- `jsxgraph`: figures in STACK questions.
- `textbook-source-material`: the planner, turning source material into a
  work order.
- `moodle-operations`: the runbook for validating, previewing, publishing and
  syncing with Moodle.
- `question-bank`: importing into and exporting from question categories, with
  no quiz.
- `stack-upstream`: marking workarounds for STACK defects, and drafting
  suggestions for STACK.
- `quiz-settings`: delivery into Moodle quizzes, and the default settings.
