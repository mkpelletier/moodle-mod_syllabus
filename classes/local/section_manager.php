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
 * Section manager for mod_syllabus.
 *
 * @package     mod_syllabus
 * @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_syllabus\local;

defined('MOODLE_INTERNAL') || die();

/**
 * Manages syllabus sections (CRUD, reordering, visibility).
 */
class section_manager {
    /** @var array Default section types and their order. */
    private const DEFAULT_SECTIONS = [
        ['sectiontype' => 'introduction', 'langkey' => 'section_introduction', 'sortorder' => 0],
        ['sectiontype' => 'outcomes', 'langkey' => 'section_outcomes', 'sortorder' => 1],
        ['sectiontype' => 'studymaterials', 'langkey' => 'section_studymaterials', 'sortorder' => 2],
        ['sectiontype' => 'assessments', 'langkey' => 'section_assessments', 'sortorder' => 3],
        ['sectiontype' => 'bibliography', 'langkey' => 'section_bibliography', 'sortorder' => 4],
        ['sectiontype' => 'schedule', 'langkey' => 'section_schedule', 'sortorder' => 5],
        ['sectiontype' => 'teachingteam', 'langkey' => 'section_teachingteam', 'sortorder' => 6],
    ];

    /**
     * Get the current user ID for revision logging.
     *
     * @return int
     */
    private static function get_userid(): int {
        global $USER;
        return $USER->id;
    }

    /**
     * Create the default sections for a new syllabus instance.
     *
     * @param int $syllabusid The syllabus instance ID.
     */
    public static function create_default_sections(int $syllabusid): void {
        global $DB;

        $now = time();
        $userid = self::get_userid();
        foreach (self::DEFAULT_SECTIONS as $section) {
            $record = new \stdClass();
            $record->syllabusid = $syllabusid;
            $record->title = get_string($section['langkey'], 'syllabus');
            $record->content = '';
            $record->contentformat = FORMAT_HTML;
            $record->sectiontype = $section['sectiontype'];
            $record->sortorder = $section['sortorder'];
            $record->visible = 1;
            $record->timecreated = $now;
            $record->timemodified = $now;
            $sectionid = $DB->insert_record('syllabus_sections', $record);

            revision_manager::log_change($syllabusid, $sectionid, $userid, 'created', 'title', null, $record->title);
        }
    }

    /**
     * Get all sections for a syllabus, ordered by sortorder.
     *
     * @param int $syllabusid The syllabus instance ID.
     * @param bool $visibleonly If true, only return visible sections.
     * @return array Array of section records.
     */
    public static function get_sections(int $syllabusid, bool $visibleonly = false): array {
        global $DB;

        $params = ['syllabusid' => $syllabusid];
        if ($visibleonly) {
            $params['visible'] = 1;
        }

        return $DB->get_records('syllabus_sections', $params, 'sortorder ASC');
    }

    /**
     * Get a single section by ID.
     *
     * @param int $sectionid The section ID.
     * @return \stdClass The section record.
     */
    public static function get_section(int $sectionid): \stdClass {
        global $DB;
        return $DB->get_record('syllabus_sections', ['id' => $sectionid], '*', MUST_EXIST);
    }

    /**
     * Add a new custom section to a syllabus.
     *
     * @param int $syllabusid The syllabus instance ID.
     * @param string $title The section title.
     * @param string $content The section content.
     * @param int $contentformat The content format.
     * @return int The new section ID.
     */
    public static function add_section(
        int $syllabusid,
        string $title,
        string $content = '',
        int $contentformat = FORMAT_HTML
    ): int {
        global $DB;

        $maxorder = $DB->get_field_sql(
            'SELECT MAX(sortorder) FROM {syllabus_sections} WHERE syllabusid = ?',
            [$syllabusid]
        );

        $record = new \stdClass();
        $record->syllabusid = $syllabusid;
        $record->title = $title;
        $record->content = $content;
        $record->contentformat = $contentformat;
        $record->sectiontype = 'custom';
        $record->sortorder = ($maxorder !== false) ? $maxorder + 1 : 0;
        $record->visible = 1;
        $record->timecreated = time();
        $record->timemodified = $record->timecreated;

        $sectionid = $DB->insert_record('syllabus_sections', $record);

        revision_manager::log_change($syllabusid, $sectionid, self::get_userid(), 'created', 'title', null, $title);

        return $sectionid;
    }

    /**
     * Update a section's title and content.
     *
     * @param int $sectionid The section ID.
     * @param string $title The new title.
     * @param string $content The new content.
     * @param int $contentformat The content format.
     */
    public static function update_section(
        int $sectionid,
        string $title,
        string $content,
        int $contentformat = FORMAT_HTML
    ): void {
        global $DB;

        $old = self::get_section($sectionid);
        $userid = self::get_userid();

        $record = new \stdClass();
        $record->id = $sectionid;
        $record->title = $title;
        $record->content = $content;
        $record->contentformat = $contentformat;
        $record->timemodified = time();

        $DB->update_record('syllabus_sections', $record);

        // Log title change.
        if ($old->title !== $title) {
            revision_manager::log_change($old->syllabusid, $sectionid, $userid, 'updated', 'title', $old->title, $title);
        }

        // Log content change.
        if ($old->content !== $content) {
            revision_manager::log_change($old->syllabusid, $sectionid, $userid, 'updated', 'content', $old->content, $content);
        }
    }

    /**
     * Delete a section.
     *
     * @param int $sectionid The section ID.
     */
    public static function delete_section(int $sectionid): void {
        global $DB;

        $old = self::get_section($sectionid);
        $userid = self::get_userid();

        revision_manager::log_change($old->syllabusid, $sectionid, $userid, 'deleted', 'title', $old->title, null);
        if (!empty($old->content)) {
            revision_manager::log_change($old->syllabusid, $sectionid, $userid, 'deleted', 'content', $old->content, null);
        }

        $DB->delete_records('syllabus_sections', ['id' => $sectionid]);
    }

    /**
     * Toggle section visibility.
     *
     * @param int $sectionid The section ID.
     * @param bool $visible Whether the section should be visible.
     */
    public static function set_visibility(int $sectionid, bool $visible): void {
        global $DB;

        $old = self::get_section($sectionid);
        $userid = self::get_userid();

        $record = new \stdClass();
        $record->id = $sectionid;
        $record->visible = $visible ? 1 : 0;
        $record->timemodified = time();

        $DB->update_record('syllabus_sections', $record);

        $oldval = $old->visible ? 'visible' : 'hidden';
        $newval = $visible ? 'visible' : 'hidden';
        if ($oldval !== $newval) {
            revision_manager::log_change($old->syllabusid, $sectionid, $userid, 'visibility', 'visible', $oldval, $newval);
        }
    }

    /**
     * Move a section up or down in the sort order.
     *
     * @param int $sectionid The section ID to move.
     * @param string $direction 'up' or 'down'.
     */
    public static function move_section(int $sectionid, string $direction): void {
        global $DB;

        $section = self::get_section($sectionid);
        $sections = self::get_sections($section->syllabusid);
        $sorted = array_values($sections);

        $currentindex = null;
        foreach ($sorted as $index => $s) {
            if ($s->id == $sectionid) {
                $currentindex = $index;
                break;
            }
        }

        if ($currentindex === null) {
            return;
        }

        $swapindex = ($direction === 'up') ? $currentindex - 1 : $currentindex + 1;

        if ($swapindex < 0 || $swapindex >= count($sorted)) {
            return;
        }

        // Swap sort orders.
        $currentsortorder = $sorted[$currentindex]->sortorder;
        $swapsortorder = $sorted[$swapindex]->sortorder;

        $DB->set_field('syllabus_sections', 'sortorder', $swapsortorder, ['id' => $sorted[$currentindex]->id]);
        $DB->set_field('syllabus_sections', 'sortorder', $currentsortorder, ['id' => $sorted[$swapindex]->id]);

        revision_manager::log_change(
            $section->syllabusid,
            $sectionid,
            self::get_userid(),
            'reordered',
            'sortorder',
            (string) $currentsortorder,
            (string) $swapsortorder
        );
    }
}
