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
 * Counts who has submitted.
 *
 * @package    mod_exitticket
 * @copyright  2026 Bill White
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_exitticket\local;

/**
 * Counts how many students have submitted a ticket.
 */
class participation {
    /**
     * The students the current user may see, following the activity's group setting.
     *
     * Students are people with an active enrolment, the submit capability and access to the activity.
     *
     * @param \cm_info $cm The activity.
     * @return int[]|null User ids; null if the user is in no group they may see.
     */
    public static function students(\cm_info $cm): ?array {
        $context = \core\context\module::instance($cm->id);
        $groupid = (int) groups_get_activity_group($cm, true);
        if (
            !$groupid && groups_get_activity_groupmode($cm) == SEPARATEGROUPS
                && !has_capability('moodle/site:accessallgroups', $context)
        ) {
            return null;
        }

        $users = get_enrolled_users($context, 'mod/exitticket:submit', $groupid, 'u.id', null, 0, 0, true);
        return array_keys((new \core_availability\info_module($cm))->filter_user_list($users));
    }

    /**
     * Counts how many of those students have submitted.
     *
     * @param \cm_info $cm The activity.
     * @return \stdClass|null Fields submitted and total; null if the user is in no group they may see.
     */
    public static function count(\cm_info $cm): ?\stdClass {
        global $DB;

        $userids = self::students($cm);
        if ($userids === null) {
            return null;
        }
        $result = (object) ['submitted' => 0, 'total' => count($userids)];
        if ($userids) {
            [$insql, $params] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);
            $params += ['exitticketid' => $cm->instance, 'status' => 'finished'];
            $result->submitted = $DB->count_records_select(
                'exitticket_attempt',
                "exitticketid = :exitticketid AND status = :status AND userid $insql",
                $params
            );
        }
        return $result;
    }
}
