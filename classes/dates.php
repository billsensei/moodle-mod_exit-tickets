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
 * Opening and closing dates shown with the activity.
 *
 * @package    mod_exitticket
 * @copyright  2026 Bill White
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_exitticket;

/**
 * The dates on the course page.
 */
class dates extends \core\activity_dates {
    #[\Override]
    protected function get_dates(): array {
        $now = \core\di::get(\core\clock::class)->time();
        $dates = [];
        foreach (['timeopen' => ['opens', 'opened'], 'timeclose' => ['closes', 'closed']] as $field => [$future, $past]) {
            $time = (int) ($this->cm->customdata[$field] ?? 0);
            if ($time) {
                $label = get_string('activitydate:' . ($time > $now ? $future : $past), 'course');
                $dates[] = ['dataid' => $field, 'label' => $label, 'timestamp' => $time];
            }
        }
        return $dates;
    }
}
