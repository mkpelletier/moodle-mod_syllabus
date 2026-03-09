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
 * Revision history manager for mod_syllabus.
 *
 * @package     mod_syllabus
 * @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_syllabus\local;

defined('MOODLE_INTERNAL') || die();

/**
 * Manages revision history for syllabus sections (audit trail).
 */
class revision_manager {
    /**
     * Log a change to the revision history.
     *
     * @param int $syllabusid The syllabus instance ID.
     * @param int|null $sectionid The section ID, or null for syllabus-level changes.
     * @param int $userid The user who made the change.
     * @param string $action The action: created, updated, deleted, reordered, visibility, imported, template_applied.
     * @param string|null $field The field that changed.
     * @param string|null $oldvalue The previous value.
     * @param string|null $newvalue The new value.
     * @return int The revision record ID.
     */
    public static function log_change(
        int $syllabusid,
        ?int $sectionid,
        int $userid,
        string $action,
        ?string $field = null,
        ?string $oldvalue = null,
        ?string $newvalue = null
    ): int {
        global $DB;

        $record = new \stdClass();
        $record->syllabusid = $syllabusid;
        $record->sectionid = $sectionid;
        $record->userid = $userid;
        $record->action = $action;
        $record->field = $field;
        $record->oldvalue = $oldvalue;
        $record->newvalue = $newvalue;
        $record->timecreated = time();

        return $DB->insert_record('syllabus_revisions', $record);
    }

    /**
     * Get revision history for a syllabus with optional section filter.
     *
     * @param int $syllabusid The syllabus instance ID.
     * @param int|null $sectionid Optional section ID filter.
     * @param int $limitfrom Pagination offset.
     * @param int $limitnum Number of records to return.
     * @return array Array of revision records with user data.
     */
    public static function get_revisions(
        int $syllabusid,
        ?int $sectionid = null,
        int $limitfrom = 0,
        int $limitnum = 50
    ): array {
        global $DB;

        $params = ['syllabusid' => $syllabusid];
        $where = 'r.syllabusid = :syllabusid';

        if ($sectionid !== null) {
            $where .= ' AND r.sectionid = :sectionid';
            $params['sectionid'] = $sectionid;
        }

        $sql = "SELECT r.*, u.firstname, u.lastname, u.email,
                       s.title AS sectiontitle
                  FROM {syllabus_revisions} r
                  JOIN {user} u ON u.id = r.userid
             LEFT JOIN {syllabus_sections} s ON s.id = r.sectionid
                 WHERE {$where}
              ORDER BY r.timecreated DESC, r.id DESC";

        return $DB->get_records_sql($sql, $params, $limitfrom, $limitnum);
    }

    /**
     * Get the total count of revisions for pagination.
     *
     * @param int $syllabusid The syllabus instance ID.
     * @param int|null $sectionid Optional section ID filter.
     * @return int The total count.
     */
    public static function get_revision_count(int $syllabusid, ?int $sectionid = null): int {
        global $DB;

        $params = ['syllabusid' => $syllabusid];
        $where = 'syllabusid = :syllabusid';

        if ($sectionid !== null) {
            $where .= ' AND sectionid = :sectionid';
            $params['sectionid'] = $sectionid;
        }

        return $DB->count_records_select('syllabus_revisions', $where, $params);
    }

    /**
     * Get a single revision record.
     *
     * @param int $revisionid The revision ID.
     * @return \stdClass The revision record.
     */
    public static function get_revision(int $revisionid): \stdClass {
        global $DB;
        return $DB->get_record('syllabus_revisions', ['id' => $revisionid], '*', MUST_EXIST);
    }

    /**
     * Delete all revisions for a syllabus instance.
     *
     * @param int $syllabusid The syllabus instance ID.
     */
    public static function purge_revisions(int $syllabusid): void {
        global $DB;
        $DB->delete_records('syllabus_revisions', ['syllabusid' => $syllabusid]);
    }
}
