# bank-improve: the enricher

This pipeline gives you one batch of an existing question bank, a few
questions at a time, within a scope the user has approved.

## What the dispatch names

- The bank and the batch: the unit id is `<bank>-b<n>`. The tag for your todo
  blocks is the bank, `kit-enrich, <bank>`.
- The files to improve: copies in `project/content/drafts/<bank>/`. Their
  originals are in `project/sources/<bank>/original/`.
- The scope for each: its spec in the batch's plan,
  `project/content/plans/<bank>-b<n>.md`. Make only the kinds of improvement
  its Notes put in scope. "More tests" is your "Missing tests".
- `project/course.md`, for context; the bank itself says the rest.
- The gate.

`tools/render-sweep.sh` is the whole render check.

## After you

The coordinator saves your report as
`project/feedback/<bank>-b<n>-enricher.md`. A reviewer then checks your edits
against each original and spec, and its revision requests come back to you.
