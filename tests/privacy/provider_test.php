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
 * Privacy provider tests.
 *
 * @package    mod_exitticket
 * @copyright  2026 Bill White
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_exitticket\privacy;

use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Finding, exporting and deleting students' data.
 *
 * @package    mod_exitticket
 */
#[CoversClass(provider::class)]
final class provider_test extends \core_privacy\tests\provider_testcase {
    /** @var \context_module[] Two ticket contexts. */
    private $contexts = [];

    /** @var \stdClass[] Two students. */
    private $students = [];

    #[\Override]
    protected function setUp(): void {
        global $DB;
        parent::setUp();
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $this->students = [
            $this->getDataGenerator()->create_and_enrol($course, 'student'),
            $this->getDataGenerator()->create_and_enrol($course, 'student'),
        ];
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_exitticket');
        for ($i = 0; $i < 2; $i++) {
            $activity = $this->getDataGenerator()->create_module('exitticket', ['course' => $course->id]);
            $this->contexts[] = \context_module::instance($activity->cmid);
            $question = $generator->create_question(['exitticketid' => $activity->id, 'qtype' => 'shorttext']);
            foreach ($this->students as $student) {
                $attempt = $generator->create_attempt(['exitticketid' => $activity->id, 'userid' => $student->id]);
                $DB->insert_record('exitticket_answer', [
                    'attemptid' => $attempt->id,
                    'questionid' => $question->id,
                    'answertext' => 'Words from ' . $student->id,
                ]);
            }
        }
    }

    /**
     * Counts a student's attempts and all answers left.
     *
     * @param int $studentindex Which student.
     * @return array Attempts of the student, and answers in total.
     */
    private function counts(int $studentindex): array {
        global $DB;
        return [
            $DB->count_records('exitticket_attempt', ['userid' => $this->students[$studentindex]->id]),
            $DB->count_records('exitticket_answer'),
        ];
    }

    public function test_contexts_users_and_export(): void {
        $user = $this->students[0];
        $contextids = provider::get_contexts_for_userid($user->id)->get_contextids();
        $this->assertEqualsCanonicalizing([$this->contexts[0]->id, $this->contexts[1]->id], $contextids);

        $userlist = new userlist($this->contexts[0], 'mod_exitticket');
        provider::get_users_in_context($userlist);
        $this->assertEqualsCanonicalizing([$this->students[0]->id, $this->students[1]->id], $userlist->get_userids());

        $this->export_context_data_for_user($user->id, $this->contexts[0], 'mod_exitticket');
        $data = writer::with_context($this->contexts[0])->get_data();
        $this->assertCount(1, $data->attempt->answers);
        $this->assertSame('Words from ' . $user->id, $data->attempt->answers[0]->answertext);
    }

    public function test_delete_one_user_in_one_ticket(): void {
        provider::delete_data_for_user(
            new approved_contextlist($this->students[0], 'mod_exitticket', [$this->contexts[0]->id])
        );
        $this->assertSame([1, 3], $this->counts(0));
        $this->assertSame([2, 3], $this->counts(1));
    }

    public function test_delete_listed_users(): void {
        provider::delete_data_for_users(
            new approved_userlist($this->contexts[0], 'mod_exitticket', [$this->students[1]->id])
        );
        $this->assertSame([1, 3], $this->counts(1));
        $this->assertSame([2, 3], $this->counts(0));
    }

    public function test_delete_everyone_in_a_ticket(): void {
        provider::delete_data_for_all_users_in_context($this->contexts[1]);
        $this->assertSame([1, 2], $this->counts(0));
        $this->assertSame([1, 2], $this->counts(1));
    }
}
