# The question spec

**Audience: the planner, the author, the enricher and the reviewer, and any
pipeline step that writes a spec.**

A spec says exactly what is built for one question, before any code exists.
The planner writes one per item of its plan; a pipeline with no planner
writes its specs to this format itself. The author or the enricher builds
from it, and the reviewer checks the file against it.

A unit's specs are one file, `project/content/plans/<unit-id>.md`:

```markdown
# Plan: <unit id>: <what it covers>

## Items

<one spec per item, numbered from 1, in the format below>
```

A pipeline's planner note may add sections, or group the items under
headings of its own (`textbook` groups them into quiz pages).

A spec that says "use an algebraic input" produces a question nobody can
review, because there is nothing to check it against. Name the variables,
give the ranges, state the PRT structure and the exact test inputs. A field
that has nothing to say is left out, not filled with filler.

```markdown
#### Item <n>: <reference>. <brief description>
- **Name**: `<the question name>`
- **Assesses**: <one sentence: what the student must be able to do>
- **Provenance**: <direct | substantial: how | text | original>, with the
  exact published reference (e.g. "direct: Exercise 8, Section 3A"; "text:
  the linear map lemma (3.4)"). The author copies it into
  `<questiondescription>` using the style guide's wording.
- **P/S type**: <1-8>
- **Type**: <STACK question type, or "description">
- **Format**: <algebraic input / numerical / matrix / dropdown / multi-input>
- **Pattern**: <the showcase question or prototype to match, by name or path>
- **Inputs**: <names, types, expected forms, teacher answers>
- **Validation**: <per input: what is invalid, and what rejects it (input type,
  options, or bespoke validator by name); "none beyond the input type" is a
  valid answer for a dropdown>
- **Question variables**:
  - `<var>`: <type, range, constraints>
  - Randomised or fixed: <which, and the reason if fixed>
  - Nice-answer strategy: <how every variant stays clean>
- **Misconceptions**: <one or two errors students are actually likely to make;
  for each, what it looks like in Maxima and the specific hint>
- **PRT**:
  - Node 0: <answer test> comparing <what> with <what>. True scores 1, false
    routes to node 1.
  - Node 1 (diagnostic): checks for <named error>. True scores 0 with feedback
    "<specific hint>" and terminates. False scores 0 with the generic hint.
  - Generic false hint: "<hint towards the method>"
- **Test cases** (each with its expected route per PRT):
  - Correct: <inputs> -> `prt1-1-T`
  - Wrong: <inputs, using offsets> -> `prt1-1-F | prt1-2-F`
  - Diagnostic path: <input that should hit node 2> -> `prt1-1-F | prt1-2-T`
  - Mixed, if multi-input: <inputs> -> <route per PRT>
  - Invalid input, if the question relies on validation: <one invalid entry,
    every other input correct> -> `NULL` for the PRT that reads it, normal
    routes for the others
- **Worked solution**: <method, notation, level of detail>
- **Figure**: <description, template reference>
- **Notes**: <flags, uncertainties, departures from what it was made from>
```

The Misconceptions line is the one that matters most: the author writes a
diagnostic node from it, so a vague "add a diagnostic" produces a useless one.
Test inputs are offsets from the teacher's answer (`ta+1`), never independent
values that might coincide with it.

## A spec for an existing question

A spec for improving a question that already exists names the original as
its Pattern, and holds only what changes: everything else stays as it is.

```markdown
#### Item <n>: <the original's file>. <its name>
- **Name**: `<the original's name, unchanged>`
- **Pattern**: the original, `<path>`
- **Misconceptions**, **PRT**, **Test cases**, **Worked solution**: what to
  add or change, each where it is in scope
- **Notes**: what the baseline found, and the scope: which kinds of
  improvement are allowed
```
