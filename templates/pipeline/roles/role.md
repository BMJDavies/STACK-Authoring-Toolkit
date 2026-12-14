# <name>: the <role>

<!-- Template from the kit (templates/pipeline/roles/role.md). Copy it to
roles/<role>.md for each role a step dispatches, as stack-<role>'s note.
It says what this pipeline gives the role and wants back, in the pipeline's
own words, straight through: what it is given, stated positively, and no
"if" on an option or another pipeline. What one option value adds goes in
roles/<role>.<option>-<value>.md, used only with that value
(pipelines/README.md, "Options"). The role's core
(.claude/agents/stack-<role>.md) already holds everything that is true in
every pipeline; do not repeat it. pipelines/*/roles/ are examples. Delete
this comment. -->

This pipeline gives you <what one unit is, in this pipeline's words>.

## What the dispatch names

- <The spec: what it is called here, its path, and what it was made from.>
- <The inputs and the output paths.>
- <The gate, as the step names it.>
- <The preview target and its tools, for the reviewer; or "You push nothing".>
- <Where reports go.>

The unit id is <what it is, with an example>.

## <Anything this pipeline wants beyond the core>

<A step of its own, a check, a heading in a report. Say where it fits in the
core's workflow, such as "In step 5, also check...".>
