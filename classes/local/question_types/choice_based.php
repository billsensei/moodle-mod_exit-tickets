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
 * Shared code for questions answered by picking one value.
 *
 * @package    mod_exitticket
 * @copyright  2026 Bill White
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_exitticket\local\question_types;

/**
 * A question answered by picking one of a fixed set of values.
 */
abstract class choice_based extends question_type {
    /**
     * The values a student can pick.
     *
     * @param \stdClass $question A question record.
     * @return array Stored number to label.
     */
    abstract public function choices(\stdClass $question): array;

    /**
     * Says whether a raw value is one of the choices.
     *
     * @param mixed $raw The submitted value.
     * @param array $choices From choices().
     * @return bool
     */
    protected function is_choice(mixed $raw, array $choices): bool {
        return is_string($raw) && ctype_digit($raw) && array_key_exists((int) $raw, $choices);
    }

    #[\Override]
    public function clean_answer(\stdClass $question, mixed $raw): array {
        if ($raw === null || $raw === '') {
            return [null, null];
        }
        if (!$this->is_choice($raw, $this->choices($question))) {
            return [null, get_string('error:choose', 'mod_exitticket')];
        }
        return [(int) $raw, null];
    }

    #[\Override]
    public function answer_record(mixed $value): array {
        return ['answertext' => null, 'answernum' => $value];
    }

    #[\Override]
    public function export_inputs(\stdClass $question, mixed $raw): array {
        $choices = [];
        foreach ($this->choices($question) as $value => $label) {
            $choices[] = ['value' => $value, 'label' => $label, 'checked' => $raw === (string) $value];
        }
        return ['ischoice' => true, 'inputtype' => 'radio', 'inputname' => 'q' . $question->id, 'choices' => $choices];
    }
}
