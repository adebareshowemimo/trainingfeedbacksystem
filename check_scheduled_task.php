<?php
require('../../config.php');
global $DB;

echo "=== SCHEDULED TASK: lmpost_due_reminder ===\n\n";

$task = $DB->get_record('task_scheduled', ['classname' => '\\local_trainingfeedbacksystem\\task\\lmpost_due_reminder']);

if ($task) {
    echo "✓ Task found in database!\n\n";
    echo "Status:\n";
    echo "  Disabled: " . ($task->disabled ? "YES (DISABLED)" : "NO (ENABLED)") . "\n";
    echo "\nSchedule:\n";
    echo "  Day of Week: " . $task->dayofweek . " (0=Sunday, 1=Monday, ..., 6=Saturday, *=every day)\n";
    echo "  Hour: " . $task->hour . "\n";
    echo "  Minute: " . $task->minute . "\n";
    echo "\nExecution:\n";
    echo "  Last run: " . ($task->lastruntime ? date('Y-m-d H:i:s', $task->lastruntime) : 'Never') . "\n";
    echo "  Next run: " . ($task->nextruntime ? date('Y-m-d H:i:s', $task->nextruntime) : 'Not scheduled') . "\n";
    echo "  Fails: " . $task->faildelay . "\n";
} else {
    echo "✗ Task NOT found in database!\n";
    echo "The task may not have been registered yet.\n";
    echo "Run: php admin/cli/maintenance.php --enable\n";
}

// Check settings
echo "\n=== REMINDER SETTINGS ===\n\n";
$limit = (int)get_config('local_trainingfeedbacksystem', 'lmpost_reminder_limit');
$hours = (int)get_config('local_trainingfeedbacksystem', 'lmpost_reminder_every_hours');
$last_run = (int)get_config('local_trainingfeedbacksystem', 'lmpost_reminder_last_run');

echo "Limit per run: " . ($limit ? $limit : 10) . " items\n";
echo "Min hours between runs: " . ($hours ? $hours : 6) . " hours\n";
echo "Last run: " . ($last_run ? date('Y-m-d H:i:s', $last_run) : 'Never') . "\n";

if ($last_run) {
    $hours_since = round((time() - $last_run) / 3600, 2);
    echo "Hours since last run: " . $hours_since . " hours\n";
}
