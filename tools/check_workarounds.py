"""The report of tools/check-workarounds.sh, which gives the arguments:

    check_workarounds.py <changelog sources> <target version or ""> \
        <project dir> <kit dir>

<changelog sources> is one or more paths or URLs separated by spaces, tried in
turn until one reads as a change log.
"""

import glob
import json
import os
import re
import subprocess
import sys

# Tags with a recognisable form, found anywhere: iss<n>.
TAG = re.compile(r'\b(iss[0-9]+)\b')
# Where a bare change-log id can be a tag: in a stack-workaround todo block's
# tags, or alone in a /* ... */ comment.
TODO_TAGS = re.compile(r'tags="([^"]*\bstack-workaround\b[^"]*)"')
COMMENT = re.compile(r'/\*\s*([a-z0-9]+(?:-[a-z0-9]+)*)\s*\*/')


def load(source):
    # curl, as the kit's other tools use: Python's own HTTPS fails where its
    # certificates are not installed (python.org builds on macOS).
    if re.match(r'https?://', source):
        r = subprocess.run(['curl', '-fsSL', '--max-time', '30', source],
                           capture_output=True, text=True)
        if r.returncode:
            raise OSError(r.stderr.strip())
        return json.loads(r.stdout)
    with open(source, encoding='utf-8') as f:
        return json.load(f)


def files_to_search(project, kit):
    pats = [f'{project}/content/approved/**/*.xml', f'{project}/content/drafts/**/*.xml',
            f'{project}/style-guide.md', f'{kit}/style-guide.md',
            f'{kit}/tools/*.php', f'{kit}/tools/*.py', f'{kit}/tools/*.sh']
    me = os.path.abspath(__file__)
    for p in pats:
        for f in sorted(glob.glob(p, recursive=True)):
            if os.path.abspath(f) != me and not f.endswith('check-workarounds.sh'):
                yield f


def main():
    sources, target, project, kit = sys.argv[1:5]
    changes, failures = None, []
    for source in sources.split():
        try:
            changes = load(source)['changes']
            break
        except Exception as e:  # noqa: BLE001 - any failure is reported the same way
            failures.append(f'{source}: {e}')
    if changes is None:
        print('Cannot read the change log:')
        for f in failures:
            print(f'  {f}')
        print('Set STACK_CHANGELOG in project.conf to a local copy of agents/changelog.json.')
        return 2
    for f in failures:
        print(f'Not read: {f}')
    print(f'STACK change log: {source}')
    print('Target STACK version: ' + (target or 'unknown (no sources/stack-target in the project; '
                                         'run tools/update-stack-sources.sh)'))
    print()
    by_id = {c['id']: c for c in changes}
    by_issue = {}
    for c in changes:
        if c['issue'] is not None:
            by_issue.setdefault(c['issue'], []).append(c)

    # tag -> {file: count}
    uses = {}

    def count(tag, f):
        rel = os.path.relpath(f, kit)
        uses.setdefault(tag, {}).setdefault(rel, 0)
        uses[tag][rel] += 1

    for f in files_to_search(project, kit):
        with open(f, encoding='utf-8', errors='replace') as fh:
            text = fh.read()
        for m in TAG.finditer(text):
            count(m.group(1), f)
        bare = [t.strip() for m in TODO_TAGS.finditer(text) for t in m.group(1).split(',')]
        bare += [m.group(1) for m in COMMENT.finditer(text)]
        for t in bare:
            if t in by_id and not TAG.fullmatch(t):
                count(t, f)

    # entry id -> (entry, {file: count}); tags with no entry kept apart.
    found, unknown = {}, {}
    for tag, where in sorted(uses.items()):
        if TAG.fullmatch(tag):
            entries = by_issue.get(int(tag[3:]), [])
        else:
            entries = [by_id[tag]]
        if not entries:
            unknown[tag] = where
        for e in entries:
            slot = found.setdefault(e['id'], (e, {}, set()))
            slot[2].add(tag)
            for f, n in where.items():
                slot[1][f] = slot[1].get(f, 0) + n

    ready = 0
    for eid, (e, where, tagset) in found.items():
        v = e['version']
        if v == '':
            state = 'not fixed'
        elif v == 'master':
            state = ('fixed on master, not yet released; if it is contributed Maxima code, '
                     'available now through stack_include_contrib')
        elif v == 'dev':
            state = 'fixed on dev, not yet released'
        else:
            state = f'fixed in release {v}'
        print(f'== {eid} ({e["type"]}, {state}); tags: {", ".join(sorted(tagset))}')
        if e['issue'] is not None:
            print(f'   Issue: https://github.com/maths/moodle-qtype_stack/issues/{e["issue"]}')
        print(f'   {e["description"]}')
        if e['workaround']:
            print(f'   Workaround: {e["workaround"]}')
        print('   Used in:')
        for f, n in sorted(where.items()):
            print(f'     {f} ({n} mentions)')
        if v.isdigit() and target.isdigit() and int(target) >= int(v):
            print('   READY TO REMOVE: restore the plain code where it is used.')
            ready += 1
        print()

    for tag, where in unknown.items():
        print(f'== {tag}: no entry in the change log')
        print('   Draft an upstream suggestion in project/stack-upstream/')
        print('   (stack-upstream skill), or add the drafted entry to STACK. Used in:')
        for f, n in sorted(where.items()):
            print(f'     {f} ({n} mentions)')
        print()

    print(f'{ready} ready to remove.')
    return 0


if __name__ == '__main__':
    sys.exit(main())
