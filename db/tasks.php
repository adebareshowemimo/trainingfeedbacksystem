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
 * Scheduled task definitions for trainingfeedbacksystem
 *
 * Documentation: {@link https://moodledev.io/docs/apis/subsystems/task/scheduled}
 *
 * @package    local_trainingfeedbacksystem
 * @category   task
 * @copyright  2025 Adebare Showemmo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();



$tasks = [
    [
        'classname' => '\local_trainingfeedbacksystem\task\lmpost_due_reminder',
        'blocking'  => 0,
        // Runs daily at 08:00:00 server time. Adjust as you like.
        'schedule'  => '0 0 */6 * * *',
    ],
];

return $tasks;