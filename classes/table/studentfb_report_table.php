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
 * Class studentfb_report_table
 *
 * @package    local_trainingfeedbacksystem
 * @copyright  2025 Adebare Showemmo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */



namespace local_trainingfeedbacksystem\table;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/tablelib.php');

class studentfb_report_table extends \table_sql {

    public function __construct(string $uniqueid) {
        parent::__construct($uniqueid);

        // Check if Line Manager Immediate Feedback is enabled
        // Default to true (1) if setting not found
        $enable_immediate = get_config('local_trainingfeedbacksystem', 'enable_manager_immediate_feedback');
        $enable_immediate = ($enable_immediate === false) ? 1 : (int)$enable_immediate;

        // Columns must match aliases selected in report.php.
        $columns = [
            'studentfbid',
            'userfullname',
            'managerfullname',
            'coursename',
            'timecreated',
        ];

        $headers = [
            get_string('col_id', 'local_trainingfeedbacksystem'),
            get_string('col_user', 'local_trainingfeedbacksystem'),
            get_string('col_manager', 'local_trainingfeedbacksystem'),
            get_string('col_course', 'local_trainingfeedbacksystem'),
            get_string('col_timecreated', 'local_trainingfeedbacksystem'),
        ];

        // Only add immediate_status column if enabled
        if ($enable_immediate) {
            $columns[] = 'immediate_status';   // Line Manager Immediate Feedback
            $headers[] = get_string('col_immediate_status', 'local_trainingfeedbacksystem');
        }

        // Always add 3-month feedback and actions columns
        $columns[] = 'post3_status';       // 3 Months Feedback Line Manager (date + badge)
        $columns[] = 'actions';

        $headers[] = get_string('col_post3_status', 'local_trainingfeedbacksystem');
        $headers[] = get_string('col_actions', 'local_trainingfeedbacksystem');

        $this->define_columns($columns);
        $this->define_headers($headers);

        // Default sort by the unambiguous alias provided in report.php.
        $this->sortable(true, 'timecreated', SORT_DESC);

        // Status/action columns aren’t sortable by SQL.
        $this->no_sorting('immediate_status');
        $this->no_sorting('post3_status');
        $this->no_sorting('actions');

        $this->collapsible(false);
        $this->pageable(true);
    }

    // ---- Column renderers ----

    public function col_studentfbid($row) {
        return (int)$row->studentfbid;
    }

    public function col_userfullname($row) {
        $url = new \moodle_url('/user/profile.php', ['id' => $row->userid]);
        return \html_writer::link($url, s($row->userfullname));
    }

    public function col_managerfullname($row) {
        $url = new \moodle_url('/user/profile.php', ['id' => $row->managerid]);
        return \html_writer::link($url, s($row->managerfullname));
    }

    public function col_coursename($row) {
        $url = new \moodle_url('/course/view.php', ['id' => $row->courseid]);
        return \html_writer::link($url, s($row->coursename));
    }

    public function col_timecreated($row) {
        // 'timecreated' is the alias of s.timecreated in report.php.
        return userdate((int)$row->timecreated);
    }

    // Optional helpers if you later show Q1/Q4 in report columns.
    public function col_question_1($row) {
        return $this->shorten((string)$row->question_1);
    }

    public function col_question_4($row) {
        $txt = '';
        if (!empty($row->question_4)) {
            $decoded = json_decode($row->question_4, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $txt = implode(' • ', array_filter(array_map('trim', $decoded)));
            } else {
                $txt = (string)$row->question_4;
            }
        }
        return $this->shorten($txt);
    }

    // "Line Manager Immediate Feedback"
    protected function col_immediate_status($row) {
        if (!empty($row->immediate_id)) {
            return \html_writer::span(get_string('submitted', 'local_trainingfeedbacksystem'), 'badge badge-success');
        }
        // Immediate is due as soon as the student submits.
        return \html_writer::span(get_string('due', 'local_trainingfeedbacksystem'), 'badge badge-warning');
    }

    // "3 Months Feedback Line Manager" — show due DATE + BADGE in the same column
    protected function col_post3_status($row) {
        global $CFG;
        require_once($CFG->dirroot . '/local/trainingfeedbacksystem/locallib.php');

        // Compute due date from helper (prefers completion time, else student submission).
        $duets = 0;
        if (function_exists('local_trainingfeedbacksystem_manager_due_ts')) {
            $duets = (int) local_trainingfeedbacksystem_manager_due_ts(
                (int)$row->userid,       // staff user id
                (int)$row->studentfbid,  // student feedback id
                (int)$row->courseid      // course id
            );
        }

        $datestr = $duets ? userdate($duets) : '-';

        // Already submitted?
        if (!empty($row->post3_id)) {
            $badge = \html_writer::span(get_string('submitted', 'local_trainingfeedbacksystem'), 'badge badge-success');
            return $datestr . ' &nbsp;&middot;&nbsp; ' . $badge;
        }

        // Not yet submitted: compare now with due ts.
        if ($duets > 0 && time() < $duets) {
            $badge = \html_writer::span(get_string('notdueyet', 'local_trainingfeedbacksystem'), 'badge badge-secondary');
            return $datestr . ' &nbsp;&middot;&nbsp; ' . $badge;
        }

        // Due (or unknown anchor -> treat as due).
        $badge = \html_writer::span(get_string('due', 'local_trainingfeedbacksystem'), 'badge badge-warning');
        return $datestr . ' &nbsp;&middot;&nbsp; ' . $badge;
    }

    public function col_actions($row) {
        $viewurl = new \moodle_url('/local/trainingfeedbacksystem/submission.php', ['id' => $row->studentfbid]);
        return \html_writer::link($viewurl, get_string('view'), ['class' => 'lts-dashboard-btn lts-dashboard-btn-white lts-btn-sm']);
    }

    // ---- Utils ----

    private function shorten(string $txt, int $len = 120): string {
        $txt = trim(strip_tags($txt));
        return \core_text::strlen($txt) > $len
            ? \core_text::substr($txt, 0, $len) . '…'
            : $txt;
    }
}
