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
 * Install script for Training Feedback System
 *
 * Documentation: {@link https://moodledev.io/docs/guides/upgrade}
 *
 * @package    local_trainingfeedbacksystem
 * @copyright  2025 Adebare Showemmo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Executed on installation of Training Feedback System
 *
 * @return bool
 */



function xmldb_local_trainingfeedbacksystem_install(): bool {
    global $DB, $CFG;
    require_once($CFG->dirroot . '/local/trainingfeedbacksystem/locallib.php');

    // Seed on fresh install if table is empty.
    if (!$DB->record_exists_select('tf_studentfb', '1=1')) {
        local_trainingfeedbacksystem_import_student_feedback_from_csv();
    } else {
        mtrace('local_trainingfeedbacksystem: studentfb table not empty, skipping seed on install.');
    }

    return true;
}