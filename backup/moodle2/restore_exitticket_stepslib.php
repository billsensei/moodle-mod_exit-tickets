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
 * How a backup is put back.
 *
 * @package    mod_exitticket
 * @copyright  2026 Bill White
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use mod_exitticket\local\question_types\question_type;

/**
 * Reads the backup of one Exit Ticket.
 */
class restore_exitticket_activity_structure_step extends restore_activity_structure_step {
    #[\Override]
    protected function define_structure() {
        $paths = [
            new restore_path_element('exitticket', '/activity/exitticket'),
            new restore_path_element('exitticket_question', '/activity/exitticket/questions/question'),
        ];
        if ($this->get_setting_value('userinfo')) {
            $paths[] = new restore_path_element('exitticket_attempt', '/activity/exitticket/attempts/attempt');
            $paths[] = new restore_path_element('exitticket_answer', '/activity/exitticket/attempts/attempt/answers/answer');
            $paths[] = new restore_path_element('exitticket_anonanswer', '/activity/exitticket/anonymousanswers/anonymousanswer');
        }
        return $this->prepare_activity_structure($paths);
    }

    /**
     * Restores the activity.
     *
     * @param array $data From the backup.
     */
    protected function process_exitticket($data) {
        global $DB;
        $data = (object) $data;
        $data->course = $this->get_courseid();
        $data->timeopen = $this->apply_date_offset($data->timeopen);
        $data->timeclose = $this->apply_date_offset($data->timeclose);
        // Backups never hold the public link. A file that does was edited, and its author would know the code.
        $data->publiclink = 0;
        $data->publictoken = null;
        $this->apply_activity_instance($DB->insert_record('exitticket', $data));
    }

    /**
     * Restores a question, unless it is of a type this version does not have.
     *
     * @param array $data From the backup.
     */
    protected function process_exitticket_question($data) {
        global $DB;
        $data = (object) $data;
        if (!in_array($data->qtype, question_type::NAMES, true)) {
            $this->log('Exit Ticket question of unknown type left out', backup::LOG_WARNING);
            return;
        }
        $oldid = $data->id;
        $data->exitticketid = $this->get_new_parentid('exitticket');
        $this->set_mapping('exitticket_question', $oldid, $DB->insert_record('exitticket_question', $data), true);
    }

    /**
     * Restores a student's attempt.
     *
     * @param array $data From the backup.
     */
    protected function process_exitticket_attempt($data) {
        global $DB;
        $data = (object) $data;
        $oldid = $data->id;
        $data->exitticketid = $this->get_new_parentid('exitticket');
        $data->userid = $this->get_mappingid('user', $data->userid);
        // Without its user, or if two old accounts became one, the attempt cannot be kept.
        $conditions = ['exitticketid' => $data->exitticketid, 'userid' => $data->userid];
        if (!$data->userid || $DB->record_exists('exitticket_attempt', $conditions)) {
            $this->set_mapping('exitticket_attempt', $oldid, 0);
            return;
        }
        $this->set_mapping('exitticket_attempt', $oldid, $DB->insert_record('exitticket_attempt', $data));
    }

    /**
     * Restores one answer.
     *
     * @param array $data From the backup.
     */
    protected function process_exitticket_answer($data) {
        global $DB;
        $data = (object) $data;
        $data->attemptid = $this->get_new_parentid('exitticket_attempt');
        $data->questionid = $this->get_mappingid('exitticket_question', $data->questionid);
        if ($data->attemptid && $data->questionid) {
            $DB->insert_record('exitticket_answer', $data);
        }
    }

    /**
     * Restores one answer to an anonymous ticket.
     *
     * @param array $data From the backup.
     */
    protected function process_exitticket_anonanswer($data) {
        global $DB;
        $data = (object) $data;
        $data->attemptid = 0;
        $data->questionid = $this->get_mappingid('exitticket_question', $data->questionid);
        if ($data->questionid) {
            $DB->insert_record('exitticket_answer', $data);
        }
    }

    #[\Override]
    protected function after_execute() {
        $this->add_related_files('mod_exitticket', 'intro', null);
        $this->add_related_files('mod_exitticket', 'questiontext', 'exitticket_question');
        $this->add_related_files('mod_exitticket', 'questionmedia', 'exitticket_question');
    }
}
