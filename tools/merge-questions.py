#!/usr/bin/env python3
"""Put a bank split by extract-question.py --split back into one Moodle XML file.

    tools/merge-questions.py <dir>/index.tsv -o <out>.xml [--from <dir>]... [--into <category>]

Questions are written in the index's order, each under the category the
index gives it, with a category entry wherever the category changes, as a
Moodle category export has. Each question is taken from the first --from
folder that has its file (for example the improved copies first, then the
originals), and from the index's own folder if none does. Questions are
copied byte for byte.

--into puts the whole bank under a new category, keeping its subcategories:
"$course$/top/Algebra" becomes "<category>/Algebra". Import the result with
"Get category from file" ticked and Moodle creates the categories, leaving
the originals untouched.

Prints how many questions came from each folder. Exit 0 = written, 1 = a file
is missing or not well-formed, 2 = the index cannot be read.
"""
import argparse
import os
import re
import sys
import xml.etree.ElementTree as ET
from xml.sax.saxutils import escape

HIDDEN = re.compile(r"<!--.*?-->|<!\[CDATA\[.*?\]\]>", re.DOTALL)
BLOCK = re.compile(r"<question\b[^>]*>.*?</question>", re.DOTALL)
TOP = re.compile(r"^(\$[a-z]+\$/)?top(/|$)")


def question_block(path):
    with open(path, encoding="utf-8") as f:
        source = f.read()
    ET.fromstring(source.encode("utf-8"))
    masked = HIDDEN.sub(lambda m: " " * len(m.group()), source)
    blocks = [m for m in BLOCK.finditer(masked)
              if not masked[m.start():m.end()].startswith('<question type="category"')]
    if len(blocks) != 1:
        raise ValueError(f"{len(blocks)} questions, expected one")
    return source[blocks[0].start():blocks[0].end()]


def category_entry(path):
    return ('  <question type="category">\n    <category>\n'
            f'      <text>{escape(path)}</text>\n    </category>\n  </question>\n\n')


def main():
    p = argparse.ArgumentParser(description=__doc__.splitlines()[0])
    p.add_argument("index")
    p.add_argument("-o", "--output", required=True)
    p.add_argument("--from", dest="dirs", action="append", default=[],
                   help="folder to take a question from, if it has the file; repeatable, first wins")
    p.add_argument("--into", help="new category to put the whole bank under")
    args = p.parse_args()

    dirs = args.dirs + [os.path.dirname(os.path.abspath(args.index))]
    out = ['<?xml version="1.0" encoding="UTF-8"?>\n<quiz>\n']
    counts = {d: 0 for d in dirs}
    current = None
    try:
        with open(args.index, encoding="utf-8") as f:
            rows = [line.rstrip("\n").split("\t") for line in f][1:]
    except OSError as e:
        print(f"Cannot read the index: {e}", file=sys.stderr)
        return 2
    for row in rows:
        if len(row) < 5:
            continue
        fname, category = row[1], row[3]
        if args.into:
            category = args.into.rstrip("/") + ("/" + TOP.sub("", category) if TOP.sub("", category) else "")
        if category and category != current:
            out.append(category_entry(category))
            current = category
        src = next((d for d in dirs if os.path.isfile(os.path.join(d, fname))), None)
        if src is None:
            print(f"Missing: {fname}", file=sys.stderr)
            return 1
        try:
            out.append("  " + question_block(os.path.join(src, fname)) + "\n\n")
        except (ET.ParseError, ValueError) as e:
            print(f"{os.path.join(src, fname)}: {e}", file=sys.stderr)
            return 1
        counts[src] += 1
    out.append("</quiz>\n")
    with open(args.output, "w", encoding="utf-8") as f:
        f.write("".join(out))
    for d, n in counts.items():
        if n:
            print(f"{n:4} from {d}", file=sys.stderr)
    print(f"Wrote {sum(counts.values())} questions to {args.output}", file=sys.stderr)
    return 0


if __name__ == "__main__":
    sys.exit(main())
