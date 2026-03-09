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
 * External function to get revision history.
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
 * External function to retrieve revision history for AJAX pagination.
 */
class get_revision_history extends external_api {
    /**
     * Define the parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'cmid' => new external_value(PARAM_INT, 'The course module ID'),
            'sectionid' => new external_value(PARAM_INT, 'Optional section ID filter', VALUE_DEFAULT, 0),
            'page' => new external_value(PARAM_INT, 'Page number', VALUE_DEFAULT, 0),
            'perpage' => new external_value(PARAM_INT, 'Items per page', VALUE_DEFAULT, 50),
        ]);
    }

    /**
     * Get the revision history.
     *
     * @param int $cmid The course module ID.
     * @param int $sectionid Optional section filter.
     * @param int $page Page number.
     * @param int $perpage Items per page.
     * @return array
     */
    public static function execute(int $cmid, int $sectionid = 0, int $page = 0, int $perpage = 50): array {
        global $DB;

        $params = self::validate_parameters(self::execute_parameters(), [
            'cmid' => $cmid,
            'sectionid' => $sectionid,
            'page' => $page,
            'perpage' => $perpage,
        ]);

        $cm = get_coursemodule_from_id('syllabus', $params['cmid'], 0, false, MUST_EXIST);
        $context = \context_module::instance($cm->id);
        self::validate_context($context);
        require_capability('mod/syllabus:viewhistory', $context);

        $syllabus = $DB->get_record('syllabus', ['id' => $cm->instance], '*', MUST_EXIST);
        $sectionfilter = $params['sectionid'] ?: null;

        $revisions = \mod_syllabus\local\revision_manager::get_revisions(
            $syllabus->id,
            $sectionfilter,
            $params['page'] * $params['perpage'],
            $params['perpage']
        );
        $totalcount = \mod_syllabus\local\revision_manager::get_revision_count($syllabus->id, $sectionfilter);

        $revisionsdata = [];
        foreach ($revisions as $revision) {
            $revisionsdata[] = [
                'id' => $revision->id,
                'userfullname' => fullname($revision),
                'action' => $revision->action,
                'field' => $revision->field ?? '',
                'sectiontitle' => $revision->sectiontitle ?? '',
                'oldvalue' => $revision->oldvalue ?? '',
                'newvalue' => $revision->newvalue ?? '',
                'timecreated' => userdate($revision->timecreated, get_string('strftimedatetimeshort', 'langconfig')),
            ];
        }

        return [
            'revisions' => $revisionsdata,
            'totalcount' => $totalcount,
        ];
    }

    /**
     * Define the return value.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'revisions' => new external_multiple_structure(
                new external_single_structure([
                    'id' => new external_value(PARAM_INT, 'Revision ID'),
                    'userfullname' => new external_value(PARAM_TEXT, 'User who made the change'),
                    'action' => new external_value(PARAM_TEXT, 'Action type'),
                    'field' => new external_value(PARAM_TEXT, 'Field that changed'),
                    'sectiontitle' => new external_value(PARAM_TEXT, 'Section title'),
                    'oldvalue' => new external_value(PARAM_RAW, 'Previous value'),
                    'newvalue' => new external_value(PARAM_RAW, 'New value'),
                    'timecreated' => new external_value(PARAM_TEXT, 'Formatted timestamp'),
                ])
            ),
            'totalcount' => new external_value(PARAM_INT, 'Total number of revisions'),
        ]);
    }
}
