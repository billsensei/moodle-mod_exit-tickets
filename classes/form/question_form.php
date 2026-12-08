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
 * Form for one question.
 *
 * @package    mod_exitticket
 * @copyright  2026 Bill White
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_exitticket\form;

use mod_exitticket\local\question_types\multichoice;
use mod_exitticket\local\question_types\question_type;
use mod_exitticket\local\questions;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Adds or edits a question.
 *
 * Custom data: course, context and locked (true when an existing question is being
 * edited after students have started).
 */
class question_form extends \moodleform {
    #[\Override]
    public function definition() {
        $mform = $this->_form;
        $course = $this->_customdata['course'];
        $context = $this->_customdata['context'];

        $mform->addElement('hidden', 'questionid');
        $mform->setType('questionid', PARAM_INT);

        $mform->addElement('select', 'qtype', get_string('questiontype', 'mod_exitticket'), question_type::menu());

        // Raw because it is HTML from the editor; it is cleaned by format_text() when shown.
        $mform->addElement(
            'editor',
            'questiontext_editor',
            get_string('questiontext', 'mod_exitticket'),
            ['rows' => 5],
            questions::editor_options($course, $context)
        );
        $mform->setType('questiontext_editor', PARAM_RAW);

        for ($i = 0; $i < multichoice::MAX_OPTIONS; $i++) {
            $field = 'option' . $i;
            $label = get_string('optionnumber', 'mod_exitticket', $i + 1);
            $mform->addElement('text', $field, $label, ['size' => 50, 'maxlength' => 255]);
            $mform->setType($field, PARAM_TEXT);
            $mform->hideIf($field, 'qtype', 'in', ['scale', 'yesno', 'shorttext']);
        }

        foreach (['scalelow', 'scalehigh'] as $field) {
            $mform->addElement('text', $field, get_string($field, 'mod_exitticket'), ['size' => 50, 'maxlength' => 100]);
            $mform->setType($field, PARAM_TEXT);
            $mform->hideIf($field, 'qtype', 'neq', 'scale');
        }

        $mform->addElement('advcheckbox', 'required', get_string('answerrequired', 'mod_exitticket'));
        $mform->setDefault('required', 1);

        $mform->addElement('header', 'mediaheader', get_string('media', 'mod_exitticket'));
        $mform->setExpanded('mediaheader');
        $mform->addElement('static', 'mediahint', '', get_string('mediahint', 'mod_exitticket'));
        $mform->addElement(
            'filemanager',
            'media',
            get_string('mediafile', 'mod_exitticket'),
            null,
            questions::media_options($course)
        );
        $mform->addElement('textarea', 'mediaalt', get_string('mediaalt', 'mod_exitticket'), ['rows' => 2, 'cols' => 60]);
        $mform->setType('mediaalt', PARAM_TEXT);
        $mform->addHelpButton('mediaalt', 'mediaalt', 'mod_exitticket');
        $mform->addElement(
            'textarea',
            'mediatranscript',
            get_string('mediatranscript', 'mod_exitticket'),
            ['rows' => 5, 'cols' => 60]
        );
        $mform->setType('mediatranscript', PARAM_TEXT);
        $mform->addHelpButton('mediatranscript', 'mediatranscript', 'mod_exitticket');

        if (!empty($this->_customdata['locked'])) {
            $frozen = ['qtype', 'scalelow', 'scalehigh'];
            for ($i = 0; $i < multichoice::MAX_OPTIONS; $i++) {
                $frozen[] = 'option' . $i;
            }
            $mform->hardFreeze($frozen);
        }

        $this->add_action_buttons();
    }

    #[\Override]
    public function validation($data, $files) {
        global $USER;

        $errors = parent::validation($data, $files);

        $html = $data['questiontext_editor']['text'] ?? '';
        $content = strip_tags($html, ['img', 'audio', 'video']);
        if (trim(str_replace(['&nbsp;', "\u{00A0}"], ' ', $content)) === '') {
            $errors['questiontext_editor'] = get_string('required');
        }

        if (empty($this->_customdata['locked'])) {
            $errors += question_type::instance($data['qtype'])->validate_definition($data);
        }

        $drafts = get_file_storage()->get_area_files(
            \context_user::instance($USER->id)->id,
            'user',
            'draft',
            $data['media'] ?? 0,
            'id',
            false
        );
        $filetypes = new \core_form\filetypes_util();
        foreach ($drafts as $file) {
            if (!$filetypes->is_allowed_file_type($file->get_filename(), questions::MEDIA_TYPES)) {
                $errors['media'] = get_string('error:filetype', 'mod_exitticket');
            }
            if (str_starts_with($file->get_mimetype(), 'image/') && trim($data['mediaalt'] ?? '') === '') {
                $errors['mediaalt'] = get_string('error:altrequired', 'mod_exitticket');
            }
        }

        return $errors;
    }
}
