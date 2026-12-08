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
 * Tests for answering a ticket.
 *
 * @package    mod_exitticket
 * @copyright  2026 Bill White
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_exitticket;

use mod_exitticket\local\question_types\question_type;
use mod_exitticket\local\questions;
use mod_exitticket\local\ticket;
use mod_exitticket\output\ticket_page;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Opening times, timing, one attempt, answer checking and the page data.
 *
 * @package    mod_exitticket
 */
#[CoversClass(ticket::class)]
#[CoversClass(question_type::class)]
#[CoversClass(ticket_page::class)]
final class ticket_test extends \advanced_testcase {
    /**
     * Creates a course, ticket and enrolled student.
     *
     * @param array $settings Activity settings.
     * @return array Course, activity, context and student.
     */
    private function setup_ticket(array $settings = []): array {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $activity = $this->getDataGenerator()->create_module('exitticket', ['course' => $course->id] + $settings);
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        return [$course, $activity, \context_module::instance($activity->cmid), $student];
    }

    /**
     * Creates one question of each type.
     *
     * @param int $exitticketid The ticket.
     * @return \stdClass[] The questions, indexed by id.
     */
    private function five_questions(int $exitticketid): array {
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_exitticket');
        $options = '["ship","sheep","shop"]';
        foreach (question_type::NAMES as $type) {
            $generator->create_question([
                'exitticketid' => $exitticketid,
                'qtype' => $type,
                'options' => $options,
                'scalelow' => 'Lost',
                'scalehigh' => 'Clear',
                'required' => $type === 'shorttext' ? 0 : 1,
            ]);
        }
        return questions::all($exitticketid);
    }

    public function test_availability(): void {
        $this->mock_clock_with_frozen(1000);
        $cases = [
            [0, 0, ticket::OPEN],
            [1001, 0, ticket::NOT_YET_OPEN],
            [1000, 1001, ticket::OPEN],
            [0, 1000, ticket::CLOSED],
        ];
        foreach ($cases as [$open, $close, $expected]) {
            $this->assertSame($expected, ticket::availability((object) ['timeopen' => $open, 'timeclose' => $close]));
        }
    }

    public function test_only_enrolled_students_answer(): void {
        [$course, , $context, $student] = $this->setup_ticket();
        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');

        $this->setUser($student);
        $this->assertTrue(ticket::can_answer($context));
        $this->setUser($teacher);
        $this->assertFalse(ticket::can_answer($context));
        $this->setAdminUser();
        $this->assertFalse(ticket::can_answer($context));
    }

    public function test_timer_starts_once_and_one_submission_is_kept(): void {
        global $DB;
        [, $activity, , $student] = $this->setup_ticket();
        $questions = $this->five_questions($activity->id);
        $ids = array_keys($questions);
        $clock = $this->mock_clock_with_frozen(5000);

        $attempt = ticket::start($activity->id, $student->id);
        $clock->bump(20);
        $this->assertEquals(5000, ticket::start($activity->id, $student->id)->timestart);

        [$values, $errors] = ticket::check($questions, [
            $ids[0] => '1',
            $ids[1] => ['2', '0'],
            $ids[2] => '4',
            $ids[3] => '0',
            $ids[4] => " 日本語 <b> \r\nline ",
        ]);
        $this->assertSame([], $errors);
        $clock->bump(22);
        $this->assertTrue(ticket::submit($attempt->id, $questions, $values));

        $attempt = ticket::get_attempt($activity->id, $student->id);
        $this->assertSame('finished', $attempt->status);
        $this->assertEquals(5042, $attempt->timefinish);
        $this->assertEquals(42, $attempt->duration);
        $fields = 'questionid, answertext, answernum';
        $answers = $DB->get_records('exitticket_answer', ['attemptid' => $attempt->id], '', $fields);
        $this->assertEquals(1, $answers[$ids[0]]->answernum);
        $this->assertSame('[0,2]', $answers[$ids[1]]->answertext);
        $this->assertEquals(4, $answers[$ids[2]]->answernum);
        $this->assertSame('0', (string) $answers[$ids[3]]->answernum);
        $this->assertSame("日本語 <b> \nline", $answers[$ids[4]]->answertext);

        $this->assertFalse(ticket::submit($attempt->id, $questions, $values));
        $this->assertSame(5, $DB->count_records('exitticket_answer'));
    }

    public function test_missing_required_answers_are_reported_and_optional_ones_skipped(): void {
        [, $activity] = $this->setup_ticket();
        $questions = $this->five_questions($activity->id);

        [$values, $errors] = ticket::check($questions, []);
        $this->assertSame([], $values);
        $this->assertSame(array_slice(array_keys($questions), 0, 4), array_keys($errors));
    }

    /**
     * Values that must not be accepted.
     *
     * @return array
     */
    public static function bad_answer_provider(): array {
        return [
            'not an option' => ['multichoice', '3'],
            'text for a choice' => ['multichoice', 'abc'],
            'array for one choice' => ['multichoice', ['0']],
            'one bad value of several' => ['multiselect', ['0', '9']],
            'below the scale' => ['scale', '0'],
            'above the scale' => ['scale', '6'],
            'neither yes nor no' => ['yesno', '2'],
            'too long' => ['shorttext', str_repeat('あ', 501)],
        ];
    }

    /**
     * Each type refuses values it does not offer.
     *
     * @param string $type The type name.
     * @param mixed $raw The submitted value.
     */
    #[DataProvider('bad_answer_provider')]
    public function test_bad_answers(string $type, mixed $raw): void {
        $question = (object) ['options' => '["a","b","c"]'];
        [$value, $error] = question_type::instance($type)->clean_answer($question, $raw);
        $this->assertNull($value);
        $this->assertNotEmpty($error);
    }

    public function test_page_data_for_media_and_embedded_content(): void {
        global $PAGE;
        [, $activity, $context] = $this->setup_ticket();
        $question = $this->getDataGenerator()->get_plugin_generator('mod_exitticket')->create_question([
            'exitticketid' => $activity->id,
            'questiontext' => '<p>Listen</p><audio controls src="@@PLUGINFILE@@/a.mp3"></audio><script>x()</script>',
            'mediaalt' => 'A "quoted" word',
            'mediatranscript' => "Line <one>\nLine two",
        ]);
        get_file_storage()->create_file_from_string([
            'contextid' => $context->id,
            'component' => 'mod_exitticket',
            'filearea' => 'questionmedia',
            'itemid' => $question->id,
            'filepath' => '/',
            'filename' => 'clip.mp4',
        ], 'content');

        $page = new ticket_page($context, [$question->id => $question], [], [], []);
        $data = $page->export_for_template($PAGE->get_renderer('core'))['questions'][0];

        $this->assertStringContainsString('<audio', $data['text']);
        $this->assertStringContainsString('/mod_exitticket/questiontext/' . $question->id . '/a.mp3', $data['text']);
        $this->assertStringNotContainsString('<script', $data['text']);
        $this->assertTrue($data['media']['isvideo']);
        $this->assertFalse($data['media']['isaudio']);
        $this->assertStringContainsString('/questionmedia/' . $question->id . '/clip.mp4', $data['media']['url']);
        $this->assertStringNotContainsString('<one>', $data['media']['transcript']);
    }
}
