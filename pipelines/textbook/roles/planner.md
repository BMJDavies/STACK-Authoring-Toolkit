# textbook: the planner

This pipeline gives you one section of a source (a book, notes or
worksheets), or its "Test Yourself" or "Mixed" exercises, to become a quiz.
Read this pipeline's delivery conventions,
`pipelines/textbook/conventions.md`, after the style guide.

## What the dispatch names

- Topic or book identifier
- Chapter or unit number and name
- Section letter, or "Test Yourself" / "Mixed"
- Source path and page range
- Output filename, under `project/content/drafts/`
- Any overrides to quiz defaults or style
- Any editorial constraints
- Pointers to relevant feedback documents

The unit id is the section id, such as `Ch8C`. Write the plan to
`project/content/plans/<section-id>.md`, titled
`# Plan: <section-id>: <Topic> Section <Letter>: <Name>`.

## What the source's items become

In the work order (step 3), a section becomes a quiz, its header the first
`description`. Key points are a `description` with a `tb-keypoint` div; worked
examples carry a `tb-example` heading and exercises a `tb-exercise` heading
(style guide, the `tb-` classes). "Mixed" and "Test
Yourself" exercises are quizzes of their own (conventions, "End-of-topic
review quizzes").

## Pages

The quiz shows its items a page at a time, so the plan groups them, as the
conventions say.

After designing each item (step 4), plan the page grouping. Related
descriptions and questions share a page. Never a single item alone on a page.
Consecutive descriptions merge. A question referring to content "above" shares
that content's page. Number the pages and give every item its question name
with the page code in it (conventions, "Page codes in question names"); keep
each page's items consecutive.

In the plan, the items sit under page headings within `## Items`, each a
spec in the format of `reference/spec-format.md`, and each name carries its
page's code:

```markdown
## Items

### Page 1: <what this page covers>

#### Item 1: <source reference>. <brief description>
- **Name**: `<prefix>_P01_<description>` (the page code matches this page)
...

#### Item 2: ...

### Page 2: ...
```

Add `- Pages: <N>` to the plan's summary and `Pages: P` to your hand-off,
after the randomised count.

## Question types across a quiz

Every self-check quiz needs at least one type 3, 7 or 8 question. Point the
author at the matching prototype in the prototypes directory,
`reference/prototypes/`. For mixed
exercises this is a strong preference rather than a requirement.
