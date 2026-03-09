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
 * External function to get available section templates.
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
 * External function to retrieve available section templates.
 */
class get_templates extends external_api {
    /**
     * Define the parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'sectiontype' => new external_value(PARAM_TEXT, 'Optional section type filter', VALUE_DEFAULT, ''),
        ]);
    }

    /**
     * Get available templates.
     *
     * @param string $sectiontype Optional section type filter.
     * @return array
     */
    public static function execute(string $sectiontype = ''): array {
        $params = self::validate_parameters(self::execute_parameters(), [
            'sectiontype' => $sectiontype,
        ]);

        $filter = !empty($params['sectiontype']) ? $params['sectiontype'] : null;
        $templates = \mod_syllabus\local\template_manager::get_templates($filter);

        return [
            'templates' => $templates,
        ];
    }

    /**
     * Define the return value.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'templates' => new external_multiple_structure(
                new external_single_structure([
                    'key' => new external_value(PARAM_TEXT, 'Template key'),
                    'sectiontype' => new external_value(PARAM_TEXT, 'Section type'),
                    'name' => new external_value(PARAM_TEXT, 'Template name'),
                    'description' => new external_value(PARAM_TEXT, 'Template description'),
                    'content' => new external_value(PARAM_RAW, 'Template HTML content'),
                ])
            ),
        ]);
    }
}
