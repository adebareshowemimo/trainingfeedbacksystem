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
 * Event lm_post_submitted
 *
 * @package    local_trainingfeedbacksystem
 * @copyright  2025 Adebare Showemmo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_trainingfeedbacksystem\event;

defined('MOODLE_INTERNAL') || die();

class lm_post_submitted extends \core\event\base {
    protected function init() {
        $this->data['crud']      = 'c';
        $this->data['edulevel']  = self::LEVEL_PARTICIPATING;
        $this->data['objecttable'] = 'tf_lm_post';
    }

    public static function get_name() {
        return get_string('event_lm_post_submitted', 'local_trainingfeedbacksystem');
    }

    public function get_description() {
        return "Manager (userid {$this->userid}) submitted 3-month post-programme review for staff {$this->relateduserid} in course {$this->courseid}.";
    }

    public function get_url() {
        return new \moodle_url('/local/trainingfeedbacksystem/manager_dashboard.php');
    }

    protected function validate_data() {
        parent::validate_data();
        if (empty($this->objectid)) {
            throw new \coding_exception('objectid must be set to the tf_lm_post id.');
        }
        if (empty($this->relateduserid)) {
            throw new \coding_exception('relateduserid (staff) must be set.');
        }
        if (empty($this->courseid)) {
            throw new \coding_exception('courseid must be set.');
        }
        if (empty($this->other['student_feedback_id'])) {
            throw new \coding_exception('other[student_feedback_id] must be set.');
        }
    }
}
