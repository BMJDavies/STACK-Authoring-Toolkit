---
description: Run one unit of this project's pipeline, e.g. "/run section Ch5 B" or "/run chapter Ch4". Arguments: [pipeline] <unit> <unit arguments>.
argument-hint: "[pipeline] <unit> <arguments>"
---

Run one unit of a pipeline. `pipelines/README.md` describes the format.

1. **Which pipeline.** Read the `Pipelines:` line in `project/AGENTS.md`. If
   the first word of `$ARGUMENTS` is one of the pipelines named there, or
   `textbook`, use it and drop it from the arguments. Otherwise use the one
   marked default, else the first named. With no such line, use `textbook`.
2. **Find its folder**, first match wins: `project/pipelines/<name>/`,
   `extensions/pipelines/<name>/`, `pipelines/<name>/`. If it is not the
   kit's own, say which you are running. If it has no `pipeline.md`, or its
   header says `extends:`, read the pipeline it adds to first
   (`pipelines/README.md`, "Adapting a part"). Each role a step
   dispatches is its core with the pipeline's notes ("A role at dispatch").
3. **Check it.** Read the header. Take the option settings for this pipeline
   from the `Options:` line in `project/AGENTS.md`, and the header's defaults
   for the rest. Report any error or warning from "Checks a pipeline
   must pass" in `pipelines/README.md`; do not run on an error.
4. **Which unit.** The next word of the arguments names a unit in the header's
   `units`. If it does not, or none is given, match the user's words against
   the units ("develop Ch5 Section B" is a section); if still unclear, list
   the units with their arguments and ask.
5. **Select by option.** Leave out every step whose heading is tagged with
   an option value this run does not have, and name to each role only the
   option notes its values select (`pipelines/README.md`, "Options").
6. **Run it.** Follow the file's shared sections and its `## Unit: <unit>`
   section, with the rest of the arguments wherever it says `$ARGUMENTS`. The
   kit's `AGENTS.md` still applies, including "Before anything else".
