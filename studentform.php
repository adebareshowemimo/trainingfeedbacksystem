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
 * TODO describe file studentform
 *
 * @package    local_trainingfeedbacksystem
 * @copyright  2025 Adebare Showemmo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */



require('../../config.php');
require_once($CFG->libdir . '/formslib.php');
require_once($CFG->libdir . '/completionlib.php');

require_login();

$courseid = optional_param('courseid', 0, PARAM_INT);
$step     = optional_param('step', 1, PARAM_INT);
$cmid     = optional_param('cmid', 0, PARAM_INT);

if (!$courseid) {
    throw new moodle_exception('missingparam', 'error', '', 'courseid');
}

$userid  = $USER->id;
$manager = $DB->get_record('tf_staffmanagers', ['userid' => $userid]);

// Prevent multiple submissions.
$existing = $DB->record_exists('tf_studentfb', [
    'userid'   => $userid,
    'courseid' => $courseid
]);

if ($existing) {
    redirect(new moodle_url('/course/view.php', ['id' => $courseid]),
        'You have already submitted feedback for this course.', 5);
}

if (!$manager) {
    redirect(new moodle_url('/local/trainingfeedbacksystem/error.php', ['reason' => 'nomanager']));
}

// Page setup.
$PAGE->set_context(context_course::instance($courseid));
$PAGE->set_url(new moodle_url('/local/trainingfeedbacksystem/studentform.php', [
    'courseid' => $courseid,
    'step'     => $step,
    'cmid'     => $cmid
]));
$PAGE->set_title('Training Feedback Form');
$PAGE->set_heading('Training Feedback Form');
$PAGE->set_pagelayout('standard');
$PAGE->set_secondary_navigation(false);
$PAGE->requires->css(new moodle_url('/local/trainingfeedbacksystem/style.css'));

// Add breadcrumb navigation
if ($step < 7) {
    $course = get_course($courseid);
    $PAGE->navbar->add($course->fullname, new moodle_url('/course/view.php', ['id' => $courseid]));
    $PAGE->navbar->add('Training Feedback Form', $PAGE->url);
}

// Include form classes.
require_once($CFG->dirroot . '/local/trainingfeedbacksystem/forms/step_forms.php');

// Session bucket to carry data across steps.
$SESSION->feedbackdata = $SESSION->feedbackdata ?? new stdClass();

$formdata = ['cmid' => $cmid, 'courseid' => $courseid, 'step' => $step];

// Load appropriate form step.
switch ($step) {
    case 1: $form = new step1_form(null, $formdata); break;
    case 2: $form = new step2_form(null, $formdata); break;
    case 3: $form = new step3_form(null, $formdata); break;
    case 4: $form = new step4_form(null, $formdata); break;
    case 5: $form = new step5_form(null, $formdata); break;
    case 6: $form = new step6_form(null, $formdata); break;

    case 7:
        echo $OUTPUT->header();
        echo html_writer::start_tag('div', ['class' => 'lts-empty-state']);
        echo html_writer::tag('div', '✓', ['class' => 'lts-empty-state-icon', 'style' => 'font-size: 4rem; color: #22c55e;']);
        echo html_writer::tag('h3', 'Thank you for your feedback!', ['style' => 'margin-top: 1.5rem; color: #1f2937;']);
        echo html_writer::tag('p', 'Your responses have been recorded successfully.', ['class' => 'lts-empty-state-text']);
        echo html_writer::start_tag('div', ['style' => 'margin-top: 2rem;']);
        echo html_writer::link(new moodle_url('/course/view.php', ['id' => $courseid]), 'Return to Course', ['class' => 'lts-dashboard-btn lts-dashboard-btn-primary']);
        echo html_writer::end_tag('div');
        echo html_writer::end_tag('div');
        echo $OUTPUT->footer();
        exit;

    default:
        $form = new step1_form(null, $formdata);
        $step = 1;
        break;
}

// Handle form submission.
if ($form->is_cancelled()) {
    redirect(new moodle_url('/course/view.php', ['id' => $courseid]));
} else if ($data = $form->get_data()) {

    // Persist current step fields into session (except control fields).
    foreach ($data as $key => $value) {
        if ($key === 'step' || $key === 'courseid') {
            continue;
        }
        if ($key === 'question_4' && is_array($value)) {
            $SESSION->feedbackdata->$key = json_encode($value);
        } else {
            $SESSION->feedbackdata->$key = $value;
        }
    }

    if ($step < 6) {
        // Next step.
        redirect(new moodle_url('/local/trainingfeedbacksystem/studentform.php', [
            'courseid' => $courseid,
            'step'     => $step + 1,
            'cmid'     => $cmid
        ]));
    } else {
        // Final step: save record.

       $managerid = $manager->manager_userid;  // from tf_staffmanagers

        $record = (object) array_merge([
            'userid'         => $userid,
            'manager_userid' => $managerid,
            'courseid'       => $courseid,
            'timecreated'    => time(),
            'timemodified'   => time(),
        ], (array)$SESSION->feedbackdata);

        $transaction = $DB->start_delegated_transaction();
        try {
            $recordid = $DB->insert_record('tf_studentfb', $record);

            // Trigger event (already fixed to static get_name()).
            $eventclassname = '\local_trainingfeedbacksystem\event\student_feedback_submitted';
            if (class_exists($eventclassname)) {
                if (method_exists($eventclassname, 'create_from_submission')) {
                    $submission = $DB->get_record('tf_studentfb', ['id' => $recordid], '*', MUST_EXIST);
                    $event = $eventclassname::create_from_submission($submission);
                } else {
                    $event = $eventclassname::create([
                        'context'       => \context_course::instance($courseid),
                        'objectid'      => $recordid,
                        'relateduserid' => $userid,
                        'other'         => ['courseid' => $courseid],
                    ]);
                }
                $event->trigger();
            }

            $transaction->allow_commit();
        } catch (\Throwable $e) {
            $transaction->rollback($e);
            throw new moodle_exception('generalexceptionmessage', 'error', '', 'Feedback save failed: '.$e->getMessage());
        }

        // Cleanup session bucket.
        unset($SESSION->feedbackdata);

        // Mark activity complete if enabled (keep your module name).
        $course     = get_course($courseid);
        $completion = new completion_info($course);
        $cm         = get_coursemodule_from_id('feedbacksystem', $cmid, 0, false, IGNORE_MISSING);
        if ($cm && $completion->is_enabled($cm)) {
            $completion->update_state($cm, COMPLETION_COMPLETE, $userid);
        }

        // Show thank-you screen.
        redirect(new moodle_url('/local/trainingfeedbacksystem/studentform.php', [
            'courseid' => $courseid,
            'step'     => 7,
            'cmid'     => $cmid
        ]));
    }
}

// Render form.
echo $OUTPUT->header();

$course = get_course($courseid);
echo html_writer::start_tag('div', ['class' => 'lts-form-container']);
echo html_writer::start_tag('div', ['class' => 'lts-card-header']);
echo html_writer::tag('span', '📝', ['style' => 'font-size: 1.5rem; margin-right: 0.75rem;']);
echo html_writer::tag('div', 'Post Training Evaluation', ['class' => 'lts-card-header-text', 'style' => 'display: inline-block;']);
echo html_writer::end_tag('div');
echo html_writer::tag('div', 'Step ' . $step . ' of 6: ', ['style' => 'color: #6b7280; font-size: 0.875rem; margin: 1rem 0;']);
echo html_writer::tag('p', 'You are required to provide your evaluation of the program you have just completed and make your Learning Commitments.', ['style' => 'color: #4b5563; margin-bottom: 1.5rem; line-height: 1.6;']);

$form->set_data(['courseid' => $courseid, 'step' => $step, 'cmid' => $cmid]);
$form->display();

echo html_writer::end_tag('div');
echo $OUTPUT->footer();
