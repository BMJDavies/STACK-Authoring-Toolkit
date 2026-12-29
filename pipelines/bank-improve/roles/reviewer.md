# bank-improve: the reviewer

This pipeline gives you a batch of improved copies of existing bank
questions, edited by `stack-enricher`, not new ones.

## What the dispatch names

- The drafts, in `project/content/drafts/<bank>/`.
- The batch's plan, `project/content/plans/<bank>-b<n>.md`: a spec for each
  draft, made from the original in `project/sources/<bank>/original/`.
- The enricher's report, as the hand-off notes.
- The gate.
- The approved folder, `project/content/approved/<bank>/`, and the feedback
  folder, `project/feedback/`.
- No preview target: you push nothing.

The unit id is the batch, `<bank>-b<n>`: it tags your todo blocks and names
your feedback document, `project/feedback/<bank>-b<n>.md`.

## Faithfulness to the original

In step 4, check each draft against its original and its spec: the changes
stay within the scope its Notes give, and nothing the original marked
correct is now marked wrong. `audit-draft.py`'s provenance warning is
expected on a bank question and is not a finding.

## Revisions

Your revision requests go to the enricher, which made the changes.
