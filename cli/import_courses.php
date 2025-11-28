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
 * TODO describe file import_courses
 *
 * @package    local_trainingfeedbacksystem
 * @copyright  2025 Adebare Showemmo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */


// local/trainingfeedbacksystem/cli/import_courses.php
define('CLI_SCRIPT', true);

require(__DIR__.'/../../../config.php');
require_once($CFG->libdir.'/clilib.php');
require_once($CFG->libdir.'/dmllib.php');      // mtrace
require_once($CFG->libdir.'/weblib.php');      // core_text

if (PHP_SAPI !== 'cli') {
    echo "This script can only be run from the command line.\n";
    exit(1);
}

list($options, $unrecognized) = cli_get_params([
    'file'       => null,   // CSV path (optional)
    'delimiter'  => 'auto', // auto, ",", ";", "\t", "|"
    'preserveid' => 1,      // 1 = keep CSV id, 0 = let Moodle assign
    'update'     => 0,      // 1 = update if exists (id or shortname)
    'dry-run'    => 0,      // simulate without writing
], []);

$preserveid = (int)$options['preserveid'] ? 1 : 0;
$doUpdate   = (int)$options['update'] ? 1 : 0;
$dryrun     = (int)$options['dry-run'] ? 1 : 0;

function tfb_find_courses_csv(?string $explicit): ?string {
    global $CFG;
    if ($explicit && file_exists($explicit) && is_readable($explicit)) return $explicit;
    $candidates = [
        $CFG->dirroot . '/local/trainingfeedbacksystem/data/courses.csv',
        $CFG->dataroot . '/trainingfeedback_import/courses.csv',
    ];
    foreach ($candidates as $p) if (is_readable($p)) return $p;
    return null;
}

$csvpath = tfb_find_courses_csv($options['file']);
if (!$csvpath) {
    cli_error('courses.csv not found. Provide --file=... or place it in local/trainingfeedbacksystem/data/courses.csv');
}

// Detect delimiter (auto)
$peek = @file_get_contents($csvpath, false, null, 0, 4096) ?: '';
$firstline = preg_split("/\r\n|\r|\n/", $peek, 2)[0] ?? '';
$firstline = preg_replace('/^\xEF\xBB\xBF/u', '', $firstline);

$delim = ',';
if ($options['delimiter'] !== 'auto') {
    $map = ['\\t' => "\t"];
    $d = $options['delimiter'];
    $delim = $map[$d] ?? $d;
} else {
    $cands = [',',';',"\\t",'|'];
    $best = -1;
    foreach ($cands as $cand) {
        $sep = $cand === "\\t" ? "\t" : $cand;
        $cnt = substr_count($firstline, $sep);
        if ($cnt > $best) { $best = $cnt; $delim = $sep; }
    }
}

cli_writeln("Importing courses from: {$csvpath}");
cli_writeln("Delimiter: " . ($delim === "\t" ? '\\t' : $delim));
cli_writeln("preserveid={$preserveid} update={$doUpdate} dry-run={$dryrun}");

$fh = new SplFileObject($csvpath, 'r');
$fh->setFlags(SplFileObject::READ_CSV | SplFileObject::SKIP_EMPTY | SplFileObject::DROP_NEW_LINE);
$fh->setCsvControl($delim);

// Normalize helper for header cells
$norm = static function($s): string {
    $s = (string)$s;
    $s = preg_replace('/\xEF\xBB\xBF|\x{FEFF}|\x{200B}|\x{200C}|\x{200D}|\x{2060}|\x{00A0}/u', '', $s);
    $s = preg_replace('/^\s+|\s+$/u', '', $s);
    return core_text::strtolower($s);
};

if ($fh->eof()) cli_error('Empty CSV (no header).');
$header = $fh->fgetcsv();
if ($header === false || $header === [null]) cli_error('Header row unreadable.');
$lower  = array_map($norm, $header);

// Map common fields (adjust as needed)
$aliases = [
    'id'            => ['id'],
    'fullname'      => ['fullname'],
    'shortname'     => ['shortname'],
    'idnumber'      => ['idnumber'],
    'summary'       => ['summary'],
    'summaryformat' => ['summaryformat'],
    'format'        => ['format'],
    'visible'       => ['visible'],
    'startdate'     => ['startdate'],
    'enddate'       => ['enddate'],
    'timecreated'   => ['timecreated'],
    'timemodified'  => ['timemodified'],
    'enablecompletion'         => ['enablecompletion'],
    'completionnotify'         => ['completionnotify'],
    'showactivitydates'        => ['showactivitydates'],
    'showcompletionconditions' => ['showcompletionconditions'],
    'showgrades'    => ['showgrades'],
    'newsitems'     => ['newsitems'],
    // we will FORCE category=1, so we don't even read category from CSV
];

$col = [];
foreach ($aliases as $field => $names) {
    foreach ($names as $n) {
        $i = array_search($norm($n), $lower, true);
        if ($i !== false) { $col[$field] = $i; break; }
    }
}
if (!isset($col['fullname']) || !isset($col['shortname'])) {
    cli_error('CSV must include at least fullname and shortname columns.');
}

$created = 0; $updated = 0; $skipped = 0; $line = 1;
$transaction = $DB->start_delegated_transaction();

while (!$fh->eof()) {
    $row = $fh->fgetcsv(); $line++;
    if ($row === false || $row === [null]) continue;
    $hasdata = false; foreach ($row as $c) { if ($c !== null && $c !== '') { $hasdata = true; break; } }
    if (!$hasdata) continue;

    $get = static function(array $row, array $col, string $f, $default = null) {
        if (!isset($col[$f])) return $default;
        $i = $col[$f];
        return array_key_exists($i, $row) ? $row[$i] : $default;
    };

    $cid        = (int)($get($row,$col,'id', 0));
    $fullname   = trim((string)$get($row,$col,'fullname',''));
    $shortname  = trim((string)$get($row,$col,'shortname',''));
    $idnumber   = trim((string)$get($row,$col,'idnumber',''));
    $summary    = (string)$get($row,$col,'summary','');
    $summaryfmt = (int)($get($row,$col,'summaryformat', FORMAT_HTML));
    $format     = trim((string)$get($row,$col,'format','')) ?: 'topics';
    $visible    = $get($row,$col,'visible', null);
    $startdate  = (int)($get($row,$col,'startdate', 0));
    $enddate    = (int)($get($row,$col,'enddate', 0));
    $timecreated= (int)($get($row,$col,'timecreated', 0)) ?: time();
    $timemodified=(int)($get($row,$col,'timemodified', 0)) ?: time();
    $enablecompletion = (int)($get($row,$col,'enablecompletion', 0));
    $completionnotify = (int)($get($row,$col,'completionnotify', 0));
    $showactivitydates= (int)($get($row,$col,'showactivitydates', 0));
    $showcompletionconditions = (int)($get($row,$col,'showcompletionconditions', 0));
    $showgrades = ($get($row,$col,'showgrades', null) !== null) ? (int)$get($row,$col,'showgrades', 1) : 1;
    $newsitems  = ($get($row,$col,'newsitems', null) !== null) ? (int)$get($row,$col,'newsitems', 5) : 5;

    if ($fullname === '' || $shortname === '') {
        $skipped++; cli_writeln("Line {$line}: missing fullname/shortname, skipped."); continue;
    }

    // Force category = 1 (as requested)
    $category = 1;

    // IMPORTANT: idnumber must NOT be NULL on your site
    if ($idnumber === null) $idnumber = '';
    // (Optional) If you want, auto-fill empty idnumber with shortname:
    // if ($idnumber === '') { $idnumber = $shortname; }

    $course = (object)[
        'category'   => $category,
        'fullname'   => $fullname,
        'shortname'  => $shortname,
        'idnumber'   => $idnumber,        // never NULL
        'summary'    => $summary,
        'summaryformat' => $summaryfmt ?: FORMAT_HTML,
        'format'     => $format,
        'startdate'  => $startdate,
        'enddate'    => $enddate,
        'visible'    => ($visible === null ? 1 : (int)$visible),
        'timecreated'=> $timecreated,
        'timemodified'=> $timemodified,
        'enablecompletion' => $enablecompletion,
        'completionnotify' => $completionnotify,
        'showactivitydates'=> $showactivitydates,
        'showcompletionconditions' => $showcompletionconditions,
        'showgrades' => $showgrades,
        'newsitems'  => $newsitems,
    ];

    if ($preserveid && $cid > 0) {
        if ($DB->record_exists('course', ['id' => $cid])) {
            if ($doUpdate) {
                $course->id = $cid;
                if ($dryrun) {
                    cli_writeln("Line {$line}: UPDATE course id={$cid} (shortname={$shortname}) [dry-run]");
                } else {
                    $DB->update_record('course', $course);
                }
                $updated++;
            } else {
                $skipped++; cli_writeln("Line {$line}: course id={$cid} exists, skipped (use --update=1).");
            }
        } else {
            if ($dryrun) {
                cli_writeln("Line {$line}: INSERT (preserve id) id={$cid} shortname={$shortname} [dry-run]");
            } else {
                $course->id = $cid;
                $DB->insert_record('course', $course, false);
                // NO context/sections/cache calls — “just dump it”
            }
            $created++;
        }
    } else {
        // Not preserving IDs: upsert by shortname (or always create if update=0)
        if ($doUpdate) {
            $existing = $DB->get_record('course', ['shortname' => $shortname], '*', IGNORE_MISSING);
        } else {
            $existing = null;
        }

        if ($existing) {
            $course->id = $existing->id;
            if ($dryrun) {
                cli_writeln("Line {$line}: update course id={$course->id} shortname={$shortname} [dry-run]");
            } else {
                $DB->update_record('course', $course);
            }
            $updated++;
        } else {
            if ($dryrun) {
                cli_writeln("Line {$line}: create course shortname={$shortname} [dry-run]");
            } else {
                $DB->insert_record('course', $course, false);
            }
            $created++;
        }
    }
}

if ($dryrun) {
    // Roll back without throwing an exception.
    $transaction->rollback(null);
    cli_writeln("Dry run complete. Created={$created} Updated={$updated} Skipped={$skipped}");
    exit(0);
}

$transaction->allow_commit();
cli_writeln("Done. Created={$created} Updated={$updated} Skipped={$skipped}");
