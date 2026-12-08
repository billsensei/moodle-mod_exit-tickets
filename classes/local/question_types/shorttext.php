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
 * Short text.
 *
 * @package    mod_exitticket
 * @copyright  2026 Bill White
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_exitticket\local\question_types;

/**
 * A short written answer. Nothing extra to define.
 */
class shorttext extends question_type {
    /** @var int Longest answer, in characters. */
    const MAX_LENGTH = 500;

    #[\Override]
    public function clean_answer(\stdClass $question, mixed $raw): array {
        // Stored as plain text exactly as typed, and escaped wherever it is shown.
        $text = is_string($raw) ? trim(str_replace("\r\n", "\n", $raw)) : '';
        if ($text === '') {
            return [null, null];
        }
        if (\core_text::strlen($text) > self::MAX_LENGTH) {
            return [null, get_string('error:toolong', 'mod_exitticket', self::MAX_LENGTH)];
        }
        return [$text, null];
    }

    #[\Override]
    public function answer_record(mixed $value): array {
        return ['answertext' => $value, 'answernum' => null];
    }

    #[\Override]
    public function export_inputs(\stdClass $question, mixed $raw): array {
        return [
            'istext' => true,
            'inputname' => 'q' . $question->id,
            'value' => is_string($raw) ? $raw : '',
            'maxlength' => self::MAX_LENGTH,
        ];
    }
}
