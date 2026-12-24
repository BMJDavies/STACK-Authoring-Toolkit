# Content rules and style guide

**Audience: the assistant. This is authoritative for content conventions. It belongs to the kit: put rules for one project in `project/style-guide.md`,
and your own habits across projects in `extensions/`.**

The kit's content conventions, for every project; a project's
`project/style-guide.md` adds to them or overrides them. Agents read
this before writing or reviewing anything. Implementation patterns (XML
skeletons, PRT wiring, JSXGraph templates) live in the skill packages under
`.claude/skills/`; this file is about what standards the content must meet.

This file builds on STACK's own essentials file, the technical requirements for
any STACK question. Read it first, verbatim, fetched exactly as the kit's
`AGENTS.md` says ("Content rules"), not with a tool that summarises the page.
If it cannot be read, stop and tell the user: never work without it. Where the
two disagree, this file wins.

Almost every rule below was written after something went wrong. Where the reason
is not obvious, it is stated. Treat the "why" as part of the rule: if you
understand why, you will spot the next variant of the same problem.

> **Freeze this file while a book or module is in production.** Changing
> conventions mid-run makes author and reviewer behaviour drift between
> sections. Put new rules discovered during a run into `project/feedback/lessons-learned.md`
> and migrate them in at the next natural boundary.

---

## Quiz settings

- Question behaviour: `immediatefeedback`.
- Attempts allowed: unlimited (this is formative material).
- Correct answer display: hidden (`reviewrightanswer=0`).
- One quiz per section. Split later if a quiz gets very long. `push-live.sh`
  refuses to publish into a quiz that holds questions the file does not, so
  two sections cannot share a quiz.
- Group related descriptions and questions on the same page. Be mindful of
  mobile: do not make pages enormous. Never put a single item alone on a page.
  Merge consecutive descriptions, and attach a trailing summary to the previous
  page.
- Full defaults and `quiz-admin.php` usage: `quiz-settings` skill.

---

## Question requirements

- Everything must be automatically graded. No essay questions.
- Every STACK question must have:
  - Randomised numbers unless that is impossible or silly (see Randomisation).
  - A worked solution in `<generalfeedback>`, unless the question is trivial.
  - Question tests, as STACK's essentials file ("Test every question") and
    "Question tests" below require.
  - Number of random variants, and `<deployedseed>` selection, must follow the
    Deployed seeds policy below.
- Figure-only and worked-example slots use "skinny STACK", not
  `type="description"`. A skinny STACK question is `type="stack"` with no
  `<input>`, no `<prt>` and no `<qtest>`: just the question text (which may
  include `[[jsxgraph]]`), general feedback, and the standard boilerplate.
  Why: `[[jsxgraph]]` only renders when STACK's CASText filter runs, and that
  only happens inside `type="stack"`. A description shows the `[[jsxgraph]]`
  block as literal text on the page. Skinny STACK triggers a "missing tests or
  variants" warning on the authoring dashboard, which students never see. That
  is an accepted cost. Skeleton in the `jsxgraph` skill.
- Interactive figures use JSXGraph only, for consistency and maintenance.
- If the source has a figure for a question (a labelled rectangle, a sign
  diagram, a graph), the question needs a JSXGraph equivalent. A text
  description of a picture is not a substitute for the picture.
- Never silently skip a source question. If one seems unadaptable, find a
  creative STACK format or escalate to a human. Silent skipping is how content
  gaps get shipped.

### Stamp the target STACK version

STACK's essentials file gives the rule and why it matters. In this kit the
value is the STACK version stamp in `project/AGENTS.md`. Never copy it from a
template, the showcase or an older question.

When STACK is upgraded, update `project/AGENTS.md`, then re-stamp a file the next
time you touch it.

### Record where each question comes from

Every STACK question states its provenance in `<questiondescription>`.
Students never see this field. Write it as plain text. The field is evaluated
as CASText, so no `{@...@}` and no `[[...]]`, apart from the review notes in
the next subsection. Use exactly one of these four forms:

- **Direct adaptation.** The same task as a source item, possibly randomised,
  reworded, or split into parts:
  `This question is directly adapted from Exercise 8 in Section 4.2 of <citation>.`
- **Substantial adaptation.** The source item's task has changed in kind, for
  example a proof turned into a Parsons problem or a computational scaffold:
  `This question is adapted from Exercise 17 in Section 4.2 of <citation>: <one clause saying how it was changed>.`
- **From the text.** It tests a definition, result or example in the section's
  text rather than an exercise:
  `This question is based on <Example 4.5 / the definition of the derivative> in Section 4.2 of <citation>.`
- **Original.** Proposed by the planner, with no source item:
  `This question is original to this project and does not come from <citation>.`

`<citation>` is the project's fixed citation string, given in `project/AGENTS.md`.
In kit reference material (the showcase and prototypes), write "original to
this kit" instead.

A question built from several source items names them all, using the strongest
form that applies (direct, then substantial, then text). Cite the book's
**published** numbering, never position in the source file: commented-out or
omitted items shift the file's order. Skinny STACK questions carry a note too.
`type="description"` items have no such field.

Why: authors and reviewers need to see at a glance which questions are the
book's and which are ours, both to check fidelity to the source and for rights.
The fixed wording makes them searchable: `grep "directly adapted"` lists every
direct adaptation.

### Notes for the human: `[[todo]]` blocks

A decision that needs the user goes into the question as well as into the
agent's report, as a STACK `[[todo]]` block. STACK lists every question with
one at `<moodle>/question/type/stack/adminui/todo.php`, grouped by tag, so the
user gets a working list inside Moodle. `docs/WORKFLOW.md` ("Your to-do list in
Moodle") is the user's side of this.

- **Where:** at the end of `<questiondescription>`, after the provenance
  sentence, never in the question text, the feedback or a PRT. Students never
  see the question description.
- **Tags:** `tags="<raised-by>, <section-id>"`. The first tag is `kit-review`
  for the reviewer and `kit-enrich` for the enricher; the second is the section
  id, for example `Ch2B`.
- **Visual checks get their own blocks.** Anything a human must look at in the
  browser once the question is live (a figure, a wide grid or table, a long
  radio, a drag area) goes in a block tagged `visual-check, <section-id>`, one
  block per thing to look at, saying what to check:
  `[[todo tags="visual-check, Ch2B"]][[escape]]Visual check: the 4x4 matrix grids display cleanly.[[/escape]][[/todo]]`.
  The user finds them all together on the todo page, and the block is removed
  when the user reports the check done.
- **Layout:** one blank line before and after each block in the XML source,
  so each block stands on its own lines and is easy to find:

      <questiondescription format="html"><text><![CDATA[This question is … (Springer, 2024).

      [[todo tags="kit-review, Ch2B"]][[escape]]…[[/escape]][[/todo]]

      [[todo tags="visual-check, Ch2B"]][[escape]]Visual check: …[[/escape]][[/todo]]

      ]]></text></questiondescription>

- **One block per issue.** Each says where the issue is (question part, PRT
  node, test case, sentence of the worked solution), what is wrong or
  undecided, and the proposed action. Make it short enough to read in the edit
  form.
- **Valid CASText.** The block's content is evaluated. Wrap anything that
  quotes code, `{@...@}`, `[[...]]` or a backslash in `[[escape]]`:
  `[[todo tags="kit-review, Ch2B"]][[escape]]prt2 node 1 tests ans3 against {0} …[[/escape]][[/todo]]`.
  Remember that `{@ex@}` keeps its braces when reading code you quote.
- **Only for a human decision:** an editorial or pedagogic choice, a source
  ambiguity, a defect flagged but not fixed. Anything the agent can and should
  fix itself is fixed, not noted.
- **Keep the list in step with the report.** Every "for your review" item that
  belongs to a question has a block, and every block appears in the report.
  Items about a whole quiz or section, with no single question, stay in the
  report only.
- **Removing.** A block is deleted when it is resolved: by the user in Moodle
  (then the edits are pulled back into `project/content/approved/`), or by the
  agent when the user answers in the conversation. A resolved block is never
  left in place.
- **Blocks the kit did not write.** STACK's bulk tester can add its own blocks,
  with tags beginning `bulktest-`. Each reports a defect, so the agent fixes
  it and removes the block (moodle-operations skill, "Questions with
  `[[todo]]` blocks"). Never begin a kit tag with `bulktest`.

Approved files may carry open blocks. They do not affect students, and the
question can be published while the user decides. List them with
`grep -l '\[\[todo' project/content/approved/*.xml`.

### Workarounds for STACK defects

Code that avoids a defect, or a missing feature, in STACK is a workaround.
Use one only when the defect has an entry in STACK's change log, or a drafted
one in `project/stack-upstream/`. Mark it as STACK's essentials file says: a
`stack-workaround` todo block naming what to restore, and a `/* <tag> */`
comment at each line of the code. These blocks are not review notes; they
stay until STACK is fixed. Every role also suggests changes STACK itself
should make: a defect worked around, code repeated between questions, or
documentation that misled. The details are in the stack-upstream skill.

---

## Content formatting

- Work in HTML (`<p>`, `<ol>`, `<div>`), not the rich-text editor.
- If you are using JSXGraph you must set the plain text editor as your default
  in Moodle's Editor Preferences, or the editor will mangle the code.

### CSS classes

The bundled Moodle theme (`moodle-theme/textbook/`) styles these. If you rename
the prefix, rename it here, in the theme SCSS, and in the reference XML together.

| Element | Class | Notes |
|---------|-------|-------|
| Key point box | `<div class="tb-keypoint">` | No numbers. "Key Point", not "Key Point 1". |
| Example heading | `<h4 class="tb-example">Example</h4>` | Separated by `<hr>`. No numbers. |
| Solution heading | `<h4 class="tb-solution">Solution</h4>` | |
| Parts list | `<ol class="tb-parts">` or `tb-parts-inline` | |
| Exercise heading | `<p class="tb-exercise">Exercise</p>` | |
| Table | `<table class="tb-table">` | For tables containing inputs. Otherwise use Maxima's `table`. |

---

## Typography and display

- Fractions: `\dfrac{}{}` (displaystyle). Never `\tfrac`, which renders too
  small to read. For Maxima output: `\displaystyle{@a1@}`.
- Units: `\(\theta = 1\,\mathrm{radian}\)`. Thin space before an upright unit.
- Vectors: `\vec{AB}` for point-to-point, bold otherwise.
- Derivatives and integrals: Roman d (`\mathrm{d}`), small space before dx
  (`\,\mathrm{d}x`).
- Multiplication sign: `<multiplicationsign>none</multiplicationsign>`. Never
  `dot` or `cross`. Dots produce ugly output like `3 · x² + 5 · x`.
- Square root symbol: `<sqrtsign>1</sqrtsign>`.

### Sign handling in displayed expressions

CAS output like `x² + -5` or `0x` is mathematically correct and reads terribly.
When displaying randomised expressions:

- Suppress zero-coefficient terms entirely.
- Display negative constants as subtraction: `x² - 5`, not `x² + -5`.
- **Never insert a negative-capable variable into a LaTeX template.** Writing
  `\(x^2 + {@b@}x + {@c@}\)` gives you `x² + -3x` whenever `b` is negative.
  Instead define a display expression in `questionvariables`, for example
  `disp_q: x^2 + b*x + c;`, and interpolate `\({@disp_q@}\)`. Maxima renders the
  signs properly. This applies everywhere: question text, feedback, general
  feedback, worked solutions.
- **Never put a randomised coefficient directly before a symbol**, as in
  `{@k@}x`, `{@k@}\,v_1` or `{@k@}e_1`. On the seeds where `k` is 0, 1 or −1
  this prints "0 v₁", "1 e₁" or "(−1) v₂". Interpolate the product instead,
  `{@k*x@}` or `{@b1*v1+b2*v2@}`, with the symbol added to `ordergreat` so the
  terms stay in order, or name the scalar in the prose ("where \(k = {@k@}\)").
- **Fix the display, not the randomisation.** Do not restrict a coefficient
  to positive values, or keep it away from 1, only so that a literal `+` or
  `-` before it reads correctly: write the whole expression in the CAS
  instead, and `ordergreat` keeps the order (STACK's essentials file, "Order
  of terms").
- **Turning simplification off does not fix this.** With `simp:false` a sum
  keeps the order written, but a coefficient 1 or 0 prints as \(1x\) or
  \(0x\). Use `simp:false` to show working (essentials, "Showing expressions
  unsimplified"), and read its warnings there: inside `{@...@}`,
  `ev(..., simp)` simplifies the whole expression, and `is(1+1=2)` is
  `false`.
- **Look at the rendered result.** `tools/stack-maxima.sh` runs no CASText,
  so it cannot show a display. `tools/render-sweep.sh` renders every seed and
  flags these faults; before a file exists, a planner can render a scratch
  question through the validation service's `/render` route (STACK's
  `agents/stack_api.md`).
- **`\\` before `{@...@}`, and the braces of `{@ex@}`:** STACK's essentials
  file, "Write the text fields in CASText". Neither `test-question.sh` nor
  `render-check` catches a lost backslash, so only rendering the seeds and
  looking at the result will find it. Do not flag `\frac{@a@}{@b@}` as missing
  braces.

### Currency: always use a rounded display variable

Never display a currency amount straight from a value built with `1+p/100` or
any other rational. It stays an exact rational and renders as a vulgar fraction:
`\frac{5832}{5}` instead of `1166.40`, or an enormous compound-interest
fraction. Define a display variable, `bal_d: float(round(bal*100)/100);`, and
interpolate that in the stem, the feedback and the question note. Keep the exact
value for grading only.

Neither the tests nor the render check catches this. It needs a human or a
Maxima check.

### XML and entity rules

STACK's essentials file gives the structure of a question's XML and the
escaping rules. This kit differs from STACK's minimal form as follows.

- **Write every element.** Copy a question from `reference/showcase.xml`, which
  writes every element as a Moodle export does, rather than relying on STACK's
  defaults. Why: STACK fills omitted options from the site's settings, which
  differ between sites, so explicit values keep a question the same everywhere.
- **The kit's values are style, not STACK's defaults.** In particular
  `<multiplicationsign>none</multiplicationsign>` (STACK: `dot`),
  `<mustverify>0</mustverify>` and usually `<showvalidation>0</showvalidation>`
  (STACK: `1` and `1`), a `<boxsize>` sized to the answer (STACK: `15`), and
  `format="moodle_auto_format"` on most question notes (STACK: `html`). Take
  them from the showcase and the rules in this file, not from STACK's defaults.
- **No named HTML entities anywhere**, even inside CDATA, where STACK would
  allow them. Write `≥`, `≤`, `≠` directly, or a numeric entity (`&#8805;`).
- **Write `\lt` and `\gt` inside mathematics, never a bare `<`.** In
  `\(b_2<b_3\)` the browser reads `<b_3` as the start of an HTML tag and
  swallows the text up to the next `>`, so the mathematics breaks while
  the tests still pass. A `<` followed by a space or a digit happens to
  survive, but write `\lt` everywhere for one rule. This covers every CASText
  field, PRT feedback and Parsons step strings included; a `<` inside
  `{@...@}` or `{#...#}` is Maxima's and is fine. `tools/render-sweep.sh` flags
  a bare `<` before a letter, `/`, `!` or `?` in the mathematics of every
  CASText field, though not yet in step strings built in the question variables.

---

## Three jobs: validation, assessment, feedback

A STACK question does three different jobs on every response, in this order,
in different places. Most marking defects come from doing a job in the wrong
place, or from treating two jobs as one. STACK's own account is in
`doc/en/Authoring/Feedback.md` ("Validation", and the outcomes of a potential
response tree) and `doc/en/Authoring/Potential_response_trees.md`.

| Job | The question it answers | Where it lives | Who decides | How it is tested |
|---|---|---|---|---|
| **Validation** | Is this entry an answer of the expected kind? | The input: its type, options (`forbidfloat`, `checkvars`, `forbidwords`, …) and a validator; `mustverify` and `showvalidation` | STACK's rules and the author, from the plan | A test whose input is invalid, expecting `NULL` |
| **Assessment** (summative) | How much credit does a valid answer earn? | The PRT's scores, and the penalty | The project's credit policy (below) | Expected scores in the tests |
| **Feedback** (formative) | What does the student need to read to improve? | The PRT's branch feedback, answer-test feedback (unless quiet), the generic feedback | The author, within the project's policy | Routes in the tests, and reading the rendered feedback |

The PRT has a fourth outcome, the **answer note**: the teacher's record of the
route, used for reporting on a cohort (STACK calls this function evaluative).
Write notes that a teacher reading a report would understand; tests use them as
routes too. The general feedback (worked solution) is the same for every
student, so it is not feedback on the student's work in this sense.

Rules that follow:

- **Validation before assessment.** Only a valid entry reaches a PRT, and an
  invalid one costs no penalty. So checks of form (the wrong type of object,
  letters where numbers are meant, a float where an exact value is meant, a
  size of matrix) typically belong to validation, with a message saying what to
  fix, unless form is the purpose of the question, in which case it belongs to
  assessment ("Form checks: when 'correct value' is not enough"). Otherwise a
  PRT that tests form marks a student wrong, with a penalty, for a slip of
  entry, and a missing validator lets a malformed entry reach the PRT and score.
- **Assessment and feedback are separate decisions,** even though one PRT node
  makes both. For each criterion and each named error, decide what the student
  reads when it fails, and, separately, what credit it earns. A node can give
  feedback and add nothing to the score.
- **Credit is the project's policy.** Teachers hold strong and differing views
  on partial credit. A project records its choices in the "Credit and feedback
  policy" section of `project/course.md`; a setting not chosen there takes the
  kit's default given in that section (a PRT scores 1 or 0, and diagnostic nodes
  are feedback-only). Never choose a setting for a project, and ask about a
  case no setting settles.
- **Feedback must not do assessment's job by giving the answer away,** to this
  part or a later one, unless the project's policy allows it.
- **In this kit, "testing" a question** (running `tools/test-question.sh` or
  `tools/api-check.sh`) is a different thing from STACK's **validation** of an
  input. Keep the words apart.

---

## Inputs

STACK's essentials file, "Choose and configure inputs", gives the general rules:
validity before correctness, each placeholder once, `<div>` not `<p>` around an
input line, `numerical` for a single number, `checkvars` and validators,
`consolidatesubscripts`, forbidden words and syntax hints. This kit adds:

- `mustverify`: `0` on all inputs.
- `showvalidation` depends on how complex the expected answer is:
  - `0` (hidden) for single integers, single numbers, dropdowns and multiple
    choice, even where the input type is algebraic.
  - `3` (compact) for polynomials, surds, fractions with variables, expressions
    with several terms.
  - `1` (full, with variable list) for genuinely tricky syntax such as surds or
    set notation, where the student needs to confirm how their typing parsed.
- `boxsize`: match the expected answer length. 4 for a single digit, 15 or more
  for a polynomial.
- Always leave a space between the LaTeX and the input: `\(x =\) [[input:ans1]]`.
- A single number: `numerical` with `forbidfloat` 1, `requirelowestterms` 0 and
  no extra options.
- A matrix of numbers carries `validator:validate_numeric`, defined as in the
  essentials file. Because `mustverify` is 0, on STACK 4.14.0 and earlier its
  invalid-entry test must also fill in a non-matrix input, or it fails as
  "Empty question tests are not permitted!".
- Prefer `checkvars:1` where the allowed variables are those of the teacher's
  answer; otherwise write a variable-set validator, for example
  `validate_xc(ex) := if every(lambda([v], member(v, [x, c1, c2])), listofvars(ex)) then "" else "Use only the variables x, c1, c2.";`
  Where a question's variable set depends on the seed, the validator can read
  it from a question variable.
- Every `algebraic` input whose expected answer uses atoms such as `c1`, `a2`
  carries `consolidatesubscripts`, after any validator:
  `<options>validator:validate_xc, consolidatesubscripts</options>`. Each such
  question carries one test entering the answer with underscores (for example
  `subst([c1=c_1,c2=c_2], ta1)`) and expecting full marks.
- Where bespoke validators recur across questions, suggest adding them to
  STACK.
- Tooling caveat: `render-check` reads the database, not the file on disk.
  After editing XML, re-import before re-running it, or you are checking the
  old version.

### Forbidden words (`forbidwords`)

The rule is in STACK's essentials file. The usual list:

| Question asks for | Forbid |
|-------------------|--------|
| Derivative, "differentiate" | `diff` |
| Indefinite or definite integral | `integrate`, `int` |
| Factorisation | `factor` |
| Expansion | `expand` |
| Solution of an equation | `solve` |
| Roots of a polynomial | `solve`, `allroots` |

### Syntax hints

The rule is in STACK's essentials file. In this kit, any input expecting `sqrt`,
`pi`, `inf` or other non-obvious notation has a generic hint (`a+sqrt(b)`, never
`-2+sqrt(5)`) with `syntaxattribute` 1, and any section that introduces new
input notation opens with a short description explaining how to type it
("Type `sqrt(5)` for √5").

---

## Dropdowns and multiple choice

- **Validity rule (mandatory).** Dropdowns and radio inputs are for
  classification, interpretation, or selection from a small fixed set of
  distinguishable categories ("real roots / no real roots / repeated root",
  "convergent / divergent"). They are not for routine procedures that have many
  valid written forms ("which of these is the translated equation"). A multiple
  choice question for a procedural skill tests pattern-matching against a list,
  not whether the student can do the procedure. Use a free-response algebraic
  input with a PRT instead.
- Use for: true/false, simple classification with two to four fixed options.
- Avoid for: anything needing randomised options, partial credit, or complex
  logic.
- **Radio versus dropdown, by option length.** If the options are full sentences
  (typical of "what do you notice" or "which rule applies" questions), author
  them as radio. In a `<select>`, long options are cramped and cannot be compared
  side by side. LaTeX does not render inside a dropdown either. Reserve dropdowns
  for short categorical tokens. Grading is identical.
- **Audit every distractor for accidental truth.** Check that each wrong option
  is actually false under the full net effect, not just superficially different.
  Invariance and "what do you notice" distractors are the usual trap: two
  different translations really can produce the same image, so a distractor
  saying "both move it up equally" is true, and a student who reasons correctly
  is marked wrong. Reword such options to target the genuine misconception.
  A general claim is not false enough if its only counterexample is a case the
  question excludes: "\(x/x=1\)" fails only at \(x=0\), so it is true for a
  question in which \(x\) is a length.
- **Pattern:** define the option list in question variables using
  `mcq_correct()` / `mcq_incorrect()`, then reference it with `[[input:ansN]]`.
  Never define options inline.
- **Option ordering:** natural logical order (numbers ascending, classifications
  in standard order). Never put the correct option first, or pattern-spotters
  will pick it without engaging. When several inputs share one option list (for
  example, justification dropdowns for the steps of a proof), do not order the
  list by step: the positions of the correct options must not climb with the
  steps, or the answers can be read off the pattern. Across a quiz, vary the
  position of the correct option; it must not sit in the same place in most
  questions. Yes/No and True/False dropdowns are the exception: keep Yes
  before No (True before False) on every row, even when the answer is Yes,
  and vary which rows of a table are Yes instead.
- **PRT `tans`:** use `first(mcq_correct(options))`, not `mcq_correct(options)`.
  The latter returns a single-element list, but the student's answer is a
  scalar, so `AlgEquiv(scalar, list)` fails with `ATAlgEquiv_SA_not_list`.
- **Test case inputs:** `first(mcq_correct(options))` for the correct case and
  `first(mcq_incorrect(options))` for the wrong case. Passing a raw option pair
  `[value, true]` makes input verification fail silently, leaving an empty score
  and answer note.
- **Option values must be static literal strings.** Never build an option value
  with `sconcat`, `string()`, interpolation, or a parametric expression like
  `a*x+b`. When the value is assembled by the CAS, STACK's matcher rejects the
  student's submission with "is not listed by the teacher as an option" and the
  question fails on most seeds. Keep the underlying value a plain literal token
  (`ruleA`, `manyone`). If you need parametric text, put it in the LaTeX display
  string shown over that literal value, never in the value itself. This surfaced in
  three independent sections in a single session before it was understood.

---

### Conclusion plus reason pairs: author the reason as radio

Where a question pairs a short conclusion input (over or underestimate,
increasing or decreasing) with a "because ..." reason, author the reason input as
radio from the start rather than converting it later. Reason options are full
sentences, so they fall under the option-length rule, and LaTeX does not render
inside a dropdown.

## PRTs and feedback

### Standard PRT feedback uses commonstring

Write `<prtcorrect>`, `<prtpartiallycorrect>` and `<prtincorrect>` with STACK's
`[[commonstring]]` defaults, as STACK's essentials file says ("Standard PRT
feedback") and as `reference/showcase.xml` does.

### Where the PRT feedback tag goes

- **One PRT:** put `[[feedback:prt1]]` in `<specificfeedback>`, and nowhere in
  the question text.
- **Several PRTs:** put each `[[feedback:prtN]]` inline, after the inputs for
  its part, and leave `<specificfeedback>` empty.
- Each tag appears exactly once (STACK's essentials file, "The feedback tag").
  The fast tester does not catch a repeat.
- Never put a feedback tag inside a hidden element, such as the
  `<div style="display:none;">` that holds a JSXGraph-bound input. Students
  would never see the feedback.

Why: Moodle's quiz settings control when specific feedback is shown (the
review options and the question behaviour). A tag in the question text bypasses
that control. A multi-part question needs each part's feedback next to the part
it is about, which only an inline tag can do.

### Parametric references everywhere

Anywhere a value depends on a randomised question variable, reference the
variable, not a number: `{@ta1@}`, `{@a@}` in CASText, and in test inputs as
STACK's essentials file says ("Test inputs").

Why: a literal that happens to match seed 1 silently breaks on every other seed.
In feedback it produces an incorrect worked solution on most seeds, and nothing
in the XML shows it.

Applies to `<testinput>`, `<truefeedback>`, `<falsefeedback>`,
`<generalfeedback>`, `<questionnote>`, and PRT `<tans>` / answer-test arguments.

Exception: genuinely non-randomised questions, or a variable that is a fixed
constant (`ta: 0` for "the derivative of a constant"). The audit script flags
these as false positives. Triage by checking whether the referenced variable
actually varies with the seed.

Tooling: `tools/audit-test-inputs.sh` flags hardcoded test inputs in randomised
questions. Run it before approving anything.

### Careful use of answertest-generated feedback

The rule is in STACK's essentials file, "Choose the answer test" ("Quiet"):
decide for each node whether the test's own feedback is meaningful, and set
`<quiet>1</quiet>` where it is not, typically when `<sans>` is built from
several inputs.

### False branch feedback is mandatory

Every false branch needs non-empty feedback: a hint towards the correct method,
not a worked solution. For example:

- "Try factorising by finding two numbers that multiply to give {@c@} and add to
  give {@b@}."
- "Check the sign of your coefficient. Completing the square gives \(-(b/2)^2\)."

Generic "Incorrect" is not acceptable, and neither is nothing.

Routing nodes are the exception. If a node's false branch continues to another
node (`<falsenextnode>` is not -1) that diagnoses the same thing, its false
feedback stays empty, because the node it routes to will supply the feedback.
A node that checks an independent condition (a different input, or a different
criterion of the same answer) gives its own feedback even when it routes on:
nowhere else can say what failed.

### General feedback must contain a worked solution

Every STACK question except trivial arithmetic needs a `<generalfeedback>` with
a full worked solution. **Write the verbal explanation first** (what method,
what to look for, why each step follows), then support it with the calculation.
If the feedback is equations with no connecting prose, it needs rewriting.
Full sentences, full stops.

Why: a student who got it wrong should be able to learn the method from the
feedback alone, not just check an answer.

### Name the concept in the prose

The verbal explanation should name the topic's key concept or theorem, not
describe steps generically. Build a table of prose anchors for your own topics
and keep it here. It is the fastest way to stop feedback drifting into "first do
this, then do that". Examples of the form:

| Topic | Prose anchor |
|-------|--------------|
| Quadratics | "Completing the square rewrites x² + bx as (x + b/2)² − (b/2)²." |
| Polynomials | "By the factor theorem, (x − a) is a factor of f(x) if and only if f(a) = 0." |
| Integration | "Integration reverses differentiation. The constant of integration is needed because differentiation loses any constant." |

Prose goes before or alongside the equations, not after them as an afterthought.

### Diagnostic coverage (mandatory for randomised questions)

Every scored PRT in a randomised question must include at least one diagnostic
node targeting a named common error, not just generic false feedback. A PRT with
no plausible misconception is exempt, but must carry a short code comment saying
so. This is built in by the author at first draft, not bolted on later.

### Diagnostic nodes for common errors

Where a question type has predictable errors, add one or two extra PRT nodes to
catch them. Structure: node 0 checks the correct answer, node 1 checks a
specific common error and gives tailored feedback, the final false branch gives a
generic hint.

Errors worth diagnosing, as a starting list:

| Question type | Common errors |
|---------------|---------------|
| Factorising quadratics | Right product wrong sum, right sum wrong product, sign error |
| Completing the square | Wrong sign on the constant, halved coefficient not squared |
| Simultaneous equations | Swapped x and y, subtracted instead of added |
| Differentiation | Forgot to reduce the power, coefficient error |
| Surds | Did not simplify, rationalised the wrong denominator |
| Inequalities | Did not flip the sign when dividing by a negative |
| Indefinite integration | Forgot +c, wrong power, coefficient error |
| Integration with a condition | Integrated correctly but did not substitute the point to find c |

Not every question needs one. A simple one-step calculation can get by with a
good hint on the false branch.

Three traps when adding a diagnostic:

1. **The diagnostic variable must live in `<questionvariables>`, not
   `<feedbackvariables>`.** Feedback variables are only evaluated when the PRT
   runs, so they are not in scope when STACK parses
   `<testinput><value>wrong_ans</value></testinput>`. Put it in feedback
   variables and the test input evaluates to the symbolic name, and the
   diagnostic test fails. Rule of thumb: if a variable is named in a qtest, it
   goes in question variables.
2. **Check for collisions with existing test cases.** A generic wrong-answer
   test using `ta+1` may now hit your new diagnostic by accident on some seed,
   if `ta+1` happens to equal your diagnostic target there. After adding a
   diagnostic, re-read every qtest in that question.
3. **Make the matched branch terminal.** Set the diagnostic's true-branch
   `nextnode` to -1. It is better pedagogy to stop once the misconception is
   identified. Then add the diagnostic to the route of every test that passes
   through it (see "Question tests" below). Inserting the node changes the route of the existing wrong-answer
   test too.

### The diagnostic must be reachable and distinct on every seed

STACK's essentials file ("Test inputs") requires every diagnostic to be
reachable on every deployed variant. In this kit, constrain the randomisation
so a misconception value can never equal the correct answer, and drive both
the node `<tans>` and the qtest `<value>` from the same question variable so
they cannot drift apart.

### Question tests

STACK's essentials file, "Test every question", gives the rules for tests:
which tests every question needs, how to build test inputs, and how STACK
matches the expected answer note against the full route through the PRT. This
kit follows it, and adds the following.

- **Scores follow the project's credit policy** ("Three jobs" above). With no
  policy, a PRT scores 1 or 0. `<expectedscore>` is the raw PRT score. Write
  scores and penalties with seven decimal places, as in `reference/showcase.xml`.
- **Full routes: the worked example.** In Showcase 3, prt1 checks the
  x-coordinate, then the y-coordinate, and both branches of the x node lead to
  the y node. "x right, y wrong" and "both wrong" both end at `prt1-2-F`; only
  `prt1-1-T | prt1-2-F` and `prt1-1-F | prt1-2-F` tell them apart, and each
  needs its own test.
- **The route comes from the plan**, never from the test tool's output. When a
  route test fails, the output shows `note=<actual trail> (exp <your route>)`.
  Decide which one is wrong (the test or the tree) before changing either.
- **Older questions** with single terminal notes: upgrade them to full routes
  when you next touch the question.
- **Integration exception to offsets.** When the teacher's answer contains
  `+c`, a wrong test uses `x^99`, not `ta+1`. The `+1` vanishes on
  differentiation, so `diff(ta+1, x)` still equals the integrand and the
  "forgot +c" diagnostic fires on what should be a completely wrong answer.
- **A derivation test: an example** of the essentials file's rule. Where
  `val2: k2^2*n` defines the displayed value and `ta2: k2*sqrt(n)` is the
  simplified form the student types, the correct test uses the derivation:

  ```xml
  <!-- BAD: tautological, never catches a val/ta inconsistency -->
  <testinput><name>ans2</name><value>ta2</value></testinput>

  <!-- GOOD: tests the derivation -->
  <testinput><name>ans2</name><value>sqrt(val2)/sqrt(n)</value></testinput>
  ```

  We found a live question where `val2` and `ta2` were inconsistent. The
  tautological test passed while students typing the correct answer were
  marked wrong.
- **Invalid-input tests:** one invalid entry, such as a symbol in a numerical
  input, with every other input correct. The PRT that reads it expects `NULL`
  (essentials file, "Expected answer note"); the others their normal route.

### Form checks: when "correct value" is not enough

STACK's essentials file, "Choose the answer test", explains why `AlgEquiv` is
form-blind and what a form test sees. This kit's recipes:

| Task wording | Recipe |
|---|---|
| "Expand", "write in the form ax^n + …", "simplify" | `AlgEquiv` value node plus an `EqualComAss` form node on the input itself. `EqualComAss` treats `-x^3/8` and `-1/8*x^3` as different forms; use `EqualComAssRules [oneMul]` if coefficients can be fractional. |
| "Factorise", "as a product of factors" | Swap the scoring node to `FacForm`, `testoptions x`. `FacForm` demands every common factor pulled out and rejects partial factorisations, so it cannot grade "linear × quadratic" hence-steps; those need a bespoke structural check. |
| Indefinite integral with +c | `Int`, `testoptions x`, `quiet 1` (essentials, "Integration"). |

Include a qtest that submits the unexpanded bracket and expects score 0.

Write the teacher's answer for a form node so that question-level
simplification leaves it in the required form, or compute it after a
`simp:false` line at the end of the question variables (essentials, "Showing
expressions unsimplified"). Avoid setting `questionsimplify` 0: then every
`rand` call, list index and computed value needs `ev(..., simp)`.

Form guards should test an inequality on structure, not an equality. A guard
like `degree(denom) == 1` silently rejects legitimate equivalent forms at the
boundary (`1+q/x` has denominator degree 0). Use `degree(denom) < 2`.

### Reject-qtests for "write in completed-square form"

Do not build the reject case by probing `ev(expand(ta),simp)`. On a seed where the
vertex sits at zero, `(x-0)^2+q` *is* `x^2+q`, so the expanded probe equals the
completed-square form, the form check correctly accepts it, and the reject test
fails for the wrong reason. Probe with a form that is value-equal but never in
completed-square form, such as the factored `(x-r1)(x-r2)` for distinct roots.

### Integration: use `Int`, and `tans` is the antiderivative

The rules are in STACK's essentials file, "Choose the answer test"
("Integration"). Prototype:
`reference/prototypes/integration_with_antidiff_prototype.xml`.

### Numerical answers: prefer tolerance over significant figures

Unless the significant-figure form is the skill being assessed, grade "to N
s.f." questions with `NumAbsolute` or `NumRelative` and a magnitude-appropriate
tolerance, not `NumSigFigs`. Reserve `NumSigFigs` for questions that assess the
form, and keep it on the correct-answer node only: use `NumRelative`
(tolerance around 0.05) on any diagnostic node.

Test values with trailing zeros: STACK's essentials file, "Choose the answer
test" ("Numbers").

### Sets

STACK's essentials file, "Choose the answer test" ("Sets", "Numbers"), covers
the input type and float-against-rational comparison. In particular, if a PRT
rounds with `round(x*10)/10` it returns exact rationals such as `989/10`, which
`Sets` treats as different from the float `98.9`: wrap the rounding in
`float(...)`.

### Never interpolate the graded answer into the stem

STACK's question review checklist (`agents/stack_question_review.md` in
STACK's repository, "Purpose and mathematical contract") covers this. Use a
neutral instruction ("Write down the value of …") rather than
"Show that … = {@ta1@}".

### Question names are immutable

`push-live.sh` matches questions to live quiz slots BY NAME. This is the kit's
rule, not Moodle's: Moodle never matches by name (STACK's essentials file,
"Update a question already in use"). Changing a `<name>`
during an edit pass breaks the match: the re-push refuses, because the quiz
still holds the old name and the file does not. Question names are admin-only
and never student-facing, so prose style rules do not apply to them. If a name
genuinely must change, remove the old one from the quiz with
`remove-from-quiz.php` first. That deletes its slot, so do it before students
have attempts on it.

### Page codes in question names

A quiz's page breaks live in Moodle, not in the XML, so the XML carries them in
the question names. Put `_P<NN>_` in every name, where `<NN>` is the plan's page
number (`E1_Ch1_A_P03_Exercise_A_Q2`). A letter may follow the digits
(`_P04b_`); it does not change the page.

- Every question in the file gets a code, descriptions included, or none does.
  `push-live.sh` uses the codes only when every slot in the live quiz has one,
  and otherwise falls back to grouping by count.
- A page's questions are consecutive in the file. Moodle adds slots in file
  order, so a `_P01_` after a `_P02_` starts a new page.
- `push-review.sh` follows the codes too, so the reviewer sees the planned
  pages.
- Choose the codes before the first publish: they are part of the name, and
  names are immutable.

`tools/audit-draft.py` checks both rules.

### Telling real failures from infrastructure flakes

Not every red result is a bug in your question. Two false-failure patterns are
worth recognising before you send an agent off to fix a phantom:

- **The fast API check false-fails some multiple choice items.** `api-check.sh`
  evaluates against its own seeds rather than the question's `<deployedseed>`
  values, so a multiple choice item whose qtest inputs use
  `first(mcq_correct(opts))` over algebraic option lists can report as failing on
  every seed but the first. Diagnosis rule: if the only failures are such items,
  and the pattern is "all inputs fail together on all-but-the-first seed", run
  `test-question.sh` on that one question before changing anything.
- **CAS timeouts leave an empty score.** Under concurrent load, a stack can
  intermittently return a blank `score=` / `note=` for a qtest. That is a
  timeout, not a grading defect. Tell them apart: a real defect fails the SAME
  test on EVERY seed with an actual wrong score; a flake leaves an EMPTY score on
  SCATTERED seeds while the identical test passes elsewhere. Confirm by isolating
  that question into a throwaway file and re-running.

---

## JSXGraph

- **Always use `[[jsxgraph]]` blocks, never raw `<script>` tags.** STACK strips
  `<script>` for security, so a raw script produces a blank figure.
- `[[jsxgraph]]` only renders inside `type="stack"` questions. For a figure-only
  slot use skinny STACK (see Question requirements).
- **Accessibility:** wrap every JSXGraph block in
  `<div role="img" aria-label="Description of figure">`.
- **Labels must not overlap curves.** Use `anchorX`, `anchorY` and `offset` to
  position them. For points near an intersection, use larger offsets.
- **Use `//` line comments, never `/* ... */` block comments** in JSXGraph
  JavaScript, and avoid Maxima-style `/* */` in CASText generally. STACK's
  CASText validator rejects question text containing `/* */` as "no longer
  supported". Moodle import still tolerates it, but it is on a deprecation path.

Embedding syntax, board sizing and templates: `jsxgraph` skill.

---

## Proof and "show that" questions

Three approaches from Bickerton and Sangwin (2022), and free-text working or
proof. All four involve editorial judgement, so flag them for a human before
implementing.

### Faded worked examples

A worked solution with algebraic blanks for the student to fill in. It must
**always** follow a full static worked example showing the complete method with
no blanks. The pedagogic premise is that the student has just seen how it is
done and now reproduces the key steps; without that scaffolding the blanks are
guesswork. Blanks should target meaningful steps (the substitution, the
simplification), not trivial intermediate values.

### Parsons problems (drag and drop proof)

**Zero-mark formative exercise.** Set `<defaultgrade>0</defaultgrade>`. Proof
steps often admit several valid orderings, and grading one ordering penalises
correct reasoning. Feedback shows one valid ordering with a note that others may
also be valid.

**No distractors unless the plan asks for them.** By default every step is used
in the proof. Where the plan names distractors (steps that belong in no correct
proof), each one targets a misconception the plan names, and the plan says why
it is there. `proof_assessment` reports a distractor in the student's proof as
a step to delete, so the marking needs no change; the prototype shows two.

Feedback tone: never "your proof is not quite right". Use "That was not the
order I was looking for, but other valid solutions may exist. Here is some
feedback based on the solution I was expecting:".

These rules are for the proof layout. The `[[parsons]]` block can also sort
items into categories (the grouping layout, `columns="n"`) or place them in a
grid; STACK's `agents/stack_parsons.md` gives the technical rules for all
three. The kit's classification prototype uses one dropdown per object
instead, which needs no drag and drop and gives feedback per object; either
is acceptable, and the plan says which.

### Reading comprehension (proof analysis)

Present a complete numbered proof, then ask questions about its structure:
which step does X, what justifies step Y, what would break if.

Each step a student justifies contains exactly one equality or inference, so it
has exactly one correct reason. Move any other equality into the connecting
prose between steps. A step that chains two equalities with different reasons
marks a defensible answer wrong.

### Free-text working and proofs

The student types working or a proof into a `freetext` input. STACK's
`agents/stack_free_text.md` gives four patterns and their technical rules;
these are the kit's choices among them.

**Graded automatically by default.** Use pattern A (answers extracted from
the working) or B (working beside ordinary answer inputs): the answers are
graded, the working is not, and the question says so. Prefer a structured
format (a faded example, a Parsons problem, separate inputs) where it tests
the point better, and say in the plan why free text was chosen instead.

**Pattern C (write, then compare) is a way to handle a proof exercise**,
alongside a computational or scaffolded variant, a description and a flagged
skip. It carries zero marks. Its self-check list names the misconceptions the
plan found for this proof, so the plan names them.

**Pattern D (manually graded) needs a marker.** Use it only where the
project's `AGENTS.md` says that a person marks these questions, and the plan
names each one. Otherwise choose A, B or C.

Implementation for all four: patterns 6 to 9 in the `stack-question-types`
skill, with prototypes in `reference/prototypes/`.

---

## Question-type variety

Tag every item with its Pointon and Sangwin type:

1. recall, 2. routine calculation, 3. classify, 4. interpret, 5. prove or show,
6. construct a counterexample, 7. construct an example, 8. criticise a fallacy.

Most routine practice is type 1 or 2, which is fine. But every self-check or
end-of-topic quiz should include at least one type 3, 7 or 8 question. Those are
the types that reveal whether a student understands the object or has only
memorised a procedure. Prototypes exist for types 3 and 7.

---

## End-of-topic review quizzes

If your material has end-of-chapter review, split it into two quizzes with
different jobs, in this order on the course page: section quizzes, then Mixed,
then Test Yourself, then the source document.

- **Mixed**: optional extra practice combining all the chapter's methods. The
  fuller set. Past-paper questions can stay deterministic here; that is the
  recognised exception to the randomisation floor.
- **Test Yourself**: a short self-assessment before moving on. Every wrong-answer
  feedback must name the section to revisit, alongside the usual method hint
  ("Revisit Section B: integrating rational powers"). A failed self-check should
  route the student back to the right place, not just restate the method.

Give both a course-page description so students can tell them apart.

---

## Randomisation

- **Every quiz needs at least a third of its items randomised.** Built in from
  the start, not a separate pass later.
- The planner marks each question "randomise" or "fixed", the author implements
  it, the reviewer enforces the threshold.
- **Build backwards**, so every variant has a good answer and takes the same
  method (STACK's essentials file, "Randomise with STACK's functions"). In this
  kit a good answer is an integer or a simple fraction, never trivially 0 or 1,
  and the numbers are never big enough that arithmetic becomes the difficulty.

### Deployed seeds

This section is the single statement of seed policy. STACK's essentials file,
"Deploy variants of a randomised question", gives the checks every seed must
pass: a distinct question note, no runtime errors, every test passing, no
degenerate variant. This kit fixes the numbers, and also deploys seeds where
STACK needs none.

- **Randomised questions:** one seed per distinct variant, up to 10
  `<deployedseed>` values. Replace any seed that duplicates another's note.
- **Fixed questions:** exactly one `<deployedseed>`. STACK needs none here,
  but this kit's tools expect every question to carry its own seeds (below).
- **Parsons problems:** about 3, so students see different shuffles.
- **Descriptions** have none.

Every question carries its own seeds in the XML, so nothing downstream picks
them. `test-question.sh` and `api-check.sh` test the XML's seeds and fall back
to the defaults 1, 42, 137, 256, 999 only when a question has none, which should
not happen. `push-live.sh` deploys exactly the XML's seeds and adds none. Only
a STACK question with no `<deployedseed>` at all gets 5 random seeds, with a
warning, because those seeds have never been tested. Treat that warning as a
defect in the XML.

### Degenerate variant prevention

When randomising coefficients, check for values that collapse the mathematical
structure:

- Zero coefficients that eliminate terms (a zero linear coefficient makes
  completing the square trivial).
- Perfect squares where a surd answer is expected.
- Negative discriminants where real roots are expected.
- Equal values that make the problem degenerate (two identical points).

Use `rand_with_prohib` or explicit guards. This kit is stricter than STACK's
essentials file, which allows 0, 1 and zero coefficients as deliberate boundary
cases: here they are defects.

### Question-variable gotchas

STACK's essentials file, "Write the question variables", covers assignment,
forbidden names such as `tab`, and inputs not existing yet. An EMPTY score in a
qtest, rather than a wrong one, usually means the question variables stopped
with an error and the PRT never ran.

---

## Editorial conventions

- **Strip all source numbering and cross-references.** "Example 3", "see page
  72", "Workbook 16": these mean nothing outside the original document.
- **Multiple choice distractors must be clear standalone statements.** No hybrid
  "answer plus reason" options where the parts can contradict each other. Each
  distractor should target a specific misconception that a real student could
  plausibly hold.
- **Converting "explain why" into multiple choice is an editorial decision.**
  When a source question asks "how can you tell", "why", or "explain", and you
  convert it, list the distractors with your rationale in the hand-off notes so
  the reviewer can audit them.
- **Say when an answer is an example.** When a part asks for any one object
  out of many that satisfy a condition (a point on a line, a function with a
  given derivative, a quadratic with given roots, constants for which a system
  has no solution), write "Give an example of ...", not "Give ...". Students
  then know that any valid answer earns the marks and that they need not find
  a particular one. A part with a unique answer keep their usual wording.
- **Ask for an exact value, not a bound.** Never place an input after ≤, ≥,
  "at least" or "at most": any weaker bound also makes the statement true, so a
  correct statement would be marked wrong. Ask for the smallest or largest
  possible value, or write the step as an equality
  (\(x^2+6x+10=(x+3)^2+\) [input], not \(x^2+6x+10\ge\) [input]).
  Where a bound is unavoidable, say "give the best bound". The exception is
  describing a set exactly ("find the set of values: \(k\le\) [input] or
  \(k\ge\) [input]").
- **Prefer exact form over decimals.** Unless the question is explicitly about
  rounding or estimation, ask for exact answers (`sqrt(2)`, `3/4`, `pi/6`) and
  use `AlgEquiv`. Reserve numerical tolerance for genuinely numerical contexts.
- **Grade exact answers exactly.** When an exact test fails on a correct answer,
  never fall back to a numerical comparison, or replace an exact value by a
  rational approximation, without asking the user first: the failure is a
  defect to fix or record, not to paper over. A decimal shown to students is
  fine when it is labelled as an approximation.
- **When `AlgEquiv` cannot settle an answer form you expect, simplify the
  student's answer first.** Do it in the feedback variables, then pass the
  result to `AlgEquiv`. For example, `AlgEquiv` misses some radicals nested
  three deep, which
  `sa1: sqrtdenest(expand(radcan(sqrtdenest(ans1))));` reduces to their exact
  value. `AlgEquiv` does not do this itself because `expand` can explode:
  comparing \((x-3)^{5999}\) with \((x-3)^{6000}\) by expanding both breaks the
  system. The teacher knows which answers to expect, but not what a student
  will type: a number box still accepts `(sqrt(2)+1)^5000`, and expanding that
  times the PRT out. So use `expand` only where the input limits what can
  arrive, and otherwise the cheaper `sqrtdenest` alone. Record the extra step
  as a decision in the plan, and add a test case that fails without it.
- **Page grouping:** a question that refers to "the figure above" must be on the
  same quiz page as that figure.
- **No lonely pages.** A single question stranded on its own page reads as an
  afterthought.

---

## Adapting this guide to a different level

The rules above were written for late-school and early-undergraduate algebra and
calculus. If your material sits somewhere else, expect these shifts, and record
your decisions in `project/style-guide.md` rather than leaving them implicit:

- **Lower level:** more numerical and fewer algebraic inputs, more table-fill
  questions, more classification via dropdowns, a higher proportion of
  description items, and figures for non-algebraic purposes (shapes, grids, bar
  charts, number lines). Expect a lower randomisation ceiling too: "two thirds of
  12" has far fewer good variants than "factorise x² + bx + c", so be realistic
  about which questions can meaningfully vary.
- **Physical or hands-on tasks** (construct with compasses, measure, shade a
  grid) cannot become STACK questions directly. Convert them to test the
  mathematical understanding behind the task: show the result of the
  construction as a figure and ask questions about it. Interactive JSXGraph
  works for plotting points or reading values. Drag and drop can order
  construction steps. Skip a whole topic only when it genuinely cannot work
  online, and then leave a description item saying so and pointing at the source.
- **Higher level:** expect more multi-step questions where a later part depends
  on an earlier answer. Prefer "correct given your part (a)" over "matches the
  teacher's part (b)".
