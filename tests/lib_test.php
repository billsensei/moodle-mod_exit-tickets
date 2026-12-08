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
 * Who is refused a question's file. Successful downloads end the script, so they are
 * not covered here.
 *
 * @package    mod_exitticket
 */
#[\PHPUnit\Framework\Attributes\CoversFunction('exitticket_pluginfile')]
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
}
