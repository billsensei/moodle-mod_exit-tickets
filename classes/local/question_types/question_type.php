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
 * Base class for question types.
 *
 * @package    mod_exitticket
 * @copyright  2026 Bill White
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_exitticket\local\question_types;

/**
 * What one kind of question needs the teacher to define.
 */
abstract class question_type {
    /** @var string[] The type names, in the order shown to teachers. */
    const NAMES = ['multichoice', 'multiselect', 'scale', 'yesno', 'shorttext'];

    /**
     * Returns the type with the given name.
     *
     * @param string $name One of self::NAMES.
     * @return question_type
     */
    public static function instance(string $name): question_type {
        if (!in_array($name, self::NAMES, true)) {
            throw new \coding_exception('Unknown question type: ' . $name);
        }
        $class = __NAMESPACE__ . '\\' . $name;
        return new $class();
    }

    /**
     * Returns the choices for the question type menu.
     *
     * @return string[] Type name to translated label.
     */
    public static function menu(): array {
        $menu = [];
        foreach (self::NAMES as $name) {
            $menu[$name] = get_string('qtype_' . $name, 'mod_exitticket');
        }
        return $menu;
    }

    /**
     * Checks the type-specific form fields.
     *
     * @param array $data Submitted form data.
     * @return string[] Field name to error message.
     */
    public function validate_definition(array $data): array {
        return [];
    }

    /**
     * Turns the type-specific form fields into database columns.
     *
     * @param \stdClass $data Submitted form data.
     * @return array The options, scalelow and scalehigh columns.
     */
    public function definition_record(\stdClass $data): array {
        return ['options' => null, 'scalelow' => null, 'scalehigh' => null];
    }

    /**
     * Turns the database columns back into form fields.
     *
     * @param \stdClass $question A question record.
     * @return array Form field name to value.
     */
    public function definition_formdata(\stdClass $question): array {
        return [];
    }
}
