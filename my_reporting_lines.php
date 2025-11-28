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
 * My Reporting Lines Page - View all staff under manager
 *
 * @package    local_trainingfeedbacksystem
 * @copyright  2025 Adebare Showemmo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require('../../config.php');

require_login();

$context = context_system::instance();
$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/trainingfeedbacksystem/my_reporting_lines.php'));
$PAGE->set_pagelayout('standard');
$PAGE->set_title('My Reporting Lines');
$PAGE->set_heading('My Reporting Lines');

// Include custom stylesheet
$PAGE->requires->css(new moodle_url('/local/trainingfeedbacksystem/style.css'));

// Add breadcrumb navigation
$PAGE->navbar->add(get_string('lm_dashboard_title', 'local_trainingfeedbacksystem'), new moodle_url('/local/trainingfeedbacksystem/manager_dashboard.php'));
$PAGE->navbar->add('My Reporting Lines', $PAGE->url);

require_once($CFG->libdir . '/tablelib.php');
require_once(__DIR__ . '/locallib.php');

global $DB, $USER;
$managerid = $USER->id;

// =====================
// Get all users managed by current user
// =====================
$managed_staff_sql = "
    SELECT
        sm.id,
        u.id            AS userid,
        u.firstname,
        u.lastname,
        u.email,
        ".$DB->sql_fullname('u.firstname','u.lastname')." AS fullname
    FROM {tf_staffmanagers} sm
    JOIN {user} u ON u.id = sm.userid
    WHERE sm.manager_userid = :managerid
    ORDER BY u.lastname ASC, u.firstname ASC
";
$managed_staff = $DB->get_records_sql($managed_staff_sql, ['managerid' => $managerid]);

// =====================
// Immediate Feedback (pending)
// =====================
$immediate_sql = "
    SELECT
        s.id            AS studentfbid,
        s.userid        AS staffid,
        ".$DB->sql_fullname('u.firstname','u.lastname')." AS staffname,
        s.courseid      AS courseid,
        c.fullname      AS coursename,
        s.timecreated   AS student_submitted_at
    FROM {tf_staffmanagers} sm
    JOIN {user} u ON u.id = sm.userid
    JOIN {tf_studentfb} s ON s.userid = sm.userid
    JOIN {course} c ON c.id = s.courseid
    LEFT JOIN {tf_managerfb} mf
           ON mf.staff_userid   = s.userid
          AND mf.manager_userid = sm.manager_userid
          AND mf.courseid       = s.courseid
    WHERE sm.manager_userid = :managerid
      AND mf.id IS NULL
    ORDER BY s.timecreated DESC
";
$immediate = $DB->get_records_sql($immediate_sql, ['managerid' => $managerid]);

// =====================
// 3-Month Reviews (no record in tf_lm_post yet)
// =====================
$post3_sql = "
    SELECT
        s.id            AS studentfbid,
        s.userid        AS staffid,
        ".$DB->sql_fullname('u.firstname','u.lastname')." AS staffname,
        s.courseid      AS courseid,
        c.fullname      AS coursename,
        s.timecreated   AS student_submitted_at
    FROM {tf_staffmanagers} sm
    JOIN {user} u ON u.id = sm.userid
    JOIN {tf_studentfb} s ON s.userid = sm.userid
    JOIN {course} c ON c.id = s.courseid
    LEFT JOIN {tf_lm_post} lmp
           ON lmp.student_feedback_id = s.id
    WHERE sm.manager_userid = :managerid
      AND lmp.id IS NULL
    ORDER BY s.timecreated DESC
";
$post3_rows = $DB->get_records_sql($post3_sql, ['managerid' => $managerid]);

$now = time();
$post3_due   = [];
$post3_next  = [];

foreach ($post3_rows as $r) {
    $due_ts = 0;
    if (function_exists('local_trainingfeedbacksystem_manager_due_ts')) {
        $due_ts = (int)local_trainingfeedbacksystem_manager_due_ts((int)$r->staffid, (int)$r->studentfbid, (int)$r->courseid);
    }
    $r->due_ts = $due_ts;
    if ($due_ts && $now < $due_ts) {
        $post3_next[] = $r; // Not yet due
    } else {
        $post3_due[]  = $r; // Due/Overdue (or no anchor -> treat as due)
    }
}

// Check if manager feedback is enabled
$send_email_to_manage = (int)get_config('local_trainingfeedbacksystem', 'send_email_to_manager');

// =====================
// Render Page
// =====================
echo $OUTPUT->header();

if (empty($managed_staff)) {
    echo html_writer::start_tag('div', ['class' => 'lts-empty-state']);
    echo html_writer::tag('div', '👥', ['class' => 'lts-empty-state-icon']);
    echo html_writer::tag('p', 'No staff assigned to you at this time.', ['class' => 'lts-empty-state-text']);
    echo html_writer::end_tag('div');
} else {
    echo html_writer::start_tag('div', ['class' => 'lts-managed-staff-table']);
    $staff_table = new html_table();
    
    // Build table headers dynamically based on send_email_to_manager setting
    $staff_table->head = ['Name', 'Email'];
    
    if ($send_email_to_manage) {
        $staff_table->head[] = 'Immediate Feedback';
    }
    
    $staff_table->head[] = '3-Month Due';
    $staff_table->head[] = '3-Month Upcoming';
    
    foreach ($managed_staff as $staff) {
        // Count immediate feedback for this staff
        $immediate_count = 0;
        foreach ($immediate as $item) {
            if ($item->staffid == $staff->userid) {
                $immediate_count++;
            }
        }
        
        // Count due feedback for this staff
        $due_count = 0;
        foreach ($post3_due as $item) {
            if ($item->staffid == $staff->userid) {
                $due_count++;
            }
        }
        
        // Count upcoming feedback for this staff
        $upcoming_count = 0;
        foreach ($post3_next as $item) {
            if ($item->staffid == $staff->userid) {
                $upcoming_count++;
            }
        }
        
        $name_link = html_writer::link(
            new moodle_url('/user/profile.php', ['id' => $staff->userid]),
            s($staff->fullname)
        );
        
        // Build row data dynamically based on send_email_to_manager setting
        $row_data = [
            $name_link,
            s($staff->email),
        ];
        
        if ($send_email_to_manage) {
            $row_data[] = html_writer::span($immediate_count, 'lts-badge lts-badge-danger');
        }
        
        $row_data[] = html_writer::span($due_count, 'lts-badge lts-badge-warning');
        $row_data[] = html_writer::span($upcoming_count, 'lts-badge lts-badge-secondary');
        
        $staff_table->data[] = $row_data;
    }
    
    echo html_writer::table($staff_table);
    echo html_writer::end_tag('div');
}

echo $OUTPUT->footer();
