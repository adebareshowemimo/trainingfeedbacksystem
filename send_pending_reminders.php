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
 * Queue reminder emails for pending line manager feedbacks
 *
 * @package    local_trainingfeedbacksystem
 * @copyright  2025 Adebare Showemmo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require('../../config.php');
require_login();

$context = context_system::instance();
// Check admin or manager role
if (!is_siteadmin() && !has_capability('moodle/site:config', $context)) {
    die("Access denied");
}

// Verify session key
require_sesskey();

// Get selected feedback IDs from POST
$selected_feedbacks = optional_param_array('selected_feedbacks', [], PARAM_INT);

if (empty($selected_feedbacks)) {
    redirect(new moodle_url('/local/trainingfeedbacksystem/pending_lmfeedback.php'), 
        get_string('pending_lmfeedback_no_selected', 'local_trainingfeedbacksystem'), 
        \core\output\notification::NOTIFY_ERROR);
}

global $DB;

$queued_count = 0;
$failed_count = 0;

// Queue reminder email task for each selected feedback
foreach ($selected_feedbacks as $studentfbid) {
    $studentfbid = (int)$studentfbid;
    
    // Get student feedback record
    $submission = $DB->get_record('tf_studentfb', ['id' => $studentfbid]);
    if (!$submission) {
        $failed_count++;
        continue;
    }

    try {
        // Queue the pending LM reminder adhoc task (bulk action)
        // This task sends ONLY to the line manager using the 3-month reminder template
        $task = new \local_trainingfeedbacksystem\task\send_pending_lm_reminder();
        $task->set_custom_data([
            'student_feedback_id' => $studentfbid,
        ]);
        \core\task\manager::queue_adhoc_task($task);
        $queued_count++;
    } catch (\Exception $e) {
        $failed_count++;
        mtrace('Error queuing email for feedback ' . $studentfbid . ': ' . $e->getMessage());
    }
}

$message = get_string('pending_lmfeedback_send_success', 'local_trainingfeedbacksystem', $queued_count);
if ($failed_count > 0) {
    $message .= ' (' . $failed_count . ' failed to queue)';
}

redirect(new moodle_url('/local/trainingfeedbacksystem/pending_lmfeedback.php'), 
    $message, 
    \core\output\notification::NOTIFY_SUCCESS);
