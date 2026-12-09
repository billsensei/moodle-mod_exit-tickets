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
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Query budget tests: the cost of building a report must not grow with the number of students.
 *
 * @package    mod_exitticket
 * @copyright  2026 Bill White
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(report::class)]
final class performance_test extends \advanced_testcase {
    /**
     * Make a ticket where every student has submitted, and count the queries the report code runs for it.
     *
     * @param bool $anonymous Whether the ticket is anonymous.
     * @param int $students How many students submit.
     * @return int The number of queries used to build the summary, the individual rows and the download.
     */
    private function report_queries(bool $anonymous, int $students): int {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $exitticket = $generator->create_module('exitticket', ['course' => $course->id, 'anonymous' => $anonymous ? 1 : 0]);
        $plugin = $generator->get_plugin_generator('mod_exitticket');
        $choice = $plugin->create_question([
            'exitticketid' => $exitticket->id,
            'qtype' => 'multichoice',
            'options' => '["ship","sheep"]',
        ]);
        $text = $plugin->create_question(['exitticketid' => $exitticket->id, 'qtype' => 'shorttext']);
        $questions = [$choice->id => $choice, $text->id => $text];

        $userids = [];
        for ($i = 0; $i < $students; $i++) {
            $student = $generator->create_and_enrol($course, 'student');
            $userids[] = $student->id;
            $attempt = ticket::start($exitticket->id, $student->id);
            ticket::submit($attempt->id, $questions, [$choice->id => $i % 2, $text->id => "note $i"], 5);
        }
        $context = \core\context\module::instance($exitticket->cmid);

        $build = function () use ($anonymous, $context, $exitticket, $questions, $userids): array {
            if ($anonymous) {
                $rows = report::anonymous_rows($exitticket->id);
                report::summary($questions, $rows);
                report::export_anonymous($context, $exitticket->id, $questions);
            } else {
                [$rows] = report::rows($context, $exitticket->id, $userids);
                report::summary($questions, $rows);
                report::export($context, $exitticket->id, $questions, $userids);
            }
            return $rows;
        };

        // The first run loads strings and settings that every later run reuses, so it is not counted.
        $build();
        $before = $DB->perf_get_queries();
        $rows = $build();
        $used = $DB->perf_get_queries() - $before;

        // The report really did see every student, so a low count is not just an empty report.
        $this->assertCount($students, $rows);
        return $used;
    }

    public function test_named_report_cost_does_not_grow_with_students(): void {
        $few = $this->report_queries(false, 3);
        $many = $this->report_queries(false, 25);
        $this->assertGreaterThan(0, $few);
        $this->assertSame($few, $many, 'The named report runs the same number of queries for 25 students as for 3.');
    }

    public function test_anonymous_report_cost_does_not_grow_with_students(): void {
        $few = $this->report_queries(true, 3);
        $many = $this->report_queries(true, 25);
        $this->assertGreaterThan(0, $few);
        $this->assertSame($few, $many, 'The anonymous report runs the same number of queries for 25 students as for 3.');
    }
}
