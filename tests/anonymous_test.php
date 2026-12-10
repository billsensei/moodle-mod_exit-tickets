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

namespace mod_exitticket;

use mod_exitticket\local\report;
use mod_exitticket\local\ticket;
use mod_exitticket\privacy\provider;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Tests for anonymous tickets: answers kept apart from names, what the report shows, and housekeeping.
 *
 * @package    mod_exitticket
 * @copyright  2026 Bill White
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(report::class)]
#[CoversClass(ticket::class)]
#[CoversClass(provider::class)]
final class anonymous_test extends \advanced_testcase {
    /**
     * A ticket with a choice question and a text question, and some students who each submit.
     *
     * @param bool $anonymous Whether the ticket is anonymous.
     * @param int $submitting How many of the students submit.
     * @param array $moduleoptions More settings for the activity.
     * @return array Course, activity record, questions, students.
     */
    private function ticket_with_responses(bool $anonymous, int $submitting, array $moduleoptions = []): array {
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $exitticket = $generator->create_module(
            'exitticket',
            ['course' => $course->id, 'anonymous' => $anonymous ? 1 : 0] + $moduleoptions
        );
        $plugin = $generator->get_plugin_generator('mod_exitticket');
        $choice = $plugin->create_question([
            'exitticketid' => $exitticket->id,
            'qtype' => 'multichoice',
            'options' => '["ship","sheep"]',
        ]);
        $text = $plugin->create_question(['exitticketid' => $exitticket->id, 'qtype' => 'shorttext']);
        $questions = [$choice->id => $choice, $text->id => $text];

        $students = [];
        foreach (['Aoki', 'Baba', 'Chiba', 'Daido'] as $index => $lastname) {
            $student = $generator->create_and_enrol($course, 'student', ['lastname' => $lastname]);
            $students[] = $student;
            $attempt = ticket::start($exitticket->id, $student->id);
            if ($index < $submitting) {
                ticket::submit($attempt->id, $questions, [$choice->id => $index % 2, $text->id => "note from $lastname"], 5);
            }
        }
        return [$course, $exitticket, $questions, $students];
    }

    public function test_answers_have_no_link_to_the_student(): void {
        global $DB;
        [, $exitticket, $questions, $students] = $this->ticket_with_responses(true, 3);

        // Participation is kept: who submitted, and when. How long they took is not.
        $attempts = $DB->get_records('exitticket_attempt', ['exitticketid' => $exitticket->id], 'userid');
        $this->assertCount(4, $attempts);
        $finished = array_filter($attempts, fn($attempt) => $attempt->status === 'finished');
        $this->assertCount(3, $finished);
        foreach ($finished as $attempt) {
            $this->assertNull($attempt->duration);
            $this->assertNull($attempt->activetime);
            $this->assertNotEmpty($attempt->timefinish);
        }

        // The answers point at no attempt, and carry nothing that identifies a user.
        $answers = $DB->get_records('exitticket_answer');
        $this->assertCount(6, $answers);
        $keys = [];
        foreach ($answers as $answer) {
            $this->assertEquals(0, $answer->attemptid);
            $this->assertMatchesRegularExpression('/^[0-9a-f]{32}$/', $answer->responsekey);
            $keys[$answer->responsekey] = true;
            $this->assertEqualsCanonicalizing(
                ['id', 'attemptid', 'questionid', 'answertext', 'answernum', 'responsekey'],
                array_keys((array) $answer)
            );
        }
        $this->assertCount(3, $keys, 'The two answers of one response share a code, and responses differ.');

        // The named reading finds no answers for any student.
        $context = \core\context\module::instance($exitticket->cmid);
        [$rows] = report::rows($context, $exitticket->id, array_column($students, 'id'));
        foreach ($rows as $row) {
            $this->assertSame([], $row->answers);
        }
    }

    public function test_a_named_ticket_still_links_answers_to_attempts(): void {
        global $DB;
        [, $exitticket, , $students] = $this->ticket_with_responses(false, 2);

        $attempt = ticket::get_attempt($exitticket->id, $students[0]->id);
        $this->assertNotNull($attempt->duration);
        $answers = $DB->get_records('exitticket_answer', ['attemptid' => $attempt->id]);
        $this->assertCount(2, $answers);
        foreach ($answers as $answer) {
            $this->assertSame('named', $answer->responsekey);
        }
        $this->assertSame(0, $DB->count_records('exitticket_answer', ['attemptid' => 0]));
        $this->assertSame([], report::anonymous_rows($exitticket->id));
    }

    public function test_responses_are_complete_numbered_and_not_in_submission_order(): void {
        [, $exitticket, $questions] = $this->ticket_with_responses(true, 4);

        $rows = report::anonymous_rows($exitticket->id);
        $this->assertSame([1, 2, 3, 4], array_column($rows, 'number'));
        $texts = [];
        foreach ($rows as $row) {
            $this->assertCount(2, $row->answers);
            $texts[] = $row->answers[array_key_last($questions)]->answertext;
        }
        $this->assertEqualsCanonicalizing(
            ['note from Aoki', 'note from Baba', 'note from Chiba', 'note from Daido'],
            $texts
        );

        // The order is the order of the random codes, which has nothing to do with who came first.
        $keys = [];
        foreach ($rows as $row) {
            $keys[] = reset($row->answers)->responsekey;
        }
        $sorted = $keys;
        sort($sorted, SORT_STRING);
        $this->assertSame($sorted, $keys);

        // The summary works on these rows as on named ones.
        $summary = report::summary($questions, $rows);
        $this->assertSame(4, $summary[array_key_first($questions)]['answered']);
        $this->assertSame([0 => 2, 1 => 2], $summary[array_key_first($questions)]['counts']);
        $this->assertCount(4, $summary[array_key_last($questions)]['texts']);
    }

    public function test_results_wait_for_enough_students(): void {
        $expectations = [0 => report::ANONYMOUS_TOO_FEW, 2 => report::ANONYMOUS_TOO_FEW, 3 => report::ANONYMOUS_OK];
        foreach ($expectations as $submitting => $expected) {
            [$course, $exitticket] = $this->ticket_with_responses(true, $submitting);
            $cm = get_fast_modinfo($course)->get_cm($exitticket->cmid);
            $context = \core\context\module::instance($exitticket->cmid);
            $this->assertSame($expected, report::anonymous_access($cm, $context), "$submitting submitted");
        }
    }

    public function test_separate_groups_hide_results_from_teachers_who_see_only_their_groups(): void {
        [$course, $exitticket] = $this->ticket_with_responses(true, 4, ['groupmode' => SEPARATEGROUPS]);
        $cm = get_fast_modinfo($course)->get_cm($exitticket->cmid);
        $context = \core\context\module::instance($exitticket->cmid);

        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'teacher');
        $this->setUser($teacher);
        $this->assertSame(report::ANONYMOUS_GROUPS, report::anonymous_access($cm, $context));

        $editingteacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');
        $this->setUser($editingteacher);
        $this->assertSame(report::ANONYMOUS_OK, report::anonymous_access($cm, $context));
    }

    public function test_download_has_no_names_or_times(): void {
        [, $exitticket, $questions, $students] = $this->ticket_with_responses(true, 3);
        $context = \core\context\module::instance($exitticket->cmid);

        [$columns, $data] = report::export_anonymous($context, $exitticket->id, $questions);
        $this->assertSame('Response', $columns[0]);
        $this->assertCount(3, $columns);
        $this->assertCount(3, $data);
        $this->assertSame([1, 2, 3], array_column($data, 0));

        $csv = file_get_contents(\core\dataformat::write_data('responses', 'csv', $columns, $data));
        foreach ($students as $student) {
            $this->assertStringNotContainsString($student->lastname . ',', $csv);
            $this->assertStringNotContainsString($student->email, $csv);
        }
    }

    public function test_reset_is_refused(): void {
        [, $exitticket, , $students] = $this->ticket_with_responses(true, 3);

        $this->expectException(\moodle_exception::class);
        report::reset($exitticket->id, $students[0]->id);
    }

    public function test_the_setting_is_fixed_once_a_student_has_started(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $exitticket = $generator->create_module('exitticket', ['course' => $course->id]);
        $this->assertEquals(0, $DB->get_field('exitticket', 'anonymous', ['id' => $exitticket->id]));

        $update = function (int $anonymous) use ($DB, $exitticket): void {
            $data = $DB->get_record('exitticket', ['id' => $exitticket->id], '*', MUST_EXIST);
            $data->instance = $exitticket->id;
            $data->coursemodule = $exitticket->cmid;
            $data->anonymous = $anonymous;
            exitticket_update_instance($data);
        };
        $update(1);
        $this->assertEquals(1, $DB->get_field('exitticket', 'anonymous', ['id' => $exitticket->id]));
        $update(0);
        $this->assertEquals(0, $DB->get_field('exitticket', 'anonymous', ['id' => $exitticket->id]));

        $student = $generator->create_and_enrol($course, 'student');
        ticket::start($exitticket->id, $student->id);
        $update(1);
        $this->assertEquals(0, $DB->get_field('exitticket', 'anonymous', ['id' => $exitticket->id]), 'Not changed after a start.');
    }

    public function test_course_reset_and_deleting_the_activity_remove_anonymous_answers(): void {
        global $DB;
        [$course, $exitticket] = $this->ticket_with_responses(true, 3);
        $this->assertSame(6, $DB->count_records('exitticket_answer'));

        exitticket_reset_userdata((object) ['reset_exitticket' => 1, 'courseid' => $course->id, 'timeshift' => 0]);
        $this->assertSame(0, $DB->count_records('exitticket_answer'));
        $this->assertSame(0, $DB->count_records('exitticket_attempt'));

        [, $other] = $this->ticket_with_responses(true, 3);
        $this->assertSame(6, $DB->count_records('exitticket_answer'));
        if (method_exists(\core_courseformat\local\cmactions::class, 'delete')) {
            \core_courseformat\formatactions::cm($other->course)->delete($other->cmid);
        } else {
            // Moodle 5.1 has only the global function.
            course_delete_module($other->cmid);
        }
        $this->assertSame(0, $DB->count_records('exitticket_answer'));
    }

    public function test_privacy(): void {
        global $DB;
        [, $exitticket, , $students] = $this->ticket_with_responses(true, 3);
        $context = \core\context\module::instance($exitticket->cmid);

        // The student's participation is theirs; the answers are not identifiable, so they stay and are not exported.
        $this->setUser($students[0]);
        $contextlist = provider::get_contexts_for_userid($students[0]->id);
        $approved = new \core_privacy\local\request\approved_contextlist(
            $students[0],
            'mod_exitticket',
            $contextlist->get_contextids()
        );
        provider::export_user_data($approved);
        $exported = \core_privacy\local\request\writer::with_context($context)->get_data([]);
        $this->assertSame([], $exported->attempt->answers);
        $this->assertNotEmpty($exported->attempt->note);

        provider::delete_data_for_user($approved);
        $this->assertFalse($DB->record_exists('exitticket_attempt', ['userid' => $students[0]->id]));
        $this->assertSame(6, $DB->count_records('exitticket_answer'));

        provider::delete_data_for_all_users_in_context($context);
        $this->assertSame(0, $DB->count_records('exitticket_answer'));
        $this->assertSame(0, $DB->count_records('exitticket_attempt'));
    }

    public function test_backup_and_restore_keep_responses_without_linking_them(): void {
        global $CFG, $DB, $USER;
        require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
        require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');
        [$course, $exitticket, $questions] = $this->ticket_with_responses(true, 3);
        $CFG->backup_file_logger_level = \backup::LOG_NONE;
        $token = bin2hex(random_bytes(16));
        $DB->update_record('exitticket', (object) ['id' => $exitticket->id, 'publiclink' => 1, 'publictoken' => $token]);

        $bc = new \backup_controller(
            \backup::TYPE_1COURSE,
            $course->id,
            \backup::FORMAT_MOODLE,
            \backup::INTERACTIVE_NO,
            \backup::MODE_SAMESITE,
            $USER->id
        );
        $bc->execute_plan();
        $backupid = $bc->get_backupid();
        $bc->get_results()['backup_destination']->extract_to_pathname(
            get_file_packer('application/vnd.moodle.backup'),
            make_backup_temp_directory($backupid)
        );
        $bc->destroy();

        // The backup file has the anonymous answers, but not their row ids: those run in the order they were saved.
        $xml = '';
        foreach (glob(make_backup_temp_directory($backupid) . '/activities/exitticket_*/exitticket.xml') as $file) {
            $xml .= file_get_contents($file);
        }
        $this->assertSame(6, substr_count($xml, '<anonymousanswer>'));
        $this->assertStringNotContainsString('<anonymousanswer id=', $xml);
        // The public link is not copied: a copy of the ticket never shares the original's address.
        $this->assertStringNotContainsString($token, $xml);
        $keys = [];
        $pattern = '#<anonymousanswer>\s*<questionid>\d+</questionid>\s*<responsekey>([0-9a-f]{32})</responsekey>#';
        preg_match_all($pattern, $xml, $keys);
        $sorted = $keys[1];
        sort($sorted, SORT_STRING);
        $this->assertSame($sorted, $keys[1], 'In the order of the random codes.');

        $newcourse = \restore_dbops::create_new_course('Copy', 'copy', $course->category);
        $rc = new \restore_controller(
            $backupid,
            $newcourse,
            \backup::INTERACTIVE_NO,
            \backup::MODE_SAMESITE,
            $USER->id,
            \backup::TARGET_NEW_COURSE
        );
        $this->assertTrue($rc->execute_precheck());
        $rc->execute_plan();
        $rc->destroy();

        $copy = $DB->get_record('exitticket', ['course' => $newcourse], '*', MUST_EXIST);
        $this->assertEquals(1, $copy->anonymous);
        $this->assertEquals(0, $copy->publiclink);
        $this->assertNull($copy->publictoken);
        $this->assertSame($token, $DB->get_field('exitticket', 'publictoken', ['id' => $exitticket->id]));
        $this->assertCount(3, report::anonymous_rows($copy->id));
        $copyquestions = $DB->get_records('exitticket_question', ['exitticketid' => $copy->id]);
        $this->assertCount(2, $copyquestions);
        $this->assertSame(3, $DB->count_records('exitticket_attempt', ['exitticketid' => $copy->id, 'status' => 'finished']));
        // Original and copy: six answers each, none with an attempt.
        $this->assertSame(12, $DB->count_records('exitticket_answer', ['attemptid' => 0]));
        $this->assertSame(12, $DB->count_records('exitticket_answer'));
    }
}
