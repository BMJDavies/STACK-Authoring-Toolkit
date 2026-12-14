<?php
/**
 * List, export or import a question bank's categories, for working on a whole
 * bank rather than one quiz (pipelines/bank-improve/pipeline.md).
 *
 *   php question-bank.php list [--courseid=<n>]
 *   php question-bank.php export <categoryid> <outfile>
 *   php question-bank.php import <file> --categoryid=<n>
 *   php question-bank.php update <file> --categoryid=<n> [--dry-run] [--create-missing]
 *
 * list: every question category, or a course's (its own bank and, on Moodle
 * 5, its shared banks), with id, context, path and number of questions.
 *
 * export: the category and every subcategory, latest version of each
 * question, as one Moodle XML file with a category entry before each
 * category's questions: what the question bank's Export page writes with
 * "Write category to file" and "Write context to file" ticked. To export a
 * course's whole bank, export its "top" category. Hidden questions are left
 * out, as Moodle's own export does.
 *
 * import: imports a file's questions as new questions, creating the
 * categories the file names ("Get category from file"). --categoryid is any
 * category in the bank to import into: it gives the context, and takes any
 * question that comes before the file's first category entry. Nothing is
 * versioned or replaced. Use it for a copy of a bank under a new category
 * name (tools/merge-questions.py --into); with the old names, Moodle adds
 * the questions beside the originals.
 *
 * update: adds each question in the file as a new version of the question it
 * improves, through qbank_importasversion, as push-to-live.php does for a
 * quiz. The match is within the tree of --categoryid: by the category entry
 * before the question (as export wrote it) and its idnumber, or else its name;
 * with no category entry, by name anywhere in the tree. A question whose
 * content is unchanged is left alone. Not found, ambiguous (more than one
 * match), hidden or of a different type: reported and skipped. With
 * --create-missing, a question not found in an existing category is imported
 * there as new. --dry-run reports what would happen and writes nothing.
 * Needs tools/lib/publish.php beside this script as question-bank_lib.php.
 *
 * Direction is explicit; this never deletes anything. Ask the user before
 * running import or update: they write to Moodle.
 *
 * Usage (from the kit's root folder):
 *   docker cp tools/question-bank.php <container>:/tmp/question-bank.php
 *   docker exec <container> php /tmp/question-bank.php list --courseid=2
 *   docker exec <container> php /tmp/question-bank.php export 14 /tmp/bank.xml
 *   docker cp <container>:/tmp/bank.xml project/sources/<bank>/export.xml
 *   docker cp tools/lib/publish.php <container>:/tmp/question-bank_lib.php
 *   docker exec <container> php /tmp/question-bank.php update /tmp/improved.xml --categoryid=14 --dry-run
 */

define('CLI_SCRIPT', true);
require('/var/www/html/config.php');
require_once($CFG->dirroot . '/question/engine/bank.php');
require_once($CFG->dirroot . '/question/format/xml/format.php');
require_once($CFG->dirroot . '/question/editlib.php'); // get_questions_category(), used by the exporter
require_once($CFG->libdir . '/questionlib.php');

global $DB;

$command = $argv[1] ?? '';
$positional = [];
$opts = [];
for ($i = 2; $i < $argc; $i++) {
    if (preg_match('/^--([\w-]+)(?:=(.*))?$/', $argv[$i], $m)) {
        $opts[$m[1]] = $m[2] ?? true;
    } else {
        $positional[] = $argv[$i];
    }
}

function usage() {
    echo "Usage: php question-bank.php list [--courseid=<n>]\n";
    echo "       php question-bank.php export <categoryid> <outfile>\n";
    echo "       php question-bank.php import <file> --categoryid=<n>\n";
    echo "       php question-bank.php update <file> --categoryid=<n> [--dry-run] [--create-missing]\n";
    exit(1);
}

\core\session\manager::set_user(get_admin());

// The category's path from its context's top, as "top/Parent/Child".
function category_path($category) {
    global $DB;
    $names = [];
    while ($category) {
        array_unshift($names, $category->name);
        $category = $category->parent ? $DB->get_record('question_categories', ['id' => $category->parent]) : null;
    }
    return implode('/', $names);
}

// The course a category's context belongs to, or the site.
function category_course($context) {
    $coursecontext = $context->get_course_context(false);
    return $coursecontext ? get_course($coursecontext->instanceid) : get_site();
}

if ($command === 'list') {
    $where = '';
    $params = [];
    if (!empty($opts['courseid'])) {
        // The course's own context and the contexts below it (a Moodle 5 qbank module).
        $path = context_course::instance((int)$opts['courseid'])->path;
        $where = 'WHERE ctx.path = :path OR ' . $DB->sql_like('ctx.path', ':below');
        $params = ['path' => $path, 'below' => $path . '/%'];
    }
    $rows = $DB->get_records_sql(
        "SELECT qc.*, (SELECT COUNT(1) FROM {question_bank_entries} qbe
                        WHERE qbe.questioncategoryid = qc.id) AS entries
           FROM {question_categories} qc
           JOIN {context} ctx ON ctx.id = qc.contextid
         $where
       ORDER BY qc.contextid, qc.parent, qc.sortorder, qc.name", $params);
    if (!$rows) {
        echo "No question categories found.\n";
        exit(1);
    }
    printf("%6s %6s  %7s  %-30s  %s\n", 'id', 'ctx', 'entries', 'context', 'path');
    foreach ($rows as $r) {
        $ctxname = context::instance_by_id($r->contextid)->get_context_name(false, true);
        printf("%6d %6d  %7d  %-30s  %s\n", $r->id, $r->contextid, $r->entries,
            core_text::substr($ctxname, 0, 30), category_path($r));
    }
    exit(0);
}

if ($command === 'export') {
    $categoryid = (int)($positional[0] ?? 0);
    $outfile = $positional[1] ?? null;
    if (!$categoryid || !$outfile) usage();
    $category = $DB->get_record('question_categories', ['id' => $categoryid]);
    if (!$category) {
        echo "No question category $categoryid. Run: php question-bank.php list\n";
        exit(1);
    }
    $context = context::instance_by_id($category->contextid);

    // Unlike sync-from-moodle.php, set the category and no questions: the
    // exporter then takes every question in it and its subcategories.
    $format = new qformat_xml();
    $format->setContexts([$context]);
    $format->setCategory($category);
    $format->setCourse(category_course($context));
    $format->setCattofile(true);
    $format->setContexttofile(true);
    if (!$format->exportpreprocess()) {
        echo "Export preprocess failed.\n";
        exit(1);
    }
    $xml = $format->exportprocess(false);
    file_put_contents($outfile, $xml);
    $n = substr_count($xml, '<question type=') - substr_count($xml, '<question type="category">');
    echo "Exported $n question(s) from " . category_path($category) . " to $outfile\n";
    exit(0);
}

if ($command === 'import') {
    $file = $positional[0] ?? null;
    $categoryid = (int)($opts['categoryid'] ?? 0);
    if (!$file || !$categoryid) usage();
    if (!is_readable($file)) {
        echo "Cannot read $file\n";
        exit(1);
    }
    $category = $DB->get_record('question_categories', ['id' => $categoryid]);
    if (!$category) {
        echo "No question category $categoryid. Run: php question-bank.php list\n";
        exit(1);
    }
    $context = context::instance_by_id($category->contextid);

    $format = new qformat_xml();
    $format->setContexts([$context]);
    $format->setCategory($category);
    $format->setCourse(category_course($context));
    $format->setFilename($file);
    $format->setCatfromfile(true);
    $format->setContextfromfile(true);
    $format->setMatchgrades('error');
    $format->setStoponerror(true);
    $format->displayprogress = false;
    ob_start();
    $ok = $format->importpreprocess() && $format->importprocess() && $format->importpostprocess();
    $raw = ob_get_clean();
    if (!$ok) {
        echo html_entity_decode(strip_tags($raw), ENT_QUOTES | ENT_HTML5, 'UTF-8') . "\n";
        echo "Import failed.\n";
        exit(1);
    }
    echo "Imported " . count($format->questionids) . " question(s) from $file\n";
    exit(0);
}

if ($command === 'update') {
    $file = $positional[0] ?? null;
    $categoryid = (int)($opts['categoryid'] ?? 0);
    if (!$file || !$categoryid) usage();
    $dryrun = !empty($opts['dry-run']);
    $root = $DB->get_record('question_categories', ['id' => $categoryid]);
    if (!$root) {
        echo "No question category $categoryid. Run: php question-bank.php list\n";
        exit(1);
    }
    require(preg_replace('/\.php$/', '_lib.php', __FILE__));
    kit_require_importasversion();
    $workdir = make_request_directory();
    $incoming = kit_split_questions($file, $workdir);
    if ($incoming === null) {
        echo "$file is not well-formed XML.\n";
        exit(1);
    }

    // The tree under --categoryid, keyed by path as a file writes it
    // ("top/A/B", a "/" in a name doubled).
    $tree = [];
    $todo = [$root];
    while ($c = array_shift($todo)) {
        $tree[$c->id] = $c;
        array_push($todo, ...array_values($DB->get_records('question_categories', ['parent' => $c->id])));
    }
    $bypath = [];
    foreach ($tree as $c) {
        $names = [];
        for ($p = $c; $p; $p = $p->parent ? $DB->get_record('question_categories', ['id' => $p->parent]) : null) {
            array_unshift($names, str_replace('/', '//', $p->name));
        }
        $bypath[implode('/', $names)] = $c;
    }

    // The latest version of every question in the tree.
    [$insql, $params] = $DB->get_in_or_equal(array_keys($tree));
    $entries = $DB->get_records_sql(
        "SELECT qv.id, qbe.questioncategoryid AS categoryid, qbe.idnumber, qv.version, qv.status,
                q.id AS questionid, q.name, q.qtype
           FROM {question_bank_entries} qbe
           JOIN {question_versions} qv ON qv.questionbankentryid = qbe.id
           JOIN {question} q ON q.id = qv.questionid
          WHERE qbe.questioncategoryid $insql
                AND qv.version = (SELECT MAX(v2.version) FROM {question_versions} v2
                                   WHERE v2.questionbankentryid = qbe.id)", $params);

    echo ($dryrun ? "=== Dry run: nothing is written ===\n" : '') . "Update in " . category_path($root) . "\n";
    $count = ['new version' => 0, 'unchanged' => 0, 'created' => 0, 'not found' => 0, 'skipped' => 0, 'failed' => 0];
    $would = $dryrun ? 'Would add' : 'Added';
    foreach ($incoming as $item) {
        $name = $item['name'];
        $category = null;
        if ($item['category'] !== '') {
            $category = $bypath[preg_replace('/^\$\w+\$\//', '', $item['category'])] ?? null;
            if (!$category) {
                echo "  Not found (category {$item['category']} is not under " . category_path($root) . "): $name\n";
                $count['not found']++;
                continue;
            }
        }
        $match = function($e) use ($category, $name) {
            return (!$category || $e->categoryid == $category->id) && $e->name === $name;
        };
        if ($item['idnumber'] !== '') {
            $byid = array_filter($entries, function($e) use ($category, $item) {
                return (!$category || $e->categoryid == $category->id) && $e->idnumber === $item['idnumber'];
            });
            $found = $byid ?: array_filter($entries, $match);
        } else {
            $found = array_filter($entries, $match);
        }

        if (count($found) > 1) {
            $where = array_map(function($e) use ($tree) { return category_path($tree[$e->categoryid]); }, $found);
            echo "  Ambiguous (" . count($found) . " matches, in " . implode('; ', $where) . "): $name\n";
            $count['skipped']++;
            continue;
        }
        if (!$found) {
            if (empty($opts['create-missing']) || !$category) {
                echo "  Not found" . ($category ? '' : ' (no category entry in the file)') . ": $name\n";
                $count['not found']++;
                continue;
            }
            if (!$dryrun && !kit_import_new($item['file'], $category->id, $category->contextid)) {
                echo "  FAILED to import: $name\n";
                $count['failed']++;
                continue;
            }
            echo "  " . ($dryrun ? 'Would create' : 'Created') . " in " . category_path($category) . ": $name\n";
            $count['created']++;
            continue;
        }
        $e = reset($found);
        if ($e->status === 'hidden' || $e->qtype !== $item['qtype']) {
            echo "  Skipped (" . ($e->status === 'hidden' ? 'hidden in Moodle' : "type {$e->qtype} in Moodle, {$item['qtype']} in the file") . "): $name\n";
            $count['skipped']++;
            continue;
        }
        $changed = kit_changed_fields($e->questionid, $item['file'], $workdir);
        if (!$changed) {
            echo "  Unchanged (v{$e->version}): $name\n";
            $count['unchanged']++;
            continue;
        }
        if (!$dryrun) {
            [$newid, $error] = kit_add_version($e->questionid, $item['file']);
            if (!$newid) {
                echo "  FAILED to add a version: $name: $error\n";
                $count['failed']++;
                continue;
            }
        }
        echo "  $would v" . ($e->version + 1) . " (changed: " . implode(', ', $changed) . "): $name\n";
        $count['new version']++;
    }
    echo "\n" . implode(', ', array_map(function($k, $v) { return "$k: $v"; }, array_keys($count), $count)) . "\n";
    exit($count['failed'] || $count['not found'] || $count['skipped'] ? 1 : 0);
}

usage();
