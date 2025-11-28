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
 * TODO describe file locallib
 *
 * @package    local_trainingfeedbacksystem
 * @copyright  2025 Adebare Showemmo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */



defined('MOODLE_INTERNAL') || die();

/**
 * Replace placeholders in email template with actual values
 *
 * @param string $template The email template with placeholders
 * @param array $data Associative array of placeholder => value pairs
 * @return string The template with placeholders replaced
 */
function local_trainingfeedbacksystem_replace_placeholders($template, $data = []) {
    $search = [];
    $replace = [];
    
    foreach ($data as $key => $value) {
        $search[] = '{' . $key . '}';
        $replace[] = $value;
    }
    
    return str_replace($search, $replace, $template);
}

/**
 * Get the email template data for student form submission
 *
 * @param object $student Student user object
 * @param object $course Course object
 * @param object $manager Manager user object
 * @param string $submissionlink Link to view submission
 * @param int $submissionid Submission ID (optional, for generating manager links)
 * @param int $courseid Course ID (optional, for generating manager links)
 * @return array Array of placeholder data
 */
function local_trainingfeedbacksystem_get_email_data($student, $course, $manager, $submissionlink, $submissionid = null, $courseid = null) {
    global $CFG;
    
    $data = [
        'student_name' => fullname($student),
        'student_email' => $student->email,
        'course_name' => $course->fullname,
        'manager_name' => fullname($manager),
        'manager_email' => $manager->email,
        'submission_link' => $submissionlink,
        'submission_date' => userdate(time(), get_string('strftimedatetimeshort', 'langconfig')),
        'support_email' => $CFG->supportemail ?? get_admin()->email,
    ];
    
    // Add manager dashboard link (if submission and course IDs available)
    if ($submissionid && $courseid) {
        $manager_dashboard_url = new moodle_url('/local/trainingfeedbacksystem/manager_dashboard.php');
        $data['manager_dashboard_link'] = $manager_dashboard_url->out(false);
        
        // Add manager response link with staffid (student ID) and courseid
        $manager_response_url = new moodle_url('/local/trainingfeedbacksystem/managerform.php', 
            ['staffid' => $student->id, 'courseid' => $courseid]);
        $data['manager_response_link'] = $manager_response_url->out(false);
    }
    
    return $data;
}

/**
 * Send configurable email for student form submission
 *
 * @param string $recipientemail Email address of recipient
 * @param object $student Student user object
 * @param object $course Course object
 * @param object $manager Manager user object
 * @param string $submissionlink Link to view submission
 * @param string $templatetype Type of template: 'admin', 'student', or 'manager'
 * @param int $submissionid Submission ID (optional, for generating manager links)
 * @param int $courseid Course ID (optional, for generating manager links)
 * @return bool True if email sent successfully
 */
function local_trainingfeedbacksystem_send_email($recipientemail, $student, $course, $manager, $submissionlink, $templatetype, $submissionid = null, $courseid = null) {
    global $CFG, $USER;
    
    try {
        // Get email data for placeholder replacement
        $emaildata = local_trainingfeedbacksystem_get_email_data($student, $course, $manager, $submissionlink, $submissionid, $courseid);
        
        // Get email template from settings
        $settingkey = 'student_submission_' . $templatetype;
        $subjectkey = $settingkey . '_subject';
        $bodykey = $settingkey . '_body';
        
        $subject = get_config('local_trainingfeedbacksystem', $subjectkey);
        $body = get_config('local_trainingfeedbacksystem', $bodykey);
        
        // Use default templates if not configured
        if (empty($subject)) {
            if ($templatetype === 'admin') {
                $subject = get_string('default_student_submission_admin_subject', 'local_trainingfeedbacksystem');
            } else if ($templatetype === 'student') {
                $subject = get_string('default_student_submission_student_subject', 'local_trainingfeedbacksystem');
            } else if ($templatetype === 'manager') {
                $subject = get_string('default_student_submission_manager_subject', 'local_trainingfeedbacksystem');
            }
        }
        if (empty($body)) {
            if ($templatetype === 'admin') {
                $body = get_string('default_student_submission_admin_body', 'local_trainingfeedbacksystem');
            } else if ($templatetype === 'student') {
                $body = get_string('default_student_submission_student_body', 'local_trainingfeedbacksystem');
            } else if ($templatetype === 'manager') {
                $body = get_string('default_student_submission_manager_body', 'local_trainingfeedbacksystem');
            }
        }
        
        // Replace placeholders
        $subject = local_trainingfeedbacksystem_replace_placeholders($subject, $emaildata);
        $body = local_trainingfeedbacksystem_replace_placeholders($body, $emaildata);
        
        // Create user object for recipient (if it's an email string, we need a user object)
        $recipient = new \stdClass();
        $recipient->id = -1; // Use negative ID for non-Moodle users
        $recipient->email = $recipientemail;
        $recipient->firstname = 'Recipient';
        $recipient->lastname = '';
        $recipient->mailformat = 1; // HTML
        $recipient->maildisplay = 0;
        $recipient->auth = 'manual';
        $recipient->lang = current_language();
        
        // Use noreply user as sender
        $from = \core_user::get_noreply_user();
        
        // Send email
        $result = email_to_user($recipient, $from, $subject, strip_tags($body), $body);
        
        if (!$result) {
            mtrace('ERROR: Failed to send email to ' . $recipientemail . ' (type: ' . $templatetype . ')');
        }
        
        return $result;
    } catch (\Throwable $e) {
        mtrace('ERROR in send_email: ' . $e->getMessage());
        return false;
    }
}

/**
 * Compute the line manager feedback due date.
 * - Otherwise use the learner’s form submission time + 90 days.
 *
 * @param int $userid        The learner’s user id.
 * @param int $submissionid  The submission id in tf_studentfb.
 * @param int $courseid      The course id.
 * @return int               Unix timestamp for due date (0 if unknown).
 */
function local_trainingfeedbacksystem_manager_due_ts($userid, $submissionid, $courseid) {
    global $DB;

    static $cache = [];
    $ck = "{$userid}:{$submissionid}:{$courseid}";
    if (array_key_exists($ck, $cache)) {
        return $cache[$ck];
    }

    // Fallback base time = submission created time.
    $submission = $DB->get_record('tf_studentfb', ['id' => $submissionid], 'id,timecreated', IGNORE_MISSING);
    $base = $submission && !empty($submission->timecreated) ? (int)$submission->timecreated : 0;

    // Check site + course completion settings.
    $siteenabled   = (int)get_config('core', 'enablecompletion') === 1;
    $course        = $DB->get_record('course', ['id' => $courseid], 'id,enablecompletion', IGNORE_MISSING);
    $courseenabled = $course ? (int)$course->enablecompletion === 1 : false;

    if ($siteenabled && $courseenabled) {
        // If there is an actual completion date, prefer it.
        $cc = $DB->get_record_select(
            'course_completions',
            'userid = :userid AND course = :course AND timecompleted IS NOT NULL',
            ['userid' => $userid, 'course' => $courseid],
            'id,timecompleted'
        );
        if ($cc && !empty($cc->timecompleted)) {
            $base = (int)$cc->timecompleted;
        }
    }

    $due = $base ? $base + (90 * DAYSECS) : 0;
    $cache[$ck] = $due;
    return $due;
}

function local_trainingfeedbacksystem_manager_fb_status(int $managerid, int $staffid, int $submissionid, int $courseid): string {
    global $DB;

    // If manager has already submitted feedback, it's done.
    $exists = $DB->record_exists('tf_managerfb', [
        'manager_userid' => $managerid,
        'staff_userid'   => $staffid,
        'courseid'       => $courseid,
    ]);
    if ($exists) {
        return 'done';
    }

    // Otherwise, check due date.
    if (!function_exists('local_trainingfeedbacksystem_manager_due_ts')) {
        // Ensure the due-date helper is loaded if placed elsewhere.
        require_once(__DIR__ . '/locallib.php');
    }
    $duets = local_trainingfeedbacksystem_manager_due_ts($staffid, $submissionid, $courseid);
    if ($duets > 0 && time() < $duets) {
        return 'notyetdue';
    }
    return 'overdue';
}




/**
 * Returns the absolute CSV path if readable, otherwise null.
 */
function local_trainingfeedbacksystem_find_seed_csv(): ?string {
    global $CFG;
    $path = $CFG->dirroot . '/local/trainingfeedbacksystem/data/student_feedback_import.csv';
    if (file_exists($path) && is_readable($path)) {
        return $path;
    }
    if (function_exists('mtrace')) {
        mtrace('local_trainingfeedbacksystem: seed CSV not found or not readable at: ' . $path);
    }
    return null;
}

/**
 * Detect CSV delimiter by counting candidate separators in the header line.
 * @return string one of [',',';','\t','|']
 */
function local_trainingfeedbacksystem_guess_delimiter(string $headerline): string {
    $candidates = [',',';',"\\t",'|'];
    $best = ',';
    $bestcount = -1;
    foreach ($candidates as $cand) {
        $sep = $cand === "\\t" ? "\t" : $cand;
        $cnt = substr_count($headerline, $sep);
        if ($cnt > $bestcount) { $bestcount = $cnt; $best = $sep; }
    }
    return $best;
}

/**
 * Import student feedback CSV into tf_studentfb (upsert by userid+courseid).
 * Returns summary array with inserted/updated/skipped totals and some diagnostics.
 */
function local_trainingfeedbacksystem_import_student_feedback_from_csv(?string $filepath = null): array {
    global $DB, $CFG;

    require_once($CFG->libdir . '/dmllib.php'); // mtrace

    // Find file (uses: $CFG->dirroot . '/local/trainingfeedbacksystem/data/student_feedback_import.csv')
    $path = $filepath ?? local_trainingfeedbacksystem_find_seed_csv();
    if (!$path) {
        mtrace('local_trainingfeedbacksystem: no CSV found.');
        return ['file' => null, 'inserted' => 0, 'updated' => 0, 'skipped' => 0];
    }

    // Detect delimiter.
    $peek = @file_get_contents($path, false, null, 0, 4096) ?: '';
    $firstline = preg_split("/\r\n|\r|\n/", $peek, 2)[0] ?? '';
    $firstline = preg_replace('/^\xEF\xBB\xBF/u', '', $firstline);
    $delims = [',',';',"\\t",'|'];
    $delimiter = ',';
    $best = -1;
    foreach ($delims as $cand) {
        $sep = $cand === "\\t" ? "\t" : $cand;
        $cnt = substr_count($firstline, $sep);
        if ($cnt > $best) { $best = $cnt; $delimiter = $sep; }
    }
    mtrace("local_trainingfeedbacksystem: CSV => {$path}");
    mtrace("local_trainingfeedbacksystem: detected delimiter = " . ($delimiter === "\t" ? '\\t' : $delimiter));

    $fh = new SplFileObject($path, 'r');
    $fh->setFlags(SplFileObject::READ_CSV | SplFileObject::SKIP_EMPTY | SplFileObject::DROP_NEW_LINE);
    $fh->setCsvControl($delimiter);

    // Header + normalization (strip BOM/zero-width/NBSP, trim, lowercase).
    $header = $fh->fgetcsv();
    if ($header === false || $header === [null]) {
        mtrace('local_trainingfeedbacksystem: header row not readable.');
        return ['file' => $path, 'inserted' => 0, 'updated' => 0, 'skipped' => 0];
    }
    $norm = static function($s): string {
        $s = (string)$s;
        $s = preg_replace('/\xEF\xBB\xBF|\x{FEFF}|\x{200B}|\x{200C}|\x{200D}|\x{2060}|\x{00A0}/u', '', $s);
        $s = preg_replace('/^\s+|\s+$/u', '', $s);
        return core_text::strtolower($s);
    };
    $lower = array_map($norm, $header);

    // Only the fields you specified.
    $aliases = [
        'userid'          => ['userid'],
        'manager_userid'  => ['manager_userid'],
        'courseid'        => ['courseid'],
        'question_1'      => ['question_1'],
        'question_2'      => ['question_2'],
        'question_3'      => ['question_3'],
        'question_4'      => ['question_4'],
        'question_5'      => ['question_5'],
        'question_6'      => ['question_6'],
        'question_6_b'    => ['question_6_b'],
        'question_7'      => ['question_7'],
        'question_8'      => ['question_8'],
        'timecreated'     => ['timecreated'],
        'timemodified'    => ['timemodified'],
    ];
    $colidx = [];
    foreach ($aliases as $field => $names) {
        foreach ($names as $name) {
            $i = array_search($norm($name), $lower, true);
            if ($i !== false) { $colidx[$field] = $i; break; }
        }
    }
    mtrace('local_trainingfeedbacksystem: header map -> ' . json_encode($colidx));

    // Required presence (we still require a courseid value in the CSV, but WON'T check it exists in mdl_course).
    $required = ['userid','manager_userid','courseid','timecreated','timemodified'];
    $missing  = array_diff($required, array_keys($colidx));
    if (!empty($missing)) {
        mtrace('local_trainingfeedbacksystem: normalized header = ' . json_encode($lower));
        mtrace('local_trainingfeedbacksystem: CSV missing required columns: '.implode(', ', $missing));
        return ['file' => $path, 'inserted' => 0, 'updated' => 0, 'skipped' => 0];
    }

    $get = static function(array $row, array &$map, string $field) {
        if (!isset($map[$field])) return null;
        $i = $map[$field];
        return array_key_exists($i, $row) ? $row[$i] : null;
    };

    $inserted = 0; $updated = 0; $skipped = 0; $line = 1;
    $tx = $DB->start_delegated_transaction();

    while (!$fh->eof()) {
        $row = $fh->fgetcsv(); $line++;
        if ($row === [null] || $row === false) { continue; }
        $hasdata = false; foreach ($row as $cell) { if ($cell !== null && $cell !== '') { $hasdata = true; break; } }
        if (!$hasdata) { continue; }

        $rec = (object)[
            'userid'         => (int)($get($row,$colidx,'userid') ?? 0),
            'manager_userid' => (int)($get($row,$colidx,'manager_userid') ?? 0),
            'courseid'       => (int)($get($row,$colidx,'courseid') ?? 0),
            'question_1'     => (string)($get($row,$colidx,'question_1') ?? ''),
            'question_2'     => (string)($get($row,$colidx,'question_2') ?? ''),
            'question_3'     => (string)($get($row,$colidx,'question_3') ?? ''),
            'question_4'     => (string)($get($row,$colidx,'question_4') ?? ''),
            'question_5'     => (string)($get($row,$colidx,'question_5') ?? ''),
            'question_6'     => (int)($get($row,$colidx,'question_6') ?? 0),
            'question_6_b'   => (string)($get($row,$colidx,'question_6_b') ?? ''),
            'question_7'     => (string)($get($row,$colidx,'question_7') ?? ''),
            'question_8'     => (string)($get($row,$colidx,'question_8') ?? ''),
            'timecreated'    => (int)($get($row,$colidx,'timecreated') ?? 0),
            'timemodified'   => (int)($get($row,$colidx,'timemodified') ?? 0),
        ];

        // Required values (no course existence check here).
        if (!$rec->userid || !$rec->manager_userid || !$rec->courseid || !$rec->timecreated || !$rec->timemodified) {
            mtrace("  - skip line {$line}: missing required value(s).");
            $skipped++; continue;
        }

        // Keep user existence checks (they're local).
        if (!$DB->record_exists('user', ['id' => $rec->userid])) {
            mtrace("  - skip line {$line}: userid {$rec->userid} not found.");
            $skipped++; continue;
        }
        if (!$DB->record_exists('user', ['id' => $rec->manager_userid])) {
            mtrace("  - skip line {$line}: manager_userid {$rec->manager_userid} not found.");
            $skipped++; continue;
        }

        // Upsert by (userid, courseid).
        $existing = $DB->get_record('tf_studentfb',
            ['userid' => $rec->userid, 'courseid' => $rec->courseid], 'id', IGNORE_MISSING);

        if (!empty($existing->id)) {
            $rec->id = $existing->id;
            $DB->update_record('tf_studentfb', $rec);
            $updated++;
        } else {
            $DB->insert_record('tf_studentfb', $rec);
            $inserted++;
        }
    }

    $tx->allow_commit();
    mtrace("local_trainingfeedbacksystem: import summary => inserted={$inserted}, updated={$updated}, skipped={$skipped}");

    return ['file' => $path, 'inserted' => $inserted, 'updated' => $updated, 'skipped' => $skipped];
}

/**
 * Immediate manager feedback status.
 * - 'done' if a row exists in tf_managerfb for (manager, staff, course)
 * - otherwise 'due' as soon as the student submission exists.
 */
function local_trainingfeedbacksystem_immediate_status(int $managerid, int $staffid, int $courseid): string {
    global $DB;
    $exists = $DB->record_exists('tf_managerfb', [
        'manager_userid' => $managerid,
        'staff_userid'   => $staffid,
        'courseid'       => $courseid,
    ]);
    return $exists ? 'done' : 'due';
}

/**
 * 3-month review: due timestamp (prefers course completion time, else student submission time).
 * Wrapper name for clarity; delegates to your existing helper.
 */
function local_trainingfeedbacksystem_post3_due_ts(int $userid, int $submissionid, int $courseid): int {
    return local_trainingfeedbacksystem_manager_due_ts($userid, $submissionid, $courseid);
}

/**
 * 3-month review status based on tf_lm_post existence.
 * - 'done'       => lmp row exists for student_feedback_id
 * - 'notyetdue'  => now < due ts
 * - 'overdue'    => now >= due ts and no lmp row
 */
function local_trainingfeedbacksystem_post3_status(int $managerid, int $staffid, int $submissionid, int $courseid): string {
    global $DB;
    // Submitted?
    $submitted = $DB->record_exists('tf_lm_post', ['student_feedback_id' => $submissionid]);
    if ($submitted) {
        return 'done';
    }
    // Due?
    $duets = local_trainingfeedbacksystem_post3_due_ts($staffid, $submissionid, $courseid);
    if ($duets > 0 && time() < $duets) {
        return 'notyetdue';
    }
    return 'overdue';
}




/**
 * Send a Moodle message via core message API.
 *
 * @param stdClass $touser    -> user record
 * @param stdClass $fromuser  -> user record (or \core_user::get_support_user())
 * @param string   $subject
 * @param string   $text      -> plain text
 * @param string   $html      -> optional HTML
 * @param string   $component -> e.g. 'local_trainingfeedbacksystem'
 * @param string   $name      -> provider name e.g. 'studentfb_submitted'
 * @param \moodle_url|null $contexturl
 * @return int message id
 */
function local_trainingfeedbacksystem_send_message(
    \stdClass $touser,
    \stdClass $fromuser,
    string $subject,
    string $text,
    string $html = '',
    string $component = 'local_trainingfeedbacksystem',
    string $name = 'studentfb_submitted',
    \moodle_url $contexturl = null
) {
    $eventdata = new \core\message\message();
    $eventdata->component         = $component;
    $eventdata->name              = $name;
    $eventdata->userfrom          = $fromuser;
    $eventdata->userto            = $touser;
    $eventdata->subject           = $subject;
    $eventdata->fullmessage       = $text;
    $eventdata->fullmessageformat = FORMAT_PLAIN;
    $eventdata->fullmessagehtml   = $html ?: format_text($text, FORMAT_PLAIN);
    $eventdata->smallmessage      = $subject;
    if ($contexturl) {
        $eventdata->contexturl    = $contexturl->out(false);
        $eventdata->contexturlname= get_string('view');
    }
    return message_send($eventdata);
}
