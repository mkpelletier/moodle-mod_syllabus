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
 * External function to look up a DOI or ISBN.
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
 * Look up bibliography metadata by DOI or ISBN.
 */
class lookup_reference extends external_api {
    /**
     * Define the parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'cmid' => new external_value(PARAM_INT, 'The course module ID'),
            'type' => new external_value(PARAM_ALPHA, 'Lookup type: doi or isbn'),
            'identifier' => new external_value(PARAM_TEXT, 'The DOI or ISBN to look up'),
        ]);
    }

    /**
     * Perform the lookup.
     *
     * @param int $cmid The course module ID.
     * @param string $type The lookup type (doi or isbn).
     * @param string $identifier The identifier to look up.
     * @return array
     */
    public static function execute(int $cmid, string $type, string $identifier): array {
        $params = self::validate_parameters(self::execute_parameters(), [
            'cmid' => $cmid,
            'type' => $type,
            'identifier' => $identifier,
        ]);

        $cm = get_coursemodule_from_id('syllabus', $params['cmid'], 0, false, MUST_EXIST);
        $context = \context_module::instance($cm->id);
        self::validate_context($context);
        require_capability('mod/syllabus:edit', $context);

        $entry = null;
        if ($params['type'] === 'doi') {
            $entry = \mod_syllabus\local\bibliography_manager::lookup_doi($params['identifier']);
        } else if ($params['type'] === 'isbn') {
            $entry = \mod_syllabus\local\bibliography_manager::lookup_isbn($params['identifier']);
        }

        if (!$entry) {
            return [
                'success' => false,
                'data' => '',
            ];
        }

        return [
            'success' => true,
            'data' => json_encode($entry),
        ];
    }

    /**
     * Define the return value.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'success' => new external_value(PARAM_BOOL, 'Whether the lookup succeeded'),
            'data' => new external_value(PARAM_RAW, 'JSON-encoded entry data'),
        ]);
    }
}
