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
 * TODO describe file report
 *
 * @package    local_trainingfeedbacksystem
 * @copyright  2025 Adebare Showemmo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */



// local/trainingfeedbacksystem/report.php

require('../../config.php');

require_login();
$context = context_system::instance();
require_capability('local/trainingfeedbacksystem:viewreports', $context);

$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/trainingfeedbacksystem/report.php'));
$PAGE->set_pagelayout('report');
$PAGE->set_title(get_string('report_heading', 'local_trainingfeedbacksystem'));
$PAGE->set_heading(get_string('report_heading', 'local_trainingfeedbacksystem'));

// Add breadcrumb navigation
$PAGE->navbar->add('Training Feedback System', new moodle_url('/local/trainingfeedbacksystem/index.php'));
$PAGE->navbar->add('Reports', new moodle_url('/local/trainingfeedbacksystem/report.php'));

// Include custom stylesheet
$PAGE->requires->css(new moodle_url('/local/trainingfeedbacksystem/style.css'));

use local_trainingfeedbacksystem\form\reportfilters_form;
use local_trainingfeedbacksystem\table\studentfb_report_table;

require_once($CFG->dirroot.'/local/trainingfeedbacksystem/classes/form/reportfilters_form.php');
require_once($CFG->dirroot.'/local/trainingfeedbacksystem/classes/table/studentfb_report_table.php');
require_once($CFG->libdir.'/tablelib.php');
require_once(__DIR__ . '/locallib.php'); // use helper functions inside your table renderer if needed

echo $OUTPUT->header();

// Handle filters.
$mform = new reportfilters_form(null, []);
$filters = (object)[
    'courseid' => optional_param('courseid', 0, PARAM_INT),
    'manager'  => optional_param('manager', '', PARAM_RAW_TRIMMED),
    'user'     => optional_param('user', '', PARAM_RAW_TRIMMED),
    'dfrom'    => optional_param('dfrom', 0, PARAM_INT),
    'dto'      => optional_param('dto', 0, PARAM_INT),
    'q'        => optional_param('q', '', PARAM_RAW_TRIMMED),
];
$showall = optional_param('showall', 0, PARAM_BOOL);

if ($mform->is_submitted() && optional_param('reset', '', PARAM_RAW)) {
    redirect(new moodle_url($PAGE->url)); // Clear filters.
}

$mform->set_data($filters);

// Display filters in a modern container
echo html_writer::start_tag('div', ['class' => 'lts-filters-section']);
$mform->display();
echo html_writer::end_tag('div');

// Toggle button: View complete report / Back to paginated view (preserve filters).
$keep = [
    'courseid' => $filters->courseid,
    'manager'  => $filters->manager,
    'user'     => $filters->user,
    'dfrom'    => $filters->dfrom,
    'dto'      => $filters->dto,
    'q'        => $filters->q,
];
$toggleurl = new moodle_url($PAGE->url, $keep + ['showall' => $showall ? 0 : 1]);
echo html_writer::div(
    html_writer::link(
        $toggleurl,
        $showall ? get_string('view_paginated', 'local_trainingfeedbacksystem')
                 : get_string('view_fullreport', 'local_trainingfeedbacksystem'),
        ['class' => 'lts-dashboard-btn lts-dashboard-btn-primary']
    ),
    'lts-report-toggle'
);

// =====================
// Build SQL (no due logic in SQL)
// =====================
global $DB;

// IMPORTANT: We alias s.timecreated AS timecreated to avoid "ambiguous" ORDER BY.
$fields = "
    -- Student submission
    s.id AS studentfbid,
    s.userid AS staffid,
    s.manager_userid AS immed_managerid,
    s.courseid,
    s.timecreated AS timecreated,            -- <= unambiguous default sort alias
    s.timecreated AS student_submitted_at,

    -- A couple of student answers you already show
    s.question_1,
    s.question_4,

    -- People / course
    u.id AS userid,
    ".$DB->sql_fullname('u.firstname','u.lastname')." AS userfullname,
    mu.id AS managerid,
    ".$DB->sql_fullname('mu.firstname','mu.lastname')." AS managerfullname,
    c.id AS courseid_dup,
    c.fullname AS coursename,

    -- Immediate manager feedback presence (submitted or not)
    mf.id AS immediate_id,
    mf.timecreated AS immediate_timecreated,

    -- 3-month post-programme presence (submitted or not)
    lmp.id AS post3_id,
    lmp.timecreated AS post3_timecreated
";

$from = "
    {tf_studentfb} s
    JOIN {user}   u  ON u.id  = s.userid
    JOIN {user}   mu ON mu.id = s.manager_userid
    JOIN {course} c  ON c.id  = s.courseid

    LEFT JOIN {tf_managerfb} mf
           ON mf.staff_userid   = s.userid
          AND mf.manager_userid = s.manager_userid
          AND mf.courseid       = s.courseid

    LEFT JOIN {tf_lm_post} lmp
           ON lmp.student_feedback_id = s.id
";

$where  = "1=1";
$params = [];

// Course filter.
if (!empty($filters->courseid)) {
    $where .= " AND s.courseid = :courseid";
    $params['courseid'] = $filters->courseid;
}

// Manager filter (email or numeric ID).
if ($filters->manager !== '') {
    if (is_numeric($filters->manager)) {
        $where .= " AND s.manager_userid = :managerid";
        $params['managerid'] = (int)$filters->manager;
    } else {
        $where .= " AND mu.email = :manageremail";
        $params['manageremail'] = $filters->manager;
    }
}

// User filter (email or numeric ID).
if ($filters->user !== '') {
    if (is_numeric($filters->user)) {
        $where .= " AND s.userid = :userid";
        $params['userid'] = (int)$filters->user;
    } else {
        $where .= " AND u.email = :useremail";
        $params['useremail'] = $filters->user;
    }
}

// Date range (inclusive) on student submission time.
if (!empty($filters->dfrom)) {
    $where .= " AND s.timecreated >= :dfrom";
    $params['dfrom'] = $filters->dfrom;
}
if (!empty($filters->dto)) {
    // Add 24h to include the whole day.
    $where .= " AND s.timecreated < :dto";
    $params['dto'] = $filters->dto + DAYSECS;
}

// Text search inside long answers (Q1..Q8). Use LIKE safely.
if ($filters->q !== '') {
    $like = $DB->sql_like('s.question_1', ':q', false, false) . ' OR ' .
            $DB->sql_like('s.question_2', ':q', false, false) . ' OR ' .
            $DB->sql_like('s.question_3', ':q', false, false) . ' OR ' .
            $DB->sql_like('s.question_4', ':q', false, false) . ' OR ' .
            $DB->sql_like('s.question_5', ':q', false, false) . ' OR ' .
            $DB->sql_like('s.question_6_b', ':q', false, false) . ' OR ' .
            $DB->sql_like('s.question_7', ':q', false, false) . ' OR ' .
            $DB->sql_like('s.question_8', ':q', false, false);
    $where .= " AND ($like)";
    $params['q'] = '%'.$filters->q.'%';
}

// Table (supports download).
$download = optional_param('download', '', PARAM_ALPHA);
$table = new studentfb_report_table('tf_studentfb_report');
$table->is_downloading($download, 'trainingfeedback_report', 'trainingfeedback_report');

// Preserve filters & toggle in baseurl so sorting/paging keep state.
$baseurl = new moodle_url($PAGE->url, $keep + ['showall' => $showall]);
$table->set_sql($fields, $from, $where, $params);
$table->define_baseurl($baseurl);

// Output (let your table class do the rest; it can call locallib helpers if desired).
if (!$table->is_downloading()) {
    $table->out($showall ? 0 : 50, true);
} else {
    $table->out(0, false);
}

echo $OUTPUT->footer();
