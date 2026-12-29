# Running several projects

**Audience: you, the human, and only if you run more than one project.**

**Skip this unless you already have more than one authoring project.** The normal
layout is the one `docs/SETUP.md` describes: one kit folder, with your project inside
it in `project/` as a separate git repository.

## Recommended: one kit clone per project

Clone the kit once for each project, and give each clone its own `project/`:

```
~/stack/algebra/      a kit clone; its project/ is the algebra project
~/stack/calculus/     another kit clone; its project/ is the calculus project
```

Each clone is self-contained: the assistant, the tools and the project
instructions all line up, and updating one kit with `git pull` cannot affect the
other project. Kit clones are small, so the duplication costs little.

## Possible: several project folders in one kit

The tools accept a `STACK_PROJECT` setting naming a folder other than
`project/`, relative to the kit root or absolute:

```bash
STACK_PROJECT=calculus tools/test-question.sh calculus/content/approved/Ch1_A.xml
```

Add each such folder to the kit's `.gitignore`, as `project/` is.

The limitation: `STACK_PROJECT` changes where the **tools** look. The assistant
always reads `project/AGENTS.md`, so it does not follow the setting. Either
tell it explicitly which folder you are working on and which instructions to
read, or keep the project you are actively working on in `project/` and rename
folders to switch. For regular work on two projects, separate clones are less
error-prone.

**If you are the assistant and the user names a project folder other than
`project/`:** the kit's `AGENTS.md` has given you the wrong project's
instructions. Read that folder's `AGENTS.md` instead, and take
every path from it — `<folder>/content/`, `<folder>/sources/`,
`<folder>/project.conf` — rather than from `project/`. Pass the same folder to
the tools as `STACK_PROJECT`, so you and they agree on which project this is.

## One STACK clone for several projects

Each project keeps STACK's source in `sources/moodle-qtype_stack` and
`sources/stack-target` (`docs/SETUP.md`, section 3), about 0.5 GB each time. To
share one clone, keep it anywhere and symlink it into each project as
`sources/moodle-qtype_stack`; then run `tools/update-stack-sources.sh` in each.
Every project gets its own `stack-target` worktree, so projects written for
different STACK releases can share the clone. Give each project a different
folder name, since the worktree is recorded in the shared clone by path.

## Your extensions across projects

`extensions/` belongs to the kit folder, not to a project. With several project
folders in one kit, every project shares it, which is the point. With one kit
clone per project, each clone has its own `extensions/`: make yours a git
repository and clone it into each kit clone, so that a change made in one can be
pulled into the others.

## Generic rules belong to the kit

When the kit and a project disagree about a generic rule, the kit wins. A rule
that turns out to be generic is promoted into the kit's `style-guide.md` rather
than copied sideways between projects' `project/style-guide.md` files. That
single convention is what stops the kit fragmenting into parallel versions.

## Why the agents are prefixed

`stack-author`, `stack-planner` and so on. The kit's agents load only
inside a kit folder, but your assistant may also have agents of your own, in
`~/.claude/agents/` for Claude Code. Names like `author` and `reviewer` are
plausible picks there, which is how the wrong specialist gets handed a job. The
prefix also makes each agent self-describing.
