<?php
require('../../config.php');
require_login();

if (!is_siteadmin()) {
    die("Admin only");
}

global $DB;

?>
<!DOCTYPE html>
<html>
<head>
    <title>Reminder Task Check</title>
    <style>
        body { font-family: Arial; margin: 20px; }
        .box { border: 1px solid #ccc; padding: 15px; margin: 10px 0; background: #f9f9f9; }
        .success { color: green; }
        .warning { color: orange; }
        .error { color: red; }
        h2 { border-bottom: 2px solid #333; padding-bottom: 10px; }
    </style>
</head>
<body>

<h1>Reminder Task Execution Report</h1>

<?php

// Check settings
$run_now = (int)get_config('local_trainingfeedbacksystem', 'lmpost_reminder_run_now');
$limit = (int)get_config('local_trainingfeedbacksystem', 'lmpost_reminder_limit');
$hours = (int)get_config('local_trainingfeedbacksystem', 'lmpost_reminder_every_hours');
$last_run = (int)get_config('local_trainingfeedbacksystem', 'lmpost_reminder_last_run');

?>

<div class="box">
    <h2>Current Settings</h2>
    <p><strong>Run now:</strong> <span class="<?= $run_now ? 'success' : 'warning' ?>"><? echo $run_now ? "✓ YES (ENABLED)" : "✗ NO (disabled)"; ?></span></p>
    <p><strong>Max reminders per run:</strong> <?= $limit ? $limit : 10 ?></p>
    <p><strong>Min hours between runs:</strong> <?= $hours ? $hours : 6 ?></p>
    <p><strong>Last run:</strong> <?= $last_run ? date('Y-m-d H:i:s', $last_run) : '<span class="warning">Never</span>' ?></p>
</div>

<?php

// Check pending feedbacks
$pending_count = $DB->count_records_sql("
    SELECT COUNT(*)
    FROM {tf_studentfb} sf
    LEFT JOIN {tf_lm_post} lp ON lp.student_feedback_id = sf.id
    WHERE lp.id IS NULL
");

?>

<div class="box">
    <h2>Pending Feedbacks</h2>
    <p><strong>Total pending (no LM post yet):</strong> <span class="<?= $pending_count > 0 ? 'warning' : 'success' ?>"><?= $pending_count ?></span></p>
</div>

<?php

// Check email log
$logs = $DB->get_records('tf_email_log', ['category' => 'pending-lm-reminder'], 'timecreated DESC', '*', 0, 10);

?>

<div class="box">
    <h2>Email Log - Pending-LM-Reminder Sends</h2>
    <?php if (count($logs) > 0): ?>
        <table border="1" cellpadding="10" style="width: 100%; border-collapse: collapse;">
            <tr style="background: #f0f0f0;">
                <th>To (Email)</th>
                <th>Status</th>
                <th>Sent Time</th>
                <th>Subject (preview)</th>
            </tr>
            <?php foreach ($logs as $log): ?>
                <tr>
                    <td><?= htmlspecialchars($log->email) ?></td>
                    <td><span class="<?= $log->status === 'sent' ? 'success' : 'error' ?>"><?= $log->status ?></span></td>
                    <td><?= date('Y-m-d H:i:s', $log->timecreated) ?></td>
                    <td><?= htmlspecialchars(substr($log->subject, 0, 80)) ?>...</td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php else: ?>
        <p><span class="warning">No pending-lm-reminder emails found in log yet.</span></p>
    <?php endif; ?>
</div>

<?php

// List pending feedbacks
$pending = $DB->get_records_sql("
    SELECT sf.id, sf.userid, sf.manager_userid, sf.courseid, sf.timecreated,
           u.email as staff_email, mu.email as manager_email, c.fullname
    FROM {tf_studentfb} sf
    LEFT JOIN {tf_lm_post} lp ON lp.student_feedback_id = sf.id
    LEFT JOIN {user} u ON u.id = sf.userid
    LEFT JOIN {user} mu ON mu.id = sf.manager_userid
    LEFT JOIN {course} c ON c.id = sf.courseid
    WHERE lp.id IS NULL
    ORDER BY sf.timecreated ASC
    LIMIT 10
");

?>

<div class="box">
    <h2>First 10 Pending Feedbacks</h2>
    <?php if (count($pending) > 0): ?>
        <table border="1" cellpadding="10" style="width: 100%; border-collapse: collapse;">
            <tr style="background: #f0f0f0;">
                <th>FB ID</th>
                <th>Staff</th>
                <th>Manager</th>
                <th>Course</th>
                <th>Submitted</th>
                <th>Due Date</th>
                <th>Status</th>
            </tr>
            <?php foreach ($pending as $fb): ?>
                <?php 
                    $due_ts = $fb->timecreated + (90 * 86400);
                    $is_due = $due_ts < time();
                ?>
                <tr>
                    <td><?= $fb->id ?></td>
                    <td><?= htmlspecialchars($fb->staff_email) ?></td>
                    <td><?= htmlspecialchars($fb->manager_email) ?></td>
                    <td><?= htmlspecialchars(substr($fb->fullname, 0, 30)) ?></td>
                    <td><?= date('Y-m-d H:i', $fb->timecreated) ?></td>
                    <td><?= date('Y-m-d H:i', $due_ts) ?></td>
                    <td><span class="<?= $is_due ? 'error' : 'warning' ?>"><?= $is_due ? 'OVERDUE' : 'Future' ?></span></td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php else: ?>
        <p>No pending feedbacks found.</p>
    <?php endif; ?>
</div>

</body>
</html>
<?php
