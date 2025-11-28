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
 * Immediate Feedback Page - Pending feedback from staff
 *
 * @package    local_trainingfeedbacksystem
 * @copyright  2025 Adebare Showemmo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require('../../config.php');

require_login();

$context = context_system::instance();
$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/trainingfeedbacksystem/immediate_feedback.php'));
$PAGE->set_pagelayout('standard');
$PAGE->set_title('Immediate Feedback');
$PAGE->set_heading(get_string('lm_section_immediate', 'local_trainingfeedbacksystem'));

// Include custom stylesheet
$PAGE->requires->css(new moodle_url('/local/trainingfeedbacksystem/style.css'));

// Add breadcrumb navigation
$PAGE->navbar->add(get_string('lm_dashboard_title', 'local_trainingfeedbacksystem'), new moodle_url('/local/trainingfeedbacksystem/manager_dashboard.php'));
$PAGE->navbar->add(get_string('lm_section_immediate', 'local_trainingfeedbacksystem'), $PAGE->url);

require_once($CFG->libdir . '/tablelib.php');
require_once(__DIR__ . '/locallib.php');

global $DB, $USER;
$managerid = $USER->id;

// Check if manager feedback is enabled
$send_email_to_manage = (int)get_config('local_trainingfeedbacksystem', 'send_email_to_manager');
if (!$send_email_to_manage) {
    redirect(new moodle_url('/local/trainingfeedbacksystem/manager_dashboard.php'));
}

// Fetch immediate feedback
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

// Render
echo $OUTPUT->header();

if (empty($immediate)) {
    echo html_writer::start_tag('div', ['class' => 'lts-empty-state']);
    echo html_writer::tag('div', '📋', ['class' => 'lts-empty-state-icon']);
    echo html_writer::tag('p', get_string('lm_none_immediate', 'local_trainingfeedbacksystem'), ['class' => 'lts-empty-state-text']);
    echo html_writer::end_tag('div');
} else {
    echo html_writer::start_tag('div', ['class' => 'lts-managed-staff-table']);
    $table = new html_table();
    $table->head = [
        get_string('col_user', 'local_trainingfeedbacksystem'),
        get_string('col_course', 'local_trainingfeedbacksystem'),
        get_string('col_student_submitted_at', 'local_trainingfeedbacksystem'),
        get_string('col_action', 'local_trainingfeedbacksystem'),
    ];
    foreach ($immediate as $row) {
        $stafflink  = html_writer::link(new moodle_url('/user/profile.php', ['id' => $row->staffid]), s($row->staffname));
        $courselink = html_writer::link(new moodle_url('/course/view.php', ['id' => $row->courseid]), s($row->coursename));
        $formurl    = new moodle_url('/local/trainingfeedbacksystem/managerform.php', [
            'staffid'  => $row->staffid,
            'courseid' => $row->courseid,
        ]);
        $btn = html_writer::link($formurl, get_string('lm_action_fill_immediate', 'local_trainingfeedbacksystem'), ['class' => 'lts-dashboard-btn lts-dashboard-btn-primary', 'style' => 'color: white;']);
        $table->data[] = [
            $stafflink,
            $courselink,
            userdate((int)$row->student_submitted_at),
            $btn,
        ];
    }
    echo html_writer::table($table);
    echo html_writer::end_tag('div');
}

echo $OUTPUT->footer();
