---
description: Report where the current unit of work is, from the progress log and the files on disk. Arguments: optional unit id (e.g. "Ch5B").
argument-hint: "[unit id]"
---

Report, without changing anything, where the work is. Do not dispatch a role,
run validation or touch Moodle.

1. Read the last 40 or so lines of `project/content/progress.log` (or the
   project folder's, under `STACK_PROJECT`). Each line carries a unit id in
   brackets, such as `[Ch5B]`. If `$ARGUMENTS` names one, keep to it;
   otherwise take the most recent, and mention any others still in flight.
2. For that unit, check what is on disk, in the lifecycle every pipeline
   keeps (`pipelines/README.md`, "Where a unit's files go"): its spec,
   `project/content/plans/<unit-id>.md`, which names its files; their drafts
   under `project/content/drafts/` and approved copies under
   `project/content/approved/`; its reports in `project/feedback/`, named from
   the unit id. Count any `[[todo` blocks left in the approved files.
3. Say in a few lines: the unit, the step it reached (the last log line and
   its time), what exists on disk, and what comes next: the first step of the
   unit in its pipeline whose output is not yet on disk. If the log says a
   role was dispatched but nothing has come back for a long time, say so;
   the files on disk may show that it finished anyway.

If there is no progress log, say so and report from the files alone.
