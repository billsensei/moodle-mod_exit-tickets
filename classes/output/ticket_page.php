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
 * The page a student answers.
 *
 * @package    mod_exitticket
 * @copyright  2026 Bill White
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_exitticket\output;

use mod_exitticket\local\question_types\question_type;
use renderable;
use renderer_base;
use templatable;

/**
 * All questions of a ticket on one page, with what the student entered and any errors.
 */
class ticket_page implements renderable, templatable {
    /**
     * Constructor.
     *
     * @param \context_module $context The activity context.
     * @param \stdClass[] $questions The questions in order.
     * @param array $raw Question id to submitted value.
     * @param array $errors Question id to error message.
     * @param array $page Other template values for the page itself.
     */
    public function __construct(
        /** @var \context_module The activity context. */
        private \context_module $context,
        /** @var \stdClass[] The questions. */
        private array $questions,
        /** @var array Submitted values. */
        private array $raw,
        /** @var array Error messages. */
        private array $errors,
        /** @var array Page values. */
        private array $page,
    ) {
    }

    #[\Override]
    public function export_for_template(renderer_base $output): array {
        $questions = [];
        $errorlist = [];
        $number = 0;
        foreach ($this->questions as $question) {
            $number++;
            $error = $this->errors[$question->id] ?? null;
            if ($error !== null) {
                $errorlist[] = ['id' => $question->id, 'number' => $number, 'message' => $error];
            }
            $text = file_rewrite_pluginfile_urls(
                $question->questiontext,
                $this->token() === '' ? 'pluginfile.php' : 'mod/exitticket/public_file.php/' . $this->token(),
                $this->context->id,
                'mod_exitticket',
                'questiontext',
                $question->id
            );
            $type = question_type::instance($question->qtype);
            $questions[] = [
                'id' => $question->id,
                'heading' => get_string('questionof', 'mod_exitticket', ['number' => $number, 'total' => count($this->questions)]),
                'required' => (bool) $question->required,
                'text' => format_text($text, $question->questiontextformat, ['context' => $this->context]),
                'error' => $error,
                'media' => $this->export_media($question),
            ] + $type->export_inputs($question, $this->raw[$question->id] ?? null);
        }
        return $this->page + [
            'questions' => $questions,
            'haserrors' => (bool) $errorlist,
            'errorlist' => $errorlist,
        ];
    }

    /**
     * The code of the public link, when this is the public page.
     *
     * @return string The code, or an empty string for a logged-in student.
     */
    private function token(): string {
        return (string) ($this->page['publictoken'] ?? '');
    }

    /**
     * Template data for a question's media file.
     *
     * @param \stdClass $question The question.
     * @return array|null Null when there is no file.
     */
    private function export_media(\stdClass $question): ?array {
        $files = get_file_storage()->get_area_files(
            $this->context->id,
            'mod_exitticket',
            'questionmedia',
            $question->id,
            'id',
            false
        );
        if (!$files) {
            return null;
        }
        $file = reset($files);
        // The kind of player comes from the MIME type Moodle stored for the file.
        $kind = explode('/', $file->get_mimetype())[0];
        if ($this->token() === '') {
            $url = \moodle_url::make_pluginfile_url(
                $this->context->id,
                'mod_exitticket',
                'questionmedia',
                $question->id,
                $file->get_filepath(),
                $file->get_filename()
            );
        } else {
            // Nobody is logged in on the public page, so its files come through a script that checks the code.
            $path = '/' . $this->token() . '/' . $this->context->id . '/mod_exitticket/questionmedia/' . $question->id
                . $file->get_filepath() . $file->get_filename();
            $url = \moodle_url::make_file_url('/mod/exitticket/public_file.php', $path);
        }
        $transcript = trim($question->mediatranscript ?? '');
        return [
            'id' => $question->id,
            'url' => $url->out(false),
            'isimage' => $kind === 'image',
            'isaudio' => $kind === 'audio',
            'isvideo' => $kind === 'video',
            'alt' => trim($question->mediaalt ?? ''),
            'transcript' => $transcript === '' ? '' : format_text($transcript, FORMAT_PLAIN, ['context' => $this->context]),
        ];
    }
}
