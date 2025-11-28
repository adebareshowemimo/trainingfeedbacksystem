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
 * Event student_feedback_submitted
 *
 * @package    local_trainingfeedbacksystem
 * @copyright  2025 Adebare Showemmo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */




namespace local_trainingfeedbacksystem\event;

defined('MOODLE_INTERNAL') || die();

class student_feedback_submitted extends \core\event\base {

    protected function init(): void {
        $this->data['crud']      = 'c';
        $this->data['edulevel']  = self::LEVEL_PARTICIPATING;
        $this->data['objecttable']= 'tf_studentfb';
    }

    // Helper to build the event from a DB row.
    public static function create_from_submission(\stdClass $submission): self {
        return self::create([
            'context'        => \context_course::instance($submission->courseid),
            'objectid'       => $submission->id,
            'relateduserid'  => $submission->userid,
            'other'          => ['courseid' => $submission->courseid],
        ]);
    }

    // MUST be static.
    public static function get_name(): string {
        return get_string('event_student_feedback_submitted', 'local_trainingfeedbacksystem');
    }

    // Non-static is correct here.
    public function get_description(): string {
        return "Student {$this->relateduserid} submitted feedback (ID {$this->objectid}) for course {$this->other['courseid']}.";
    }

    public function get_url(): \moodle_url {
        return new \moodle_url('/local/trainingfeedbacksystem/submission.php', ['id' => $this->objectid]);
    }
}

