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
 * Tests for the file serving rules.
 *
 * @package    mod_exitticket
 * @copyright  2026 Bill White
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_exitticket;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/exitticket/lib.php');

/**
 * Who is given a question's file, and who is refused it.
 *
 * @package    mod_exitticket
 */
#[\PHPUnit\Framework\Attributes\CoversFunction('exitticket_pluginfile')]
#[\PHPUnit\Framework\Attributes\CoversFunction('exitticket_get_question_file')]
final class lib_test extends \advanced_testcase {
    /**
     * Creates a course with a ticket that has one question.
     *
     * @return array Course, course module, context and question id.
     */
    private function setup_ticket(): array {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $ticket = $this->getDataGenerator()->create_module('exitticket', ['course' => $course->id]);
        $question = $this->getDataGenerator()->get_plugin_generator('mod_exitticket')
            ->create_question(['exitticketid' => $ticket->id]);
        $cm = get_coursemodule_from_id('exitticket', $ticket->cmid, 0, false, MUST_EXIST);
        return [$course, $cm, \context_module::instance($cm->id), $question->id];
    }

    /**
     * Sending a file closes PHPUnit's output buffers, so this checks which file would be sent.
     */
    public function test_an_enrolled_student_is_given_both_kinds_of_file(): void {
        [$course, $cm, $context, $questionid] = $this->setup_ticket();
        $this->setUser($this->getDataGenerator()->create_and_enrol($course, 'student'));

        foreach (['questionmedia', 'questiontext'] as $area) {
            get_file_storage()->create_file_from_string([
                'contextid' => $context->id,
                'component' => 'mod_exitticket',
                'filearea' => $area,
                'itemid' => $questionid,
                'filepath' => '/',
                'filename' => 'words.txt',
            ], 'Content of ' . $area);

            $file = exitticket_get_question_file($course, $cm, $context, $area, [$questionid, 'words.txt']);
            $this->assertSame('Content of ' . $area, $file->get_content());
            $this->assertNull(exitticket_get_question_file($course, $cm, $context, $area, [$questionid, 'other.txt']));
        }
    }

    public function test_logged_out_and_unenrolled_users_are_refused(): void {
        [$course, $cm, $context, $questionid] = $this->setup_ticket();
        $args = [$questionid, 'sound.mp3'];

        foreach ([null, $this->getDataGenerator()->create_user()] as $user) {
            $this->setUser($user);
            try {
                exitticket_pluginfile($course, $cm, $context, 'questionmedia', $args, false);
                $this->fail('Access was not refused');
            } catch (\moodle_exception $e) {
                // Outside AJAX, require_login() refuses by redirecting to the login or enrolment page.
                $this->assertSame('redirecterrordetected', $e->errorcode);
            }
        }
    }

    public function test_question_files_are_refused_to_students_outside_the_opening_times(): void {
        global $DB;
        [$course, $cm, $context, $questionid] = $this->setup_ticket();
        foreach (['questionmedia' => $questionid, 'intro' => 0] as $area => $itemid) {
            get_file_storage()->create_file_from_string([
                'contextid' => $context->id,
                'component' => 'mod_exitticket',
                'filearea' => $area,
                'itemid' => $itemid,
                'filepath' => '/',
                'filename' => 'words.txt',
            ], 'Content');
        }
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'teacher');
        $media = fn() => exitticket_get_question_file($course, $cm, $context, 'questionmedia', [$questionid, 'words.txt']);

        foreach (['timeopen' => time() + HOURSECS, 'timeclose' => time() - HOURSECS] as $field => $time) {
            $DB->set_field('exitticket', $field, $time, ['id' => $cm->instance]);
            $this->setUser($student);
            $this->assertNull($media(), $field);
            $this->assertNotNull(exitticket_get_question_file($course, $cm, $context, 'intro', ['words.txt']), $field);
            $this->setUser($teacher);
            $this->assertNotNull($media(), $field);
            $DB->set_field('exitticket', $field, 0, ['id' => $cm->instance]);
        }
        $this->setUser($student);
        $this->assertNotNull($media());
    }

    public function test_wrong_area_question_or_capability_is_refused(): void {
        global $DB;
        [$course, $cm, $context, $questionid] = $this->setup_ticket();
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $this->setUser($student);

        $this->assertFalse(exitticket_pluginfile($course, $cm, $context, 'other', [$questionid, 'a.mp3'], false));
        $this->assertFalse(exitticket_pluginfile($course, $cm, $context, 'questionmedia', [$questionid + 1, 'a.mp3'], false));

        $roleid = $DB->get_field('role', 'id', ['shortname' => 'student']);
        assign_capability('mod/exitticket:view', CAP_PROHIBIT, $roleid, $context, true);
        $this->assertFalse(exitticket_pluginfile($course, $cm, $context, 'questionmedia', [$questionid, 'a.mp3'], false));
    }

    public function test_only_pictures_sound_and_video_are_shown_in_the_browser(): void {
        [, , $context, $questionid] = $this->setup_ticket();
        $fs = get_file_storage();
        $record = [
            'contextid' => $context->id,
            'component' => 'mod_exitticket',
            'filearea' => 'questionmedia',
            'itemid' => $questionid,
            'filepath' => '/',
        ];
        $shown = ['a.jpg', 'a.png', 'a.gif', 'a.mp3', 'a.mp4', 'a.webm'];
        $downloaded = ['a.html', 'a.svg', 'a.js', 'a.xml', 'a.pdf', 'a.txt'];
        foreach (array_merge($shown, $downloaded) as $name) {
            $file = $fs->create_file_from_string($record + ['filename' => $name], '<script>x()</script>');
            $expected = in_array($name, $downloaded, true);
            $this->assertSame($expected, exitticket_force_download($file, false), $name);
            // A request for a download is always met.
            $this->assertTrue(exitticket_force_download($file, true), $name);
        }
    }

    public function test_the_activity_description_files_are_served(): void {
        [$course, $cm, $context, $questionid] = $this->setup_ticket();
        $this->setUser($this->getDataGenerator()->create_and_enrol($course, 'student'));
        get_file_storage()->create_file_from_string([
            'contextid' => $context->id,
            'component' => 'mod_exitticket',
            'filearea' => 'intro',
            'itemid' => 0,
            'filepath' => '/',
            'filename' => 'picture.txt',
        ], 'Description file');

        $file = exitticket_get_question_file($course, $cm, $context, 'intro', ['picture.txt']);
        $this->assertSame('Description file', $file->get_content());
        $this->assertNull(exitticket_get_question_file($course, $cm, $context, 'intro', ['other.txt']));
        $this->assertNull(exitticket_get_question_file($course, $cm, $context, 'intro', []));
    }

    public function test_a_file_of_another_ticket_is_not_found_without_login(): void {
        [, , $context, $questionid] = $this->setup_ticket();
        get_file_storage()->create_file_from_string([
            'contextid' => $context->id,
            'component' => 'mod_exitticket',
            'filearea' => 'questionmedia',
            'itemid' => $questionid,
            'filepath' => '/',
            'filename' => 'a.mp3',
        ], 'sound');
        $othercourse = $this->getDataGenerator()->create_course();
        $ticket = $this->getDataGenerator()->create_module('exitticket', ['course' => $othercourse->id]);

        $this->assertNotNull(exitticket_find_file(
            (int) get_coursemodule_from_id('exitticket', $context->instanceid)->instance,
            $context,
            'questionmedia',
            [$questionid, 'a.mp3']
        ));
        // The same question number asked of another ticket finds nothing.
        $this->assertNull(exitticket_find_file((int) $ticket->id, $context, 'questionmedia', [$questionid, 'a.mp3']));
    }
}
