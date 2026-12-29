#!/usr/bin/env python3
"""Copy one question out of a file of several into a Moodle XML file of its own.

    tools/extract-question.py <file>.xml <question-name> [-o <out>.xml]
    tools/extract-question.py <file>.xml --list
    tools/extract-question.py <file>.xml --split <dir>

The kit keeps a whole unit in one file, but some jobs want a single
question: sharing it, importing it by hand through the question bank, or
Moodle's "Import as new version", which accepts a file holding exactly one
question. With no -o the result goes to standard output.

--split writes every question, description items included, to
<dir>/NNN-<name>.xml, numbered in file order, and lists them in
<dir>/index.tsv (number, file, type, category, name), the category being the
one the export put the question in. tools/merge-questions.py reads that index
to put a bank back together.

The question is copied byte for byte, so CDATA, comments inside it and
whitespace are kept exactly. No category entry is written: the importer puts
the question in whatever category you choose. Exit 0 = written, 1 = the name
was not found or the file is not well-formed.
"""
import argparse
import os
import re
import sys
import xml.etree.ElementTree as ET

# Comments and CDATA can hold text that looks like a tag; mask them before
# searching so a "</question>" inside question text cannot end a block.
HIDDEN = re.compile(r"<!--.*?-->|<!\[CDATA\[.*?\]\]>", re.DOTALL)
BLOCK = re.compile(r"<question\b[^>]*>.*?</question>", re.DOTALL)


def questions(source):
    """Yield (name, type, text) for each question, in file order."""
    masked = HIDDEN.sub(lambda m: " " * len(m.group()), source)
    for m in BLOCK.finditer(masked):
        text = source[m.start():m.end()]
        el = ET.fromstring(text)
        name = el.findtext("name/text") or ""
        yield name.strip(), el.get("type", ""), text


def slug(name):
    return re.sub(r"[^a-z0-9]+", "-", name.lower()).strip("-")[:40] or "question"


def split(source, found, outdir):
    """Write each question to its own file, and the index. Returns 0."""
    os.makedirs(outdir, exist_ok=True)
    width = max(3, len(str(len(found))))
    category, rows, n = "", [], 0
    for name, qtype, text in found:
        if qtype == "category":
            category = (ET.fromstring(text).findtext("category/text") or "").strip()
            continue
        n += 1
        fname = f"{n:0{width}d}-{slug(name)}.xml"
        with open(os.path.join(outdir, fname), "w", encoding="utf-8") as f:
            f.write('<?xml version="1.0" encoding="UTF-8"?>\n<quiz>\n' + text + "\n</quiz>\n")
        rows.append("\t".join([str(n), fname, qtype, category, name.replace("\t", " ")]))
    with open(os.path.join(outdir, "index.tsv"), "w", encoding="utf-8") as f:
        f.write("n\tfile\ttype\tcategory\tname\n" + "\n".join(rows) + "\n")
    print(f"Wrote {n} questions and index.tsv to {outdir}", file=sys.stderr)
    return 0


def main():
    p = argparse.ArgumentParser(description=__doc__.splitlines()[0])
    p.add_argument("file")
    p.add_argument("name", nargs="?", help="the question's <name>, exactly")
    p.add_argument("-o", "--output", help="file to write (default: stdout)")
    p.add_argument("--list", action="store_true",
                   help="list the question names in the file and stop")
    p.add_argument("--split", metavar="DIR",
                   help="write every question to its own file in DIR, with index.tsv")
    args = p.parse_args()

    with open(args.file, encoding="utf-8") as f:
        source = f.read()
    try:
        ET.fromstring(source.encode("utf-8"))
        found = list(questions(source))
    except ET.ParseError as e:
        print(f"{args.file}: not well-formed XML: {e}", file=sys.stderr)
        return 1

    if args.split:
        return split(source, found, args.split)
    if args.list or not args.name:
        for name, qtype, _ in found:
            if qtype != "category":
                print(f"{name}  ({qtype})")
        return 0 if args.list else 1

    matches = [q for q in found if q[0] == args.name]
    if not matches:
        near = [q[0] for q in found if args.name.lower() in q[0].lower()]
        print(f"No question named '{args.name}' in {args.file}.",
              file=sys.stderr)
        if near:
            print("Did you mean: " + ", ".join(near), file=sys.stderr)
        else:
            print("Use --list to see the names.", file=sys.stderr)
        return 1
    if len(matches) > 1:
        print(f"{len(matches)} questions are named '{args.name}'; "
              "writing the first.", file=sys.stderr)

    out = ('<?xml version="1.0" encoding="UTF-8"?>\n<quiz>\n'
           + matches[0][2] + "\n</quiz>\n")
    if args.output:
        with open(args.output, "w", encoding="utf-8") as f:
            f.write(out)
        print(f"Wrote {args.name} to {args.output}", file=sys.stderr)
    else:
        sys.stdout.write(out)
    return 0


if __name__ == "__main__":
    sys.exit(main())
