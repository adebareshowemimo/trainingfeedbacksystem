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
 * Class send_lmpost_emails
 *
 * @package    local_trainingfeedbacksystem
 * @copyright  2025 Adebare Showemmo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */



namespace local_trainingfeedbacksystem\task;

defined('MOODLE_INTERNAL') || die();

class send_lmpost_emails extends \core\task\adhoc_task {

    public function get_name() {
        return get_string('task_send_lmpost_emails', 'local_trainingfeedbacksystem');
    }

    public function execute() {
        global $DB, $CFG;

        $data = (object)$this->get_custom_data();

        // Source of truth for staff/manager/course.
        $studentfb = $DB->get_record('tf_studentfb',
            ['id' => (int)$data->student_feedback_id], '*', MUST_EXIST);

        $course   = $DB->get_record('course', ['id' => (int)$studentfb->courseid], '*', MUST_EXIST);
        $managerid = !empty($data->managerid) ? (int)$data->managerid : (int)$studentfb->manager_userid;
        $staffid   = !empty($data->staffid)   ? (int)$data->staffid   : (int)$studentfb->userid;

        $manager = $DB->get_record('user', ['id' => $managerid, 'deleted' => 0], '*', MUST_EXIST);
        $staff   = $DB->get_record('user', ['id' => $staffid,   'deleted' => 0], '*', MUST_EXIST);

        if (!empty($data->lmpostid)) {
            $DB->get_record('tf_lm_post', ['id' => (int)$data->lmpostid], '*', MUST_EXIST);
        }

        $from      = \core_user::get_noreply_user();
        $courseurl = (new \moodle_url('/course/view.php', ['id' => $course->id]))->out(false);
        $managerdashboard = (new \moodle_url('/local/trainingfeedbacksystem/manager_dashboard.php'))->out(false);

        // Subjects.
        $subjStaff   = get_string('mail_lmpost_subject_staff',   'local_trainingfeedbacksystem', format_string($course->fullname));
        $subjManager = get_string('mail_lmpost_subject_manager', 'local_trainingfeedbacksystem', format_string($course->fullname));
        $subjLD      = get_string('mail_lmpost_subject_ld',      'local_trainingfeedbacksystem', format_string($course->fullname));

        // Bodies.
        $bodyStaff = get_string('mail_lmpost_body_staff', 'local_trainingfeedbacksystem', (object)[
            'staff'     => fullname($staff),
            'manager'   => fullname($manager),
            'course'    => format_string($course->fullname),
            'courseurl' => $courseurl,
        ]);

        $bodyManager = get_string('mail_lmpost_body_manager', 'local_trainingfeedbacksystem', (object)[
            'manager'   => fullname($manager),
            'staff'     => fullname($staff),
            'course'    => format_string($course->fullname),
            'courseurl' => $courseurl,
        ]);

        $bodyLD = get_string('mail_lmpost_body_ld', 'local_trainingfeedbacksystem', (object)[
            'manager'          => fullname($manager),
            'staff'            => fullname($staff),
            'course'           => format_string($course->fullname),
            'courseurl'        => $courseurl,
            'managerdashboard' => $managerdashboard,
        ]);

        // === Send + log ===

        // Student (guard empty email)
        $ok = !empty($staff->email)
            ? email_to_user($staff, $from, $subjStaff, $bodyStaff, $bodyStaff)
            : (mtrace('Skipping student email: empty email for user '.$staff->id) || false);
        self::log_email_result($staff->id, (string)($staff->email ?? ''), $subjStaff, $bodyStaff, $ok, $course->id, 'lm3m-staff');

        // Manager (guard empty email)
        $ok = !empty($manager->email)
            ? email_to_user($manager, $from, $subjManager, $bodyManager, $bodyManager)
            : (mtrace('Skipping manager email: empty email for user '.$manager->id) || false);
        self::log_email_result($manager->id, (string)($manager->email ?? ''), $subjManager, $bodyManager, $ok, $course->id, 'lm3m-manager');

        // L&D list via settings with fake user details (non-zero id).
        $rawlist = (string)get_config('local_trainingfeedbacksystem', 'emails');
        if (!empty($rawlist)) {
            $emails = preg_split('/[\s,;]+/u', $rawlist, -1, PREG_SPLIT_NO_EMPTY);
            foreach ($emails as $addr) {
                $addr = trim($addr);
                if (!filter_var($addr, FILTER_VALIDATE_EMAIL)) {
                    continue;
                }
                // Unique negative id per address keeps email_to_user() happy.
                $hash   = hexdec(substr(md5(strtolower($addr)), 0, 7));
                $fakeid = -1 * (($hash % 900000) + 1); // e.g., -123456

                $ld = (object)[
                    'id'          => $fakeid,
                    'email'       => $addr,
                    'username'    => 'ld-'.substr(md5($addr), 0, 8),
                    'firstname'   => 'L&D',
                    'lastname'    => 'Recipient',
                    'mailformat'  => 1,
                    'maildisplay' => 1,
                    'auth'        => 'manual',
                    'deleted'     => 0,
                    'suspended'   => 0,
                    'lang'        => $CFG->lang ?? 'en',
                    // Nice-to-haves used by some mail plugins:
                    'middlename'  => '',
                    'alternatename' => '',
                    'emailstop'   => 0,
                ];

                $ok = email_to_user($ld, $from, $subjLD, $bodyLD, $bodyLD);
                self::log_email_result(null, $addr, $subjLD, $bodyLD, $ok, $course->id, 'lm3m-ld');
            }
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
