---
name: stack-upstream
description: Workarounds for STACK defects, and suggesting changes to STACK itself. Read when a question needs code that avoids a STACK defect or missing feature, when the same hand-written code recurs between questions, when STACK's documentation or an error message misled you, before relying on a STACK feature newer than the version the project targets, and when running tools/check-workarounds.sh.
---

# STACK workarounds and upstream suggestions

A workaround is question code that avoids a defect, or a missing feature, in
STACK (core or contrib), and that should be removed once STACK is fixed. The
facts about each defect belong to STACK, not the kit: they are in STACK's
change log. Maxima behaviour that STACK cannot change, naming rules and
forbidwords are ordinary style rules, not workarounds.

STACK expects its users' assistants to suggest changes to it, and so does the
kit: every role does this ("Suggesting changes to STACK", below).

## STACK's change log

STACK's change log for agents records each significant change in STACK, with
the version that brought it, and each known defect, with its workaround (the
format is in its `about` field). Read it before writing a workaround, and
before relying on a feature newer than the STACK the project targets.

If `STACK_CHANGELOG` in `project/project.conf` names a copy, read that one.
Otherwise read `dev` first, which lists the changes made since the installed
release, then `master`:

    curl -fsSL https://raw.githubusercontent.com/maths/moodle-qtype_stack/dev/agents/changelog.json
    curl -fsSL https://raw.githubusercontent.com/maths/moodle-qtype_stack/master/agents/changelog.json

The check is that what is returned is JSON with a `changes` list. If both
fail, tell the user, and write no workaround without a drafted entry.
`tools/check-workarounds.sh` reads the same copy.

An entry's `version` is the first release with the change, `"master"` or
`"dev"` while it is on that branch but not yet released, or empty while it is
not fixed. The change is present when the `$plugin->version` of the STACK the
project targets, in `project/sources/stack-target/version.php` (made by
`tools/update-stack-sources.sh`), is at least the entry's.

## Marking a workaround

STACK's essentials file gives the rule ("Leave notes for a human in todo
blocks"): a todo block tagged `stack-workaround` and the defect's tag, and a
`/* <tag> */` comment on each line of the workaround in the question
variables, feedback variables or PRT. The tag is `iss<n>` for GitHub issue
`<n>`, or the defect's change-log id while there is no issue; both find the
same entry, so a tag need not be renamed when the issue is raised. The kit
adds:

- **An entry first.** Use only a workaround whose defect has an entry in the
  change log, and prefer the workaround it gives. For a new defect, draft an
  upstream suggestion (below), including the entry: `version` is `""`, or
  `"dev"` or `"master"` if STACK already fixes it on that branch (name the
  commit in the description). Until the user adds the entry to STACK,
  `tools/check-workarounds.sh` reports the tag as having no entry.
- **The block names the versions and what to restore.** The change log
  describes the defect; only the question knows its own code:

      [[todo tags="stack-workaround, iss<n>"]][[escape]]Workaround for STACK
      issue #<n>: <the defect, in a few words>. This question targets STACK
      <its stackversion>; the fix is in <the entry's version, or "no release
      yet">. Once the targeted STACK includes the fix, replace <the workaround
      code, and where it is> with <the plain code>, and
      re-validate.[[/escape]][[/todo]]

- **Not review notes.** The blocks stay while the workaround is needed, and a
  section is finished with them in place. STACK's todo page lists them under
  `stack-workaround`. To count only the review notes in a file:
  `grep -o '\[\[todo[^]]*' <file> | grep -vc stack-workaround`.
- **Widespread workarounds: a style rule, no blocks.** Where a workaround is
  in dozens of questions and is harmless to keep, the user may decide to make
  it a style rule instead, in the kit's or the project's style guide. The rule
  names the tag, so the checker finds it, and the questions carry no block or
  comment. Only on the user's decision.
- **The kit's own tools** carry the tag in a comment at the code, like a
  question.

## Contributed libraries

`stack_include_contrib` fetches the library from STACK's `master` when the
question is compiled, so a fix whose `version` is `"master"` reaches such a
question once it is compiled again (saved, or the cache cleared).
`contribl://` reads the installed copy and needs the release.

## Removal

Run `tools/check-workarounds.sh` whenever the project's target STACK changes
(after `tools/update-stack-sources.sh` moves `project/sources/stack-target`)
and when asked (moodle-operations skill, "Questions with `[[todo]]` blocks").
It reports an entry READY TO REMOVE when its `version` is a release number and
the targeted STACK is at least that version. Then, in each question listed,
restore the plain code, delete the block and the comments, run
`tools/test-question.sh`, and ask before re-publishing; drop or relax a style
rule that names the tag.

## Suggesting changes to STACK

Look for changes STACK itself should make, whenever:

- a question needs a workaround for a defect or a missing feature in STACK;
- the same hand-written code appears in two or three questions, or you write
  a function any question on the topic would need (a validator, a property
  test, a random generator): propose it as a library function;
- STACK's documentation or an error message misled you.

STACK's `agents/stack_upstream.md` says how: check the change log, the code on
`dev` and the existing issues first, reproduce the problem in isolation, then
draft an issue ready to paste, with a proposed test and a change-log entry.
Read it verbatim:

    tools/stack-guide.sh stack_upstream.md

If it exits non-zero, tell the user and follow this section alone.

Write each draft to `project/stack-upstream/<id>.md`, named by its change-log
id, starting with its state (drafted, raised as #<n>, fixed on <branch or
commit>, released in <version>).

**When the change has been made in STACK, rename the draft to
`<id>_fixed.md`**, so that a list of the folder shows which drafts still need
attention. Made means committed on any branch, even one not yet merged into
`dev` or `master`: a raised issue, or a fix not yet committed, is not enough.
In the same step:

- update the state line with the branch, commit or pull request;
- change the draft's name wherever the project's current files give it (search
  for `<id>.md`). Leave logs and finished plans alone: a reader who finds no
  `<id>.md` should look for `<id>_fixed.md`, and so should you before you
  draft anything new.

Only the file name changes: the change-log id, and the tag in questions, stay
as they are. `_fixed` does not mean that a workaround can go: that needs a
release, and `tools/check-workarounds.sh` decides it ("Removal", above). If
the fix is abandoned or turns out to be incomplete, rename the draft back.

List the drafts in your hand-off under "Upstream suggestions", or say "none".
This is separate from "Frictions": look for these. Never post to GitHub. If
the user agrees, the assistant may prepare a branch in the user's STACK clone
with the fix, its tests and the change-log entry; the user commits, pushes and
opens the pull request.

## For the kit's maintainer

These are the only places the URLs of `changelog.json` appear, apart from the
default in `tools/check-workarounds.sh`. `tools/stack-guide.sh` reads only
Markdown files, so the change log is fetched here directly.
