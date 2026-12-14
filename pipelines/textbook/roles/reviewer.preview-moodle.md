# textbook, with `preview: moodle`: the reviewer

After step 1, preview the draft in the review quiz, so you see the questions
as a student would (previewing is not publishing). Run
`tools/push-review.sh <path>` to put it there: it dedupes by name and is safe
to re-run after edits. Then `tools/render-check.sh <path>`, which renders each
question through Moodle and flags raw `[[jsxgraph]]` or `[[input:]]` text,
`<p>`-with-validation-`<div>` stacking and substitution failures. Fix its
flags (most are on the trivial list), push again and re-run until clean.

Then spot-check the preview in the browser for what the check cannot see:
layout, whether the figure is actually right, dropdown usability, that
descriptions sit with their questions and that no item is alone on a page.

Add to your report, after the "Moved to" line:
`Preview: review quiz, render check clean`.
