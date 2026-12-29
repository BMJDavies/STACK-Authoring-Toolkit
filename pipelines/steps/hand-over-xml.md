# Step: hand over a file

Coordinator. In: the approved file, the role's report. Out: a report to the
user.

- The file's full path, and in two or three sentences what it holds: what
  the questions ask, what is randomised and which mistakes get feedback.
- How to use it in any Moodle with STACK: in the course's question bank,
  Import, format "Moodle XML format", choose the file. Then open each
  question's "STACK question dashboard" (from its preview) and run the
  question tests there, or the bank's "STACK question tests" page for many:
  they check the questions on the user's own site. The STACK there must be
  4.13.0 or later, or the route-style test notes fail.
- Which STACK version the checks ran on, and that variants may differ on a
  site running another: the dashboard's tests will show it.
- What the run's gate did not cover (`pipelines/README.md`, "The gate"), in
  plain words.
- The `[[todo]]` blocks the role left in the question descriptions: each
  one, and what it asks. After import, STACK lists them on its todo page,
  `<moodle>/question/type/stack/adminui/todo.php`. Say separately which
  STACK workarounds the file carries: those blocks stay.
