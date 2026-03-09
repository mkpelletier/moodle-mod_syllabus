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
 * External services definitions for mod_syllabus.
 *
 * @package     mod_syllabus
 * @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [
    'mod_syllabus_acknowledge' => [
        'classname' => 'mod_syllabus\external\acknowledge',
        'description' => 'Record a syllabus acknowledgement for the current user.',
        'type' => 'write',
        'ajax' => true,
        'services' => [MOODLE_OFFICIAL_MOBILE_SERVICE],
        'capabilities' => 'mod/syllabus:view',
    ],
    'mod_syllabus_get_content' => [
        'classname' => 'mod_syllabus\external\get_syllabus_content',
        'description' => 'Get syllabus sections content for modal/AJAX rendering.',
        'type' => 'read',
        'ajax' => true,
        'services' => [MOODLE_OFFICIAL_MOBILE_SERVICE],
        'capabilities' => 'mod/syllabus:view',
    ],
    'mod_syllabus_get_revision_history' => [
        'classname' => 'mod_syllabus\external\get_revision_history',
        'description' => 'Get revision history for a syllabus instance.',
        'type' => 'read',
        'ajax' => true,
        'capabilities' => 'mod/syllabus:viewhistory',
    ],
    'mod_syllabus_get_templates' => [
        'classname' => 'mod_syllabus\external\get_templates',
        'description' => 'Get available section templates.',
        'type' => 'read',
        'ajax' => true,
        'capabilities' => 'mod/syllabus:edit',
    ],
    'mod_syllabus_get_importable_syllabi' => [
        'classname' => 'mod_syllabus\external\get_importable_syllabi',
        'description' => 'Get syllabi available for import.',
        'type' => 'read',
        'ajax' => true,
        'capabilities' => 'mod/syllabus:edit',
    ],
    'mod_syllabus_toggle_alignment' => [
        'classname' => 'mod_syllabus\external\toggle_alignment',
        'description' => 'Toggle an outcome-assessment alignment mapping.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'mod/syllabus:edit',
    ],
    'mod_syllabus_lookup_reference' => [
        'classname' => 'mod_syllabus\external\lookup_reference',
        'description' => 'Look up bibliography metadata by DOI or ISBN.',
        'type' => 'read',
        'ajax' => true,
        'capabilities' => 'mod/syllabus:edit',
    ],
];
