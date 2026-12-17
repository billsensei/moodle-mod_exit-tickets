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
 * What one kind of question needs the teacher to define, and how it is answered.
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
     * Reads this question's raw answer from the submitted page.
     *
     * Raw because each type checks the value itself in clean_answer(), and PARAM_INT
     * would turn nonsense into the valid choice 0.
     *
     * @param int $questionid The question id.
     * @return mixed
     */
    public function request_answer(int $questionid): mixed {
        // Raw so that a short answer keeps characters such as "<". clean_answer() checks it, and output escapes it.
        return optional_param('q' . $questionid, null, PARAM_RAW);
    }

    /**
     * Checks a raw answer.
     *
     * @param \stdClass $question A question record.
     * @param mixed $raw The submitted value.
     * @return array The clean value (null when not answered) and an error message or null.
     */
    abstract public function clean_answer(\stdClass $question, mixed $raw): array;

    /**
     * Turns a clean answer into database columns.
     *
     * @param mixed $value A value returned by clean_answer().
     * @return array The answertext and answernum columns.
     */
    abstract public function answer_record(mixed $value): array;

    /**
     * The fixed values a student picks from.
     *
     * @param \stdClass $question A question record.
     * @return array Stored number to label; empty for a written answer.
     */
    public function choices(\stdClass $question): array {
        return [];
    }

    /**
     * The values picked in a stored answer.
     *
     * @param \stdClass $answer An answer record.
     * @return int[] Keys of choices().
     */
    public function chosen(\stdClass $answer): array {
        return [];
    }

    /**
     * A stored answer as plain text.
     *
     * @param \stdClass $question A question record.
     * @param \stdClass $answer An answer record.
     * @return string
     */
    public function answer_text(\stdClass $question, \stdClass $answer): string {
        $choices = $this->choices($question);
        if (!$choices) {
            return (string) $answer->answertext;
        }
        $chosen = array_intersect($this->chosen($answer), array_keys($choices));
        return implode('; ', array_map(fn($value) => $choices[$value], $chosen));
    }

    /**
     * Template data for the answer inputs, keeping what the student entered.
     *
     * @param \stdClass $question A question record.
     * @param mixed $raw The submitted value, or null.
     * @return array
     */
    abstract public function export_inputs(\stdClass $question, mixed $raw): array;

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
