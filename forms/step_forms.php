<?php
// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * TODO describe file step_forms
 *
 * @package    local_trainingfeedbacksystem
 * @copyright  2025 Adebare Showemmo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

 
defined('MOODLE_INTERNAL') || die();
require_once($CFG->libdir . '/formslib.php');

class step1_form extends moodleform {
    public function definition() {
        $mform = $this->_form;
        $mform->addElement('hidden', 'cmid', $this->_customdata['cmid'] ?? 0);
        $mform->setType('cmid', PARAM_INT);
        $mform->addElement('textarea', 'question_1', 'What did you learn?', 'wrap="virtual" rows="4" cols="60"');
        $mform->addRule('question_1', null, 'required');
        $mform->addElement('hidden', 'courseid');
        $mform->addElement('hidden', 'step');
        $mform->setType('courseid', PARAM_INT);
        $mform->setType('step', PARAM_INT);
        $this->add_action_buttons(true, 'Next');
    }
}

class step2_form extends moodleform {
    public function definition() {
        $mform = $this->_form;
        $mform->addElement('hidden', 'cmid', $this->_customdata['cmid'] ?? 0);
        $mform->setType('cmid', PARAM_INT);
        $mform->addElement('textarea', 'question_2', 'Why is it important or valuable to you?', 'wrap="virtual" rows="4" cols="60"');
        $mform->addElement('textarea', 'question_3', 'How will you apply this learning in your work?', 'wrap="virtual" rows="4" cols="60"');
        $mform->addElement('hidden', 'courseid');
        $mform->addElement('hidden', 'step');
        $mform->setType('courseid', PARAM_INT);
        $mform->setType('step', PARAM_INT);
        $this->add_action_buttons(true, 'Next');
    }
}

class step3_form extends moodleform {
    public function definition() {
        $mform = $this->_form;
        $mform->addElement('hidden', 'cmid', $this->_customdata['cmid'] ?? 0);
        $mform->setType('cmid', PARAM_INT);
        $repeateloptions = [];
        $repeateloptions['question_4'] = ['default' => '', 'type' => PARAM_TEXT];

        $repeatarray = [
            $mform->createElement('textarea', 'question_4', 'What specific actions will you take to apply this learning?', 'wrap="virtual" rows="2" cols="60"')
        ];

        $mform->addElement('static', 'info', '', 'Please enter at least one specific action.');
        $this->repeat_elements($repeatarray, 3, $repeateloptions, 'question_4_repeats', 'question_4_add_fields', 1, 'Add another action');

        $mform->addElement('hidden', 'courseid');
        $mform->addElement('hidden', 'step');
        $mform->setType('courseid', PARAM_INT);
        $mform->setType('step', PARAM_INT);
        $this->add_action_buttons(true, 'Next');
    }
}

class step4_form extends moodleform {
    public function definition() {
        $mform = $this->_form;
        $mform->addElement('hidden', 'cmid', $this->_customdata['cmid'] ?? 0);
        $mform->setType('cmid', PARAM_INT);
        $mform->addElement('textarea', 'question_5', 'What support do you need to apply this learning effectively?', 'wrap="virtual" rows="4" cols="60"');
        $mform->addElement('hidden', 'courseid');
        $mform->addElement('hidden', 'step');
        $mform->setType('courseid', PARAM_INT);
        $mform->setType('step', PARAM_INT);
        $this->add_action_buttons(true, 'Next');
    }
}

class step5_form extends moodleform {
    public function definition() {
        $mform = $this->_form;
        $mform->addElement('hidden', 'cmid', $this->_customdata['cmid'] ?? 0);
        $mform->setType('cmid', PARAM_INT);
        $mform->addElement('selectyesno', 'question_6', 'Was there anything that could have been done to make the learning experience better?');
        $mform->addElement('textarea', 'question_6_b', 'If yes, what could have been improved?', 'wrap="virtual" rows="3" cols="60"');
        $mform->hideIf('question_6_b', 'question_6', 'eq', 0);
        $mform->addElement('hidden', 'courseid');
        $mform->addElement('hidden', 'step');
        $mform->setType('courseid', PARAM_INT);
        $mform->setType('step', PARAM_INT);
        $this->add_action_buttons(true, 'Next');
    }
}

class step6_form extends moodleform {
    public function definition() {
        $mform = $this->_form;
        $mform->addElement('hidden', 'cmid', $this->_customdata['cmid'] ?? 0);
        $mform->setType('cmid', PARAM_INT);
        $mform->addElement('textarea', 'question_7', 'What other topics or skills would you like to learn in the future?', 'wrap="virtual" rows="4" cols="60"');
        $mform->addElement('textarea', 'question_8', 'Additional comments or feedback:', 'wrap="virtual" rows="4" cols="60"');
        $mform->addElement('hidden', 'courseid');
        $mform->addElement('hidden', 'step');
        $mform->setType('courseid', PARAM_INT);
        $mform->setType('step', PARAM_INT);
        $this->add_action_buttons(true, 'Submit Feedback');
    }
}
