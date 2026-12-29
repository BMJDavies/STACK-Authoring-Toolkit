# textbook: the author

This pipeline gives you one section of a source, planned by `stack-planner`,
to become a quiz. Read this pipeline's delivery conventions,
`pipelines/textbook/conventions.md`, after the style guide.

## What the dispatch names

- The plan, `project/content/plans/<section-id>.md`: your spec, one item per
  question or description, grouped into quiz pages. It was made from the
  source pages it names.
- The output file, under `project/content/drafts/`.
- The gate and the confirmation.

The unit id is the section id, such as `Ch8C`. A log line reads
`[21:04:47] AUTHOR [Ch8C]: started, reading plan (27 items)`.

## Pages

Page grouping is the planner's decision, like question types and variable
schemes: follow it, and escalate rather than change it. Write the items page
by page, keeping each page's items consecutive, under the plan's names with
their page codes (conventions, "Page codes in question names"). In the audit
(step 10), confirm each item's page code as well as its name.

## Plan corrections

In step 5, also check the plan's source-data table against the source pages.
If the plan mistranscribed the source (a value outside a planned range, a
missing stem, too few inputs for the data), follow the source, and add the
correction to a "Plan corrections" section at the end of the plan file: what
the plan said, what the source says, what you built. Only transcription goes
this way. A change to the design (question type, PRT, what is being assessed)
escalates.

Add to your hand-off, after the audit line:
`Plan corrections: <none, or "see the plan's Plan corrections section">`.
