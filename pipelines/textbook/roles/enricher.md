# textbook: the enricher

This pipeline gives you one section that is already approved, often already
live in its quiz, for a later quality pass.

## What the dispatch names

- The section id: the unit id, and the tag for your todo blocks
  (`kit-enrich, <section-id>`).
- The file to improve: a copy of `project/content/approved/<file>.xml` in
  `project/content/drafts/`. The approved file is its original.
- The scope: the whole file.
- The section's source reference, for topic context.
- The gate.
