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
 * Callbacks required by Moodle core.
 *
 * @package    mod_exitticket
 * @copyright  2026 Bill White
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Says which features this module supports.
 *
 * @param string $feature A FEATURE_xx constant.
 * @return bool|string|null
 */
function exitticket_supports($feature) {
    return match ($feature) {
        FEATURE_GROUPS => true,
        FEATURE_GROUPINGS => true,
        FEATURE_MOD_INTRO => true,
        FEATURE_SHOW_DESCRIPTION => true,
        FEATURE_COMPLETION_TRACKS_VIEWS => true,
        FEATURE_COMPLETION_HAS_RULES => true,
        FEATURE_GRADE_HAS_GRADE => false,
        FEATURE_BACKUP_MOODLE2 => true,
        FEATURE_MOD_PURPOSE => MOD_PURPOSE_COMMUNICATION,
        default => null,
    };
}

/**
 * Creates a new activity instance.
 *
 * @param stdClass $data Data from the settings form.
 * @return int The new instance id.
 */
function exitticket_add_instance($data) {
    global $DB;

    $data->timecreated = time();
    $data->timemodified = $data->timecreated;
    $data->anonymous = empty($data->anonymous) ? 0 : 1;
    // The public link belongs to anonymous tickets only. Its code is made here, never taken from a form.
    $data->publiclink = $data->anonymous && !empty($data->publiclink) ? 1 : 0;
    if (empty($data->publictoken)) {
        // Null, not an empty string: the code has a unique index.
        $data->publictoken = $data->publiclink ? \mod_exitticket\local\public_link::new_token() : null;
    }
    $data->id = $DB->insert_record('exitticket', $data);
    exitticket_update_calendar($data, $data->coursemodule);
    return $data->id;
}

/**
 * Updates an activity instance.
 *
 * @param stdClass $data Data from the settings form.
 * @return bool
 */
function exitticket_update_instance($data) {
    global $DB;

    $data->id = $data->instance;
    $data->timemodified = time();
    $existing = $DB->get_record('exitticket', ['id' => $data->id], '*', MUST_EXIST);
    // Fixed once anyone has answered the ticket, whatever the form says.
    if (\mod_exitticket\local\ticket::has_responses($data->id)) {
        $data->anonymous = $existing->anonymous;
    } else {
        $data->anonymous = empty($data->anonymous) ? 0 : 1;
    }
    // The public link belongs to anonymous tickets only. Its code changes only through "New link".
    unset($data->publictoken);
    $data->publiclink = $data->anonymous && !empty($data->publiclink) ? 1 : 0;
    if ($data->publiclink && empty($existing->publictoken)) {
        $data->publictoken = \mod_exitticket\local\public_link::new_token();
    }
    $DB->update_record('exitticket', $data);
    exitticket_update_calendar($data, $data->coursemodule);
    return true;
}

/**
 * Deletes an activity instance.
 *
 * @param int $id The instance id.
 * @return bool False if there is no such instance.
 */
function exitticket_delete_instance($id) {
    global $DB;

    if (!$DB->record_exists('exitticket', ['id' => $id])) {
        return false;
    }
    $DB->delete_records('event', ['modulename' => 'exitticket', 'instance' => $id]);
    // Core removes the files when it deletes the activity's context.
    $DB->delete_records_select(
        'exitticket_answer',
        'attemptid IN (SELECT id FROM {exitticket_attempt} WHERE exitticketid = ?)',
        [$id]
    );
    // Anonymous answers belong to no attempt.
    $DB->delete_records_select(
        'exitticket_answer',
        'attemptid = 0 AND questionid IN (SELECT id FROM {exitticket_question} WHERE exitticketid = ?)',
        [$id]
    );
    $DB->delete_records('exitticket_attempt', ['exitticketid' => $id]);
    $DB->delete_records('exitticket_question', ['exitticketid' => $id]);
    $DB->delete_records('exitticket', ['id' => $id]);
    return true;
}

/**
 * Serves the files attached to questions.
 *
 * @param stdClass $course The course.
 * @param stdClass $cm The course module.
 * @param context $context The context of the file.
 * @param string $filearea questiontext, questionmedia or intro.
 * @param array $args Question id (none for intro), folders and file name.
 * @param bool $forcedownload Whether to download instead of showing.
 * @param array $options Options for send_stored_file().
 * @return bool False if the file cannot be served; otherwise it is sent and the script ends.
 */
function exitticket_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = []) {
    $file = exitticket_get_question_file($course, $cm, $context, $filearea, $args);
    if (!$file) {
        return false;
    }
    send_stored_file($file, null, 0, exitticket_force_download($file, (bool) $forcedownload), $options);
}

/**
 * Whether a question's file must be downloaded instead of shown in the browser.
 *
 * Only pictures, sound and video are shown. The file picker's type list is not checked on the server, so a
 * teacher could store an HTML or SVG file, and shown inline it would run in a student's session.
 *
 * @param stored_file $file The file.
 * @param bool $requested Whether the request asked for a download.
 * @return bool True to download.
 */
function exitticket_force_download(stored_file $file, bool $requested): bool {
    $mimetype = $file->get_mimetype();
    $isimage = strpos($mimetype, 'image/') === 0 && $mimetype !== 'image/svg+xml';
    $ismedia = $isimage || strpos($mimetype, 'audio/') === 0 || strpos($mimetype, 'video/') === 0;
    return $requested || !$ismedia;
}

/**
 * Finds a question's file, if the current user may have it.
 *
 * @param stdClass $course The course.
 * @param stdClass $cm The course module.
 * @param context $context The context of the file.
 * @param string $filearea questiontext, questionmedia or intro.
 * @param array $args Question id (none for intro), folders and file name.
 * @return stored_file|null Null if there is no such file or the user may not have it.
 */
function exitticket_get_question_file($course, $cm, $context, $filearea, array $args): ?stored_file {
    global $DB;

    if ($context->contextlevel != CONTEXT_MODULE || !in_array($filearea, ['questiontext', 'questionmedia', 'intro'], true)) {
        return null;
    }
    require_login($course, true, $cm);
    if (!has_capability('mod/exitticket:view', $context)) {
        return null;
    }
    // Students see the questions only while the ticket is open, so the questions' files are refused outside that time.
    $isteacher = has_any_capability(['moodle/course:manageactivities', 'mod/exitticket:viewreport'], $context);
    if ($filearea !== 'intro' && !$isteacher) {
        $times = $DB->get_record('exitticket', ['id' => $cm->instance], 'timeopen, timeclose', MUST_EXIST);
        if (\mod_exitticket\local\ticket::availability($times) !== \mod_exitticket\local\ticket::OPEN) {
            return null;
        }
    }
    return exitticket_find_file($cm->instance, $context, $filearea, $args);
}

/**
 * Finds a file of a ticket, without asking who wants it. Callers decide that first.
 *
 * @param int $exitticketid The activity instance id.
 * @param context_module $context The activity's context.
 * @param string $filearea questiontext, questionmedia or intro.
 * @param array $args Question id (none for intro), folders and file name.
 * @return stored_file|null Null if there is no such file.
 */
function exitticket_find_file(int $exitticketid, context_module $context, string $filearea, array $args): ?stored_file {
    global $DB;

    if ($filearea === 'intro') {
        $itemid = 0;
    } else {
        $itemid = (int) array_shift($args);
        if (!$DB->record_exists('exitticket_question', ['id' => $itemid, 'exitticketid' => $exitticketid])) {
            return null;
        }
    }
    if (!$args) {
        return null;
    }
    $filename = array_pop($args);
    $filepath = $args ? '/' . implode('/', $args) . '/' : '/';
    $file = get_file_storage()->get_file($context->id, 'mod_exitticket', $filearea, $itemid, $filepath, $filename);
    return $file && !$file->is_directory() ? $file : null;
}

/**
 * Adds "Edit questions", "Show QR code" and "Responses" to the activity menu.
 *
 * @param settings_navigation $settings The settings navigation.
 * @param navigation_node $node The activity's node.
 */
function exitticket_extend_settings_navigation(settings_navigation $settings, navigation_node $node) {
    $cm = $settings->get_page()->cm;
    if (has_capability('moodle/course:manageactivities', $cm->context)) {
        $node->add(
            get_string('editquestions', 'mod_exitticket'),
            new moodle_url('/mod/exitticket/edit_questions.php', ['id' => $cm->id]),
            navigation_node::TYPE_SETTING,
            null,
            'mod_exitticket_editquestions'
        );
    }
    if (has_capability('mod/exitticket:viewreport', $cm->context)) {
        $node->add(
            get_string('showqr', 'mod_exitticket'),
            new moodle_url('/mod/exitticket/qr.php', ['id' => $cm->id]),
            navigation_node::TYPE_SETTING,
            null,
            'mod_exitticket_qr'
        );
        $node->add(
            get_string('responses', 'mod_exitticket'),
            new moodle_url('/mod/exitticket/report.php', ['id' => $cm->id]),
            navigation_node::TYPE_SETTING,
            null,
            'mod_exitticket_report'
        );
    }
}

/**
 * Creates, moves or removes the calendar entries for the opening and closing times.
 *
 * @param stdClass $exitticket The activity record, with id, course, name, timeopen and timeclose.
 * @param int $cmid The course module id.
 */
function exitticket_update_calendar(stdClass $exitticket, int $cmid): void {
    global $CFG, $DB;
    require_once($CFG->dirroot . '/calendar/lib.php');

    $record = $DB->get_record('exitticket', ['id' => $exitticket->id], '*', MUST_EXIST);
    $visible = $DB->get_field('course_modules', 'visible', ['id' => $cmid]);
    foreach (['open' => (int) $record->timeopen, 'close' => (int) $record->timeclose] as $type => $time) {
        $conditions = ['modulename' => 'exitticket', 'instance' => $record->id, 'eventtype' => $type];
        // Not matched on user: core records the creator on the entry.
        $id = $DB->get_field('event', 'id', $conditions);
        if (!$time) {
            if ($id) {
                calendar_event::load($id)->delete();
            }
            continue;
        }
        // Only one entry asks the student to act: the closing time, or the opening time if there is none.
        $action = $type === 'close' || !$record->timeclose;
        $data = (object) [
            'name' => get_string('calendar:' . $type, 'mod_exitticket', $record->name),
            'description' => format_module_intro('exitticket', $record, $cmid, false),
            'format' => FORMAT_HTML,
            'type' => $action ? CALENDAR_EVENT_TYPE_ACTION : CALENDAR_EVENT_TYPE_STANDARD,
            'timestart' => $time,
            'timesort' => $time,
            'timeduration' => 0,
            'visible' => $visible,
        ];
        if ($id) {
            calendar_event::load($id)->update($data, false);
        } else {
            $data->courseid = $record->course;
            $data->groupid = 0;
            $data->userid = 0;
            calendar_event::create((object) ((array) $data + $conditions), false);
        }
    }

    $expected = $DB->get_field('course_modules', 'completionexpected', ['id' => $cmid]);
    \core_completion\api::update_completion_date_event($cmid, 'exitticket', $record, $expected ?: null);
}

/**
 * Rebuilds the calendar entries, for example after a restore.
 *
 * @param int $courseid A course, or 0 for all.
 * @param stdClass|int|null $instance One activity.
 * @param stdClass|null $cm Its course module.
 * @return bool
 */
function exitticket_refresh_events($courseid = 0, $instance = null, $cm = null) {
    global $DB;

    if ($instance) {
        $instances = [is_object($instance) ? $instance : $DB->get_record('exitticket', ['id' => $instance], '*', MUST_EXIST)];
    } else {
        $instances = $DB->get_records('exitticket', $courseid ? ['course' => $courseid] : []);
    }
    foreach ($instances as $exitticket) {
        $module = get_coursemodule_from_instance('exitticket', $exitticket->id, $exitticket->course);
        if ($module) {
            exitticket_update_calendar($exitticket, $module->id);
        }
    }
    return true;
}

/**
 * Offers a student the "answer" link for a calendar entry on the timeline.
 *
 * @param calendar_event $event The calendar entry.
 * @param \core_calendar\action_factory $factory Makes the action.
 * @param int $userid The user, or 0 for the current one.
 * @return \core_calendar\local\event\entities\action_interface|null
 */
function mod_exitticket_core_calendar_provide_event_action(
    calendar_event $event,
    \core_calendar\action_factory $factory,
    int $userid = 0
) {
    global $USER;

    $userid = $userid ?: $USER->id;
    $cm = get_fast_modinfo($event->courseid, $userid)->instances['exitticket'][$event->instance];
    if (!$cm->uservisible || !has_capability('mod/exitticket:submit', $cm->context, $userid, false)) {
        return null;
    }
    $attempt = \mod_exitticket\local\ticket::get_attempt($event->instance, $userid);
    $now = \core\di::get(\core\clock::class)->time();
    $closes = $cm->customdata['timeclose'] ?? 0;
    if (($attempt && $attempt->status === 'finished') || ($closes && $closes <= $now)) {
        return null;
    }
    return $factory->create_instance(
        get_string('answerticket', 'mod_exitticket'),
        new moodle_url('/mod/exitticket/view.php', ['id' => $cm->id]),
        1,
        ($cm->customdata['timeopen'] ?? 0) <= $now
    );
}

/**
 * Information cached for the course page: completion rule and dates.
 *
 * @param stdClass $coursemodule The course module.
 * @return cached_cm_info|false
 */
function exitticket_get_coursemodule_info($coursemodule) {
    global $DB;

    $fields = 'id, name, intro, introformat, timeopen, timeclose, completionsubmit';
    $exitticket = $DB->get_record('exitticket', ['id' => $coursemodule->instance], $fields);
    if (!$exitticket) {
        return false;
    }
    $info = new cached_cm_info();
    $info->name = $exitticket->name;
    if ($coursemodule->showdescription) {
        $info->content = format_module_intro('exitticket', $exitticket, $coursemodule->id, false);
    }
    if ($coursemodule->completion == COMPLETION_TRACKING_AUTOMATIC) {
        $info->customdata['customcompletionrules']['completionsubmit'] = $exitticket->completionsubmit;
    }
    foreach (['timeopen', 'timeclose'] as $field) {
        if ($exitticket->$field) {
            $info->customdata[$field] = (int) $exitticket->$field;
        }
    }
    return $info;
}

/**
 * Adds the exit ticket option to the course reset form.
 *
 * @param MoodleQuickForm $mform The form.
 */
function exitticket_reset_course_form_definition(&$mform) {
    $mform->addElement('header', 'exitticketheader', get_string('modulenameplural', 'mod_exitticket'));
    $mform->addElement('advcheckbox', 'reset_exitticket', get_string('resetanswers', 'mod_exitticket'));
}

/**
 * Course reset defaults.
 *
 * @param stdClass $course The course.
 * @return array
 */
function exitticket_reset_course_form_defaults($course) {
    return ['reset_exitticket' => 1];
}

/**
 * Deletes all attempts and answers in a course, keeping the questions, and moves the dates.
 *
 * @param stdClass $data The reset form's data.
 * @return array What was done.
 */
function exitticket_reset_userdata($data) {
    global $DB;

    $component = get_string('modulenameplural', 'mod_exitticket');
    $status = [];
    if (!empty($data->reset_exitticket)) {
        $attempts = 'SELECT a.id FROM {exitticket_attempt} a JOIN {exitticket} e ON e.id = a.exitticketid WHERE e.course = ?';
        $DB->delete_records_select('exitticket_answer', "attemptid IN ($attempts)", [$data->courseid]);
        $DB->delete_records_select(
            'exitticket_answer',
            'attemptid = 0 AND questionid IN (
                SELECT q.id FROM {exitticket_question} q JOIN {exitticket} e ON e.id = q.exitticketid WHERE e.course = ?
            )',
            [$data->courseid]
        );
        $DB->delete_records_select(
            'exitticket_attempt',
            'exitticketid IN (SELECT id FROM {exitticket} WHERE course = ?)',
            [$data->courseid]
        );
        $status[] = ['component' => $component, 'item' => get_string('resetanswers', 'mod_exitticket'), 'error' => false];
    }
    if ($data->timeshift) {
        shift_course_mod_dates('exitticket', ['timeopen', 'timeclose'], $data->timeshift, $data->courseid);
        exitticket_refresh_events($data->courseid);
        $status[] = ['component' => $component, 'item' => get_string('date'), 'error' => false];
    }
    return $status;
}

/**
 * Describes the completion rule where the course's rules are listed.
 *
 * @param cm_info|stdClass $cm With completion and customdata.
 * @return string[]
 */
function mod_exitticket_get_completion_active_rule_descriptions($cm) {
    if ($cm->completion != COMPLETION_TRACKING_AUTOMATIC || empty($cm->customdata['customcompletionrules']['completionsubmit'])) {
        return [];
    }
    return [get_string('completiondetail:submit', 'mod_exitticket')];
}
