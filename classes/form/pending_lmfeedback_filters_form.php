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
 * Filter form for pending LM feedback
 *
 * @package    local_trainingfeedbacksystem
 * @copyright  2025 Adebare Showemmo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_trainingfeedbacksystem\form;

defined('MOODLE_INTERNAL') || die();

require_once("$CFG->libdir/formslib.php");

class pending_lmfeedback_filters_form extends \moodleform {
    public function definition() {
        $mform = $this->_form;

        $mform->addElement('header', 'filtersheader', get_string('filters', 'local_trainingfeedbacksystem'));

        // Course filter
        $mform->addElement('text', 'courseid', get_string('pending_lmfeedback_filter_course', 'local_trainingfeedbacksystem'));
        $mform->setType('courseid', PARAM_INT);
        $mform->addHelpButton('courseid', 'filter_course', 'local_trainingfeedbacksystem');

        // Manager filter
        $mform->addElement('text', 'manager', get_string('pending_lmfeedback_filter_manager', 'local_trainingfeedbacksystem'));
        $mform->setType('manager', PARAM_TEXT);

        // User filter
        $mform->addElement('text', 'user', get_string('pending_lmfeedback_filter_user', 'local_trainingfeedbacksystem'));
        $mform->setType('user', PARAM_TEXT);

        // Date range
        $mform->addElement('date_time_selector', 'dfrom', get_string('pending_lmfeedback_filter_from', 'local_trainingfeedbacksystem'), ['optional' => true]);
        $mform->addElement('date_time_selector', 'dto', get_string('pending_lmfeedback_filter_to', 'local_trainingfeedbacksystem'), ['optional' => true]);

        // Buttons
        $buttonarray = [
            $mform->createElement('submit', 'submitbutton', get_string('filter', 'local_trainingfeedbacksystem')),
            $mform->createElement('submit', 'reset', get_string('reset'), ['class' => 'btn-secondary']),
        ];
        $mform->addGroup($buttonarray, 'buttonar', '', [' '], false);
    }
}
