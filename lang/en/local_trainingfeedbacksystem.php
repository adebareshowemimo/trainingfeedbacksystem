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
 * English language pack for Training Feedback System
 *
 * @package    local_trainingfeedbacksystem
 * @category   string
 * @copyright  2025 Adebare Showemmo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

// Plugin name and settings
$string['pluginname'] = 'Training Feedback System';
$string['settings'] = 'Settings';
$string['notificationemails'] = 'Notification Emails';
$string['notificationemails_desc'] = 'Enter email addresses to be notified when feedback is submitted (comma-separated).';

// ===== CONFIGURABLE EMAIL TEMPLATES =====
$string['student_submission_emails_heading'] = 'Student Form Submission Emails';
$string['student_submission_emails_help'] = 'Configure the email templates that are sent when a student submits their feedback form. Customize the subject and body for emails sent to admin, student, and manager.';

// Email notification toggles
$string['email_notification_toggles_heading'] = 'Email Notification Settings';
$string['email_notification_toggles_help'] = 'Use these toggles to control which groups receive email notifications when feedback is submitted.';
$string['send_email_to_student'] = 'Send email to student';
$string['send_email_to_student_desc'] = 'When enabled, a confirmation email will be sent to the student when they submit feedback.';
$string['send_email_to_manager'] = 'Send email to line manager';
$string['send_email_to_manager_desc'] = 'When enabled, a notification email will be sent to the line manager when a student submits feedback.';
$string['send_email_to_admin'] = 'Send email to admin/L&D';
$string['send_email_to_admin_desc'] = 'When enabled, notification emails will be sent to the configured admin/L&D email addresses when feedback is submitted.';

// Available placeholders
$string['available_placeholders'] = 'Available Placeholders';
$string['placeholder_student_name'] = 'Student full name';
$string['placeholder_student_email'] = 'Student email address';
$string['placeholder_course_name'] = 'Course name';
$string['placeholder_manager_name'] = 'Manager/Line manager full name';
$string['placeholder_manager_email'] = 'Manager email address';
$string['placeholder_submission_link'] = 'Link to view the submission';
$string['placeholder_submission_date'] = 'Submission date and time';
$string['placeholder_support_email'] = 'Support email address';
$string['placeholder_manager_dashboard_link'] = 'Link to Line Manager Dashboard for Immediate Feedback (only works in manager email)';
$string['placeholder_manager_response_link'] = 'Link for Line Manager to Respond to Student Submission (only works in manager email)';

// Admin email settings
$string['student_submission_admin_subject'] = 'Admin email subject';
$string['student_submission_admin_body'] = 'Admin email body (HTML supported)';
$string['default_student_submission_admin_subject'] = 'New student feedback submitted for {course_name}';
$string['default_student_submission_admin_body'] = '<p>Hello,</p>
<p>{student_name} has submitted feedback for {course_name}.</p>
<p><a href="{submission_link}">View submission</a></p>
<p>Submitted on: {submission_date}</p>';

// Student email settings
$string['student_submission_student_subject'] = 'Student email subject';
$string['student_submission_student_body'] = 'Student email body (HTML supported)';
$string['default_student_submission_student_subject'] = 'Thank you for submitting your feedback';
$string['default_student_submission_student_body'] = '<p>Hello {student_name},</p>
<p>Thank you for submitting your feedback for {course_name}.</p>
<p>Your submission has been received on {submission_date}.</p>
<p>If you have any questions, please contact us at {support_email}.</p>';

// Manager email settings
$string['student_submission_manager_subject'] = 'Manager email subject';
$string['student_submission_manager_body'] = 'Manager email body (HTML supported)';
$string['default_student_submission_manager_subject'] = 'Action required: Post-training evaluation for {student_name}';
$string['default_student_submission_manager_body'] = '<p>Hello {manager_name},</p>
<p>{student_name} has completed the post-training feedback for {course_name}.</p>
<p>Please review and complete the manager evaluation by clicking the link below:</p>
<p><a href="{submission_link}">Complete evaluation</a></p>
<p>Thank you.</p>';

// Manager Feedback Settings
$string['manager_feedback_settings_heading'] = 'Manager Feedback Configuration';
$string['manager_feedback_settings_help'] = 'Configure settings for line manager feedback features including immediate feedback functionality.';
$string['enable_manager_immediate_feedback'] = 'Enable Line Manager Immediate Feedback';
$string['enable_manager_immediate_feedback_desc'] = 'When enabled, line managers are asked to provide immediate feedback after student submission. When disabled, the Immediate Feedback column will not appear in reports.';

// Events
$string['eventfeedbacksubmitted'] = 'Feedback submitted';
$string['event_studentfb_submitted'] = 'Student feedback submitted';
$string['event_managerfb_submitted'] = 'Manager feedback submitted';

// Reports
$string['reports'] = 'Training Feedback Reports';
$string['report_heading'] = 'Training Feedback Reports';

// Filters
$string['filter_manager'] = 'Manager (email or ID)';
$string['filter_user'] = 'User (email or ID)';
$string['filter_dfrom'] = 'From date';
$string['filter_dto'] = 'To date';
$string['filter_q'] = 'Search text (in answers)';
$string['filter_apply'] = 'Apply filters';
$string['filter_reset'] = 'Reset';
$string['filter_coursesearch'] = 'Course';
$string['filter_coursesearch_help'] = 'Type to search by course name. Select a course from the dropdown. The Course ID will auto-fill.';
$string['filters'] = 'Filters';
$string['filter'] = 'Filter';
$string['filter_course'] = 'Course ID';
$string['filter_course_help'] = 'Enter the course ID to filter by course.';


// Table columns
$string['col_id'] = 'ID';
$string['col_user'] = 'User';
$string['col_manager'] = 'Manager';
$string['col_course'] = 'Course';
$string['col_timecreated'] = 'Submitted';
$string['col_actions'] = 'Actions';
$string['col_managerdue'] = 'Manager feedback due';
$string['col_managerstatus'] = 'Manager feedback status';
$string['col_immediate_status'] = 'Line Manager Immediate Feedback';
$string['col_post3_status'] = '3 Months Feedback Line Manager';
$string['col_student_submitted_at'] = 'Employee submitted on';
$string['col_post3_due_at'] = '3-month due on';
$string['col_status'] = 'Status';
$string['col_action'] = 'Action';

// Status values
$string['status_done'] = 'Done';
$string['status_notyetdue'] = 'Not yet due';
$string['status_overdue'] = 'Overdue';
$string['submitted'] = 'Submitted';
$string['notdueyet'] = 'Not due yet';
$string['due'] = 'Due';

// Employee submission block
$string['student_submission_header'] = 'Employee\'s Submitted Feedback';
$string['student_q1'] = 'Employee response to Question 1';
$string['student_q2'] = 'Employee response to Question 2';
$string['student_q3'] = 'Employee response to Question 3';
$string['student_q4'] = 'Employee response to Question 4';
$string['student_q5'] = 'Employee response to Question 5';
$string['employee_q_label'] = 'Employee response to Question {$a}';
$string['no_employee_submission'] = 'No employee submission was found for this course.';
$string['notprovided'] = 'Not provided';

// Manager field labels
$string['mgr_resp_q3'] = 'Line Manager\'s Response to Question 3';
$string['mgr_resp_q4'] = 'Line Manager\'s Response to Question 4';
$string['mgr_resp_q5'] = 'Line Manager\'s Response to Question 5';
$string['mgr_additional_comments'] = 'Additional comments or feedback by Line Manager';

// Manager feedback
$string['managerfeedbacktitle'] = 'Line Manager Feedback';
$string['submitfeedback'] = 'Submit feedback';
$string['atleastoneanswer'] = 'Please provide at least one response to the questions.';
$string['availablefrom'] = 'Form available from: {$a}';
$string['managerfb_not_due_until'] = 'This feedback form will be available on {$a}.';
$string['managerfb_already_submitted'] = 'You have already submitted feedback for this staff member and course.';
$string['managerfb_thanks'] = 'Thanks! Your feedback has been recorded.';
$string['notmappedmanager'] = 'You are not the mapped line manager for this employee.';

// Buttons and navigation
$string['view_fullreport'] = 'View complete report';
$string['view_paginated'] = 'Back to paginated view';
$string['next'] = 'Next';
$string['previous'] = 'Previous';
$string['cancel'] = 'Cancel';

// Dashboard
$string['lm_dashboard_title'] = 'Line Manager Dashboard';
$string['lm_section_immediate'] = 'Immediate Feedback (pending)';
$string['lm_section_post3_due'] = '3-Month Reviews (Due)';
$string['lm_section_post3_upcoming'] = '3-Month Reviews (Upcoming)';
$string['lm_none_immediate'] = 'No pending immediate feedback.';
$string['lm_none_post3_due'] = 'No 3-month reviews are currently due.';
$string['lm_none_post3_upcoming'] = 'No upcoming 3-month reviews.';

// Dashboard actions
$string['lm_action_fill_immediate'] = 'View';
$string['lm_action_fill_post3'] = 'View';

// 3-month post training evaluation
$string['lmpost_title'] = 'Line Manager\'s Three (3) Post Training Evaluation';
$string['lmpost_not_due_until'] = 'This review is not due until {$a}.';
$string['lmpost_thanks'] = 'Thanks! Your 3-month review has been recorded.';
$string['lmpost_already_submitted'] = 'A 3-month review has already been submitted for this feedback.';

// 3-month evaluation questions
$string['lmpost_q1'] = 'Relevance of the training to employee\'s role';
$string['lmpost_q2'] = 'Quality of employee\'s engagement with the training';
$string['lmpost_q3'] = 'Employee\'s ability to apply what they learned to their role';
$string['lmpost_q4'] = 'What did the employee do well after the training? Please provide specific feedback on the following areas:';
$string['lmpost_q4_item'] = 'Area';
$string['lmpost_q5'] = 'How has the employee applied what they learned to their work? Please provide specific feedback on the following areas:';
$string['lmpost_q5_item'] = 'Application area';
$string['lmpost_q6'] = 'How has the employee applied what they learned to their work?';
$string['lmpost_q7'] = 'What impact has the employee\'s learning had on their performance or the department?';
$string['lmpost_q8'] = 'Do you have any suggestions for future learning activities for the employee?';

// Student feedback submission
$string['studentfb_submission_title'] = 'Learner Feedback Submission';
$string['studentfb_course'] = 'Course';
$string['studentfb_student'] = 'Student';
$string['studentfb_manager'] = 'Line Manager';
$string['studentfb_submitted'] = 'Submitted';
$string['studentfb_updated'] = 'Last Updated';
$string['studentfb_none'] = 'None';
$string['studentfb_back'] = 'Back';

// Student feedback questions
$string['studentfb_q1'] = 'What did you learn?';
$string['studentfb_q2'] = 'Why is it important or valuable to you?';
$string['studentfb_q3'] = 'How will you apply this learning in your work?';
$string['studentfb_q4'] = 'What specific actions will you take to apply this learning?';
$string['studentfb_q5'] = 'What support do you need to apply this learning effectively?';
$string['studentfb_q6'] = 'Was there anything that could have been done to make the learning experience better?';
$string['studentfb_q6b'] = 'If yes, what could have been improved?';
$string['studentfb_q7'] = 'What other topics or skills would you like to learn in the future?';
$string['studentfb_q8'] = 'Additional comments or feedback:';

// Message providers
$string['messageprovider:studentfb_submitted'] = 'Notifications when a student submits feedback';
$string['messageprovider:managerfb_submitted'] = 'Notifications when a manager submits feedback';
$string['messageprovider:manager_due_reminder'] = 'Reminders for manager post-training evaluations';

$string['task_send_studentfb_notifications'] = 'Send student feedback notifications';

$string['viewsubmission'] = 'View submission';
$string['manager_eval_linkname'] = 'Immediate post‑programme evaluation';

// Student ack
$string['mail_student_thanks_subject'] = 'Thank you for completing the feedback form';
$string['mail_student_thanks_body_text'] =
"Hi {$a->fullname},

Thanks for completing the Post‑Training Feedback for \"{$a->coursename}\".
You can review your submission here: {$a->viewurl}

Regards,
L&D Team";
$string['mail_student_thanks_body_html'] =
"<p>Hi {$a->fullname},</p>
<p>Thanks for completing the Post‑Training Feedback for <strong>{$a->coursename}</strong>.</p>
<p>You can review your submission here: <a href=\"{$a->viewurl}\">View submission</a></p>
<p>Regards,<br>L&amp;D Team</p>";

// Manager prompt
$string['mail_manager_prompt_subject'] = 'Action required: Complete immediate post‑programme evaluation';
$string['mail_manager_prompt_body_text'] =
"Dear {$a->managername},

Your direct report, {$a->studentname}, has submitted Post‑Training Feedback for \"{$a->coursename}\".

Please complete the immediate post‑programme evaluation:
{$a->evalurl}

Manager dashboard:
{$a->dashboard}

Regards,
L&D Team";
$string['mail_manager_prompt_body_html'] =
"<p>Dear {$a->managername},</p>
<p>Your direct report, <strong>{$a->studentname}</strong>, has submitted Post‑Training Feedback for <strong>{$a->coursename}</strong>.</p>
<p><a href=\"{$a->evalurl}\"><strong>Complete immediate post‑programme evaluation</strong></a></p>
<p><a href=\"{$a->dashboard}\">Open Manager dashboard</a></p>
<p>Regards,<br>L&amp;D Team</p>";

// L&D distro
$string['mail_ld_subject'] = 'New student feedback submitted';
$string['mail_ld_body_text'] =
"A new Post‑Training Feedback has been submitted.

Course: {$a->coursename}
Student: {$a->studentname}
Manager: {$a->managername}

View submission:
{$a->viewurl}";
$string['mail_ld_body_html'] =
"<p>A new Post‑Training Feedback has been submitted.</p>
<ul>
  <li><strong>Course:</strong> {$a->coursename}</li>
  <li><strong>Student:</strong> {$a->studentname}</li>
  <li><strong>Manager:</strong> {$a->managername}</li>
</ul>
<p><a href=\"{$a->viewurl}\">View student submission</a></p>";

$string['event_student_feedback_submitted'] = 'Student feedback submitted';
$string['task_send_feedback_emails'] = 'Send training feedback emails';

$string['mail_student_subject'] = 'Thanks for completing your feedback: {$a}';
$string['mail_student_body'] = '<p>Thank you for completing the post-program feedback form.</p><p>Your response has been recorded successfully.</p>';

$string['mail_manager_subject'] = 'Action needed: Post-training evaluation for {$a->student} ({$a->course})';
$string['mail_manager_body'] = '<p>Hello,</p>
<p>{$a->student} has completed the post-training feedback for <strong>{$a->course}</strong>.</p>
<p>Please complete the manager immediate post-program evaluation here: <a href="{$a->formurl}">Open evaluation</a></p>
<p>You can also open your manager dashboard: <a href="{$a->dashboard}">Manager dashboard</a></p>
<p>Thank you.</p>';

$string['mail_ld_subject'] = 'New learner feedback submitted: {$a}';
$string['mail_ld_body'] = '<p>A new student feedback has been submitted for <strong>{$a->course}</strong> by {$a->student}.</p>
<p>View submission: <a href="{$a->link}">Open submission</a></p>';
$string['event_manager_feedback_submitted'] = 'Manager feedback submitted';
$string['task_send_manager_feedback_emails'] = 'Send emails for manager feedback submission';

$string['mail_manager_done_subject_staff'] = 'Your manager completed feedback for: {$a}';
$string['mail_manager_done_subject_manager'] = 'Thanks — you submitted manager feedback for: {$a}';
$string['mail_manager_done_subject_ld'] = 'Manager feedback completed for: {$a}';

$string['mail_manager_done_body_staff'] =
'Hello {$a->staff},

Your line manager ({$a->manager}) has completed your post‑programme evaluation for "{$a->course}".

You can continue your learning journey here: {$a->courseurl}

Thank you.';

$string['mail_manager_done_body_manager'] =
'Hello {$a->manager},

Thank you for completing the post‑programme evaluation for {$a->staff} in "{$a->course}".

Course page: {$a->courseurl}

Best regards.';

$string['mail_manager_done_body_ld'] =
'Hello L&D,

The line manager ({$a->manager}) has completed the post‑programme evaluation for {$a->staff} in "{$a->course}".

Course: {$a->course}
Course page: {$a->courseurl}
Manager dashboard: {$a->managerdashboard}
View learner submission: {$a->viewstudentform}

Regards.';

$string['event_lm_post_submitted'] = '3-month post-programme review submitted';
$string['task_send_lmpost_emails'] = 'Send emails for 3-month post-programme review';
$string['task_send_pending_lm_reminder'] = 'Send bulk pending line manager reminders';

$string['mail_lmpost_subject_staff']   = 'Your 3-month review for: {$a} is completed';
$string['mail_lmpost_subject_manager'] = 'Thank you for submitting the 3-month review for: {$a}';
$string['mail_lmpost_subject_ld']      = '3-month review completed for: {$a}';

$string['mail_lmpost_body_staff'] =
'Hello {$a->staff},

Your line manager ({$a->manager}) has completed your 3-month post-programme review for "{$a->course}".
You can view the course here: {$a->courseurl}

Thank you.';

$string['mail_lmpost_body_manager'] =
'Hello {$a->manager},

Thank you for completing the 3-month post-programme review for {$a->staff} in "{$a->course}".
Course page: {$a->courseurl}

Best regards.';

$string['mail_lmpost_body_ld'] =
'Hello L&D,

The line manager ({$a->manager}) has completed the 3-month post-programme review for {$a->staff} in "{$a->course}".
Course: {$a->course}
Course page: {$a->courseurl}
Manager dashboard: {$a->managerdashboard}

Regards.';

$string['task_lmpost_due_reminder'] = 'Daily reminder: 3-month post-programme reviews due';

$string['mail_lmpost_reminder_subject_manager'] = 'Reminder: 3-month review due for {$a}';
$string['mail_lmpost_reminder_body_manager'] =
'Hello {$a->manager},

This is a reminder to complete the 3-month post-programme review for {$a->staff} on "{$a->course}".

Due date: {$a->due}
Complete it here: {$a->formurl}

Course page: {$a->courseurl}

Thank you.';
$string['lmpost_reminder_limit'] = 'Max reminders per run';
$string['lmpost_reminder_limit_desc'] = 'Maximum number of manager reminder emails to send each run (default 10).';

$string['lmpost_reminder_every_hours'] = 'Minimum hours between runs';
$string['lmpost_reminder_every_hours_desc'] = 'Throttle the reminder task so it only actually sends once per this many hours (default 6) even if scheduled more frequently.';

$string['lmpost_reminder_run_now'] = 'Run reminder task now';
$string['lmpost_reminder_run_now_desc'] = 'Check this box to run the 3-month reminder task immediately on next page save. Uncheck after saving to prevent it from running again.';

$string['lmpost_reminder_ignore_before_date'] = 'Ignore reminders due before date';
$string['lmpost_reminder_ignore_before_date_desc'] = 'Leave empty to send reminders for all pending reviews. Enter a date (YYYY-MM-DD) to ignore any reminders with a due date earlier than this date. For example: 2025-01-01 will only send reminders for reviews due on or after January 1, 2025.';

// Line Manager Post-Feedback Reminder Email Template Settings
$string['lmpost_reminder_email_heading'] = '3-Month Post-Feedback Reminder Email Template';
$string['lmpost_reminder_email_help'] = 'Customize the email reminder sent to line managers when the 3-month post-feedback review is due. Use the available placeholders to personalize the message.';

$string['lmpost_reminder_subject'] = 'Reminder email subject';
$string['lmpost_reminder_subject_desc'] = 'Subject line for the 3-month review reminder email';
$string['default_lmpost_reminder_subject'] = 'Reminder: 3-month post-training review due for {staff_name}';

$string['lmpost_reminder_body'] = 'Reminder email body (HTML supported)';
$string['lmpost_reminder_body_desc'] = 'Body content for the 3-month review reminder email';
$string['default_lmpost_reminder_body'] = '<p>Hello {manager_name},</p>
<p>This is a reminder that the 3-month post-training review is due for <strong>{staff_name}</strong> on the course <strong>{course_name}</strong>.</p>
<p><strong>Due Date:</strong> {due_date}</p>
<p><strong>Action Required:</strong> Please complete the review by clicking the link below:</p>
<p><a href="{form_url}" class="btn btn-primary">Complete Review</a></p>
<p><strong>Course Details:</strong></p>
<ul>
  <li>Course: {course_name}</li>
  <li>Course page: {course_url}</li>
</ul>
<p>If you have any questions, please contact: {support_email}</p>
<p>Thank you.</p>';

// Placeholder for LM Post Reminder
$string['placeholder_manager_name_reminder'] = 'Line manager full name';
$string['placeholder_staff_name_reminder'] = 'Staff member full name';
$string['placeholder_course_name_reminder'] = 'Course name';
$string['placeholder_due_date_reminder'] = 'Due date for the review';
$string['placeholder_form_url_reminder'] = 'Link to complete the 3-month review form';
$string['placeholder_course_url_reminder'] = 'Link to the course page';
$string['placeholder_support_email_reminder'] = 'Support email address for inquiries';

// Recurring 3-Month Reminder Template (Auto-sent by scheduled task)
$string['lmpost_recurring_reminder_heading'] = 'Recurring 3-Month Post-Training Review Reminder';
$string['lmpost_recurring_reminder_desc'] = 'Configure the automatic recurring reminder email sent by the scheduled task to line managers for pending 3-month post-training reviews. This is different from the bulk action template.';

$string['lmpost_recurring_reminder_subject'] = 'Recurring reminder email subject';
$string['lmpost_recurring_reminder_subject_desc'] = 'Subject line for the recurring 3-month review reminder email (sent automatically by scheduled task)';
$string['default_lmpost_recurring_reminder_subject'] = 'Action Required: 3-month post-training review pending for {staff_name}';

$string['lmpost_recurring_reminder_body'] = 'Recurring reminder email body (HTML supported)';
$string['lmpost_recurring_reminder_body_desc'] = 'Body content for the recurring 3-month review reminder email (sent automatically by scheduled task)';
$string['default_lmpost_recurring_reminder_body'] = '<p>Dear {manager_name},</p>
<p>A reminder: The 3-month post-training review for <strong>{staff_name}</strong> on course <strong>{course_name}</strong> is now overdue.</p>
<p><strong>Review Status:</strong> Pending since {due_date}</p>
<p>Please complete this important review at your earliest convenience by clicking below:</p>
<p><a href="{form_url}" style="display: inline-block; padding: 10px 20px; background-color: #d9534f; color: white; text-decoration: none; border-radius: 4px;">Complete Review Now</a></p>
<p><strong>Course Information:</strong></p>
<ul>
  <li>Course: {course_name}</li>
  <li><a href="{course_url}">View Course</a></li>
</ul>
<p>If you have questions or need assistance, contact: <a href="mailto:{support_email}">{support_email}</a></p>
<p>Thank you.</p>';

// Pending Line Manager Feedback Page
$string['pending_lmfeedback_heading'] = 'Pending Line Manager Feedback - 3 Month Review';
$string['pending_lmfeedback_desc'] = 'Send reminder emails to line managers for pending 3-month post-training feedback reviews. Select multiple pending feedbacks and send emails in bulk.';
$string['pending_lmfeedback_filter_course'] = 'Course';
$string['pending_lmfeedback_filter_manager'] = 'Manager (email or ID)';
$string['pending_lmfeedback_filter_user'] = 'User (email or ID)';
$string['pending_lmfeedback_filter_from'] = 'From Date';
$string['pending_lmfeedback_filter_to'] = 'To Date';
$string['pending_lmfeedback_col_id'] = 'ID';
$string['pending_lmfeedback_col_user'] = 'User';
$string['pending_lmfeedback_col_manager'] = 'Manager';
$string['pending_lmfeedback_col_course'] = 'Course';
$string['pending_lmfeedback_col_submitted'] = 'Submitted Date';
$string['pending_lmfeedback_col_due_date'] = '3-Month Due Date';
$string['pending_lmfeedback_col_select'] = 'Select';
$string['pending_lmfeedback_no_records'] = 'No pending line manager feedbacks found.';
$string['pending_lmfeedback_send_selected'] = 'Send Emails to Selected';
$string['pending_lmfeedback_send_success'] = '{$a} reminder email(s) queued successfully for sending.';
$string['pending_lmfeedback_no_selected'] = 'Please select at least one pending feedback to send emails.';

