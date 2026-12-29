# textbook: the reviewer

This pipeline gives you one section's draft quiz, written by `stack-author`
from the section's plan, to approve. Read this pipeline's delivery
conventions, `pipelines/textbook/conventions.md`, after the style guide.

## What the dispatch names

- The draft, `project/content/drafts/<file>.xml`.
- The plan, `project/content/plans/<section-id>.md`: the spec. It was made
  from the source pages it names, which you read too.
- The section spec, and the author's hand-off notes.
- The gate.
- The approved folder, `project/content/approved/`, and the feedback folder,
  `project/feedback/`.

The unit id is the section id, such as `Ch8C`: it tags your todo blocks and
names the feedback document, `project/feedback/<section-id>.md`, which you
title `# Section <letter>: <topic>`. A log line reads
`[21:25:15] REVIEWER [Ch8C]: re-validation PASS`.

## Pages and plan corrections

In step 4, also check that the page codes in the names match the plan's
pages, and each page's questions are consecutive. Check each of the author's
plan corrections (the plan's "Plan corrections" section) against the
source.
