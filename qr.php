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
 * The page a teacher projects so students can scan the ticket.
 *
 * @package    mod_exitticket
 * @copyright  2026 Bill White
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use mod_exitticket\local\participation;
use mod_exitticket\local\public_link;
use mod_exitticket\local\qr;
use mod_exitticket\local\questions;
use mod_exitticket\local\report;
use mod_exitticket\local\ticket;

require(__DIR__ . '/../../config.php');

$id = required_param('id', PARAM_INT);

[$course, $cm] = get_course_and_cm_from_cmid($id, 'exitticket');
require_login($course, false, $cm);
$context = \core\context\module::instance($cm->id);
require_capability('mod/exitticket:viewreport', $context);

$exitticket = $DB->get_record('exitticket', ['id' => $cm->instance], '*', MUST_EXIST);
$pageurl = new moodle_url('/mod/exitticket/qr.php', ['id' => $cm->id]);
$viewurl = new moodle_url('/mod/exitticket/view.php', ['id' => $cm->id]);

$PAGE->set_url($pageurl);
$PAGE->set_title(get_string('qrcode', 'mod_exitticket') . ': ' . format_string($exitticket->name));
$PAGE->set_heading(format_string($course->fullname));
// Nothing but the code on the projector.
// Not 'embedded': local_accessibility does nothing on that layout (or 'popup' and 'frametop').
$PAGE->set_pagelayout('base');
// The page has its own title and a link back, so the code can sit near the top of the window (see styles.css).
$PAGE->add_body_class('exitticket-qr-view');
$PAGE->activityheader->disable();
// Nor Moodle 5.3's course navigation footer.
if (method_exists($PAGE, 'set_show_navigation_footer')) {
    $PAGE->set_show_navigation_footer(false);
}

$warnings = [];
if (!questions::all($exitticket->id)) {
    $warnings[] = get_string('noquestionswarning', 'mod_exitticket');
}
$availability = ticket::availability($exitticket);
if ($availability === ticket::NOT_YET_OPEN) {
    $warnings[] = get_string('notyetopen', 'mod_exitticket', userdate($exitticket->timeopen));
} else if ($availability === ticket::CLOSED) {
    $warnings[] = get_string('closed', 'mod_exitticket', userdate($exitticket->timeclose));
}
if ($exitticket->publiclink && public_link::state($exitticket) === public_link::INACTIVE) {
    $warnings[] = get_string('publicinactive', 'mod_exitticket');
}
if (!$cm->visible || !$course->visible) {
    $warnings[] = get_string('hiddenwarning', 'mod_exitticket');
}

// Reads any change of group before the menu is drawn.
$canmanage = has_capability('moodle/course:manageactivities', $context);
if ($canmanage && $exitticket->publiclink && optional_param('newlink', 0, PARAM_BOOL)) {
    require_sesskey();
    public_link::renew($exitticket->id);
    redirect($pageurl, get_string('newlinkdone', 'mod_exitticket'), null, \core\output\notification::NOTIFY_SUCCESS);
}

$count = participation::count($cm);
$public = $exitticket->publiclink && $exitticket->anonymous && $exitticket->publictoken;
$link = $public ? public_link::url($exitticket)->out(false) : $viewurl->out(false);

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('mod_exitticket/qr', [
    'name' => format_string($exitticket->name, true, ['context' => $context, 'escape' => false]),
    'qr' => qr::svg($link, get_string('qrcodelabel', 'mod_exitticket')),
    'url' => $link,
    'warnings' => $warnings,
    'groupmenu' => groups_print_activity_menu($cm, $pageurl, true),
    'count' => $count ? get_string('submittedcount', 'mod_exitticket', $count) : get_string('nogroup', 'mod_exitticket'),
    'total' => report::response_total_line($exitticket),
    'public' => (bool) $public,
    'loginurl' => $viewurl->out(false),
    'canrenew' => $public && $canmanage,
    'newlinkaction' => $pageurl->out(false),
    'sesskey' => sesskey(),
    'refreshurl' => $pageurl->out(false),
    'backurl' => $viewurl->out(false),
]);
$PAGE->requires->js_call_amd('mod_exitticket/qr', 'init');
echo $OUTPUT->footer();
