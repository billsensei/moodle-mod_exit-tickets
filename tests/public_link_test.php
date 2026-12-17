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

use mod_exitticket\local\public_link;
use mod_exitticket\local\report;
use mod_exitticket\local\ticket;
use mod_exitticket\output\ticket_page;
use PHPUnit\Framework\Attributes\CoversClass;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/exitticket/lib.php');

/**
 * Tests for the public link: answering an anonymous ticket without logging in.
 *
 * @package    mod_exitticket
 * @copyright  2026 Bill White
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(public_link::class)]
#[CoversClass(ticket::class)]
#[CoversClass(ticket_page::class)]
final class public_link_test extends \advanced_testcase {
    /**
     * Makes a course with a ticket that has a public link and two questions.
     *
     * @param array $extra Settings to give the ticket.
     * @return array The ticket record, its questions by id, and its course module.
     */
    private function public_ticket(array $extra = []): array {
        global $DB;
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $module = $generator->create_module('exitticket', ['course' => $course->id, 'anonymous' => 1, 'publiclink' => 1] + $extra);
        $exitticket = $DB->get_record('exitticket', ['id' => $module->id], '*', MUST_EXIST);
        $questiongenerator = $generator->get_plugin_generator('mod_exitticket');
        $questiongenerator->create_question(['exitticketid' => $exitticket->id, 'qtype' => 'shorttext']);
        $questiongenerator->create_question(['exitticketid' => $exitticket->id, 'qtype' => 'yesno']);
        $questions = $DB->get_records('exitticket_question', ['exitticketid' => $exitticket->id], 'sortorder');
        return [$exitticket, $questions, get_coursemodule_from_id('exitticket', $module->cmid, 0, false, MUST_EXIST)];
    }

    /**
     * Pretends the settings form was saved.
     *
     * @param \stdClass $exitticket The ticket record.
     * @param \stdClass $cm Its course module.
     * @param array $changes What the form sends.
     */
    private function save_form(\stdClass $exitticket, \stdClass $cm, array $changes): void {
        $data = clone $exitticket;
        $data->instance = $exitticket->id;
        $data->coursemodule = $cm->id;
        foreach ($changes as $field => $value) {
            $data->$field = $value;
        }
        exitticket_update_instance($data);
    }

    public function test_a_code_is_made_only_for_an_anonymous_ticket_with_the_link_on(): void {
        global $DB;
        [$exitticket] = $this->public_ticket();
        $this->assertMatchesRegularExpression('/^[0-9a-f]{32}$/', $exitticket->publictoken);

        $generator = $this->getDataGenerator();
        $off = $generator->create_module('exitticket', ['course' => $exitticket->course, 'anonymous' => 1]);
        $this->assertEquals(0, $DB->get_field('exitticket', 'publiclink', ['id' => $off->id]));
        $this->assertNull($DB->get_field('exitticket', 'publictoken', ['id' => $off->id]));

        // A ticket that is not anonymous cannot have a link, whatever is sent.
        $named = $generator->create_module('exitticket', ['course' => $exitticket->course, 'anonymous' => 0, 'publiclink' => 1]);
        $this->assertEquals(0, $DB->get_field('exitticket', 'publiclink', ['id' => $named->id]));
        $this->assertNull($DB->get_field('exitticket', 'publictoken', ['id' => $named->id]));
    }

    public function test_switching_the_link_off_and_on_keeps_the_code_and_the_form_cannot_set_it(): void {
        global $DB;
        [$exitticket, , $cm] = $this->public_ticket();

        $this->save_form($exitticket, $cm, ['publiclink' => 0]);
        $this->assertNull(public_link::get_by_token($exitticket->publictoken));
        $this->save_form($exitticket, $cm, ['publiclink' => 1, 'publictoken' => str_repeat('a', 32)]);
        $this->assertSame($exitticket->publictoken, $DB->get_field('exitticket', 'publictoken', ['id' => $exitticket->id]));
        $this->assertNotNull(public_link::get_by_token($exitticket->publictoken));
    }

    public function test_making_the_ticket_named_switches_the_link_off_until_someone_answers(): void {
        global $DB;
        [$exitticket, , $cm] = $this->public_ticket();

        $this->save_form($exitticket, $cm, ['anonymous' => 0, 'publiclink' => 1]);
        $record = $DB->get_record('exitticket', ['id' => $exitticket->id]);
        $this->assertEquals(0, $record->anonymous);
        $this->assertEquals(0, $record->publiclink);
        $this->assertNull(public_link::get_by_token($exitticket->publictoken));
    }

    public function test_a_public_answer_fixes_the_ticket_as_anonymous_and_locks_its_questions(): void {
        global $DB;
        [$exitticket, $questions, $cm] = $this->public_ticket();
        $this->assertFalse(ticket::has_responses($exitticket->id));
        $this->assertFalse(local\questions::is_locked($exitticket->id));

        ticket::submit_public($questions, [reset($questions)->id => 'Kanji']);
        $this->assertTrue(ticket::has_responses($exitticket->id));
        $this->assertTrue(local\questions::is_locked($exitticket->id));

        // There is no attempt, yet the setting stays fixed.
        $this->assertSame(0, $DB->count_records('exitticket_attempt'));
        $this->save_form($exitticket, $cm, ['anonymous' => 0]);
        $this->assertEquals(1, $DB->get_field('exitticket', 'anonymous', ['id' => $exitticket->id]));
    }

    public function test_get_by_token(): void {
        global $DB;
        [$exitticket] = $this->public_ticket();

        $this->assertSame((int) $exitticket->id, (int) public_link::get_by_token($exitticket->publictoken)->id);
        foreach (['', 'x', strtoupper($exitticket->publictoken), $exitticket->publictoken . '0', str_repeat('0', 32)] as $token) {
            $this->assertNull(public_link::get_by_token($token), $token);
        }
        $this->assertStringContainsString(
            '/mod/exitticket/public.php?t=' . $exitticket->publictoken,
            public_link::url($exitticket)->out(false)
        );
        // Even if the flag were set on a ticket that is not anonymous, nothing is served.
        $DB->set_field('exitticket', 'anonymous', 0, ['id' => $exitticket->id]);
        $this->assertNull(public_link::get_by_token($exitticket->publictoken));
        $this->assertSame(public_link::INACTIVE, public_link::state($DB->get_record('exitticket', ['id' => $exitticket->id])));
    }

    public function test_a_new_link_stops_the_old_one(): void {
        [$exitticket] = $this->public_ticket();

        $new = public_link::renew($exitticket->id);
        $this->assertNotSame($exitticket->publictoken, $new);
        $this->assertNull(public_link::get_by_token($exitticket->publictoken));
        $this->assertNotNull(public_link::get_by_token($new));
    }

    public function test_state(): void {
        global $DB;
        [$exitticket, , $cm] = $this->public_ticket();
        $fresh = fn() => $DB->get_record('exitticket', ['id' => $exitticket->id]);
        $this->assertSame(public_link::OPEN, public_link::state($fresh()));

        $DB->set_field('exitticket', 'timeopen', time() + HOURSECS, ['id' => $exitticket->id]);
        $this->assertSame(public_link::NOT_YET_OPEN, public_link::state($fresh()));
        $DB->set_field('exitticket', 'timeopen', 0, ['id' => $exitticket->id]);
        $DB->set_field('exitticket', 'timeclose', time() - MINSECS, ['id' => $exitticket->id]);
        $this->assertSame(public_link::CLOSED, public_link::state($fresh()));
        $DB->set_field('exitticket', 'timeclose', 0, ['id' => $exitticket->id]);
        $this->assertSame(public_link::OPEN, public_link::state($fresh()));

        // Everything a logged-in student would be kept out by also stops the link.
        $changes = [
            ['exitticket', 'publiclink', 0, 1],
            ['course_modules', 'visible', 0, 1],
            ['course_modules', 'deletioninprogress', 1, 0],
            ['course_modules', 'availability', '{"op":"&","c":[],"showc":[]}', null],
            ['course_sections', 'visible', 0, 1],
            ['course_sections', 'availability', '{"op":"&","c":[],"showc":[]}', null],
            ['course', 'visible', 0, 1],
        ];
        foreach ($changes as [$table, $field, $block, $restore]) {
            $id = match ($table) {
                'exitticket' => $exitticket->id,
                'course_modules' => $cm->id,
                'course_sections' => $cm->section,
                'course' => $exitticket->course,
            };
            $DB->set_field($table, $field, $block, ['id' => $id]);
            $this->assertSame(public_link::INACTIVE, public_link::state($fresh()), "$table.$field");
            $DB->set_field($table, $field, $restore, ['id' => $id]);
            $this->assertSame(public_link::OPEN, public_link::state($fresh()), "$table.$field restored");
        }
    }

    public function test_a_ticket_inside_a_subsection_is_only_as_open_as_the_subsection(): void {
        global $DB;
        [$exitticket] = $this->public_ticket();
        $generator = $this->getDataGenerator();
        $subsection = $generator->create_module('subsection', ['course' => $exitticket->course]);
        $conditions = ['component' => 'mod_subsection', 'itemid' => $subsection->id];
        $delegated = $DB->get_record('course_sections', $conditions, '*', MUST_EXIST);
        $module = $generator->create_module(
            'exitticket',
            ['course' => $exitticket->course, 'anonymous' => 1, 'publiclink' => 1, 'section' => $delegated->section]
        );
        $inside = fn() => public_link::state($DB->get_record('exitticket', ['id' => $module->id]));
        $this->assertSame(public_link::OPEN, $inside());

        foreach ([['visible', 0, 1], ['availability', '{"op":"&","c":[],"showc":[]}', null]] as [$field, $block, $restore]) {
            $DB->set_field('course_modules', $field, $block, ['id' => $subsection->cmid]);
            $this->assertSame(public_link::INACTIVE, $inside(), "subsection $field");
            $DB->set_field('course_modules', $field, $restore, ['id' => $subsection->cmid]);
        }
        $DB->set_field('course_sections', 'availability', '{"op":"&","c":[],"showc":[]}', ['id' => $delegated->id]);
        $this->assertSame(public_link::INACTIVE, $inside(), 'the delegated section itself');
    }

    public function test_accept_saves_a_response_unless_the_ticket_is_full_or_flooded(): void {
        global $DB;
        [$exitticket, $questions] = $this->public_ticket();
        $values = [reset($questions)->id => 'Kanji'];
        $this->mock_clock_with_frozen(6000);
        \cache::make('mod_exitticket', 'publicthrottle')->purge();

        $this->assertSame(public_link::ACCEPTED, public_link::accept($exitticket->id, $questions, $values));
        $this->assertSame(1, report::anonymous_count($exitticket->id));

        // Flooded: nothing more is saved.
        for ($i = 1; $i < public_link::PER_MINUTE; $i++) {
            public_link::within_rate_limit($exitticket->id);
        }
        $this->assertSame(public_link::TOO_MANY, public_link::accept($exitticket->id, $questions, $values));
        $this->assertSame(1, report::anonymous_count($exitticket->id));

        // Full: nothing more is saved either.
        \cache::make('mod_exitticket', 'publicthrottle')->purge();
        $rows = [];
        for ($i = 0; $i < public_link::MAX_RESPONSES; $i++) {
            $rows[] = [
                'attemptid' => 0, 'responsekey' => sprintf('%032x', $i), 'questionid' => reset($questions)->id,
                'answertext' => 'x', 'answernum' => null,
            ];
        }
        $DB->insert_records('exitticket_answer', $rows);
        $before = $DB->count_records('exitticket_answer');
        $this->assertSame(public_link::FULL, public_link::accept($exitticket->id, $questions, $values));
        $this->assertSame($before, $DB->count_records('exitticket_answer'));
    }

    public function test_the_response_total_line(): void {
        global $DB;
        [$exitticket, $questions] = $this->public_ticket();
        $values = [reset($questions)->id => 'Kanji'];
        $needed = (object) ['needed' => 3, 'count' => 0];
        $this->assertSame(
            get_string('publicresponsesneeded', 'mod_exitticket', $needed),
            report::response_total_line($exitticket)
        );
        for ($i = 0; $i < 3; $i++) {
            ticket::submit_public($questions, $values);
        }

        // Switching the link off keeps the line: the answers are still there.
        $DB->set_field('exitticket', 'publiclink', 0, ['id' => $exitticket->id]);
        $off = $DB->get_record('exitticket', ['id' => $exitticket->id]);
        $this->assertSame(get_string('publicresponses', 'mod_exitticket', 3), report::response_total_line($off));

        // A ticket that never had a link, or is not anonymous, has no line.
        $off->publictoken = null;
        $this->assertSame('', report::response_total_line($off));
        $exitticket->anonymous = 0;
        $this->assertSame('', report::response_total_line($exitticket));
    }

    public function test_a_public_response_has_no_attempt_user_or_time(): void {
        global $DB;
        [$exitticket, $questions] = $this->public_ticket();
        [$text, $yesno] = array_values($questions);

        ticket::submit_public($questions, [$text->id => 'Long vowels', $yesno->id => 1]);
        ticket::submit_public($questions, [$text->id => 'Kanji']);

        $this->assertSame(0, $DB->count_records('exitticket_attempt'));
        $answers = $DB->get_records('exitticket_answer');
        $this->assertCount(3, $answers);
        foreach ($answers as $answer) {
            $this->assertEquals(0, $answer->attemptid);
            $this->assertMatchesRegularExpression('/^[0-9a-f]{32}$/', $answer->responsekey);
        }
        $this->assertSame(2, report::anonymous_count($exitticket->id));
        $rows = report::anonymous_rows($exitticket->id);
        $this->assertCount(2, $rows);
        $this->assertSame([1, 2], array_column($rows, 'number'));
    }

    public function test_public_and_logged_in_responses_are_counted_together(): void {
        [$exitticket, $questions] = $this->public_ticket();
        $student = $this->getDataGenerator()->create_and_enrol(get_course($exitticket->course), 'student');

        ticket::submit_public($questions, [reset($questions)->id => 'Public']);
        $attempt = ticket::start($exitticket->id, $student->id);
        ticket::submit($attempt->id, $questions, [reset($questions)->id => 'Logged in']);

        $this->assertSame(2, report::anonymous_count($exitticket->id));
    }

    public function test_answers_per_minute_are_limited(): void {
        [$exitticket] = $this->public_ticket();
        $clock = $this->mock_clock_with_frozen(6000);
        \cache::make('mod_exitticket', 'publicthrottle')->purge();

        for ($i = 0; $i < public_link::PER_MINUTE; $i++) {
            $this->assertTrue(public_link::within_rate_limit($exitticket->id), (string) $i);
        }
        $this->assertFalse(public_link::within_rate_limit($exitticket->id));
        // Another ticket has its own count.
        $this->assertTrue(public_link::within_rate_limit($exitticket->id + 1));
        // The next minute starts again.
        $clock->bump(MINSECS);
        $this->assertTrue(public_link::within_rate_limit($exitticket->id));
    }

    public function test_answers_spread_over_many_minutes_are_not_limited(): void {
        [$exitticket] = $this->public_ticket();
        $clock = $this->mock_clock_with_frozen(6000);
        \cache::make('mod_exitticket', 'publicthrottle')->purge();

        // Never a whole minute without an answer, and more answers in all than one minute takes.
        for ($i = 0; $i <= public_link::PER_MINUTE; $i++) {
            $this->assertTrue(public_link::within_rate_limit($exitticket->id), (string) $i);
            $clock->bump(30);
        }
    }

    public function test_restore_ignores_a_link_written_into_the_backup(): void {
        global $CFG, $DB, $USER;
        require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
        require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');
        [$exitticket, , $cm] = $this->public_ticket();
        $this->setAdminUser();
        $CFG->backup_file_logger_level = \backup::LOG_NONE;

        $bc = new \backup_controller(
            \backup::TYPE_1ACTIVITY,
            $cm->id,
            \backup::FORMAT_MOODLE,
            \backup::INTERACTIVE_NO,
            \backup::MODE_IMPORT,
            $USER->id
        );
        $backupid = $bc->get_backupid();
        $bc->execute_plan();
        $bc->destroy();

        $files = glob(make_backup_temp_directory($backupid) . '/activities/exitticket_*/exitticket.xml');
        $this->assertCount(1, $files);
        $forged = str_repeat('a', 32);
        $xml = file_get_contents($files[0]);
        // Beside the other fields of the ticket, before its child elements.
        $added = "</timemodified><publiclink>1</publiclink><publictoken>{$forged}</publictoken>";
        $edited = str_replace('</timemodified>', $added, $xml, $replaced);
        $this->assertSame(1, $replaced);
        file_put_contents($files[0], $edited);

        $rc = new \restore_controller(
            $backupid,
            $exitticket->course,
            \backup::INTERACTIVE_NO,
            \backup::MODE_IMPORT,
            $USER->id,
            \backup::TARGET_CURRENT_ADDING
        );
        $this->assertTrue($rc->execute_precheck());
        $rc->execute_plan();
        $rc->destroy();

        $copies = $DB->get_records_select('exitticket', 'id <> ?', [$exitticket->id]);
        $this->assertCount(1, $copies);
        $copy = reset($copies);
        $this->assertEquals(0, $copy->publiclink);
        $this->assertNull($copy->publictoken);
    }

    public function test_a_ticket_takes_only_so_many_responses(): void {
        global $DB;
        [$exitticket, $questions] = $this->public_ticket();
        $questionid = reset($questions)->id;
        $this->assertTrue(public_link::has_room($exitticket->id));

        $rows = [];
        for ($i = 0; $i < public_link::MAX_RESPONSES; $i++) {
            $rows[] = [
                'attemptid' => 0, 'responsekey' => sprintf('%032x', $i), 'questionid' => $questionid,
                'answertext' => 'x', 'answernum' => null,
            ];
        }
        $DB->insert_records('exitticket_answer', $rows);
        $this->assertFalse(public_link::has_room($exitticket->id));
    }

    public function test_the_public_page_takes_its_files_from_the_public_script(): void {
        global $DB, $PAGE;
        [$exitticket, $questions] = $this->public_ticket();
        $question = reset($questions);
        $context = \core\context\module::instance(get_coursemodule_from_instance('exitticket', $exitticket->id)->id);
        $DB->set_field('exitticket_question', 'questiontext', '<img src="@@PLUGINFILE@@/a.png" alt="">', ['id' => $question->id]);
        get_file_storage()->create_file_from_string([
            'contextid' => $context->id, 'component' => 'mod_exitticket', 'filearea' => 'questionmedia',
            'itemid' => $question->id, 'filepath' => '/', 'filename' => 'clip.mp3',
        ], 'sound');
        $questions = local\questions::all($exitticket->id);

        $PAGE->set_url('/mod/exitticket/public.php');
        $output = $PAGE->get_renderer('core');
        $page = fn(array $extra) => (new ticket_page($context, $questions, [], [], $extra))->export_for_template($output);
        $public = $page(['publictoken' => $exitticket->publictoken]);
        $token = $exitticket->publictoken;
        $base = "/mod/exitticket/public_file.php/$token/{$context->id}/mod_exitticket";
        $this->assertStringContainsString("$base/questiontext/", $public['questions'][0]['text']);
        $this->assertStringContainsString("$base/questionmedia/{$question->id}/clip.mp3", $public['questions'][0]['media']['url']);

        // For a logged-in student the addresses are Moodle's own.
        $own = $page([]);
        $this->assertStringContainsString('/pluginfile.php/', $own['questions'][0]['text']);
        $this->assertStringNotContainsString('public_file.php', $own['questions'][0]['text']);
        $this->assertStringContainsString('/pluginfile.php/', $own['questions'][0]['media']['url']);
    }
}
