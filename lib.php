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
        FEATURE_GRADE_HAS_GRADE => false,
        FEATURE_BACKUP_MOODLE2 => false,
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
    return $DB->insert_record('exitticket', $data);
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
    return $DB->update_record('exitticket', $data);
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
    // Core removes the files when it deletes the activity's context.
    $DB->delete_records_select(
        'exitticket_answer',
        'attemptid IN (SELECT id FROM {exitticket_attempt} WHERE exitticketid = ?)',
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
 * @param string $filearea questiontext or questionmedia.
 * @param array $args Question id, folders and file name.
 * @param bool $forcedownload Whether to download instead of showing.
 * @param array $options Options for send_stored_file().
 * @return bool False if the file cannot be served; otherwise it is sent and the script ends.
 */
function exitticket_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = []) {
    global $DB;

    if ($context->contextlevel != CONTEXT_MODULE || !in_array($filearea, ['questiontext', 'questionmedia'], true)) {
        return false;
    }
    require_login($course, true, $cm);
    if (!has_capability('mod/exitticket:view', $context)) {
        return false;
    }

    $questionid = (int) array_shift($args);
    if (!$DB->record_exists('exitticket_question', ['id' => $questionid, 'exitticketid' => $cm->instance])) {
        return false;
    }
    $filename = array_pop($args);
    $filepath = $args ? '/' . implode('/', $args) . '/' : '/';
    $file = get_file_storage()->get_file($context->id, 'mod_exitticket', $filearea, $questionid, $filepath, $filename);
    if (!$file || $file->is_directory()) {
        return false;
    }

    send_stored_file($file, null, 0, $forcedownload, $options);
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
