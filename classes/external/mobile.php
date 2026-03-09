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
 * Mobile output class for mod_syllabus.
 *
 * @package     mod_syllabus
 * @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_syllabus\external;

use context_module;

/**
 * Mobile output class.
 */
class mobile {
    /**
     * Returns the syllabus view for the mobile app.
     *
     * @param array $args Arguments from the mobile app.
     * @return array HTML and data for the mobile app.
     */
    public static function mobile_course_view(array $args): array {
        global $OUTPUT, $DB, $USER;

        $cmid = $args['cmid'];
        $cm = get_coursemodule_from_id('syllabus', $cmid, 0, false, MUST_EXIST);
        $context = context_module::instance($cm->id);
        $course = $DB->get_record('course', ['id' => $cm->course], '*', MUST_EXIST);
        $syllabus = $DB->get_record('syllabus', ['id' => $cm->instance], '*', MUST_EXIST);

        require_login($course, true, $cm);
        require_capability('mod/syllabus:view', $context);

        $sections = \mod_syllabus\local\section_manager::get_sections($syllabus->id, true);

        $acknowledged = $DB->record_exists('syllabus_acknowledgements', [
            'syllabusid' => $syllabus->id,
            'userid' => $USER->id,
        ]);

        $data = [
            'syllabus' => $syllabus,
            'sections' => array_values($sections),
            'cmid' => $cmid,
            'acknowledged' => $acknowledged,
            'completionacknowledge' => (bool) $syllabus->completionacknowledge,
        ];

        return [
            'templates' => [
                [
                    'id' => 'main',
                    'html' => $OUTPUT->render_from_template('mod_syllabus/mobile_view', $data),
                ],
            ],
            'javascript' => '',
            'otherdata' => [
                'syllabusid' => $syllabus->id,
                'cmid' => $cmid,
            ],
        ];
    }
}
