---
# Template from the kit (templates/pipeline/). Copy the folder to
# project/pipelines/<name>/ (or extensions/pipelines/), write a note in roles/
# for each role a step dispatches, replace every <...>, and delete the fields
# that do not apply and these comments.
# pipelines/README.md gives the format; the shipped pipelines are examples.
name: <name>          # an adapted pipeline keeps the name it adapts
description: <one sentence: what the pipeline produces>
for: <who it suits>
needs: <file | project | api | maxima | moodle>   # with the default options
gate: <tools/...>     # the strongest validator the pipeline uses
extends: <name>       # an addition, holding only what it changes; or
based-on: <name>@<kit commit>   # a full copy, which kit fixes no longer reach
scope: <book | course | from-course-md | none>   # of project/course.md
units:                # each unit's arguments; one "## Unit:" section each
  <unit>: "<arguments>"
options:              # only what selects steps or notes, each with its default
  output: <xml | moodle | moodle-copy>
  preview: <none | api | moodle>
  user-review: <none | per-unit>
---

# The <name> pipeline

    <unit>: <role or tool> -> <role or tool> -> ...

The gate is `<tools/...>` (`pipelines/README.md`, "The gate").

## Options

This pipeline supports:

- `<option>: <value>` (the default): <the tagged steps and option notes it
  selects, and what it needs>.

## Who runs it

As `pipelines/README.md`, "Who runs a pipeline", says. <Anything particular
to this pipeline, or delete this section.>

## Unit: <unit>

<One line: what the unit does.>

### 1. <Step> <[user], if the user decides here>
<Role `stack-<role>`, with this pipeline's note; tool `tools/<tool>`; or
Coordinator>. In: <artefacts>.
Out: <artefacts>. Gate: <the check, and who runs it>. <Writes to Moodle,
approved by <a [user] step or the request>; or delete.>

<Instructions.>

### 2. <Step> (<option>: <value>)
<A step used only with that value, written straight through. An alternative
for another value shares its number.>

### 3. <Step>
As `pipelines/steps/<step>.md`, for <the file>.
