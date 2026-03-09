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
 * External function to toggle an alignment mapping.
 *
 * @package     mod_syllabus
 * @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_syllabus\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;

/**
 * Toggle an outcome-assessment alignment.
 */
class toggle_alignment extends external_api {
    /**
     * Define the parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'cmid' => new external_value(PARAM_INT, 'The course module ID'),
            'outcomeid' => new external_value(PARAM_INT, 'The outcome item ID'),
            'assessmentid' => new external_value(PARAM_INT, 'The assessment item ID'),
            'aligned' => new external_value(PARAM_BOOL, 'Whether to set or unset the alignment'),
        ]);
    }

    /**
     * Toggle the alignment.
     *
     * @param int $cmid The course module ID.
     * @param int $outcomeid The outcome item ID.
     * @param int $assessmentid The assessment item ID.
     * @param bool $aligned Whether to set or unset.
     * @return array
     */
    public static function execute(int $cmid, int $outcomeid, int $assessmentid, bool $aligned): array {
        global $DB;

        $params = self::validate_parameters(self::execute_parameters(), [
            'cmid' => $cmid,
            'outcomeid' => $outcomeid,
            'assessmentid' => $assessmentid,
            'aligned' => $aligned,
        ]);

        $cm = get_coursemodule_from_id('syllabus', $params['cmid'], 0, false, MUST_EXIST);
        $context = \context_module::instance($cm->id);
        self::validate_context($context);
        require_capability('mod/syllabus:edit', $context);

        $syllabus = $DB->get_record('syllabus', ['id' => $cm->instance], '*', MUST_EXIST);

        \mod_syllabus\local\alignment_manager::set_alignment(
            $syllabus->id,
            $params['outcomeid'],
            $params['assessmentid'],
            $params['aligned']
        );

        return ['success' => true];
    }

    /**
     * Define the return value.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'success' => new external_value(PARAM_BOOL, 'Whether the operation succeeded'),
        ]);
    }
}
