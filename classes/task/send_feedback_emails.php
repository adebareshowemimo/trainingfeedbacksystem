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
 * Class send_feedback_emails
 *
 * @package    local_trainingfeedbacksystem
 * @copyright  2025 Adebare Showemmo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */


namespace local_trainingfeedbacksystem\task;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../../locallib.php');

class send_feedback_emails extends \core\task\adhoc_task {
    public function get_name() {
        return get_string('task_send_feedback_emails', 'local_trainingfeedbacksystem');
    }

    public function execute() {
        global $DB, $CFG;

        $data = (object)$this->get_custom_data();
        if (empty($data->submissionid) || empty($data->userid) || empty($data->courseid)) {
            mtrace('send_feedback_emails: missing custom data.');
            return;
        }

        // Be tolerant if the submission was deleted after queueing.
        $submission = $DB->get_record('tf_studentfb', ['id' => $data->submissionid]);
        if (!$submission) {
            mtrace('send_feedback_emails: submission '.$data->submissionid.' not found. Skipping.');
            return;
        }

        $course  = $DB->get_record('course', ['id' => $data->courseid]);
        $student = $DB->get_record('user',   ['id' => $data->userid]);
        if (!$course || !$student) {
            mtrace('send_feedback_emails: course or student missing. Skipping.');
            return;
        }

        $context = \context_course::instance($course->id);
        // === Manager resolution: XML says manager_userid only ===
        $manageruser = null;
        if ($map = $DB->get_record('tf_staffmanagers', ['userid' => $student->id])) {
            if (!empty($map->manager_userid)) {
                $manageruser = $DB->get_record('user', ['id' => $map->manager_userid]);
            }
        }
        // Fallback to submission column (same name).
        if (!$manageruser && !empty($submission->manager_userid)) {
            $manageruser = $DB->get_record('user', ['id' => $submission->manager_userid]);
        }
        if (!$manageruser) {
            mtrace('send_feedback_emails: no manager mapping found for student ' . $student->id);
        }

        // === L&D/Admin list (config: local_trainingfeedbacksystem | emails) ===
        $rawlist  = trim((string)get_config('local_trainingfeedbacksystem', 'emails'));
        $ldemails = array_filter(array_map('trim', preg_split('/[,\n;]+/', $rawlist ?: '', -1, PREG_SPLIT_NO_EMPTY)));

        // Links.
        $ldviewsubmission = new \moodle_url('/local/trainingfeedbacksystem/submission.php', ['id' => $submission->id]);
        $submissionlink = $ldviewsubmission->out(false);

        // === Use new configurable email system with toggles ===
        // Send email to student (if enabled)
        $send_to_student = (bool)get_config('local_trainingfeedbacksystem', 'send_email_to_student');
        if ($send_to_student) {
            $result_student = \local_trainingfeedbacksystem_send_email(
                $student->email,
                $student,
                $course,
                $manageruser ?? $student,
                $submissionlink,
                'student',
                $submission->id,
                $submission->courseid
            );
            mtrace('Sending email to student (' . $student->email . '): ' . ($result_student ? 'SUCCESS' : 'FAILED'));
        } else {
            mtrace('Email to student skipped (disabled in settings).');
        }

        // Send email to manager (if exists and enabled)
        $send_to_manager = (bool)get_config('local_trainingfeedbacksystem', 'send_email_to_manager');
        if ($manageruser && $send_to_manager) {
            $result_manager = \local_trainingfeedbacksystem_send_email(
                $manageruser->email,
                $student,
                $course,
                $manageruser,
                $submissionlink,
                'manager',
                $submission->id,
                $submission->courseid
            );
            mtrace('Sending email to manager (' . $manageruser->email . '): ' . ($result_manager ? 'SUCCESS' : 'FAILED'));
        } else if ($manageruser) {
            mtrace('Email to manager skipped (disabled in settings).');
        }

        // === L&D/Admin notifications using admin template (if enabled) ===
        $send_to_admin = (bool)get_config('local_trainingfeedbacksystem', 'send_email_to_admin');
        if ($send_to_admin && !empty($ldemails)) {
            foreach ($ldemails as $email) {
                if (!validate_email($email)) {
                    mtrace('Invalid email address: ' . $email);
                    continue;
                }
                $result_admin = \local_trainingfeedbacksystem_send_email(
                    $email,
                    $student,
                    $course,
                    $manageruser ?? $student,
                    $submissionlink,
                    'admin',
                    $submission->id,
                    $submission->courseid
                );
                mtrace('Sending admin email to ' . $email . ': ' . ($result_admin ? 'SUCCESS' : 'FAILED'));
            }
        } else if (!$send_to_admin) {
            mtrace('Admin emails skipped (disabled in settings).');
        } else {
            mtrace('No L&D/admin emails configured.');
        }
    }

    private function log_send(string $type, $touserid, $toemail, $courseid, $submissionid, string $status): void {
        global $DB;
        try {
            // If the table isn't there yet (pre-upgrade), just skip logging.
            $tables = $DB->get_tables(false);
            if (!isset($tables['tf_email_log']) && !in_array('tf_email_log', $tables, true)) {
                mtrace('send_feedback_emails: log table missing. Skipping log.');
                return;
            }
            $rec = (object)[
                'timecreated'  => time(),
                'type'         => $type,
                'touserid'     => $touserid,
                'toemail'      => $toemail,
                'courseid'     => $courseid,
                'submissionid' => $submissionid,
                'status'       => $status,
            ];
            $DB->insert_record('tf_email_log', $rec);
        } catch (\Throwable $e) {
            mtrace('send_feedback_emails: log failed: '.$e->getMessage());
        }
    }
}
