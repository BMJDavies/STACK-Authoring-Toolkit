# textbook: delivery conventions

**Audience: the assistant. Read after `style-guide.md` and
`project/style-guide.md`: the style guide covers the questions themselves,
this file how this pipeline delivers them, as quizzes in Moodle.**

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
- **Page grouping:** a question that refers to "the figure above" must be on the
  same quiz page as that figure.
- **No lonely pages.** A single question stranded on its own page reads as an
  afterthought.
- Full defaults and `quiz-admin.php` usage: `quiz-settings` skill.

---

## Page codes in question names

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
