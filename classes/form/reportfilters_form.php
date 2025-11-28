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
 * Class reportfilters_form
 *
 * @package    local_trainingfeedbacksystem
 * @copyright  2025 Adebare Showemmo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_trainingfeedbacksystem\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir.'/formslib.php');

class reportfilters_form extends \moodleform {
    public function definition() {
       

       global $DB;
     $mform = $this->_form;

    // Course (store ID only).
    $courselabel = $DB->sql_concat("c.fullname", "' ('", "c.shortname", "')'");
    $courses = $DB->get_records_sql_menu("
        SELECT c.id, $courselabel AS label
        FROM {course} c
        WHERE c.id <> :siteid
        ORDER BY c.fullname ASC
    ", ['siteid' => SITEID]);

    $opts = [
        'multiple' => false,
        'allowclear' => true,
        'placeholder' => get_string('search'),
    ];

    $mform->addElement('autocomplete', 'courseid',
        get_string('filter_coursesearch', 'local_trainingfeedbacksystem'),
        $courses, $opts
    );
    $mform->setType('courseid', PARAM_INT);
    $mform->setDefault('courseid', ''); //
    $mform->addHelpButton('courseid', 'filter_coursesearch', 'local_trainingfeedbacksystem');


        $mform->addElement('text', 'manager', get_string('filter_manager', 'local_trainingfeedbacksystem'));
        $mform->setType('manager', PARAM_RAW_TRIMMED); // accepts email or ID

        $mform->addElement('text', 'user', get_string('filter_user', 'local_trainingfeedbacksystem'));
        $mform->setType('user', PARAM_RAW_TRIMMED); // accepts email or ID

        $mform->addElement('date_selector', 'dfrom', get_string('filter_dfrom', 'local_trainingfeedbacksystem'), ['optional' => true]);
        $mform->addElement('date_selector', 'dto',   get_string('filter_dto', 'local_trainingfeedbacksystem'),   ['optional' => true]);

        $mform->addElement('text', 'q', get_string('filter_q', 'local_trainingfeedbacksystem'));
        $mform->setType('q', PARAM_RAW_TRIMMED);

        $btns = [];
        $btns[] = $mform->createElement('submit', 'apply', get_string('filter_apply', 'local_trainingfeedbacksystem'));
        $btns[] = $mform->createElement('submit', 'reset', get_string('filter_reset', 'local_trainingfeedbacksystem'));
        $mform->addGroup($btns, 'actions', '', [' '], false);
    }
}
