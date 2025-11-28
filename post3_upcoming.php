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
 * 3-Month Reviews (Upcoming) Page
 *
 * @package    local_trainingfeedbacksystem
 * @copyright  2025 Adebare Showemmo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require('../../config.php');

require_login();

$context = context_system::instance();
$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/trainingfeedbacksystem/post3_upcoming.php'));
$PAGE->set_pagelayout('standard');
$PAGE->set_title('3-Month Reviews Upcoming');
$PAGE->set_heading(get_string('lm_section_post3_upcoming', 'local_trainingfeedbacksystem'));

// Include custom stylesheet
$PAGE->requires->css(new moodle_url('/local/trainingfeedbacksystem/style.css'));

require_once($CFG->libdir . '/tablelib.php');
require_once(__DIR__ . '/locallib.php');

global $DB, $USER;
$managerid = $USER->id;

// Fetch 3-month reviews
$post3_sql = "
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
    LEFT JOIN {tf_lm_post} lmp
           ON lmp.student_feedback_id = s.id
    WHERE sm.manager_userid = :managerid
      AND lmp.id IS NULL
    ORDER BY s.timecreated DESC
";
$post3_rows = $DB->get_records_sql($post3_sql, ['managerid' => $managerid]);

$now = time();
$post3_next = [];

foreach ($post3_rows as $r) {
    $due_ts = 0;
    if (function_exists('local_trainingfeedbacksystem_manager_due_ts')) {
        $due_ts = (int)local_trainingfeedbacksystem_manager_due_ts((int)$r->staffid, (int)$r->studentfbid, (int)$r->courseid);
    }
    $r->due_ts = $due_ts;
    if ($due_ts && $now < $due_ts) {
        $post3_next[] = $r; // Not yet due
    }
}

// Render
echo $OUTPUT->header();

if (empty($post3_next)) {
    echo html_writer::start_tag('div', ['class' => 'lts-empty-state']);
    echo html_writer::tag('div', '📅', ['class' => 'lts-empty-state-icon']);
    echo html_writer::tag('p', get_string('lm_none_post3_upcoming', 'local_trainingfeedbacksystem'), ['class' => 'lts-empty-state-text']);
    echo html_writer::end_tag('div');
} else {
    echo html_writer::start_tag('div', ['class' => 'lts-managed-staff-table']);
    $table = new html_table();
    $table->head = [
        get_string('col_user', 'local_trainingfeedbacksystem'),
        get_string('col_course', 'local_trainingfeedbacksystem'),
        get_string('col_post3_due_at', 'local_trainingfeedbacksystem'),
        get_string('col_status', 'local_trainingfeedbacksystem'),
    ];
    foreach ($post3_next as $row) {
        $stafflink  = html_writer::link(new moodle_url('/user/profile.php', ['id' => $row->staffid]), s($row->staffname));
        $courselink = html_writer::link(new moodle_url('/course/view.php', ['id' => $row->courseid]), s($row->coursename));
        $due        = $row->due_ts ? userdate((int)$row->due_ts) : '-';
        $badge      = html_writer::span(get_string('notdueyet', 'local_trainingfeedbacksystem'), 'badge badge-secondary');

        $table->data[] = [
            $stafflink,
            $courselink,
            $due,
            $badge,
        ];
    }
    echo html_writer::table($table);
    echo html_writer::end_tag('div');
}

echo $OUTPUT->footer();
