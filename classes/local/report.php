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
 * What the report shows, and resetting an attempt.
 *
 * @package    mod_exitticket
 * @copyright  2026 Bill White
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_exitticket\local;

use mod_exitticket\local\question_types\question_type;

/**
 * Reads responses for the report pages and the download.
 */
class report {
    /** @var int A ticket open longer than this many seconds is marked idle. */
    const IDLE_SECONDS = 600;

    /** @var int So is one where the page was hidden for longer than this many seconds. */
    const IDLE_HIDDEN_SECONDS = 120;

    /** @var int Anonymous answers are shown only once this many students have submitted, so that with one or two it is not obvious whose they are. */
    const MIN_ANONYMOUS_RESPONSES = 3;

    /** @var string Anonymous results can be shown. */
    const ANONYMOUS_OK = 'ok';

    /** @var string Too few students have submitted. */
    const ANONYMOUS_TOO_FEW = 'toofew';

    /** @var string Answers cannot be split by group, so a teacher who may see only their own groups sees none. */
    const ANONYMOUS_GROUPS = 'groups';

    /**
     * Says whether the student probably walked away with the page open.
     *
     * @param \stdClass $attempt With duration and activetime, either of which may be null.
     * @return bool
     */
    public static function is_idle(\stdClass $attempt): bool {
        if ($attempt->duration === null) {
            return false;
        }
        if ($attempt->duration > self::IDLE_SECONDS) {
            return true;
        }
        return $attempt->activetime !== null && $attempt->duration - $attempt->activetime > self::IDLE_HIDDEN_SECONDS;
    }

    /**
     * A duration in words.
     *
     * @param int $seconds The duration.
     * @return string
     */
    public static function duration_text(int $seconds): string {
        // The core function says "now" for zero.
        return $seconds ? format_time($seconds) : '0 ' . get_string('secs');
    }

    /**
     * The words for an attempt's state.
     *
     * @param string|null $status The attempt's status, or null if there is no attempt.
     * @return string
     */
    public static function status_text(?string $status): string {
        $key = ['finished' => 'statussubmitted', 'inprogress' => 'statusinprogress'][$status ?? ''] ?? 'statusnotstarted';
        return get_string($key, 'mod_exitticket');
    }

    /**
     * The query parts for students with their attempts.
     *
     * @param \context_module $context The activity context, which decides the identity fields shown.
     * @param int $exitticketid The activity instance id.
     * @param int[] $userids The students; must not be empty.
     * @return array Select list, from clause, where clause, parameters and identity field names.
     */
    public static function student_sql(\context_module $context, int $exitticketid, array $userids): array {
        global $DB;

        $fields = \core_user\fields::for_identity($context)->with_name();
        $sql = $fields->get_sql('u', true);
        [$insql, $params] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);

        return [
            'u.id, a.status, a.timestart, a.timefinish, a.duration, a.activetime' . $sql->selects,
            '{user} u LEFT JOIN {exitticket_attempt} a ON a.userid = u.id AND a.exitticketid = :exitticketid ' . $sql->joins,
            "u.id $insql",
            $params + $sql->params + ['exitticketid' => $exitticketid],
            $fields->get_required_fields([\core_user\fields::PURPOSE_IDENTITY]),
        ];
    }

    /**
     * One row for each student, with the answers of those who have submitted.
     *
     * @param \context_module $context The activity context.
     * @param int $exitticketid The activity instance id.
     * @param int[] $userids The students.
     * @return array The rows by user id, each with an answers array by question id, and the identity field names.
     */
    public static function rows(\context_module $context, int $exitticketid, array $userids): array {
        global $DB;

        if (!$userids) {
            return [[], []];
        }
        [$select, $from, $where, $params, $identity] = self::student_sql($context, $exitticketid, $userids);
        $rows = $DB->get_records_sql("SELECT $select FROM $from WHERE $where ORDER BY u.lastname, u.firstname, u.id", $params);
        foreach ($rows as $row) {
            $row->answers = [];
        }

        $answers = $DB->get_recordset_sql(
            "SELECT an.id, an.questionid, an.answertext, an.answernum, a.userid
               FROM {exitticket_answer} an
               JOIN {exitticket_attempt} a ON a.id = an.attemptid
              WHERE a.exitticketid = ? AND a.status = ?",
            [$exitticketid, 'finished']
        );
        foreach ($answers as $answer) {
            if (isset($rows[$answer->userid])) {
                $rows[$answer->userid]->answers[$answer->questionid] = $answer;
            }
        }
        $answers->close();

        return [$rows, $identity];
    }

    /**
     * The responses to an anonymous ticket, in an order that does not follow who submitted first.
     *
     * @param int $exitticketid The activity instance id.
     * @return \stdClass[] One per response, numbered from 1, each with an answers array by question id.
     */
    public static function anonymous_rows(int $exitticketid): array {
        global $DB;

        $answers = $DB->get_recordset_sql(
            "SELECT an.id, an.questionid, an.answertext, an.answernum, an.responsekey
               FROM {exitticket_answer} an
               JOIN {exitticket_question} q ON q.id = an.questionid
              WHERE q.exitticketid = ? AND an.attemptid = 0
           ORDER BY an.responsekey, an.questionid",
            [$exitticketid]
        );
        $rows = [];
        foreach ($answers as $answer) {
            if (!isset($rows[$answer->responsekey])) {
                $rows[$answer->responsekey] = (object) ['number' => count($rows) + 1, 'answers' => []];
            }
            $rows[$answer->responsekey]->answers[$answer->questionid] = $answer;
        }
        $answers->close();
        return array_values($rows);
    }

    /**
     * How many anonymous responses a ticket has, from logged-in students and from its public link together.
     *
     * @param int $exitticketid The activity instance id.
     * @return int The number of different response codes.
     */
    public static function anonymous_count(int $exitticketid): int {
        global $DB;

        return $DB->count_records_sql(
            "SELECT COUNT(DISTINCT an.responsekey)
               FROM {exitticket_answer} an
               JOIN {exitticket_question} q ON q.id = an.questionid
              WHERE q.exitticketid = ? AND an.attemptid = 0",
            [$exitticketid]
        );
    }

    /**
     * The line about how many responses there are, for a ticket that has had a public link.
     *
     * The count of students who submitted leaves public answers out, so the activity and QR code pages add this.
     *
     * @param \stdClass $exitticket The activity record.
     * @return string The line, or '' if the ticket is not anonymous or has never had a public link.
     */
    public static function response_total_line(\stdClass $exitticket): string {
        if (!public_link::has_had_link($exitticket)) {
            return '';
        }
        $count = self::anonymous_count($exitticket->id);
        if ($count < self::MIN_ANONYMOUS_RESPONSES) {
            $a = (object) ['needed' => self::MIN_ANONYMOUS_RESPONSES, 'count' => $count];
            return get_string('publicresponsesneeded', 'mod_exitticket', $a);
        }
        return get_string('publicresponses', 'mod_exitticket', $count);
    }

    /**
     * Whether the current user may see an anonymous ticket's results.
     *
     * @param \cm_info $cm The activity.
     * @param \context_module $context The activity context.
     * @return string One of the ANONYMOUS_ constants.
     */
    public static function anonymous_access(\cm_info $cm, \context_module $context): string {
        global $DB;

        // The answers have no user, so they cannot be limited to a group.
        if (groups_get_activity_groupmode($cm) == SEPARATEGROUPS && !has_capability('moodle/site:accessallgroups', $context)) {
            return self::ANONYMOUS_GROUPS;
        }
        $count = self::anonymous_count($cm->instance);
        return $count < self::MIN_ANONYMOUS_RESPONSES ? self::ANONYMOUS_TOO_FEW : self::ANONYMOUS_OK;
    }

    /**
     * Counts the answers to each question.
     *
     * @param \stdClass[] $questions The ticket's questions.
     * @param \stdClass[] $rows From rows().
     * @return array By question id: answered (int), and either counts (choice value to number) with
     *      average (float, scales only) or texts (string[]).
     */
    public static function summary(array $questions, array $rows): array {
        $summary = [];
        foreach ($questions as $question) {
            $type = question_type::instance($question->qtype);
            $choices = $type->choices($question);
            $result = ['answered' => 0, 'counts' => array_fill_keys(array_keys($choices), 0), 'texts' => []];
            $total = 0;
            foreach ($rows as $row) {
                if (!isset($row->answers[$question->id])) {
                    continue;
                }
                $answer = $row->answers[$question->id];
                $result['answered']++;
                if (!$choices) {
                    $result['texts'][] = $answer->answertext;
                    continue;
                }
                foreach (array_intersect($type->chosen($answer), array_keys($choices)) as $value) {
                    $result['counts'][$value]++;
                    $total += $value;
                }
            }
            if ($question->qtype === 'scale' && $result['answered']) {
                $result['average'] = $total / $result['answered'];
            }
            $summary[$question->id] = $result;
        }
        return $summary;
    }

    /**
     * A question's text on one line, for headings.
     *
     * @param \stdClass $question A question record.
     * @param \context_module $context The activity context.
     * @return string Plain text, empty if the question has only media.
     */
    public static function question_title(\stdClass $question, \context_module $context): string {
        $html = format_text($question->questiontext, $question->questiontextformat, ['context' => $context]);
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5);
        return shorten_text(trim(preg_replace('/\s+/u', ' ', $text)), 80);
    }

    /**
     * Stops a spreadsheet reading a cell as a formula.
     *
     * A student's answer or name that starts with = + - or @ would be run by Excel or LibreOffice when the
     * teacher opens the download. Spaces and invisible characters before it do not help, and the full-width
     * forms are quoted too, in case a program folds them. Moodle 5.1.10 and 5.3 quote the plain characters
     * in core; this also covers earlier 5.1 releases. Core sees the quote first, so a cell is never escaped
     * twice.
     *
     * @param string $value The cell text.
     * @return string The text, with a leading quote if it could be a formula.
     */
    public static function spreadsheet_safe(string $value): string {
        if ($value === '-') {
            return $value;
        }
        $pattern = '/^[\s\p{Z}\p{C}]*[=+\-@\x{FF1D}\x{FF0B}\x{FF0D}\x{FF20}]/u';
        $formula = preg_match($pattern, $value);
        if ($formula === false) {
            // Not valid UTF-8, so look at the bytes: control, space and high bytes may come first.
            $formula = preg_match('/^[\x00-\x20\x7F-\xFF]*[=+\-@]/', $value);
        }
        return $formula ? "'" . $value : $value;
    }

    /**
     * Column headings and rows for the download.
     *
     * @param \context_module $context The activity context.
     * @param int $exitticketid The activity instance id.
     * @param \stdClass[] $questions The ticket's questions.
     * @param int[] $userids The students.
     * @return array The headings, and a list of rows in the same order.
     */
    public static function export(\context_module $context, int $exitticketid, array $questions, array $userids): array {
        [$rows, $identity] = self::rows($context, $exitticketid, $userids);

        $columns = [get_string('fullname')];
        foreach ($identity as $field) {
            $columns[] = \core_user\fields::get_display_name($field);
        }
        foreach (['status', 'started', 'finished', 'durationseconds', 'idle'] as $key) {
            $columns[] = get_string('column:' . $key, 'mod_exitticket');
        }
        $number = 0;
        foreach ($questions as $question) {
            $columns[] = trim('Q' . ++$number . ': ' . self::question_title($question, $context), ': ');
        }

        $time = fn($stamp) => $stamp ? userdate($stamp, '%Y-%m-%d %H:%M:%S', 99, false, false) : '';
        $data = [];
        $viewfullnames = has_capability('moodle/site:viewfullnames', $context);
        foreach ($rows as $row) {
            $record = [self::spreadsheet_safe(fullname($row, $viewfullnames))];
            foreach ($identity as $field) {
                $record[] = self::spreadsheet_safe((string) $row->$field);
            }
            $record[] = self::status_text($row->status);
            $record[] = $time($row->timestart);
            $record[] = $time($row->timefinish);
            $record[] = $row->duration === null ? '' : (int) $row->duration;
            $record[] = self::is_idle($row) ? get_string('yes') : '';
            foreach ($questions as $question) {
                $answer = $row->answers[$question->id] ?? null;
                $text = $answer ? question_type::instance($question->qtype)->answer_text($question, $answer) : '';
                $record[] = self::spreadsheet_safe($text);
            }
            $data[] = $record;
        }
        return [$columns, $data];
    }

    /**
     * Column headings and rows for the download of an anonymous ticket.
     *
     * @param \context_module $context The activity context.
     * @param int $exitticketid The activity instance id.
     * @param \stdClass[] $questions The ticket's questions.
     * @return array The headings, and a list of rows in the same order.
     */
    public static function export_anonymous(\context_module $context, int $exitticketid, array $questions): array {
        $columns = [get_string('response', 'mod_exitticket')];
        $number = 0;
        foreach ($questions as $question) {
            $columns[] = trim('Q' . ++$number . ': ' . self::question_title($question, $context), ': ');
        }
        $data = [];
        foreach (self::anonymous_rows($exitticketid) as $row) {
            $record = [$row->number];
            foreach ($questions as $question) {
                $answer = $row->answers[$question->id] ?? null;
                $text = $answer ? question_type::instance($question->qtype)->answer_text($question, $answer) : '';
                $record[] = self::spreadsheet_safe($text);
            }
            $data[] = $record;
        }
        return [$columns, $data];
    }

    /**
     * Deletes one student's attempt and answers, so they can answer again.
     *
     * @param int $exitticketid The activity instance id.
     * @param int $userid The student.
     * @return bool False if there was no attempt.
     */
    public static function reset(int $exitticketid, int $userid): bool {
        global $DB;

        // The answers cannot be found, so they would stay and be counted twice.
        if (ticket::is_anonymous($exitticketid)) {
            throw new \moodle_exception('error:anonymousreset', 'mod_exitticket');
        }
        $attempt = ticket::get_attempt($exitticketid, $userid);
        if (!$attempt) {
            return false;
        }
        // The same lock as submitting, so answers cannot arrive halfway through.
        $lock = \core\lock\lock_config::get_lock_factory('mod_exitticket')->get_lock('attempt' . $attempt->id, 10);
        if (!$lock) {
            throw new \moodle_exception('locktimeout');
        }
        try {
            $transaction = $DB->start_delegated_transaction();
            $DB->delete_records('exitticket_answer', ['attemptid' => $attempt->id]);
            $DB->delete_records('exitticket_attempt', ['id' => $attempt->id]);
            $transaction->allow_commit();
        } finally {
            $lock->release();
        }
        ticket::update_completion($exitticketid, $userid, false);
        [, $cm] = get_course_and_cm_from_instance($exitticketid, 'exitticket');
        $event = \mod_exitticket\event\attempt_reset::create([
            'context' => \core\context\module::instance($cm->id),
            'objectid' => $attempt->id,
            'relateduserid' => $userid,
        ]);
        $event->add_record_snapshot('exitticket_attempt', $attempt);
        $event->trigger();
        return true;
    }
}
