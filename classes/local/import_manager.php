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
 * Import manager for mod_syllabus.
 *
 * @package     mod_syllabus
 * @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_syllabus\local;

defined('MOODLE_INTERNAL') || die();

/**
 * Manages importing/duplicating syllabus sections from another course.
 */
class import_manager {
    /**
     * Get all syllabus instances that the user can import from.
     *
     * @param int $userid The user ID.
     * @param int $excludesyllabusid The current syllabus ID to exclude.
     * @return array Array of importable syllabus records.
     */
    public static function get_importable_syllabi(int $userid, int $excludesyllabusid): array {
        global $DB;

        // Get all syllabus instances across all courses.
        $sql = "SELECT s.id, s.name, s.course, c.fullname AS coursename, cm.id AS cmid
                  FROM {syllabus} s
                  JOIN {course} c ON c.id = s.course
                  JOIN {course_modules} cm ON cm.instance = s.id
                  JOIN {modules} m ON m.id = cm.module AND m.name = 'syllabus'
                 WHERE s.id <> :excludeid
              ORDER BY c.fullname ASC, s.name ASC";

        $allsyllabi = $DB->get_records_sql($sql, ['excludeid' => $excludesyllabusid]);

        // Filter to ones the user can view.
        $result = [];
        foreach ($allsyllabi as $syllabus) {
            $context = \context_module::instance($syllabus->cmid, IGNORE_MISSING);
            if ($context && has_capability('mod/syllabus:view', $context, $userid)) {
                $sectioncount = $DB->count_records('syllabus_sections', ['syllabusid' => $syllabus->id]);
                $syllabus->sectioncount = $sectioncount;
                $result[] = $syllabus;
            }
        }

        return $result;
    }

    /**
     * Import sections from one syllabus into another.
     *
     * @param int $sourcesyllabusid The source syllabus ID.
     * @param int $targetsyllabusid The target syllabus ID.
     * @param string $mode Import mode: 'replace', 'append', or 'merge'.
     * @param int $userid The user performing the import.
     * @param \context_module $sourcecontext The source module context (for file copying).
     * @param \context_module $targetcontext The target module context (for file copying).
     */
    public static function import_sections(
        int $sourcesyllabusid,
        int $targetsyllabusid,
        string $mode,
        int $userid,
        \context_module $sourcecontext,
        \context_module $targetcontext
    ): void {
        global $DB;

        $sourcesections = section_manager::get_sections($sourcesyllabusid);

        switch ($mode) {
            case 'replace':
                self::import_replace($sourcesections, $targetsyllabusid, $userid, $sourcecontext, $targetcontext);
                break;
            case 'append':
                self::import_append($sourcesections, $targetsyllabusid, $userid, $sourcecontext, $targetcontext);
                break;
            case 'merge':
                self::import_merge($sourcesections, $targetsyllabusid, $userid, $sourcecontext, $targetcontext);
                break;
            default:
                throw new \moodle_exception('invalidimportmode', 'syllabus');
        }
    }

    /**
     * Replace all existing sections with imported ones.
     *
     * @param array $sourcesections Source sections.
     * @param int $targetsyllabusid Target syllabus ID.
     * @param int $userid User performing the import.
     * @param \context_module $sourcecontext Source context.
     * @param \context_module $targetcontext Target context.
     */
    private static function import_replace(
        array $sourcesections,
        int $targetsyllabusid,
        int $userid,
        \context_module $sourcecontext,
        \context_module $targetcontext
    ): void {
        global $DB;

        // Delete existing sections.
        $existingsections = section_manager::get_sections($targetsyllabusid);
        foreach ($existingsections as $section) {
            revision_manager::log_change($targetsyllabusid, $section->id, $userid, 'deleted', 'title', $section->title, null);
            $DB->delete_records('syllabus_sections', ['id' => $section->id]);
        }

        // Copy source sections.
        foreach ($sourcesections as $source) {
            self::copy_section($source, $targetsyllabusid, $source->sortorder, $userid, $sourcecontext, $targetcontext);
        }
    }

    /**
     * Append imported sections after existing ones.
     *
     * @param array $sourcesections Source sections.
     * @param int $targetsyllabusid Target syllabus ID.
     * @param int $userid User performing the import.
     * @param \context_module $sourcecontext Source context.
     * @param \context_module $targetcontext Target context.
     */
    private static function import_append(
        array $sourcesections,
        int $targetsyllabusid,
        int $userid,
        \context_module $sourcecontext,
        \context_module $targetcontext
    ): void {
        global $DB;

        $maxorder = $DB->get_field_sql(
            'SELECT MAX(sortorder) FROM {syllabus_sections} WHERE syllabusid = ?',
            [$targetsyllabusid]
        );
        $nextorder = ($maxorder !== false) ? $maxorder + 1 : 0;

        foreach ($sourcesections as $source) {
            self::copy_section($source, $targetsyllabusid, $nextorder, $userid, $sourcecontext, $targetcontext);
            $nextorder++;
        }
    }

    /**
     * Merge imported sections with existing ones by section type.
     *
     * @param array $sourcesections Source sections.
     * @param int $targetsyllabusid Target syllabus ID.
     * @param int $userid User performing the import.
     * @param \context_module $sourcecontext Source context.
     * @param \context_module $targetcontext Target context.
     */
    private static function import_merge(
        array $sourcesections,
        int $targetsyllabusid,
        int $userid,
        \context_module $sourcecontext,
        \context_module $targetcontext
    ): void {
        global $DB;

        $existingsections = section_manager::get_sections($targetsyllabusid);

        // Index existing sections by type (only for non-custom types).
        $existingbytype = [];
        foreach ($existingsections as $section) {
            if ($section->sectiontype !== 'custom') {
                $existingbytype[$section->sectiontype] = $section;
            }
        }

        $maxorder = $DB->get_field_sql(
            'SELECT MAX(sortorder) FROM {syllabus_sections} WHERE syllabusid = ?',
            [$targetsyllabusid]
        );
        $nextorder = ($maxorder !== false) ? $maxorder + 1 : 0;

        foreach ($sourcesections as $source) {
            if ($source->sectiontype !== 'custom' && isset($existingbytype[$source->sectiontype])) {
                // Update existing section of the same type.
                $existing = $existingbytype[$source->sectiontype];
                $oldcontent = $existing->content;

                $DB->update_record('syllabus_sections', (object) [
                    'id' => $existing->id,
                    'content' => $source->content,
                    'contentformat' => $source->contentformat,
                    'timemodified' => time(),
                ]);

                self::copy_files($source->id, $existing->id, $sourcecontext, $targetcontext);

                revision_manager::log_change(
                    $targetsyllabusid,
                    $existing->id,
                    $userid,
                    'imported',
                    'content',
                    $oldcontent,
                    $source->content
                );
            } else {
                // Append new section.
                self::copy_section($source, $targetsyllabusid, $nextorder, $userid, $sourcecontext, $targetcontext);
                $nextorder++;
            }
        }
    }

    /**
     * Copy a single section to the target syllabus.
     *
     * @param \stdClass $source The source section record.
     * @param int $targetsyllabusid The target syllabus ID.
     * @param int $sortorder The sort order for the new section.
     * @param int $userid The user performing the import.
     * @param \context_module $sourcecontext Source context.
     * @param \context_module $targetcontext Target context.
     * @return int The new section ID.
     */
    private static function copy_section(
        \stdClass $source,
        int $targetsyllabusid,
        int $sortorder,
        int $userid,
        \context_module $sourcecontext,
        \context_module $targetcontext
    ): int {
        global $DB;

        $now = time();
        $record = new \stdClass();
        $record->syllabusid = $targetsyllabusid;
        $record->title = $source->title;
        $record->content = $source->content;
        $record->contentformat = $source->contentformat;
        $record->sectiontype = $source->sectiontype;
        $record->sortorder = $sortorder;
        $record->visible = $source->visible;
        $record->timecreated = $now;
        $record->timemodified = $now;

        $newsectionid = $DB->insert_record('syllabus_sections', $record);

        // Copy files.
        self::copy_files($source->id, $newsectionid, $sourcecontext, $targetcontext);

        revision_manager::log_change($targetsyllabusid, $newsectionid, $userid, 'imported', 'title', null, $source->title);

        return $newsectionid;
    }

    /**
     * Copy files from one section to another across contexts.
     *
     * @param int $sourcesectionid Source section ID.
     * @param int $targetsectionid Target section ID.
     * @param \context_module $sourcecontext Source context.
     * @param \context_module $targetcontext Target context.
     */
    private static function copy_files(
        int $sourcesectionid,
        int $targetsectionid,
        \context_module $sourcecontext,
        \context_module $targetcontext
    ): void {
        $fs = get_file_storage();
        $files = $fs->get_area_files($sourcecontext->id, 'mod_syllabus', 'sectioncontent', $sourcesectionid);

        foreach ($files as $file) {
            if ($file->is_directory()) {
                continue;
            }
            $newfilerecord = [
                'contextid' => $targetcontext->id,
                'component' => 'mod_syllabus',
                'filearea' => 'sectioncontent',
                'itemid' => $targetsectionid,
                'filepath' => $file->get_filepath(),
                'filename' => $file->get_filename(),
            ];

            // Only copy if file doesn't already exist.
            if (
                !$fs->file_exists(
                    $newfilerecord['contextid'],
                    $newfilerecord['component'],
                    $newfilerecord['filearea'],
                    $newfilerecord['itemid'],
                    $newfilerecord['filepath'],
                    $newfilerecord['filename']
                )
            ) {
                $fs->create_file_from_storedfile($newfilerecord, $file);
            }
        }
    }
}
