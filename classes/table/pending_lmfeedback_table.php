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
 * Table class for pending LM feedback
 *
 * @package    local_trainingfeedbacksystem
 * @copyright  2025 Adebare Showemmo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_trainingfeedbacksystem\table;

defined('MOODLE_INTERNAL') || die();

require_once($GLOBALS['CFG']->libdir . '/tablelib.php');

class pending_lmfeedback_table extends \table_sql {

    public function __construct(string $uniqueid) {
        parent::__construct($uniqueid);

        // Define columns with checkbox for selection
        $this->define_columns([
            'select',
            'studentfbid',
            'userfullname',
            'managerfullname',
            'coursename',
            'student_submitted_at',
            'due_date',
        ]);

        $this->define_headers([
            '<input type="checkbox" id="select_all" class="select-all-checkbox">',
            get_string('pending_lmfeedback_col_id', 'local_trainingfeedbacksystem'),
            get_string('pending_lmfeedback_col_user', 'local_trainingfeedbacksystem'),
            get_string('pending_lmfeedback_col_manager', 'local_trainingfeedbacksystem'),
            get_string('pending_lmfeedback_col_course', 'local_trainingfeedbacksystem'),
            get_string('pending_lmfeedback_col_submitted', 'local_trainingfeedbacksystem'),
            get_string('pending_lmfeedback_col_due_date', 'local_trainingfeedbacksystem'),
        ]);

        // Default sort
        $this->sortable(true, 'student_submitted_at', SORT_DESC);
        $this->no_sorting('select');

        $this->collapsible(false);
        $this->pageable(true);
    }

    public function col_select($row) {
        $feedback_id = (int)$row->studentfbid;
        return '<input type="checkbox" name="selected_feedbacks[]" value="' . $feedback_id . '" class="feedback-checkbox">';
    }

    public function col_studentfbid($row) {
        return (int)$row->studentfbid;
    }

    public function col_userfullname($row) {
        $url = new \moodle_url('/user/profile.php', ['id' => $row->userid]);
        return \html_writer::link($url, s($row->userfullname));
    }

    public function col_managerfullname($row) {
        $url = new \moodle_url('/user/profile.php', ['id' => $row->managerid_dup]);
        return \html_writer::link($url, s($row->managerfullname));
    }

    public function col_coursename($row) {
        $url = new \moodle_url('/course/view.php', ['id' => $row->courseid_dup]);
        return \html_writer::link($url, s($row->coursename));
    }

    public function col_student_submitted_at($row) {
        return userdate((int)$row->student_submitted_at);
    }

    public function col_due_date($row) {
        $due_ts = (int)$row->due_date;
        $now = time();
        $is_overdue = $due_ts < $now;
        $date_str = userdate($due_ts);
        
        // Add visual indicator if overdue
        if ($is_overdue) {
            $days_overdue = ceil(($now - $due_ts) / 86400);
            return '<span style="color: #d9534f; font-weight: bold;">' . $date_str . '</span> <span class="badge badge-danger">(' . $days_overdue . 'd overdue)</span>';
        }
        return $date_str;
    }
}