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
 * Pending Line Manager Feedback - Bulk email page
 *
 * @package    local_trainingfeedbacksystem
 * @copyright  2025 Adebare Showemmo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require('../../config.php');

require_login();
$context = context_system::instance();
require_capability('local/trainingfeedbacksystem:viewreports', $context);

$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/trainingfeedbacksystem/pending_lmfeedback.php'));
$PAGE->set_pagelayout('report');
$PAGE->set_title('Pending Manager Feedback');
$PAGE->set_heading(get_string('pending_lmfeedback_heading', 'local_trainingfeedbacksystem'));

// Add breadcrumb navigation
$PAGE->navbar->add('Training Feedback System', new moodle_url('/local/trainingfeedbacksystem/index.php'));
$PAGE->navbar->add('Pending Reviews', new moodle_url('/local/trainingfeedbacksystem/pending_lmfeedback.php'));

use local_trainingfeedbacksystem\form\pending_lmfeedback_filters_form;
use local_trainingfeedbacksystem\table\pending_lmfeedback_table;

require_once($CFG->dirroot.'/local/trainingfeedbacksystem/classes/form/pending_lmfeedback_filters_form.php');
require_once($CFG->dirroot.'/local/trainingfeedbacksystem/classes/table/pending_lmfeedback_table.php');
require_once($CFG->libdir.'/tablelib.php');
require_once(__DIR__ . '/locallib.php');

// Include custom stylesheet
$PAGE->requires->css(new moodle_url('/local/trainingfeedbacksystem/style.css'));

echo $OUTPUT->header();

// Handle filters
$mform = new pending_lmfeedback_filters_form(null, []);
$filters = (object)[
    'courseid' => optional_param('courseid', 0, PARAM_INT),
    'manager'  => optional_param('manager', '', PARAM_RAW_TRIMMED),
    'user'     => optional_param('user', '', PARAM_RAW_TRIMMED),
    'dfrom'    => optional_param('dfrom', 0, PARAM_INT),
    'dto'      => optional_param('dto', 0, PARAM_INT),
];

if ($mform->is_submitted() && optional_param('reset', '', PARAM_RAW)) {
    redirect(new moodle_url($PAGE->url)); // Clear filters
}

$mform->set_data($filters);

// Display filters in a modern container
echo html_writer::start_tag('div', ['class' => 'lts-filters-section']);
$mform->display();
echo html_writer::end_tag('div');

// Build SQL (get all PENDING AND DUE LM post feedbacks)
global $DB;

$fields = "
    sf.id AS studentfbid,
    sf.userid AS staffid,
    sf.manager_userid AS managerid,
    sf.courseid,
    sf.timecreated AS student_submitted_at,
    
    u.id AS userid,
    ".$DB->sql_fullname('u.firstname','u.lastname')." AS userfullname,
    mu.id AS managerid_dup,
    ".$DB->sql_fullname('mu.firstname','mu.lastname')." AS managerfullname,
    c.id AS courseid_dup,
    c.fullname AS coursename,
    
    cc.timecompleted AS course_completion_time,
    
    CASE 
        WHEN cc.timecompleted IS NULL OR cc.timecompleted < sf.timecreated 
        THEN sf.timecreated + 7776000
        ELSE cc.timecompleted + 7776000
    END AS due_date";

$from = "
    {tf_studentfb} sf
    JOIN {user} u ON u.id = sf.userid
    JOIN {user} mu ON mu.id = sf.manager_userid
    JOIN {course} c ON c.id = sf.courseid
    LEFT JOIN {tf_lm_post} lp ON lp.student_feedback_id = sf.id
    LEFT JOIN {course_completions} cc ON cc.userid = sf.userid AND cc.course = sf.courseid
";

$where = "lp.id IS NULL"; // No LM post submitted yet

// Calculate 90 days (3 months) from the later of: student feedback date or course completion date
$ninety_days = 90 * 86400; // 90 days in seconds = 7776000
$now = time();

// WHERE condition: due date has passed
// Due date = MAX(sf.timecreated, cc.timecompleted) + 90 days
// We need: MAX(sf.timecreated, COALESCE(cc.timecompleted, sf.timecreated)) + 90 days <= NOW
$where .= " AND (
    CASE 
        WHEN cc.timecompleted IS NULL OR cc.timecompleted < sf.timecreated 
        THEN sf.timecreated + 7776000
        ELSE cc.timecompleted + 7776000
    END
) <= :now";

$params = [
    'now' => $now,
];

// Course filter
if (!empty($filters->courseid)) {
    $where .= " AND sf.courseid = :courseid";
    $params['courseid'] = $filters->courseid;
}

// Manager filter (email or numeric ID)
if ($filters->manager !== '') {
    if (is_numeric($filters->manager)) {
        $where .= " AND sf.manager_userid = :managerid";
        $params['managerid'] = (int)$filters->manager;
    } else {
        $where .= " AND mu.email = :manageremail";
        $params['manageremail'] = $filters->manager;
    }
}

// User filter (email or numeric ID)
if ($filters->user !== '') {
    if (is_numeric($filters->user)) {
        $where .= " AND sf.userid = :userid";
        $params['userid'] = (int)$filters->user;
    } else {
        $where .= " AND u.email = :useremail";
        $params['useremail'] = $filters->user;
    }
}

// Date range (inclusive) on student submission time
if (!empty($filters->dfrom)) {
    $where .= " AND sf.timecreated >= :dfrom";
    $params['dfrom'] = $filters->dfrom;
}
if (!empty($filters->dto)) {
    $where .= " AND sf.timecreated < :dto";
    $params['dto'] = $filters->dto + DAYSECS;
}

// Table
$table = new pending_lmfeedback_table('trainingfeedback_pending_lmfeedback');
$baseurl = new moodle_url($PAGE->url);
$table->set_sql($fields, $from, $where, $params);
$table->define_baseurl($baseurl);

// Wrap table in form for bulk actions
echo '<form id="pending_lmfeedback_form" method="post" action="' . new moodle_url('/local/trainingfeedbacksystem/send_pending_reminders.php') . '">';
echo '<input type="hidden" name="sesskey" value="' . sesskey() . '">';

// Output table
echo html_writer::start_tag('div', ['class' => 'lts-managed-staff-table']);
$table->out(50, true);
echo html_writer::end_tag('div');

// Bulk action section
echo html_writer::start_tag('div', ['class' => 'lts-bulk-actions']);
echo html_writer::tag('button', get_string('pending_lmfeedback_send_selected', 'local_trainingfeedbacksystem'), 
    ['type' => 'submit', 'class' => 'lts-dashboard-btn lts-dashboard-btn-primary', 'id' => 'send_btn']);
echo html_writer::tag('span', '(0 selected)', ['class' => 'lts-bulk-actions-count', 'id' => 'selected_count']);
echo html_writer::end_tag('div');

echo '</form>';

// Add JavaScript for checkbox handling
echo $OUTPUT->footer();

// Inline JavaScript for checkbox management
echo '<script>
document.addEventListener("DOMContentLoaded", function() {
    const selectAllCheckbox = document.getElementById("select_all");
    const checkboxes = document.querySelectorAll(".feedback-checkbox");
    const selectedCountSpan = document.getElementById("selected_count");
    const sendBtn = document.getElementById("send_btn");
    const form = document.getElementById("pending_lmfeedback_form");

    // Select all checkbox handler
    if (selectAllCheckbox) {
        selectAllCheckbox.addEventListener("change", function() {
            checkboxes.forEach(checkbox => {
                checkbox.checked = this.checked;
            });
            updateSelectedCount();
        });
    }

    // Individual checkbox handlers
    checkboxes.forEach(checkbox => {
        checkbox.addEventListener("change", function() {
            updateSelectedCount();
            // Update select all checkbox state
            if (selectAllCheckbox) {
                selectAllCheckbox.checked = Array.from(checkboxes).every(cb => cb.checked);
            }
        });
    });

    // Update selected count display
    function updateSelectedCount() {
        const selected = document.querySelectorAll(".feedback-checkbox:checked").length;
        selectedCountSpan.textContent = "(" + selected + " selected)";
        sendBtn.disabled = selected === 0;
    }

    // Form submission handler - ensure checked boxes are included
    if (form) {
        form.addEventListener("submit", function(e) {
            const selected = document.querySelectorAll(".feedback-checkbox:checked").length;
            if (selected === 0) {
                e.preventDefault();
                alert("' . get_string('pending_lmfeedback_no_selected', 'local_trainingfeedbacksystem') . '");
                return false;
            }
            // Form will naturally submit with checked checkboxes
            return true;
        });
    }

    // Initial state
    updateSelectedCount();
});
</script>';
