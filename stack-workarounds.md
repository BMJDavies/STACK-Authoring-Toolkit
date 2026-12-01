# STACK workarounds

The register of every workaround the kit's questions use for a defect, or a
missing feature, in STACK (core or contrib). The rules, and the todo block
each question carries, are in `style-guide.md`, "Workarounds for STACK
defects". Run `tools/check-workarounds.sh` to see which entries are ready to
remove.

Not workarounds: Maxima behaviour that STACK cannot change (record it as a
style-guide rule), naming rules, and forbidwords.

## Format

Newest last. One `###` section per entry, headed by its id. The field lines
are read by `tools/check-workarounds.sh`, so keep them as written.

    ### stack-<issue number>    (or stack-wa-<slug> when there is no issue)

    - Issue: https://github.com/maths/moodle-qtype_stack/issues/<n>   (or "not raised yet", or "none, fixed in dev")
    - Upstream: <$plugin->version on STACK's master when the entry was written>
    - Status: open | fixed in dev | removed
    - Found: <date>, <where>
    - Fix: <the commit on dev that fixes it, once there is one>
    - Marker: <text that finds the questions, only for a widespread workaround>

    **Defect.** What goes wrong, with a minimal reproduction: the call, the
    result expected, the result returned. Name the file and line in STACK.

    **Workaround.** The code the questions use instead.

    **Restore.** The code to put back once STACK is fixed.

**STACK's branches.** `master` is the current release. `dev` holds the fixes
staged for the next release, which reach `master` when it is released.

`Upstream` is the version on `master`, taken from GitHub, never from the local
install:

    curl -s https://raw.githubusercontent.com/maths/moodle-qtype_stack/master/version.php | grep 'plugin->version'

Any release that contains a fix has a larger version number. Use `master`'s
number even when the fix is already in `dev`: `dev`'s own number is that of a
release not yet made.

**Check `dev` first.** Before drafting an entry, look at the defective code on
`dev`, for example
`https://raw.githubusercontent.com/maths/moodle-qtype_stack/dev/<path>`, and
at `dev`'s recent commits to that file:

    curl -s "https://api.github.com/repos/maths/moodle-qtype_stack/commits?sha=dev&path=<path>&per_page=5"

If `dev` already fixes it, no issue is raised: the entry keeps the id
`stack-wa-<slug>`, with `Issue: none, fixed in dev`, `Status: fixed in dev`
and the commit's URL under `Fix`. The workaround is still needed until a
release with the fix is installed.

**Status.** `open` until the fix is merged into `dev`. When the issue is
closed with a fix in `dev`, set `fixed in dev` and record the commit under
`Fix`. `removed` once no question uses the workaround.

An entry is ready to remove when the fix is in `dev` (its issue is closed, or
its status is `fixed in dev`) and the installed STACK's version is larger than
`Upstream`.

**Widespread workarounds.** Normally each question carries a todo block and
`/* <id> */` comments. Where a workaround is in dozens of questions and is
already found by one fixed text (a validator name, for example), the user may
choose one register entry instead: give it a `Marker:` line with that text,
and add no blocks or comments. `tools/check-workarounds.sh` then lists the
questions containing the marker. The entry's **Restore** says what to change
and which uses to leave alone.

**Raising the issue.** The planner or author drafts the entry, including the
reproduction; the user raises the issue on GitHub (the assistant never posts
there) and gives the number. Then rename the id from `stack-wa-<slug>` to
`stack-<n>` here, in the todo tags and in the code comments of every question
that uses it:

    grep -l 'stack-wa-<slug>' project/content/*/*.xml

## Entries

### stack-1901

- Issue: https://github.com/maths/moodle-qtype_stack/issues/1901
- Upstream: 2026080600
- Status: removed
- Found: 2026-10-11, Chapter 5 plans of the Axler project
- Fix: https://github.com/maths/moodle-qtype_stack/commit/b893fbebd (PR #1902, merged 2026-10-14); released in STACK 4.14.0 (2026101500) (checked 2026-11-10)

**Defect.** In `stack/maxima/linearalgebra_core.mac`, `make_list_of_lists`
declares and assigns `_op1` but tests `op1`, so for a set it returns its
argument unchanged:
`make_list_of_lists({c(1,2,3),c(4,5,6)})` gives `{c(1,2,3),c(4,5,6)}`, where
`[[1,2,3],[4,5,6]]` is expected. It also gives no `[]` for `{}`. Under the same
issue, `lin_indp` and `subspace_equivp` (`contrib/vectorspaces.mac`) do not
accept an empty collection (`[]`, `{}`, `ntuple()`, `span()`) as the basis of
\(\{0\}\).

**Workaround.** For a set-of-vectors input `ans1`:

    sl: map(lambda([v], list_matrix_entries(vec_convert(v))), listify(ans1)); /* stack-1901 */

and handle the empty set in its own PRT node rather than passing `[]` to
`lin_indp` or `subspace_equivp`.

**Restore.**

    sl: make_list_of_lists(ans1);

and drop any node that exists only to keep `[]` away from the library.

### stack-1903

- Issue: https://github.com/maths/moodle-qtype_stack/issues/1903
- Upstream: 2026080600
- Status: removed
- Found: 2026-10-11, Chapter 5 plans of the Axler project (5D convention D5)
- Fix: https://github.com/maths/moodle-qtype_stack/commit/da356ef91 (PR #1904, merged 2026-10-14; more tests in 4f1304ac7); released in STACK 4.14.0 (2026101500) (checked 2026-11-10)

**Defect.** In `stack/maxima/contrib/eigenlib.mac` (line 46), the
three-argument form of `eigenvectorp` tests
`ev(is(M.v=first(L)*v),expand,simp)`. `expand` given to `ev` is applied to the
result of `is`, not to the two sides first, so `is` compares unexpanded forms.
With `M: matrix([0,1],[1,1])`, `L: (1+sqrt(5))/2` and
`v: transpose(matrix([1, L]))`, `eigenvectorp(v, M, L)` gives `false`, where
`true` is expected; the two-argument form gives `true`. Integer, rational,
`sqrt(2)`, complex and symbolic cases happened to pass (checked 2026-10-13 under
STACK's Maxima, version 2026080600). A fix that passes all ten checked cases:
`is(ev(zeromatrixp(ratsimp(radcan(M.v - first(L)*v))), simp))`.

**Workaround.**

    is(ratsimp(radcan(M . v - L*v)) = zeromatrix(2,1)) /* stack-1903 */

and reject the zero vector separately, which `eigenvectorp` does itself.

**Restore.**

    eigenvectorp(v, M, L)

### stack-1912

- Issue: https://github.com/maths/moodle-qtype_stack/issues/1912
- Upstream: 2026080600
- Status: removed
- Found: 2026-10-05, Section 3F of the Axler project; diagnosed 2026-10-14
- Fix: https://github.com/maths/moodle-qtype_stack/commit/cb8b6fc25 (PR #1915, merged 2026-10-14); released in STACK 4.14.0 (2026101500) (checked 2026-11-10)

**Defect.** In `stack/maxima/stackmaxima.mac` (line 882), `stack_matrix_disp`,
the `texput` for `matrix`, raises "stack_matrix_disp: argument must be a
matrix." when given an unevaluated `matrix(w)` whose arguments are not lists,
as in the body of a lambda: `f: lambda([w], matrix(w)); tex1(f);` fails, though
`f([1,2])` gives `matrix([1,2])`. In a question, a variable whose value holds
such a lambda makes every CAS call fail with "CAS failed to return any data
due to timeout", even if it is never called. Inline lambdas (inside `sublist`)
and function definitions `f(w) := matrix(w)` are not affected.

**Workaround.** In a lambda bound to a question variable:

    apply(matrix, [w])  /* stack-1912 */

for `matrix(w)`, and `transpose(apply(matrix, [w]))` for a column.

**Restore.**

    matrix(w)

Restoring is optional, since the two forms are equivalent.

**Questions to mark** (Axler project, not yet marked; to be done in the
Chapter 3 clean-up after Chapter 5). Each binds a lambda using
`apply(matrix, [...])` to a question variable:

- `Ch3_F.xml`: 3F_P02b_DualBasisCompute (`ok4`), 3F_P03b_DualMapCompute
  (`ok6`), 3F_P04b_DualOfProduct (`ok8`)
- `Ch3_F_further.xml`: 3F_P15b_RangeDualCompute (`okc`, `ok31b`),
  3F_P23a_Ex32_DoubleDual (`vals46`)

Twelve other Chapter 3 questions use `apply(matrix, [q])` inside an inline
`sublist` lambda, which is never stored: not a workaround, so leave them
unmarked.

### stack-1911

- Issue: https://github.com/maths/moodle-qtype_stack/issues/1911
- Upstream: 2026080600
- Status: removed
- Found: 2026-10-05, Section 3E of the Axler project; reviewed 2026-10-14
- Fix: https://github.com/maths/moodle-qtype_stack/commit/25245141e (PR #1914, merged 2026-10-14; the numerical input's `realnum` option); released in STACK 4.14.0 (2026101500) (checked 2026-11-10)
- Marker: `validator:validate_numeric`

**Defect.** A missing feature: the numerical input accepts complex numbers
(`i`, `2*i`, `sqrt(-4)` are valid), and none of its options (`floatnum`,
`intnum`, `rationalnum`) asks for "any real number". In a question set over
\(\mathbf{R}\) and graded by a property, a complex entry can pass the check.

**Workaround.** A bespoke validator on each such input, defined in the
question variables, which also rejects letters with `simp:false`:

    validate_numeric(ex) := block([sx], sx: ev(ex, simp), if listofvars(ex) = [] and freeof(%i, sx) then "" else "Enter a real number, not an expression containing a letter, a variable or i.");

with the extra option `validator:validate_numeric`. One entry, no todo blocks
(user decision, 2026-10-14): in the Axler project it is on 194 inputs in about
60 Chapter 3 questions.

**Restore.** Once a release with the option is installed: on `numerical`
inputs, replace `validator:validate_numeric` with the new option (`realnum`,
released in 4.14.0), and delete the
`validate_numeric` definition where no other input uses it. Leave the
validator where the box must also reject `0*t`, which the numerical input
accepts by design (3B_P09c in the Axler project). Algebraic and matrix inputs
keep the validator. Run `test-question.sh` on each file changed.

### stack-1931

- Issue: https://github.com/maths/moodle-qtype_stack/issues/1931
- Upstream: 2026101500
- Status: removed
- Found: 2026-10-14 (complex, 5B of the Axler project) and 2026-10-19 (real surds, 5D); raised 2026-10-19
- Fix: https://github.com/maths/moodle-qtype_stack/commit/3e48f8645 (`ATSet`, PR #1932) and 7499b1b66 (`ATSets`, PR #1933), merged 2026-10-19 to 2026-10-21; released in 2026111800 (tag v4.15.0, 2026-11-19) (checked 2026-11-27)

**Defect.** In `stack/maxima/stackmaxima.mac`, `ATSet` (reached from
`ATAlgEquiv` when both arguments are sets) simplifies each element with
`ATSets_prepare` and then compares the sets structurally with `subsetp`. Equal
elements written differently are not identified:
`ATAlgEquiv({1/2+sqrt(5)/2, 1/2-sqrt(5)/2}, {(1+sqrt(5))/2, (1-sqrt(5))/2})`
and `ATAlgEquiv({-4*(1+%i), -4+4*%i, 3}, {-4-4*%i, -4+4*%i, 3})` give
`false` (`ATSet_wrongentries`), where `true` is expected. `rectform` on each
element fixes the complex case only. The Sets answer test (`ATSets`) uses the
same comparison.

**Workaround.** In the feedback variables, compare element by element in both
directions, and test the boolean in the node:

    smk: lambda([AA, BB], every(lambda([x], some(lambda([y], algebraic_equivalence(x, y)), BB)), AA) and every(lambda([y], some(lambda([x], algebraic_equivalence(x, y)), AA)), BB)); /* stack-1931 */
    esk: smk(listify(ansk), listify(tans)); /* stack-1931 */

with node sans `esk`, tans `true`, and one such boolean per diagnostic set.
Inclusion both ways is set equality, so no length check: a correct set that
lists one value twice in different forms, such as `{5, -3, 5*(1+i)-5*i}`
against `{5, -3}`, must score (user, 2026-10-19; found in 5E of the Axler
project).

**Restore.** Delete the marked lines, and give each node sans `ansk` and tans
the set it compared with, as each question's todo block lists.

### stack-1944

- Issue: https://github.com/maths/moodle-qtype_stack/issues/1944
- Upstream: 2026101500
- Status: removed
- Found: 2026-10-18, Section 6B plan of the Axler project (finding 17(b)); drafted 2026-10-27 in the 7D plan as `stack-wa-orthonormal-hermitian`; raised 2026-10-28
- Fix: https://github.com/maths/moodle-qtype_stack/commit/33d27065a (PR #1946, merged 2026-11-10; covers the single-column case, and conjugates in the second slot as the workaround does); released in 2026111800 (tag v4.15.0, 2026-11-19) (checked 2026-11-27)

**Defect.** The linear algebra functions use the real dot product on complex
vectors, never the conjugate transpose. In `stack/maxima/contrib/matrix.mac`
(compiled from `stack/maximasrc/linearalgebra/predicates/orthogonal_predicates.mac`),
`_orthogonal_check_matrix` computes `transpose(M) . M` (or
`transpose(M) . sp . M`), and `orthogonal_columnsp`, `orthonormal_columnsp`
and `orth_matrixp` are built on it, so no library predicate tests
orthonormality in \(\mathbf{C}^n\) or unitarity. Reproduction (STACK 4.13.1,
2026080600): `orth_matrixp(matrix([3,4*%i],[4*%i,3])/5)` gives `false`, where
`true` is expected (the matrix is unitary);
`orthonormal_columnsp(matrix([sqrt(2),%i],[%i,-sqrt(2)]))` gives `true`, where
`false` is expected (both columns have norm \(\sqrt3\)). Separately, for real
data too, `orthonormal_columnsp` is `false` on every single column
(`orthonormal_columnsp(matrix([1],[0]))`): a one-column product is a number,
not `matrix([1])`. The same issue covers `proj`, `orthogonalize`,
`normalize`, `basisify(M, true)` and `projection_matrix` in
`contrib/vectorspaces.mac`, and `mat_solve(A, b, true)` in
`linearalgebra_core.mac`; for example `projection_matrix(matrix([1],[%i]))`
stops with "expt: undefined: 0 to a negative exponent". On real data all of
these are correct, apart from the single-column case.

**Workaround.** On complex data, do not call these functions. Test
orthonormality, unitarity and norms with the conjugate transpose in the
question or feedback variables, marked with the comment:

    isop: lambda([MM], block([nq], nq: length(MM[1]), is(ratsimp(radcan(rectform(ctranspose(MM) . MM))) = ident(nq)))); /* stack-1944 */

or, for a list of column vectors or a single column, the inner products
\(\langle u,v\rangle = u^{\mathrm t}\bar v\) one by one (a one-column
`ctranspose(B) . B` is a number, so compare it with `1`, not `ident(1)`). Build
projections as `B . invert(ctranspose(B) . B) . ctranspose(B)`. Real data may
keep the library calls, as long as no call is on a single column.

**Restore.** Once a release with the fix is installed, replace each marked
test with the library call: `isop(MM)` by `orth_matrixp(MM)` for a square
matrix, or `orthonormal_columnsp(MM)` for a list or a non-square matrix; an
inner-product check by `orthonormal_columnsp` or `orthogonal_columnsp` on the
list; then delete `isop` and re-validate. Each question's todo block lists its
lines.

### stack-1965

- Issue: https://github.com/maths/moodle-qtype_stack/issues/1965
- Upstream: 2026101500
- Status: open
- Found: 2026-11-12, authoring Section 7D of the Axler project (Items 8 and 24); raised 2026-11-13
- Fix:
- Marker: `\[ [[`

**Defect.** A `[` immediately before a CASText block stops the block being
recognised. In `stack/cas/castext2/autogen/parser.mbstring.php`
(`peg_parseRawChars` and `peg_parseRawIfChars`; rules `RawChars` and
`RawIfChars` in `parser-grammar.pegjs`), a `[[` that does not open a block
at that offset is consumed as raw text two characters at a time. So in
`\[[[if …]]` the parser takes the `[[` of `[[[`, lands on `[if`, and never
sees the block. Reproduction (STACK 4.13.1, 2026080600):
`\[[[if test="true"]]x[[/if]]\]` fails to parse with `Expected "comment",
"define", "escape" or "if" but "\/" found.`, and a question containing it
imports but is marked broken ("Error(s) in question-text: Expected [[{] or
end of input but "[" found."). The same holds for `[[foreach]]`,
`[[comment]]` and any block with a closing tag, and for a plain `[`. With an
IO block there is no error at all: `\[[[input:ans1]]\]` parses as one raw
string, so the input silently disappears. `\([[if …]]` is not affected. Kit
reproduction: `tmp/repro-display-if.xml`; unit test
`test_bracket_before_block()` in `tests/castext2_internals_test.php` on the
user's branch `iss1965`. Consuming one `[` instead of two in those two rules
fixes it: tested against the generated parser, the new test passes and
11,731 distinct CASText fields (the project's approved files, the showcase,
STACK's sample questions and test fixtures) parse identically apart from one
STACK library question with a typo `[[[validation:ans3]]`, which the
current parser silently drops. The fix belongs in the grammar, not hand-patched
into the generated parser, but the committed `parser-grammar.pegjs` does not
regenerate the committed parser, so the grammar must be brought up to date
first: see `tmp/iss1965-findings.md`.

**Workaround.** Never write `[` directly before `[[`: put a space between
them, `\[ [[if …]]`. Widespread and harmless, so it is tracked by the marker
alone, with no todo blocks or code comments; lint does not yet catch the
broken form, so check for `[[[` in CASText before import.

**Restore.** Nothing needs restoring: the space can stay. Once a release with
the fix is installed, set the status to `removed` and drop the rule.

### stack-1966

- Issue: https://github.com/maths/moodle-qtype_stack/issues/1966
- Upstream: 2026101500
- Status: removed
- Found: 2026-11-01, Section 7F plan of the Axler project (finding 1; drafted there as `stack-wa-denest-after-radcan`); raised 2026-11-13
- Fix: https://github.com/maths/moodle-qtype_stack/commit/ecb0a8571 (PR #1968, merged 2026-11-15: `stack/maxima/assessment.mac`, `algebraic_equivalence`, `sqrtdenest` to a fixed point before `trigsimp`/`radcan`; passes all 61 cases below). Also https://github.com/maths/moodle-qtype_stack/commit/d37db43eb (2026-11-15): `sqrtdenest` allowed in teacher code (`security-map.json`, `f` to `t`). Both released in 2026111800 (tag v4.15.0, 2026-11-19) (checked 2026-11-27)

**Defect.** `ATAlgEquiv` misses many denestable nested radicals. In
`stack/maxima/assessment.mac`, `algebraic_equivalence` applies `radcan`
to the difference and only then `sqrtdenest`, and `radcan` rewrites the
radical into a form `sqrtdenest` can no longer denest (for example
`sqrt(19+6*sqrt(10))` into `sqrt(3*2^(3/2)*sqrt(5)+19)`). Reproduction
(STACK 2026080600): `ATAlgEquiv(sqrt(19+6*sqrt(10)), 3+sqrt(10))`
gives `false`, where `true` is expected. Others pass
(`sqrt(9+4*sqrt(5))` against `2+sqrt(5)`). A sweep of the singular values
of every 2-by-2 integer matrix with entries from −4 to 4, plus the 7F plan's
cases, found 61 distinct failing pairs, typically the smaller singular value
`sqrt((t-sqrt(t^2-4*d^2))/2)` against its denested form (e.g.
`sqrt((52-sqrt(2448))/2)` against `sqrt(17)-3`). They fail in both
directions and with `simp` true or false. The full list is in the kit's
`tmp/iss1966-cases.md`; representative cases are fixtures in
`tests/fixtures/answertestfixtures.class.php` on branch `iss1966`, under
"Denestable nested radicals (issue 1966)" (pruned by the user, 2026-11-13).

**Workaround.** Denest the difference first, and compare it with zero.
STACK 2026080600 forbids `sqrtdenest` in question code (`security-map.json`:
`{'function': 'f'}`; lint gives "Forbidden function: sqrtdenest."), so
define a copy of STACK's own definition (`stack/maxima/stack44.mac`, the
one STACK loads) under a free name, once, in the question variables:

    sqdn(a) := subst("^" = lambda([a, b], block([discr, max, min], if evenp(denom(b)) and not atom(a) and inpart(a, 0) = "+" and (max:max(first(a), rest(a)), min:a-max, numberp(discr:sqrt(1-(min/max)^2))) then (sqrt(max*(1+discr)/2)+signum(min)*sqrt(max*(1-discr)/2))^(2*b) else a^b)), a); /* stack-1966 */

then, in the feedback variables (or the question variables, when both
values are the teacher's):

    dK: ev(sqdn(ansK - taK), simp); /* stack-1966 */

and the node `AlgEquiv(dK, 0)` in place of `AlgEquiv(ansK, taK)`.
Checked on 2026080600 (2026-11-15), in STACK-Maxima with the installed
libraries: true on all 61 failing cases, on 8A Item 27's
`sqrt(5-2*sqrt(6))/((sqrt(3)-sqrt(2))*sqrt(5))` against `1/sqrt(5)` and on
7F's `sqrt((11+3*sqrt(13))/2)`; false for two wrong answers per case
(+1/100 and ×sqrt(2)); identical to `sqrtdenest` on every case. Inside a
question: lint and `test-question.sh` pass (a 7F probe, 10 seeds). The
first version of this entry (2026-11-13) used `sqrtdenest` itself and was
checked only in Maxima loaded directly, which bypasses STACK's security
check: it fails lint in every question. Never compare numerically instead
(user, 2026-11-13). The question carries the todo block
`[[todo tags="stack-workaround, stack-1966"]]`.

The same issue covers exact trig values: `ATAlgEquiv` cannot match
`(sqrt(6)+sqrt(2))/4` with `cos(%pi/12)`, because Maxima evaluates sin and
cos only at multiples of %pi/6 and %pi/4. The proposed fix loads `ntrig`
(branch `iss1966`), extended in Maxima's source to %pi/8 and %pi/12. The
workaround does not cover this case: write the exact value, not
`cos(%pi/12)`, in the teacher's answer. Details in the kit's
`tmp/iss1966-cases.md`.

**Not covered: rank and zero tests after `radcan`.** The same family
reaches tests that are not `ATAlgEquiv`, so neither the fix nor the
workaround above touches them. `ratsimp(radcan(sqrt(3+2*sqrt(2))-sqrt(2)-1))`
gives `sqrt(2^(3/2)+3)-sqrt(2)-1`, not 0 (`sqdn` gives 0), and `rank`
counts such an entry as non-zero. So in a construction a disguised zero
typed by a student can make a wrong answer score (Axler project, plan
Ch8_B Item 6: diag(λ,λ,μ,μ) with that entry above the diagonal gets full
marks), and in a number box `sqrt(19+6*sqrt(10))-sqrt(10)` typed for 3 is
marked wrong. A non-denestable form such as
`sqrt(sqrt(2)-1)*sqrt(sqrt(2)+1)-1` is missed even after `sqdn`. Found
2026-11-16 (Ch8_B finding 11), checked in STACK-Maxima. The Axler project
accepts this (user, 2026-11-16, Ch8_B decision 33 (a)): only a nested
radical typed on purpose meets it, so no workaround is applied and no todo
block is added. The cases are candidates for the issue branch.

**Restore.** Both fixes are in 2026111800 (tag v4.15.0, 2026-11-19). `tools/check-workarounds.sh`
reports the entry READY TO REMOVE once the installed version is larger than
`Upstream`. Then, in every question carrying the todo block:

1. Check that the fix is really installed: in the question variables,
   `sqrtdenest(sqrt(19+6*sqrt(10)))` must pass lint (on 2026080600 it gives
   "Forbidden function: sqrtdenest."), and `ATAlgEquiv(sqrt(19+6*sqrt(10)),
   3+sqrt(10))` must be true.
2. Set each node back to `AlgEquiv(ansK, taK)` and delete `dK` and `sqdn`.
   Each question's todo block lists its nodes. Where `sqdn` feeds a
   `ratsimp(radcan(…))`, rank or zero test instead of an `AlgEquiv` node
   (Axler project, 8A Item 27: `e1: ev(sqdn([ans1, ans2]), simp)`), the fix
   in #1966 does not reach it: replace `sqdn` by `sqrtdenest` and keep the
   denesting. Without it that question's nested-radical test fails (checked
   by the 8A reviewer, 2026-11-16). Its todo block says so.
3. Re-run `tools/test-question.sh`: the tests that needed the workaround
   (the nested-radical correct answers) must still pass.

**Not covered: radicals nested three deep.** The fix in 2026111800
denests two levels but not three. `ATAlgEquiv(sqrt(2+4*sqrt(19+6*sqrt(10))),
2+sqrt(10))` is false, although the inner `sqrt(19+6*sqrt(10))` is
`3+sqrt(10)`; `sqrtdenest` of the student's answer first makes it true.
Found 2026-11-29 (Axler project, Ch7_F_further, 7F_P11b prt4: 6 of 3,402
correct δ built from a nested-radical ans1). The Axler project accepts this
(user, 2026-11-29): the restore stands, and the plain `AlgEquiv` is kept. The
cases are in STACK's `tests/fixtures/answertestfixtures.class.php` ("Radicals
nested three deep (issue 1966)") as expected failures (-3), on the user's
`dev` clone; they are candidates for the upstream issue.

The rank and zero tests above ("Not covered") are not changed by the fix.
From that release a question could apply `sqrtdenest` itself before them,
but the Axler project has accepted the limitation (Ch8_B decision 33 (a)),
so leave them as they are unless the user decides otherwise.

### stack-wa-include-block-locals

- Issue: none, fixed in dev
- Upstream: 2026111800
- Status: fixed in dev
- Found: 2026-11-27, re-validating the Axler project's approved files on STACK 2026111800
- Fix: https://github.com/maths/moodle-qtype_stack/commit/b81ba2211 (`stack/maximaparser/MP_classes.php`, `is_global`: initialised block locals and loop variables are local)

**Defect.** The contents of a `stack_include` are expanded into the
question variables, and STACK counts the block locals of the included code as
names the question assigns. `matrix.mac` contains
`block([…, scalarmatrixp:false], …)`, so for every question that includes it
`get_variable_usage()['write']` contains `scalarmatrixp`, and STACK warns
that students are permitted to type a variable the question uses. Only a
warning in STACK, but the kit's lint (`tools/validate-questions.php`, which
uses `get_variable_usage`) fails the question.

**Workaround.** In the kit, not in any question: the lint skips the name
`scalarmatrixp`, with a comment naming this entry. No question carries a
todo block or a code comment for it.

**Restore.** Once a release with the fix is installed, delete the exemption
in `tools/validate-questions.php` and set this entry to `removed`.

### stack-wa-ntrig-constantp

- Issue: none, fixed in dev
- Upstream: 2026111800
- Status: fixed in dev
- Found: 2026-11-27, re-validating the Axler project's Section 5B on STACK 2026111800
- Fix: https://github.com/maths/moodle-qtype_stack/commit/b81ba2211 (new `stack/maxima/ntrigloc.lisp`, loaded from `stackmaxima.mac`)

**Defect.** The trigonometric rules STACK 2026111800 loads (`ntrigloc.mac`)
make Maxima stop treating `sin`, `cos`, `tan`, `cot`, `sec` and `csc` as
mathematical operators, so `constantp(cos(2))` is `false` (expected `true`).
As a result `polynomialp(z^2-2*cos(2)*z+1, [z])` is `false` (expected
`true`): a polynomial whose coefficients contain trigonometric values of
constants is rejected.

**Workaround.** Give `polynomialp` its own coefficient test, which does not
use `constantp`:

    polynomialp(p, [z], lambda([t], freeof(z, t)))

**Restore.** Once a release with the fix is installed:

    polynomialp(p, [z])

### stack-wa-conjugate-roots

- Issue: none, not yet raised
- Upstream: 2026111800
- Status: open
- Found: 2026-11-28, reviewing the Axler project's Section 7E on STACK 2026111800 (pass-2026111800)
- Fix: none yet

**Defect.** The orthogonality predicates in `stack/maxima/contrib/matrix.mac`
(`orthonormal_columnsp`, `orthogonal_columnsp`, `orth_matrixp`, compiled from
`stack/maximasrc/linearalgebra/predicates/orthogonal_predicates.mac`) build the
Gram matrix in `_orthogonal_check_matrix` as `transpose(M).conjugate(M)` on the
raw entries, then test it with `radcan`. Maxima does not reduce the conjugate
products of roots of non-real numbers: `conjugate(sqrt(-%i))` becomes
`(-1)^(1/4)`, and `radcan` does not simplify `(-1)^(1/4)*sqrt(-%i)` to 1, while
`conjugate(sqrt(%i))` stays unevaluated. So a column of norm 1 with such an
entry is reported not unit: with `u: [2*%i-2, 2*%i-2]`,
`orthonormal_columnsp(transpose(matrix(u/sqrt(u.u))))` is `false` (expected
`true`). The fix for stack-1944 (33d27065a) did not cover this; the workaround
it replaced applied `rectform` first.

`rectform` alone is not a fix: it turns a phase such as `exp(%i)` into
`cos(1)+%i*sin(1)`, and `radcan` leaves `sin(1)^2+cos(1)^2` unreduced, so
columns which the plain predicate gets right are then reported not unit
(found reviewing Section 7E, 2026-11-28).

**Workaround.** Two forms, depending on how many columns the predicate tests at
once.

For a predicate applied to one column at a time (as in Section 7E, where
`orthonormal_columnsp` is applied to each single-column answer separately),
accept the column if either the plain predicate or the predicate on its
`rectform` accepts it:

    (orthonormal_columnsp(M) or orthonormal_columnsp(rectform(M)))
    (orthogonal_columnsp(M) or orthogonal_columnsp(rectform(M)))

In Section 7E (124,327 cases) it never accepted a column that is not unit,
never gave a worse route than the stack-1944 workaround it replaced, and gives
full marks to some correct answers that both that workaround and the plain
predicate reject, for example B with phase `sqrt(%i)` and C with the same phase
written `(1+%i)/sqrt(2)`.

For a predicate that tests a whole matrix (`orth_matrixp`, or
`orthonormal_columnsp` on several columns), that form is not enough: a correct
matrix with an `exp(%i*t)` phase on one column and a root of a non-real number
(such as `sqrt(-%i)`) on another fails on `M` (the root column) and on
`rectform(M)` (the exp column). Section 7F's reviewer found 1,350 of 41,400
answers to 7F_P18b that scored worse than the stack-1944 workaround this way.
Applying `rectform` column by column (the predicate on every matrix obtained
from `M` by replacing any subset of its columns by their `rectform`) fixes
that, but still fails when one column carries both kinds of phase multiplied
together (for example `exp(%i/2)*sqrt(-%i)` times an eigenvector): that column
fails both raw and in `rectform`. The re-review of 7F_P18b found 740 of 19,302
answers worse than the stack-1944 workaround this way.

So, for a whole-matrix predicate, accept if any of three checks accepts:

1. the column-by-column form: for two columns,
   `some(lambda([MM], P(MM)), [M, rectform(M), addcol(rectform(col(M,1)), col(M,2)), addcol(col(M,1), rectform(col(M,2)))])`;
2. `P(matrixmap(polarform, M))`, which writes each entry as `r*exp(%i*t)`
   and so handles products of the two kinds in one column;
3. the check the question used before STACK 2026111800 (its stack-1944
   workaround, from the approved file or git history), brought into the
   feedback variables under its own name, so that no answer accepted before
   is lost.

Each check tests a matrix equal in value to `M`, so none can accept a wrong
answer. In 7F_P18b, where the pre-pass check was `isop`:

    isop_prepass: lambda([MM], block([nq], nq: length(MM[1]), is(ratsimp(radcan(rectform(ctranspose(MM) . MM))) = ident(nq))));
    onb: some(lambda([MM], orth_matrixp(MM)), [BB, rectform(BB), addcol(rectform(col(BB,1)), col(BB,2)), addcol(col(BB,1), rectform(col(BB,2)))]) or orth_matrixp(matrixmap(polarform, BB)) or isop_prepass(BB);

In 7F_P18b (2026-11-29; 15 random draws of the question, seeds used by both
earlier comparisons and five new ones; 14,289 answers: one phase kind per
column, the two kinds across columns, the two kinds multiplied in one column,
one phase written two ways in a column, hand-normalised columns
`x/sqrt(x1*conjugate(x1)+x2*conjugate(x2))`, and non-unit, non-orthogonal and
non-unitary answers), against the stack-1944 workaround: no route worse,
3,299 better (3,284 to full marks, 15 unitary non-eigenvector answers to the
standard-basis diagnostic), and no answer that is not unitary accepted
(checked numerically). Of the accepted answers, 1,274 are accepted only by the
`polarform` check and 44 only by the pre-pass check.

Gaps: 1,381 unitary answers are still rejected, by this form and by the
stack-1944 workaround alike. 1,320 of them write a phase as
`cos(t)+%i*sin(t)` in some column (even alone: `radcan` leaves
`sin(1)^2+cos(1)^2` in every form); 45 are hand-normalised columns whose
conjugate stays unevaluated (`conjugate((-1)^(1/6))`, from `%i^(1/3)`); 16 are
`exp(%i*%pi/7)/(-1)^(1/4)` columns. The reviewer's own run (2026-11-29; five
further draws, 3,025 answers) agreed: no route worse, 613 better, nothing
non-unitary accepted, 1,072 unitary answers rejected by both. Besides the
first two kinds, 132 of these multiply an `exp(%i*t)` phase by a higher root
of a non-real number in one column, such as `%i^(1/5)` (which Maxima writes
`(-1)^(1/10)`), `(-%i)^(1/3)` or `(3+4*%i)^(1/4)/5^(1/4)` (with `%i^(1/5)`
most such products are rejected, with the other two most are accepted). A correct answer never needs any of
these forms: the phase can be left out.

In 7B_P03b (Section 7B, 2026-11-29) the predicates take a list of two
vectors, `orthonormal_columnsp([e1v, e2v])` for full marks and
`orthogonal_columnsp([e1v, e2v])` for the "orthogonal, not unit" diagnostic,
and both get the three checks. With two vectors the column-by-column form is
`some(lambda([LL], P(LL)), [[e1v, e2v], [rectform(e1v), rectform(e2v)], [rectform(e1v), e2v], [e1v, rectform(e2v)]])`,
every choice of vectors; the `polarform` check is
`P([map(polarform, e1v), map(polarform, e2v)])`; the pre-pass check is the
question's inner products (`ip`, renamed `ip_prepass`, and `n11`, `n22`,
`n12`), giving `is(n11 = 1 and n22 = 1 and n12 = 0)` and `is(n12 = 0)`.
Against the live question (12 random draws, 10,396 answers of the kinds
above, both orders of the eigenvalues, plus non-unit multiples, two
eigenvectors for one eigenvalue and wrong directions): no route worse, 5,210
better (5,207 from "orthogonal, not unit" to full marks, 3 from "not
orthogonal" to full marks), no non-unitary answer accepted and no
non-orthogonal pair called orthogonal (checked in floating point in Maxima,
and in Python for the 216 Maxima left undetermined). Of the accepted, 1,392
are accepted only by the `polarform` check and 24 only by the pre-pass
check. 1,284 unitary answers are still sent to the "orthogonal, not unit"
diagnostic, by live too: 1,140 write a phase as `cos(t)+%i*sin(t)`, 72 are
hand-normalised with an unevaluated conjugate, and 72 multiply an
`exp(%i*t)` phase by `%i^(1/5)` in one vector. The reviewer's own run
(2026-11-29; 12 further draws, 17,448 answers, compared with live and with
the pre-pass question) agreed: no route worse than either, 8,591 better than
live and 4,607 better than pre-pass (all from "orthogonal, not unit" to full
marks), nothing non-unitary accepted and no non-orthogonal pair called
orthogonal. 1,966 unitary answers are rejected by all three: 960
trig-written phases, 360 hand-normalised with an unevaluated conjugate, 408
an `exp(%i*t)` phase times `%i^(1/5)` in one vector, and 238 other
products of an `exp` phase and a root in one vector (`%i^(1/3)`,
`sqrt(-1-%i)/2^(1/4)`), or an `exp(%i*%pi/9)` phase on one vector with a
root of a non-real number on either.

In 7D_P04b (Section 7D, 2026-11-30) the student types the operator matrix
`ans1` itself, not its eigenvectors, and `orth_matrixp(ans1)` is the "unitary"
half of full marks (`un1`, then `un1ev1: is(un1 and ev1)`); it gets the three
checks as in 7F_P18b, with `ans1` for `BB`, and the pre-pass check is the
question's stack-1944 code from `570da7e`, `isop` renamed `isop_prepass` and
moved from the question variables to the prt1 feedback variables. `on2`
(part (b)) is left alone: its validator rejects `%i`. Here the phases sit in
the off-diagonal entries, as `c*w` and `c*conjugate(w)` written out by the
student with `c = (la1-la2)/2` complex, so both columns carry them. Against
live (12 random draws, 9,012 answers: each phase kind alone, written in the
conjugate entry as its conjugate, its reciprocal or `rectform`; the two kinds
across the columns, such as `exp(%i*%pi/8)` and `(-%i)^(1/4)`; both kinds
multiplied in one entry; hand-normalised forms with `conjugate()`, which this
question does not forbid; non-unit multiples, unitary matrices with the wrong
eigenvalues, oblique projections, triangular and unconjugated forms; both
orders of the eigenvalues): no graded route worse than live or than the
pre-pass question; 3,458 better than live and 1,298 better than pre-pass
(all from "eigenvectors not orthogonal" to full marks); no non-unitary matrix
accepted by any version (checked in Python in floating point, and by
construction). Of the accepted, 1,126 are accepted only by the column-by-column
form, 92 only by the `polarform` check and 1,304 only by the pre-pass check.
Live is worse than pre-pass on 2,160, all repaired. One cost: 120
hand-normalised answers whose `conjugate()` wraps a root of a non-real number
(for example `x/sqrt(x1*conjugate(x1)+x2*conjugate(x2))` with
`x = (1, sqrt(-%i))`) do not finish in the CAS (more than 40 s; the
`polarform` check and the pre-pass check never return, the column-by-column
form takes 32 s), so the PRT times out where live gives "wrong eigenvalues"
(`ev1` is false on them in every version, so the mark is 0 either way); the
pre-pass question timed out on the same 120. Still rejected by all three
versions: 652 unitary answers that write the conjugate entry as
`exp(-%i*t)*sqrt(%i)` (Maxima makes it `(-1)^(1/4)`) times an `exp` phase,
where the `polarform` check fails because the complex `c` leaves sums such as
`atan(2)+atan(1/2)` unreduced; and, through `ev1` (the same code in all
three, outside this workaround), 480 trig-written phases, 120
`(3+4*%i)^(1/4)/5^(1/4)` phases and the 120 hand-normalised answers. Besides
these, Maxima rewrites `(-%i)^(1/3)` as `-%i^(1/3)` and `(-%i)^(1/5)` as
`-%i^(1/5)`, which is not the principal value, so 2,006 answers built with
them are not unitary once simplified and are rejected by all three (a Maxima
convention, the same in every version). The reviewer (2026-11-30) reproduced
these counts from the author's output files, and in a separate run of 342
matrices (three eigenvalue pairs, three eigenvectors, both orders, 19 pairs
of off-diagonal phases: near-unitary ones off by factors down to 1 + 10^-6,
right eigenvalues but not normal, mismatched branches, and tests 7 and 8) found no matrix that is not unitary accepted by any of
the three checks.

In 7D_P09b (Section 7D further, 2026-11-30) the student types an operator
`ans1` with given eigenvalues that is *not* unitary, so `orth_matrixp(ans1)`
is the diagnostic: a unitary `ans1` that the predicate misses gets full marks
in part (a), and part (b) misses the feedback that (a) is unitary. `un1` is
defined in the feedback variables of both prt1 and prt2, and each gets the
three checks as in 7D_P04b (`isop_prepass` from `570da7e`, in each PRT).
Against live (12 random draws, 9,276 answers per version, the Ch7_D bank with
`v = (0, 1)` in (b), plus triangular matrices with phases above the
diagonal): no graded route worse than live or than the pre-pass question in
either PRT; 3,458 (prt1) and 3,523 (prt2) better than live, 1,298 and 1,339
better than pre-pass (unitary answers now sent to the diagnostic instead of
full marks, and in (b) to "(a) is unitary"); live worse than pre-pass on
2,160 and 2,184, all repaired; the predicate never true on a matrix that is
not unitary, in any version (Python, floating point). Of the unitary answers
accepted, 1,137 only by the column-by-column form, 117 only by the `polarform`
check, 1,324 only by the pre-pass check. 96 hand-normalised answers with
`conjugate()` around a root of a non-real number do not finish in 40 s in the
draft or the pre-pass question (live finishes, with "wrong eigenvalues": mark
0 in every version), and 24 more in all three. Unitary answers still missed
by all three: 480 trig-written phases, 652 products whose conjugate entry is
`exp(-%i*t)*sqrt(%i)`, 108 `(3+4*%i)^(1/4)/5^(1/4)` phases, the 96
hand-normalised ones, and 83 unitary answers with the wrong eigenvalues
(part (b) only).

In 7D_P10b no change was made. Its predicate is applied to
`ratsimp(rectform(A + %i*B))`, already in `rectform`, so no root of a
non-real number reaches `_orthogonal_check_matrix`. Against the pre-pass
question (1,156 pairs of self-adjoint matrices, reflections and commuting
pairs written with each phase kind, both PRTs): no route differs. 173
correct pairs are rejected by both (phases that `rectform` turns into
`cos`/`sin` of non-special angles, such as `exp(%i)`, `exp(%i*%pi/7)`,
`(3+4*%i)^(1/4)/5^(1/4)`); on a sample of 23 of them none of the three checks,
applied to the same argument, accepts.

In 7D_P12b (2026-11-30) `orth_matrixp(ans1)` is the "unitary" node of full
marks. Only two of the three checks are used: the column-by-column form and
the pre-pass check (`isop_prepass` from `570da7e`). The `polarform` check is
left out: each entry of `S` mixes the phases of `Sv` and `Sw`, so `polarform`
takes arguments of sums, and with it 134 of 417 answers tried (32%) did not
finish in 40 s and 2 more raised a CAS error; 17 of these live grades
correctly (answers that are not unitary, which live sends to the feedback
that S is not unitary, prt1-4-T), while across 712 answers
that finished it accepted none that the other two reject. With the two
checks, against live and the pre-pass question (12 random draws, 4,896
answers per version: `S = (b v + c w) v^* + phi (-conj(c) v + conj(b) w) w^*`
with phases on `c` and `phi` of each kind, the two kinds on `c` and `phi`,
both multiplied in one, written with `conjugate()`, the question's own
answers, unitary with `conj(b)` or another value, and non-unitary ones): no
route worse than live or pre-pass; 1,548 better than live, 1,404 better than
pre-pass; live worse than pre-pass on 636 and better on 492; no answer that
is not unitary accepted; no timeouts. Of the accepted, 1,404 only by the
column-by-column form. Still rejected by all three versions: 1,692 unitary
answers: 396 with a trig-written phase, 612 with an `exp` phase on one of
`c`, `phi` and a root of a non-real number on the other, 312 with both kinds
multiplied in one phase, 204 with roots on both, 96 with a higher root
(`%i^(1/5)`, `(3+4*%i)^(1/4)/5^(1/4)`) and a plain phase, 24 written with
`conjugate()`, and 48 unitary answers with the wrong value of
`<Sv, v>`.

**Restore.** Once a release whose `_orthogonal_check_matrix` reduces such
conjugate products (for example by applying `rectform` before `conjugate` and
simplifying trigonometric values) is installed: replace each marked
`(P(M) or P(rectform(M)))`, and each marked whole-matrix line
(`some(lambda([MM], P(MM)), [...]) or P(matrixmap(polarform, M)) or <pre-pass check>`),
by `P(M)`; delete the marked definition of the pre-pass check (in 7F_P18b,
7D_P04b, 7D_P09b (both PRTs) and 7D_P12b, `isop_prepass`; in 7B_P03b, `ip_prepass`, `n11`, `n22` and `n12`);
and re-validate. In 7F_P18b this gives `onb: orth_matrixp(BB)`; in 7B_P03b,
`onC: orthonormal_columnsp([e1v, e2v])` and `ogC: orthogonal_columnsp([e1v, e2v])`;
in 7D_P04b, `un1: orth_matrixp(ans1)` (tests 7 and 8 then fail while the
defect remains); in 7D_P09b, `un1: orth_matrixp(ans1)` in prt1 and prt2
(tests 7 and 8 then fail); in 7D_P12b, whose marked line has only two
checks (`some(...) or isop_prepass(ans1)`), `u1: orth_matrixp(ans1)` (tests
8 and 9 then fail).
