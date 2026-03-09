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
 * External function to get importable syllabi.
 *
 * @package     mod_syllabus
 * @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_syllabus\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_multiple_structure;
use core_external\external_value;

/**
 * External function to retrieve syllabi available for import.
 */
class get_importable_syllabi extends external_api {
    /**
     * Define the parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'cmid' => new external_value(PARAM_INT, 'The course module ID of the current syllabus'),
        ]);
    }

    /**
     * Get importable syllabi.
     *
     * @param int $cmid The course module ID.
     * @return array
     */
    public static function execute(int $cmid): array {
        global $DB, $USER;

        $params = self::validate_parameters(self::execute_parameters(), ['cmid' => $cmid]);

        $cm = get_coursemodule_from_id('syllabus', $params['cmid'], 0, false, MUST_EXIST);
        $context = \context_module::instance($cm->id);
        self::validate_context($context);
        require_capability('mod/syllabus:edit', $context);

        $syllabus = $DB->get_record('syllabus', ['id' => $cm->instance], '*', MUST_EXIST);
        $syllabi = \mod_syllabus\local\import_manager::get_importable_syllabi($USER->id, $syllabus->id);

        $result = [];
        foreach ($syllabi as $s) {
            $result[] = [
                'id' => $s->id,
                'name' => format_string($s->name),
                'coursename' => format_string($s->coursename),
                'cmid' => $s->cmid,
                'sectioncount' => $s->sectioncount,
            ];
        }

        return ['syllabi' => $result];
    }

    /**
     * Define the return value.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'syllabi' => new external_multiple_structure(
                new external_single_structure([
                    'id' => new external_value(PARAM_INT, 'Syllabus instance ID'),
                    'name' => new external_value(PARAM_TEXT, 'Syllabus name'),
                    'coursename' => new external_value(PARAM_TEXT, 'Course name'),
                    'cmid' => new external_value(PARAM_INT, 'Course module ID'),
                    'sectioncount' => new external_value(PARAM_INT, 'Number of sections'),
                ])
            ),
        ]);
    }
}
