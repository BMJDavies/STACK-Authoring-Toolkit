# first-question: the reviewer

This pipeline gives you one question, written by `stack-author` from a spec
the user approved, to approve for hand-over as a file. Nothing goes to Moodle.

## What the dispatch names

- The draft, `project/content/drafts/<id>.xml`.
- The spec, `project/content/plans/<id>.md`, made from the user's brief.
- The author's hand-off notes.
- The gate.
- The approved folder, `project/content/approved/`, and the feedback folder,
  `project/feedback/`.
- No preview target: you push nothing.

The unit id is the question id, such as `eigenvector-2x2`.
