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
 * Class search_courses
 *
 * @package    local_trainingfeedbacksystem
 * @copyright  2025 Adebare Showemmo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */


namespace local_trainingfeedbacksystem\external;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/externallib.php'); // <-- REQUIRED for external_api & parameter classes.

use \external_api;
use \external_function_parameters;
use \external_multiple_structure;
use \external_single_structure;
use \external_value;

class search_courses extends external_api {

    public static function execute_parameters() {
        return new external_function_parameters([
            'q'     => new external_value(PARAM_RAW_TRIMMED, 'Search text', VALUE_REQUIRED),
            'limit' => new external_value(PARAM_INT, 'Max results', VALUE_DEFAULT, 20),
        ]);
    }

    public static function execute($q, $limit = 20) {
        global $DB;
        $params = self::validate_parameters(self::execute_parameters(), ['q' => $q, 'limit' => $limit]);
        $q = trim($params['q']);
        $limit = max(1, min(50, (int)$params['limit']));

        require_login();
        $systemcontext = \context_system::instance();
        self::validate_context($systemcontext);

        if ($q === '') {
            return [];
        }

        $likefullname = $DB->sql_like('c.fullname', ':q1', false, false);
        $likeshort    = $DB->sql_like('c.shortname', ':q2', false, false);
        $where = "({$likefullname} OR {$likeshort}) AND c.visible = 1";

        $rows = $DB->get_records_select('course', $where, [
            'q1' => '%'.$q.'%',
            'q2' => '%'.$q.'%',
        ], 'fullname ASC', 'id, fullname, shortname', 0, $limit);

        // With:
        $likefullname = $DB->sql_like('fullname', ':q1', false, false);
        $likeshort    = $DB->sql_like('shortname', ':q2', false, false);
        $where = "({$likefullname} OR {$likeshort}) AND visible = 1";

        $rows = $DB->get_records_select('course', $where, [
            'q1' => '%'.$q.'%',
            'q2' => '%'.$q.'%',
        ], 'fullname ASC', 'id, fullname, shortname', 0, $limit);

        $out = [];
        foreach ($rows as $r) {
            $label = format_string($r->fullname, true, ['context' => \context_course::instance($r->id)]);
            if (!empty($r->shortname)) {
                $label .= ' ('.$r->shortname.')';
            }
            $out[] = ['id' => (int)$r->id, 'label' => $label];
        }
        return $out;
    }

    public static function execute_returns() {
        return new external_multiple_structure(
            new external_single_structure([
                'id'    => new external_value(PARAM_INT, 'Course ID'),
                'label' => new external_value(PARAM_TEXT, 'Display name'),
            ])
        );
    }
}
