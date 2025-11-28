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
 * CSV Upload System - Upload and transform student feedback data
 *
 * @package    local_trainingfeedbacksystem
 * @copyright  2025 Adebare Showemmo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require('../../config.php');
require_once($CFG->libdir . '/formslib.php');

// Require login and admin access.
require_login();
$context = context_system::instance();

// Page setup.
$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/trainingfeedbacksystem/upload_csv.php'));
$PAGE->set_title('Upload Learner Feedback CSV');
$PAGE->set_heading('Upload Learner Feedback CSV');
$PAGE->requires->css(new moodle_url('/local/trainingfeedbacksystem/style.css'));

// Add breadcrumbs.
$PAGE->navbar->add('Training Feedback', new moodle_url('/local/trainingfeedbacksystem/index.php'));
$PAGE->navbar->add('Upload CSV', $PAGE->url);

echo $OUTPUT->header();

// =====================
// Process Form Submission
// =====================
$action = optional_param('action', '', PARAM_ALPHA);
$preview_data = null;
$stats = null;
$import_result = null;

if ($action === 'preview' && isset($_FILES['csvfile']) && $_FILES['csvfile']['error'] === UPLOAD_ERR_OK) {
    $preview_data = process_csv_upload($_FILES['csvfile']);
    $stats = $preview_data['stats'];
}

if ($action === 'import' && isset($_POST['csv_data'])) {
    $import_result = import_csv_records($_POST['csv_data']);
}

?>

<div class="lts-container">
    
    <div class="lts-page-header">
        <h1>Upload Learner Feedback CSV</h1>
        <p class="lts-subtitle">Import and transform CSV data into learner feedback records</p>
    </div>

    <!-- Import Success Result -->
    <?php if ($import_result): ?>
        <div class="lts-card">
            <?php if ($import_result['success']): ?>
                <div class="lts-alert" style="background-color: #d4edda; border-color: #c3e6cb; color: #155724; padding: 15px; border-radius: 4px; margin-bottom: 15px;">
                    <strong>✓ Import Completed Successfully!</strong>
                </div>
                
                <div class="lts-stats-grid">
                    <div class="lts-stat-card">
                        <div class="lts-stat-label">Total Processed</div>
                        <div class="lts-stat-value"><?php echo $import_result['total_processed']; ?></div>
                    </div>
                    <div class="lts-stat-card">
                        <div class="lts-stat-label">Inserted</div>
                        <div class="lts-stat-value" style="color: #28a745;">
                            <?php echo $import_result['inserted']; ?>
                        </div>
                    </div>
                    <div class="lts-stat-card">
                        <div class="lts-stat-label">Updated</div>
                        <div class="lts-stat-value" style="color: #ffc107;">
                            <?php echo $import_result['updated']; ?>
                        </div>
                    </div>
                    <div class="lts-stat-card">
                        <div class="lts-stat-label">Failed</div>
                        <div class="lts-stat-value" style="color: <?php echo $import_result['failed'] > 0 ? '#dc3545' : '#28a745'; ?>;">
                            <?php echo $import_result['failed']; ?>
                        </div>
                    </div>
                </div>

                <?php if ($import_result['inserted'] > 0 || $import_result['updated'] > 0): ?>
                    <div style="margin-top: 15px; padding-top: 15px; border-top: 1px solid #ddd;">
                        <p><strong>Summary:</strong></p>
                        <ul style="margin: 10px 0; padding-left: 20px;">
                            <?php if ($import_result['inserted'] > 0): ?>
                                <li><?php echo $import_result['inserted']; ?> new record(s) inserted into the database</li>
                            <?php endif; ?>
                            <?php if ($import_result['updated'] > 0): ?>
                                <li><?php echo $import_result['updated']; ?> existing record(s) updated</li>
                            <?php endif; ?>
                            <?php if ($import_result['failed'] > 0): ?>
                                <li><?php echo $import_result['failed']; ?> record(s) failed to import</li>
                            <?php endif; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <?php if (!empty($import_result['errors']) && count($import_result['errors']) > 0): ?>
                    <div style="margin-top: 15px; padding-top: 15px; border-top: 1px solid #ddd;">
                        <p><strong>⚠️ Import Errors:</strong></p>
                        <div style="background-color: #fff3cd; border: 1px solid #ffeaa7; border-radius: 4px; padding: 10px; max-height: 300px; overflow-y: auto;">
                            <ul style="margin: 0; padding-left: 20px;">
                                <?php foreach ($import_result['errors'] as $error): ?>
                                    <li style="color: #856404; margin: 5px 0;"><?php echo htmlspecialchars($error); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Not Imported Report -->
                <?php if ($import_result['failed'] > 0 && !empty($import_result['failed_records'])): ?>
                    <div style="margin-top: 20px; padding-top: 20px; border-top: 2px solid #dc3545;">
                        <div class="lts-card" style="border: 1px solid #f5c6cb; background-color: #f8d7da;">
                            <div class="lts-card-header" style="background-color: #f5c6cb; border-bottom: 2px solid #dc3545;">
                                <h2 style="color: #721c24; margin: 0;">🔴 Records Not Imported Report</h2>
                                <span class="badge badge-danger"><?php echo $import_result['failed']; ?> not imported</span>
                            </div>
                            
                            <div style="padding: 15px;">
                                <p style="color: #721c24;"><strong>The following records could not be imported into the database:</strong></p>
                                
                                <div class="lts-table-wrapper" style="margin-top: 15px;">
                                    <table class="lts-table" style="background-color: #fff5f5;">
                                        <thead style="background-color: #f5c6cb;">
                                            <tr>
                                                <th>#</th>
                                                <th>Course ID</th>
                                                <th>User ID</th>
                                                <th>Manager ID</th>
                                                <th>Failure Reason</th>
                                                <th>Q1 Preview</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php $failed_idx = 1; foreach ($import_result['failed_records'] as $record): ?>
                                                <tr style="background-color: #fff5f5; border-left: 3px solid #dc3545;">
                                                    <td><?php echo $failed_idx++; ?></td>
                                                    <td><?php echo htmlspecialchars($record['courseid'] ?? 'N/A'); ?></td>
                                                    <td>
                                        <?php if ($record['userid']): ?>
                                            <strong><?php echo $record['userid']; ?></strong>
                                        <?php else: ?>
                                            <span style="color: #dc3545; font-weight: bold;">MISSING</span>
                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                        <?php if ($record['manager_userid']): ?>
                                            <strong><?php echo $record['manager_userid']; ?></strong>
                                        <?php else: ?>
                                            <span style="color: #dc3545; font-weight: bold;">MISSING</span>
                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                        <small style="color: #721c24; display: block; margin: 5px 0;">
                                            <strong><?php echo htmlspecialchars($record['error_reason']); ?></strong>
                                        </small>
                                                    </td>
                                                    <td>
                                        <small><?php 
                                            $q1 = $record['question_1'] ?? '';
                                            echo htmlspecialchars(substr($q1, 0, 60)) . (strlen($q1) > 60 ? '...' : '');
                                        ?></small>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>

                                <div style="margin-top: 15px; padding: 10px; background-color: #fff3cd; border-left: 3px solid #ffc107; border-radius: 3px;">
                                    <p style="margin: 0; color: #856404;"><strong>How to resolve failed imports:</strong></p>
                                    <ul style="margin: 10px 0; padding-left: 20px; color: #856404;">
                                        <li>Missing User ID: Ensure the student email exists in Moodle</li>
                                        <li>Missing Manager ID: Ensure the line manager email exists in Moodle</li>
                                        <li>Missing Course ID: Verify the course exists in Moodle</li>
                                        <li>Correct the CSV and re-upload the file</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <div style="margin-top: 15px; text-align: center;">
                    <a href="<?php echo new moodle_url('/local/trainingfeedbacksystem/upload_csv.php'); ?>" class="lts-btn lts-btn-primary">
                        Import Another CSV
                    </a>
                </div>
            <?php else: ?>
                <div class="lts-alert lts-alert-error">
                    <strong>Import Failed:</strong>
                    <?php echo htmlspecialchars($import_result['error_message']); ?>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <!-- Upload Form -->
    <div class="lts-card">
        <div class="lts-card-header">
            <h2>Step 1: Upload CSV File</h2>
        </div>
        
        <form method="POST" enctype="multipart/form-data" class="lts-form">
            <div class="lts-form-group">
                <label for="csvfile" class="lts-label">Select CSV File:</label>
                <input type="file" id="csvfile" name="csvfile" accept=".csv" required class="lts-input">
                <small style="color: #666; display: block; margin-top: 5px;">
                    Accepted format: CSV files with Email and Line Manager columns
                </small>
            </div>
            
            <div class="lts-form-group">
                <button type="submit" name="action" value="preview" class="lts-btn lts-btn-primary">
                    Preview & Validate
                </button>
            </div>
        </form>
    </div>

    <?php if ($preview_data && isset($preview_data['error'])): ?>
        <div class="lts-card">
            <div class="lts-alert lts-alert-error">
                <strong>Error Processing File:</strong>
                <?php echo htmlspecialchars($preview_data['error']); ?>
            </div>
        </div>
    <?php elseif ($stats): ?>

        <!-- Statistics Section -->
        <div class="lts-card">
            <div class="lts-card-header">
                <h2>Step 2: Validation Summary</h2>
            </div>
            
            <div class="lts-stats-grid">
                <div class="lts-stat-card">
                    <div class="lts-stat-label">Total Records</div>
                    <div class="lts-stat-value"><?php echo $stats['total_records']; ?></div>
                </div>
                <div class="lts-stat-card">
                    <div class="lts-stat-label">Email Match</div>
                    <div class="lts-stat-value" style="color: #28a745;">
                        <?php echo $stats['email_found']; ?>/<?php echo $stats['total_records']; ?>
                    </div>
                </div>
                <div class="lts-stat-card">
                    <div class="lts-stat-label">Manager Match</div>
                    <div class="lts-stat-value" style="color: #28a745;">
                        <?php echo $stats['manager_found']; ?>/<?php echo $stats['total_records']; ?>
                    </div>
                </div>
                <div class="lts-stat-card">
                    <div class="lts-stat-label">Valid Records</div>
                    <div class="lts-stat-value" style="color: #007bff;">
                        <?php echo $stats['valid_records']; ?>/<?php echo $stats['total_records']; ?>
                    </div>
                </div>
                <div class="lts-stat-card">
                    <div class="lts-stat-label">Courses Valid</div>
                    <div class="lts-stat-value" style="color: #28a745;">
                        <?php echo $stats['courses_found']; ?>/<?php echo $stats['unique_courses']; ?>
                    </div>
                </div>
            </div>

            <?php if ($stats['email_not_found'] > 0 || $stats['manager_not_found'] > 0 || $stats['courses_not_found'] > 0): ?>
                <div class="lts-alert lts-alert-warning" style="margin-top: 15px;">
                    <strong>⚠️ Warnings:</strong>
                    <?php if ($stats['email_not_found'] > 0): ?>
                        <br>• <?php echo $stats['email_not_found']; ?> unique student email(s) not found in Moodle
                    <?php endif; ?>
                    <?php if ($stats['manager_not_found'] > 0): ?>
                        <br>• <?php echo $stats['manager_not_found']; ?> unique line manager email(s) not found in Moodle
                    <?php endif; ?>
                    <?php if ($stats['courses_not_found'] > 0): ?>
                        <br>• <?php echo $stats['courses_not_found']; ?> course(s) not found in Moodle
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Email Lookup Details -->
        <div class="lts-card">
            <div class="lts-card-header">
                <h2>Student Email Lookups</h2>
                <span class="badge badge-success"><?php echo $stats['email_found']; ?> found</span>
            </div>
            
            <div class="lts-table-wrapper">
                <table class="lts-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Email</th>
                            <th>User ID</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($preview_data['email_lookup'] as $idx => $lookup): ?>
                            <tr>
                                <td><?php echo ($idx + 1); ?></td>
                                <td><?php echo htmlspecialchars($lookup['email']); ?></td>
                                <td>
                                    <?php if ($lookup['user_id']): ?>
                                        <strong><?php echo $lookup['user_id']; ?></strong>
                                    <?php else: ?>
                                        <span style="color: #dc3545;">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($lookup['user_id']): ?>
                                        <span class="badge badge-success">✓ Found</span>
                                    <?php else: ?>
                                        <span class="badge badge-danger">✗ Not Found</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Students Not Found Report -->
        <?php if ($stats['email_not_found'] > 0): ?>
        <div class="lts-card">
            <div class="lts-card-header">
                <h2>🔴 Students Not Found Report</h2>
                <span class="badge badge-danger"><?php echo $stats['email_not_found']; ?> not found</span>
            </div>
            
            <div class="lts-alert lts-alert-error">
                <strong>These student emails could not be matched to any user in Moodle:</strong>
            </div>
            
            <div class="lts-table-wrapper">
                <table class="lts-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Student Email</th>
                            <th>Records Affected</th>
                            <th>Action Required</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $not_found_idx = 1; foreach ($preview_data['email_lookup'] as $lookup): 
                            if (!$lookup['user_id']): ?>
                            <tr style="background-color: #fff5f5;">
                                <td><?php echo $not_found_idx++; ?></td>
                                <td><strong><?php echo htmlspecialchars($lookup['email']); ?></strong></td>
                                <td><?php echo $lookup['record_count'] ?? 0; ?></td>
                                <td>
                                    <small style="color: #666;">
                                        • Check email spelling<br>
                                        • Verify user exists in Moodle<br>
                                        • Add user to Moodle if missing
                                    </small>
                                </td>
                            </tr>
                            <?php endif; 
                        endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

        <!-- Manager Lookup Details -->
        <div class="lts-card">
            <div class="lts-card-header">
                <h2>Line Manager Email Lookups</h2>
                <span class="badge badge-success"><?php echo $stats['manager_found']; ?> found</span>
            </div>
            
            <div class="lts-table-wrapper">
                <table class="lts-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Manager Email</th>
                            <th>User ID</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($preview_data['manager_lookup'] as $idx => $lookup): ?>
                            <tr>
                                <td><?php echo ($idx + 1); ?></td>
                                <td><?php echo htmlspecialchars($lookup['email']); ?></td>
                                <td>
                                    <?php if ($lookup['user_id']): ?>
                                        <strong><?php echo $lookup['user_id']; ?></strong>
                                    <?php else: ?>
                                        <span style="color: #dc3545;">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($lookup['user_id']): ?>
                                        <span class="badge badge-success">✓ Found</span>
                                    <?php else: ?>
                                        <span class="badge badge-danger">✗ Not Found</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Managers Not Found Report -->
        <?php if ($stats['manager_not_found'] > 0): ?>
        <div class="lts-card">
            <div class="lts-card-header">
                <h2>🔴 Line Managers Not Found Report</h2>
                <span class="badge badge-danger"><?php echo $stats['manager_not_found']; ?> not found</span>
            </div>
            
            <div class="lts-alert lts-alert-error">
                <strong>These line manager emails could not be matched to any user in Moodle:</strong>
            </div>
            
            <div class="lts-table-wrapper">
                <table class="lts-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Manager Email</th>
                            <th>Records Affected</th>
                            <th>Action Required</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $not_found_idx = 1; foreach ($preview_data['manager_lookup'] as $lookup): 
                            if (!$lookup['user_id']): ?>
                            <tr style="background-color: #fff5f5;">
                                <td><?php echo $not_found_idx++; ?></td>
                                <td><strong><?php echo htmlspecialchars($lookup['email']); ?></strong></td>
                                <td><?php echo $lookup['record_count'] ?? 0; ?></td>
                                <td>
                                    <small style="color: #666;">
                                        • Check email spelling<br>
                                        • Verify manager exists in Moodle<br>
                                        • Add manager to Moodle if missing
                                    </small>
                                </td>
                            </tr>
                            <?php endif; 
                        endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

        <!-- Courses Not Found Report -->
        <?php if ($stats['courses_not_found'] > 0): ?>
        <div class="lts-card">
            <div class="lts-card-header">
                <h2>🔴 Courses Not Found Report</h2>
                <span class="badge badge-danger"><?php echo $stats['courses_not_found']; ?> not found</span>
            </div>
            
            <div class="lts-alert lts-alert-error">
                <strong>These course IDs could not be matched to any course in Moodle:</strong>
            </div>
            
            <div class="lts-table-wrapper">
                <table class="lts-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Course ID</th>
                            <th>Records Affected</th>
                            <th>Course Name (if found)</th>
                            <th>Action Required</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $course_idx = 1; foreach ($preview_data['courses_not_found'] as $course_id => $course_info): ?>
                            <tr style="background-color: #fff5f5;">
                                <td><?php echo $course_idx++; ?></td>
                                <td><strong><?php echo htmlspecialchars($course_id); ?></strong></td>
                                <td><?php echo $course_info['record_count']; ?></td>
                                <td>
                                    <?php if ($course_info['name']): ?>
                                        <em><?php echo htmlspecialchars($course_info['name']); ?></em>
                                    <?php else: ?>
                                        <span style="color: #dc3545;">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <small style="color: #666;">
                                        • Verify course ID exists in Moodle<br>
                                        • Create course if missing<br>
                                        • Correct course ID in CSV if wrong
                                    </small>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

        <!-- Data Preview -->
        <div class="lts-card">
            <div class="lts-card-header">
                <h2>Step 3: Data Preview (First 5 Valid Records)</h2>
                <span class="badge badge-info"><?php echo min(5, count($preview_data['transformed_records'])); ?> shown</span>
            </div>
            
            <div class="lts-table-wrapper">
                <table class="lts-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Course ID</th>
                            <th>User ID</th>
                            <th>Manager ID</th>
                            <th>Action</th>
                            <th>Q1 Preview</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $count = 0; foreach ($preview_data['transformed_records'] as $idx => $record): 
                            if ($count >= 5) break;
                            $count++;
                        ?>
                            <tr>
                                <td><?php echo ($idx + 1); ?></td>
                                <td><?php echo htmlspecialchars($record['courseid']); ?></td>
                                <td><?php echo $record['userid'] ?? '<span style="color: red;">Missing</span>'; ?></td>
                                <td><?php echo $record['manager_userid'] ?? '<span style="color: red;">Missing</span>'; ?></td>
                                <td>
                                    <?php if ($record['action'] === 'insert'): ?>
                                        <span class="badge badge-info">Insert</span>
                                    <?php elseif ($record['action'] === 'update'): ?>
                                        <span class="badge badge-warning">Update</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <small><?php 
                                        $q1 = $record['question_1'] ?? '';
                                        echo htmlspecialchars(substr($q1, 0, 80)) . (strlen($q1) > 80 ? '...' : '');
                                    ?></small>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($stats['valid_records'] > 0): ?>
                <div style="padding: 15px; text-align: center; border-top: 1px solid #ddd; margin-top: 15px;">
                    <form method="POST" style="display: inline;">
                        <input type="hidden" name="action" value="import">
                        <input type="hidden" name="csv_data" value="<?php echo htmlspecialchars(json_encode($preview_data['transformed_records'])); ?>">
                        <button type="submit" class="lts-btn lts-btn-success" onclick="return confirm('Are you sure you want to import <?php echo $stats['valid_records']; ?> records?');">
                            ✓ Proceed with Import (<?php echo $stats['valid_records']; ?> records)
                        </button>
                    </form>
                </div>
            <?php endif; ?>
        </div>

    <?php endif; ?>

</div>

<?php
echo $OUTPUT->footer();

/**
 * Process CSV upload and transform data
 */
function process_csv_upload($file) {
    global $DB;
    
    if (!isset($file['tmp_name'])) {
        return ['error' => 'Invalid file upload'];
    }

    $fh = fopen($file['tmp_name'], 'r');
    if (!$fh) {
        return ['error' => 'Unable to open CSV file'];
    }

    // Read headers
    $headers = fgetcsv($fh);
    if (!$headers) {
        fclose($fh);
        return ['error' => 'Unable to read CSV header'];
    }

    // Map columns
    $col_map = map_csv_columns($headers);
    if (!$col_map) {
        fclose($fh);
        return ['error' => 'CSV does not contain required columns (Course id, Email, Line Manager, Question 1-8)'];
    }

    // Process rows
    $records = [];
    $email_lookups = [];
    $manager_lookups = [];
    $course_lookups = [];
    $courses_not_found = [];
    $transformed = [];
    $row_num = 1;

    while (($row = fgetcsv($fh)) && $row_num < 1000) {
        $row_num++;
        
        if (empty(array_filter($row))) {
            continue; // Skip empty rows
        }

        $email = trim($row[$col_map['email']] ?? '');
        $manager_email = trim($row[$col_map['line_manager']] ?? '');
        $courseid = trim($row[$col_map['courseid']] ?? '');

        // Lookup user ID from email
        $student = $email ? $DB->get_record('user', ['email' => $email]) : null;
        $student_id = $student->id ?? null;

        // Lookup manager ID from manager email
        $manager = $manager_email ? $DB->get_record('user', ['email' => $manager_email]) : null;
        $manager_id = $manager->id ?? null;

        // Lookup course
        $course = $courseid ? $DB->get_record('course', ['id' => $courseid]) : null;
        $course_valid = $course ? true : false;

        // Track lookups with record counts
        if (!isset($email_lookups[$email])) {
            $email_lookups[$email] = [
                'email' => $email,
                'user_id' => $student_id,
                'record_count' => 0
            ];
        }
        $email_lookups[$email]['record_count']++;

        if (!isset($manager_lookups[$manager_email])) {
            $manager_lookups[$manager_email] = [
                'email' => $manager_email,
                'user_id' => $manager_id,
                'record_count' => 0
            ];
        }
        $manager_lookups[$manager_email]['record_count']++;

        // Track course lookups
        if (!isset($course_lookups[$courseid])) {
            $course_lookups[$courseid] = [
                'courseid' => $courseid,
                'course_valid' => $course_valid,
                'course_name' => $course->fullname ?? null,
                'record_count' => 0
            ];
        }
        $course_lookups[$courseid]['record_count']++;

        // Track courses not found
        if (!$course_valid && !isset($courses_not_found[$courseid])) {
            $courses_not_found[$courseid] = [
                'record_count' => 0,
                'name' => null
            ];
        }
        if (!$course_valid) {
            $courses_not_found[$courseid]['record_count']++;
        }

        // Build record
        $record = [
            'courseid' => $courseid,
            'userid' => $student_id,
            'manager_userid' => $manager_id,
            'question_1' => trim($row[$col_map['question_1']] ?? ''),
            'question_2' => trim($row[$col_map['question_2']] ?? ''),
            'question_3' => trim($row[$col_map['question_3']] ?? ''),
            'question_4' => trim($row[$col_map['question_4']] ?? ''),
            'question_5' => trim($row[$col_map['question_5']] ?? ''),
            'question_6' => !empty(trim($row[$col_map['question_6']] ?? '')) ? 1 : 0,
            'question_6_b' => trim($row[$col_map['question_6b']] ?? ''),
            'question_7' => trim($row[$col_map['question_7']] ?? ''),
            'question_8' => trim($row[$col_map['question_8']] ?? ''),
        ];

        // Check for duplicate
        $existing = $DB->get_record('tf_studentfb', [
            'courseid' => $record['courseid'],
            'userid' => $record['userid'],
            'manager_userid' => $record['manager_userid']
        ]);

        $record['action'] = $existing ? 'update' : 'insert';
        $record['existing_id'] = $existing->id ?? null;
        $records[] = $record;
        $transformed[] = $record;
    }

    fclose($fh);

    // Calculate stats
    $email_found = count(array_filter($email_lookups, fn($e) => $e['user_id']));
    $manager_found = count(array_filter($manager_lookups, fn($e) => $e['user_id']));
    $courses_found = count(array_filter($course_lookups, fn($c) => $c['course_valid']));
    $valid_records = count(array_filter($records, fn($r) => $r['userid'] && $r['manager_userid']));

    return [
        'email_lookup' => array_values($email_lookups),
        'manager_lookup' => array_values($manager_lookups),
        'courses_not_found' => $courses_not_found,
        'transformed_records' => $transformed,
        'stats' => [
            'total_records' => count($records),
            'email_found' => $email_found,
            'email_not_found' => count($email_lookups) - $email_found,
            'manager_found' => $manager_found,
            'manager_not_found' => count($manager_lookups) - $manager_found,
            'unique_courses' => count($course_lookups),
            'courses_found' => $courses_found,
            'courses_not_found' => count($courses_not_found),
            'valid_records' => $valid_records,
        ]
    ];
}

/**
 * Map CSV columns to our expected fields
 */
function map_csv_columns($headers) {
    $map = [];
    
    foreach ($headers as $idx => $header) {
        $lower = strtolower(trim($header));
        
        if (strpos($lower, 'course') !== false && strpos($lower, 'id') !== false) {
            $map['courseid'] = $idx;
        } elseif (strpos($lower, 'email') !== false && strpos($lower, 'manager') === false) {
            $map['email'] = $idx;
        } elseif (strpos($lower, 'line manager') !== false || (strpos($lower, 'manager') !== false && strpos($lower, 'email') !== false)) {
            $map['line_manager'] = $idx;
        } elseif (strpos($lower, 'question 1') !== false) {
            $map['question_1'] = $idx;
        } elseif (strpos($lower, 'question 2') !== false) {
            $map['question_2'] = $idx;
        } elseif (strpos($lower, 'question 3') !== false) {
            $map['question_3'] = $idx;
        } elseif (strpos($lower, 'question 4') !== false) {
            $map['question_4'] = $idx;
        } elseif (strpos($lower, 'question 5') !== false) {
            $map['question_5'] = $idx;
        } elseif (strpos($lower, 'question 6') !== false && strpos($lower, 'b') === false) {
            $map['question_6'] = $idx;
        } elseif (strpos($lower, 'question 6') !== false && strpos($lower, 'b') !== false) {
            $map['question_6b'] = $idx;
        } elseif (strpos($lower, 'question 7') !== false) {
            $map['question_7'] = $idx;
        } elseif (strpos($lower, 'question 8') !== false) {
            $map['question_8'] = $idx;
        }
    }
    
    // Check required columns
    if (!isset($map['courseid']) || !isset($map['email']) || !isset($map['line_manager'])) {
        return null;
    }
    
    return $map;
}

/**
 * Import CSV records into the database
 */
function import_csv_records($csv_data_json) {
    global $DB;
    
    try {
        $records = json_decode($csv_data_json, true);
        
        if (!is_array($records)) {
            return [
                'success' => false,
                'error_message' => 'Invalid CSV data format'
            ];
        }

        $inserted = 0;
        $updated = 0;
        $failed = 0;
        $errors = [];
        $failed_records = [];
        $current_time = time();

        foreach ($records as $idx => $record) {
            try {
                // Check for missing userid
                if (empty($record['userid'])) {
                    $failed++;
                    $failed_records[] = [
                        'courseid' => $record['courseid'] ?? '',
                        'userid' => $record['userid'] ?? null,
                        'manager_userid' => $record['manager_userid'] ?? null,
                        'question_1' => $record['question_1'] ?? '',
                        'error_reason' => 'Missing or invalid Student User ID (email not found in Moodle)'
                    ];
                    $errors[] = "Record " . ($idx + 1) . ": Missing user ID";
                    continue;
                }

                // Check for missing manager_userid
                if (empty($record['manager_userid'])) {
                    $failed++;
                    $failed_records[] = [
                        'courseid' => $record['courseid'] ?? '',
                        'userid' => $record['userid'] ?? null,
                        'manager_userid' => $record['manager_userid'] ?? null,
                        'question_1' => $record['question_1'] ?? '',
                        'error_reason' => 'Missing or invalid Manager User ID (email not found in Moodle)'
                    ];
                    $errors[] = "Record " . ($idx + 1) . ": Missing manager ID";
                    continue;
                }

                // Check for missing courseid
                if (empty($record['courseid'])) {
                    $failed++;
                    $failed_records[] = [
                        'courseid' => $record['courseid'] ?? '',
                        'userid' => $record['userid'] ?? null,
                        'manager_userid' => $record['manager_userid'] ?? null,
                        'question_1' => $record['question_1'] ?? '',
                        'error_reason' => 'Missing or invalid Course ID (course not found in Moodle)'
                    ];
                    $errors[] = "Record " . ($idx + 1) . ": Missing course ID";
                    continue;
                }

                // Prepare record for database
                $db_record = [
                    'courseid' => intval($record['courseid']),
                    'userid' => intval($record['userid']),
                    'manager_userid' => intval($record['manager_userid']),
                    'question_1' => $record['question_1'] ?? '',
                    'question_2' => $record['question_2'] ?? '',
                    'question_3' => $record['question_3'] ?? '',
                    'question_4' => $record['question_4'] ?? '',
                    'question_5' => $record['question_5'] ?? '',
                    'question_6' => $record['question_6'] ?? 0,
                    'question_6_b' => $record['question_6_b'] ?? '',
                    'question_7' => $record['question_7'] ?? '',
                    'question_8' => $record['question_8'] ?? '',
                    'timemodified' => $current_time
                ];

                if ($record['action'] === 'update' && !empty($record['existing_id'])) {
                    // Update existing record
                    $db_record['id'] = intval($record['existing_id']);
                    $DB->update_record('tf_studentfb', $db_record);
                    $updated++;
                } else {
                    // Insert new record
                    $db_record['timecreated'] = $current_time;
                    $DB->insert_record('tf_studentfb', $db_record);
                    $inserted++;
                }
            } catch (Exception $e) {
                $failed++;
                $failed_records[] = [
                    'courseid' => $record['courseid'] ?? '',
                    'userid' => $record['userid'] ?? null,
                    'manager_userid' => $record['manager_userid'] ?? null,
                    'question_1' => $record['question_1'] ?? '',
                    'error_reason' => $e->getMessage()
                ];
                $errors[] = "Record " . ($idx + 1) . ": " . $e->getMessage();
            }
        }

        return [
            'success' => true,
            'total_processed' => count($records),
            'inserted' => $inserted,
            'updated' => $updated,
            'failed' => $failed,
            'errors' => $errors,
            'failed_records' => $failed_records
        ];

    } catch (Exception $e) {
        return [
            'success' => false,
            'error_message' => 'Error processing import: ' . $e->getMessage()
        ];
    }
}
