<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Teachers add, edit, order and delete questions.
 *
 * @package    mod_exitticket
 * @copyright  2026 Bill White
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use mod_exitticket\form\question_form;
use mod_exitticket\local\question_types\question_type;
use mod_exitticket\local\questions;

require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/filelib.php');

$id = required_param('id', PARAM_INT);
$action = optional_param('action', '', PARAM_ALPHA);
$questionid = optional_param('questionid', 0, PARAM_INT);

[$course, $cm] = get_course_and_cm_from_cmid($id, 'exitticket');
require_login($course, false, $cm);
$context = \core\context\module::instance($cm->id);
require_capability('moodle/course:manageactivities', $context);

$exitticket = $DB->get_record('exitticket', ['id' => $cm->instance], '*', MUST_EXIST);

$listurl = new moodle_url('/mod/exitticket/edit_questions.php', ['id' => $cm->id]);
$PAGE->set_url($listurl);
$PAGE->set_title(get_string('editquestions', 'mod_exitticket') . ': ' . format_string($exitticket->name));
$PAGE->set_heading(format_string($course->fullname));

$locked = questions::is_locked($exitticket->id);
$all = questions::all($exitticket->id);

if ($action === 'up' || $action === 'down') {
    require_sesskey();
    questions::move($exitticket->id, $questionid, $action === 'up' ? -1 : 1);
    redirect($listurl);
}

if ($action === 'delete') {
    $question = questions::get($exitticket->id, $questionid);
    if ($locked) {
        redirect($listurl, get_string('error:locked', 'mod_exitticket'), null, \core\output\notification::NOTIFY_ERROR);
    }
    if (optional_param('confirm', 0, PARAM_BOOL)) {
        require_sesskey();
        questions::delete($context, $exitticket->id, $question->id);
        redirect($listurl);
    }
    $yes = new moodle_url($listurl, ['action' => 'delete', 'questionid' => $question->id, 'confirm' => 1]);
    $number = array_search($question->id, array_keys($all)) + 1;
    echo $OUTPUT->header();
    echo $OUTPUT->confirm(get_string('deleteconfirm', 'mod_exitticket', $number), $yes, $listurl);
    echo $OUTPUT->footer();
    die();
}

if ($action === 'add' || $action === 'edit') {
    $question = $action === 'edit' ? questions::get($exitticket->id, $questionid) : null;
    if (!$question && count($all) >= questions::MAX) {
        redirect($listurl, get_string('error:toomany', 'mod_exitticket', questions::MAX));
    }

    $formurl = new moodle_url($listurl, ['action' => $action, 'questionid' => $question->id ?? 0]);
    $form = new question_form($formurl, [
        'course' => $course,
        'context' => $context,
        'locked' => $question && $locked,
    ]);

    if ($form->is_cancelled()) {
        redirect($listurl);
    }
    if ($data = $form->get_data()) {
        $data->questionid = $question->id ?? 0;
        questions::save($course, $context, $exitticket->id, $data);
        redirect($listurl, get_string('changessaved'), null, \core\output\notification::NOTIFY_SUCCESS);
    }

    $current = $question ? clone $question : (object) ['questiontext' => '', 'questiontextformat' => FORMAT_HTML];
    $current = file_prepare_standard_editor(
        $current,
        'questiontext',
        questions::editor_options($course, $context),
        $context,
        'mod_exitticket',
        'questiontext',
        $question->id ?? null
    );
    $draftid = file_get_submitted_draft_itemid('media');
    file_prepare_draft_area(
        $draftid,
        $context->id,
        'mod_exitticket',
        'questionmedia',
        $question->id ?? null,
        questions::media_options($course)
    );
    $current->media = $draftid;
    $current->questionid = $question->id ?? 0;
    unset($current->id);
    if ($question) {
        foreach (question_type::instance($question->qtype)->definition_formdata($question) as $field => $value) {
            $current->$field = $value;
        }
    }
    $form->set_data($current);

    echo $OUTPUT->header();
    echo $OUTPUT->heading(get_string($question ? 'editquestion' : 'addquestion', 'mod_exitticket'), 3);
    if ($question && $locked) {
        echo $OUTPUT->notification(get_string('lockedform', 'mod_exitticket'), \core\output\notification::NOTIFY_WARNING, false);
    }
    $form->display();
    echo $OUTPUT->footer();
    die();
}

$types = question_type::menu();
$fs = get_file_storage();
$rows = [];
$number = 0;
foreach ($all as $question) {
    $number++;
    $media = $fs->get_area_files($context->id, 'mod_exitticket', 'questionmedia', $question->id, 'id', false);
    $url = fn(string $action, array $extra = []) => (new moodle_url(
        $listurl,
        ['action' => $action, 'questionid' => $question->id] + $extra
    ))->out(false);
    $rows[] = [
        'number' => $number,
        'type' => $types[$question->qtype],
        'excerpt' => shorten_text(trim(content_to_text($question->questiontext, $question->questiontextformat)), 150),
        'required' => (bool) $question->required,
        'medianame' => $media ? reset($media)->get_filename() : '',
        'editurl' => $url('edit'),
        'upurl' => $number > 1 ? $url('up', ['sesskey' => sesskey()]) : '',
        'downurl' => $number < count($all) ? $url('down', ['sesskey' => sesskey()]) : '',
        'deleteurl' => $locked ? '' : $url('delete'),
    ];
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('editquestions', 'mod_exitticket'), 3);
echo $OUTPUT->render_from_template('mod_exitticket/edit_questions', [
    'locked' => $locked,
    'hasquestions' => (bool) $rows,
    'questions' => $rows,
    'canadd' => count($rows) < questions::MAX,
    'max' => questions::MAX,
    'addurl' => (new moodle_url($listurl, ['action' => 'add']))->out(false),
    'previewurl' => $rows ? (new moodle_url('/mod/exitticket/view.php', ['id' => $cm->id, 'preview' => 1]))->out(false) : '',
]);
echo $OUTPUT->footer();
