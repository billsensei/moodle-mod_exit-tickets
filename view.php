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
 * Shows an Exit Ticket.
 *
 * @package    mod_exitticket
 * @copyright  2026 Bill White
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');

$id = required_param('id', PARAM_INT);

[$course, $cm] = get_course_and_cm_from_cmid($id, 'exitticket');
require_login($course, true, $cm);
$context = \core\context\module::instance($cm->id);
require_capability('mod/exitticket:view', $context);

$exitticket = $DB->get_record('exitticket', ['id' => $cm->instance], '*', MUST_EXIST);

$PAGE->set_url('/mod/exitticket/view.php', ['id' => $cm->id]);
$PAGE->set_title(format_string($exitticket->name));
$PAGE->set_heading(format_string($course->fullname));

$completion = new completion_info($course);
$completion->set_module_viewed($cm);

echo $OUTPUT->header();
if (has_capability('moodle/course:manageactivities', $context)) {
    $count = count(\mod_exitticket\local\questions::all($exitticket->id));
    echo html_writer::tag('p', get_string('questioncount', 'mod_exitticket', $count));
    $url = new moodle_url('/mod/exitticket/edit_questions.php', ['id' => $cm->id]);
    echo html_writer::link($url, get_string('editquestions', 'mod_exitticket'), ['class' => 'btn btn-primary mb-3']);
}
// Students cannot answer yet in this version.
echo $OUTPUT->notification(get_string('notready', 'mod_exitticket'), \core\output\notification::NOTIFY_INFO, false);
echo $OUTPUT->footer();
