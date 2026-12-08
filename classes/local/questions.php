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
 * Stores the questions of an Exit Ticket.
 *
 * @package    mod_exitticket
 * @copyright  2026 Bill White
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_exitticket\local;

use mod_exitticket\local\question_types\question_type;

/**
 * Adds, changes, orders and deletes questions, and enforces the limits.
 */
class questions {
    /** @var int Most questions one ticket can have. */
    const MAX = 5;

    /** @var string[] File type groups that web browsers can show or play. */
    const MEDIA_TYPES = ['web_image', 'html_audio', 'html_video'];

    /**
     * Returns the questions of a ticket in display order.
     *
     * @param int $exitticketid The activity instance id.
     * @return \stdClass[] Indexed by question id.
     */
    public static function all(int $exitticketid): array {
        global $DB;
        return $DB->get_records('exitticket_question', ['exitticketid' => $exitticketid], 'sortorder, id');
    }

    /**
     * Returns one question, only if it belongs to the ticket.
     *
     * @param int $exitticketid The activity instance id.
     * @param int $questionid The question id.
     * @return \stdClass
     */
    public static function get(int $exitticketid, int $questionid): \stdClass {
        global $DB;
        $conditions = ['id' => $questionid, 'exitticketid' => $exitticketid];
        return $DB->get_record('exitticket_question', $conditions, '*', MUST_EXIST);
    }

    /**
     * Says whether students have started, which fixes the questions' meaning.
     *
     * @param int $exitticketid The activity instance id.
     * @return bool
     */
    public static function is_locked(int $exitticketid): bool {
        global $DB;
        return $DB->record_exists('exitticket_attempt', ['exitticketid' => $exitticketid]);
    }

    /**
     * Options for the question text editor.
     *
     * @param \stdClass $course The course.
     * @param \context_module $context The activity context.
     * @return array
     */
    public static function editor_options(\stdClass $course, \context_module $context): array {
        global $CFG;
        // Defines EDITOR_UNLIMITED_FILES, which is not loaded on every request.
        require_once($CFG->libdir . '/formslib.php');
        return [
            'context' => $context,
            'maxfiles' => EDITOR_UNLIMITED_FILES,
            'maxbytes' => get_max_upload_file_size($CFG->maxbytes, $course->maxbytes),
            'subdirs' => 0,
        ];
    }

    /**
     * Options for the media file manager.
     *
     * @param \stdClass $course The course.
     * @return array
     */
    public static function media_options(\stdClass $course): array {
        global $CFG;
        return [
            'maxfiles' => 1,
            'maxbytes' => get_max_upload_file_size($CFG->maxbytes, $course->maxbytes),
            'subdirs' => 0,
            'accepted_types' => self::MEDIA_TYPES,
        ];
    }

    /**
     * Creates or updates a question from the question form's data.
     *
     * Once students have started, the type, options and scale labels of an existing
     * question are kept, whatever was submitted.
     *
     * @param \stdClass $course The course.
     * @param \context_module $context The activity context.
     * @param int $exitticketid The activity instance id.
     * @param \stdClass $data Form data; id is 0 or absent for a new question.
     * @return int The question id.
     */
    public static function save(\stdClass $course, \context_module $context, int $exitticketid, \stdClass $data): int {
        global $CFG, $DB;
        require_once($CFG->libdir . '/filelib.php');

        $existing = empty($data->questionid) ? null : self::get($exitticketid, $data->questionid);

        $record = new \stdClass();
        $record->required = empty($data->required) ? 0 : 1;
        $record->mediaalt = trim($data->mediaalt ?? '');
        $record->mediatranscript = trim($data->mediatranscript ?? '');
        $record->mediatranscriptformat = FORMAT_PLAIN;

        if (!$existing || !self::is_locked($exitticketid)) {
            $record->qtype = $data->qtype;
            foreach (question_type::instance($data->qtype)->definition_record($data) as $column => $value) {
                $record->$column = $value;
            }
        }

        $transaction = $DB->start_delegated_transaction();
        if ($existing) {
            $record->id = $existing->id;
        } else {
            $count = $DB->count_records('exitticket_question', ['exitticketid' => $exitticketid]);
            if ($count >= self::MAX) {
                throw new \moodle_exception('error:toomany', 'mod_exitticket', '', self::MAX);
            }
            $record->exitticketid = $exitticketid;
            $record->sortorder = $count + 1;
            $record->questiontext = '';
            // Files are stored under the question id, so the row has to exist first.
            $record->id = $DB->insert_record('exitticket_question', $record);
        }

        $data = file_postupdate_standard_editor(
            $data,
            'questiontext',
            self::editor_options($course, $context),
            $context,
            'mod_exitticket',
            'questiontext',
            $record->id
        );
        $record->questiontext = $data->questiontext;
        $record->questiontextformat = $data->questiontextformat;
        $DB->update_record('exitticket_question', $record);

        file_save_draft_area_files(
            $data->media,
            $context->id,
            'mod_exitticket',
            'questionmedia',
            $record->id,
            self::media_options($course)
        );
        $transaction->allow_commit();

        return $record->id;
    }

    /**
     * Deletes a question and its files. Not allowed once students have started.
     *
     * @param \context_module $context The activity context.
     * @param int $exitticketid The activity instance id.
     * @param int $questionid The question id.
     */
    public static function delete(\context_module $context, int $exitticketid, int $questionid): void {
        global $DB;

        $question = self::get($exitticketid, $questionid);
        if (self::is_locked($exitticketid)) {
            throw new \moodle_exception('error:locked', 'mod_exitticket');
        }

        $fs = get_file_storage();
        $fs->delete_area_files($context->id, 'mod_exitticket', 'questiontext', $question->id);
        $fs->delete_area_files($context->id, 'mod_exitticket', 'questionmedia', $question->id);
        $DB->delete_records('exitticket_question', ['id' => $question->id]);
        self::renumber(array_keys(self::all($exitticketid)));
    }

    /**
     * Moves a question one place up or down. Does nothing at either end.
     *
     * @param int $exitticketid The activity instance id.
     * @param int $questionid The question id.
     * @param int $step -1 for up, 1 for down.
     */
    public static function move(int $exitticketid, int $questionid, int $step): void {
        self::get($exitticketid, $questionid);
        $ids = array_keys(self::all($exitticketid));
        $from = array_search($questionid, $ids);
        $to = $from + ($step < 0 ? -1 : 1);
        if ($to < 0 || $to >= count($ids)) {
            return;
        }
        [$ids[$from], $ids[$to]] = [$ids[$to], $ids[$from]];
        self::renumber($ids);
    }

    /**
     * Stores the display order.
     *
     * @param int[] $ids Question ids in display order.
     */
    private static function renumber(array $ids): void {
        global $DB;
        foreach (array_values($ids) as $index => $id) {
            $DB->set_field('exitticket_question', 'sortorder', $index + 1, ['id' => $id]);
        }
    }
}
