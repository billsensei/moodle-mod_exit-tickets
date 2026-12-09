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

use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Tests for the data generator.
 *
 * @package    mod_exitticket
 * @copyright  2026 Bill White
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(\mod_exitticket_generator::class)]
final class generator_test extends \advanced_testcase {
    public function test_creates_activity_questions_and_attempts(): void {
        global $DB;
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_exitticket');

        $exitticket = $this->getDataGenerator()->create_module('exitticket', ['course' => $course->id]);
        $this->assertTrue($DB->record_exists('exitticket', ['id' => $exitticket->id, 'course' => $course->id]));
        $this->assertEquals($exitticket->id, get_coursemodule_from_id('exitticket', $exitticket->cmid)->instance);

        $first = $generator->create_question(['exitticketid' => $exitticket->id]);
        $second = $generator->create_question(['exitticketid' => $exitticket->id, 'qtype' => 'shorttext']);
        $this->assertSame(['yesno', 'shorttext'], [$first->qtype, $second->qtype]);
        $this->assertEquals([1, 2], [$first->sortorder, $second->sortorder]);

        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $attempt = $generator->create_attempt(['exitticketid' => $exitticket->id, 'userid' => $student->id]);
        $this->assertSame('inprogress', $attempt->status);
        $this->assertGreaterThan(0, $attempt->timestart);
    }
}
