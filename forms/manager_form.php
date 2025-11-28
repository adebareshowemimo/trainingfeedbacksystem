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
 * TODO describe file manager_form
 *
 * @package    local_trainingfeedbacksystem
 * @copyright  2025 Adebare Showemmo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */


// local/trainingfeedbacksystem/forms/manager_form.php
defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

class local_trainingfeedbacksystem_manager_form extends moodleform {

    /** Pretty-print a student's answer. Supports JSON arrays/objects and Yes/No for q6. */
    protected function format_student_answer($raw, string $key): string {
        $val = (string)($raw ?? '');
        $trim = trim($val);

        if ($key === 'question_6') {
            // Yes/No mapping for selectyesno.
            if ($trim === '' || $trim === '0') { return get_string('no'); }
            return get_string('yes');
        }

        if ($trim === '') {
            return get_string('notprovided', 'local_trainingfeedbacksystem');
        }

        // Try JSON decode for array/object structures (e.g., repeated actions in question_4).
        $decoded = json_decode($trim, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            $items = [];
            foreach ($decoded as $k => $v) {
                if (is_array($v)) {
                    $v = implode(', ', array_map('strval', $v));
                } elseif (is_bool($v)) {
                    $v = $v ? 'true' : 'false';
                }
                $label = is_string($k) ? s($k) . ': ' : '';
                $items[] = '<li>' . $label . nl2br(s((string)$v)) . '</li>';
            }
            return '<ul class="ms-3">' . implode('', $items) . '</ul>';
        }

        return nl2br(s($trim));
    }

    /** Fetch a single student value safely. */
    protected function student_value(?\stdClass $studentfb, string $key) {
        return $studentfb && property_exists($studentfb, $key) ? $studentfb->$key : '';
    }

    public function definition() {
        $mform = $this->_form;
        $ctx   = $this->_customdata ?? [];

        $staff     = $ctx['staff'] ?? null;
        $course    = $ctx['course'] ?? null;
        $studentfb = $ctx['studentfb'] ?? null;

        // Hidden keys to persist triplet.
        $mform->addElement('hidden', 'staff_userid', $staff ? $staff->id : 0);
        $mform->setType('staff_userid', PARAM_INT);

        $mform->addElement('hidden', 'courseid', $course ? $course->id : 0);
        $mform->setType('courseid', PARAM_INT);

        // Context info (read-only).
        if ($staff) {
            $mform->addElement('static', 'staff_display', get_string('user'), fullname($staff));
        }
        if ($course) {
            $mform->addElement('static', 'course_display', get_string('course'), format_string($course->fullname));
        }

        // Exact labels taken from your student step forms.
        $labels = [
            'question_1'   => 'What did you learn?',
            'question_2'   => 'Why is it important or valuable to you?',
            'question_3'   => 'How will you apply this learning in your work?',
            'question_4'   => 'What specific actions will you take to apply this learning?',
            'question_5'   => 'What support do you need to apply this learning effectively?',
            'question_6'   => 'Was there anything that could have been done to make the learning experience better?',
            'question_6_b' => 'If yes, what could have been improved?',
            'question_7'   => 'What other topics or skills would you like to learn in the future?',
            'question_8'   => 'Additional comments or feedback:',
        ];

        // Render employee submission with exact labels (fixed order).
        $order = ['question_1','question_2','question_3','question_4','question_5','question_6','question_6_b','question_7','question_8'];

        $mform->addElement('header', 'student_submission_header',
            get_string('student_submission_header', 'local_trainingfeedbacksystem'));

        foreach ($order as $key) {
            $label = $labels[$key];
            $value = $this->student_value($studentfb, $key);

            // If it's question_6_b and Q6 was "No", showing "Not provided" is fine (manager still sees the prompt).
            $formatted = $this->format_student_answer($value, $key);

            $html = '<div class="mb-3"><strong>' . s($label) . ':</strong><div class="mt-1">' .
                $formatted . '</div></div>';
            $mform->addElement('html', $html);

            // After Q3/Q4/Q5, place the corresponding manager response field.
            if ($key === 'question_3') {
                $mform->addElement('textarea', 'question_1',
                    get_string('mgr_resp_q3', 'local_trainingfeedbacksystem'),
                    ['rows' => 6, 'cols' => 70]
                );
                $mform->setType('question_1', PARAM_RAW);
            } else if ($key === 'question_4') {
                $mform->addElement('textarea', 'question_2',
                    get_string('mgr_resp_q4', 'local_trainingfeedbacksystem'),
                    ['rows' => 6, 'cols' => 70]
                );
                $mform->setType('question_2', PARAM_RAW);
            } else if ($key === 'question_5') {
                $mform->addElement('textarea', 'question_3',
                    get_string('mgr_resp_q5', 'local_trainingfeedbacksystem'),
                    ['rows' => 6, 'cols' => 70]
                );
                $mform->setType('question_3', PARAM_RAW);
            }
        }

        // Additional comments by Line Manager (at the end).
        $mform->addElement('header', 'manager_response_header', get_string('managerfeedbacktitle', 'local_trainingfeedbacksystem'));

        $mform->addElement('textarea', 'question_4',
            get_string('mgr_additional_comments', 'local_trainingfeedbacksystem'),
            ['rows' => 6, 'cols' => 70]
        );
        $mform->setType('question_4', PARAM_RAW);

        // Buttons
        $this->add_action_buttons(true, get_string('submitfeedback', 'local_trainingfeedbacksystem'));
    }

    public function validation($data, $files) {
        $errors = parent::validation($data, $files);

        // Require at least one manager response.
        $allblank = true;
        foreach (['question_1','question_2','question_3','question_4'] as $q) {
            if (!empty(trim((string)($data[$q] ?? '')))) {
                $allblank = false;
                break;
            }
        }
        if ($allblank) {
            $errors['question_1'] = get_string('atleastoneanswer', 'local_trainingfeedbacksystem');
        }
        return $errors;
    }
}
