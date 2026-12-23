<?php
/**
 * The kit's shared question-bank code, for the PHP scripts that run inside the
 * Moodle container: import (a new entry, or a new version of a question that is
 * already there), export, and finding, checking or creating a course's question
 * bank and its categories.
 *
 * Shell wrappers copy this file into the container beside the script, as
 * <script>_lib.php (kit_php in tools/lib/project.sh). Requires Moodle's
 * config.php to have been loaded already. Moodle 5.0 or later: question banks
 * are activity modules (mod_qbank).
 */
require_once($CFG->dirroot . '/question/format/xml/format.php');
require_once($CFG->libdir . '/questionlib.php');

// STACK 4.13 requires qbank_importasversion, but a site admin can disable it.
function kit_require_importasversion() {
    global $CFG;
    $file = $CFG->dirroot . '/question/bank/importasversion/classes/importer.php';
    if (!file_exists($file) || !\core\plugininfo\qbank::is_plugin_enabled('qbank_importasversion')) {
        echo "The qbank_importasversion plugin is missing or disabled on this site.\n";
        echo "Enable it under Site administration > Plugins > Question bank plugins, then re-run.\n";
        exit(1);
    }
    require_once($file);
}

// Split an XML file into one file per question, in file order: a list of
// ['name', 'qtype', 'file', 'idnumber', 'category'], where category is the
// text of the last category entry before it, or ''. The plugin imports a file
// that holds exactly one question. DOM keeps CDATA sections as they are. Null
// if not well-formed.
function kit_split_questions($xmlpath, $workdir) {
    $doc = new DOMDocument();
    if (!@$doc->load($xmlpath)) {
        return null;
    }
    $incoming = [];
    $category = '';
    foreach ($doc->documentElement->childNodes as $node) {
        if (!($node instanceof DOMElement) || $node->nodeName !== 'question') continue;
        $qtype = $node->getAttribute('type');
        if ($qtype === 'category') {
            $category = trim($node->getElementsByTagName('text')->item(0)->textContent ?? '');
            continue;
        }
        $name = '';
        foreach ($node->getElementsByTagName('name') as $n) {
            $name = trim($n->textContent);
            break;
        }
        $idnumber = '';
        foreach ($node->childNodes as $c) {
            if ($c instanceof DOMElement && $c->nodeName === 'idnumber') $idnumber = trim($c->textContent);
        }
        $one = new DOMDocument('1.0', 'UTF-8');
        $one->appendChild($one->createElement('quiz'))->appendChild($one->importNode($node, true));
        $file = $workdir . '/q' . count($incoming) . '.xml';
        $one->save($file);
        $incoming[] = ['name' => $name, 'qtype' => $qtype, 'file' => $file,
                       'idnumber' => $idnumber, 'category' => $category];
    }
    return $incoming;
}

// The latest version of each question in a quiz, keyed by name: slot,
// reference, bank entry, question id, type and version number.
function kit_quiz_questions($quizid) {
    global $DB;
    $rows = $DB->get_records_sql(
        'SELECT qs.id AS slot_id, qs.page, qr.id AS ref_id,
                qr.questionbankentryid AS bankentryid,
                q.id AS questionid, q.name, q.qtype, qv.version
           FROM {quiz_slots} qs
           JOIN {question_references} qr ON qr.itemid = qs.id
                AND qr.component = \'mod_quiz\' AND qr.questionarea = \'slot\'
           JOIN {question_versions} qv ON qv.questionbankentryid = qr.questionbankentryid
           JOIN {question} q ON q.id = qv.questionid
          WHERE qs.quizid = :quizid
                AND qv.version = (SELECT MAX(v2.version) FROM {question_versions} v2
                                   WHERE v2.questionbankentryid = qr.questionbankentryid)',
        ['quizid' => $quizid]);
    $byname = [];
    foreach ($rows as $r) {
        $byname[$r->name] = $r;
    }
    return $byname;
}

// Read a one-question XML file the way the importer will, as an array that can
// be compared field by field. Empty values are dropped, so a field Moodle
// writes out empty and the author left out compare equal. A field ending in
// "itemid" is a draft file area, new on every read, so its files' hashes are
// compared instead.
function kit_read_question_file($file) {
    global $USER;
    $f = new qformat_xml();
    // Only for comparison: the importer's own messages come when the file is
    // actually imported, so do not print them here (STACK repeats its
    // validation warnings for the version already in the bank).
    ob_start();
    $qs = $f->readquestions(file($file));
    ob_end_clean();
    $usercontext = context_user::instance($USER->id);
    $strip = function($v) use (&$strip, $usercontext) {
        if (!is_array($v)) return $v;
        $out = [];
        foreach ($v as $k => $x) {
            if (is_string($k) && preg_match('/itemid$/', $k) && is_numeric($x)) {
                $files = get_file_storage()->get_area_files($usercontext->id, 'user', 'draft', (int)$x, 'filepath, filename', false);
                $x = [];
                foreach ($files as $file) {
                    $x[$file->get_filepath() . $file->get_filename()] = $file->get_contenthash();
                }
            }
            $x = $strip($x);
            if ($x === null || $x === '' || $x === []) continue;
            $out[$k] = $x;
        }
        return $out;
    };
    return $strip(json_decode(json_encode($qs[0] ?? null), true));
}

// The top-level fields that differ between a question in Moodle and a
// one-question file: empty means unchanged.
function kit_changed_fields($questionid, $file, $workdir) {
    $f = new qformat_xml();
    $current = $workdir . "/current_{$questionid}.xml";
    file_put_contents($current, "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<quiz>\n"
        . $f->writequestion(question_bank::load_question_data($questionid)) . "</quiz>\n");
    $a = kit_read_question_file($current);
    $b = kit_read_question_file($file);
    $changed = [];
    foreach (array_unique(array_merge(array_keys($a), array_keys($b))) as $k) {
        if (($a[$k] ?? null) != ($b[$k] ?? null)) $changed[] = $k;
    }
    return $changed;
}

// Import a one-question file as a new bank entry. Returns its question id, or
// null after printing the importer's messages.
function kit_import_new($file, $categoryid, $contextid) {
    $format = new qformat_xml();
    $format->setCategory((object)['id' => $categoryid, 'contextid' => $contextid]);
    $format->setContexts([context::instance_by_id($contextid)]);
    $format->setCatfromfile(false);
    $format->setMatchgrades('error');
    $format->setStoponerror(false);
    $format->setFilename($file);
    ob_start();
    $ok = $format->importprocess();
    $raw = ob_get_clean();
    if (!$ok || empty($format->questionids)) {
        $clean = html_entity_decode(strip_tags($raw), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        echo preg_replace('/\n{3,}/', "\n\n", trim($clean)) . "\n";
        return null;
    }
    return (int)end($format->questionids);
}

// Add a one-question file as a new version of an existing question. Returns
// [new question id, null] or [null, error message].
function kit_add_version($questionid, $file) {
    $qformat = new qformat_xml();
    $qformat->displayprogress = false;
    $result = \qbank_importasversion\importer::import_file(
        $qformat, question_bank::load_question($questionid), $file);
    if (is_object($result) && !empty($result->error)) {
        return [null, $result->error];
    }
    return [(int)end($qformat->questionids), null];
}

// ---------------------------------------------------------------------------
// Categories
// ---------------------------------------------------------------------------

// Stop with a clear message unless the category exists and, when a context id
// is given, belongs to that context. Ids are machine-local: a project.conf
// copied from another machine names categories that are not here, and an
// import into one leaves orphaned questions nobody can see.
function kit_check_category($categoryid, $contextid = null) {
    global $DB;
    $cat = $DB->get_record('question_categories', ['id' => $categoryid]);
    if (!$cat) {
        echo "Question category $categoryid does not exist on this site.\n";
        echo "Category and context ids are machine-local: check project.conf, or name the\n";
        echo "category instead (tools/import-questions.sh --course=... --category=...).\n";
        exit(1);
    }
    if ($contextid !== null && (int)$cat->contextid !== (int)$contextid) {
        echo "Question category $categoryid belongs to context {$cat->contextid}, not $contextid.\n";
        echo "Check the category and context ids in project.conf.\n";
        exit(1);
    }
    if ((int)$cat->parent === 0) {
        echo "Question category $categoryid is the hidden top category of its bank; use a category inside it.\n";
        exit(1);
    }
    return $cat;
}

// The course with this shortname, created hidden if $create. Null if missing.
function kit_ensure_course($shortname, $create = false, $fullname = null, $visible = 0) {
    global $DB, $CFG;
    $course = $DB->get_record('course', ['shortname' => $shortname]);
    if ($course || !$create) {
        return $course ?: null;
    }
    require_once($CFG->dirroot . '/course/lib.php');
    $course = create_course((object)[
        'category' => 1, 'shortname' => $shortname, 'fullname' => $fullname ?? $shortname,
        'summary' => '', 'summaryformat' => FORMAT_HTML, 'format' => 'topics',
        'visible' => $visible, 'startdate' => time(),
    ]);
    echo "course CREATED  id={$course->id}  {$shortname}\n";
    return $course;
}

// A question bank (mod_qbank) in a course, as [cmid, name]. With no name: the
// course's only bank (an error if it has several), or, with $create, a new one
// named "<shortname> question bank". Null if missing.
function kit_ensure_qbank($course, $name = null, $create = false) {
    global $DB, $CFG;
    $module = $DB->get_record('modules', ['name' => 'qbank'], '*', MUST_EXIST);
    $banks = $DB->get_records_sql(
        'SELECT cm.id AS cmid, q.name FROM {course_modules} cm
           JOIN {qbank} q ON q.id = cm.instance
          WHERE cm.course = :cid AND cm.module = :mid AND cm.deletioninprogress = 0
       ORDER BY cm.id',
        ['cid' => $course->id, 'mid' => $module->id]);
    if ($name === null && count($banks) > 1) {
        echo "Course {$course->shortname} has several question banks; name one with --bank:\n";
        foreach ($banks as $b) echo "  {$b->name}\n";
        exit(1);
    }
    foreach ($banks as $b) {
        if ($name === null || $b->name === $name) return [(int)$b->cmid, $b->name];
    }
    if (!$create) return null;
    require_once($CFG->dirroot . '/course/modlib.php');
    $name = $name ?? "{$course->shortname} question bank";
    $created = create_module((object)[
        'modulename' => 'qbank', 'course' => $course->id, 'section' => 0, 'visible' => 1,
        'name' => $name, 'introeditor' => ['text' => '', 'format' => FORMAT_HTML, 'itemid' => 0],
        'type' => 'standard',
    ]);
    echo "qbank CREATED   cmid={$created->coursemodule}  {$name}\n";
    return [(int)$created->coursemodule, $name];
}

// A category in a bank's context, by name directly under the bank's top
// category. With no name: the first such category (Moodle makes "Default for
// ..." with each bank). Created if $create. Null if missing.
function kit_ensure_category($contextid, $name = null, $create = false) {
    global $DB;
    $top = $DB->get_record('question_categories', ['contextid' => $contextid, 'parent' => 0]);
    if (!$top) {
        $top = question_get_top_category($contextid, true);
    }
    $children = $DB->get_records('question_categories',
        ['contextid' => $contextid, 'parent' => $top->id], 'sortorder, id');
    foreach ($children as $c) {
        if ($name === null || $c->name === $name) return $c;
    }
    if (!$create) return null;
    $name = $name ?? 'Default';
    $id = $DB->insert_record('question_categories', (object)[
        'name' => $name, 'contextid' => $contextid, 'info' => '', 'infoformat' => FORMAT_HTML,
        'parent' => $top->id, 'sortorder' => 999, 'idnumber' => null, 'stamp' => make_unique_id_code(),
    ]);
    echo "category CREATED id={$id}  {$name}\n";
    return $DB->get_record('question_categories', ['id' => $id]);
}

// Resolve a category from command-line options: --categoryid=<n>, or
// --course=<shortname> [--bank=<name>] [--category=<name>]. With $create the
// course (hidden), bank and category are made if missing. Stops with a message
// if the category cannot be found.
function kit_resolve_category(array $opts, $create = false) {
    if (!empty($opts['categoryid'])) {
        return kit_check_category((int)$opts['categoryid']);
    }
    if (empty($opts['course'])) {
        echo "Name a category: --categoryid=<n>, or --course=<shortname> [--bank=<name>] [--category=<name>].\n";
        exit(1);
    }
    $course = kit_ensure_course($opts['course'], $create);
    if (!$course) {
        echo "No course with shortname '{$opts['course']}'. Add --create to make it.\n";
        exit(1);
    }
    $bank = kit_ensure_qbank($course, $opts['bank'] ?? null, $create);
    if (!$bank) {
        echo "Course {$course->shortname} has no question bank" . (isset($opts['bank']) ? " named '{$opts['bank']}'" : '')
            . ". Add --create to make it.\n";
        exit(1);
    }
    $contextid = context_module::instance($bank[0])->id;
    $cat = kit_ensure_category($contextid, $opts['category'] ?? null, $create);
    if (!$cat) {
        echo "Bank '{$bank[1]}' has no category" . (isset($opts['category']) ? " named '{$opts['category']}'" : '')
            . ". Add --create to make it.\n";
        exit(1);
    }
    return $cat;
}

// ---------------------------------------------------------------------------
// Listing and export
// ---------------------------------------------------------------------------

// The latest version of each question in a category, in the order they were
// added (bank entry id): a list of records with questionid, name, qtype,
// bankentryid and version.
function kit_category_questions($categoryid) {
    global $DB;
    return array_values($DB->get_records_sql(
        'SELECT qbe.id AS bankentryid, q.id AS questionid, q.name, q.qtype, qv.version
           FROM {question_bank_entries} qbe
           JOIN {question_versions} qv ON qv.questionbankentryid = qbe.id
           JOIN {question} q ON q.id = qv.questionid
          WHERE qbe.questioncategoryid = :catid AND q.parent = 0
                AND qv.version = (SELECT MAX(v2.version) FROM {question_versions} v2
                                   WHERE v2.questionbankentryid = qbe.id)
       ORDER BY qbe.id',
        ['catid' => $categoryid]));
}

// The latest version of each question in a quiz, in slot order: question ids.
function kit_quiz_question_ids($quizid) {
    global $DB;
    $rows = $DB->get_records_sql(
        'SELECT qs.slot, q.id
           FROM {quiz_slots} qs
           JOIN {question_references} qr ON qr.itemid = qs.id
                AND qr.component = \'mod_quiz\' AND qr.questionarea = \'slot\'
           JOIN {question_versions} qv ON qv.questionbankentryid = qr.questionbankentryid
           JOIN {question} q ON q.id = qv.questionid
          WHERE qs.quizid = :quizid
                AND qv.version = (SELECT MAX(v2.version) FROM {question_versions} v2
                                   WHERE v2.questionbankentryid = qr.questionbankentryid)
       ORDER BY qs.slot',
        ['quizid' => $quizid]);
    return array_map(fn($r) => (int)$r->id, array_values($rows));
}

// The latest version of the question each id belongs to: an id from an older
// export or an earlier version still names the question as it is now.
function kit_latest_version_id($questionid) {
    global $DB;
    return (int)$DB->get_field_sql(
        'SELECT q.id FROM {question_versions} qv0
           JOIN {question_versions} qv ON qv.questionbankentryid = qv0.questionbankentryid
           JOIN {question} q ON q.id = qv.questionid
          WHERE qv0.questionid = :qid
       ORDER BY qv.version DESC',
        ['qid' => $questionid], IGNORE_MULTIPLE);
}

// Moodle XML for the given questions, in the given order, as Moodle's own
// export writes it (with no category entries). Null on failure.
function kit_export_xml(array $questionids) {
    global $DB;
    if (!$questionids) return null;
    // The exporter needs a context. Do not give it a category: with one set it
    // ignores setQuestions() and exports every question in the category.
    $contextid = $DB->get_field_sql(
        'SELECT qc.contextid FROM {question_versions} qv
           JOIN {question_bank_entries} qbe ON qbe.id = qv.questionbankentryid
           JOIN {question_categories} qc ON qc.id = qbe.questioncategoryid
          WHERE qv.questionid = :qid',
        ['qid' => $questionids[0]]);
    $format = new qformat_xml();
    $format->setContexts([context::instance_by_id($contextid)]);
    $format->setCattofile(false);
    // Full question data, with each type's options. A bare row from the
    // question table exports a STACK question with no question variables,
    // inputs, PRTs or version stamp, keeping only its tests.
    $format->setQuestions(array_map(fn($id) => question_bank::load_question_data($id), $questionids));
    if (!$format->exportpreprocess()) {
        echo "Export preprocess failed.\n";
        return null;
    }
    return $format->exportprocess();
}

// A file name for a question: its name with anything but letters, digits,
// dot, hyphen and underscore replaced by an underscore.
function kit_question_filename($name) {
    return trim(preg_replace('/[^A-Za-z0-9._-]+/', '_', $name), '_') . '.xml';
}
