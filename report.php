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
 * Shows who has answered and what they answered, and downloads it.
 *
 * @package    mod_exitticket
 * @copyright  2026 Bill White
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use mod_exitticket\local\participation;
use mod_exitticket\local\question_types\question_type;
use mod_exitticket\local\questions;
use mod_exitticket\local\report;
use mod_exitticket\output\summary;
use mod_exitticket\report\responses_table;

require(__DIR__ . '/../../config.php');

$id = required_param('id', PARAM_INT);
$mode = optional_param('mode', 'participants', PARAM_ALPHA);
$download = optional_param('download', '', PARAM_ALPHA);

[$course, $cm] = get_course_and_cm_from_cmid($id, 'exitticket');
require_login($course, false, $cm);
$context = \core\context\module::instance($cm->id);
require_capability('mod/exitticket:viewreport', $context);

$exitticket = $DB->get_record('exitticket', ['id' => $cm->instance], '*', MUST_EXIST);
$modes = ['participants', 'summary', 'individual'];
$mode = in_array($mode, $modes, true) ? $mode : 'participants';
$pageurl = new moodle_url('/mod/exitticket/report.php', ['id' => $cm->id, 'mode' => $mode]);
$name = format_string($exitticket->name, true, ['context' => $context, 'escape' => false]);

$PAGE->set_url($pageurl);
$PAGE->set_title(get_string('responses', 'mod_exitticket') . ': ' . format_string($exitticket->name));
$PAGE->set_heading(format_string($course->fullname));

$questions = questions::all($exitticket->id);
// Reads any change of group before the menu is drawn.
$userids = participation::students($cm);

// Spreadsheets only: core's HTML and PDF writers would not escape what students typed.
$formats = array_intersect_key(
    ['csv' => 'CSV', 'excel' => 'Excel', 'ods' => 'ODS'],
    \core\plugininfo\dataformat::get_enabled_plugins()
);
$event = \mod_exitticket\event\report_viewed::create(['context' => $context]);
$event->trigger();

if (isset($formats[$download]) && $userids) {
    [$columns, $data] = report::export($context, $exitticket->id, $questions, $userids);
    \core\dataformat::download_data(clean_filename($name . '-responses'), $download, $columns, $data);
    die();
}

$table = null;
if ($mode === 'participants' && $userids) {
    $table = new responses_table($cm, $userids, $pageurl);
}

echo $OUTPUT->header();

$tabs = [];
foreach ($modes as $each) {
    $url = new moodle_url($pageurl, ['mode' => $each]);
    $tabs[] = new tabobject($each, $url, get_string('tab:' . $each, 'mod_exitticket'));
}
echo $OUTPUT->tabtree($tabs, $mode);
groups_print_activity_menu($cm, $pageurl);

if (!$userids) {
    $message = $userids === null ? 'nogroup' : 'nostudents';
    echo $OUTPUT->notification(get_string($message, 'mod_exitticket'), 'info', false);
    echo $OUTPUT->footer();
    die();
}

echo html_writer::tag('p', get_string('submittedcount', 'mod_exitticket', participation::count($cm)));
$links = [];
foreach ($formats as $format => $label) {
    $links[] = html_writer::link(
        new moodle_url($pageurl, ['download' => $format]),
        get_string('downloadas', 'mod_exitticket', $label),
        ['class' => 'btn btn-secondary me-2 mb-2']
    );
}
echo html_writer::div(implode('', $links));

if ($table) {
    $table->out(50, false);
} else if (!$questions) {
    echo $OUTPUT->notification(get_string('noquestions', 'mod_exitticket'), 'info', false);
} else {
    [$rows] = report::rows($context, $exitticket->id, $userids);
    if ($mode === 'summary') {
        echo $OUTPUT->render_from_template('mod_exitticket/summary', (new summary($context, $questions, $rows))
            ->export_for_template($OUTPUT));
    } else {
        $grid = new html_table();
        $grid->attributes['class'] = 'table table-striped mod_exitticket-individual';
        $grid->head = [get_string('fullname'), get_string('column:status', 'mod_exitticket')];
        $number = 0;
        foreach ($questions as $question) {
            $title = report::question_title($question, $context);
            $grid->head[] = s(trim('Q' . ++$number . ': ' . $title, ': '));
        }
        $viewfullnames = has_capability('moodle/site:viewfullnames', $context);
        foreach ($rows as $row) {
            $cells = [s(fullname($row, $viewfullnames)), report::status_text($row->status)];
            foreach ($questions as $question) {
                $answer = $row->answers[$question->id] ?? null;
                $text = $answer ? question_type::instance($question->qtype)->answer_text($question, $answer) : '';
                $cells[] = nl2br(s($text));
            }
            $grid->data[] = $cells;
        }
        echo html_writer::div(html_writer::table($grid), 'table-responsive');
    }
}

echo $OUTPUT->footer();
