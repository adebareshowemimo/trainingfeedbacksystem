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
 * Course Feedback Details - Overview of feedback for a specific course
 *
 * @package    local_trainingfeedbacksystem
 * @copyright  2025 Adebare Showemmo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require('../../config.php');
require_login();

// Admin check
$context = context_system::instance();
$PAGE->set_context($context);
if (!has_capability('moodle/site:config', $context)) {
    echo $OUTPUT->header();
    echo $OUTPUT->notification('Access denied. Admin only.', 'error');
    echo $OUTPUT->footer();
    exit;
}

$courseid = required_param('courseid', PARAM_INT);

// Get course
$course = get_course($courseid);

$PAGE->set_url(new moodle_url('/local/trainingfeedbacksystem/course_feedback_details.php', ['courseid' => $courseid]));
$PAGE->set_pagelayout('standard');
$PAGE->set_title('Course Feedback Details - ' . $course->fullname);
$PAGE->set_heading('Course Feedback Details - ' . $course->fullname);
$PAGE->requires->css(new moodle_url('/local/trainingfeedbacksystem/style.css'));

// Add breadcrumb navigation
$PAGE->navbar->add('Admin Dashboard', new moodle_url('/local/trainingfeedbacksystem/index.php'));
$PAGE->navbar->add('Courses with Feedback', new moodle_url('/local/trainingfeedbacksystem/courses_with_feedback.php'));
$PAGE->navbar->add($course->fullname, $PAGE->url);

global $DB;

// Check if immediate manager feedback is enabled
$send_email_to_manager = (int)get_config('local_trainingfeedbacksystem', 'send_email_to_manager');

// =====================
// Calculate Statistics for this course
// =====================

// Total students enrolled in this course
$total_enrollments_sql = "
    SELECT COUNT(DISTINCT cie.userid) as total
    FROM {enrol} e
    JOIN {user_enrolments} cie ON cie.enrolid = e.id
    WHERE e.courseid = :courseid
    AND cie.status = 0
    AND e.status = 0
";
$total_enrollments = (int)$DB->get_field_sql($total_enrollments_sql, ['courseid' => $courseid]);

// Student feedback submissions for this course
$total_student_feedback_sql = "
    SELECT COUNT(DISTINCT userid) as total
    FROM {tf_studentfb}
    WHERE courseid = :courseid
";
$total_student_feedback = (int)$DB->get_field_sql($total_student_feedback_sql, ['courseid' => $courseid]);

// Count students who have NOT provided feedback
$students_no_feedback = $total_enrollments - $total_student_feedback;

// Only calculate immediate feedback if setting is enabled
$immediate_feedback = 0;
$immediate_not_provided = 0;
if ($send_email_to_manager) {
    $immediate_feedback_sql = "
        SELECT COUNT(DISTINCT manager_userid) as total
        FROM {tf_managerfb}
        WHERE courseid = :courseid
    ";
    $immediate_feedback = (int)$DB->get_field_sql($immediate_feedback_sql, ['courseid' => $courseid]);
    $immediate_not_provided = $total_student_feedback - $immediate_feedback;
}

// 3-month reviews submitted for this course
$post3_submitted_sql = "
    SELECT COUNT(DISTINCT lmp.id) as total
    FROM {tf_lm_post} lmp
    JOIN {tf_studentfb} s ON s.id = lmp.student_feedback_id
    WHERE s.courseid = :courseid
";
$post3_submitted = (int)$DB->get_field_sql($post3_submitted_sql, ['courseid' => $courseid]);
$post3_not_submitted = $total_student_feedback - $post3_submitted;

// =====================
// Get Student Submissions with Feedback Status
// =====================
$submissions_sql = "
    SELECT
        s.id as studentfbid,
        s.userid,
        s.timecreated,
        u.firstname,
        u.lastname,
        u.email,
        " . $DB->sql_fullname('u.firstname', 'u.lastname') . " AS fullname,
        CASE WHEN mf.id IS NOT NULL THEN 1 ELSE 0 END as has_immediate_feedback,
        CASE WHEN lmp.id IS NOT NULL THEN 1 ELSE 0 END as has_post3_feedback
    FROM {tf_studentfb} s
    JOIN {user} u ON u.id = s.userid
    LEFT JOIN {tf_managerfb} mf ON mf.courseid = s.courseid AND mf.staff_userid = s.userid
    LEFT JOIN {tf_lm_post} lmp ON lmp.student_feedback_id = s.id
    WHERE s.courseid = :courseid
    ORDER BY s.timecreated DESC
";
$submissions = $DB->get_records_sql($submissions_sql, ['courseid' => $courseid]);

// =====================
// Render Page
// =====================
echo $OUTPUT->header();

// =====================
// Statistics Cards
// =====================
echo html_writer::start_tag('div', ['class' => 'lts-dashboard-cards']);

// Card 1: Total Enrollments
echo html_writer::start_tag('div', ['class' => 'lts-dashboard-card']);
echo html_writer::start_tag('div', ['class' => 'lts-dashboard-card-body']);
echo html_writer::start_tag('div', ['class' => 'lts-dashboard-card-icon']);
echo '👥';
echo html_writer::end_tag('div');
echo html_writer::tag('div', 'Total Enrolled', ['class' => 'lts-dashboard-card-title']);
echo html_writer::tag('div', 'Students in this course', ['class' => 'lts-dashboard-card-subtitle']);
echo html_writer::tag('div', $total_enrollments, ['class' => 'lts-dashboard-card-count']);
echo html_writer::tag('div', 'student(s)', ['class' => 'lts-dashboard-card-label']);
echo html_writer::end_tag('div');
echo html_writer::end_tag('div');

// Card 2: Student Feedback Submitted
echo html_writer::start_tag('div', ['class' => 'lts-dashboard-card']);
echo html_writer::start_tag('div', ['class' => 'lts-dashboard-card-body']);
echo html_writer::start_tag('div', ['class' => 'lts-dashboard-card-icon']);
echo '✓';
echo html_writer::end_tag('div');
echo html_writer::tag('div', 'Student Feedback', ['class' => 'lts-dashboard-card-title']);
echo html_writer::tag('div', 'Submissions received', ['class' => 'lts-dashboard-card-subtitle']);
echo html_writer::tag('div', $total_student_feedback, ['class' => 'lts-dashboard-card-count']);
echo html_writer::tag('div', 'submission(s)', ['class' => 'lts-dashboard-card-label']);
echo html_writer::end_tag('div');
echo html_writer::end_tag('div');

// Card 3: No Feedback Yet
echo html_writer::start_tag('div', ['class' => 'lts-dashboard-card']);
echo html_writer::start_tag('div', ['class' => 'lts-dashboard-card-body']);
echo html_writer::start_tag('div', ['class' => 'lts-dashboard-card-icon']);
echo '⏳';
echo html_writer::end_tag('div');
echo html_writer::tag('div', 'Pending Feedback', ['class' => 'lts-dashboard-card-title']);
echo html_writer::tag('div', 'Still need to submit', ['class' => 'lts-dashboard-card-subtitle']);
echo html_writer::tag('div', $students_no_feedback, ['class' => 'lts-dashboard-card-count']);
echo html_writer::tag('div', 'student(s)', ['class' => 'lts-dashboard-card-label']);
echo html_writer::end_tag('div');
echo html_writer::end_tag('div');

// Card 4: 3-Month Reviews
echo html_writer::start_tag('div', ['class' => 'lts-dashboard-card']);
echo html_writer::start_tag('div', ['class' => 'lts-dashboard-card-body']);
echo html_writer::start_tag('div', ['class' => 'lts-dashboard-card-icon']);
echo '📅';
echo html_writer::end_tag('div');
echo html_writer::tag('div', '3-Month Reviews', ['class' => 'lts-dashboard-card-title']);
echo html_writer::tag('div', 'Completed reviews', ['class' => 'lts-dashboard-card-subtitle']);
echo html_writer::tag('div', $post3_submitted, ['class' => 'lts-dashboard-card-count']);
echo html_writer::tag('div', '/ ' . $total_student_feedback . ' submission(s)', ['class' => 'lts-dashboard-card-label']);
echo html_writer::end_tag('div');
echo html_writer::end_tag('div');

echo html_writer::end_tag('div'); // Close lts-dashboard-cards

// Secondary row if immediate feedback enabled
if ($send_email_to_manager) {
    echo html_writer::start_tag('div', ['class' => 'lts-dashboard-cards']);
    
    // Card 5: Immediate Feedback
    echo html_writer::start_tag('div', ['class' => 'lts-dashboard-card']);
    echo html_writer::start_tag('div', ['class' => 'lts-dashboard-card-body']);
    echo html_writer::start_tag('div', ['class' => 'lts-dashboard-card-icon']);
    echo '⚡';
    echo html_writer::end_tag('div');
    echo html_writer::tag('div', 'Immediate Feedback', ['class' => 'lts-dashboard-card-title']);
    echo html_writer::tag('div', 'Received from managers', ['class' => 'lts-dashboard-card-subtitle']);
    echo html_writer::tag('div', $immediate_feedback, ['class' => 'lts-dashboard-card-count']);
    echo html_writer::tag('div', '/ ' . $total_student_feedback . ' submission(s)', ['class' => 'lts-dashboard-card-label']);
    echo html_writer::end_tag('div');
    echo html_writer::end_tag('div');
    
    // Card 6: Immediate Pending
    echo html_writer::start_tag('div', ['class' => 'lts-dashboard-card']);
    echo html_writer::start_tag('div', ['class' => 'lts-dashboard-card-body']);
    echo html_writer::start_tag('div', ['class' => 'lts-dashboard-card-icon']);
    echo '⏳';
    echo html_writer::end_tag('div');
    echo html_writer::tag('div', 'Immediate Pending', ['class' => 'lts-dashboard-card-title']);
    echo html_writer::tag('div', 'Awaiting manager feedback', ['class' => 'lts-dashboard-card-subtitle']);
    echo html_writer::tag('div', $immediate_not_provided, ['class' => 'lts-dashboard-card-count']);
    echo html_writer::tag('div', '/ ' . $total_student_feedback . ' submission(s)', ['class' => 'lts-dashboard-card-label']);
    echo html_writer::end_tag('div');
    echo html_writer::end_tag('div');
    
    // Card 7: 3-Month Pending
    echo html_writer::start_tag('div', ['class' => 'lts-dashboard-card']);
    echo html_writer::start_tag('div', ['class' => 'lts-dashboard-card-body']);
    echo html_writer::start_tag('div', ['class' => 'lts-dashboard-card-icon']);
    echo '⏳';
    echo html_writer::end_tag('div');
    echo html_writer::tag('div', '3-Month Pending', ['class' => 'lts-dashboard-card-title']);
    echo html_writer::tag('div', 'Awaiting 3-month reviews', ['class' => 'lts-dashboard-card-subtitle']);
    echo html_writer::tag('div', $post3_not_submitted, ['class' => 'lts-dashboard-card-count']);
    echo html_writer::tag('div', '/ ' . $total_student_feedback . ' submission(s)', ['class' => 'lts-dashboard-card-label']);
    echo html_writer::end_tag('div');
    echo html_writer::end_tag('div');
    
    echo html_writer::end_tag('div'); // Close lts-dashboard-cards
}

// =====================
// Student Submissions Table
// =====================
echo html_writer::tag('h3', 'Student Submissions', ['style' => 'margin-top: 3rem; margin-bottom: 1.5rem; color: #1f2937;']);

if (empty($submissions)) {
    echo html_writer::start_tag('div', ['class' => 'lts-empty-state']);
    echo html_writer::tag('div', '📋', ['class' => 'lts-empty-state-icon']);
    echo html_writer::tag('p', 'No student submissions for this course yet.', ['class' => 'lts-empty-state-text']);
    echo html_writer::end_tag('div');
} else {
    echo html_writer::start_tag('div', ['class' => 'lts-managed-staff-table']);
    $table = new html_table();
    $table->head = ['Student Name', 'Email', 'Submitted Date'];
    
    // Add immediate feedback column if enabled
    if ($send_email_to_manager) {
        $table->head[] = 'Immediate';
    }
    
    // Always add 3-month column
    $table->head[] = '3-Month';
    $table->head[] = 'Action';
    
    foreach ($submissions as $submission) {
        $studentlink = html_writer::link(
            new moodle_url('/user/profile.php', ['id' => $submission->userid]),
            s($submission->fullname)
        );
        
        $row_data = [
            $studentlink,
            s($submission->email),
            userdate((int)$submission->timecreated, '%d/%m/%Y %H:%M'),
        ];
        
        // Add immediate feedback badge if enabled
        if ($send_email_to_manager) {
            if ($submission->has_immediate_feedback) {
                $row_data[] = html_writer::span('✓', 'lts-badge lts-badge-success');
            } else {
                $row_data[] = html_writer::span('Pending', 'lts-badge lts-badge-warning');
            }
        }
        
        // Add 3-month badge
        if ($submission->has_post3_feedback) {
            $row_data[] = html_writer::span('✓', 'lts-badge lts-badge-success');
        } else {
            $row_data[] = html_writer::span('Pending', 'lts-badge lts-badge-warning');
        }
        
        // Add view button
        $viewurl = new moodle_url('/local/trainingfeedbacksystem/submission.php', ['id' => $submission->studentfbid]);
        $viewbtn = html_writer::link($viewurl, 'View', ['class' => 'lts-dashboard-btn lts-dashboard-btn-white lts-btn-sm']);
        $row_data[] = $viewbtn;
        
        $table->data[] = $row_data;
    }
    
    echo html_writer::table($table);
    echo html_writer::end_tag('div');
}

echo $OUTPUT->footer();
