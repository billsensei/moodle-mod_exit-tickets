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
 * Activity settings form.
 *
 * @package    mod_exitticket
 * @copyright  2026 Bill White
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/course/moodleform_mod.php');

/**
 * Settings form for an Exit Ticket.
 */
class mod_exitticket_mod_form extends moodleform_mod {
    /**
     * Defines the form.
     */
    public function definition() {
        $mform = $this->_form;

        $mform->addElement('header', 'general', get_string('general', 'form'));
        $mform->addElement('text', 'name', get_string('name'), ['size' => '64']);
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', null, 'required', null, 'client');
        $mform->addRule('name', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');
        $this->standard_intro_elements();

        $mform->addElement('header', 'availabilityhdr', get_string('availability'));
        $mform->addElement('date_time_selector', 'timeopen', get_string('timeopen', 'mod_exitticket'), ['optional' => true]);
        $mform->addElement('date_time_selector', 'timeclose', get_string('timeclose', 'mod_exitticket'), ['optional' => true]);

        $mform->addElement('header', 'privacyhdr', get_string('privacy', 'mod_exitticket'));
        $mform->addElement(
            'advcheckbox',
            'anonymous',
            get_string('anonymous', 'mod_exitticket'),
            get_string('anonymous_desc', 'mod_exitticket')
        );
        $mform->addHelpButton('anonymous', 'anonymous', 'mod_exitticket');
        $mform->setDefault('anonymous', 0);
        $mform->addElement(
            'advcheckbox',
            'publiclink',
            get_string('publiclink', 'mod_exitticket'),
            get_string('publiclink_desc', 'mod_exitticket')
        );
        $mform->addHelpButton('publiclink', 'publiclink', 'mod_exitticket');
        $mform->setDefault('publiclink', 0);
        $mform->disabledIf('publiclink', 'anonymous', 'notchecked');
        // One checkbox that teachers would otherwise not find: leave the section open.
        $mform->setExpanded('privacyhdr', true);

        $this->standard_coursemodule_elements();
        $this->add_action_buttons();
    }

    #[\Override]
    public function definition_after_data() {
        parent::definition_after_data();
        // Once a student has opened the ticket the choice is fixed: named answers cannot be unlinked from their
        // names afterwards, and anonymous ones cannot be given names.
        $instance = $this->current->instance ?? 0;
        if ($instance && \mod_exitticket\local\ticket::has_responses($instance)) {
            $this->_form->freeze('anonymous');
            $this->_form->addElement('static', 'anonymouslocked', '', get_string('anonymouslocked', 'mod_exitticket'));
            if (empty($this->current->anonymous)) {
                $this->_form->freeze('publiclink');
            }
        }
    }

    #[\Override]
    public function add_completion_rules() {
        $element = 'completionsubmit' . $this->get_suffix();
        $this->_form->addElement('checkbox', $element, '', get_string('completionsubmit', 'mod_exitticket'));
        $this->_form->setDefault($element, 1);
        return [$element];
    }

    #[\Override]
    public function completion_rule_enabled($data) {
        return !empty($data['completionsubmit' . $this->get_suffix()]);
    }

    #[\Override]
    public function data_postprocessing($data) {
        parent::data_postprocessing($data);
        // An unticked box sends nothing.
        if (!empty($data->completionunlocked)) {
            $element = 'completionsubmit' . $this->get_suffix();
            $data->$element = empty($data->$element) ? 0 : 1;
        }
    }

    /**
     * Checks that the closing time is after the opening time.
     *
     * @param array $data Submitted data.
     * @param array $files Submitted files.
     * @return array Errors by field name.
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        if (!empty($data['timeopen']) && !empty($data['timeclose']) && $data['timeclose'] <= $data['timeopen']) {
            $errors['timeclose'] = get_string('error:closebeforeopen', 'mod_exitticket');
        }
        return $errors;
    }
}
