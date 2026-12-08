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
 * Single answer multiple choice.
 *
 * @package    mod_exitticket
 * @copyright  2026 Bill White
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_exitticket\local\question_types;

/**
 * Multiple choice with one answer.
 */
class multichoice extends choice_based {
    /** @var int Fewest options allowed. */
    const MIN_OPTIONS = 2;

    /** @var int Most options allowed. */
    const MAX_OPTIONS = 6;

    #[\Override]
    public function choices(\stdClass $question): array {
        return json_decode($question->options ?? '[]', true);
    }

    /**
     * Returns the filled-in options, in order.
     *
     * @param array $data Form data.
     * @return string[]
     */
    protected function options(array $data): array {
        $options = [];
        for ($i = 0; $i < self::MAX_OPTIONS; $i++) {
            $option = trim($data['option' . $i] ?? '');
            if ($option !== '') {
                $options[] = $option;
            }
        }
        return $options;
    }

    #[\Override]
    public function validate_definition(array $data): array {
        $options = $this->options($data);
        if (count($options) < self::MIN_OPTIONS) {
            return ['option0' => get_string('error:fewoptions', 'mod_exitticket')];
        }
        if (count(array_unique($options)) < count($options)) {
            return ['option0' => get_string('error:sameoptions', 'mod_exitticket')];
        }
        return [];
    }

    #[\Override]
    public function definition_record(\stdClass $data): array {
        $options = json_encode($this->options((array) $data), JSON_UNESCAPED_UNICODE);
        return ['options' => $options, 'scalelow' => null, 'scalehigh' => null];
    }

    #[\Override]
    public function definition_formdata(\stdClass $question): array {
        $fields = [];
        foreach (json_decode($question->options ?? '[]', true) as $i => $option) {
            $fields['option' . $i] = $option;
        }
        return $fields;
    }
}
