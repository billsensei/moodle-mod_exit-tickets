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
 * Template data for the summary of answers.
 *
 * @package    mod_exitticket
 * @copyright  2026 Bill White
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_exitticket\output;

use mod_exitticket\local\question_types\question_type;
use mod_exitticket\local\report;

/**
 * Counts and bars for each question, and the written answers.
 */
class summary implements \renderable, \templatable {
    /**
     * Keeps what is to be shown.
     *
     * @param \context_module $context The activity context.
     * @param \stdClass[] $questions The ticket's questions.
     * @param \stdClass[] $rows From report::rows().
     */
    public function __construct(
        /** @var \context_module The activity context. */
        private \context_module $context,
        /** @var \stdClass[] The ticket's questions. */
        private array $questions,
        /** @var \stdClass[] One row for each student. */
        private array $rows
    ) {
    }

    #[\Override]
    public function export_for_template(\renderer_base $output): array {
        $summary = report::summary($this->questions, $this->rows);
        $data = [];
        $number = 0;
        foreach ($this->questions as $question) {
            $result = $summary[$question->id];
            $choices = question_type::instance($question->qtype)->choices($question);
            $bars = [];
            foreach ($choices as $value => $label) {
                $count = $result['counts'][$value];
                $percent = $result['answered'] ? (int) round(100 * $count / $result['answered']) : 0;
                $bars[] = ['label' => $label, 'count' => $count, 'percent' => $percent];
            }
            $data[] = [
                'number' => ++$number,
                'title' => report::question_title($question, $this->context),
                'answered' => get_string('answeredcount', 'mod_exitticket', $result['answered']),
                'haschoices' => (bool) $choices,
                'bars' => $bars,
                'hastexts' => (bool) $result['texts'],
                'texts' => $result['texts'],
                'isscale' => $question->qtype === 'scale',
                'scalelow' => format_string($question->scalelow ?? '', true, ['escape' => false]),
                'scalehigh' => format_string($question->scalehigh ?? '', true, ['escape' => false]),
                'average' => isset($result['average'])
                    ? get_string('average', 'mod_exitticket', format_float($result['average'], 1)) : '',
            ];
        }
        return ['questions' => $data];
    }
}
