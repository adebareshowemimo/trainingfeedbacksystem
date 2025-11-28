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
 * Courses with Feedback - Overview of all courses with feedback statistics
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

$PAGE->set_url(new moodle_url('/local/trainingfeedbacksystem/courses_with_feedback.php'));
$PAGE->set_pagelayout('standard');
$PAGE->set_title('Courses with Feedback');
$PAGE->set_heading('Courses with Feedback');
$PAGE->requires->css(new moodle_url('/local/trainingfeedbacksystem/style.css'));

// Add breadcrumb navigation
$PAGE->navbar->add('Admin Dashboard', new moodle_url('/local/trainingfeedbacksystem/index.php'));
$PAGE->navbar->add('Courses with Feedback', $PAGE->url);

global $DB;

// Check if immediate manager feedback is enabled
$send_email_to_manager = (int)get_config('local_trainingfeedbacksystem', 'send_email_to_manager');

// =====================
// Calculate Statistics
// =====================

// Total students enrolled across all courses (in trainingfeedback context)
$total_enrollments_sql = "
    SELECT COUNT(DISTINCT cie.userid) as total
    FROM {enrol} e
    JOIN {user_enrolments} cie ON cie.enrolid = e.id
    WHERE e.courseid IN (
        SELECT DISTINCT courseid FROM {tf_studentfb}
    )
    AND cie.status = 0
    AND e.status = 0
";
$total_enrollments = (int)$DB->get_field_sql($total_enrollments_sql);

// Total student feedback submissions
$total_student_feedback_sql = "
    SELECT COUNT(DISTINCT userid) as total
    FROM {tf_studentfb}
";
$total_student_feedback = (int)$DB->get_field_sql($total_student_feedback_sql);

// Count students who have NOT provided feedback
$students_no_feedback = $total_enrollments - $total_student_feedback;

// Only calculate immediate feedback if setting is enabled
$immediate_feedback = 0;
$immediate_not_provided = 0;
if ($send_email_to_manager) {
    $immediate_feedback_sql = "
        SELECT COUNT(DISTINCT manager_userid) as total
        FROM {tf_managerfb}
    ";
    $immediate_feedback = (int)$DB->get_field_sql($immediate_feedback_sql);
    $immediate_not_provided = $total_student_feedback - $immediate_feedback;
}

// 3-month reviews submitted
$post3_submitted_sql = "
    SELECT COUNT(DISTINCT student_feedback_id) as total
    FROM {tf_lm_post}
";
$post3_submitted = (int)$DB->get_field_sql($post3_submitted_sql);

// Students with 3-month reviews submitted
$post3_students_sql = "
    SELECT COUNT(DISTINCT s.userid) as total
    FROM {tf_studentfb} s
    JOIN {tf_lm_post} lmp ON lmp.student_feedback_id = s.id
";
$post3_students = (int)$DB->get_field_sql($post3_students_sql);
$post3_not_submitted = $total_student_feedback - $post3_students;

// Total line manager feedback (immediate + 3-month)
$total_manager_feedback_sql = "
    SELECT COUNT(DISTINCT manager_userid) as total
    FROM {tf_managerfb}
    UNION ALL
    SELECT COUNT(DISTINCT student_feedback_id) as total
    FROM {tf_lm_post}
";
$manager_feedback_count = 0;
if ($send_email_to_manager) {
    $manager_feedback_results = $DB->get_records_sql($total_manager_feedback_sql);
    foreach ($manager_feedback_results as $row) {
        $manager_feedback_count += (int)$row->total;
    }
}

// =====================
// Get Courses with Details
// =====================
$courses_sql = "
    SELECT
        c.id,
        c.fullname,
        c.shortname,
        COUNT(DISTINCT s.id) as student_submissions,
        COUNT(DISTINCT s.userid) as unique_students,
        COUNT(DISTINCT mf.id) as manager_immediate_feedback,
        COUNT(DISTINCT lmp.id) as manager_post3_feedback,
        COUNT(DISTINCT CASE WHEN lmp.id IS NOT NULL THEN lmp.student_feedback_id END) as post3_submissions
    FROM {course} c
    LEFT JOIN {tf_studentfb} s ON s.courseid = c.id
    LEFT JOIN {tf_managerfb} mf ON mf.courseid = c.id
    LEFT JOIN {tf_lm_post} lmp ON lmp.student_feedback_id = s.id
    WHERE c.id IN (
        SELECT DISTINCT courseid FROM {tf_studentfb}
    )
    GROUP BY c.id, c.fullname, c.shortname
    ORDER BY c.fullname ASC
";
$courses = $DB->get_records_sql($courses_sql);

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
echo html_writer::tag('div', 'Unique students across all courses', ['class' => 'lts-dashboard-card-subtitle']);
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

// Card 4: Manager Feedback Total
echo html_writer::start_tag('div', ['class' => 'lts-dashboard-card']);
echo html_writer::start_tag('div', ['class' => 'lts-dashboard-card-body']);
echo html_writer::start_tag('div', ['class' => 'lts-dashboard-card-icon']);
echo '📋';
echo html_writer::end_tag('div');
echo html_writer::tag('div', 'Manager Feedback', ['class' => 'lts-dashboard-card-title']);
echo html_writer::tag('div', 'Immediate + 3-Month reviews', ['class' => 'lts-dashboard-card-subtitle']);
echo html_writer::tag('div', ($immediate_feedback + $post3_submitted), ['class' => 'lts-dashboard-card-count']);
echo html_writer::tag('div', 'review(s)', ['class' => 'lts-dashboard-card-label']);
echo html_writer::end_tag('div');
echo html_writer::end_tag('div');

echo html_writer::end_tag('div'); // Close lts-dashboard-cards

// Secondary statistics row (only if send_email_to_manager is enabled)
if ($send_email_to_manager) {
    echo html_writer::start_tag('div', ['class' => 'lts-dashboard-cards']);

    // Card 5: Immediate Manager Feedback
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

    // Card 6: Immediate Not Provided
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
}

// Card 7: 3-Month Reviews
if (!$send_email_to_manager) {
    echo html_writer::start_tag('div', ['class' => 'lts-dashboard-cards']);
}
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

// Card 8: 3-Month Not Submitted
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

// =====================
// Courses Table
// =====================
echo html_writer::tag('h3', 'Courses Overview', ['style' => 'margin-top: 3rem; margin-bottom: 1.5rem; color: #1f2937;']);

if (empty($courses)) {
    echo html_writer::start_tag('div', ['class' => 'lts-empty-state']);
    echo html_writer::tag('div', '📚', ['class' => 'lts-empty-state-icon']);
    echo html_writer::tag('p', 'No courses with feedback data yet.', ['class' => 'lts-empty-state-text']);
    echo html_writer::end_tag('div');
} else {
    echo html_writer::start_tag('div', ['class' => 'lts-managed-staff-table']);
    $table = new html_table();
    $table->head = ['Course Name', 'Student Submissions'];
    
    // Add immediate feedback columns if enabled
    if ($send_email_to_manager) {
        $table->head[] = 'Immediate Feedback';
        $table->head[] = 'Immediate Pending';
    }
    
    // Always add 3-month columns
    $table->head[] = '3-Month Reviews';
    $table->head[] = '3-Month Pending';
    $table->head[] = 'Action';
    
    foreach ($courses as $course) {
        $courselink = html_writer::link(
            new moodle_url('/course/view.php', ['id' => $course->id]),
            s($course->fullname)
        );
        
        $row_data = [
            $courselink,
            html_writer::span($course->student_submissions, 'lts-badge lts-badge-secondary'),
        ];
        
        // Add immediate feedback columns if enabled
        if ($send_email_to_manager) {
            $immediate_pending = $course->student_submissions - $course->manager_immediate_feedback;
            $row_data[] = html_writer::span($course->manager_immediate_feedback, 'lts-badge lts-badge-success');
            $row_data[] = html_writer::span($immediate_pending, 'lts-badge lts-badge-warning');
        }
        
        // Add 3-month columns
        $post3_pending = $course->student_submissions - $course->manager_post3_feedback;
        $row_data[] = html_writer::span($course->manager_post3_feedback, 'lts-badge lts-badge-success');
        $row_data[] = html_writer::span($post3_pending, 'lts-badge lts-badge-warning');
        
        // Add view button
        $detailurl = new moodle_url('/local/trainingfeedbacksystem/course_feedback_details.php', ['courseid' => $course->id]);
        $viewbtn = html_writer::link($detailurl, 'View', ['class' => 'lts-dashboard-btn lts-dashboard-btn-white lts-btn-sm']);
        $row_data[] = $viewbtn;
        
        $table->data[] = $row_data;
    }
    
    echo html_writer::table($table);
    echo html_writer::end_tag('div');
}

echo $OUTPUT->footer();
