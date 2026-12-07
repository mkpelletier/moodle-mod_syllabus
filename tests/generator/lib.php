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
 * mod_syllabus data generator for testing.
 *
 * @package     mod_syllabus
 * @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * mod_syllabus data generator class.
 */
class mod_syllabus_generator extends testing_module_generator {
    /**
     * Creates a new syllabus module instance.
     *
     * @param array|stdClass $record Data for the module record.
     * @param array $options Standard generator options.
     * @return stdClass The module record.
     */
    public function create_instance($record = null, array $options = null) {
        $record = (object) (array) ($record ?? []);

        $defaults = [
            'name' => 'Test Syllabus',
            'intro' => 'Test syllabus description',
            'introformat' => FORMAT_HTML,
            'displaystyle' => 'standard',
            'tabstyle' => 'tabs',
            'enabledarkmode' => 1,
            'completionacknowledge' => 0,
            'citationstyle' => 'apa',
            'enablecoi' => 0,
            'scheduletheme' => 'classic',
            'showduedates' => 1,
            'showclosedates' => 0,
            'showopendates' => 0,
            'showtimeline' => 0,
            'groupaware' => 1,
            'showpending' => 1,
        ];

        foreach ($defaults as $key => $value) {
            if (!isset($record->$key)) {
                $record->$key = $value;
            }
        }

        return parent::create_instance($record, (array) $options);
    }
}
