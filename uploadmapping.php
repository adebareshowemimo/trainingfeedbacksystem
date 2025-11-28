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
 * TODO describe file uploadmapping
 *
 * @package    local_trainingfeedbacksystem
 * @copyright  2025 Adebare Showemmo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */


require('../../config.php');
require_once($CFG->libdir . '/formslib.php');

require_login();
require_capability('moodle/site:config', context_system::instance()); // Only site managers/admins

$PAGE->set_context(context_system::instance());
$PAGE->set_url(new moodle_url('/local/trainingfeedbacksystem/uploadmapping.php'));
$PAGE->set_pagelayout('standard');
$PAGE->set_title('Upload Line Manager Mapping');
$PAGE->set_heading('Upload Line Manager Mapping');

// Include custom stylesheet
$PAGE->requires->css(new moodle_url('/local/trainingfeedbacksystem/style.css'));

// Add breadcrumb navigation
$PAGE->navbar->add('Training Feedback System', new moodle_url('/local/trainingfeedbacksystem/index.php'));
$PAGE->navbar->add('Map Staff to Managers', new moodle_url('/local/trainingfeedbacksystem/mapmanager.php'));
$PAGE->navbar->add('Bulk Upload', new moodle_url('/local/trainingfeedbacksystem/uploadmapping.php'));

class trainingfeedback_upload_form extends moodleform {
    public function definition() {
        $mform = $this->_form;
        $mform->addElement('filepicker', 'csvfile', 'Upload CSV File', null, ['accepted_types' => ['.csv']]);
        $mform->addRule('csvfile', null, 'required');
        $this->add_action_buttons(true, 'Upload and Process');
    }
}

$mform = new trainingfeedback_upload_form();

if ($mform->is_cancelled()) {
    redirect(new moodle_url('/local/trainingfeedbacksystem/mapmanager.php'));
} else if ($data = $mform->get_data()) {
    $fs = get_file_storage();
    $draftid = file_get_submitted_draft_itemid('csvfile');
    file_save_draft_area_files($draftid, $PAGE->context->id, 'local_trainingfeedbacksystem', 'csvfiles', 0);

    $files = $fs->get_area_files($PAGE->context->id, 'local_trainingfeedbacksystem', 'csvfiles', 0);

    foreach ($files as $file) {
        if ($file->is_directory()) continue;

        $content = $file->get_content();
        $lines = explode("\n", trim($content));

        $header = array_shift($lines);
        $success = 0;
        $errors = [];

        foreach ($lines as $index => $line) {
            $fields = str_getcsv(trim($line));

            if (count($fields) < 2) {
                $errors[] = "Line " . ($index + 2) . ": Invalid format";
                continue;
            }

            $staff_email = core_text::strtolower(trim($fields[0]));
            $manager_email = core_text::strtolower(trim($fields[1]));

            $staff = $DB->get_record('user', ['email' => $staff_email]);
            $manager = $DB->get_record('user', ['email' => $manager_email]);

            if (!$staff) {
                $errors[] = "Line " . ($index + 2) . ": Staff email not found - $staff_email";
                continue;
            }
            if (!$manager) {
                $errors[] = "Line " . ($index + 2) . ": Manager email not found - $manager_email";
                continue;
            }

            $record = new stdClass();
            $record->userid = $staff->id;
            $record->manager_userid = $manager->id;
            $record->timemodified = time();

            $existing = $DB->get_record('tf_staffmanagers', ['userid' => $staff->id]);
            if ($existing) {
                $record->id = $existing->id;
                $DB->update_record('tf_staffmanagers', $record);
            } else {
                $record->timecreated = time();
                $DB->insert_record('tf_staffmanagers', $record);
            }

            $success++;
        }

        echo $OUTPUT->header();
        echo $OUTPUT->heading("Upload Summary");
        echo html_writer::start_div('lts-submission-card');
        echo html_writer::start_div('lts-card-body');
        echo html_writer::div("✅ Successfully processed: $success mappings", 'alert alert-success lts-alert-success');

        if (!empty($errors)) {
            echo html_writer::tag('h5', '⚠️ Errors Found:', ['class' => 'mt-3 mb-2']);
            echo html_writer::alist($errors, ['class' => 'lts-error-list']);
        }
        echo html_writer::end_div(); // lts-card-body
        echo html_writer::end_div(); // lts-submission-card

        echo html_writer::div(
            html_writer::link(
                new moodle_url('/local/trainingfeedbacksystem/mapmanager.php'),
                'Back to Mappings',
                ['class' => 'lts-dashboard-btn lts-dashboard-btn-white']
            ),
            'lts-submission-footer'
        );
        echo $OUTPUT->footer();
        exit;
    }
}

echo $OUTPUT->header();
echo html_writer::start_div('lts-filters-section');
echo html_writer::tag('h4', 'Upload Staff–Line Manager Mappings via CSV', ['class' => 'mb-3']);
echo html_writer::div('Expected CSV format: <code>staff_email,manager_email</code>', 'mb-3 text-muted');
echo html_writer::div('Example row: <code>jane.doe@example.com,john.manager@example.com</code>', 'mb-3 text-muted');
$mform->display();
echo html_writer::end_div();
echo $OUTPUT->footer();
