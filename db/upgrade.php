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
 * Upgrade steps for Training Feedback System
 *
 * Documentation: {@link https://moodledev.io/docs/guides/upgrade}
 *
 * @package    local_trainingfeedbacksystem
 * @category   upgrade
 * @copyright  2025 Adebare Showemmo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Execute the plugin upgrade steps from the given old version.
 *
 * @param int $oldversion
 * @return bool
 */

/**
 * Upgrade hook.
 */
function xmldb_local_trainingfeedbacksystem_upgrade($oldversion) {
    global $DB;
    $dbman = $DB->get_manager();

    // Create or fix tf_lm_post with timestamps.
    if ($oldversion < 2025081200) {
        $table = new xmldb_table('tf_lm_post');

        if (!$dbman->table_exists($table)) {
            // Fresh create (includes timestamps).
            $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
            $table->add_field('student_feedback_id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);

            $table->add_field('question_1', XMLDB_TYPE_TEXT, null, null, XMLDB_NOTNULL, null, null);
            $table->add_field('question_2', XMLDB_TYPE_TEXT, null, null, null, null, null);
            $table->add_field('question_3', XMLDB_TYPE_TEXT, null, null, null, null, null);
            $table->add_field('question_4', XMLDB_TYPE_TEXT, null, null, null, null, null);
            $table->add_field('question_5', XMLDB_TYPE_TEXT, null, null, null, null, null);
            $table->add_field('question_6', XMLDB_TYPE_TEXT, null, null, null, null, null);
            $table->add_field('question_7', XMLDB_TYPE_TEXT, null, null, null, null, null);
            $table->add_field('question_8', XMLDB_TYPE_TEXT, null, null, null, null, null);

            // Timestamps.
            $table->add_field('timecreated',  XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');

            $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $table->add_key('studentfb_fk', XMLDB_KEY_FOREIGN, ['student_feedback_id'], 'tf_studentfb', ['id']);
            // Optional unique index:
            // $unique = new xmldb_index('studentfb_unique', XMLDB_INDEX_UNIQUE, ['student_feedback_id']);
            // $dbman->add_index($table, $unique);

            $dbman->create_table($table);

        } else {
            // Table exists: ensure timestamp fields exist.
            $timecreated  = new xmldb_field('timecreated',  XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'question_8');
            $timemodified = new xmldb_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'timecreated');

            if (!$dbman->field_exists($table, $timecreated)) {
                $dbman->add_field($table, $timecreated);
            }
            if (!$dbman->field_exists($table, $timemodified)) {
                $dbman->add_field($table, $timemodified);
            }

            // Backfill zeros to "now" so older rows have sensible timestamps.
            $now = time();
            $DB->execute("UPDATE {tf_lm_post}
                             SET timecreated = CASE WHEN timecreated = 0 THEN :now ELSE timecreated END",
                         ['now' => $now]);
            // Set timemodified = timecreated if zero.
            $DB->execute("UPDATE {tf_lm_post}
                             SET timemodified = CASE WHEN timemodified = 0 THEN timecreated ELSE timemodified END");
        }

        upgrade_plugin_savepoint(true, 2025081200, 'local', 'trainingfeedbacksystem');
    }


     // === 2025081200: Add email log table ==============================
    if ($oldversion < 2025083403) {
        $table = new xmldb_table('tf_email_log');

        if (!$dbman->table_exists($table)) {
            // Fields.
            $table->add_field('id',         XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
            $table->add_field('userid',     XMLDB_TYPE_INTEGER, '10', null, null, null, 0);
            $table->add_field('email',      XMLDB_TYPE_CHAR,    '255', null, XMLDB_NOTNULL, null, null);
            $table->add_field('subject',    XMLDB_TYPE_CHAR,    '255', null, XMLDB_NOTNULL, null, null);
            $table->add_field('message',    XMLDB_TYPE_TEXT,     null, null, null, null, null);
            $table->add_field('status',     XMLDB_TYPE_CHAR,     '20', null, XMLDB_NOTNULL, null, 'sent');
            $table->add_field('courseid',   XMLDB_TYPE_INTEGER,  '10', null, null, null, 0);
            $table->add_field('category',   XMLDB_TYPE_CHAR,     '50', null, null, null, null);
            $table->add_field('timecreated',XMLDB_TYPE_INTEGER,  '10', null, XMLDB_NOTNULL, null, 0);

            // Keys.
            $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);

            // Create table first.
            $dbman->create_table($table);

            // Indexes (added after create for best compatibility).
            $dbman->add_index($table, new xmldb_index('status_idx', XMLDB_INDEX_NOTUNIQUE, ['status']));
            $dbman->add_index($table, new xmldb_index('user_idx',   XMLDB_INDEX_NOTUNIQUE, ['userid']));
            $dbman->add_index($table, new xmldb_index('course_idx', XMLDB_INDEX_NOTUNIQUE, ['courseid']));
            $dbman->add_index($table, new xmldb_index('time_idx',   XMLDB_INDEX_NOTUNIQUE, ['timecreated']));
        }

        upgrade_plugin_savepoint(true, 2025083403, 'local', 'trainingfeedbacksystem');
    }

    return true;
}