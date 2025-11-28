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
 * Class observer
 *
 * @package    local_trainingfeedbacksystem
 * @copyright  2025 Adebare Showemmo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */



namespace local_trainingfeedbacksystem;

defined('MOODLE_INTERNAL') || die();




class observers {
    public static function student_feedback_submitted(\local_trainingfeedbacksystem\event\student_feedback_submitted $event): void {
        mtrace('[trainingfeedbacksystem] student_feedback_submitted observer fired');
        mtrace('[trainingfeedbacksystem] Event object ID: ' . $event->objectid);
        mtrace('[trainingfeedbacksystem] Event related user ID: ' . $event->relateduserid);
        mtrace('[trainingfeedbacksystem] Event courseid: ' . $event->other['courseid']);
        
        $data = (object)[
            'submissionid' => $event->objectid,
            'userid'       => $event->relateduserid,
            'courseid'     => $event->other['courseid'],
        ];
        
        try {
            $task = new \local_trainingfeedbacksystem\task\send_feedback_emails();
            mtrace('[trainingfeedbacksystem] Task object created');
            
            $task->set_custom_data($data);
            mtrace('[trainingfeedbacksystem] Task custom data set');
            
            $result = \core\task\manager::queue_adhoc_task($task, true);
            mtrace('[trainingfeedbacksystem] Task queued, result: ' . ($result ? 'TRUE' : 'FALSE'));
        } catch (\Throwable $e) {
            mtrace('[trainingfeedbacksystem] ERROR queuing task: ' . $e->getMessage());
        }
    }


   

    public static function manager_feedback_submitted(\local_trainingfeedbacksystem\event\manager_feedback_submitted $event): void {
    mtrace('[trainingfeedbacksystem] manager_feedback_submitted observer fired');
    $task = new \local_trainingfeedbacksystem\task\send_manager_feedback_emails();
    $task->set_component('local_trainingfeedbacksystem');
    $task->set_custom_data((object)[
        'courseid'     => $event->courseid,
        'managerid'    => $event->userid,
        'staffid'      => $event->relateduserid,
        'submissionid' => $event->other['submissionid'] ?? 0,
    ]);
    $task->set_userid($event->userid);
    \core\task\manager::queue_adhoc_task($task);
}


 public static function lm_post_submitted(\local_trainingfeedbacksystem\event\lm_post_submitted $event): void {
        $data = (object)[
            'lmpostid'            => (int)$event->objectid,
            'student_feedback_id' => (int)$event->other['student_feedback_id'],
            'courseid'            => (int)$event->courseid,
            'managerid'           => (int)$event->userid,
            'staffid'             => (int)$event->relateduserid,
        ];

        $task = new \local_trainingfeedbacksystem\task\send_lmpost_emails();
        $task->set_component('local_trainingfeedbacksystem');
        $task->set_custom_data($data);
        $task->set_userid($event->userid);

        \core\task\manager::queue_adhoc_task($task);
    }
}
