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
 * Asks for confirmation, then resets one student's attempt.
 *
 * @package    mod_exitticket
 * @copyright  2026 Bill White
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use mod_exitticket\local\report;
use mod_exitticket\local\ticket;

require(__DIR__ . '/../../config.php');

$id = required_param('id', PARAM_INT);
$userid = required_param('userid', PARAM_INT);
$confirm = optional_param('confirm', 0, PARAM_BOOL);

[$course, $cm] = get_course_and_cm_from_cmid($id, 'exitticket');
require_login($course, false, $cm);
$context = \core\context\module::instance($cm->id);
require_capability('mod/exitticket:resetattempt', $context);

$exitticket = $DB->get_record('exitticket', ['id' => $cm->instance], '*', MUST_EXIST);
$reporturl = new moodle_url('/mod/exitticket/report.php', ['id' => $cm->id]);
$pageurl = new moodle_url('/mod/exitticket/reset.php', ['id' => $cm->id, 'userid' => $userid]);

$PAGE->set_url($pageurl);
$PAGE->set_title(format_string($exitticket->name));
$PAGE->set_heading(format_string($course->fullname));

if ($exitticket->anonymous) {
    // Its answers cannot be found, so they would stay behind and be counted twice.
    throw new moodle_exception('error:anonymousreset', 'mod_exitticket', $reporturl);
}
if (!ticket::get_attempt($exitticket->id, $userid)) {
    redirect($reporturl);
}
// In separate groups, only students of the teacher's own groups.
if (!groups_user_groups_visible($course, $userid, $cm)) {
    throw new required_capability_exception($context, 'moodle/site:accessallgroups', 'nopermissions', '');
}
$user = core_user::get_user($userid, '*', MUST_EXIST);

if ($confirm && data_submitted() && confirm_sesskey()) {
    report::reset($exitticket->id, $userid);
    $done = get_string('resetdone', 'mod_exitticket', s(fullname($user)));
    redirect($reporturl, $done, null, \core\output\notification::NOTIFY_SUCCESS);
}

echo $OUTPUT->header();
echo $OUTPUT->confirm(
    get_string('resetconfirm', 'mod_exitticket', s(fullname($user))),
    new single_button(new moodle_url($pageurl, ['confirm' => 1]), get_string('reset'), 'post'),
    $reporturl
);
echo $OUTPUT->footer();
