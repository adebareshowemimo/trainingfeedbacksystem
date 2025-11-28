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
 * Data Transform Page - Load and display CSV data
 *
 * @package    local_trainingfeedbacksystem
 * @copyright  2025 Adebare Showemmo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require('../../config.php');
require_once($CFG->libdir . '/tablelib.php');

// Require login.
require_login();

// Page setup.
$PAGE->set_context(context_system::instance());
$PAGE->set_url(new moodle_url('/local/trainingfeedbacksystem/data_transform.php'));
$PAGE->set_title('Data Transform - Load CSV');
$PAGE->set_heading('Data Transform - Load CSV Data');
$PAGE->requires->css(new moodle_url('/local/trainingfeedbacksystem/style.css'));

// Add breadcrumbs.
$PAGE->navbar->add('Training Feedback', new moodle_url('/local/trainingfeedbacksystem/index.php'));
$PAGE->navbar->add('Data Transform', $PAGE->url);

echo $OUTPUT->header();

// =====================
// Load CSV Data
// =====================
$csvfile = __DIR__ . '/data/comple.csv';

if (!file_exists($csvfile)) {
    echo $OUTPUT->notification('CSV file not found: ' . $csvfile, 'error');
    echo $OUTPUT->footer();
    exit;
}

// Open and read CSV.
$fh = fopen($csvfile, 'r');
if (!$fh) {
    echo $OUTPUT->notification('Unable to open CSV file.', 'error');
    echo $OUTPUT->footer();
    exit;
}

// Read header.
$headers = fgetcsv($fh);
if (!$headers) {
    echo $OUTPUT->notification('Unable to read CSV header.', 'error');
    fclose($fh);
    echo $OUTPUT->footer();
    exit;
}

// Read first 10 data rows.
$rows = [];
$count = 0;
while (($row = fgetcsv($fh)) && $count < 10) {
    $rows[] = $row;
    $count++;
}
fclose($fh);

?>

<div class="lts-container">
    
    <div class="lts-page-header">
        <h1>CSV Data Preview</h1>
        <p class="lts-subtitle">Displaying first 10 records from comple.csv</p>
    </div>

    <div class="lts-card">
        <div class="lts-card-header">
            <h2>Data Records</h2>
            <span class="badge badge-info"><?php echo count($rows); ?> rows</span>
        </div>
        
        <div class="lts-table-wrapper">
            <table class="lts-table">
                <thead>
                    <tr>
                        <th class="lts-col-narrow">#</th>
                        <th>Course</th>
                        <th>Email</th>
                        <th>Line Manager</th>
                        <th>Organization</th>
                        <th>Start Date</th>
                        <th>End Date</th>
                        <th>Q1: What did you learn?</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $idx => $row): ?>
                        <tr>
                            <td class="lts-col-narrow">
                                <strong><?php echo ($idx + 1); ?></strong>
                            </td>
                            <td>
                                <?php echo htmlspecialchars($row[0] ?? '', ENT_QUOTES); ?>
                            </td>
                            <td>
                                <a href="mailto:<?php echo htmlspecialchars($row[1] ?? '', ENT_QUOTES); ?>">
                                    <?php echo htmlspecialchars($row[1] ?? '', ENT_QUOTES); ?>
                                </a>
                            </td>
                            <td>
                                <?php echo htmlspecialchars($row[2] ?? '', ENT_QUOTES); ?>
                            </td>
                            <td>
                                <?php echo htmlspecialchars($row[3] ?? '', ENT_QUOTES); ?>
                            </td>
                            <td>
                                <?php echo htmlspecialchars($row[4] ?? '', ENT_QUOTES); ?>
                            </td>
                            <td>
                                <?php echo htmlspecialchars($row[5] ?? '', ENT_QUOTES); ?>
                            </td>
                            <td>
                                <small><?php 
                                    $q1 = $row[6] ?? '';
                                    echo htmlspecialchars(substr($q1, 0, 100), ENT_QUOTES) . (strlen($q1) > 100 ? '...' : ''); 
                                ?></small>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Raw Data Preview -->
    <div class="lts-card">
        <div class="lts-card-header">
            <h2>Raw Data Preview (First 3 Records)</h2>
        </div>
        
        <div style="padding: 15px;">
            <pre style="background: #f5f5f5; padding: 15px; border-radius: 5px; overflow-x: auto; font-size: 12px;">
<?php
for ($i = 0; $i < min(3, count($rows)); $i++) {
    echo "Record " . ($i + 1) . ":\n";
    echo "======================\n";
    foreach ($headers as $idx => $header) {
        $value = $rows[$i][$idx] ?? '';
        $value = substr($value, 0, 100);
        echo $header . ": " . htmlspecialchars($value) . "\n";
    }
    echo "\n";
}
?>
            </pre>
        </div>
    </div>

    <!-- Statistics -->
    <div class="lts-card">
        <div class="lts-card-header">
            <h2>CSV Statistics</h2>
        </div>
        
        <div class="lts-stats-grid">
            <div class="lts-stat-card">
                <div class="lts-stat-label">Total Columns</div>
                <div class="lts-stat-value"><?php echo count($headers); ?></div>
            </div>
            <div class="lts-stat-card">
                <div class="lts-stat-label">Preview Rows</div>
                <div class="lts-stat-value"><?php echo count($rows); ?></div>
            </div>
            <div class="lts-stat-card">
                <div class="lts-stat-label">File Path</div>
                <div class="lts-stat-value" style="font-size: 12px; word-break: break-all;">
                    <?php echo htmlspecialchars($csvfile); ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Column Headers -->
    <div class="lts-card">
        <div class="lts-card-header">
            <h2>CSV Column Headers</h2>
        </div>
        
        <div style="padding: 15px;">
            <ol>
                <?php foreach ($headers as $header): ?>
                    <li><strong><?php echo htmlspecialchars($header); ?></strong></li>
                <?php endforeach; ?>
            </ol>
        </div>
    </div>

    <!-- Column Mapping: CSV Headers to tf_studentfb Table -->
    <div class="lts-card">
        <div class="lts-card-header">
            <h2>CSV Headers to tf_studentfb Column Mapping</h2>
        </div>
        
        <div class="lts-table-wrapper">
            <table class="lts-table">
                <thead>
                    <tr>
                        <th style="width: 50%;">CSV Header (Column Name)</th>
                        <th style="width: 50%;">tf_studentfb Table Column</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><strong>Course id</strong></td>
                        <td><code>courseid</code></td>
                    </tr>
                    <tr>
                        <td><strong>Email</strong></td>
                        <td>⚠️ Requires user lookup (userid)</td>
                    </tr>
                    <tr>
                        <td><strong>Line Manager</strong></td>
                        <td>⚠️ Requires user lookup (manager_userid)</td>
                    </tr>
                    <tr class="table-info">
                        <td><strong>Question 1</strong></td>
                        <td><code>question_1</code> (text)</td>
                    </tr>
                    <tr class="table-info">
                        <td><strong>Question 2</strong></td>
                        <td><code>question_2</code> (text)</td>
                    </tr>
                    <tr class="table-info">
                        <td><strong>Question 3A</strong></td>
                        <td><code>question_3</code> (text)</td>
                    </tr>
                    <tr class="table-info">
                        <td><strong>Question 4</strong></td>
                        <td><code>question_4</code> (text/JSON)</td>
                    </tr>
                    <tr class="table-info">
                        <td><strong>Question 5</strong></td>
                        <td><code>question_5</code> (text)</td>
                    </tr>
                    <tr class="table-info">
                        <td><strong>Question 6A</strong></td>
                        <td><code>question_6</code> (int 0/1)</td>
                    </tr>
                    <tr class="table-info">
                        <td><strong>Question 6 b</strong></td>
                        <td><code>question_6_b</code> (text)</td>
                    </tr>
                    <tr class="table-info">
                        <td><strong>Question 7</strong></td>
                        <td><code>question_7</code> (text)</td>
                    </tr>
                    <tr class="table-info">
                        <td><strong>Question 8</strong></td>
                        <td><code>question_8</code> (text)</td>
                    </tr>
                    <tr>
                        <td colspan="2"><strong>Auto-generated in table:</strong></td>
                    </tr>
                    <tr style="background: #f9f9f9;">
                        <td>N/A</td>
                        <td><code>id</code> (auto-increment)</td>
                    </tr>
                    <tr style="background: #f9f9f9;">
                        <td>N/A</td>
                        <td><code>timecreated</code> (timestamp - set on insert)</td>
                    </tr>
                    <tr style="background: #f9f9f9;">
                        <td>N/A</td>
                        <td><code>timemodified</code> (timestamp - set on update)</td>
                    </tr>
                </tbody>
            </table>
        </div>
        
        <div style="padding: 15px; background: #f0f8ff; border-radius: 5px; margin-top: 15px;">
            <h4>Legend:</h4>
            <p><span class="badge badge-info">Blue rows</span> = Questions that map directly to tf_studentfb columns</p>
            <p><span class="badge badge-warning">⚠️</span> = Requires lookup or transformation logic</p>
            <p><span style="background: #f9f9f9; padding: 3px 8px; border-radius: 3px;">Gray rows</span> = Auto-generated by system</p>
        </div>
    </div>

</div>

<?php
echo $OUTPUT->footer();
