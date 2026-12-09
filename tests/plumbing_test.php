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
use PHPUnit\Framework\Attributes\CoversNothing;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/exitticket/lib.php');
require_once($CFG->libdir . '/completionlib.php');
require_once($CFG->dirroot . '/course/lib.php');

/**
 * Tests for events, completion, calendar entries, course reset and backup.
 *
 * @package    mod_exitticket
 * @copyright  2026 Bill White
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversNothing]
final class plumbing_test extends \advanced_testcase {
    /**
     * A ticket with dates, completion, one question with files, and one enrolled student.
     *
     * @return array Course, activity, question and student.
     */
    private function setup_ticket(): array {
        global $CFG;
        $this->resetAfterTest();
        $this->setAdminUser();
        $CFG->enablecompletion = true;

        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['enablecompletion' => 1]);
        $exitticket = $generator->create_module('exitticket', [
            'course' => $course->id,
            'completion' => COMPLETION_TRACKING_AUTOMATIC,
            'completionsubmit' => 1,
            'timeopen' => time() - HOURSECS,
            'timeclose' => time() + DAYSECS,
        ]);
        $question = $generator->get_plugin_generator('mod_exitticket')->create_question([
            'exitticketid' => $exitticket->id,
            'qtype' => 'multiselect',
            'options' => '["a","b"]',
        ]);
        $context = \core\context\module::instance($exitticket->cmid);
        foreach (['questiontext', 'questionmedia'] as $area) {
            get_file_storage()->create_file_from_string([
                'contextid' => $context->id,
                'component' => 'mod_exitticket',
                'filearea' => $area,
                'itemid' => $question->id,
                'filepath' => '/',
                'filename' => $area . '.txt',
            ], $area);
        }
        $student = $generator->create_and_enrol($course, 'student');
        return [$course, $exitticket, $question, $student];
    }

    /**
     * Submits the student's ticket.
     *
     * @param \stdClass $exitticket The activity.
     * @param \stdClass $question Its question.
     * @param \stdClass $student The student.
     * @param int|null $activetime Seconds on screen.
     */
    private function submit(\stdClass $exitticket, \stdClass $question, \stdClass $student, ?int $activetime = null): void {
        $this->setUser($student);
        $attempt = ticket::start($exitticket->id, $student->id);
        ticket::submit($attempt->id, [$question->id => $question], [$question->id => [1]], $activetime);
        $this->setAdminUser();
    }

    /**
     * The student's completion state.
     *
     * @param \stdClass $course The course.
     * @param \stdClass $exitticket The activity.
     * @param \stdClass $student The student.
     * @return int
     */
    private function completion_state(\stdClass $course, \stdClass $exitticket, \stdClass $student): int {
        $cm = get_fast_modinfo($course)->get_cm($exitticket->cmid);
        return (int) (new \completion_info($course))->get_data($cm, false, $student->id)->completionstate;
    }

    public function test_events_and_completion(): void {
        [$course, $exitticket, $question, $student] = $this->setup_ticket();
        $this->assertSame(COMPLETION_INCOMPLETE, $this->completion_state($course, $exitticket, $student));

        $sink = $this->redirectEvents();
        $this->submit($exitticket, $question, $student);
        $this->assertSame(COMPLETION_COMPLETE, $this->completion_state($course, $exitticket, $student));
        report::reset($exitticket->id, $student->id);
        $this->assertSame(COMPLETION_INCOMPLETE, $this->completion_state($course, $exitticket, $student));

        $names = [];
        foreach ($sink->get_events() as $event) {
            if ($event->component === 'mod_exitticket') {
                $names[] = (new \ReflectionClass($event))->getShortName();
                $this->assertEquals($exitticket->cmid, $event->contextinstanceid);
                $this->assertNotEmpty($event->get_description());
                $this->assertEventContextNotUsed($event);
            }
        }
        $this->assertSame(['attempt_started', 'attempt_submitted', 'attempt_reset'], $names);
    }

    public function test_active_time_is_limited_to_the_duration(): void {
        [, $exitticket, $question, $student] = $this->setup_ticket();
        $this->submit($exitticket, $question, $student, 99999);
        $attempt = ticket::get_attempt($exitticket->id, $student->id);
        $this->assertEquals($attempt->duration, $attempt->activetime);

        report::reset($exitticket->id, $student->id);
        $this->submit($exitticket, $question, $student);
        $this->assertNull(ticket::get_attempt($exitticket->id, $student->id)->activetime);
    }

    public function test_calendar_follows_the_dates(): void {
        global $DB;
        [, $exitticket] = $this->setup_ticket();
        $conditions = ['modulename' => 'exitticket', 'instance' => $exitticket->id];
        $types = $DB->get_records_menu('event', $conditions, 'eventtype', 'eventtype, type');
        $this->assertEquals(['close' => CALENDAR_EVENT_TYPE_ACTION, 'open' => CALENDAR_EVENT_TYPE_STANDARD], $types);

        $DB->set_field('exitticket', 'timeclose', 0, ['id' => $exitticket->id]);
        exitticket_refresh_events(0, $exitticket->id);
        $types = $DB->get_records_menu('event', $conditions, 'eventtype', 'eventtype, type');
        $this->assertEquals(['open' => CALENDAR_EVENT_TYPE_ACTION], $types);

        if (method_exists(\core_courseformat\local\cmactions::class, 'delete')) {
            \core_courseformat\formatactions::cm($exitticket->course)->delete($exitticket->cmid);
        } else {
            // Moodle 5.1 has only the global function.
            course_delete_module($exitticket->cmid);
        }
        $this->assertFalse($DB->record_exists('event', $conditions));
    }

    public function test_course_reset(): void {
        global $DB;
        [$course, $exitticket, $question, $student] = $this->setup_ticket();
        $this->submit($exitticket, $question, $student);

        $status = reset_course_userdata((object) [
            'id' => $course->id,
            'courseid' => $course->id,
            'reset_exitticket' => 1,
            'reset_start_date' => $course->startdate + WEEKSECS,
            'reset_start_date_old' => $course->startdate,
            'reset_end_date_old' => 0,
        ]);
        $this->assertNotEmpty($status);

        $this->assertSame(0, $DB->count_records('exitticket_attempt'));
        $this->assertSame(0, $DB->count_records('exitticket_answer'));
        $this->assertSame(1, $DB->count_records('exitticket_question'));
        $this->assertFalse(\mod_exitticket\local\questions::is_locked($exitticket->id));
    }

    /**
     * Backup and restore into a new course, with and without students' answers.
     */
    public function test_backup_and_restore(): void {
        global $CFG, $DB, $USER;
        require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
        require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');
        [$course, $exitticket, $question, $student] = $this->setup_ticket();
        $this->submit($exitticket, $question, $student, 0);
        $CFG->backup_file_logger_level = \backup::LOG_NONE;

        foreach ([true, false] as $userinfo) {
            // Import mode never carries users; same-site mode does.
            $mode = $userinfo ? \backup::MODE_SAMESITE : \backup::MODE_IMPORT;
            $bc = new \backup_controller(
                \backup::TYPE_1COURSE,
                $course->id,
                \backup::FORMAT_MOODLE,
                \backup::INTERACTIVE_NO,
                $mode,
                $USER->id
            );
            $bc->execute_plan();
            $backupid = $bc->get_backupid();
            if ($userinfo) {
                $bc->get_results()['backup_destination']->extract_to_pathname(
                    get_file_packer('application/vnd.moodle.backup'),
                    make_backup_temp_directory($backupid)
                );
            }
            $bc->destroy();

            $newcourse = \restore_dbops::create_new_course('Copy', 'copy' . (int) $userinfo, $course->category);
            $rc = new \restore_controller(
                $backupid,
                $newcourse,
                \backup::INTERACTIVE_NO,
                $mode,
                $USER->id,
                \backup::TARGET_NEW_COURSE
            );
            $this->assertTrue($rc->execute_precheck());
            $rc->execute_plan();
            $rc->destroy();
            // Core rebuilds the calendar entries that ask for action in a queued task.
            ob_start();
            $this->runAdhocTasks(\core\task\refresh_mod_calendar_events_task::class);
            ob_end_clean();

            $copy = $DB->get_record('exitticket', ['course' => $newcourse], '*', MUST_EXIST);
            $this->assertEquals(1, $copy->completionsubmit);
            $copied = $DB->get_record('exitticket_question', ['exitticketid' => $copy->id], '*', MUST_EXIST);
            $this->assertSame('["a","b"]', $copied->options);
            $cm = get_coursemodule_from_instance('exitticket', $copy->id, $newcourse, false, MUST_EXIST);
            $context = \core\context\module::instance($cm->id);
            foreach (['questiontext', 'questionmedia'] as $area) {
                $file = get_file_storage()->get_file($context->id, 'mod_exitticket', $area, $copied->id, '/', $area . '.txt');
                $this->assertNotFalse($file, $area);
            }
            $restored = $DB->get_fieldset('event', 'eventtype', ['modulename' => 'exitticket', 'instance' => $copy->id]);
            sort($restored);
            $this->assertSame(['close', 'open'], $restored, $userinfo ? 'with users' : 'without users');

            $attempts = $DB->get_records('exitticket_attempt', ['exitticketid' => $copy->id]);
            if (!$userinfo) {
                $this->assertCount(0, $attempts);
                continue;
            }
            $attempt = reset($attempts);
            $this->assertEquals($student->id, $attempt->userid);
            $this->assertSame('finished', $attempt->status);
            $answer = $DB->get_record('exitticket_answer', ['attemptid' => $attempt->id], '*', MUST_EXIST);
            $this->assertEquals($copied->id, $answer->questionid);
            $this->assertSame('[1]', $answer->answertext);
        }
    }
}
