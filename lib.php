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
    $DB->delete_records('exitticket', ['id' => $id]);
    return true;
}
