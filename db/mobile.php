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
 * Mobile app support definitions for mod_syllabus.
 *
 * @package     mod_syllabus
 * @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$addons = [
    'mod_syllabus' => [
        'handlers' => [
            'syllabusview' => [
                'displaydata' => [
                    'icon' => $CFG->wwwroot . '/mod/syllabus/pix/icon.svg',
                    'class' => '',
                ],
                'delegate' => 'CoreCourseModuleDelegate',
                'method' => 'mobile_course_view',
                'offlinefunctions' => [
                    'mobile_course_view' => [],
                ],
            ],
        ],
        'lang' => [
            ['pluginname', 'syllabus'],
            ['viewsyllabus', 'syllabus'],
            ['section_introduction', 'syllabus'],
            ['section_outcomes', 'syllabus'],
            ['section_studymaterials', 'syllabus'],
            ['section_assessments', 'syllabus'],
            ['section_bibliography', 'syllabus'],
            ['acknowledgesyllabus', 'syllabus'],
            ['syllabusacknowledged', 'syllabus'],
            ['exportpdf', 'syllabus'],
            ['lastmodified', 'syllabus'],
            ['nosections', 'syllabus'],
        ],
    ],
];
