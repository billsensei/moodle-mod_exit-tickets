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
 * The public link of an anonymous ticket: answering without logging in.
 *
 * @package    mod_exitticket
 * @copyright  2026 Bill White
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_exitticket\local;

/**
 * Finds a ticket by its public code, says whether the link works, and limits how fast answers can arrive.
 */
class public_link {
    /** @var string The link can be used. */
    const OPEN = 'open';

    /** @var string No such link, it is switched off, or the activity is hidden or restricted. */
    const INACTIVE = 'inactive';

    /** @var string The ticket opens later. */
    const NOT_YET_OPEN = 'notyetopen';

    /** @var string The ticket has closed. */
    const CLOSED = 'closed';

    /** @var string The answer was saved. */
    const ACCEPTED = 'accepted';

    /** @var string The ticket has taken as many responses as it will. */
    const FULL = 'full';

    /** @var string Too many answers are coming in at once. */
    const TOO_MANY = 'toomany';

    /** @var int Most responses a ticket takes through its public link and by login together. */
    const MAX_RESPONSES = 500;

    /** @var int Most public answers a ticket takes in one minute. */
    const PER_MINUTE = 120;

    /** @var int Days the "already answered" cookie lasts. */
    const COOKIE_DAYS = 7;

    /**
     * A new random code for a link.
     *
     * @return string 32 hexadecimal characters.
     */
    public static function new_token(): string {
        return bin2hex(random_bytes(16));
    }

    /**
     * Gives a new code to a ticket's link, so the old link stops working.
     *
     * @param int $exitticketid The activity instance id.
     * @return string The new code.
     */
    public static function renew(int $exitticketid): string {
        global $DB;

        $token = self::new_token();
        $DB->set_field('exitticket', 'publictoken', $token, ['id' => $exitticketid]);
        return $token;
    }

    /**
     * Finds the ticket a link belongs to, if the link is switched on.
     *
     * @param string $token The code from the link.
     * @return \stdClass|null The activity record, or null if the code is wrong or the link is off.
     */
    public static function get_by_token(string $token): ?\stdClass {
        global $DB;

        if (!preg_match('/^[0-9a-f]{32}$/', $token)) {
            return null;
        }
        $exitticket = $DB->get_record('exitticket', ['publictoken' => $token]);
        return $exitticket && $exitticket->publiclink && $exitticket->anonymous ? $exitticket : null;
    }

    /**
     * The address students open.
     *
     * @param \stdClass $exitticket The activity record, with a code.
     * @return \moodle_url The link.
     */
    public static function url(\stdClass $exitticket): \moodle_url {
        return new \moodle_url('/mod/exitticket/public.php', ['t' => $exitticket->publictoken]);
    }

    /**
     * Whether the link can be used now.
     *
     * Nobody is logged in, so what a logged-in student would be refused has to be refused for everyone: a hidden
     * activity, section or course, an activity being deleted, and any access restriction.
     *
     * @param \stdClass $exitticket The activity record.
     * @return string One of the state constants.
     */
    public static function state(\stdClass $exitticket): string {
        global $DB;

        if (!$exitticket->publiclink || !$exitticket->anonymous) {
            return self::INACTIVE;
        }
        $cm = get_coursemodule_from_instance('exitticket', $exitticket->id, $exitticket->course, false);
        $course = $DB->get_record('course', ['id' => $exitticket->course]);
        $blocked = !$cm || !$course || !$cm->visible || !$course->visible;
        if ($blocked || !empty($cm->deletioninprogress) || !empty($cm->availability)) {
            return self::INACTIVE;
        }
        if (self::section_blocked((int) $cm->section)) {
            return self::INACTIVE;
        }
        return match (ticket::availability($exitticket)) {
            ticket::NOT_YET_OPEN => self::NOT_YET_OPEN,
            ticket::CLOSED => self::CLOSED,
            default => self::OPEN,
        };
    }

    /**
     * Whether a section, or the subsection activity it belongs to, is hidden or has an access restriction.
     *
     * @param int $sectionid The section id.
     * @param int $depth How many subsections have been followed so far.
     * @return bool True if nobody who is not logged in may be given what is in it.
     */
    private static function section_blocked(int $sectionid, int $depth = 0): bool {
        global $DB;

        $section = $DB->get_record('course_sections', ['id' => $sectionid], 'id, visible, availability, component, itemid');
        if (!$section || !$section->visible || !empty($section->availability) || $depth > 5) {
            return true;
        }
        if ($section->component !== 'mod_subsection') {
            return false;
        }
        // A section inside a subsection activity is only as open as that activity.
        $parent = $DB->get_record_sql(
            'SELECT cm.id, cm.visible, cm.deletioninprogress, cm.availability, cm.section
               FROM {course_modules} cm
               JOIN {modules} m ON m.id = cm.module
              WHERE m.name = ? AND cm.instance = ?',
            ['subsection', $section->itemid]
        );
        return !$parent || !$parent->visible || !empty($parent->deletioninprogress) || !empty($parent->availability)
            || self::section_blocked((int) $parent->section, $depth + 1);
    }

    /**
     * Whether an anonymous ticket has ever had a public link, so it may hold answers from people who are not enrolled.
     *
     * The code is kept when the link is switched off.
     *
     * @param \stdClass $exitticket The activity record.
     * @return bool True if it is anonymous and has had a link.
     */
    public static function has_had_link(\stdClass $exitticket): bool {
        return !empty($exitticket->anonymous) && !empty($exitticket->publictoken);
    }

    /**
     * The name of the cookie that says this device has answered.
     *
     * @param string $token The code from the link.
     * @return string The cookie name.
     */
    public static function cookie_name(string $token): string {
        return 'mod_exitticket_done_' . substr(hash('sha256', $token), 0, 16);
    }

    /**
     * Saves one public response, if the ticket has room and is not being flooded.
     *
     * One ticket handles one public answer at a time, so two requests cannot both pass the count and the limit.
     *
     * @param int $exitticketid The activity instance id.
     * @param \stdClass[] $questions The ticket's questions, by id.
     * @param array $values The checked answers, by question id.
     * @return string ACCEPTED, FULL or TOO_MANY.
     */
    public static function accept(int $exitticketid, array $questions, array $values): string {
        $lock = \core\lock\lock_config::get_lock_factory('mod_exitticket')->get_lock('public' . $exitticketid, 5);
        if (!$lock) {
            return self::TOO_MANY;
        }
        try {
            if (!self::has_room($exitticketid)) {
                return self::FULL;
            }
            if (!self::within_rate_limit($exitticketid)) {
                return self::TOO_MANY;
            }
            ticket::submit_public($questions, $values);
            return self::ACCEPTED;
        } finally {
            $lock->release();
        }
    }

    /**
     * Counts one public answer against the per-minute limit.
     *
     * @param int $exitticketid The activity instance id.
     * @return bool True if the answer may be taken, false if too many came in this minute.
     */
    public static function within_rate_limit(int $exitticketid): bool {
        $cache = \cache::make('mod_exitticket', 'publicthrottle');
        // The minute is part of the key. Writing a cache entry restarts its expiry, so one key per ticket would go on
        // counting for as long as answers kept coming less than a minute apart.
        $key = $exitticketid . '_' . intdiv(\core\di::get(\core\clock::class)->time(), MINSECS);
        $count = (int) $cache->get($key);
        if ($count >= self::PER_MINUTE) {
            return false;
        }
        $cache->set($key, $count + 1);
        return true;
    }

    /**
     * Whether the ticket has room for another response.
     *
     * @param int $exitticketid The activity instance id.
     * @return bool True if fewer than the most have been taken.
     */
    public static function has_room(int $exitticketid): bool {
        return report::anonymous_count($exitticketid) < self::MAX_RESPONSES;
    }
}
