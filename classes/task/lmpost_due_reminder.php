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
 * Class lmpost_due_reminder
 *
 * @package    local_trainingfeedbacksystem
 * @copyright  2025 Adebare Showemmo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */



namespace local_trainingfeedbacksystem\task;

defined('MOODLE_INTERNAL') || die();

class lmpost_due_reminder extends \core\task\scheduled_task {

    public function get_name() {
        return get_string('task_lmpost_due_reminder', 'local_trainingfeedbacksystem');
    }

    /**
     * Run this task daily at 02:00 AM
     */
    public function get_scheduled_time() {
        return array(
            'minute' => 0,
            'hour' => 2,
            'day' => '*',
            'dayofweek' => '*',
            'month' => '*',
        );
    }

    public function execute() {
        global $DB, $CFG;

        // Ensure helper is available (fallback to 90 days if not).
        require_once($CFG->dirroot . '/local/trainingfeedbacksystem/locallib.php');

        $now = time();

        // Read settings.
        $limit = (int)get_config('local_trainingfeedbacksystem', 'lmpost_reminder_limit');
        if ($limit < 1) { $limit = 10; }
        if ($limit > 1000) { $limit = 1000; } // safety

        $hours = (int)get_config('local_trainingfeedbacksystem', 'lmpost_reminder_every_hours');
        if ($hours < 1) { $hours = 6; }
        $mininterval = $hours * HOURSECS;

        // Check if "run now" flag is enabled
        $run_now = (int)get_config('local_trainingfeedbacksystem', 'lmpost_reminder_run_now');

        // Throttle by "hours between runs" (independent of scheduler pattern).
        $lastrun = (int)get_config('local_trainingfeedbacksystem', 'lmpost_reminder_last_run');
        if (!$run_now && $lastrun && ($now - $lastrun) < $mininterval) {
            mtrace("lmpost_due_reminder: throttled (last run ".userdate($lastrun).", min +{$hours}h).");
            return;
        }

        // Clear the "run now" flag after execution
        if ($run_now) {
            set_config('lmpost_reminder_run_now', 0, 'local_trainingfeedbacksystem');
            mtrace("lmpost_due_reminder: running immediately (run_now flag was set).");
        }

        // Candidates: student feedbacks with no LM Post yet.
        $sql = "SELECT sf.id AS studentfbid, sf.userid AS staffid, sf.manager_userid AS managerid, sf.courseid, sf.timecreated AS sftime
                  FROM {tf_studentfb} sf
             LEFT JOIN {tf_lm_post} lp ON lp.student_feedback_id = sf.id
                 WHERE lp.id IS NULL";
        $rows = $DB->get_records_sql($sql);
        if (!$rows) {
            mtrace('lmpost_due_reminder: no outstanding LM Posts.');
            set_config('lmpost_reminder_last_run', $now, 'local_trainingfeedbacksystem');
            return;
        }

        // Build list of due items, compute due_ts for each, filter to "due within last 7 days" (not future, not >7 days old).
        $dueitems = [];
        
        // Get cutoff date setting (if any)
        $ignore_before_date_str = (string)get_config('local_trainingfeedbacksystem', 'lmpost_reminder_ignore_before_date');
        $ignore_before_ts = 0;
        if (!empty($ignore_before_date_str)) {
            // Parse date in YYYY-MM-DD format
            $date_obj = \DateTime::createFromFormat('Y-m-d', $ignore_before_date_str);
            if ($date_obj) {
                $ignore_before_ts = (int)$date_obj->getTimestamp();
                mtrace("lmpost_due_reminder: filtering - ignoring reminders due before " . $ignore_before_date_str);
            }
        }
        
        foreach ($rows as $r) {
            $duets = 0;
            if (function_exists('local_trainingfeedbacksystem_manager_due_ts')) {
                $duets = (int)local_trainingfeedbacksystem_manager_due_ts((int)$r->staffid, (int)$r->studentfbid, (int)$r->courseid);
            }
            if ($duets <= 0) {
                $duets = ((int)$r->sftime) + (90 * DAYSECS); // fallback: 90 days after student feedback created
            }

            // Keep only items that are currently due or overdue (no upper time limit - allow very old pending items).
            if ($duets > 0 && $duets <= $now) {
                // Skip if cutoff date is set and this reminder is due before it
                if ($ignore_before_ts > 0 && $duets < $ignore_before_ts) {
                    mtrace("lmpost_due_reminder: skipping feedback {$r->studentfbid} - due date before cutoff");
                    continue;
                }
                $r->duets = $duets;
                $dueitems[] = $r;
            }
        }

        if (!$dueitems) {
            mtrace('lmpost_due_reminder: nothing due or overdue found.');
            set_config('lmpost_reminder_last_run', $now, 'local_trainingfeedbacksystem');
            return;
        }

        // Sort by oldest due first.
        usort($dueitems, function($a, $b) {
            return $a->duets <=> $b->duets;
        });

        // Cap to N items per run.
        if (count($dueitems) > $limit) {
            $dueitems = array_slice($dueitems, 0, $limit);
        }

        $from = \core_user::get_noreply_user();

        // Email counters
        $email_count = [
            'total_sent' => 0,
            'total_failed' => 0,
            'manager_sent' => 0,
            'manager_failed' => 0,
        ];

        // Get configurable template for recurring reminder or use defaults
        $template_subject = (string)get_config('local_trainingfeedbacksystem', 'lmpost_recurring_reminder_subject');
        if (empty($template_subject)) {
            $template_subject = get_string('default_lmpost_recurring_reminder_subject', 'local_trainingfeedbacksystem');
        }

        $template_body = (string)get_config('local_trainingfeedbacksystem', 'lmpost_recurring_reminder_body');
        if (empty($template_body)) {
            $template_body = get_string('default_lmpost_recurring_reminder_body', 'local_trainingfeedbacksystem');
        }

        foreach ($dueitems as $row) {
            $studentfbid = (int)$row->studentfbid;
            $staffid     = (int)$row->staffid;
            $courseid    = (int)$row->courseid;
            $duets       = (int)$row->duets;

            // Load course & staff (skip if not found)
            $course = $DB->get_record('course', ['id' => $courseid], '*');
            if (!$course) {
                mtrace("lmpost_due_reminder: skipping feedback {$studentfbid} - course {$courseid} not found");
                continue;
            }

            $staff = $DB->get_record('user', ['id' => $staffid, 'deleted' => 0], '*');
            if (!$staff) {
                mtrace("lmpost_due_reminder: skipping feedback {$studentfbid} - staff {$staffid} not found");
                continue;
            }

            // Resolve manager recipients (real user if possible, else pseudo-user from known manager email fields).
            $recipients = $this->resolve_manager_recipients((int)$row->managerid, $staffid, $studentfbid);
            if (empty($recipients)) {
                mtrace("lmpost_due_reminder: no manager email for SF {$studentfbid}; skipping.");
                continue;
            }

            $courseurl      = (new \moodle_url('/course/view.php', ['id' => $course->id]))->out(false);
            $managerformurl = (new \moodle_url('/local/trainingfeedbacksystem/lmpost_form.php', [
                'studentfbid' => $studentfbid,
                'step'        => 1,
            ]))->out(false);
            
            // Get support email
            $support_email = (string)get_config('local_trainingfeedbacksystem', 'emails');
            $support_email = !empty($support_email) ? trim(explode(',', $support_email)[0]) : get_config('moodlesite', 'supportemail');

            // Build placeholder data
            $placeholder_data = [
                'manager_name' => fullname($recipients[0]),  // Use first recipient's name
                'staff_name' => fullname($staff),
                'course_name' => format_string($course->fullname),
                'due_date' => userdate($duets),
                'form_url' => $managerformurl,
                'course_url' => $courseurl,
                'support_email' => $support_email,
            ];

            foreach ($recipients as $mgr) {
                $placeholder_data['manager_name'] = fullname($mgr);
                
                // Replace placeholders in subject and body
                $subject = local_trainingfeedbacksystem_replace_placeholders($template_subject, $placeholder_data);
                $body = local_trainingfeedbacksystem_replace_placeholders($template_body, $placeholder_data);

                $ok = email_to_user($mgr, $from, $subject, $body, $body);
                $this->log_email_result(($mgr->id > 0 ? $mgr->id : null), (string)$mgr->email,
                    $subject, $body, $ok, $course->id, 'lm3m-reminder');
                
                // Update counters
                if ($ok) {
                    $email_count['total_sent']++;
                    $email_count['manager_sent']++;
                } else {
                    $email_count['total_failed']++;
                    $email_count['manager_failed']++;
                }
            }
        }

        // Log summary
        mtrace('lmpost_due_reminder: Summary - Sent: ' . $email_count['total_sent'] . ', Failed: ' . $email_count['total_failed']);
        mtrace('  Manager emails - Sent: ' . $email_count['manager_sent'] . ', Failed: ' . $email_count['manager_failed']);

        // Mark run time for throttling.
        set_config('lmpost_reminder_last_run', $now, 'local_trainingfeedbacksystem');
    }

    // ===== helpers (unchanged except no plugin settings) =====

    private function resolve_manager_recipients(int $managerid, int $staffid, int $studentfbid): array {
        global $DB, $CFG;

        $recipients = [];
        $seen = [];

        $make_pseudo = function(string $email, string $fname = 'Line', string $lname = 'Manager') use ($CFG) {
            $email = trim($email);
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { return null; }
            $key   = strtolower($email);
            $hash  = hexdec(substr(md5($key), 0, 7));
            $fakeid = -1 * (($hash % 900000) + 1);
            return (object)[
                'id'          => $fakeid,
                'email'       => $email,
                'username'    => 'lm-'.substr(md5($key), 0, 8),
                'firstname'   => $fname,
                'lastname'    => $lname,
                'mailformat'  => 1,
                'maildisplay' => 1,
                'auth'        => 'manual',
                'deleted'     => 0,
                'suspended'   => 0,
                'lang'        => $CFG->lang ?? 'en',
            ];
        };

        // 1) Real user with email.
        if ($managerid > 0) {
            $u = $DB->get_record('user', ['id' => $managerid, 'deleted' => 0], '*', IGNORE_MISSING);
            if ($u && !empty($u->email)) {
                $recipients[] = $u;
                $seen[strtolower($u->email)] = true;
            }
        }

        // 2) Mapping table email (manager_email or email).
        if ($DB->get_manager()->field_exists('tf_staffmanagers', 'manager_email')) {
            $addr = (string)$DB->get_field('tf_staffmanagers', 'manager_email', ['userid' => $staffid]);
            if (!empty($addr)) {
                $k = strtolower(trim($addr));
                if (!isset($seen[$k])) { if ($p = $make_pseudo($k)) { $recipients[] = $p; $seen[$k] = true; } }
            }
        } elseif ($DB->get_manager()->field_exists('tf_staffmanagers', 'email')) {
            $addr = (string)$DB->get_field('tf_staffmanagers', 'email', ['userid' => $staffid]);
            if (!empty($addr)) {
                $k = strtolower(trim($addr));
                if (!isset($seen[$k])) { if ($p = $make_pseudo($k)) { $recipients[] = $p; $seen[$k] = true; } }
            }
        }

        // 3) Student feedback stored manager email.
        if ($DB->get_manager()->field_exists('tf_studentfb', 'manager_email')) {
            $addr = (string)$DB->get_field('tf_studentfb', 'manager_email', ['id' => $studentfbid]);
            if (!empty($addr)) {
                $k = strtolower(trim($addr));
                if (!isset($seen[$k])) { if ($p = $make_pseudo($k)) { $recipients[] = $p; $seen[$k] = true; } }
            }
        }
        if ($DB->get_manager()->field_exists('tf_studentfb', 'line_manager_email')) {
            $addr = (string)$DB->get_field('tf_studentfb', 'line_manager_email', ['id' => $studentfbid]);
            if (!empty($addr)) {
                $k = strtolower(trim($addr));
                if (!isset($seen[$k])) { if ($p = $make_pseudo($k)) { $recipients[] = $p; $seen[$k] = true; } }
            }
        }

        return $recipients;
    }

    private function log_email_result(?int $userid, string $email, string $subject, string $message, bool $ok, int $courseid, string $category): int {
        global $DB;
        static $exists = null;
        if ($exists === null) { $exists = $DB->get_manager()->table_exists('tf_email_log'); }
        if (!$exists) { mtrace('tf_email_log missing; skipping log insert.'); return 0; }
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
