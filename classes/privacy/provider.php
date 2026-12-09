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
 * Privacy provider.
 *
 * @package    mod_exitticket
 * @copyright  2026 Bill White
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_exitticket\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\helper;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Exports and deletes students' attempts and answers.
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    #[\Override]
    public static function get_metadata(collection $collection): collection {
        $tables = [
            'exitticket_attempt' => ['userid', 'timestart', 'timefinish', 'duration', 'activetime', 'status'],
            'exitticket_answer' => ['questionid', 'answertext', 'answernum', 'responsekey'],
        ];
        foreach ($tables as $table => $fields) {
            $strings = [];
            foreach ($fields as $field) {
                $strings[$field] = "privacy:metadata:{$table}:{$field}";
            }
            $collection->add_database_table($table, $strings, "privacy:metadata:{$table}");
        }
        return $collection;
    }

    #[\Override]
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();
        $sql = "SELECT ctx.id
                  FROM {context} ctx
                  JOIN {course_modules} cm ON cm.id = ctx.instanceid AND ctx.contextlevel = :level
                  JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                  JOIN {exitticket_attempt} a ON a.exitticketid = cm.instance
                 WHERE a.userid = :userid";
        $contextlist->add_from_sql($sql, ['level' => CONTEXT_MODULE, 'modname' => 'exitticket', 'userid' => $userid]);
        return $contextlist;
    }

    #[\Override]
    public static function get_users_in_context(userlist $userlist) {
        $context = $userlist->get_context();
        if (!$context instanceof \context_module) {
            return;
        }
        $sql = "SELECT a.userid
                  FROM {course_modules} cm
                  JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                  JOIN {exitticket_attempt} a ON a.exitticketid = cm.instance
                 WHERE cm.id = :cmid";
        $userlist->add_from_sql('userid', $sql, ['modname' => 'exitticket', 'cmid' => $context->instanceid]);
    }

    /**
     * The activity instance id behind a context.
     *
     * @param \context $context Any context.
     * @return int|null Null if it is not an Exit Ticket.
     */
    private static function instance_id(\context $context): ?int {
        if (!$context instanceof \context_module) {
            return null;
        }
        $cm = get_coursemodule_from_id('exitticket', $context->instanceid);
        return $cm ? (int) $cm->instance : null;
    }

    #[\Override]
    public static function export_user_data(approved_contextlist $contextlist) {
        global $DB;

        $user = $contextlist->get_user();
        foreach ($contextlist->get_contexts() as $context) {
            $instanceid = self::instance_id($context);
            $conditions = ['exitticketid' => $instanceid, 'userid' => $user->id];
            if (!$instanceid || !($attempt = $DB->get_record('exitticket_attempt', $conditions))) {
                continue;
            }
            $sql = "SELECT an.id, q.questiontext, q.qtype, q.options, an.answertext, an.answernum
                      FROM {exitticket_answer} an
                      JOIN {exitticket_question} q ON q.id = an.questionid
                     WHERE an.attemptid = ?
                  ORDER BY q.sortorder";
            $answers = [];
            foreach ($DB->get_records_sql($sql, [$attempt->id]) as $answer) {
                $answers[] = (object) [
                    'question' => content_to_text($answer->questiontext, FORMAT_HTML),
                    'type' => $answer->qtype,
                    'options' => $answer->options === null ? null : json_decode($answer->options),
                    'answertext' => $answer->answertext,
                    'answernum' => $answer->answernum,
                ];
            }
            $data = helper::get_context_data($context, $user);
            $data->attempt = (object) [
                'timestart' => transform::datetime($attempt->timestart),
                'timefinish' => $attempt->timefinish ? transform::datetime($attempt->timefinish) : null,
                'duration' => $attempt->duration,
                'activetime' => $attempt->activetime,
                'status' => $attempt->status,
                'answers' => $answers,
            ];
            if ($DB->get_field('exitticket', 'anonymous', ['id' => $instanceid])) {
                // The answers were stored with no link to the student, so there is nothing of theirs to export.
                $data->attempt->note = get_string('privacy:anonymousnote', 'mod_exitticket');
            }
            writer::with_context($context)->export_data([], $data);
            helper::export_context_files($context, $user);
        }
    }

    /**
     * Deletes the attempts matching a condition, with their answers.
     *
     * @param string $select SQL condition on exitticket_attempt.
     * @param array $params Its parameters.
     */
    private static function delete_attempts(string $select, array $params): void {
        global $DB;
        $DB->delete_records_select(
            'exitticket_answer',
            "attemptid IN (SELECT id FROM {exitticket_attempt} WHERE {$select})",
            $params
        );
        $DB->delete_records_select('exitticket_attempt', $select, $params);
    }

    #[\Override]
    public static function delete_data_for_all_users_in_context(\context $context) {
        global $DB;
        if ($instanceid = self::instance_id($context)) {
            self::delete_attempts('exitticketid = ?', [$instanceid]);
            // Answers to an anonymous ticket belong to no attempt.
            $DB->delete_records_select(
                'exitticket_answer',
                'attemptid = 0 AND questionid IN (SELECT id FROM {exitticket_question} WHERE exitticketid = ?)',
                [$instanceid]
            );
        }
    }

    #[\Override]
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        foreach ($contextlist->get_contexts() as $context) {
            if ($instanceid = self::instance_id($context)) {
                self::delete_attempts('exitticketid = ? AND userid = ?', [$instanceid, $contextlist->get_user()->id]);
            }
        }
    }

    #[\Override]
    public static function delete_data_for_users(approved_userlist $userlist) {
        global $DB;
        $instanceid = self::instance_id($userlist->get_context());
        if (!$instanceid || !$userlist->get_userids()) {
            return;
        }
        [$insql, $params] = $DB->get_in_or_equal($userlist->get_userids());
        self::delete_attempts("exitticketid = ? AND userid {$insql}", array_merge([$instanceid], $params));
    }
}
