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
 * Event observers for Training Feedback System
 *
 * @package    local_trainingfeedbacksystem
 * @category   event
 * @copyright  2025 Adebare Showemmo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */


defined('MOODLE_INTERNAL') || die();



$observers = [
    [
        'eventname'   => '\local_trainingfeedbacksystem\event\student_feedback_submitted',
        'callback'    => '\local_trainingfeedbacksystem\observers::student_feedback_submitted',
        'internal'    => false,
        'priority'    => 9998,
    ],
     [
        'eventname'   => '\local_trainingfeedbacksystem\event\manager_feedback_submitted',
        'callback'    => '\local_trainingfeedbacksystem\observers::manager_feedback_submitted',
        'includefile' => '/local/trainingfeedbacksystem/classes/observers.php',
        'internal'    => false,
        'priority'    => 9999,
    ],
    [
        'eventname'   => '\local_trainingfeedbacksystem\event\lm_post_submitted',
        'callback'    => '\local_trainingfeedbacksystem\observers::lm_post_submitted',
        'includefile' => '/local/trainingfeedbacksystem/classes/observers.php',
        'internal'    => false,
        'priority'    => 9999,
    ],
];

return $observers;


