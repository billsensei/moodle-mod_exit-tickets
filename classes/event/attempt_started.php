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
 * A student opened the ticket for the first time event.
 *
 * @package    mod_exitticket
 * @copyright  2026 Bill White
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_exitticket\event;

/**
 * A student opened the ticket for the first time.
 */
class attempt_started extends \core\event\base {
    #[\Override]
    protected function init() {
        $this->data['crud'] = 'c';
        $this->data['edulevel'] = self::LEVEL_PARTICIPATING;
        $this->data['objecttable'] = 'exitticket_attempt';
    }

    #[\Override]
    public static function get_name() {
        return get_string('event:attemptstarted', 'mod_exitticket');
    }

    #[\Override]
    public function get_description() {
        return "The user with id '$this->userid' started attempt '$this->objectid' at the exit ticket "
            . "with course module id '$this->contextinstanceid'.";
    }

    #[\Override]
    public function get_url() {
        return new \moodle_url('/mod/exitticket/view.php', ['id' => $this->contextinstanceid]);
    }

    /**
     * Maps the object id when logs are restored.
     *
     * @return array
     */
    public static function get_objectid_mapping() {
        return ['db' => 'exitticket_attempt', 'restore' => 'exitticket_attempt'];
    }
}
