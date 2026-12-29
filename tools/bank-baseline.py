#!/usr/bin/env python3
"""Baseline every question of a split bank, resumably: the triage's evidence.

    tools/bank-baseline.py <split dir> <baseline dir> [--limit N]

<split dir> is what tools/extract-question.py --split wrote: one file per
question and index.tsv. For each STACK question it runs tools/api-check.sh,
tools/render-sweep.sh, tools/audit-test-inputs.sh and tools/audit-draft.py,
and keeps their output in <baseline dir>/<file>.txt. A question that already
has its .txt is skipped, so a run that stops can simply be started again.
--limit stops after N questions, to keep each run inside a tool's time limit
(under emulation a question takes 10 to 30 seconds).

Then it writes <baseline dir>/baseline.tsv, one row per question done so far:

    n file type api tests min_tests seeds prts nodes empty_false no_solution
    sweep hardcoded audit_fail name

api is PASS, FAIL, ERROR or NOTEST (from api-check.sh), "-" for a question
that is not STACK. FAIL and ERROR are broken questions: the pipeline lists
them and leaves them alone. ERROR counts only while the API still answers;
an ERROR with the API down, no verdict, or an api-check.sh exit other than 0
or 1 is an infrastructure failure, not the question's: its .txt is not
written, so the next run retries it, and the run stops there.

min_tests is the fewest tests that could reach every route through the
largest PRT (its nodes plus one, and at least two). empty_false counts
terminal false branches with no feedback and no_solution is 1 for no worked
solution (both from audit-draft.py); sweep is the number of render-sweep
flags, or "error" if the API could not render; hardcoded the number of
hard-coded test inputs.

Needs the STACK API (docs/SETUP.md, section 8). Exit 0 = every question is in
baseline.tsv; 1 = some are still to do (run it again); 2 = bad arguments;
3 = stopped on an infrastructure error (fix the API, then run it again).
"""
import argparse
import os
import re
import subprocess
import sys
import urllib.error
import urllib.request
import xml.etree.ElementTree as ET

TOOLS = os.path.dirname(os.path.abspath(__file__))
COLUMNS = ["n", "file", "type", "api", "tests", "min_tests", "seeds", "prts", "nodes", "empty_false",
           "no_solution", "sweep", "hardcoded", "audit_fail", "name"]


def run(cmd):
    p = subprocess.run(cmd, capture_output=True, text=True)
    return p.returncode, p.stdout + p.stderr


def api_up():
    """True if the API answers a trivial render, as api-check.sh tests it."""
    req = urllib.request.Request(
        "http://localhost:3080/render", method="POST", headers={"Content-Type": "application/json"},
        data=b'{"questionDefinition":"<quiz><question type=\\"stack\\"></question></quiz>"}')
    try:
        urllib.request.urlopen(req, timeout=5)
    except urllib.error.HTTPError:
        return True
    except Exception:
        return False
    return True


def baseline_one(path):
    """Run the four tools on one file; return the text to keep, or None and
    api-check's output if the API itself failed."""
    parts = []
    for label, cmd in [
            ("api-check", [os.path.join(TOOLS, "api-check.sh"), path]),
            ("render-sweep", [os.path.join(TOOLS, "render-sweep.sh"), path]),
            ("audit-test-inputs", [os.path.join(TOOLS, "audit-test-inputs.sh"), path]),
            ("audit-draft", [sys.executable, os.path.join(TOOLS, "audit-draft.py"), path])]:
        code, out = run(cmd)
        if label == "api-check" and (code not in (0, 1) or not re.search(r"^\[(PASS|FAIL|NOTEST|ERROR)\]", out, re.M)
                                     or (re.search(r"^\[ERROR\]", out, re.M) and not api_up())):
            return None, out
        parts.append(f"=== {label} (exit {code})\n{out.rstrip()}\n")
    return "\n".join(parts), None


def summarise(row, path, text):
    n, fname, qtype, _category, name = row
    q = ET.parse(path).getroot().find("question")
    least = max([2] + [len(prt.findall("node")) + 1 for prt in q.findall("prt")])
    counts = [str(len(q.findall("qtest"))), str(least)] + [
        str(len(q.findall(t))) for t in ("deployedseed", "prt", "prt/node")]
    if text is None:
        return [n, fname, qtype, "-"] + counts + ["-"] * 5 + [name]
    section = dict(re.findall(r"=== (\S+) \(exit -?\d+\)\n(.*?)(?=\n=== |\Z)", text, re.S))
    api = re.search(r"^\[(PASS|FAIL|ERROR|NOTEST)\]", section.get("api-check", ""), re.M)
    sweep_exit = re.search(r"=== render-sweep \(exit (-?\d+)\)", text).group(1)
    sweep = "error" if sweep_exit == "2" else str(section.get("render-sweep", "").count("    FLAG"))
    hard = len([l for l in section.get("audit-test-inputs", "").splitlines() if "\t" in l])
    audit = section.get("audit-draft", "").splitlines()
    empty = sum(1 for l in audit if l.startswith("WARN") and "terminal false branch" in l)
    nosol = sum(1 for l in audit if l.startswith("WARN") and "no worked solution" in l)
    fails = sum(1 for l in audit if l.startswith("FAIL"))
    return ([n, fname, qtype, api.group(1) if api else "ERROR"] + counts
            + [str(empty), str(nosol), sweep, str(hard), str(fails), name])


def main():
    p = argparse.ArgumentParser(description=__doc__.splitlines()[0])
    p.add_argument("split_dir")
    p.add_argument("baseline_dir")
    p.add_argument("--limit", type=int, default=0)
    args = p.parse_args()
    index = os.path.join(args.split_dir, "index.tsv")
    if not os.path.isfile(index):
        print(f"No {index}: run tools/extract-question.py --split first.", file=sys.stderr)
        return 2
    os.makedirs(args.baseline_dir, exist_ok=True)
    with open(index, encoding="utf-8") as f:
        rows = [l.rstrip("\n").split("\t") for l in f][1:]

    done, infra = 0, None
    for row in rows:
        fname, qtype = row[1], row[2]
        out = os.path.join(args.baseline_dir, fname[:-4] + ".txt")
        if qtype != "stack" or os.path.exists(out):
            continue
        if args.limit and done >= args.limit:
            break
        print(f"{row[0]:>4} {row[4]}", file=sys.stderr, flush=True)
        text, infra = baseline_one(os.path.join(args.split_dir, fname))
        if text is None:
            break
        with open(out, "w", encoding="utf-8") as f:
            f.write(text)
        done += 1

    table, todo = [COLUMNS], 0
    for row in rows:
        path = os.path.join(args.split_dir, row[1])
        out = os.path.join(args.baseline_dir, row[1][:-4] + ".txt")
        if row[2] != "stack":
            table.append(summarise(row, path, None))
        elif os.path.exists(out):
            with open(out, encoding="utf-8") as f:
                table.append(summarise(row, path, f.read()))
        else:
            todo += 1
    with open(os.path.join(args.baseline_dir, "baseline.tsv"), "w", encoding="utf-8") as f:
        f.write("\n".join("\t".join(r) for r in table) + "\n")
    count = lambda v: sum(1 for r in table[1:] if r[3] == v)
    print(f"--- {len(table) - 1} of {len(rows)} in baseline.tsv: {count('PASS')} PASS, "
          f"{count('FAIL') + count('ERROR')} broken, {count('NOTEST')} no tests run, "
          f"{count('-')} not STACK; {todo} to do ---", flush=True)
    if infra is not None:
        print(f"--- STOPPED: infrastructure error on {fname}, not a verdict on the question. "
              f"Nothing was written for it; fix the API and run again. api-check.sh said:\n"
              f"{infra.rstrip()}", file=sys.stderr)
        return 3
    return 1 if todo else 0


if __name__ == "__main__":
    sys.exit(main())
