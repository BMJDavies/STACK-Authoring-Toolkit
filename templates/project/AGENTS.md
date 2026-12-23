# Project instructions

<!-- Template from the kit (templates/project/AGENTS.md). Onboarding copies it
to project/AGENTS.md and replaces every <...> with a value. The kit's own
AGENTS.md reads this file at the start of every session, so keep it to facts
about this project: generic rules belong in the kit. -->

Authoritative for this project: where this file disagrees with the kit's
generic rules or with the user's extensions, this file wins.

## What this project is

<One or two sentences: what is being built.> The students, the scope and
standard background are in `project/course.md`.

## Pipelines

Pipelines: <the pipelines this project uses, default first>
Options: <none, or e.g. "textbook: output xml, preview api; bank-improve: user-review per-unit">

The first named is the default for a bare `/run`. `pipelines/README.md` in the
kit describes them and their options.

## Where the questions come from

Questions are adapted from <source material> in `project/sources/`. <Or, with
no source: original, written from briefs; or the questions of an existing bank,
which keep their own provenance.>

Locale: <where the students are; currency, names, places and units to use>.

Citation for each question's provenance note (its `questiondescription`
field), used verbatim: `<author, title, edition, publisher, year>`

STACK version stamp for each question's `stackversion` field:
`<STACK version number>`. Update it whenever this Moodle's STACK is upgraded,
and then run `tools/update-stack-sources.sh` and `tools/check-workarounds.sh`.

## Moodle

Site: <url>. Live course key: `<key>` (in `project/project.conf`).

## Working preferences

<how much explanation, whether plans need approval, who commits>
