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
 * Send pending line manager reminder emails (bulk action)
 * 
 * This task sends ONLY to the line manager using the configurable 
 * 3-month reminder template from settings.
 *
 * @package    local_trainingfeedbacksystem
 * @copyright  2025 Adebare Showemmo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_trainingfeedbacksystem\task;

defined('MOODLE_INTERNAL') || die();

class send_pending_lm_reminder extends \core\task\adhoc_task {

    public function get_name() {
        return get_string('task_send_pending_lm_reminder', 'local_trainingfeedbacksystem');
    }

    public function execute() {
        global $DB, $CFG;

        // Include locallib for placeholder replacement function
        require_once($CFG->dirroot . '/local/trainingfeedbacksystem/locallib.php');

        $data = (object)$this->get_custom_data();
        $studentfbid = (int)$data->student_feedback_id;

        // Get student feedback record
        $studentfb = $DB->get_record('tf_studentfb',
            ['id' => $studentfbid], '*', MUST_EXIST);

        // Get related records
        $course = $DB->get_record('course', ['id' => (int)$studentfb->courseid], '*', MUST_EXIST);
        $manager = $DB->get_record('user', ['id' => (int)$studentfb->manager_userid, 'deleted' => 0], '*', MUST_EXIST);
        $staff = $DB->get_record('user', ['id' => (int)$studentfb->userid, 'deleted' => 0], '*', MUST_EXIST);

        // Skip if manager has no email
        if (empty($manager->email)) {
            mtrace('Skipping: Manager ' . $manager->id . ' has no email');
            return;
        }

        // Get configurable template from settings
        $subject = (string)get_config('local_trainingfeedbacksystem', 'lmpost_reminder_subject');
        $body = (string)get_config('local_trainingfeedbacksystem', 'lmpost_reminder_body');

        // If not configured, use basic template
        if (empty($subject)) {
            $subject = 'Pending: 3-Month Post-Programme Review for {staff_name} - {course_name}';
        }
        if (empty($body)) {
            $body = 'Dear {manager_name},\n\nThis is to remind you that the 3-month post-programme review for {staff_name} is now due.\n\nCourse: {course_name}\nDue Date: {due_date}\n\nPlease complete the review by clicking the link below:\n{form_url}\n\nBest regards';
        }

        // Build placeholder data - same as lmpost_due_reminder.php
        $due_ts = max($studentfb->timecreated, 
                     $DB->get_field('course_completions', 'timecompleted', 
                                   ['userid' => $staff->id, 'course' => $course->id]) ?? $studentfb->timecreated);
        $due_ts += 90 * 86400; // Add 90 days

        $form_url = (new \moodle_url('/local/trainingfeedbacksystem/manager_dashboard.php'))->out(false);
        $course_url = (new \moodle_url('/course/view.php', ['id' => $course->id]))->out(false);
        $support_email = (string)get_config('local_trainingfeedbacksystem', 'support_email');

        $placeholder_data = [
            'manager_name' => fullname($manager),
            'staff_name' => fullname($staff),
            'course_name' => format_string($course->fullname),
            'due_date' => userdate($due_ts, get_string('strftimedatefullshort', 'langconfig')),
            'form_url' => $form_url,
            'course_url' => $course_url,
            'support_email' => $support_email,
        ];

        // Replace placeholders in subject and body
        $subject = local_trainingfeedbacksystem_replace_placeholders($subject, $placeholder_data);
        $body = local_trainingfeedbacksystem_replace_placeholders($body, $placeholder_data);

        // Send email to manager only
        $from = \core_user::get_noreply_user();
        $ok = email_to_user($manager, $from, $subject, strip_tags($body), $body);

        // Log the result
        self::log_email_result($manager->id, $manager->email, $subject, $body, $ok, $course->id, 'pending-lm-reminder');

        if ($ok) {
            mtrace('Sent pending reminder to manager ' . fullname($manager) . ' for feedback ' . $studentfbid);
        } else {
            mtrace('Failed to send pending reminder to manager ' . fullname($manager) . ' for feedback ' . $studentfbid);
        }
    }

    protected static function log_email_result(?int $userid, string $email, string $subject, string $message, bool $ok, int $courseid, string $category): int {
        global $DB;
        static $checked = false, $exists = false;

        if (!$checked) {
            $exists = $DB->get_manager()->table_exists('tf_email_log');
            $checked = true;
        }
        if (!$exists) {
            mtrace('tf_email_log missing; skipping log insert.');
            return 0;
        }

        $log = (object)[
            'userid'      => $userid ?? 0,
            'email'       => $email,
            'subject'     => $subject,
            'message'     => $message,
            'status'      => $ok ? 'sent' : 'failed',
            'courseid'    => $courseid,
            'category'    => $category,
            'timecreated' => time(),
        ];
        return (int)$DB->insert_record('tf_email_log', $log);
    }
}
