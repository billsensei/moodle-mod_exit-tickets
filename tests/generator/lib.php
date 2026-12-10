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
 * Test data generator.
 *
 * @package    mod_exitticket
 * @copyright  2026 Bill White
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Creates Exit Tickets, questions and attempts for tests.
 */
class mod_exitticket_generator extends testing_module_generator {
    /**
     * Creates a question.
     *
     * @param array $record Needs exitticketid; other columns are optional.
     * @return stdClass The question record.
     */
    public function create_question(array $record): stdClass {
        global $DB;

        $count = $DB->count_records('exitticket_question', ['exitticketid' => $record['exitticketid']]);
        $record += [
            'sortorder' => $count + 1,
            'qtype' => 'yesno',
            'questiontext' => 'Question ' . ($count + 1),
            'questiontextformat' => FORMAT_HTML,
        ];
        $id = $DB->insert_record('exitticket_question', (object) $record);
        return $DB->get_record('exitticket_question', ['id' => $id], '*', MUST_EXIST);
    }

    /**
     * Creates an attempt.
     *
     * @param array $record Needs exitticketid and userid.
     * @return stdClass The attempt record.
     */
    public function create_attempt(array $record): stdClass {
        global $DB;

        $record += ['timestart' => time(), 'status' => 'inprogress'];
        $id = $DB->insert_record('exitticket_attempt', (object) $record);
        return $DB->get_record('exitticket_attempt', ['id' => $id], '*', MUST_EXIST);
    }

    /**
     * Creates one anonymous response: answers with no attempt, linked only by a random code.
     *
     * @param array $record Needs exitticketid and answers (question id => text or number); or answer, which goes to
     *      the first question.
     * @return string The code of the response.
     */
    public function create_anonymous_response(array $record): string {
        global $DB;

        $questions = $DB->get_records('exitticket_question', ['exitticketid' => $record['exitticketid']], 'sortorder, id');
        $answers = $record['answers'] ?? [reset($questions)->id => $record['answer']];
        $key = bin2hex(random_bytes(16));
        foreach ($answers as $questionid => $value) {
            $DB->insert_record('exitticket_answer', [
                'attemptid' => 0,
                'responsekey' => $key,
                'questionid' => $questionid,
                'answertext' => is_int($value) ? null : $value,
                'answernum' => is_int($value) ? $value : null,
            ]);
        }
        return $key;
    }
}
