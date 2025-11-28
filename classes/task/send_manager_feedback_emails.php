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
 * Class send_manager_feedback_emails
 *
 * @package    local_trainingfeedbacksystem
 * @copyright  2025 Adebare Showemmo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_trainingfeedbacksystem\task;

defined('MOODLE_INTERNAL') || die();

class send_manager_feedback_emails extends \core\task\adhoc_task {

    public function get_name() {
        return get_string('task_send_manager_feedback_emails', 'local_trainingfeedbacksystem');
    }

    public function execute() {
        global $DB;

        $data = (object)$this->get_custom_data();
        if (empty($data->courseid) || empty($data->managerid) || empty($data->staffid)) {
            mtrace('send_manager_feedback_emails: missing required data.');
            return;
        }

        $course  = $DB->get_record('course', ['id' => $data->courseid], '*', MUST_EXIST);
        $manager = $DB->get_record('user',   ['id' => $data->managerid, 'deleted' => 0], '*', MUST_EXIST);
        $staff   = $DB->get_record('user',   ['id' => $data->staffid,   'deleted' => 0], '*', MUST_EXIST);

        $from = \core_user::get_noreply_user();
        $courseurl = (new \moodle_url('/course/view.php', ['id' => $course->id]))->out(false);

        // Subjects.
        $subjForStaff   = get_string('mail_manager_done_subject_staff', 'local_trainingfeedbacksystem', format_string($course->fullname));
        $subjForManager = get_string('mail_manager_done_subject_manager', 'local_trainingfeedbacksystem', format_string($course->fullname));
        $subjForLD      = get_string('mail_manager_done_subject_ld', 'local_trainingfeedbacksystem', format_string($course->fullname));

        // Bodies (plain + html kept same for simplicity).
        $bodyForStaff = get_string('mail_manager_done_body_staff', 'local_trainingfeedbacksystem', (object)[
            'staff'     => fullname($staff),
            'manager'   => fullname($manager),
            'course'    => format_string($course->fullname),
            'courseurl' => $courseurl,
        ]);

        $bodyForManager = get_string('mail_manager_done_body_manager', 'local_trainingfeedbacksystem', (object)[
            'manager'   => fullname($manager),
            'staff'     => fullname($staff),
            'course'    => format_string($course->fullname),
            'courseurl' => $courseurl,
        ]);

        $managerdashboard = (new \moodle_url('/local/trainingfeedbacksystem/manager_dashboard.php'))->out(false);
        $viewstudentform  = (new \moodle_url('/local/trainingfeedbacksystem/view_student.php', [
            'userid' => $staff->id,
            'courseid' => $course->id,
        ]))->out(false);

        $bodyForLD = get_string('mail_manager_done_body_ld', 'local_trainingfeedbacksystem', (object)[
            'staff'     => fullname($staff),
            'manager'   => fullname($manager),
            'course'    => format_string($course->fullname),
            'courseurl' => $courseurl,
            'managerdashboard' => $managerdashboard,
            'viewstudentform'  => $viewstudentform,
        ]);

        // Send emails.
        $results = [];

        // 1) To Staff (user)
        $ok = email_to_user($staff, $from, $subjForStaff, $bodyForStaff, $bodyForStaff);
        $results[] = self::log_email_result($staff->id, $staff->email, $subjForStaff, $bodyForStaff, $ok, $course->id, 'managerflow-staff');

        // 2) To Manager (user)
        $ok = email_to_user($manager, $from, $subjForManager, $bodyForManager, $bodyForManager);
        $results[] = self::log_email_result($manager->id, $manager->email, $subjForManager, $bodyForManager, $ok, $course->id, 'managerflow-manager');

        // 3) To L&D list (settings)
        $rawlist = (string)get_config('local_trainingfeedbacksystem', 'emails'); // comma/line separated
        if (!empty($rawlist)) {
            $emails = preg_split('/[\s,;]+/u', $rawlist, -1, PREG_SPLIT_NO_EMPTY);
            foreach ($emails as $addr) {
                $addr = trim($addr);
                if (!filter_var($addr, FILTER_VALIDATE_EMAIL)) {
                    continue;
                }
                // Minimal user-like object for email_to_user
                $ld = (object)[
                    'id' => -1,
                    'email' => $addr,
                    'firstname' => 'L&D',
                    'lastname'  => 'Recipient',
                    'maildisplay' => 1,
                    'mailformat'  => 1,
                ];
                $ok = email_to_user($ld, $from, $subjForLD, $bodyForLD, $bodyForLD);
                $results[] = self::log_email_result(null, $addr, $subjForLD, $bodyForLD, $ok, $course->id, 'managerflow-ld');
            }
        }

        // Optional: write a brief summary to task output.
        mtrace('send_manager_feedback_emails: '.count($results).' attempts.');
    }

    /**
     * Insert a row into tf_email_log.
     */
  


    protected static function log_email_result(?int $userid, string $email, string $subject, string $message, bool $ok, int $courseid, string $category): int {
    global $DB;
    static $tablechecked = false;
    static $tableexists  = false;

    // Avoid hard failures if table is not yet created.
    if (!$tablechecked) {
        $tableexists = $DB->get_manager()->table_exists('tf_email_log');
        $tablechecked = true;
    }
    if (!$tableexists) {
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
