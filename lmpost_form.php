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
 * TODO describe file lmpost_form
 *
 * @package    local_trainingfeedbacksystem
 * @copyright  2025 Adebare Showemmo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// local/trainingfeedbacksystem/lmpost_form.php

require('../../config.php');
require_once($CFG->libdir . '/completionlib.php');
require_once(__DIR__ . '/forms/lmpost_step_form.php');
require_once(__DIR__ . '/locallib.php');

require_login();

$studentfbid = required_param('studentfbid', PARAM_INT);
$step        = optional_param('step', 1, PARAM_INT);
$step = max(1, min(4, $step));

// Core records.
$studentfb = $DB->get_record('tf_studentfb', ['id' => $studentfbid], '*', MUST_EXIST);
$staff     = $DB->get_record('user', ['id' => $studentfb->userid, 'deleted' => 0], '*', MUST_EXIST);
$course    = $DB->get_record('course', ['id' => $studentfb->courseid], '*', MUST_EXIST);



$context = context_course::instance($course->id);
$PAGE->set_context($context);

$pageurl = new moodle_url('/local/trainingfeedbacksystem/lmpost_form.php', [
    'studentfbid' => $studentfbid,
    'step'        => $step,
]);
$PAGE->set_url($pageurl);
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('lmpost_title', 'local_trainingfeedbacksystem'));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->requires->css(new moodle_url('/local/trainingfeedbacksystem/style.css'));

// Add breadcrumb navigation
$PAGE->navbar->add(get_string('lm_dashboard_title', 'local_trainingfeedbacksystem'), new moodle_url('/local/trainingfeedbacksystem/manager_dashboard.php'));
$PAGE->navbar->add(get_string('lm_section_post3_due', 'local_trainingfeedbacksystem'), new moodle_url('/local/trainingfeedbacksystem/post3_due.php'));
$PAGE->navbar->add('3-Month Review Form', $PAGE->url);

// Only the mapped line manager can access.
$mappingexists = $DB->record_exists('tf_staffmanagers', [
    'userid'         => $staff->id,
    'manager_userid' => $USER->id,
]);
if (!$mappingexists) {
    echo $OUTPUT->header();
    echo $OUTPUT->notification(get_string('notmappedmanager', 'local_trainingfeedbacksystem'), 'error');
    echo $OUTPUT->continue_button(new moodle_url('/local/trainingfeedbacksystem/manager_dashboard.php'));
    echo $OUTPUT->footer();
    exit;
}

// Enforce one submission per student feedback.
if ($DB->record_exists('tf_lm_post', ['student_feedback_id' => $studentfbid])) {
    redirect(
        new moodle_url('/local/trainingfeedbacksystem/manager_dashboard.php'),
        get_string('lmpost_already_submitted', 'local_trainingfeedbacksystem'),
        4
    );
}

// Due logic (90 days from completion/submission).
$duets = 0;
if (function_exists('local_trainingfeedbacksystem_manager_due_ts')) {
    $duets = (int)local_trainingfeedbacksystem_manager_due_ts($staff->id, $studentfb->id, $course->id);
}
if ($duets > 0 && time() < $duets) {
    echo $OUTPUT->header();
    echo $OUTPUT->notification(get_string('lmpost_not_due_until', 'local_trainingfeedbacksystem', userdate($duets)), 'warning');
    echo $OUTPUT->continue_button(new moodle_url('/local/trainingfeedbacksystem/manager_dashboard.php'));
    echo $OUTPUT->footer();
    exit;
}

// Session stash for wizard data.
if (!isset($SESSION->local_tfs_lmpost)) {
    $SESSION->local_tfs_lmpost = [];
}
$stash = $SESSION->local_tfs_lmpost[$studentfbid] ?? [
    'question_1' => '',
    'question_2' => '',
    'question_3' => '',
    'question_4' => [],
    'question_5' => [],
    'question_6' => '',
    'question_7' => '',
    'question_8' => '',
];

// Build the step form.
$mform = new local_trainingfeedbacksystem_lmpost_step_form($pageurl, [
    'step'      => $step,
    'staff'     => $staff,
    'course'    => $course,
    'studentfb' => $studentfb,
    'due'       => $duets,
    'stash'     => $stash,
]);

// Prefill current step from stash.
$prefill = ['studentfbid' => $studentfbid, 'step' => $step];
foreach (['question_1','question_2','question_3'] as $k) {
    if ($step === 1 && isset($stash[$k])) { $prefill[$k] = $stash[$k]; }
}
if ($step === 2 && !empty($stash['question_4'])) { $prefill['question_4'] = $stash['question_4']; }
if ($step === 3 && !empty($stash['question_5'])) { $prefill['question_5'] = $stash['question_5']; }
if ($step === 4) {
    foreach (['question_6','question_7','question_8'] as $k) {
        $prefill[$k] = $stash[$k] ?? '';
    }
}
$mform->set_data((object)$prefill);

if ($mform->is_cancelled()) {
    unset($SESSION->local_tfs_lmpost[$studentfbid]);
    redirect(new moodle_url('/local/trainingfeedbacksystem/manager_dashboard.php'));
}

if ($data = $mform->get_data()) {
    require_sesskey();

    // Update stash from this step.
    if ($step === 1) {
        $stash['question_1'] = trim((string)($data->question_1 ?? ''));
        $stash['question_2'] = trim((string)($data->question_2 ?? ''));
        $stash['question_3'] = trim((string)($data->question_3 ?? ''));
    } else if ($step === 2) {
        $stash['question_4'] = array_values(array_filter(array_map('trim', (array)($data->question_4 ?? []))));
    } else if ($step === 3) {
        $stash['question_5'] = array_values(array_filter(array_map('trim', (array)($data->question_5 ?? []))));
    } else if ($step === 4) {
        $stash['question_6'] = trim((string)($data->question_6 ?? ''));
        $stash['question_7'] = trim((string)($data->question_7 ?? ''));
        $stash['question_8'] = trim((string)($data->question_8 ?? ''));
    }
    $SESSION->local_tfs_lmpost[$studentfbid] = $stash;

    // WHICH BUTTON?  <-- FIX: detect via request params
    $goingprev = optional_param('prev', null, PARAM_RAW) !== null;
    $goingnext = optional_param('next', null, PARAM_RAW) !== null;

    if ($goingprev && $step > 1) {
        redirect(new moodle_url($PAGE->url, ['studentfbid' => $studentfbid, 'step' => $step - 1]));
    }

    if ($step < 4 && $goingnext) {
        redirect(new moodle_url($PAGE->url, ['studentfbid' => $studentfbid, 'step' => $step + 1]));
    }

    // Final submit (step 4).
   // Final submit (step 4).
if ($step === 4 && $goingnext) {
    if ($DB->record_exists('tf_lm_post', ['student_feedback_id' => $studentfbid])) {
        unset($SESSION->local_tfs_lmpost[$studentfbid]);
        redirect(
            new moodle_url('/local/trainingfeedbacksystem/manager_dashboard.php'),
            get_string('lmpost_already_submitted', 'local_trainingfeedbacksystem'),
            4
        );
    }

    $now = time();
    $rec = (object)[
        'student_feedback_id' => $studentfbid,
        'question_1'          => $stash['question_1'],
        'question_2'          => $stash['question_2'],
        'question_3'          => $stash['question_3'],
        'question_4'          => json_encode($stash['question_4'] ?? [], JSON_UNESCAPED_UNICODE),
        'question_5'          => json_encode($stash['question_5'] ?? [], JSON_UNESCAPED_UNICODE),
        'question_6'          => $stash['question_6'],
        'question_7'          => $stash['question_7'],
        'question_8'          => $stash['question_8'],
        'timecreated'         => $now,
        'timemodified'        => $now,
    ];

    // ✅ Insert first, get the real objectid.
    $lmpostid = $DB->insert_record('tf_lm_post', $rec);

    // ✅ Now fire the event with the correct objectid.
    $event = \local_trainingfeedbacksystem\event\lm_post_submitted::create([
        'context'       => \context_course::instance($course->id),
        'courseid'      => $course->id,
        'userid'        => $USER->id,          // manager submitting
        'relateduserid' => $studentfb->userid, // the staff member
        'objectid'      => $lmpostid,          // tf_lm_post.id
        'other'         => [
            'student_feedback_id' => $studentfb->id,
        ],
    ]);
    $event->add_record_snapshot('course', $course);
    $event->trigger();

    unset($SESSION->local_tfs_lmpost[$studentfbid]);

    redirect(
        new moodle_url('/local/trainingfeedbacksystem/manager_dashboard.php'),
        get_string('lmpost_thanks', 'local_trainingfeedbacksystem'),
        4
    );
}
}

// Render form page
echo $OUTPUT->header();

echo html_writer::start_tag('div', ['class' => 'lts-form-container']);
echo html_writer::start_tag('div', ['class' => 'lts-card-header']);
echo html_writer::tag('span', '📋', ['style' => 'font-size: 1.5rem; margin-right: 0.75rem;']);
echo html_writer::tag('div', get_string('lmpost_title', 'local_trainingfeedbacksystem'), ['class' => 'lts-card-header-text', 'style' => 'display: inline-block;']);
echo html_writer::end_tag('div');
echo html_writer::tag('div', 'Step ' . $step . ' of 4: ', ['style' => 'color: #6b7280; font-size: 0.875rem; margin: 1rem 0;']);
echo html_writer::tag('p', 'Complete the 3-month review form for ' . html_writer::tag('strong', s($staff->firstname . ' ' . $staff->lastname)) . ' in the course ' . html_writer::tag('strong', s($course->fullname)) . '.', ['style' => 'color: #4b5563; margin-bottom: 1.5rem; line-height: 1.6;']);

$mform->display();

echo html_writer::end_tag('div');

echo $OUTPUT->footer();
