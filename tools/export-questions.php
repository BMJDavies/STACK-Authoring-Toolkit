<?php
/**
 * Export questions from Moodle as Moodle XML: the latest version of each.
 *
 * Run it through tools/export-questions.sh, which copies it into the container
 * with the shared library (tools/lib/qbank.php) beside it, and copies the
 * result out.
 *
 *   php export-questions.php <what> (--out=<file> | --split=<dir>)
 *
 * <what> is one of
 *   --quiz=<quizid>                    every question in the quiz, in slot order
 *   --ids=<id>,<id>,...                these questions (any version's id), in this order
 *   --categoryid=<n>, or --course=<shortname> [--bank=<name>] [--category=<name>]
 *                                      every question in the category, in the
 *                                      order they were added (not its subcategories)
 *
 * --out writes one file; --split writes one file per question into <dir>,
 * named from the question name, the form "Import as new version" needs.
 */
define('CLI_SCRIPT', true);
require('/var/www/html/config.php');
require_once($CFG->dirroot . '/question/engine/bank.php');
require_once($CFG->dirroot . '/question/editlib.php'); // get_questions_category(), used by the exporter
// tools/lib/qbank.php, copied beside this script by kit_php.
require(preg_replace('/\.php$/', '_lib.php', __FILE__));

$opts = [];
for ($i = 1; $i < $argc; $i++) {
    if (preg_match('/^--([a-z]+)=(.*)$/', $argv[$i], $m)) $opts[$m[1]] = $m[2];
}
$usage = "Usage: php export-questions.php (--quiz=<id> | --ids=<id,...> | --categoryid=<n> | --course=<shortname> [--bank=..] [--category=..]) (--out=<file> | --split=<dir>)\n";
if (empty($opts['out']) === empty($opts['split'])) {
    echo $usage;
    exit(1);
}

\core\session\manager::set_user(get_admin());

if (!empty($opts['quiz'])) {
    $ids = kit_quiz_question_ids((int)$opts['quiz']);
    $what = "quiz {$opts['quiz']}";
} else if (!empty($opts['ids'])) {
    $ids = [];
    foreach (explode(',', $opts['ids']) as $id) {
        $latest = kit_latest_version_id((int)trim($id));
        if (!$latest) {
            echo "No question with id " . trim($id) . ".\n";
            exit(1);
        }
        $ids[] = $latest;
    }
    $what = count($ids) . " question id(s)";
} else if (!empty($opts['categoryid']) || !empty($opts['course'])) {
    $cat = kit_resolve_category($opts);
    $ids = array_map(fn($q) => (int)$q->questionid, kit_category_questions($cat->id));
    $what = "category {$cat->id} '{$cat->name}'";
} else {
    echo $usage;
    exit(1);
}
$ids = array_values(array_unique($ids));
if (!$ids) {
    echo "No questions in $what.\n";
    exit(1);
}

if (!empty($opts['out'])) {
    $xml = kit_export_xml($ids);
    if ($xml === null) exit(1);
    file_put_contents($opts['out'], $xml);
    echo "Exported " . count($ids) . " question(s) from $what.\n";
    exit(0);
}

$dir = rtrim($opts['split'], '/');
$used = [];
foreach ($ids as $id) {
    $xml = kit_export_xml([$id]);
    if ($xml === null) exit(1);
    $name = $DB->get_field('question', 'name', ['id' => $id]);
    $file = kit_question_filename($name);
    for ($n = 2; isset($used[$file]); $n++) {
        $file = preg_replace('/(_\d+)?\.xml$/', "_$n.xml", $file);
    }
    $used[$file] = true;
    file_put_contents("$dir/$file", $xml);
    echo "  id=$id  $file\n";
}
echo "Exported " . count($ids) . " question(s) from $what, one file each.\n";
