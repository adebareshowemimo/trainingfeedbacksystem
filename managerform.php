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
 * TODO describe file managerform
 *
 * @package    local_trainingfeedbacksystem
 * @copyright  2025 Adebare Showemmo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */


// local/trainingfeedbacksystem/managerform.php

require('../../config.php');
require_once($CFG->libdir . '/completionlib.php');
require_once(__DIR__ . '/forms/manager_form.php');

require_login();

// Accept from GET/POST; fall back to form's hidden staff_userid if needed.
$staffid  = optional_param('staffid', 0, PARAM_INT);
if (!$staffid) {
    $staffid = optional_param('staff_userid', 0, PARAM_INT);
}
$courseid = optional_param('courseid', 0, PARAM_INT);

if (!$staffid || !$courseid) {
    // Friendly error page if params are missing.
    $PAGE->set_url(new moodle_url('/local/trainingfeedbacksystem/managerform.php'));
    $PAGE->set_pagelayout('standard');
    echo $OUTPUT->header();
    echo $OUTPUT->notification(get_string('missingparam', 'error') . ': staffid/courseid', 'error');
    echo $OUTPUT->continue_button(new moodle_url('/'));
    echo $OUTPUT->footer();
    exit;
}

// Load core records.
$course = $DB->get_record('course', ['id' => $courseid], '*', MUST_EXIST);
$staff  = $DB->get_record('user', ['id' => $staffid, 'deleted' => 0], '*', MUST_EXIST);

$context = context_course::instance($course->id);
$PAGE->set_context($context);

// IMPORTANT: keep staffid & courseid in the page URL (and thus the form action).
$pageurl = new moodle_url('/local/trainingfeedbacksystem/managerform.php', [
    'staffid'  => $staffid,
    'courseid' => $courseid,
]);
$PAGE->set_url($pageurl);
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('managerfeedbacktitle', 'local_trainingfeedbacksystem'));
$PAGE->set_heading('Line Manager Feedback Form');
$PAGE->set_secondary_navigation(false);

// Include custom stylesheet
$PAGE->requires->css(new moodle_url('/local/trainingfeedbacksystem/style.css'));

// Add breadcrumb navigation - only to manager dashboard
$PAGE->navbar->add(get_string('lm_dashboard_title', 'local_trainingfeedbacksystem'), new moodle_url('/local/trainingfeedbacksystem/manager_dashboard.php'));
$PAGE->navbar->add('Feedback Form', $pageurl);

/**
 * Authorisation: ONLY the mapped line manager for this staff user may access.
 * Mapping table schema is fixed as:
 *   tf_staffmanagers(userid, manager_userid)
 */
$maptable = 'tf_staffmanagers';
$mappingexists = $DB->record_exists($maptable, [
    'userid'         => $staff->id,
    'manager_userid' => $USER->id,
]);

if (!$mappingexists) {
    echo $OUTPUT->header();
    echo $OUTPUT->notification(get_string('notmappedmanager', 'local_trainingfeedbacksystem'), 'error');
    echo $OUTPUT->continue_button(new moodle_url('/course/view.php', ['id' => $course->id]));
    echo $OUTPUT->footer();
    exit;
}

// Prevent duplicates (unique key also enforces this).
$already = $DB->record_exists('tf_managerfb', [
    'manager_userid' => $USER->id,
    'staff_userid'   => $staff->id,
    'courseid'       => $course->id,
]);
if ($already) {
    redirect(
        new moodle_url('/course/view.php', ['id' => $course->id]),
        get_string('managerfb_already_submitted', 'local_trainingfeedbacksystem'),
        5
    );
}

// Fetch student's original feedback (for display context only).
$studentfb = $DB->get_record('tf_studentfb', [
    'userid'   => $staff->id,
    'courseid' => $course->id,
], '*', IGNORE_MULTIPLE);

// Build the form (explicit action URL so params persist).
$mform = new local_trainingfeedbacksystem_manager_form($pageurl, [
    'staff'     => $staff,
    'course'    => $course,
    'studentfb' => $studentfb, // renders employee answers above manager fields
]);

if ($mform->is_cancelled()) {
    redirect(new moodle_url('/local/trainingfeedbacksystem/manager_dashboard.php'));
}

if ($data = $mform->get_data()) {
    require_sesskey();

    // Double-check uniqueness just before insert.
    $dupe = $DB->record_exists('tf_managerfb', [
        'manager_userid' => $USER->id,
        'staff_userid'   => $staff->id,
        'courseid'       => $course->id,
    ]);
    if ($dupe) {
        redirect(
            new moodle_url('/local/trainingfeedbacksystem/manager_dashboard.php'),
            get_string('managerfb_already_submitted', 'local_trainingfeedbacksystem'),
            5
        );
    }

    $now = time();
    $rec = (object)[
        'manager_userid' => $USER->id,
        'staff_userid'   => $staff->id,
        'courseid'       => $course->id,
        // Manager fields map to labels in the form:
        // question_1 => LM Response to Q3
        // question_2 => LM Response to Q4
        // question_3 => LM Response to Q5
        // question_4 => LM Additional comments
        'question_1'     => trim((string)($data->question_1 ?? '')),
        'question_2'     => trim((string)($data->question_2 ?? '')),
        'question_3'     => trim((string)($data->question_3 ?? '')),
        'question_4'     => trim((string)($data->question_4 ?? '')),
        'timecreated'    => $now,
        'timemodified'   => $now,
    ];

    try {
        $DB->insert_record('tf_managerfb', $rec);

        $submissionid = $DB->get_field('tf_managerfb', 'id', [
            'manager_userid' => $USER->id,
            'staff_userid'   => $staff->id,
            'courseid'       => $course->id,
        ], MUST_EXIST);

        // Fire event to queue emails via observer.
        $event = \local_trainingfeedbacksystem\event\manager_feedback_submitted::create([
            'context'    => $context,
            'courseid'   => $course->id,
            'userid'     => $USER->id,          // actor = manager who submitted
            'relateduserid' => $staff->id,      // the staff member being evaluated
            'other'      => [
                'submissionid' => $submissionid,
            ],
        ]);
        $event->add_record_snapshot('course', $course);
        $event->add_record_snapshot('user', $staff);
        $event->trigger();

          redirect(
        new moodle_url('/local/trainingfeedbacksystem/manager_dashboard.php'),
        get_string('managerfb_thanks', 'local_trainingfeedbacksystem'),
        4
    );
    } catch (dml_write_exception $e) {
        redirect(
            new moodle_url('/course/view.php', ['id' => $course->id]),
            get_string('managerfb_already_submitted', 'local_trainingfeedbacksystem'),
            5
        );
    }

  
}

// Render.
echo $OUTPUT->header();

echo html_writer::start_div('lts-form-container');
echo html_writer::start_div('lts-submission-card');
echo html_writer::start_div('lts-card-header');
echo html_writer::tag('h4', '📝 ' . get_string('managerfeedbacktitle', 'local_trainingfeedbacksystem'), ['class' => 'lts-card-title']);
echo html_writer::tag('p', 'Course: ' . format_string($course->fullname), ['class' => 'lts-card-subtitle']);
echo html_writer::tag('p', 'Staff Member: ' . fullname($staff), ['class' => 'lts-card-subtitle']);
echo html_writer::end_div(); // lts-card-header
echo html_writer::start_div('lts-card-body');

$mform->display();

echo html_writer::end_div(); // lts-card-body
echo html_writer::end_div(); // lts-submission-card
echo html_writer::end_div(); // lts-form-container

echo $OUTPUT->footer();
