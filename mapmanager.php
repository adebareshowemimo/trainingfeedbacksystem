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
 * TODO describe file manager_mapping
 *
 * @package    local_trainingfeedbacksystem
 * @copyright  2025 Adebare Showemmo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */


require('../../config.php');
require_once($CFG->libdir . '/formslib.php');
require_once($CFG->libdir . '/tablelib.php');

require_login();
require_capability('moodle/site:config', context_system::instance());

$PAGE->set_context(context_system::instance());
$PAGE->set_url(new moodle_url('/local/trainingfeedbacksystem/mapmanager.php'));
$PAGE->set_pagelayout('report');
$PAGE->set_title('Map Staff to Managers');
$PAGE->set_heading('Map Staff to Line Manager');

// Add breadcrumb navigation
$PAGE->navbar->add('Training Feedback System', new moodle_url('/local/trainingfeedbacksystem/index.php'));
$PAGE->navbar->add('Map Staff to Managers', new moodle_url('/local/trainingfeedbacksystem/mapmanager.php'));

// Include custom stylesheet
$PAGE->requires->css(new moodle_url('/local/trainingfeedbacksystem/style.css'));

$editid = optional_param('editid', 0, PARAM_INT);
$deleteid = optional_param('deleteid', 0, PARAM_INT);
$search = optional_param('search', '', PARAM_RAW);
$download = optional_param('download', '', PARAM_ALPHA);
$perpage = optional_param('perpage', 20, PARAM_INT);

if ($deleteid) {
    require_sesskey();
    $DB->delete_records('tf_staffmanagers', ['id' => $deleteid]);
    redirect(new moodle_url('/local/trainingfeedbacksystem/mapmanager.php'), 'Mapping deleted successfully.', 2);
}

class trainingfeedback_mapmanager_form extends moodleform {
    public function definition() {
        global $DB;
        $mform = $this->_form;
        $editid = optional_param('editid', 0, PARAM_INT);

        $users = $DB->get_records_sql_menu(
            "SELECT id, CONCAT(firstname, ' ', lastname, ' (', email, ')') AS name FROM {user} WHERE deleted = 0 ORDER BY lastname ASC"
        );

        $mform->addElement('autocomplete', 'userid', 'Select Staff', $users);
        $mform->setType('userid', PARAM_INT);
        $mform->addRule('userid', null, 'required');

        $mform->addElement('autocomplete', 'manager_userid', 'Select Line Manager', $users);
        $mform->setType('manager_userid', PARAM_INT);
        $mform->addRule('manager_userid', null, 'required');

        $mform->addElement('hidden', 'editid', $editid);
        $mform->setType('editid', PARAM_INT);

        $this->add_action_buttons(true, $editid ? 'Update Mapping' : 'Map Line Manager');
    }
}

$mform = new trainingfeedback_mapmanager_form();

if ($mform->is_cancelled()) {
    redirect(new moodle_url('/local/trainingfeedbacksystem/mapmanager.php'));
} else if ($data = $mform->get_data()) {
    $record = new stdClass();
    $record->userid = $data->userid;
    $record->manager_userid = $data->manager_userid;
    $record->timemodified = time();

    $existing = $DB->get_record('tf_staffmanagers', ['userid' => $data->userid]);

    if (!empty($data->editid)) {
        $record->id = $data->editid;
        $DB->update_record('tf_staffmanagers', $record);
    } else if ($existing) {
        $record->id = $existing->id;
        $DB->update_record('tf_staffmanagers', $record);
    } else {
        $record->timecreated = time();
        $DB->insert_record('tf_staffmanagers', $record);
    }

    redirect(new moodle_url('/local/trainingfeedbacksystem/mapmanager.php'), 'Mapping saved successfully.', 3);
}

// Set up download before any output
$download = optional_param('download', '', PARAM_ALPHA);

// Setup table with download capabilities
$table = new flexible_table('trainingfeedback_map_table');
$table->define_columns(['staffname', 'managername', 'action']);
$table->define_headers(['Staff', 'Line Manager', 'Action']);
$table->define_baseurl($PAGE->url);
$table->set_attribute('class', 'lts-managed-staff-table generaltable generalbox');
$table->sortable(true, 'staffname');
$table->pageable(true);
$table->is_downloadable(true);
$table->show_download_buttons_at([TABLE_P_BOTTOM]);
$table->setup();

// Get data for table
$where = "";
$params = [];
if (!empty($search)) {
    $where = "WHERE (s.firstname LIKE ? OR s.lastname LIKE ? OR s.email LIKE ? OR m.firstname LIKE ? OR m.lastname LIKE ? OR m.email LIKE ?)";
    for ($i = 0; $i < 3; $i++) {
        $params[] = "%$search%";
        $params[] = "%$search%";
    }
}

$totalcount = $DB->count_records_sql("SELECT COUNT(1)
    FROM {tf_staffmanagers} sm
    JOIN {user} s ON sm.userid = s.id
    JOIN {user} m ON sm.manager_userid = m.id
    $where", $params);

$table->pagesize($perpage, $totalcount);
$page = $table->get_page_start();
$sort = $table->get_sql_sort() ?: "s.lastname ASC";
$limit = (int)$perpage;
$offset = (int)$page;

$sql = "SELECT sm.id,
    CONCAT(s.firstname, ' ', s.lastname, ' (', s.email, ')') AS staffname,
    CONCAT(m.firstname, ' ', m.lastname, ' (', m.email, ')') AS managername
    FROM {tf_staffmanagers} sm
    JOIN {user} s ON sm.userid = s.id
    JOIN {user} m ON sm.manager_userid = m.id
    $where
    ORDER BY $sort
    LIMIT $limit OFFSET $offset";

$mappings = $DB->get_records_sql($sql, $params);

// Check if downloading BEFORE output
if ($table->is_downloading($download, 'line_manager_mapping', 'Line Manager Mappings')) {
    foreach ($mappings as $map) {
        $table->add_data([$map->staffname, $map->managername, '']);
    }
    $table->finish_output();
    exit;
}

// Now output the header
echo $OUTPUT->header();

echo html_writer::start_div('lts-filters-section');

if ($editid) {
    $existing = $DB->get_record('tf_staffmanagers', ['id' => $editid]);
    if ($existing) {
        $mform->set_data($existing);
    }
}
$mform->display();

echo html_writer::end_div();

$uploadurl = new moodle_url('/local/trainingfeedbacksystem/uploadmapping.php');
echo html_writer::div(
    html_writer::link($uploadurl, '📤 Bulk Upload via CSV', ['class' => 'lts-dashboard-btn lts-dashboard-btn-primary']),
    'lts-upload-section'
);

echo html_writer::start_tag('form', ['method' => 'get', 'action' => $PAGE->url]);
echo html_writer::start_div('lts-filters-section');
echo html_writer::empty_tag('input', [
    'type' => 'text',
    'name' => 'search',
    'value' => s($search),
    'placeholder' => 'Search by staff or manager name/email',
    'class' => 'form-control mr-2'
]);

$options = [10 => 10, 20 => 20, 50 => 50, 100 => 100, 200 => 200, 500 => 500];
echo html_writer::select($options, 'perpage', $perpage, false, ['class' => 'form-control mr-2']);
echo html_writer::empty_tag('input', [
    'type' => 'submit',
    'value' => 'Apply',
    'class' => 'lts-dashboard-btn lts-dashboard-btn-primary'
]);
echo html_writer::end_div();
echo html_writer::end_tag('form');
foreach ($mappings as $map) {
    $editurl = new moodle_url('/local/trainingfeedbacksystem/mapmanager.php', ['editid' => $map->id]);
    $deleteurl = new moodle_url('/local/trainingfeedbacksystem/mapmanager.php', [
        'deleteid' => $map->id,
        'sesskey' => sesskey()
    ]);

    $editbtn = html_writer::link($editurl, 'Edit', ['class' => 'lts-dashboard-btn lts-dashboard-btn-white lts-btn-sm']);
    $deletebtn = html_writer::link(
        $deleteurl,
        'Delete',
        [
            'class' => 'lts-dashboard-btn lts-dashboard-btn-danger lts-btn-sm',
            'onclick' => "return confirm('Are you sure you want to delete this mapping?');"
        ]
    );

    $table->add_data([$map->staffname, $map->managername, $editbtn . ' ' . $deletebtn]);
}

$table->finish_output();
echo $OUTPUT->footer();
