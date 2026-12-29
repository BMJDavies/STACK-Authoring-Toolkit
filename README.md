# STACK Authoring Toolkit

**Audience: you, the human. Everything else is written to be read by your
assistant.**

This repo helps you write STACK questions for Moodle with an AI assistant. It
assumes no particular subject, level or syllabus: you point it at your own
material and, if you publish, your own Moodle site. It has three kinds of part:

- **Tools**: scripts that validate, preview, publish and move questions, each
  usable on its own. `tools/CATALOGUE.md` lists them by what they need, from
  nothing but an XML file up to a Moodle site.
- **Roles**: four agents with separate jobs (planner, author, reviewer,
  enricher), plus the content rules they work to: the style guide, the
  reviewing checklist and a reference question for every pattern.
- **Pipelines**: tested processes that combine roles and tools for one job.
  `pipelines/README.md` describes the format, and how to adapt one or write
  your own.

Three pipelines ship with the kit:

| Pipeline | Suits | The easy path, after `/start` |
|---|---|---|
| `textbook` | an author with a book, notes or worksheets who wants interactive quizzes | `/run section Ch1 A`, then `/run chapter Ch2` once you trust it. Needs Moodle in Docker, or only the STACK API if you import the XML yourself |
| `bank-improve` | an author with an existing question bank to improve: more tests, better feedback, fuller PRTs | `/run triage <export.xml>`, approve the scope, then `/run batch` until done and `/run write-back`. Needs Docker and the STACK API |
| `first-question` | a newcomer trying STACK, or anyone prototyping one question | `/run question "eigenvectors of a 2 by 2 matrix"`. Needs Docker and the STACK API, no Moodle |

`/status` says where the current piece of work stands. If your assistant has
no slash commands, ask in words. The textbook pipeline has a guide for you,
`pipelines/textbook/GUIDE.md`.

Everything lives inside this folder, your project included. Nothing is
installed elsewhere on your machine, so deleting the folder undoes it all.

It was built for and tested with Claude Code, and is written to work with any
command-line AI assistant that reads `AGENTS.md`, such as GitHub Copilot CLI,
Codex CLI or Gemini CLI. On first use your assistant checks what your tool
can do and records it in `extensions/harness.md`, with a model and effort
level for each role: it proposes them, and asks you only if you know the
models well enough to choose. The kit names no models;
`docs/WORKFLOW.md`, "Choosing models and effort", explains what to weigh. Tools
other than Claude Code have not yet been tested end to end.

## Getting started

Get a copy of the toolkit (called "the kit" throughout its files):

```bash
git clone https://github.com/BMJDavies/STACK-Authoring-Toolkit.git
cd STACK-Authoring-Toolkit
```

Then open your assistant **in this folder** and type `/start`, or ask it to follow
`docs/ONBOARDING.md`. The folder has to be the working directory itself: if
you open a session in the parent, nothing here loads, and you get an ordinary
assistant that has never heard of the kit and cannot tell you so.

Onboarding asks what you want to do and looks at your material, then proposes
a pipeline (a shipped one, as it is or adapted), writes the design into
`project/`, and installs only what that pipeline needs. Run `/start` again
later to switch or add a pipeline.

You need read nothing beyond this readme to start, but you will get more out
of the kit if you open its files.

## What this contains, and what it does not

No teaching content of any kind: no publisher material, no source documents, no
authored question banks. The only XMLs here are the showcase and the pattern
prototypes, which exist to demonstrate conventions and were written for that
purpose.

You provide the material: a textbook you wish to 'STACKify', your lecture
notes, an existing question bank, or a short brief. The quality of the input is
the primary factor in the quality of the output; 'garbage in, garbage out'
very much applies.

What it does contain is the method: tools, roles, pipelines, skills, the style
guide and the reviewing checklist, plus a Moodle theme.

The project settings template, `templates/project/project.conf`, ships with the
default local development database password used by moodle-docker, so that a
fresh copy works immediately. Repoint your copy, `project/project.conf`, before
using the kit against any server that matters.

---

## The kit and your project

This folder is the kit. Your own work lives inside it, in two folders the kit
ignores: `project/`, a separate git repository for one project, and
`extensions/`, your own instructions that apply across all your projects. Both
are at the end of the tree in "What is in the box".

Onboarding (`/start`) creates `project/` for you from `templates/project/`, and
`extensions/` from `templates/extensions/`. Updating the kit is a `git pull` in
this folder, and it never touches either. Commit your project's work inside
`project/`.

`extensions/` is for things you want in every project but that are not part of
the kit: for example, how you write paper-based assessments. Instructions are layered: kit,
then extensions, then project, and the later one wins where they disagree.
`templates/extensions/README.md` explains how to write extension files.

---

## What is in the box

```
README.md                  this file, for you
LICENSE                    GNU GPL v3, the licence for the whole kit
VERSION  CHANGELOG.md      the kit's version, and what changed in each release
CONTRIBUTING.md            how to report a problem or propose a change
AGENTS.md                  standing instructions for the assistant (never rewritten)
CLAUDE.md  GEMINI.md       one-line stubs that import AGENTS.md
style-guide.md             content conventions: the roles' authority
reviewing-checklist.md     what the reviewer works through

pipelines/                 README.md (the format), textbook (with
                           GUIDE.md, for you), bank-improve, first-question
tools/                     the scripts; CATALOGUE.md lists them all

docs/
  SETUP.md                 from nothing to a working install
  ONBOARDING.md            gathering and designing, for your assistant
  WORKFLOW.md              day to day: what applies to every pipeline
  LESSONS.md               why the rules are the rules
  MULTIPLE-PROJECTS.md     optional: sharing one kit across several projects
  UPGRADING.md             only for kits set up with an earlier version

.claude/
  agents/                  stack-{planner,author,reviewer,enricher}: the
                           role cores; each pipeline adds notes in roles/
  commands/                /start, /run, /status, and the aliases
                           /develop-section, /develop-chapter
  skills/                  question types, JSXGraph, Moodle operations,
                           question banks, quiz settings, reading source
                           material, STACK workarounds

reference/
  showcase.xml             thirteen questions, one per pattern: the golden reference
  prototypes/              working templates for the harder patterns
  spec-format.md           the question spec the planner writes and the
                           author builds from

templates/pipeline/        the skeleton of a new pipeline
templates/project/         the skeleton onboarding copies to project/
templates/extensions/      the skeleton onboarding copies to extensions/

moodle-theme/textbook/     a Boost child theme that makes quizzes read as
                           textbook pages rather than as tests

extensions/                yours, across projects: optionally its own repository
  AGENTS.md                an index of your extension files
  harness.md               how your assistant tool runs the roles
  ...                      your own instructions, guidance and templates
project/                   your project: its own git repository
  AGENTS.md                what the project is, its pipelines and options
  course.md                the students, the scope, standard background
  project.conf             your Moodle ids, if you use Moodle
  style-guide.md           rules for this project only
  pipelines/               optional: pipelines adapted or written for it
  content/plans/           each unit's specs (reference/spec-format.md)
  content/drafts/          drafts (naming is yours; record it in AGENTS.md)
  content/approved/        what passed review: the master copy
  feedback/                one document per unit, plus lessons-learned.md
  stack-upstream/          drafted suggestions for STACK, if any
  sources/                 your source material, or a bank's export
```

---

## How the roles work together

You write nothing by hand. Each pipeline uses some of four roles:

- **planner** reads your source and designs each question: its type, variables
  and ranges, marking tree, test cases, and the misconception it should
  diagnose. It writes a plan and no code.
- **author** writes the Moodle XML, embeds test cases, validates its own work,
  and hands off only files that pass.
- **reviewer** re-runs validation rather than trusting the author, works
  through the checklist, fixes small things, sends substantive problems back,
  and approves what passes. The pipeline then publishes it or hands it to you.
- **enricher** improves questions that already exist: better feedback, more
  diagnostics, missing tests, and an adversarial hunt for answers that would
  be marked wrongly. It edits only; the pipeline validates and publishes.

You could ask one agent for twenty questions on quadratics. You would get twenty
plausible questions, several subtly wrong in ways nothing surfaces until a
student hits them: a marking tree that accepts an unfactorised answer to
"factorise this", a test case that only passes on one random seed, feedback that
gives the answer away. Splitting the job is what catches those. The planner has
to name the misconception before any code exists. The author cannot hand off a
file that fails validation. The reviewer has fresh eyes and an explicit list.
The single most valuable habit in the whole kit is the reviewer re-running
validation instead of believing the author. Every pipeline keeps it
(`AGENTS.md`, "Rules").

---

## What this does not do

This system does NOT give you 100% certainty that each and every question meets your
pedagogic aims. This is worth knowing before you start, so you build the human checks into your process
rather than discovering the gap later.

In my experience, the quality of the questions produced is generally very high.
The question text, feedback, and PRTs are all *usually* very good. That said, quality varies,
particularly when authoring questions on a new, unfamiliar, or esoteric topic.

Validation will confirm whether a question imports, sets up, and grades its own
test cases correctly. It cannot tell you whether a figure is the right picture,
whether the feedback teaches anything, whether the difficulty progression makes
sense, whether a distractor is accidentally true, or whether you are asking the
right question. Those need your eyes. The reviewer flags them but will only
resolve them in relatively trivial cases.

There is also a specific bug class the tooling exists to catch but does not catch
consistently on its own: a question that validates cleanly and marks students wrongly. `docs/LESSONS.md`
opens with it. It is worth 5 minutes of your time to read and understand this file.

---

## Realistic expectations

- Setup is mostly downloads. Do it with your assistant alongside you.
- Start small: one section, or one batch of a bank. Most of the time goes on
  validation.
- Validation is slow and produces no output while running. That is normal. Let
  it block; do not background it and poll.

---

## If you are new to working with an AI assistant

You do not need to understand the internals to use this. A few things that make
the difference:

- You will need to set up your assistant on your own before using this toolkit.
  For Claude Code, here is Anthropic's quickstart guide:
  https://code.claude.com/docs/en/quickstart
- `AGENTS.md` is read at the start of every session, together with
  `project/AGENTS.md`. Your project's standing instructions go in
  `project/AGENTS.md`. Keep it short: it costs context on every request.
- Correct the system in the moment, rather than waiting. "Stop, do Y instead" mid-task works,
  and is far better than letting it finish something wrong.
- Ask it to explain before acting while you are learning: "tell me what this
  command does before you run it".
- Paste errors verbatim with the command that produced them. The exact text is
  the useful part. Screenshots help too: choose a terminal that accepts them.
- Do not let it commit. Read the diff and commit yourself.
- Escape interrupts a run. Nothing is precious; the plans and XML are on disk.

Good first move: type `/start`, then ask it to explain each command before it
runs it. Working through setup with it narrating is the best introduction to
working with it on the questions afterwards.

---

## Adapting it to your project

Most of the kit is subject-neutral. The places where you will want to make it
yours:

- `project/AGENTS.md`: what the project is, its pipelines and their options,
  and how you want to be worked with. Onboarding fills it in.
- `project/pipelines/`: a shipped pipeline adapted for this project, or one of
  your own (`pipelines/README.md`). Copy rather than edit the kit's.
- `project/style-guide.md`: rules for your project only. The kit's
  `style-guide.md` holds the rules for every project: the prose-anchor table and
  the common-error table are examples of a form you can extend with your own
  topics, and there is a section at the end on adapting to a different level.
- `project/project.conf`: your Moodle ids. The only place ids should live.
- `moodle-theme/textbook/scss/textbook.scss`: colours and typography are SCSS
  variables at the top. The CSS class prefix is `tb-`; rename it if you like, but
  rename it in the theme, the style guide and the showcase together.
- `.claude/skills/textbook-source-material/`: the marker map for your own source
  material, if you are working from an existing text.

The one thing worth not changing: the rules every pipeline keeps, above all
the separate roles and the reviewer re-validating. That is where the
reliability comes from.

---

## Provenance

The kit was built and used in production on the SMP interactive textbook
project, an adaptation of an existing A-level and GCSE textbook series into
interactive STACK content. It has been exercised across three books. A case study
describing that project is forthcoming on the STACK site, at
stack-assessment.org/CaseStudies/. Nothing from that project's content is
included here, and neither are its conventions: the style guide names no
syllabus, phase or awarding body, and has been used unchanged at other levels and
in other countries. No knowledge of that project is needed to use this kit.

The theme is a Boost child theme and, like Moodle, is GPL v3 or later.
`tools/stackapi/config.php` is taken from STACK and keeps STACK's copyright
header.

The reference XML under `reference/` consists of purpose-written
exemplars demonstrating each question pattern. The mathematics in them is
standard school and early-undergraduate material.

STACK is GPL, and is maintained by Chris Sangwin and colleagues at The University of Edinburgh.

---

## Version

The kit's version is in `VERSION`, and `CHANGELOG.md` lists what changed in
each release. Releases are tagged in git (`v0.1.0` and so on). Before 1.0 the
layout and the instructions may still change between releases; `docs/UPGRADING.md`
says what to do when they do.

---

## Contributing

Reports of problems and pull requests are welcome. `CONTRIBUTING.md` says how.

---

## Licence

Copyright 2026 Ben Davies and the University of Southampton.

The kit is free software: you can redistribute it and/or modify it under the
terms of the GNU General Public License as published by the Free Software
Foundation, either version 3 of the License, or (at your option) any later
version. This covers everything in the kit: the tools, the theme, the agent
definitions, the documentation, the templates and the reference questions. The
full text is in `LICENSE`.

The kit is distributed in the hope that it will be useful, but WITHOUT ANY
WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS FOR A
PARTICULAR PURPOSE. See the GNU General Public License for more details.

The licence covers the kit, not what you make with it. The questions, plans and
other content you produce in `project/`, and your own files in `extensions/`,
are yours, to license however you choose.
