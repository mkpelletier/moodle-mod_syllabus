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
 * The kinds of assessment a syllabus can list.
 *
 * @package     mod_syllabus
 * @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_syllabus\local;

/**
 * The kinds of assessment a syllabus can list.
 *
 * The type is a label the teacher picks; it survives copying the syllabus into another course. An assessment may
 * also be linked to a course activity (see activity_link); the type is then filled in from that activity when the
 * teacher left it unset.
 */
class assessment_types {
    /**
     * Each type, with the activity module whose icon represents it, or null for none.
     *
     * The keys are stored in syllabus_assessment_items.assessmenttype; do not rename them.
     */
    private const TYPES = [
        'quiz' => 'quiz',
        'forum' => 'forum',
        'assignment' => 'assign',
        'workshop' => 'workshop',
        'bigbluebutton' => 'bigbluebuttonbn',
        'lesson' => 'lesson',
        'interactive' => 'h5pactivity',
        'other' => null,
    ];

    /**
     * Every type key, in display order.
     *
     * @return string[]
     */
    public static function keys(): array {
        return array_keys(self::TYPES);
    }

    /**
     * Whether a key names a known type.
     *
     * @param string $type The type key.
     * @return bool
     */
    public static function is_valid(string $type): bool {
        return array_key_exists($type, self::TYPES);
    }

    /**
     * A known type key, or '' for anything else.
     *
     * @param string|null $type The type key.
     * @return string
     */
    public static function clean(?string $type): string {
        $type = (string) $type;
        return self::is_valid($type) ? $type : '';
    }

    /**
     * The display name of a type.
     *
     * @param string $type The type key.
     * @return string The name, or '' when no type is set.
     */
    public static function name(string $type): string {
        if (!self::is_valid($type)) {
            return '';
        }
        return get_string('assessmenttype_' . $type, 'syllabus');
    }

    /**
     * The activity module whose icon stands for a type.
     *
     * @param string $type The type key.
     * @return string|null A module name such as 'quiz', or null when the type has no module icon.
     */
    public static function icon_module(string $type): ?string {
        return self::TYPES[$type] ?? null;
    }

    /**
     * The type that stands for an activity module.
     *
     * @param string $modname A module name such as 'assign'.
     * @return string The type key; 'other' for a module no type stands for.
     */
    public static function for_module(string $modname): string {
        $type = array_search($modname, self::TYPES, true);
        return $type === false ? 'other' : $type;
    }

    /**
     * Choices for a form select, starting with "Not specified".
     *
     * @return array Type key => display name.
     */
    public static function options(): array {
        $options = ['' => get_string('assessmenttype_none', 'syllabus')];
        foreach (self::keys() as $type) {
            $options[$type] = self::name($type);
        }
        return $options;
    }
}
