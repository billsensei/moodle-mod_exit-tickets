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
 * Several answer multiple choice.
 *
 * @package    mod_exitticket
 * @copyright  2026 Bill White
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_exitticket\local\question_types;

/**
 * Multiple choice with several answers. Defined the same way as single choice.
 */
class multiselect extends multichoice {
    #[\Override]
    public function request_answer(int $questionid): mixed {
        // Raw for the same reason as the parent: clean_answer() checks each value.
        // Raw so that a bad value is reported, not turned into a good one. clean_answer() accepts listed numbers only.
        return optional_param_array('q' . $questionid, [], PARAM_RAW);
    }

    #[\Override]
    public function clean_answer(\stdClass $question, mixed $raw): array {
        $choices = $this->choices($question);
        $values = [];
        foreach ((array) ($raw ?? []) as $item) {
            if (!$this->is_choice($item, $choices)) {
                return [null, get_string('error:choose', 'mod_exitticket')];
            }
            $values[(int) $item] = (int) $item;
        }
        ksort($values);
        return [$values ? array_values($values) : null, null];
    }

    #[\Override]
    public function answer_record(mixed $value): array {
        return ['answertext' => json_encode($value), 'answernum' => null];
    }

    #[\Override]
    public function chosen(\stdClass $answer): array {
        return (array) json_decode($answer->answertext ?? '[]', true);
    }

    #[\Override]
    public function export_inputs(\stdClass $question, mixed $raw): array {
        $data = parent::export_inputs($question, null);
        foreach ($data['choices'] as &$choice) {
            $choice['checked'] = in_array((string) $choice['value'], (array) ($raw ?? []), true);
        }
        $data['inputtype'] = 'checkbox';
        $data['inputname'] .= '[]';
        $data['severalhint'] = true;
        return $data;
    }
}
