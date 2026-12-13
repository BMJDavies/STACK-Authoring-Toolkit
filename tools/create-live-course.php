<?php
/**
 * Create a course you will actually publish questions into, give it a question
 * bank, and print the COURSES line to add to project/project.conf.
 *
 * Idempotent: reuses an existing course with the same shortname.
 *
 * Usage:
 *   tools/moodle-php.sh create-live-course.php \
 *       --key=alg --shortname="Algebra 1" --fullname="Algebra 1 (interactive)"
 *
 *   --key       short handle you will pass to push-live.sh as --course=<key>
 *   --shortname Moodle course shortname (must be unique on the site)
 *   --fullname  Moodle course full name (defaults to shortname)
 *   --visible   0 or 1 (default 0, i.e. hidden while you build it)
 */

define('CLI_SCRIPT', true);
require('/var/www/html/config.php');
require_once($CFG->dirroot . '/course/lib.php');
require_once($CFG->dirroot . '/course/modlib.php');
// tools/lib/qbank.php, copied beside this script by tools/moodle-php.sh.
require(preg_replace('/\.php$/', '_lib.php', __FILE__));

global $DB, $CFG;
$admin = get_admin();
\core\session\manager::set_user($admin);

$opts = [];
for ($i = 1; $i < $argc; $i++) {
    if (preg_match('/^--([a-z]+)=(.*)$/i', $argv[$i], $m)) $opts[$m[1]] = $m[2];
}

if (empty($opts['key']) || empty($opts['shortname'])) {
    echo "Usage: php create-live-course.php --key=<handle> --shortname=\"...\" [--fullname=\"...\"] [--visible=0|1]\n";
    exit(1);
}

$key       = $opts['key'];
$shortname = $opts['shortname'];
$fullname  = $opts['fullname'] ?? $shortname;
$visible   = isset($opts['visible']) ? (int)$opts['visible'] : 0;

// Course, question bank activity and a category inside it: tools/lib/qbank.php.
$course = kit_ensure_course($shortname);
if ($course) {
    echo "course EXISTS   id={$course->id}  {$shortname}\n";
} else {
    $course = kit_ensure_course($shortname, true, $fullname, $visible);
}
[$cmid] = kit_ensure_qbank($course, "{$shortname} question bank", true);
$contextid = context_module::instance($cmid)->id;
$cat = kit_ensure_category($contextid, "{$shortname} questions", true);
$categoryid = $cat->id;
echo "qbank           cmid={$cmid}\ncategory        categoryid={$categoryid}\n";

$label = str_replace(' ', '_', $shortname);

echo "\n=========================================================\n";
echo "Add this to COURSES in project/project.conf (space-separated list):\n\n";
echo "  {$key}:{$course->id}:{$categoryid}:{$contextid}:{$label}\n\n";
echo "Then push with:  tools/push-live.sh <xml> <quiz-id> --course={$key}\n";
echo "Course page: {$CFG->wwwroot}/course/view.php?id={$course->id}\n";
