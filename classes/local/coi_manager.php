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
 * Community of Inquiry presence tag manager for mod_syllabus.
 *
 * @package     mod_syllabus
 * @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_syllabus\local;

defined('MOODLE_INTERNAL') || die();

/**
 * Manages CoI presence indicators on syllabus sections.
 */
class coi_manager {
    /** @var array Presence types with display info. */
    private const PRESENCES = [
        'teaching' => ['colour' => '#0d6efd', 'short' => 'TP'],
        'social' => ['colour' => '#198754', 'short' => 'SP'],
        'cognitive' => ['colour' => '#dc3545', 'short' => 'CP'],
    ];

    /**
     * Get all CoI tags for a syllabus, grouped by section ID.
     *
     * @param int $syllabusid The syllabus ID.
     * @return array Associative array of sectionid => array of presence strings.
     */
    public static function get_tags(int $syllabusid): array {
        global $DB;

        $records = $DB->get_records('syllabus_coi_tags', ['syllabusid' => $syllabusid]);
        $grouped = [];
        foreach ($records as $record) {
            $grouped[$record->sectionid][] = $record->presence;
        }
        return $grouped;
    }

    /**
     * Get CoI tags for a specific section.
     *
     * @param int $sectionid The section ID.
     * @return array Array of presence type strings.
     */
    public static function get_section_tags(int $sectionid): array {
        global $DB;

        return $DB->get_fieldset_select('syllabus_coi_tags', 'presence', 'sectionid = ?', [$sectionid]);
    }

    /**
     * Set a CoI tag on a section.
     *
     * @param int $syllabusid The syllabus ID.
     * @param int $sectionid The section ID.
     * @param string $presence The presence type.
     */
    public static function set_tag(int $syllabusid, int $sectionid, string $presence): void {
        global $DB;

        if (!isset(self::PRESENCES[$presence])) {
            return;
        }

        if (!$DB->record_exists('syllabus_coi_tags', ['sectionid' => $sectionid, 'presence' => $presence])) {
            $DB->insert_record('syllabus_coi_tags', (object) [
                'syllabusid' => $syllabusid,
                'sectionid' => $sectionid,
                'presence' => $presence,
                'timecreated' => time(),
            ]);
        }
    }

    /**
     * Remove a CoI tag from a section.
     *
     * @param int $sectionid The section ID.
     * @param string $presence The presence type.
     */
    public static function remove_tag(int $sectionid, string $presence): void {
        global $DB;
        $DB->delete_records('syllabus_coi_tags', ['sectionid' => $sectionid, 'presence' => $presence]);
    }

    /**
     * Save CoI tags for a section from form data.
     *
     * @param int $syllabusid The syllabus ID.
     * @param int $sectionid The section ID.
     * @param array $presences Array of presence type strings to set.
     */
    public static function save_section_tags(int $syllabusid, int $sectionid, array $presences): void {
        global $DB;

        // Remove all existing tags for this section.
        $DB->delete_records('syllabus_coi_tags', ['sectionid' => $sectionid]);

        // Add the selected tags.
        foreach ($presences as $presence) {
            self::set_tag($syllabusid, $sectionid, $presence);
        }
    }

    /**
     * Build CoI badge data for template rendering.
     *
     * @param array $presences Array of presence type strings.
     * @return array Array of badge data objects.
     */
    public static function get_badge_data(array $presences): array {
        $badges = [];
        foreach ($presences as $presence) {
            if (isset(self::PRESENCES[$presence])) {
                $badges[] = (object) [
                    'presence' => $presence,
                    'presencename' => get_string('coi_' . $presence, 'syllabus'),
                    'presenceshort' => self::PRESENCES[$presence]['short'],
                ];
            }
        }
        return $badges;
    }

    /**
     * Get a summary of CoI coverage across all sections.
     *
     * @param int $syllabusid The syllabus ID.
     * @return array Associative array of presence => count.
     */
    public static function get_coverage_summary(int $syllabusid): array {
        global $DB;

        $summary = [];
        foreach (array_keys(self::PRESENCES) as $presence) {
            $summary[$presence] = $DB->count_records('syllabus_coi_tags', [
                'syllabusid' => $syllabusid,
                'presence' => $presence,
            ]);
        }
        return $summary;
    }

    /**
     * Get available presence types.
     *
     * @return array Associative array of type => display name.
     */
    public static function get_presence_types(): array {
        $types = [];
        foreach (array_keys(self::PRESENCES) as $presence) {
            $types[$presence] = get_string('coi_' . $presence, 'syllabus');
        }
        return $types;
    }
}
