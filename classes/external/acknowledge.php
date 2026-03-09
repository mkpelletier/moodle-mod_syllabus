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
 * External function for acknowledging a syllabus.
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
 * External function to acknowledge a syllabus.
 */
class acknowledge extends external_api {
    /**
     * Define the parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'syllabusid' => new external_value(PARAM_INT, 'The syllabus instance ID'),
            'cmid' => new external_value(PARAM_INT, 'The course module ID'),
        ]);
    }

    /**
     * Acknowledge the syllabus.
     *
     * @param int $syllabusid The syllabus instance ID.
     * @param int $cmid The course module ID.
     * @return array
     */
    public static function execute(int $syllabusid, int $cmid): array {
        global $DB, $USER;

        $params = self::validate_parameters(self::execute_parameters(), [
            'syllabusid' => $syllabusid,
            'cmid' => $cmid,
        ]);

        $cm = get_coursemodule_from_id('syllabus', $params['cmid'], 0, false, MUST_EXIST);
        $context = \context_module::instance($cm->id);
        self::validate_context($context);
        require_capability('mod/syllabus:view', $context);

        $syllabus = $DB->get_record('syllabus', ['id' => $params['syllabusid']], '*', MUST_EXIST);

        if (!$syllabus->completionacknowledge) {
            return ['status' => false, 'message' => 'Acknowledgement not required.'];
        }

        // Check if already acknowledged.
        $existing = $DB->record_exists('syllabus_acknowledgements', [
            'syllabusid' => $syllabus->id,
            'userid' => $USER->id,
        ]);

        if ($existing) {
            return ['status' => true, 'message' => 'Already acknowledged.'];
        }

        // Record acknowledgement.
        $record = new \stdClass();
        $record->syllabusid = $syllabus->id;
        $record->userid = $USER->id;
        $record->timeacknowledged = time();
        $ackid = $DB->insert_record('syllabus_acknowledgements', $record);

        // Trigger event.
        $event = \mod_syllabus\event\syllabus_acknowledged::create([
            'objectid' => $ackid,
            'context' => $context,
            'relateduserid' => $USER->id,
        ]);
        $event->trigger();

        // Update completion state.
        $course = $DB->get_record('course', ['id' => $cm->course], '*', MUST_EXIST);
        $completion = new \completion_info($course);
        if ($completion->is_enabled($cm)) {
            $completion->update_state($cm, COMPLETION_COMPLETE);
        }

        return ['status' => true, 'message' => 'Syllabus acknowledged successfully.'];
    }

    /**
     * Define the return value.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'status' => new external_value(PARAM_BOOL, 'Whether the acknowledgement was successful'),
            'message' => new external_value(PARAM_TEXT, 'Status message'),
        ]);
    }
}
