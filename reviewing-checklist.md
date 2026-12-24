# Reviewing checklist

**Audience: the assistant, when reviewing.**

The `textbook-reviewer` agent works through this. It is deliberately a checklist rather
than prose: the point is that nothing gets skipped because it felt fine.

Blocking items are marked. Everything else is a judgement call the reviewer
records in the feedback document.

Work through STACK's question review checklist as well
(`agents/stack_question_review.md` in STACK's repository, read as the kit's
`AGENTS.md` says in "Content rules"). It covers question quality in general;
this file adds the kit's conventions and its pipeline. Where the two disagree,
this file and the style guide win.

---

## Question settings

- [ ] `<stackversion>` equals the STACK version stamp in `project/AGENTS.md`, not
      a value copied from a template or an older question
- [ ] **Provenance note.** Every STACK question's `<questiondescription>`
      uses one of the four forms in the style guide ("Record where each
      question comes from"), with the project's citation verbatim. It matches
      the plan's source inventory, and any exercise number is the book's
      published number, not a file position.
- [ ] `multiplicationsign` is `none`, not `dot` or `cross`
- [ ] `<prtcorrect>`, `<prtpartiallycorrect>`, `<prtincorrect>` use the
      `[[commonstring]]` defaults, with no hardcoded text or icons (style guide,
      "Standard PRT feedback uses commonstring")
- [ ] **Feedback tag placement.** A single-PRT question has `[[feedback:prt1]]`
      in `<specificfeedback>` and not in the question text. A multi-PRT
      question has each tag inline after its part. Every tag appears exactly
      once, and never inside a hidden element (style guide, "Where the PRT
      feedback tag goes")
- [ ] `syntaxhint` with `syntaxattribute=1` on any input expecting `sqrt`, `pi`,
      `inf` or other non-obvious notation, and the hint is a generic placeholder
      rather than the shape of the answer

## Deployed variants

- [ ] Seeds follow the style guide's "Deployed seeds" policy: one per distinct
      variant, up to 10
- [ ] No degenerate variants: no `rand` call can produce a zero coefficient, a
      zero denominator, a perfect square where a surd is expected, a negative
      discriminant where real roots are expected, or any other value that
      collapses the mathematical structure (style guide, "Degenerate variant
      prevention")
- [ ] All variants of similar difficulty. Check specifically:
  - [ ] Every answer is nice (an integer or a simple fraction)
  - [ ] No variant is accidentally trivial (answer is 0 or 1)
  - [ ] No variant uses numbers big enough to make arithmetic the difficulty
  - [ ] The same solution method works for every variant
  - [ ] Signs render conventionally: no `+ -5`, no `0x`

---

## Inputs and validation

Validation decides whether an answer is the right kind of object; the PRT
decides whether it is correct. See the style guide, "Three jobs" and "Inputs".

- [ ] Every single-number input is `numerical` (`forbidfloat=1`,
      `requirelowestterms=0` for exact answers), not `algebraic`
- [ ] Every matrix of numbers carries `validator:validate_numeric`
- [ ] Every formula input graded by a property (not by `AlgEquiv` against one
      fixed answer) carries `checkvars:1` or a variable-set validator
- [ ] PRT nodes typically do not check `listofvars`, the variables used, the type 
      of the answer, or floats unless that is the purpose of the question. Such 
      checks belong on the input (type, options or a bespoke validator).
- [ ] Each bespoke validator meets STACK's essentials file ("Validators"):
      one argument, set tests that work under `simp:false`, and a message that is clear
      British English that does not hint at the answer
- [ ] Try one invalid entry yourself through the API for at least one validated
      input: it must come back invalid with the message, not marked wrong

---

## Test cases

The rules are in STACK's essentials file, "Test every question", and the
style guide, "Question tests". Check:

- [ ] Correct answer
- [ ] Every incorrect branch
- [ ] A mixed case for multi-input questions
- [ ] An invalid-input case for every question that relies on validation
- [ ] Predictable errors (for example, repeated inputs for quadratic solutions)
- [ ] One case per distinct route where the PRT has diagnostic nodes, including
      routes that end at the same leaf
- [ ] **Every `<expectedanswernote>` is the full route**, checked against the
      PRT's design, not against the test tool's output
- [ ] **No hardcoded literals in randomised questions.** Run
      `tools/audit-test-inputs.sh <file>`. Any flagged `<testinput>` must
      reference `ta` / `ta1` / `ta+1`, not a value that only matches one seed.
      Triage false positives by inspecting the referenced `<tans>`: if it is a
      fixed constant, the literal is fine.

You cannot test every combination. Test at least a couple of examples per path.

## Run the tests

- [ ] **BLOCKING.** Tests have actually been executed and passed, not just
      written. Re-run the tests yourself rather than trusting the author.
- [ ] **BLOCKING.** `tools/render-sweep.sh <file>` reports no flags. It renders
      every deployed seed and catches `\\` before `{@...@}`, 0 or ±1
      coefficients before a symbol, a negative value after `+`, `-`, `\cdot`
      or `\times`, repeated question notes, and a bare `<` inside mathematics
      (write `\lt`). Each `coeff-src` source warning
      has been looked at.

---

## Worked solutions

- [ ] Full sentences, full stops
- [ ] Pitched at the right level for the audience
- [ ] Formatting consistent with the style guide
- [ ] Faithful to the source in notation and in method

---

## PRTs

- [ ] **Answer-test feedback is quiet where it would mislead.** A node testing a
      value built from several inputs, or anything other than the student's
      raw answer, has `<quiet>1</quiet>` (style guide, "Careful use of
      answertest-generated feedback")
- [ ] **Every false branch has non-empty feedback**, and it hints at the method
      rather than giving the answer. Routing nodes are the exception: their
      false feedback stays empty when the next node diagnoses the same thing,
      but a node checking an independent condition gives its own.
- [ ] **Diagnostic coverage.** Every scored PRT in a randomised question has at
      least one diagnostic node targeting a named common error. A scored PRT
      with only generic false feedback is a defect unless it carries a code
      comment explaining that no plausible misconception exists.
- [ ] **Diagnostic soundness.** The diagnostic value cannot coincide with the
      correct answer on any seed, and the diagnostic's true branch is terminal
      (`nextnode` = -1).
- [ ] **Dropdown validity.** No dropdown or radio used for a routine procedure
      with several valid written forms. Dropdowns are for classification and
      interpretation only. Flag as a defect if violated.
- [ ] **Distractors are actually false**, including under net-effect reasoning
- [ ] **Randomisation audit.** If `<questionvariables>` defines symbolic
      variables that are then given fixed values, with no `rand()` call and no
      curated list, either randomise them or require a code comment explaining
      why not (for example, "past paper, original values preserved"). An unfired
      randomisation skeleton with no comment is a defect.
- [ ] **General feedback contains a full worked solution** for every question
      except trivial arithmetic, with prose that names the concept
- [ ] Points awarded on each branch are numerically correct
- [ ] **Credit follows the project's policy** (`project/course.md`, "Credit and
      feedback policy", or the kit's default): no criterion is credited or
      denied against it, and the tests' expected scores show it
- [ ] **Feedback reveals no answer** to this part or a later one, unless the
      policy allows it
- [ ] **Answer notes** are distinct and say what the route means, so a teacher
      reading a report understands them

---

## Formatting and style

- [ ] Every applicable rule in `style-guide.md` and `project/style-guide.md` followed
- [ ] Every workaround for a STACK defect has an entry in STACK's change log,
      or a draft in `project/stack-upstream/`; a
      `[[todo tags="stack-workaround, <tag>"]]` block naming the defect, the
      issue and what to restore; and a `/* <tag> */` comment at each line of
      the workaround (stack-upstream skill). Look for
      unmarked ones too: code that avoids a library function the style guide
      or STACK's essentials file would otherwise call for
- [ ] Each STACK defect worked around, code repeated from other questions, and
      STACK documentation that misled has an upstream suggestion drafted in
      `project/stack-upstream/` and listed in the hand-off (stack-upstream
      skill)
- [ ] Explanatory comments in the code
- [ ] Alt text on every image and figure
- [ ] Conventions checked against `reference/showcase.xml`, NOT against
      a recently authored file. Recent files drift. Flag any drift you find.

---

## Plan faithfulness

- [ ] **`tools/audit-draft.py` reports no FAIL**, re-run by you
- [ ] Every planned item is present
- [ ] Question types match the plan
- [ ] Page grouping is as specified: every name carries the plan's page code,
      and each page's questions are consecutive
- [ ] **Every value a student needs is on screen**, and the source data in the
      plan matches the source. Any "Plan corrections" the author recorded are
      checked against the source
- [ ] The author's reported deviations are the only differences. Undocumented
      deviations may be fine, but they should have been deliberate.

---

## Pedagogy

This is a core duty, not an afterthought.

- [ ] Does the question pose the right question?
- [ ] Is the difficulty progression sensible?
- [ ] Does a student learn something, or is this a rote drill?

---

## Rendered output, after publishing

- [ ] Run `tools/render-check.sh <file>` and clear every flag
- [ ] Load every quiz page in a browser
- [ ] LaTeX: no raw `\(...\)`, no broken MathJax
- [ ] Inputs: every box appears, correct size, in the right position
- [ ] CSS: no unstyled boxes, missing backgrounds or broken layout
- [ ] JSXGraph: figures load, axes and labels correct, interactive elements
      respond
- [ ] Dropdowns: sensible default, all options present, correct option accepted
- [ ] Page grouping: descriptions sit with their questions, no lonely items

---

## Proof and "show that" questions

- [ ] **Faded examples:** are the right blanks faded? Too many is trivial, too
      few is impossible. Flag for a human to look at.
- [ ] **Faded examples follow a full static worked example** in the same quiz
- [ ] **Parsons problems:** zero mark (`defaultgrade=0`), no distractors
      unless the plan names them, feedback shows one valid ordering and notes
      that others may be valid
- [ ] **Reading comprehension:** do the questions test understanding, or just
      surface matching?
- [ ] **Free text:** STACK's checklist in `agents/stack_free_text.md` is
      done; the pattern is the plan's; pattern D only where the project says
      someone marks and the plan names the question
- [ ] **Free text:** `tools/show-ta.sh <file> <input>` shows the model
      working on every seed with no `-(...)` term, no reversed term order and
      no `+-`
- [ ] **Free text and Parsons:** the preview check in STACK's guide was done
      in the review quiz, and the feedback document records what was checked
      and on which seeds
- [ ] **Sign handling:** negative-coefficient variants render correctly, no
      `x + -3`, no `(x + -2)^2`
- [ ] **Editorial decisions:** any "explain why" converted to multiple choice
      comes with its distractors and rationale listed for human review
