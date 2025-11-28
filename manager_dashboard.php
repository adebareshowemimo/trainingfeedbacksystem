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
 * TODO describe file manager_dashboard
 *
 * @package    local_trainingfeedbacksystem
 * @copyright  2025 Adebare Showemmo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */


// local/trainingfeedbacksystem/manager_dashboard.php

require('../../config.php');

require_login();

$context = context_system::instance();
$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/trainingfeedbacksystem/manager_dashboard.php'));
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('lm_dashboard_title', 'local_trainingfeedbacksystem'));
$PAGE->set_heading(get_string('lm_dashboard_title', 'local_trainingfeedbacksystem'));

// Add breadcrumb navigation
$PAGE->navbar->add(get_string('lm_dashboard_title', 'local_trainingfeedbacksystem'), new moodle_url('/local/trainingfeedbacksystem/manager_dashboard.php'));

// Include custom stylesheet
$PAGE->requires->css(new moodle_url('/local/trainingfeedbacksystem/style.css'));

require_once($CFG->libdir . '/tablelib.php');
require_once(__DIR__ . '/locallib.php'); // for local_trainingfeedbacksystem_manager_due_ts()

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
// Managers are mapped via tf_staffmanagers (userid, manager_userid).
// Immediate is pending when a student submission exists and NO row in tf_managerfb.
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

// =====================
// Render Dashboard with Summary Cards
// =====================
echo $OUTPUT->header();

// Check if manager feedback is enabled
$send_email_to_manage = (int)get_config('local_trainingfeedbacksystem', 'send_email_to_manager');

// =====================
// Dashboard Summary Cards
// =====================

// Start cards container
echo html_writer::start_tag('div', ['class' => 'lts-dashboard-cards']);

// Card 1: Immediate Feedback
if ($send_email_to_manage) {
    $immediate_count = count($immediate);
    echo html_writer::start_tag('div', ['class' => 'lts-dashboard-card immediate-feedback']);
    echo html_writer::start_tag('div', ['class' => 'lts-dashboard-card-body']);
    echo html_writer::start_tag('div', ['class' => 'lts-dashboard-card-icon']);
    echo '📋';
    echo html_writer::end_tag('div');
    echo html_writer::tag('div', get_string('lm_section_immediate', 'local_trainingfeedbacksystem'), ['class' => 'lts-dashboard-card-title']);
    echo html_writer::tag('div', 'Pending responses from staff', ['class' => 'lts-dashboard-card-subtitle']);
    echo html_writer::tag('div', $immediate_count, ['class' => 'lts-dashboard-card-count']);
    echo html_writer::tag('div', 'item(s)', ['class' => 'lts-dashboard-card-label']);
    echo html_writer::start_tag('div', ['class' => 'lts-dashboard-card-action']);
    echo html_writer::link(new moodle_url('/local/trainingfeedbacksystem/immediate_feedback.php'), 
        'View Details →', 
        ['class' => 'lts-dashboard-btn lts-dashboard-btn-primary']);
    echo html_writer::end_tag('div');
    echo html_writer::end_tag('div');
    echo html_writer::end_tag('div');
}

// Card 2: 3-Month Due
$due_count = count($post3_due);
echo html_writer::start_tag('div', ['class' => 'lts-dashboard-card post3-due']);
echo html_writer::start_tag('div', ['class' => 'lts-dashboard-card-body']);
echo html_writer::start_tag('div', ['class' => 'lts-dashboard-card-icon']);
echo '⏰';
echo html_writer::end_tag('div');
echo html_writer::tag('div', get_string('lm_section_post3_due', 'local_trainingfeedbacksystem'), ['class' => 'lts-dashboard-card-title']);
echo html_writer::tag('div', 'Reviews due for completion', ['class' => 'lts-dashboard-card-subtitle']);
echo html_writer::tag('div', $due_count, ['class' => 'lts-dashboard-card-count']);
echo html_writer::tag('div', 'item(s)', ['class' => 'lts-dashboard-card-label']);
echo html_writer::start_tag('div', ['class' => 'lts-dashboard-card-action']);
echo html_writer::link(new moodle_url('/local/trainingfeedbacksystem/post3_due.php'), 
    'View Details →', 
    ['class' => 'lts-dashboard-btn lts-dashboard-btn-primary']);
echo html_writer::end_tag('div');
echo html_writer::end_tag('div');
echo html_writer::end_tag('div');

// Card 3: 3-Month Upcoming
$upcoming_count = count($post3_next);
echo html_writer::start_tag('div', ['class' => 'lts-dashboard-card post3-upcoming']);
echo html_writer::start_tag('div', ['class' => 'lts-dashboard-card-body']);
echo html_writer::start_tag('div', ['class' => 'lts-dashboard-card-icon']);
echo '📅';
echo html_writer::end_tag('div');
echo html_writer::tag('div', get_string('lm_section_post3_upcoming', 'local_trainingfeedbacksystem'), ['class' => 'lts-dashboard-card-title']);
echo html_writer::tag('div', 'Upcoming reviews scheduled', ['class' => 'lts-dashboard-card-subtitle']);
echo html_writer::tag('div', $upcoming_count, ['class' => 'lts-dashboard-card-count']);
echo html_writer::tag('div', 'item(s)', ['class' => 'lts-dashboard-card-label']);
echo html_writer::start_tag('div', ['class' => 'lts-dashboard-card-action']);
echo html_writer::link(new moodle_url('/local/trainingfeedbacksystem/post3_upcoming.php'), 
    'View Details →', 
    ['class' => 'lts-dashboard-btn lts-dashboard-btn-primary']);
echo html_writer::end_tag('div');
echo html_writer::end_tag('div');
echo html_writer::end_tag('div');

// Card 4: My Reporting Lines
$staff_count = count($managed_staff);
echo html_writer::start_tag('div', ['class' => 'lts-dashboard-card reporting-lines']);
echo html_writer::start_tag('div', ['class' => 'lts-dashboard-card-body']);
echo html_writer::start_tag('div', ['class' => 'lts-dashboard-card-icon']);
echo '👥';
echo html_writer::end_tag('div');
echo html_writer::tag('div', 'My Reporting Lines', ['class' => 'lts-dashboard-card-title']);
echo html_writer::tag('div', 'View all staff under your management', ['class' => 'lts-dashboard-card-subtitle']);
echo html_writer::tag('div', $staff_count, ['class' => 'lts-dashboard-card-count']);
echo html_writer::tag('div', 'person(s)', ['class' => 'lts-dashboard-card-label']);
echo html_writer::start_tag('div', ['class' => 'lts-dashboard-card-action']);
echo html_writer::link(new moodle_url('/local/trainingfeedbacksystem/my_reporting_lines.php'), 
    'View Details →', 
    ['class' => 'lts-dashboard-btn lts-dashboard-btn-primary']);
echo html_writer::end_tag('div');
echo html_writer::end_tag('div');
echo html_writer::end_tag('div');

echo html_writer::end_tag('div'); // Close lts-dashboard-cards

echo $OUTPUT->footer();
