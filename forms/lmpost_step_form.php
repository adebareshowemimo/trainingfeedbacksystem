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
 * TODO describe file lmpost_step_form
 *
 * @package    local_trainingfeedbacksystem
 * @copyright  2025 Adebare Showemmo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */



// local/trainingfeedbacksystem/forms/lmpost_step_form.php
defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

class local_trainingfeedbacksystem_lmpost_step_form extends moodleform {

    public function definition() {
        $mform = $this->_form;
        $ctx   = $this->_customdata ?? [];

        $step      = (int)($ctx['step'] ?? 1);
        $staff     = $ctx['staff'] ?? null;
        $course    = $ctx['course'] ?? null;
        $studentfb = $ctx['studentfb'] ?? null;
        $due       = (int)($ctx['due'] ?? 0);
        $stash     = $ctx['stash'] ?? [];

        // Hidden context.
        $mform->addElement('hidden', 'studentfbid', $studentfb ? $studentfb->id : 0);
        $mform->setType('studentfbid', PARAM_INT);

        $mform->addElement('hidden', 'step', $step);
        $mform->setType('step', PARAM_INT);

        // Header/context info.
        if ($staff) {
            $mform->addElement('static', 'staff_display', get_string('user'), fullname($staff));
        }
        if ($course) {
            $mform->addElement('static', 'course_display', get_string('course'), format_string($course->fullname));
        }
        if (!empty($studentfb->timecreated)) {
            $mform->addElement('static', 'student_submitted_at',
                get_string('col_student_submitted_at', 'local_trainingfeedbacksystem'),
                userdate((int)$studentfb->timecreated)
            );
        }
        if ($due) {
            $mform->addElement('static', 'post3_due_at',
                get_string('col_post3_due_at', 'local_trainingfeedbacksystem'),
                userdate($due)
            );
        }

        $mform->addElement('header', 'lmpost_header', get_string('lmpost_title', 'local_trainingfeedbacksystem'));

        // Build by step (mirrors your old design).
        switch ($step) {
            case 1:
                // Q1–Q3
                $mform->addElement('textarea', 'question_1',
                    get_string('lmpost_q1', 'local_trainingfeedbacksystem'),
                    ['rows' => 5, 'cols' => 70]
                );
                $mform->setType('question_1', PARAM_RAW);
                $mform->addRule('question_1', null, 'required');

                $mform->addElement('textarea', 'question_2',
                    get_string('lmpost_q2', 'local_trainingfeedbacksystem'),
                    ['rows' => 5, 'cols' => 70]
                );
                $mform->setType('question_2', PARAM_RAW);

                $mform->addElement('textarea', 'question_3',
                    get_string('lmpost_q3', 'local_trainingfeedbacksystem'),
                    ['rows' => 5, 'cols' => 70]
                );
                $mform->setType('question_3', PARAM_RAW);

                $this->buttons($mform, $step);
                break;

            case 2:
                // Q4 (array -> JSON)
                $mform->addElement('static', 'q4_info', '',
                    get_string('lmpost_q4', 'local_trainingfeedbacksystem'));

                // Create three inputs A/B/C like your old UI.
                $labels = ['A','B','C'];
                foreach ($labels as $i => $label) {
                    $mform->addElement('textarea', 'question_4['.$i.']',
                        get_string('lmpost_q4_item', 'local_trainingfeedbacksystem') . ' ' . $label,
                        ['rows' => 2, 'cols' => 80]
                    );
                    $mform->setType('question_4['.$i.']', PARAM_TEXT);
                }
                $this->buttons($mform, $step);
                break;

            case 3:
                // Q5 (array -> JSON)
                $mform->addElement('static', 'q5_info', '',
                    get_string('lmpost_q5', 'local_trainingfeedbacksystem'));

                $labels = ['A','B','C'];
                foreach ($labels as $i => $label) {
                    $mform->addElement('textarea', 'question_5['.$i.']',
                        get_string('lmpost_q5_item', 'local_trainingfeedbacksystem') . ' ' . $label,
                        ['rows' => 2, 'cols' => 80]
                    );
                    $mform->setType('question_5['.$i.']', PARAM_TEXT);
                }
                $this->buttons($mform, $step);
                break;

            case 4:
            default:
                // Q6–Q8 (required like your old markup showed)
                $mform->addElement('textarea', 'question_6',
                    get_string('lmpost_q6', 'local_trainingfeedbacksystem'),
                    ['rows' => 3, 'cols' => 80]
                );
                $mform->setType('question_6', PARAM_RAW);
                $mform->addRule('question_6', null, 'required');

                $mform->addElement('textarea', 'question_7',
                    get_string('lmpost_q7', 'local_trainingfeedbacksystem'),
                    ['rows' => 3, 'cols' => 80]
                );
                $mform->setType('question_7', PARAM_RAW);
                $mform->addRule('question_7', null, 'required');

                $mform->addElement('textarea', 'question_8',
                    get_string('lmpost_q8', 'local_trainingfeedbacksystem'),
                    ['rows' => 3, 'cols' => 80]
                );
                $mform->setType('question_8', PARAM_RAW);
                $mform->addRule('question_8', null, 'required');

                $this->buttons($mform, $step, $final = true);
                break;
        }
    }

    private function buttons(MoodleQuickForm $mform, int $step, bool $final = false): void {
        $btns = [];
        if ($step > 1) {
            $btns[] =& $mform->createElement('submit', 'prev', get_string('previous'));
        }
        $btns[] =& $mform->createElement('cancel', 'cancel', get_string('cancel'));
        $btns[] =& $mform->createElement('submit', 'next', $final ? get_string('submitfeedback', 'local_trainingfeedbacksystem') : get_string('next'));
        $mform->addGroup($btns, 'btns', '', ' ', false);
        // Put primary class on the right-most action button.
        $mform->addGroupRule('btns', []);
    }

    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        $step = (int)($data['step'] ?? 1);

        if ($step === 1) {
            if (!trim((string)($data['question_1'] ?? ''))) {
                $errors['question_1'] = get_string('required');
            }
        } else if ($step === 2) {
            // At least one non-empty Q4 item?
            $vals = array_filter(array_map('trim', (array)($data['question_4'] ?? [])));
            if (empty($vals)) {
                // Attach error to first field.
                $errors['question_4[0]'] = get_string('required');
            }
        } else if ($step === 3) {
            $vals = array_filter(array_map('trim', (array)($data['question_5'] ?? [])));
            if (empty($vals)) {
                $errors['question_5[0]'] = get_string('required');
            }
        } else if ($step === 4) {
            foreach (['question_6','question_7','question_8'] as $k) {
                if (!trim((string)($data[$k] ?? ''))) {
                    $errors[$k] = get_string('required');
                }
            }
        }
        return $errors;
    }
}
