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

use mod_exitticket\local\participation;
use mod_exitticket\local\question_types\question_type;
use mod_exitticket\local\questions;
use mod_exitticket\local\report;
use mod_exitticket\local\ticket;
use mod_exitticket\output\ticket_page;

require(__DIR__ . '/../../config.php');

$id = required_param('id', PARAM_INT);
$preview = optional_param('preview', 0, PARAM_BOOL);
$submitted = optional_param('submitted', 0, PARAM_BOOL);

[$course, $cm] = get_course_and_cm_from_cmid($id, 'exitticket');
// No automatic guest login: someone arriving from a QR code must reach the login page.
require_login($course, false, $cm);
$context = \core\context\module::instance($cm->id);
require_capability('mod/exitticket:view', $context);

$exitticket = $DB->get_record('exitticket', ['id' => $cm->instance], '*', MUST_EXIST);
$canmanage = has_capability('moodle/course:manageactivities', $context);
$preview = $preview && $canmanage;
$canviewreport = has_capability('mod/exitticket:viewreport', $context);
$dashboard = !$preview && ($canmanage || $canviewreport);
$viewurl = new moodle_url('/mod/exitticket/view.php', ['id' => $cm->id]);
$name = format_string($exitticket->name, true, ['context' => $context, 'escape' => false]);

$PAGE->set_url($viewurl);
$PAGE->set_title(format_string($exitticket->name));
$PAGE->set_heading(format_string($course->fullname));
if (!$dashboard) {
    // Students are on phones. Not the 'embedded' layout: local_accessibility (text size, colours, spacing, read aloud)
    // does nothing on 'embedded', 'popup' and 'frametop', so a student who needs it would lose it on this page.
    $PAGE->set_pagelayout('base');
    $PAGE->activityheader->disable();
    // Moodle 5.3's course navigation footer would cover the Submit button.
    if (method_exists($PAGE, 'set_show_navigation_footer')) {
        $PAGE->set_show_navigation_footer(false);
    }
}

$event = \mod_exitticket\event\course_module_viewed::create(['context' => $context, 'objectid' => $exitticket->id]);
$event->add_record_snapshot('course_modules', $cm->get_course_module_record());
$event->add_record_snapshot('course', $course);
$event->add_record_snapshot('exitticket', $exitticket);
$event->trigger();
$completion = new completion_info($course);
$completion->set_module_viewed($cm);

$questions = questions::all($exitticket->id);
$availability = ticket::availability($exitticket);

if ($dashboard) {
    // Read before output, because it also saves a change of group.
    $count = $canviewreport ? participation::count($cm) : null;
    echo $OUTPUT->header();
    $status = [
        ticket::OPEN => get_string('statusopen', 'mod_exitticket'),
        ticket::NOT_YET_OPEN => get_string('notyetopen', 'mod_exitticket', userdate($exitticket->timeopen)),
        ticket::CLOSED => get_string('closed', 'mod_exitticket', userdate($exitticket->timeclose)),
    ][$availability];
    echo html_writer::tag('p', $status);
    echo html_writer::tag('p', get_string('questioncount', 'mod_exitticket', count($questions)));
    if ($exitticket->anonymous) {
        echo html_writer::tag('p', get_string('anonymousticket', 'mod_exitticket'));
    }
    if ($exitticket->publiclink) {
        echo html_writer::tag('p', get_string('publiclinkon', 'mod_exitticket'));
    }
    if (!$questions) {
        echo $OUTPUT->notification(get_string('noquestionswarning', 'mod_exitticket'), 'warning', false);
    }
    if ($canviewreport) {
        groups_print_activity_menu($cm, $viewurl);
        echo html_writer::tag('p', $count
            ? get_string('submittedcount', 'mod_exitticket', $count)
            : get_string('nogroup', 'mod_exitticket'));
        $total = report::response_total_line($exitticket);
        if ($total !== '') {
            echo html_writer::tag('p', $total);
        }
        $url = new moodle_url('/mod/exitticket/qr.php', ['id' => $cm->id]);
        echo html_writer::link($url, get_string('showqr', 'mod_exitticket'), ['class' => 'btn btn-primary me-2']);
        $url = new moodle_url('/mod/exitticket/report.php', ['id' => $cm->id]);
        echo html_writer::link($url, get_string('viewresponses', 'mod_exitticket'), ['class' => 'btn btn-secondary me-2']);
    }
    if ($canmanage) {
        $url = new moodle_url('/mod/exitticket/edit_questions.php', ['id' => $cm->id]);
        echo html_writer::link($url, get_string('editquestions', 'mod_exitticket'), ['class' => 'btn btn-secondary me-2']);
        if ($questions) {
            $url = new moodle_url($viewurl, ['preview' => 1]);
            echo html_writer::link($url, get_string('preview'), ['class' => 'btn btn-secondary']);
        }
    }
    echo $OUTPUT->footer();
    die();
}

$courseurl = course_get_url($course)->out(false);
$message = function (string $text, string $title = '') use ($OUTPUT, $name, $courseurl): void {
    echo $OUTPUT->header();
    echo $OUTPUT->render_from_template('mod_exitticket/message', compact('name', 'title', 'text', 'courseurl'));
    echo $OUTPUT->footer();
    die();
};

$attempt = $preview ? null : ticket::get_attempt($exitticket->id, $USER->id);
if ($attempt && $attempt->status === 'finished') {
    if ($submitted) {
        $message(get_string('thankyoutext', 'mod_exitticket'), get_string('thankyou', 'mod_exitticket'));
    }
    $message(get_string('alreadysubmitted', 'mod_exitticket'));
}
if (!$questions) {
    $message(get_string('notready', 'mod_exitticket'));
}
if (!$preview) {
    if ($availability === ticket::NOT_YET_OPEN) {
        $message(get_string('notyetopen', 'mod_exitticket', userdate($exitticket->timeopen)));
    }
    if ($availability === ticket::CLOSED) {
        $message(get_string('closed', 'mod_exitticket', userdate($exitticket->timeclose)));
    }
    if (!ticket::can_answer($context)) {
        $message(get_string('cannotanswer', 'mod_exitticket'));
    }
    // Starts the timer on the first visit; a refresh finds the same attempt.
    $attempt = ticket::start($exitticket->id, $USER->id);
}

$raw = [];
$errors = [];
$generalerror = '';
if (!$preview && data_submitted() && optional_param('submitticket', 0, PARAM_BOOL)) {
    foreach ($questions as $question) {
        $raw[$question->id] = question_type::instance($question->qtype)->request_answer($question->id);
    }
    if (!confirm_sesskey()) {
        // Keep what the student typed and ask them to press Submit again.
        $generalerror = get_string('error:resubmit', 'mod_exitticket');
        $errors[0] = $generalerror;
    } else {
        [$values, $errors] = ticket::check($questions, $raw);
        if (!$errors) {
            // Sent by the page's script; empty when JavaScript is off. Raw, because PARAM_INT would turn empty into 0.
            $activetime = optional_param('activetime', '', PARAM_RAW);
            $activetime = ctype_digit($activetime) ? (int) $activetime : null;
            ticket::submit($attempt->id, $questions, $values, $activetime);
            redirect(new moodle_url($viewurl, ['submitted' => 1]));
        }
    }
}

$page = new ticket_page($context, $questions, $raw, $errors, [
    'name' => $name,
    'intro' => format_module_intro('exitticket', $exitticket, $cm->id),
    'fullname' => fullname($USER),
    'anonymous' => (bool) $exitticket->anonymous,
    'closes' => $exitticket->timeclose ? get_string('closeson', 'mod_exitticket', userdate($exitticket->timeclose)) : '',
    'preview' => (bool) $preview,
    'action' => $viewurl->out(false),
    'sesskey' => sesskey(),
    'courseurl' => $courseurl,
    'generalerror' => $generalerror,
]);

echo $OUTPUT->header();
$data = $page->export_for_template($OUTPUT);
$data['haserrors'] = (bool) $errors;
$data['attemptid'] = $attempt->id ?? 0;
echo $OUTPUT->render_from_template('mod_exitticket/ticket', $data);
echo $OUTPUT->footer();
