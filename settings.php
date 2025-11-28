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
 * TODO describe file settings
 *
 * @package    local_trainingfeedbacksystem
 * @copyright  2025 Adebare Showemmo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    // Main plugin admin page
    $ADMIN->add('localplugins', new admin_externalpage(
        'local_trainingfeedbacksystem',
        get_string('pluginname', 'local_trainingfeedbacksystem'),
        new moodle_url('/local/trainingfeedbacksystem/index.php'),
        'moodle/site:config'
    ));

    // Settings page for configuration
    $settings = new admin_settingpage('local_trainingfeedbacksystem_settings', get_string('settings', 'local_trainingfeedbacksystem'));

    // Add textarea for notification email list
    $settings->add(new admin_setting_configtextarea(
        'local_trainingfeedbacksystem/emails',
        get_string('notificationemails', 'local_trainingfeedbacksystem'),
        get_string('notificationemails_desc', 'local_trainingfeedbacksystem'),
        '', // default value
        PARAM_TEXT
    ));

    // ===== EMAIL NOTIFICATION TOGGLES =====
    $settings->add(
        new admin_setting_heading(
            'local_trainingfeedbacksystem/email_notification_toggles',
            get_string('email_notification_toggles_heading', 'local_trainingfeedbacksystem'),
            get_string('email_notification_toggles_help', 'local_trainingfeedbacksystem')
        )
    );

    // Toggle: Send email to student
    $settings->add(new admin_setting_configcheckbox(
        'local_trainingfeedbacksystem/send_email_to_student',
        get_string('send_email_to_student', 'local_trainingfeedbacksystem'),
        get_string('send_email_to_student_desc', 'local_trainingfeedbacksystem'),
        1 // default: enabled
    ));

    // Toggle: Send email to line manager
    $settings->add(new admin_setting_configcheckbox(
        'local_trainingfeedbacksystem/send_email_to_manager',
        get_string('send_email_to_manager', 'local_trainingfeedbacksystem'),
        get_string('send_email_to_manager_desc', 'local_trainingfeedbacksystem'),
        1 // default: enabled
    ));

    // Toggle: Send email to admin/L&D
    $settings->add(new admin_setting_configcheckbox(
        'local_trainingfeedbacksystem/send_email_to_admin',
        get_string('send_email_to_admin', 'local_trainingfeedbacksystem'),
        get_string('send_email_to_admin_desc', 'local_trainingfeedbacksystem'),
        1 // default: enabled
    ));

    // ===== STUDENT FORM SUBMISSION EMAILS =====
    $settings->add(
        new admin_setting_heading(
            'local_trainingfeedbacksystem/student_submission_emails',
            get_string('student_submission_emails_heading', 'local_trainingfeedbacksystem'),
            get_string('student_submission_emails_help', 'local_trainingfeedbacksystem')
        )
    );

    // Available placeholders info - displayed once with styled background
    $placeholders_info = '<div style="background-color: #e8f4f8; border-left: 4px solid #0066cc; padding: 15px; margin-bottom: 20px; border-radius: 3px;">
        <h4 style="margin-top: 0;">' . get_string('available_placeholders', 'local_trainingfeedbacksystem') . ':</h4>
        <p style="margin: 10px 0; font-family: monospace;">{student_name} - ' . get_string('placeholder_student_name', 'local_trainingfeedbacksystem') . '</p>
        <p style="margin: 10px 0; font-family: monospace;">{student_email} - ' . get_string('placeholder_student_email', 'local_trainingfeedbacksystem') . '</p>
        <p style="margin: 10px 0; font-family: monospace;">{course_name} - ' . get_string('placeholder_course_name', 'local_trainingfeedbacksystem') . '</p>
        <p style="margin: 10px 0; font-family: monospace;">{manager_name} - ' . get_string('placeholder_manager_name', 'local_trainingfeedbacksystem') . '</p>
        <p style="margin: 10px 0; font-family: monospace;">{manager_email} - ' . get_string('placeholder_manager_email', 'local_trainingfeedbacksystem') . '</p>
        <p style="margin: 10px 0; font-family: monospace;">{submission_link} - ' . get_string('placeholder_submission_link', 'local_trainingfeedbacksystem') . '</p>
        <p style="margin: 10px 0; font-family: monospace;">{submission_date} - ' . get_string('placeholder_submission_date', 'local_trainingfeedbacksystem') . '</p>
        <p style="margin: 10px 0; font-family: monospace;">{support_email} - ' . get_string('placeholder_support_email', 'local_trainingfeedbacksystem') . '</p>
        <hr style="margin: 15px 0; border: none; border-top: 1px solid #0066cc;">
        <p style="margin: 10px 0; font-style: italic; color: #0066cc;"><strong>Manager Email Only:</strong></p>
        <p style="margin: 10px 0; font-family: monospace; background-color: #fff; padding: 8px; border-radius: 3px;">{manager_dashboard_link} - ' . get_string('placeholder_manager_dashboard_link', 'local_trainingfeedbacksystem') . '</p>
        <p style="margin: 10px 0; font-family: monospace; background-color: #fff; padding: 8px; border-radius: 3px;">{manager_response_link} - ' . get_string('placeholder_manager_response_link', 'local_trainingfeedbacksystem') . '</p>
    </div>';

    $settings->add(
        new admin_setting_heading(
            'local_trainingfeedbacksystem/available_placeholders_info',
            '',
            $placeholders_info
        )
    );

    // Student Submission - Email to Admin
    $settings->add(
        new admin_setting_configtext(
            'local_trainingfeedbacksystem/student_submission_admin_subject',
            get_string('student_submission_admin_subject', 'local_trainingfeedbacksystem'),
            '',
            get_string('default_student_submission_admin_subject', 'local_trainingfeedbacksystem'),
            PARAM_TEXT
        )
    );

    $settings->add(
        new admin_setting_confightmleditor(
            'local_trainingfeedbacksystem/student_submission_admin_body',
            get_string('student_submission_admin_body', 'local_trainingfeedbacksystem'),
            '',
            get_string('default_student_submission_admin_body', 'local_trainingfeedbacksystem')
        )
    );

    // Student Submission - Email to Student
    $settings->add(
        new admin_setting_configtext(
            'local_trainingfeedbacksystem/student_submission_student_subject',
            get_string('student_submission_student_subject', 'local_trainingfeedbacksystem'),
            '',
            get_string('default_student_submission_student_subject', 'local_trainingfeedbacksystem'),
            PARAM_TEXT
        )
    );

    $settings->add(
        new admin_setting_confightmleditor(
            'local_trainingfeedbacksystem/student_submission_student_body',
            get_string('student_submission_student_body', 'local_trainingfeedbacksystem'),
            '',
            get_string('default_student_submission_student_body', 'local_trainingfeedbacksystem')
        )
    );

    // Student Submission - Email to Manager
    $settings->add(
        new admin_setting_configtext(
            'local_trainingfeedbacksystem/student_submission_manager_subject',
            get_string('student_submission_manager_subject', 'local_trainingfeedbacksystem'),
            '',
            get_string('default_student_submission_manager_subject', 'local_trainingfeedbacksystem'),
            PARAM_TEXT
        )
    );

    $settings->add(
        new admin_setting_confightmleditor(
            'local_trainingfeedbacksystem/student_submission_manager_body',
            get_string('student_submission_manager_body', 'local_trainingfeedbacksystem'),
            '',
            get_string('default_student_submission_manager_body', 'local_trainingfeedbacksystem')
        )
    );

     $ADMIN->add('localplugins',
        new admin_externalpage(
            'local_trainingfeedbacksystem_reports',
            get_string('reports', 'local_trainingfeedbacksystem'),
            new moodle_url('/local/trainingfeedbacksystem/report.php')
        )
    );

    $ADMIN->add('localplugins',
        new admin_externalpage(
            'local_trainingfeedbacksystem_pending_lmfeedback',
            get_string('pending_lmfeedback_heading', 'local_trainingfeedbacksystem'),
            new moodle_url('/local/trainingfeedbacksystem/pending_lmfeedback.php')
        )
    );

    // ===== MANAGER FEEDBACK SETTINGS =====
    $settings->add(
        new admin_setting_heading(
            'local_trainingfeedbacksystem/manager_feedback_settings',
            get_string('manager_feedback_settings_heading', 'local_trainingfeedbacksystem'),
            get_string('manager_feedback_settings_help', 'local_trainingfeedbacksystem')
        )
    );

    // Toggle: Enable Line Manager Immediate Feedback
    $settings->add(new admin_setting_configcheckbox(
        'local_trainingfeedbacksystem/enable_manager_immediate_feedback',
        get_string('enable_manager_immediate_feedback', 'local_trainingfeedbacksystem'),
        get_string('enable_manager_immediate_feedback_desc', 'local_trainingfeedbacksystem'),
        1 // default: enabled
    ));

    $settings->add(new admin_setting_configtext(
    'local_trainingfeedbacksystem/lmpost_reminder_limit',
    get_string('lmpost_reminder_limit', 'local_trainingfeedbacksystem'),
    get_string('lmpost_reminder_limit_desc', 'local_trainingfeedbacksystem'),
    10, PARAM_INT
    ));

    $settings->add(new admin_setting_configtext(
        'local_trainingfeedbacksystem/lmpost_reminder_every_hours',
        get_string('lmpost_reminder_every_hours', 'local_trainingfeedbacksystem'),
        get_string('lmpost_reminder_every_hours_desc', 'local_trainingfeedbacksystem'),
        6, PARAM_INT
    ));

    // Checkbox: Run reminders immediately
    $settings->add(new admin_setting_configcheckbox(
        'local_trainingfeedbacksystem/lmpost_reminder_run_now',
        get_string('lmpost_reminder_run_now', 'local_trainingfeedbacksystem'),
        get_string('lmpost_reminder_run_now_desc', 'local_trainingfeedbacksystem'),
        0 // default: unchecked
    ));

    // Date: Ignore reminders due before this date
    $settings->add(new admin_setting_configtext(
        'local_trainingfeedbacksystem/lmpost_reminder_ignore_before_date',
        get_string('lmpost_reminder_ignore_before_date', 'local_trainingfeedbacksystem'),
        get_string('lmpost_reminder_ignore_before_date_desc', 'local_trainingfeedbacksystem'),
        '', // default: empty (process all reminders)
        PARAM_TEXT
    ));

    // ===== 3-MONTH POST-FEEDBACK REMINDER EMAIL TEMPLATE =====
    $settings->add(
        new admin_setting_heading(
            'local_trainingfeedbacksystem/lmpost_reminder_email_settings',
            get_string('lmpost_reminder_email_heading', 'local_trainingfeedbacksystem'),
            get_string('lmpost_reminder_email_help', 'local_trainingfeedbacksystem')
        )
    );

    // Placeholder info display
    $placeholders_reminder = '<div style="background-color: #e8f4f8; border-left: 4px solid #0066cc; padding: 15px; margin-bottom: 20px; border-radius: 3px;">
        <h4 style="margin-top: 0;">Available Placeholders:</h4>
        <p style="margin: 10px 0; font-family: monospace;">{manager_name} - ' . get_string('placeholder_manager_name_reminder', 'local_trainingfeedbacksystem') . '</p>
        <p style="margin: 10px 0; font-family: monospace;">{staff_name} - ' . get_string('placeholder_staff_name_reminder', 'local_trainingfeedbacksystem') . '</p>
        <p style="margin: 10px 0; font-family: monospace;">{course_name} - ' . get_string('placeholder_course_name_reminder', 'local_trainingfeedbacksystem') . '</p>
        <p style="margin: 10px 0; font-family: monospace;">{due_date} - ' . get_string('placeholder_due_date_reminder', 'local_trainingfeedbacksystem') . '</p>
        <p style="margin: 10px 0; font-family: monospace;">{form_url} - ' . get_string('placeholder_form_url_reminder', 'local_trainingfeedbacksystem') . '</p>
        <p style="margin: 10px 0; font-family: monospace;">{course_url} - ' . get_string('placeholder_course_url_reminder', 'local_trainingfeedbacksystem') . '</p>
        <p style="margin: 10px 0; font-family: monospace;">{support_email} - ' . get_string('placeholder_support_email_reminder', 'local_trainingfeedbacksystem') . '</p>
    </div>';

    $settings->add(
        new admin_setting_heading(
            'local_trainingfeedbacksystem/lmpost_reminder_placeholders_info',
            '',
            $placeholders_reminder
        )
    );

    // Subject for reminder email
    $settings->add(
        new admin_setting_configtext(
            'local_trainingfeedbacksystem/lmpost_reminder_subject',
            get_string('lmpost_reminder_subject', 'local_trainingfeedbacksystem'),
            get_string('lmpost_reminder_subject_desc', 'local_trainingfeedbacksystem'),
            get_string('default_lmpost_reminder_subject', 'local_trainingfeedbacksystem'),
            PARAM_TEXT
        )
    );

    // Body for reminder email (WYSIWYG)
    $settings->add(
        new admin_setting_confightmleditor(
            'local_trainingfeedbacksystem/lmpost_reminder_body',
            get_string('lmpost_reminder_body', 'local_trainingfeedbacksystem'),
            get_string('lmpost_reminder_body_desc', 'local_trainingfeedbacksystem'),
            get_string('default_lmpost_reminder_body', 'local_trainingfeedbacksystem')
        )
    );

    // ===== RECURRING 3-MONTH REMINDER (Auto-sent by scheduled task) =====
    $settings->add(
        new admin_setting_heading(
            'local_trainingfeedbacksystem/lmpost_recurring_reminder_heading',
            get_string('lmpost_recurring_reminder_heading', 'local_trainingfeedbacksystem'),
            get_string('lmpost_recurring_reminder_desc', 'local_trainingfeedbacksystem')
        )
    );

    // Placeholders info for recurring reminder
    $placeholders_recurring = '<div style="background: #f0f8ff; padding: 15px; border-left: 4px solid #0066cc; margin: 15px 0;">';
    $placeholders_recurring .= '<strong>' . get_string('available_placeholders', 'local_trainingfeedbacksystem') . ':</strong><br>';
    $placeholders_recurring .= '<p style="margin: 10px 0; font-family: monospace;">{manager_name} - ' . get_string('placeholder_manager_name_reminder', 'local_trainingfeedbacksystem') . '</p>';
    $placeholders_recurring .= '<p style="margin: 10px 0; font-family: monospace;">{staff_name} - ' . get_string('placeholder_staff_name_reminder', 'local_trainingfeedbacksystem') . '</p>';
    $placeholders_recurring .= '<p style="margin: 10px 0; font-family: monospace;">{course_name} - ' . get_string('placeholder_course_name_reminder', 'local_trainingfeedbacksystem') . '</p>';
    $placeholders_recurring .= '<p style="margin: 10px 0; font-family: monospace;">{due_date} - ' . get_string('placeholder_due_date_reminder', 'local_trainingfeedbacksystem') . '</p>';
    $placeholders_recurring .= '<p style="margin: 10px 0; font-family: monospace;">{form_url} - ' . get_string('placeholder_form_url_reminder', 'local_trainingfeedbacksystem') . '</p>';
    $placeholders_recurring .= '<p style="margin: 10px 0; font-family: monospace;">{course_url} - ' . get_string('placeholder_course_url_reminder', 'local_trainingfeedbacksystem') . '</p>';
    $placeholders_recurring .= '<p style="margin: 10px 0; font-family: monospace;">{support_email} - ' . get_string('placeholder_support_email_reminder', 'local_trainingfeedbacksystem') . '</p>';
    $placeholders_recurring .= '</div>';

    $settings->add(
        new admin_setting_heading(
            'local_trainingfeedbacksystem/lmpost_recurring_reminder_placeholders_info',
            '',
            $placeholders_recurring
        )
    );

    // Subject for recurring reminder email
    $settings->add(
        new admin_setting_configtext(
            'local_trainingfeedbacksystem/lmpost_recurring_reminder_subject',
            get_string('lmpost_recurring_reminder_subject', 'local_trainingfeedbacksystem'),
            get_string('lmpost_recurring_reminder_subject_desc', 'local_trainingfeedbacksystem'),
            get_string('default_lmpost_recurring_reminder_subject', 'local_trainingfeedbacksystem'),
            PARAM_TEXT
        )
    );

    // Body for recurring reminder email (WYSIWYG)
    $settings->add(
        new admin_setting_confightmleditor(
            'local_trainingfeedbacksystem/lmpost_recurring_reminder_body',
            get_string('lmpost_recurring_reminder_body', 'local_trainingfeedbacksystem'),
            get_string('lmpost_recurring_reminder_body_desc', 'local_trainingfeedbacksystem'),
            get_string('default_lmpost_recurring_reminder_body', 'local_trainingfeedbacksystem')
        )
    );

    // Register the settings page
    $ADMIN->add('localplugins', $settings);
}
