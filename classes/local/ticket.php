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
 * The student side of an Exit Ticket.
 *
 * @package    mod_exitticket
 * @copyright  2026 Bill White
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_exitticket\local;

use mod_exitticket\local\question_types\question_type;

/**
 * Opening times, the one attempt per student, and submitting.
 */
class ticket {
    /** @var string The ticket can be answered now. */
    const OPEN = 'open';

    /** @var string The opening time has not been reached. */
    const NOT_YET_OPEN = 'notyetopen';

    /** @var string The closing time has passed. */
    const CLOSED = 'closed';

    /**
     * The current time, from Moodle's clock so tests can fix it.
     *
     * @return int
     */
    private static function now(): int {
        return \core\di::get(\core\clock::class)->time();
    }

    /**
     * Says whether the ticket is open.
     *
     * @param \stdClass $exitticket The activity record.
     * @return string One of the constants of this class.
     */
    public static function availability(\stdClass $exitticket): string {
        $now = self::now();
        if ($exitticket->timeopen && $now < $exitticket->timeopen) {
            return self::NOT_YET_OPEN;
        }
        if ($exitticket->timeclose && $now >= $exitticket->timeclose) {
            return self::CLOSED;
        }
        return self::OPEN;
    }

    /**
     * Says whether the current user is a participant who answers tickets.
     *
     * Administrators and others who only have every capability do not count.
     *
     * @param \context_module $context The activity context.
     * @return bool
     */
    public static function can_answer(\context_module $context): bool {
        return is_enrolled($context, null, '', true) && has_capability('mod/exitticket:submit', $context, null, false);
    }

    /**
     * Says whether a ticket stores its answers with no link to the student.
     *
     * @param int $exitticketid The activity instance id.
     * @return bool
     */
    public static function is_anonymous(int $exitticketid): bool {
        global $DB;
        return (bool) $DB->get_field('exitticket', 'anonymous', ['id' => $exitticketid], MUST_EXIST);
    }

    /**
     * Returns a user's attempt.
     *
     * @param int $exitticketid The activity instance id.
     * @param int $userid The user.
     * @return \stdClass|null
     */
    public static function get_attempt(int $exitticketid, int $userid): ?\stdClass {
        global $DB;
        $conditions = ['exitticketid' => $exitticketid, 'userid' => $userid];
        return $DB->get_record('exitticket_attempt', $conditions) ?: null;
    }

    /**
     * Updates a student's completion after their attempt changes.
     *
     * @param int $exitticketid The activity instance id.
     * @param int $userid The student.
     * @param bool $submitted Whether the student now has a submitted attempt.
     */
    public static function update_completion(int $exitticketid, int $userid, bool $submitted): void {
        global $CFG;
        require_once($CFG->libdir . '/completionlib.php');

        [$course, $cm] = get_course_and_cm_from_instance($exitticketid, 'exitticket');
        $completion = new \completion_info($course);
        if ($completion->is_enabled($cm) == COMPLETION_TRACKING_AUTOMATIC) {
            // The constants exist only once the library above is loaded, so callers pass a boolean.
            $completion->update_state($cm, $submitted ? COMPLETION_COMPLETE : COMPLETION_INCOMPLETE, $userid);
        }
    }

    /**
     * Records something that happened to an attempt.
     *
     * @param string $class The event class.
     * @param \stdClass $attempt The attempt.
     */
    private static function trigger(string $class, \stdClass $attempt): void {
        [, $cm] = get_course_and_cm_from_instance($attempt->exitticketid, 'exitticket');
        $event = $class::create(['context' => \core\context\module::instance($cm->id), 'objectid' => $attempt->id]);
        $event->add_record_snapshot('exitticket_attempt', $attempt);
        $event->trigger();
    }

    /**
     * Returns the user's attempt, starting the timer if there is none yet.
     *
     * @param int $exitticketid The activity instance id.
     * @param int $userid The user.
     * @return \stdClass
     */
    public static function start(int $exitticketid, int $userid): \stdClass {
        global $DB;

        if ($attempt = self::get_attempt($exitticketid, $userid)) {
            return $attempt;
        }
        try {
            $DB->insert_record('exitticket_attempt', [
                'exitticketid' => $exitticketid,
                'userid' => $userid,
                'timestart' => self::now(),
                'status' => 'inprogress',
            ]);
            self::trigger(\mod_exitticket\event\attempt_started::class, self::get_attempt($exitticketid, $userid));
        } catch (\dml_write_exception $e) {
            // Two tabs opened at once: the unique index let only one through.
            if (!self::get_attempt($exitticketid, $userid)) {
                throw $e;
            }
        }
        return self::get_attempt($exitticketid, $userid);
    }

    /**
     * Checks submitted answers against the questions.
     *
     * @param \stdClass[] $questions The ticket's questions.
     * @param array $raw Question id to submitted value.
     * @return array Clean values by question id, and error messages by question id.
     */
    public static function check(array $questions, array $raw): array {
        $values = [];
        $errors = [];
        foreach ($questions as $question) {
            [$value, $error] = question_type::instance($question->qtype)->clean_answer($question, $raw[$question->id] ?? null);
            if ($error === null && $value === null && $question->required) {
                $error = get_string('error:answerrequired', 'mod_exitticket');
            }
            if ($error !== null) {
                $errors[$question->id] = $error;
            } else if ($value !== null) {
                $values[$question->id] = $value;
            }
        }
        return [$values, $errors];
    }

    /**
     * Whether anyone has answered the ticket, by logging in or through the public link.
     *
     * @param int $exitticketid The activity instance id.
     * @return bool True if there is an attempt or an anonymous answer.
     */
    public static function has_responses(int $exitticketid): bool {
        global $DB;

        return $DB->record_exists('exitticket_attempt', ['exitticketid' => $exitticketid])
            || $DB->record_exists_sql(
                'SELECT 1
                   FROM {exitticket_answer} an
                   JOIN {exitticket_question} q ON q.id = an.questionid
                  WHERE q.exitticketid = ? AND an.attemptid = 0',
                [$exitticketid]
            );
    }

    /**
     * Saves one response that came through the public link: no attempt, no user, no time, only a random code.
     *
     * @param \stdClass[] $questions The ticket's questions, by id.
     * @param array $values The checked answers, by question id (from {@see self::check()}).
     */
    public static function submit_public(array $questions, array $values): void {
        global $DB;

        $key = bin2hex(random_bytes(16));
        $transaction = $DB->start_delegated_transaction();
        foreach ($values as $questionid => $value) {
            $record = question_type::instance($questions[$questionid]->qtype)->answer_record($value);
            $link = ['attemptid' => 0, 'responsekey' => $key, 'questionid' => $questionid];
            $DB->insert_record('exitticket_answer', $record + $link);
        }
        $transaction->allow_commit();
    }

    /**
     * Stores checked answers and stops the timer.
     *
     * @param int $attemptid The attempt.
     * @param \stdClass[] $questions The ticket's questions.
     * @param array $values Clean values by question id, from check().
     * @param int|null $activetime Seconds the browser says the page was visible, or null if it did not say.
     * @return bool False if the attempt had already been submitted.
     */
    public static function submit(int $attemptid, array $questions, array $values, ?int $activetime = null): bool {
        global $DB;

        $lock = \core\lock\lock_config::get_lock_factory('mod_exitticket')->get_lock('attempt' . $attemptid, 10);
        if (!$lock) {
            throw new \moodle_exception('locktimeout');
        }
        try {
            $attempt = $DB->get_record('exitticket_attempt', ['id' => $attemptid], '*', MUST_EXIST);
            if ($attempt->status === 'finished') {
                return false;
            }
            $anonymous = self::is_anonymous($attempt->exitticketid);
            $transaction = $DB->start_delegated_transaction();
            // An anonymous response belongs to no attempt. Its answers share a random code, nothing else: no user,
            // no attempt, no time, so that no report or query can say whose they are.
            $link = $anonymous ? ['attemptid' => 0, 'responsekey' => bin2hex(random_bytes(16))] : ['attemptid' => $attemptid];
            foreach ($values as $questionid => $value) {
                $record = question_type::instance($questions[$questionid]->qtype)->answer_record($value);
                $DB->insert_record('exitticket_answer', $record + $link + ['questionid' => $questionid]);
            }
            $attempt->timefinish = self::now();
            if ($anonymous) {
                // How long this student took would be one more thing to match against the answers.
                $attempt->duration = null;
                $attempt->activetime = null;
            } else {
                $attempt->duration = max(0, $attempt->timefinish - $attempt->timestart);
                // The browser's figure can only make the visible time shorter than the server's.
                $attempt->activetime = $activetime === null ? null : max(0, min($activetime, $attempt->duration));
            }
            $attempt->status = 'finished';
            $DB->update_record('exitticket_attempt', $attempt);
            $transaction->allow_commit();
            self::update_completion($attempt->exitticketid, $attempt->userid, true);
            self::trigger(\mod_exitticket\event\attempt_submitted::class, $attempt);
            return true;
        } finally {
            $lock->release();
        }
    }
}
