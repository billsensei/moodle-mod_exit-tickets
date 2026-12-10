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
 * Behat data generator.
 *
 * @package    mod_exitticket
 * @copyright  2026 Bill White
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Lets features create questions and attempts.
 */
class behat_mod_exitticket_generator extends behat_generator_base {
    #[\Override]
    protected function get_creatable_entities(): array {
        return [
            'questions' => [
                'singular' => 'question',
                'datagenerator' => 'question',
                'required' => ['exitticket'],
                'switchids' => ['exitticket' => 'exitticketid'],
            ],
            'anonymous responses' => [
                'singular' => 'anonymous response',
                'datagenerator' => 'anonymous_response',
                'required' => ['exitticket', 'answer'],
                'switchids' => ['exitticket' => 'exitticketid'],
            ],
            'attempts' => [
                'singular' => 'attempt',
                'datagenerator' => 'attempt',
                'required' => ['exitticket', 'user'],
                'switchids' => ['exitticket' => 'exitticketid', 'user' => 'userid'],
            ],
        ];
    }

    /**
     * Finds an Exit Ticket by its name.
     *
     * @param string $name The activity name.
     * @return int The instance id.
     */
    protected function get_exitticket_id(string $name): int {
        global $DB;
        return $DB->get_field('exitticket', 'id', ['name' => $name], MUST_EXIST);
    }
}
