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
 * TODO describe file seed_studentfb
 *
 * @package    local_trainingfeedbacksystem
 * @copyright  2025 Adebare Showemmo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */


define('CLI_SCRIPT', true);
require(__DIR__.'/../../../config.php');
require_once($CFG->libdir.'/clilib.php');

require_once($CFG->dirroot.'/local/trainingfeedbacksystem/locallib.php');

list($options, $unrecognized) = cli_get_params(['file' => null], []);
$path = $options['file'] ?? null;

$res = local_trainingfeedbacksystem_import_student_feedback_from_csv($path);
cli_writeln("Done. Inserted={$res['inserted']} Updated={$res['updated']} Skipped={$res['skipped']}");
if (!empty($res['reason_samples'])) {
    cli_writeln("Sample reasons: ");
    foreach ($res['reason_samples'] as $r) cli_writeln(" - ".$r);
}
