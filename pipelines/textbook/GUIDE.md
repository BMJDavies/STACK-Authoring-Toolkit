# The textbook pipeline: a guide

**Audience: you, and your assistant. The steps it follows are in
`pipelines/textbook/pipeline.md`; this is the same pipeline from your side.
What applies to every pipeline is in `docs/WORKFLOW.md`.**

---

## The shape of it

```
  you                planner            author             reviewer
   |                    |                  |                   |
   +-- section spec --->|                  |                   |
   |              plan document            |                   |
   |                    +----------------->|                   |
   |                              validated XML                |
   |                                       +------------------>|
   |                                                    checks, fixes,
   |                                                    approves
   |<------------- report; then the pipeline publishes ----------+
```

The roles and why the work is split between them: `README.md`, "How the
roles work together". By default each section is published to its quiz; with
the option `output: xml`, you get the approved files to import yourself
(`pipeline.md`, "Options").

You run it a unit at a time: `/run section Ch5 B`, `/run chapter Ch4`, or `/run
textbook enrich Ch5B`, and `/status` says where a unit stands.
`/develop-section` and `/develop-chapter` are aliases for the first two. If your
assistant has no slash commands, ask in words: "develop Ch5 Section B". The
`enrich` unit, a later quality pass, is described in `docs/WORKFLOW.md`,
"Enrichment".

---

## Your first section

Start small. One section, five or six questions.

```
/run section Ch1 A
```

It asks for what it needs (source, page range, output filename, target quiz),
then runs the three agents. Most of the time goes on validation.

You will be asked to approve the plan. Read it properly, this once. It is the
cheapest place to catch a misunderstanding: fixing "you have misread what this
section is teaching" costs thirty seconds at the plan stage and half a day after
thirty questions are live.

Things worth checking in a plan:

- Is every source item accounted for? Count them.
- Are at least a third of the questions randomised?
- For each question, does the "common error to diagnose" describe something a
  real student would actually do?
- Do the question types make sense, or has everything become multiple choice
  because that is easiest?

---

## A whole chapter

```
/run chapter Ch4 Further Equations
```

Same pipeline, run section by section, with one approval gate at the chapter
plan and then a straight run to first draft. Editorial flags get batched into a
single list at the end rather than interrupting you a dozen times.

If you want it to run without even the plan gate, say "run unattended".

This is the mode to use once you trust the setup. A chapter runs mostly
unattended.
