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
 * Tests for question storage and its rules.
 *
 * @package    mod_exitticket
 * @copyright  2026 Bill White
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_exitticket;

use mod_exitticket\form\question_form;
use mod_exitticket\local\question_types\question_type;
use mod_exitticket\local\questions;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Question storage, limits, locking, files and validation.
 *
 * @package    mod_exitticket
 */
#[CoversClass(questions::class)]
#[CoversClass(question_type::class)]
#[CoversClass(question_form::class)]
final class questions_test extends \advanced_testcase {
    /** @var \stdClass The course. */
    private $course;

    /** @var \stdClass The activity. */
    private $ticket;

    /** @var \context_module The activity context. */
    private $context;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        $this->course = $this->getDataGenerator()->create_course();
        $this->ticket = $this->getDataGenerator()->create_module('exitticket', ['course' => $this->course->id]);
        $this->context = \context_module::instance($this->ticket->cmid);
    }

    /**
     * Puts a file in a new draft area.
     *
     * @param string|null $filename The file name, or null for an empty area.
     * @return int The draft item id.
     */
    private function draft(?string $filename = null): int {
        global $USER;
        $itemid = file_get_unused_draft_itemid();
        if ($filename) {
            get_file_storage()->create_file_from_string([
                'contextid' => \context_user::instance($USER->id)->id,
                'component' => 'user',
                'filearea' => 'draft',
                'itemid' => $itemid,
                'filepath' => '/',
                'filename' => $filename,
            ], 'content');
        }
        return $itemid;
    }

    /**
     * Builds the data the question form would return.
     *
     * @param array $override Values to change.
     * @return \stdClass
     */
    private function formdata(array $override = []): \stdClass {
        return (object) ($override + [
            'questionid' => 0,
            'qtype' => 'multichoice',
            'questiontext_editor' => ['text' => '<p>Which?</p>', 'format' => FORMAT_HTML, 'itemid' => $this->draft()],
            'option0' => 'Red',
            'option1' => '',
            'option2' => 'Blue',
            'required' => 1,
            'media' => $this->draft(),
        ]);
    }

    /**
     * Saves a question.
     *
     * @param array $override Values to change.
     * @return int The question id.
     */
    private function save(array $override = []): int {
        return questions::save($this->course, $this->context, $this->ticket->id, $this->formdata($override));
    }

    /**
     * Counts the plugin's stored files for a question.
     *
     * @param int $questionid The question.
     * @return int
     */
    private function mediacount(int $questionid): int {
        $fs = get_file_storage();
        return count($fs->get_area_files($this->context->id, 'mod_exitticket', 'questionmedia', $questionid, 'id', false));
    }

    /**
     * Makes a student start the ticket.
     */
    private function start_attempt(): void {
        $user = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->get_plugin_generator('mod_exitticket')
            ->create_attempt(['exitticketid' => $this->ticket->id, 'userid' => $user->id]);
    }

    public function test_each_type_stores_only_its_own_definition(): void {
        $id = $this->save(['media' => $this->draft('sound.mp3')]);
        $question = questions::get($this->ticket->id, $id);
        $this->assertSame('["Red","Blue"]', $question->options);
        $this->assertSame('<p>Which?</p>', $question->questiontext);
        $this->assertSame(1, $this->mediacount($id));

        $this->save(['questionid' => $id, 'qtype' => 'scale', 'scalelow' => 'Lost', 'scalehigh' => 'Clear']);
        $question = questions::get($this->ticket->id, $id);
        $this->assertNull($question->options);
        $this->assertSame('Lost', $question->scalelow);
        $this->assertSame('Clear', $question->scalehigh);
    }

    public function test_no_more_than_five_questions(): void {
        for ($i = 0; $i < questions::MAX; $i++) {
            $this->save();
        }
        $this->expectException(\moodle_exception::class);
        $this->save();
    }

    public function test_move_and_delete_keep_the_order_and_remove_files(): void {
        $first = $this->save();
        $second = $this->save(['media' => $this->draft('sound.mp3')]);
        $third = $this->save();

        questions::move($this->ticket->id, $third, -1);
        questions::move($this->ticket->id, $first, -1);
        $this->assertSame([$first, $third, $second], array_keys(questions::all($this->ticket->id)));

        questions::delete($this->context, $this->ticket->id, $second);
        $this->assertSame(0, $this->mediacount($second));
        $this->assertSame([1, 2], array_values(array_map(
            fn($q) => (int) $q->sortorder,
            questions::all($this->ticket->id)
        )));
    }

    public function test_started_ticket_keeps_definitions_but_allows_text_changes(): void {
        $id = $this->save();
        $this->start_attempt();

        $this->save([
            'questionid' => $id,
            'qtype' => 'yesno',
            'option0' => 'Green',
            'questiontext_editor' => ['text' => 'New wording', 'format' => FORMAT_HTML, 'itemid' => $this->draft()],
        ]);
        $question = questions::get($this->ticket->id, $id);
        $this->assertSame('multichoice', $question->qtype);
        $this->assertSame('["Red","Blue"]', $question->options);
        $this->assertSame('New wording', $question->questiontext);

        $this->expectException(\moodle_exception::class);
        questions::delete($this->context, $this->ticket->id, $id);
    }

    public function test_a_question_of_another_ticket_is_refused(): void {
        $id = $this->save();
        $other = $this->getDataGenerator()->create_module('exitticket', ['course' => $this->course->id]);

        $this->expectException(\dml_missing_record_exception::class);
        questions::get($other->id, $id);
    }

    public function test_deleting_the_activity_removes_everything(): void {
        global $DB;
        $id = $this->save(['media' => $this->draft('sound.mp3')]);
        $this->start_attempt();
        $attempt = $DB->get_record('exitticket_attempt', ['exitticketid' => $this->ticket->id], '*', MUST_EXIST);
        $DB->insert_record('exitticket_answer', ['attemptid' => $attempt->id, 'questionid' => $id, 'answernum' => 0]);

        if (method_exists(\core_courseformat\local\cmactions::class, 'delete')) {
            \core_courseformat\formatactions::cm($this->ticket->course)->delete($this->ticket->cmid);
        } else {
            // Moodle 5.1 has only the global function.
            course_delete_module($this->ticket->cmid);
        }

        foreach (['exitticket', 'exitticket_question', 'exitticket_attempt', 'exitticket_answer'] as $table) {
            $this->assertSame(0, $DB->count_records($table), $table);
        }
        $this->assertSame(0, $DB->count_records('files', ['component' => 'mod_exitticket']));
    }

    /**
     * Cases for the type definitions.
     *
     * @return array
     */
    public static function definition_provider(): array {
        return [
            'one option' => ['multichoice', ['option0' => 'A'], ['option0']],
            'repeated option' => ['multiselect', ['option0' => 'A', 'option1' => 'A'], ['option0']],
            'two options' => ['multiselect', ['option0' => 'A', 'option1' => 'B'], []],
            'scale without labels' => ['scale', ['scalelow' => ' '], ['scalelow', 'scalehigh']],
            'scale labels too long' => [
                'scale', ['scalelow' => str_repeat('a', 101), 'scalehigh' => str_repeat('é', 101)], ['scalelow', 'scalehigh'],
            ],
            'scale labels at the limit' => ['scale', ['scalelow' => 'Low', 'scalehigh' => str_repeat('é', 100)], []],
            'yes or no' => ['yesno', [], []],
            'short text' => ['shorttext', [], []],
        ];
    }

    /**
     * Each type checks its own fields.
     *
     * @param string $type The type name.
     * @param array $data Form data.
     * @param array $fields Fields expected to have errors.
     */
    #[DataProvider('definition_provider')]
    public function test_definition_validation(string $type, array $data, array $fields): void {
        $this->assertSame($fields, array_keys(question_type::instance($type)->validate_definition($data)));
    }

    public function test_form_refuses_files_browsers_cannot_show(): void {
        $form = new question_form(null, ['course' => $this->course, 'context' => $this->context, 'locked' => false]);
        foreach (['clip.avi', 'scan.tif', 'song.wma'] as $filename) {
            $data = (array) $this->formdata(['media' => $this->draft($filename), 'mediaalt' => 'Something']);
            $this->assertSame(['media'], array_keys($form->validation($data, [])), $filename);
        }
    }

    public function test_form_requires_text_and_alt_text_for_images(): void {
        $form = new question_form(null, ['course' => $this->course, 'context' => $this->context, 'locked' => false]);
        $data = (array) $this->formdata(['media' => $this->draft('picture.jpg')]);
        $data['questiontext_editor']['text'] = '<p>&nbsp;</p>';

        $errors = $form->validation($data, []);
        $this->assertArrayHasKey('questiontext_editor', $errors);
        $this->assertArrayHasKey('mediaalt', $errors);

        $data['questiontext_editor']['text'] = '<p><img src="x.png" alt="A map"></p>';
        $data['mediaalt'] = 'A cat';
        $this->assertSame([], $form->validation($data, []));

        $data['mediaalt'] = '';
        $data['media'] = $this->draft('sound.mp3');
        $this->assertSame([], $form->validation($data, []));
    }
}
