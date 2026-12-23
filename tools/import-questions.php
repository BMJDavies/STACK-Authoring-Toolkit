<?php
/**
 * Import a Moodle XML file into a named question category, with no quiz.
 *
 * Run it through tools/import-questions.sh, which copies it into the container
 * with the shared library (tools/lib/qbank.php) beside it.
 *
 *   php import-questions.php <xml> (--categoryid=<n> | --course=<shortname>
 *       [--bank=<name>] [--category=<name>]) [--create] [--new] [--url=<site>]
 *
 * A question whose name matches one already in the category becomes a new
 * version of it when its content has changed (qbank_importasversion, which
 * STACK requires), and is left alone when it has not; anything else is a new
 * bank entry. --new imports every question as a new entry, as Moodle's own
 * import does. --create makes the course (hidden), bank and category if they
 * are missing.
 */
define('CLI_SCRIPT', true);
require('/var/www/html/config.php');
require_once($CFG->dirroot . '/question/engine/bank.php');
// tools/lib/qbank.php, copied beside this script by kit_php.
require(preg_replace('/\.php$/', '_lib.php', __FILE__));

$opts = [];
$positional = [];
for ($i = 1; $i < $argc; $i++) {
    if (preg_match('/^--([a-z]+)=(.*)$/', $argv[$i], $m)) $opts[$m[1]] = $m[2];
    else if (preg_match('/^--([a-z]+)$/', $argv[$i], $m)) $opts[$m[1]] = true;
    else $positional[] = $argv[$i];
}
$xmlfile = $positional[0] ?? null;
if (!$xmlfile || !file_exists($xmlfile)) {
    echo "Usage: php import-questions.php <xml> (--categoryid=<n> | --course=<shortname> [--bank=<name>] [--category=<name>]) [--create] [--new]\n";
    exit(1);
}
$asnew = !empty($opts['new']);
$siteurl = rtrim($opts['url'] ?? $CFG->wwwroot, '/');

\core\session\manager::set_user(get_admin());
if (!$asnew) kit_require_importasversion();

$cat = kit_resolve_category($opts, !empty($opts['create']));
echo "=== Import into category {$cat->id} '{$cat->name}' (context {$cat->contextid}) ===\n";

$workdir = make_request_directory();
$incoming = kit_split_questions($xmlfile, $workdir);
if ($incoming === null) {
    echo "=== RESULT: FAILED (not well-formed XML) ===\n";
    exit(1);
}
if (!$incoming) {
    echo "No questions in the file.\n";
    exit(1);
}

// Questions already in the category, by name. A name that occurs twice cannot
// be matched, so it is imported as a new entry, with a warning.
$byname = [];
$dupes = [];
foreach (kit_category_questions($cat->id) as $q) {
    if (isset($byname[$q->name])) $dupes[$q->name] = true;
    $byname[$q->name] = $q;
}

$counts = ['new' => 0, 'version' => 0, 'unchanged' => 0, 'failed' => 0];
foreach ($incoming as $item) {
    $name = $item['name'];
    $info = $asnew || isset($dupes[$name]) ? null : ($byname[$name] ?? null);
    if (!$asnew && isset($dupes[$name])) {
        echo "  [WARN] '$name' occurs more than once in the category: importing as a new entry\n";
    }
    if ($info && $info->qtype === $item['qtype']) {
        $changed = kit_changed_fields($info->questionid, $item['file'], $workdir);
        if (!$changed) {
            echo "  Unchanged    id={$info->questionid} v{$info->version} '$name'\n";
            $counts['unchanged']++;
            continue;
        }
        [$newid, $error] = kit_add_version($info->questionid, $item['file']);
        if (!$newid) {
            echo "  FAILED to add a version: '$name': $error\n";
            $counts['failed']++;
            continue;
        }
        $v = $info->version + 1;
        echo "  New version  id={$newid} v{$v} '$name' (changed: " . implode(', ', $changed) . ")\n";
        $counts['version']++;
        continue;
    }
    if ($info) {
        echo "  [WARN] '$name' is a {$info->qtype} in the bank and {$item['qtype']} in the file: a type change cannot be a new version\n";
    }
    $newid = kit_import_new($item['file'], $cat->id, $cat->contextid);
    if (!$newid) {
        echo "  FAILED to import: '$name'\n";
        $counts['failed']++;
        continue;
    }
    echo "  New entry    id={$newid} [{$item['qtype']}] '$name'\n";
    $counts['new']++;
}

$cmid = context::instance_by_id($cat->contextid)->instanceid;
echo "\n{$counts['new']} new, {$counts['version']} new version(s), {$counts['unchanged']} unchanged, {$counts['failed']} failed.\n";
echo "Bank: {$siteurl}/question/edit.php?cmid={$cmid}&cat={$cat->id},{$cat->contextid}\n";
if ($counts['failed']) {
    echo "=== RESULT: {$counts['failed']} question(s) FAILED ===\n";
    exit(1);
}
