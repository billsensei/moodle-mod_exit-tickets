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
 * Tests for the report's data, the download and resetting.
 *
 * @package    mod_exitticket
 * @copyright  2026 Bill White
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(report::class)]
final class report_test extends \advanced_testcase {
    /**
     * A ticket with a question of every type, one student who submitted, one who started and one who did not.
     *
     * @return array Context, questions by type, students and the activity record.
     */
    private function ticket_with_answers(): array {
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $exitticket = $generator->create_module('exitticket', ['course' => $course->id]);
        $plugin = $generator->get_plugin_generator('mod_exitticket');
        $definitions = [
            'multichoice' => ['options' => '["ship","sheep"]'],
            'multiselect' => ['options' => '["a","b","c"]'],
            'scale' => ['scalelow' => 'Low', 'scalehigh' => 'High'],
            'yesno' => [],
            'shorttext' => ['questiontext' => '<p>What was <strong>hard</strong>?</p>'],
        ];
        $questions = [];
        $byid = [];
        foreach ($definitions as $qtype => $definition) {
            $question = $plugin->create_question(['exitticketid' => $exitticket->id, 'qtype' => $qtype] + $definition);
            $questions[$qtype] = $question;
            $byid[$question->id] = $question;
        }

        $students = [];
        foreach (['Aoki', 'Baba', 'Chiba'] as $lastname) {
            $students[] = $generator->create_and_enrol($course, 'student', ['lastname' => $lastname]);
        }
        $attempt = ticket::start($exitticket->id, $students[0]->id);
        ticket::submit($attempt->id, $byid, [
            $questions['multichoice']->id => 1,
            $questions['multiselect']->id => [0, 2],
            $questions['scale']->id => 4,
            $questions['yesno']->id => 0,
            $questions['shorttext']->id => '=長い母音',
        ]);
        ticket::start($exitticket->id, $students[1]->id);

        $context = \core\context\module::instance($exitticket->cmid);
        return [$context, $questions, $students, $exitticket];
    }

    public function test_rows_and_summary(): void {
        [$context, $questions, $students, $exitticket] = $this->ticket_with_answers();
        $userids = array_column($students, 'id');

        [$rows] = report::rows($context, $exitticket->id, $userids);
        $this->assertEquals($userids, array_keys($rows));
        $this->assertEquals(['finished', 'inprogress', null], array_values(array_column($rows, 'status')));
        $this->assertCount(5, $rows[$students[0]->id]->answers);

        $byid = array_column($questions, null, 'id');
        $summary = report::summary($byid, $rows);
        $this->assertSame([0 => 0, 1 => 1], $summary[$questions['multichoice']->id]['counts']);
        $this->assertSame([0 => 1, 1 => 0, 2 => 1], $summary[$questions['multiselect']->id]['counts']);
        $this->assertEquals(4, $summary[$questions['scale']->id]['average']);
        $this->assertSame([1 => 0, 0 => 1], $summary[$questions['yesno']->id]['counts']);
        $this->assertSame(['=長い母音'], $summary[$questions['shorttext']->id]['texts']);
        $this->assertSame(1, $summary[$questions['shorttext']->id]['answered']);
    }

    public function test_export_files(): void {
        [$context, $questions, $students, $exitticket] = $this->ticket_with_answers();
        $byid = array_column($questions, null, 'id');

        [$columns, $data] = report::export($context, $exitticket->id, $byid, array_column($students, 'id'));
        $this->assertSame('Q5: What was hard?', end($columns));
        $this->assertCount(3, $data);
        foreach ($data as $row) {
            $this->assertSameSize($columns, $row);
        }
        // The plugin quotes the formula-like answer itself, so older Moodle releases are covered too.
        $this->assertSame(['sheep', 'a; c', '4', 'No', "'=長い母音"], array_slice($data[0], -5));

        $path = \core\dataformat::write_data('responses', 'csv', $columns, $data);
        $csv = file_get_contents($path);
        // The byte order mark is what makes Excel read the file as UTF-8.
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString("'=長い母音", $csv);
        // Core must not quote it a second time.
        $this->assertStringNotContainsString("''=", $csv);
    }

    public function test_spreadsheet_safe(): void {
        $quoted = [
            '=1+1', '+1', '-1', '@SUM(A1)', '  =cmd', "\t=x",
            '＝1+1', '＋1', '－1', '＠SUM(A1)', "\u{200B}=x", "\u{3000}＝x",
            "\xA0+1", "\xFF=x",
        ];
        foreach ($quoted as $text) {
            $this->assertSame("'" . $text, report::spreadsheet_safe($text), $text);
        }
        $plain = ['', '-', 'sheep', 'a=b', "'=x", '1 - 2', '長い', '１＋２', 'a＝b', "\u{200B}"];
        foreach ($plain as $text) {
            $this->assertSame($text, report::spreadsheet_safe($text), $text);
        }
    }

    public function test_idle(): void {
        $idle = fn($duration, $active) => report::is_idle((object) ['duration' => $duration, 'activetime' => $active]);
        $this->assertFalse($idle(null, null));
        $this->assertFalse($idle(600, null));
        $this->assertTrue($idle(601, null));
        $this->assertFalse($idle(300, 180));
        $this->assertTrue($idle(300, 179));
    }

    public function test_reset(): void {
        global $DB;
        [, , $students, $exitticket] = $this->ticket_with_answers();

        $this->assertTrue(report::reset($exitticket->id, $students[0]->id));
        $this->assertNull(ticket::get_attempt($exitticket->id, $students[0]->id));
        $this->assertSame(0, $DB->count_records('exitticket_answer'));
        // The other student's attempt is untouched.
        $this->assertNotNull(ticket::get_attempt($exitticket->id, $students[1]->id));
        $this->assertFalse(report::reset($exitticket->id, $students[2]->id));
    }
}
