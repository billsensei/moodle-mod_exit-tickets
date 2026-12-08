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
 * Tests for the submitted count.
 *
 * @package    mod_exitticket
 * @copyright  2026 Bill White
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_exitticket;

use mod_exitticket\local\participation;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Tests for the submitted count.
 */
#[CoversClass(participation::class)]
final class participation_test extends \advanced_testcase {
    /**
     * Only actively enrolled students are counted, and only finished attempts as submitted.
     */
    public function test_counts_active_students(): void {
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $ticket = $generator->create_module('exitticket', ['course' => $course->id]);
        $plugin = $generator->get_plugin_generator('mod_exitticket');

        $finished = $generator->create_and_enrol($course);
        $started = $generator->create_and_enrol($course);
        $generator->create_and_enrol($course);
        $suspended = $generator->create_and_enrol($course, 'student', null, 'manual', 0, 0, ENROL_USER_SUSPENDED);
        $teacher = $generator->create_and_enrol($course, 'editingteacher');
        foreach ([$finished, $suspended, $teacher] as $user) {
            $plugin->create_attempt(['exitticketid' => $ticket->id, 'userid' => $user->id, 'status' => 'finished']);
        }
        $plugin->create_attempt(['exitticketid' => $ticket->id, 'userid' => $started->id]);

        $this->setUser($teacher);
        $cm = get_fast_modinfo($course)->get_cm($ticket->cmid);
        $this->assertEquals((object) ['submitted' => 1, 'total' => 3], participation::count($cm));
    }

    /**
     * With separate groups a teacher counts only their own group, and nothing if they have none.
     */
    public function test_separate_groups(): void {
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $ticket = $generator->create_module('exitticket', ['course' => $course->id, 'groupmode' => SEPARATEGROUPS]);

        $mine = $generator->create_and_enrol($course);
        $other = $generator->create_and_enrol($course);
        $teacher = $generator->create_and_enrol($course, 'teacher');
        $lone = $generator->create_and_enrol($course, 'teacher');
        $group = $generator->create_group(['courseid' => $course->id]);
        $generator->create_group_member(['groupid' => $group->id, 'userid' => $mine->id]);
        $generator->create_group_member(['groupid' => $group->id, 'userid' => $teacher->id]);
        $generator->get_plugin_generator('mod_exitticket')
            ->create_attempt(['exitticketid' => $ticket->id, 'userid' => $other->id, 'status' => 'finished']);

        $this->setUser($teacher);
        $cm = get_fast_modinfo($course)->get_cm($ticket->cmid);
        $this->assertEquals((object) ['submitted' => 0, 'total' => 1], participation::count($cm));

        $this->setUser($lone);
        $cm = get_fast_modinfo($course)->get_cm($ticket->cmid);
        $this->assertNull(participation::count($cm));
    }
}
