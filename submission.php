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
 * TODO describe file submission
 *
 * @package    local_trainingfeedbacksystem
 * @copyright  2025 Adebare Showemmo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */


// File: local/trainingfeedbacksystem/submission.php
require('../../config.php');

require_login();

$id = required_param('id', PARAM_INT); // Primary key in tf_studentfb

// Load submission (must exist)
$submission = $DB->get_record('tf_studentfb', ['id' => $id], '*', MUST_EXIST);

// Load related records
$course   = $DB->get_record('course', ['id' => $submission->courseid], '*', MUST_EXIST);
$student  = core_user::get_user($submission->userid, 'id,firstname,lastname,email');
$manager  = core_user::get_user($submission->manager_userid, 'id,firstname,lastname,email');

// Context and page setup
$context = context_course::instance($course->id);
$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/trainingfeedbacksystem/submission.php', ['id' => $id]));
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('studentfb_submission_title', 'local_trainingfeedbacksystem'));
$PAGE->set_heading('Your Reporting Line Course Feedback');
$PAGE->set_secondary_navigation(false); // Disable secondary nav for this page

// Include custom stylesheet
$PAGE->requires->css(new moodle_url('/local/trainingfeedbacksystem/style.css'));

// Add breadcrumb navigation
$PAGE->navbar->add('Training Feedback System', new moodle_url('/local/trainingfeedbacksystem/index.php'));
$PAGE->navbar->add('Reports', new moodle_url('/local/trainingfeedbacksystem/report.php'));
$PAGE->navbar->add('Submission Details', new moodle_url('/local/trainingfeedbacksystem/submission.php', ['id' => $id]));

// Access control
$allowed = (int)$USER->id === (int)$submission->userid
        || (int)$USER->id === (int)$submission->manager_userid
        || is_siteadmin();

if (!$allowed) {
    throw new required_capability_exception($context, 'moodle/course:view', 'nopermissions', '');
}

// Helpers
function tf_render_text(?string $val): string {
    if ($val === null || $val === '') {
        return html_writer::span(get_string('studentfb_none', 'local_trainingfeedbacksystem'), 'text-muted');
    }
    return html_writer::div(nl2br(s($val)));
}

function tf_yesno($v): string {
    $yes = html_writer::span(get_string('yes'), 'badge lts-badge-success');
    $no  = html_writer::span(get_string('no'),  'badge lts-badge-secondary');
    return ((int)$v === 1 ? $yes : $no);
}

// Decode question_4 JSON array
$question4 = [];
if (!empty($submission->question_4)) {
    $decoded = json_decode($submission->question_4, true);
    if (is_array($decoded)) {
        $question4 = $decoded;
    }
}

// Output
echo $OUTPUT->header();

// Summary card
echo html_writer::start_div('lts-submission-card');
echo html_writer::start_div('lts-card-header');
echo html_writer::tag('h4', '📋 Submission Summary', ['class' => 'lts-card-title']);
echo html_writer::end_div(); // lts-card-header
echo html_writer::start_div('lts-card-body');

echo html_writer::start_tag('dl', ['class' => 'row']);
echo html_writer::tag('dt', get_string('studentfb_course', 'local_trainingfeedbacksystem'), ['class' => 'col-sm-3']);
echo html_writer::tag('dd', format_string($course->fullname), ['class' => 'col-sm-9']);

echo html_writer::tag('dt', get_string('studentfb_student', 'local_trainingfeedbacksystem'), ['class' => 'col-sm-3']);
echo html_writer::tag('dd', fullname($student) . ' (' . s($student->email) . ')', ['class' => 'col-sm-9']);

echo html_writer::tag('dt', get_string('studentfb_manager', 'local_trainingfeedbacksystem'), ['class' => 'col-sm-3']);
echo html_writer::tag('dd', fullname($manager) . ' (' . s($manager->email) . ')', ['class' => 'col-sm-9']);

echo html_writer::tag('dt', get_string('studentfb_submitted', 'local_trainingfeedbacksystem'), ['class' => 'col-sm-3']);
echo html_writer::tag('dd', userdate($submission->timecreated), ['class' => 'col-sm-9']);

echo html_writer::tag('dt', get_string('studentfb_updated', 'local_trainingfeedbacksystem'), ['class' => 'col-sm-3']);
echo html_writer::tag('dd', userdate($submission->timemodified), ['class' => 'col-sm-9']);
echo html_writer::end_tag('dl');

echo html_writer::end_div(); // lts-card-body
echo html_writer::end_div(); // lts-submission-card

// Questions card
echo html_writer::start_div('lts-submission-card');
echo html_writer::start_div('lts-card-header');
echo html_writer::tag('h4', '❓ Feedback Questions', ['class' => 'lts-card-title']);
echo html_writer::end_div(); // lts-card-header
echo html_writer::start_div('lts-card-body');

echo html_writer::tag('h5', get_string('studentfb_q1', 'local_trainingfeedbacksystem'), ['class' => 'mt-2 mb-1']);
echo tf_render_text($submission->question_1);

echo html_writer::tag('h5', get_string('studentfb_q2', 'local_trainingfeedbacksystem'), ['class' => 'mt-3 mb-1']);
echo tf_render_text($submission->question_2);

echo html_writer::tag('h5', get_string('studentfb_q3', 'local_trainingfeedbacksystem'), ['class' => 'mt-3 mb-1']);
echo tf_render_text($submission->question_3);

echo html_writer::tag('h5', get_string('studentfb_q4', 'local_trainingfeedbacksystem'), ['class' => 'mt-3 mb-1']);
if (!empty($question4)) {
    $items = '';
    foreach ($question4 as $item) {
        $items .= html_writer::tag('li', s((string)$item));
    }
    echo html_writer::tag('ul', $items, ['class' => 'mb-0']);
} else {
    echo html_writer::span(get_string('studentfb_none', 'local_trainingfeedbacksystem'), 'text-muted');
}

echo html_writer::tag('h5', get_string('studentfb_q5', 'local_trainingfeedbacksystem'), ['class' => 'mt-3 mb-1']);
echo tf_render_text($submission->question_5);

echo html_writer::tag('h5', get_string('studentfb_q6', 'local_trainingfeedbacksystem'), ['class' => 'mt-3 mb-1']);
echo tf_yesno($submission->question_6);

if (!empty($submission->question_6_b)) {
    echo html_writer::tag('div', html_writer::span(get_string('studentfb_q6b', 'local_trainingfeedbacksystem'), 'fw-semibold d-block mb-1'));
    echo tf_render_text($submission->question_6_b);
}

echo html_writer::tag('h5', get_string('studentfb_q7', 'local_trainingfeedbacksystem'), ['class' => 'mt-3 mb-1']);
echo tf_render_text($submission->question_7);

echo html_writer::tag('h5', get_string('studentfb_q8', 'local_trainingfeedbacksystem'), ['class' => 'mt-3 mb-1']);
echo tf_render_text($submission->question_8);

echo html_writer::end_div(); // lts-card-body
echo html_writer::end_div(); // lts-submission-card

// Footer actions
$backurl = new moodle_url('/local/trainingfeedbacksystem/report.php');
echo html_writer::div(
    html_writer::link($backurl, get_string('studentfb_back', 'local_trainingfeedbacksystem'), ['class' => 'lts-dashboard-btn lts-dashboard-btn-white']),
    'lts-submission-footer'
);

echo $OUTPUT->footer();
