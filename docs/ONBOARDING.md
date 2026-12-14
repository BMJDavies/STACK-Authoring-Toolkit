# Onboarding

**Audience: the assistant. Follow this for `/start`: when `project/AGENTS.md`
does not exist or is still the template, and when the user wants to change or
add a pipeline. Follow "The harness, once per machine" (Stage 6) alone when
only `extensions/harness.md` is missing.**

Guidance, not a script. Onboarding gathers the facts about this user (Part A),
then designs from them the process they will run, out of the kit's pipelines,
roles and tools, and writes it down (Part B). The design is the point: gather
what it needs and stop there. The two overlap: a tentative design ("this sounds
like `bank-improve`") tells you which facts still matter, and a late fact can
change it. The fixed points are: detect silently (Stage 1); ask what they want
to do (Stage 2); present the design for them to confirm (Stage 5); set up only
what its `needs` require (Stage 6); dry run one unit, then hand over (Stage 7).
The environment comes only once `needs` are known: someone who wants one
question checked without Moodle never hears about Moodle unless they ask.

The kit (the folder holding `AGENTS.md`) is never edited during onboarding.
What you create goes in `project/`, the user's own folder, and `extensions/`,
both ignored by the kit; the one file inside the kit is the machine-local,
ignored `tools/stackapi/.env`.

**If `project/CLAUDE.md` or `extensions/CLAUDE.md` exists, stop.** The project
was set up before the kit renamed its instruction files to `AGENTS.md`, and
onboarding would put a blank template beside the real instructions. Point the
user to `docs/UPGRADING.md`, "Instruction files renamed to `AGENTS.md`", and
offer to do the two renames with them.

**Resume rather than restart.** A `project/` without a filled-in `AGENTS.md` is
not set up, whatever else it holds: an unfinished onboarding, the
`project/sources/` that `tools/stack-guide.sh` saves guidance in, or the
`project.conf` from `docs/SETUP.md` section 6. Keep what is there and carry on
from where it got to. Every step below is safe to repeat.

**On a project already set up** (`/start` again, to switch or add a pipeline),
read `project/AGENTS.md` and `project/course.md`, ask what they want to do now,
and go to Part B with what is recorded. Change the `Pipelines:` and `Options:`
lines and add notes rather than rewriting the file.

## Stage 1: detect, silently

Every question you avoid is one they do not have to answer.

```bash
uname -sm                                # OS and architecture
command -v docker && docker info >/dev/null 2>&1 && echo DOCKER_RUNNING
docker ps -a --format '{{.Names}} {{.Status}}'   # Moodle or the STACK API
command -v pdftotext || echo NO_POPPLER  # absent: brew install poppler
ls project/ extensions/ 2>/dev/null      # started before (above)
ls project/CLAUDE.md extensions/CLAUDE.md 2>/dev/null   # old names: stop
cat tools/stackapi/.env 2>/dev/null      # a STACK version already chosen
git -C . rev-parse --is-inside-work-tree # the kit should be a git clone
```

If a Moodle container is running, read its STACK version
(`question/type/stack/version.php`). Say in a sentence or two what you found
that matters to them.

# Part A: gathering

## Stage 2: ask what they want to do

Unless their first words already say, ask openly, offering the common
answers, each a pipeline in `pipelines/`:
turn a book, notes or worksheets into interactive quizzes (`textbook`); improve
an existing question bank (`bank-improve`); try writing a STACK question
(`first-question`); or something else, in their words, for Part B to compose.
Read the header and opening of the one that fits: its `needs`, `scope`, `units`
and options say which of the checklist still matters.

## Stage 3: the interview

Not a questionnaire. Take the checklist in whatever order the conversation
goes, skip what the tentative design does not need, find out what you can
without asking, stop to look at their material when they mention it, and ask
only for the rest. Meet curveballs with judgement, not more branches. Each item
ends found, defaulted or asked.

| Item | Usually found by | Default | Recorded in |
|---|---|---|---|
| The goal | ask (always) | none | `project/AGENTS.md` |
| The pipeline, and how it is adapted | propose (Part B); confirm | the shipped one that fits | `Pipelines:` line; `project/pipelines/`, `agents/` |
| The material, its form, readable | ask where it is, then inspect | none (a brief, for `first-question`) | `project/sources/`; a bank, by its first unit |
| Students: subject, level, course | infer from the material or goal; ask if unclear | none | `course.md`, "Students" |
| Locale | infer from the material or their writing | assume, and say which | `project/AGENTS.md` |
| Scope: whole source, or what the course teaches | ask, only if a course teaches part of the source | the pipeline's `scope` | `course.md`, "Scope" |
| Standard background | infer from the level and course; confirm | earlier courses, earlier parts of the source | `course.md` |
| The course: outline, objectives, syllabus, exclusions | inspect a handbook if they have one | "None" | `course.md`, "The course" |
| Size and unit of work | inspect the material; map the source's own parts to the units | the pipeline's first unit | `project/AGENTS.md` |
| Conventions to match | inspect an existing bank or course | the kit's style guide | `project/style-guide.md` |
| Control: plan approval, review stops, style decisions | ask | the pipeline's; review stops if models are cheap | `user-review`, notes |
| Explanation level | infer from their writing and experience | brief | `project/AGENTS.md` |
| Output and preview | ask, where the pipeline offers a choice | the pipeline's | `Options:` line |
| Environment for `needs` | detect; ask the command-line question below | none | `project.conf`, `tools/stackapi/.env` |
| STACK version | detect from Moodle; else ask which the site they will import into runs (a newcomer too: "don't know" takes the default) | newest with published API images | `tools/stackapi/.env`, `project/AGENTS.md` |
| STACK source clone | detect one; offer | a clone, if the pipeline benefits | `project/sources/` |
| Models and effort per role | propose; ask only users who know the models | the proposal | `extensions/harness.md` |
| Who commits | ask, only if the design makes a repository | the user | `project/AGENTS.md` |

How to conduct it:

- **Infer and state, rather than ask.** Say in a line what you inferred and
  what you defaulted, so they can correct it.
- **A quick outcome is part of the interview.** When detection and the first
  answer or two already settle the design, go straight to Stage 5, with every
  other item defaulted and stated, for one confirmation.
- **How to ask.** Apart from the open first question, ask one with a few known
  answers as multiple choice where your tool can (in Claude Code, its question
  tool with options, the recommended first; the user can always type their
  own), otherwise as a short numbered list. Never more than a few at once.
- **Inspect the material before asking about it.** It often answers several
  items at once: a bank gives subject, level, locale, size and conventions.
  Its `<stackversion>` fields say only when each question was last saved, not
  which STACK the site runs.
- **Experience sets the explanation level** for the whole session. Most users
  are experienced STACK authors new to AI assistants: never soften the
  mathematics or the STACK detail, or explain what a PRT is; do explain the AI
  side (roles, commands, context) unasked, to anyone new to it. With someone
  new to STACK, use plain words, say what each step is for, and state the
  defaults they could not judge (models, locale) rather than ask.
- **Ask early whether the kit can reach their Moodle from a command line**, if
  the goal involves one: administrator rights in the web interface are not
  enough, as the tools shell into its container to run PHP. Publishing needs
  it, so it decides `output`: an institutional or hosted site with no command
  line means `output: xml`, which they import themselves.
- **Cost and control interact.** Cheap models should bring an offer of a stop
  after each unit (`user-review: per-unit`).
- **Control over style.** If they want it, offer to walk through the style
  guide's main decisions before the first unit, and record their choices in
  `project/style-guide.md`; otherwise the kit's defaults stand.
- **Every install states its time and disk cost first, and offers a way out.**

For a pipeline that works from a source, confirm you can read it before going
further (`pdftotext -layout <file>.pdf - | head -60`). Check the mathematics
survived: surds, fractional indices and subscripts fail silently, giving
plausible text that is quietly wrong. If it is mangled, say so and plan to work
from page images (`.claude/skills/textbook-source-material/`). Finding this
here costs a minute; midway through a unit it costs the unit. `textbook`
is source-led: authoring against a syllabus with no source text is not
supported, so if that is what they want, say so plainly.

`project/course.md`: `textbook` needs all of it; `bank-improve` infers
students and background from the bank, and the course only if there is one;
`first-question` a line on the students, from the brief (also its first unit's
input). Fill in what the design needs, and mark the rest "None". If a course
teaches part of the source, ask whether questions cover the whole source
(scope `book`) or only the course (`course`). With no source, the scope reads
"None: written from briefs" or "None: the bank's own questions".

# Part B: designing

## Stage 4: compose or derive

A pipeline is composed of parts (`pipelines/README.md` gives the mechanics):
role cores in `.claude/agents/`, holding only what every pipeline needs of a
role; each pipeline's note for each role it dispatches; shared steps in
`pipelines/steps/`; and tools (`tools/CATALOGUE.md`). Take the cheapest
design that fits:

1. **A shipped pipeline as it is.**
2. **With options set** (`output`, `preview`, `user-review`; README,
   "Options"), using only values its body supports.
3. **With preferences as notes** the roles read: in `project/AGENTS.md`
   ("PRT changes: make them, and list each in the batch report"), conventions
   in `project/style-guide.md`, habits across all their projects in
   `extensions/`. What no step branches on is a note, not an option.
4. **With a role note of their own**:
   `project/pipelines/<name>/roles/<role>.md` for this project, or
   `extensions/pipelines/<name>/roles/` for all their projects; ask which.
   It is read after the shipped pipeline's note and adds to it. A wish about
   one role's work is a role note; one for every role is a note in
   `project/AGENTS.md`. A tool of the same name in `project/tools/` or
   `extensions/tools/` changes a tool; an addition (`extends:`, README,
   "Adapting a part") changes a shipped pipeline's steps.
5. **A derived pipeline**, when the unit, the steps or the questions differ
   from every shipped pipeline's: a new folder, `project/pipelines/<name>/`
   (or `extensions/pipelines/` if they will reuse it), copied from
   `templates/pipeline/`. Its `pipeline.md` composes
   the steps, naming shared ones in `pipelines/steps/` and writing its own;
   its `roles/` holds a note for each core it dispatches; `conventions.md`
   says how it delivers, if it needs to. The shipped pipelines are examples
   to borrow wording from.
6. **A new role core**, only when no core's job fits: `stack-<role>.md` in
   `project/agents/` or `extensions/agents/`, in the shape of the kit's
   cores, holding only what is true wherever it is used.

Never write in the kit's `pipelines/` or `.claude/agents/`.

**Writing a note.** Read the core first. It holds the invariants (validate,
never trust a claim, name the misconception before any code, escalate rather
than guess), and a note never weakens or repeats them. A note states only
what this pipeline gives the role and wants back, in the pipeline's own
words: what a unit is, the spec and what it was made from, the inputs and
outputs, the gate, the preview target, where reports go, and any check of
its own with where it fits in the core's workflow. Say what this pipeline
gives, not what another has that it lacks: "the spec is written from the
user's brief", not "there is no source". Then search the note and
`pipeline.md` for a branch on a pipeline or an option ("if there is no
Moodle", "with `output: xml`", "unless your dispatch says"): each is a
tagged step, an option note or another pipeline. A dispatch prompt never
contradicts a core; needing one to means the note or the design is wrong.

Before Stage 5, check the design against "Checks a pipeline must pass"
(`pipelines/README.md`) and "Rules" (the kit's `AGENTS.md`). For an option
value the pipeline does not support, offer the nearest supported value or a
derived pipeline, and say what each costs. Then
derive `needs` from the design: the pipeline's with its options set
(`textbook` with `output: xml` and `preview: api` or `none` needs only
`api`), and `moodle` with `preview: moodle` or `output: moodle*`.

## Stage 5: present the design

In plain words: the steps (from the pipeline's opening lines), where they will
be asked to decide, what you inferred and what you defaulted, what will be
installed and its cost, and why this shape rather than a simpler one. Ask them
to confirm or correct it: this is also the check on wrong inferences. A change
goes back to Stage 4.

## Stage 6: set up what `needs` require

In this order, skipping what is done.

### The project files (every design)

Before any tool runs, so that none leaves a `project/` with no `AGENTS.md`:

```bash
mkdir -p project && cp -rn templates/project/. project/   # overwrites nothing
```

Unless `needs` is `moodle`, delete the `project.conf` this copied (not one that
was there before): its tools read it for a Moodle's ids, and an unfilled one
only misleads them. Fill
in each template, replacing every `<...>` and deleting the comment at the top,
without which the kit treats the project as not set up:

- `project/AGENTS.md`: the checklist items it records, the `Pipelines:` and
  `Options:` lines, and the notes from Stage 4, including who commits (their
  saying so is what lets you). Rewrite the source and citation lines when there
  is no source: questions from briefs are original, with the provenance note
  `This question is original to this project, written from a brief.`; a bank's
  questions keep their own. "Moodle" names the site and who imports, or reads
  "None: questions are handed over as XML." Fill in the version stamp once the
  API setup below has chosen it. Keep the file short, as it is loaded on every
  request, and never copy the kit's generic instructions into it.
- `project/course.md`: what the design needs (Stage 3).
- `project/style-guide.md`: conventions to match, each rule dated.
- The material, copied into `project/sources/` (a bank goes in by the
  pipeline's first unit), and any pipeline, role or tool file from Stage 4.

Make `project/` a repository (`git -C project init -q`) when its output is kept
and changed over time (`textbook`, `bank-improve`); for one question, only
offer. Tell an experienced user that `project/` and `extensions/` are theirs,
so kit updates never touch them, and that `extensions/` holds their own
instructions across projects and can stay empty (offer `git -C extensions
init`). A newcomer need not hear about `extensions/`.

### The harness, once per machine

Here, or alone when the kit's `AGENTS.md` asks. Skip it if
`extensions/harness.md` exists and no longer says "Template from the kit". It
records which assistant tool runs the kit, so that every session dispatches
the roles the same way. Test rather than describe: your account of your own
tool is not reliable.

1. Create `extensions/` if needed (`[ -d extensions ] || cp -r
   templates/extensions extensions`), and copy `templates/extensions/harness.md`
   there if it is missing.
2. Fill it in. Take the version from the tool's own `--version`. For "Tested
   here": can a subagent do a trivial task ("read the first line of
   `style-guide.md`"); is `/run` among your commands. Set "Route"
   from the result.
3. Find out what can be chosen: the models your tool lists, the effort or
   reasoning levels it offers, and whether a dispatch can set each. Run the
   trivial task again naming a model and an effort level, to prove a dispatch
   can set them, and record whether effort can be set per dispatch.
4. Propose a model and effort level for each role from what step 3 found,
   using only names your tool lists. Ask a user who knows the models to
   accept or change it, with the trade-offs in brief from `docs/WORKFLOW.md`,
   "Choosing models and effort"; otherwise record it and say what was chosen.
5. Without subagents, fill in the `run-role.` lines as `tools/run-role.sh
   --help` describes, with each role's model and effort as its flags, and run
   `tools/run-role.sh --check` until it passes. If it will not, set "Route" to
   this conversation. With subagents, delete the `run-role.sh` section.
6. Check that no `<...>` is left, and delete the comment at the top. Never edit
   the role files, which belong to the kit.

### `api`: Docker and the STACK API

1. Docker (`docs/SETUP.md` section 1) is the user's step, at a real terminal;
   walk a newcomer through the download and first start. State the cost first:
   Docker Desktop, then about 2 GB to download and 5 GB of disk for the two
   STACK images. On Apple Silicon they run under emulation: on a Mac that
   already had Docker, the pull took about 90 seconds, and each check takes
   tens of seconds. If they decline, stop and say what is missing: no pipeline
   hands over an unvalidated question.
2. The STACK version, in `tools/stackapi/.env` (`docs/SETUP.md` section 8):
   that of the Moodle the questions are for (its `version.php`, or what the
   user reads in its plugins overview); with none, the newest with
   published images (section 8, "Without a Moodle"). Check that both images
   exist for it; if the API image does not, building it ("Build the API
   image") adds a STACK clone and several minutes: say so first. State the
   version, and use it as the stamp in `project/AGENTS.md`.
3. Check it. The first run pulls the images; it must report PASS.

       python3 tools/extract-question.py reference/showcase.xml "Showcase 2: Basic STACK question" -o project/content/setup-check.xml
       tools/api-check.sh project/content/setup-check.xml && rm project/content/setup-check.xml

### `moodle`: a Moodle the kit controls

Ask only what detection did not answer. It must be Moodle 5.0 or later
(`docs/SETUP.md`, top): on 4.x, say so before going further. Local Docker, or
local by other means? A Moodle the kit cannot reach from a command line is not
supported for publishing (Stage 3): say so plainly and attempt no workaround. On
Apple Silicon, `docs/SETUP.md` section 4 says which Maxima to install. Send them
only to the `docs/SETUP.md` sections they need: with Moodle and STACK running,
usually 5, 6, 8 and 9. Fill in `project/project.conf` with the ids section 6
prints, and run `tools/check-stack-version.sh`. If it fails, stop: a STACK older
than 4.13.0 fails every route-style question test. Say which service is too old
and point to the section the script names.

### The STACK source clone

Offer it when the design benefits (`textbook`, `bank-improve`), not for one
question, where `tools/stack-guide.sh` reads STACK's guidance from GitHub. It
costs about 0.5 GB and a network connection, once (`docs/SETUP.md` section 3,
"A copy of STACK's source in the project"). If they have a clone elsewhere,
offer to move it to, or symlink it as, `project/sources/moodle-qtype_stack`; on
Windows, where a symlink needs administrator rights or Developer Mode, a fresh
clone is simpler. With their agreement, run `tools/update-stack-sources.sh`
(with `--version=<STACK_VERSION>` when there is no `project.conf`) and report
what it said. If they decline, say that the kit reads the guidance from GitHub.

## Stage 7: dry run, then hand over

Run the pipeline's first unit once, with them, on something small: a short
section for `textbook`, with `user-review: per-unit` for this run so that
nothing goes live without their yes; the triage of the whole bank for
`bank-improve`, its baseline run in `--limit` chunks until it finishes, or
stopped after a few questions (re-running the unit resumes it); the question
they came with for `first-question`. This is the user's test of the design:
the run shows it works, and only they can judge whether the result is good.
Ask them to look at it as they would a colleague's work, then change options,
notes or pieces and run again until they trust it. A pipeline they designed
or adapted is tested the same way.

Then hand over in a few lines: how to run a unit (`/run <unit> <args>`, or in
words), `/status`, `/start` again to switch or add a pipeline, and which files
hold the design. If they want you to commit, commit in `project/`, never in the
kit.
