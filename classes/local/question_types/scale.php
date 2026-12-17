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
 * Scale from 1 to 5.
 *
 * @package    mod_exitticket
 * @copyright  2026 Bill White
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_exitticket\local\question_types;

/**
 * A scale from 1 to 5 with a label at each end.
 */
class scale extends choice_based {
    /** @var int Most characters in a label, the width of its database column. */
    const MAX_LABEL_LENGTH = 100;

    #[\Override]
    public function choices(\stdClass $question): array {
        return [1 => '1', 2 => '2', 3 => '3', 4 => '4', 5 => '5'];
    }

    #[\Override]
    public function export_inputs(\stdClass $question, mixed $raw): array {
        $data = parent::export_inputs($question, $raw);
        $data['ischoice'] = false;
        $data['isscale'] = true;
        $data['scalelow'] = format_string($question->scalelow, true, ['escape' => false]);
        $data['scalehigh'] = format_string($question->scalehigh, true, ['escape' => false]);
        return $data;
    }

    #[\Override]
    public function validate_definition(array $data): array {
        $errors = [];
        foreach (['scalelow', 'scalehigh'] as $field) {
            if (trim($data[$field] ?? '') === '') {
                $errors[$field] = get_string('required');
            } else if (\core_text::strlen(trim($data[$field])) > self::MAX_LABEL_LENGTH) {
                $errors[$field] = get_string('error:toolong', 'mod_exitticket', self::MAX_LABEL_LENGTH);
            }
        }
        return $errors;
    }

    #[\Override]
    public function definition_record(\stdClass $data): array {
        return ['options' => null, 'scalelow' => trim($data->scalelow), 'scalehigh' => trim($data->scalehigh)];
    }

    #[\Override]
    public function definition_formdata(\stdClass $question): array {
        return ['scalelow' => $question->scalelow, 'scalehigh' => $question->scalehigh];
    }
}
