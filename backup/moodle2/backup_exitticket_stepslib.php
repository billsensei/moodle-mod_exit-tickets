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
 * What goes into a backup.
 *
 * @package    mod_exitticket
 * @copyright  2026 Bill White
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Describes the backup of one Exit Ticket.
 */
class backup_exitticket_activity_structure_step extends backup_activity_structure_step {
    #[\Override]
    protected function define_structure() {
        $exitticket = new backup_nested_element('exitticket', ['id'], [
            'name', 'intro', 'introformat', 'timeopen', 'timeclose', 'completionsubmit', 'timecreated', 'timemodified',
        ]);
        $questions = new backup_nested_element('questions');
        $question = new backup_nested_element('question', ['id'], [
            'sortorder', 'qtype', 'questiontext', 'questiontextformat', 'required', 'options', 'scalelow', 'scalehigh',
            'mediaalt', 'mediatranscript', 'mediatranscriptformat',
        ]);
        $attempts = new backup_nested_element('attempts');
        $attempt = new backup_nested_element('attempt', ['id'], [
            'userid', 'timestart', 'timefinish', 'duration', 'activetime', 'status',
        ]);
        $answers = new backup_nested_element('answers');
        $answer = new backup_nested_element('answer', ['id'], ['questionid', 'answertext', 'answernum']);

        // Questions come first, so that restore knows their new ids before it reads answers.
        $exitticket->add_child($questions);
        $questions->add_child($question);
        $exitticket->add_child($attempts);
        $attempts->add_child($attempt);
        $attempt->add_child($answers);
        $answers->add_child($answer);

        $exitticket->set_source_table('exitticket', ['id' => backup::VAR_ACTIVITYID]);
        $question->set_source_table('exitticket_question', ['exitticketid' => backup::VAR_PARENTID], 'sortorder, id');
        if ($this->get_setting_value('userinfo')) {
            $attempt->set_source_table('exitticket_attempt', ['exitticketid' => backup::VAR_PARENTID], 'id');
            $answer->set_source_table('exitticket_answer', ['attemptid' => backup::VAR_PARENTID], 'id');
        }

        $attempt->annotate_ids('user', 'userid');
        $exitticket->annotate_files('mod_exitticket', 'intro', null);
        $question->annotate_files('mod_exitticket', 'questiontext', 'id');
        $question->annotate_files('mod_exitticket', 'questionmedia', 'id');

        return $this->prepare_activity_structure($exitticket);
    }
}
