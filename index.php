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
 * Admin Dashboard - Main entry point for Training Feedback System
 *
 * @package    local_trainingfeedbacksystem
 * @copyright  2025 Adebare Showemmo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require('../../config.php');
require_login();

$context = context_system::instance();

// Check if user is admin at system level - MUST be before any output
$is_admin = has_capability('moodle/site:config', $context);

// If not an admin, redirect to manager dashboard (before any output)
if (!$is_admin) {
    redirect(new moodle_url('/local/trainingfeedbacksystem/manager_dashboard.php'));
}

require_capability('moodle/site:config', $context); // Restrict to admins

$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/trainingfeedbacksystem/index.php'));
$PAGE->set_pagelayout('standard');
$PAGE->set_title('Training Feedback System - Admin Dashboard');
$PAGE->set_heading('Training Feedback System - Admin Dashboard');

// Add breadcrumb navigation
$PAGE->navbar->add('Training Feedback System', new moodle_url('/local/trainingfeedbacksystem/index.php'));

// Include custom stylesheet
$PAGE->requires->css(new moodle_url('/local/trainingfeedbacksystem/style.css'));

global $DB;

// Get statistics
$total_submissions = $DB->count_records('tf_studentfb');
$total_manager_feedback = $DB->count_records('tf_managerfb');
$total_post_3month = $DB->count_records('tf_lm_post');
$total_staff_mappings = $DB->count_records('tf_staffmanagers');

// Get recent submissions
$recent_submissions = $DB->get_records_sql(
    "SELECT s.id, s.userid, u.firstname, u.lastname, c.fullname as coursename, s.timecreated
     FROM {tf_studentfb} s
     JOIN {user} u ON u.id = s.userid
     JOIN {course} c ON c.id = s.courseid
     ORDER BY s.timecreated DESC
     LIMIT 5"
);

echo $OUTPUT->header();

// Main dashboard grid
echo html_writer::start_tag('div', ['class' => 'lts-admin-dashboard']);

// Header section
echo html_writer::start_tag('div', ['class' => 'lts-admin-header']);
echo html_writer::tag('h2', '📊 System Overview');
echo html_writer::tag('p', 'Manage and monitor all training feedback activities', ['class' => 'lts-admin-subtitle']);
echo html_writer::end_tag('div');

// Statistics Cards Row
echo html_writer::start_tag('div', ['class' => 'lts-dashboard-cards']);

// Card 1: Total Submissions
echo html_writer::start_tag('div', ['class' => 'lts-admin-stat-card']);
echo html_writer::start_tag('div', ['class' => 'lts-stat-icon']);
echo '📝';
echo html_writer::end_tag('div');
echo html_writer::tag('h3', 'Learner Feedback', ['class' => 'lts-stat-title']);
echo html_writer::tag('div', $total_submissions, ['class' => 'lts-stat-count']);
echo html_writer::tag('p', 'Total submissions', ['class' => 'lts-stat-subtitle']);
echo html_writer::end_tag('div');

// Card 2: Manager Feedback
echo html_writer::start_tag('div', ['class' => 'lts-admin-stat-card']);
echo html_writer::start_tag('div', ['class' => 'lts-stat-icon']);
echo '👤';
echo html_writer::end_tag('div');
echo html_writer::tag('h3', 'Manager Feedback', ['class' => 'lts-stat-title']);
echo html_writer::tag('div', $total_manager_feedback, ['class' => 'lts-stat-count']);
echo html_writer::tag('p', 'Immediate feedback completed', ['class' => 'lts-stat-subtitle']);
echo html_writer::end_tag('div');

// Card 3: 3-Month Reviews
echo html_writer::start_tag('div', ['class' => 'lts-admin-stat-card']);
echo html_writer::start_tag('div', ['class' => 'lts-stat-icon']);
echo '⏰';
echo html_writer::end_tag('div');
echo html_writer::tag('h3', '3-Month Reviews', ['class' => 'lts-stat-title']);
echo html_writer::tag('div', $total_post_3month, ['class' => 'lts-stat-count']);
echo html_writer::tag('p', 'Post-training reviews', ['class' => 'lts-stat-subtitle']);
echo html_writer::end_tag('div');

// Card 4: Staff Mappings
echo html_writer::start_tag('div', ['class' => 'lts-admin-stat-card']);
echo html_writer::start_tag('div', ['class' => 'lts-stat-icon']);
echo '👥';
echo html_writer::end_tag('div');
echo html_writer::tag('h3', 'Staff Mappings', ['class' => 'lts-stat-title']);
echo html_writer::tag('div', $total_staff_mappings, ['class' => 'lts-stat-count']);
echo html_writer::tag('p', 'Manager-Staff relationships', ['class' => 'lts-stat-subtitle']);
echo html_writer::end_tag('div');

echo html_writer::end_tag('div'); // Close stats cards

// Admin Actions Grid
echo html_writer::tag('h3', '⚙️ Configuration & Management', ['class' => 'lts-section-title']);

echo html_writer::start_tag('div', ['class' => 'lts-admin-actions-grid']);

// Settings
echo html_writer::start_tag('div', ['class' => 'lts-admin-action-card']);
echo html_writer::tag('div', '⚙️', ['class' => 'lts-action-icon']);
echo html_writer::tag('h4', 'System Settings', ['class' => 'lts-action-title']);
echo html_writer::tag('p', 'Configure email notifications, templates, and system preferences', ['class' => 'lts-action-desc']);
echo html_writer::link(
    new moodle_url('/admin/settings.php', ['section' => 'local_trainingfeedbacksystem_settings']),
    'Go to Settings →',
    ['class' => 'lts-action-link']
);
echo html_writer::end_tag('div');

// Map Manager
echo html_writer::start_tag('div', ['class' => 'lts-admin-action-card']);
echo html_writer::tag('div', '🔗', ['class' => 'lts-action-icon']);
echo html_writer::tag('h4', 'Map Staff to Managers', ['class' => 'lts-action-title']);
echo html_writer::tag('p', 'Create and manage staff-to-manager relationships', ['class' => 'lts-action-desc']);
echo html_writer::link(
    new moodle_url('/local/trainingfeedbacksystem/mapmanager.php'),
    'Manage Mappings →',
    ['class' => 'lts-action-link']
);
echo html_writer::end_tag('div');

// View Reports
echo html_writer::start_tag('div', ['class' => 'lts-admin-action-card']);
echo html_writer::tag('div', '📊', ['class' => 'lts-action-icon']);
echo html_writer::tag('h4', 'View Reports', ['class' => 'lts-action-title']);
echo html_writer::tag('p', 'Generate and view detailed feedback reports', ['class' => 'lts-action-desc']);
echo html_writer::link(
    new moodle_url('/local/trainingfeedbacksystem/report.php'),
    'View Reports →',
    ['class' => 'lts-action-link']
);
echo html_writer::end_tag('div');

// Pending LM Feedback
echo html_writer::start_tag('div', ['class' => 'lts-admin-action-card']);
echo html_writer::tag('div', '⏳', ['class' => 'lts-action-icon']);
echo html_writer::tag('h4', 'Pending Reviews', ['class' => 'lts-action-title']);
echo html_writer::tag('p', 'Send bulk reminders for pending line manager feedback', ['class' => 'lts-action-desc']);
echo html_writer::link(
    new moodle_url('/local/trainingfeedbacksystem/pending_lmfeedback.php'),
    'Manage Pending →',
    ['class' => 'lts-action-link']
);
echo html_writer::end_tag('div');

// Courses with Feedback
echo html_writer::start_tag('div', ['class' => 'lts-admin-action-card']);
echo html_writer::tag('div', '📚', ['class' => 'lts-action-icon']);
echo html_writer::tag('h4', 'Courses with Feedback', ['class' => 'lts-action-title']);
echo html_writer::tag('p', 'View feedback statistics across all courses', ['class' => 'lts-action-desc']);
echo html_writer::link(
    new moodle_url('/local/trainingfeedbacksystem/courses_with_feedback.php'),
    'View Courses →',
    ['class' => 'lts-action-link']
);
echo html_writer::end_tag('div');

// Documentation
echo html_writer::start_tag('div', ['class' => 'lts-admin-action-card']);
echo html_writer::tag('div', '📤', ['class' => 'lts-action-icon']);
echo html_writer::tag('h4', 'Data Upload', ['class' => 'lts-action-title']);
echo html_writer::tag('p', 'Import learner feedback data from CSV files', ['class' => 'lts-action-desc']);
echo html_writer::link(
    new moodle_url('/local/trainingfeedbacksystem/upload_csv.php'),
    'Upload CSV →',
    ['class' => 'lts-action-link']
);
echo html_writer::end_tag('div');

echo html_writer::end_tag('div'); // Close admin actions grid

// Recent Activity
echo html_writer::tag('h3', '📋 Recent Activity', ['class' => 'lts-section-title']);

if (empty($recent_submissions)) {
    echo html_writer::start_tag('div', ['class' => 'lts-empty-state']);
    echo html_writer::tag('div', '📭', ['class' => 'lts-empty-state-icon']);
    echo html_writer::tag('p', 'No recent submissions yet', ['class' => 'lts-empty-state-text']);
    echo html_writer::end_tag('div');
} else {
    echo html_writer::start_tag('div', ['class' => 'lts-recent-activity']);
    
    foreach ($recent_submissions as $submission) {
        $user_link = html_writer::link(
            new moodle_url('/user/profile.php', ['id' => $submission->userid]),
            s($submission->firstname . ' ' . $submission->lastname)
        );
        
        echo html_writer::start_tag('div', ['class' => 'lts-activity-item']);
        echo html_writer::start_tag('div', ['class' => 'lts-activity-icon']);
        echo '📝';
        echo html_writer::end_tag('div');
        echo html_writer::start_tag('div', ['class' => 'lts-activity-content']);
        echo html_writer::tag('p', $user_link . ' submitted feedback for ' . s($submission->coursename), ['class' => 'lts-activity-text']);
        echo html_writer::tag('span', userdate($submission->timecreated, '%d %b %Y, %H:%M'), ['class' => 'lts-activity-time']);
        echo html_writer::end_tag('div');
        echo html_writer::end_tag('div');
    }
    
    echo html_writer::end_tag('div');
}

echo html_writer::end_tag('div'); // Close admin dashboard

echo $OUTPUT->footer();
