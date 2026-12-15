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
 * The link between a syllabus assessment and the course activity it is done in.
 *
 * @package     mod_syllabus
 * @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_syllabus\local;

/**
 * The link between a syllabus assessment and the course activity it is done in.
 *
 * The link is optional and stored in syllabus_assessment_items.cmid. It only ever names an activity of the
 * syllabus's own course: a link that no longer resolves there (the activity was deleted, or the syllabus was
 * restored into another course without it) counts as no link, and the item keeps its label and type.
 */
class activity_link {
    /**
     * The activities an assessment can be linked to, for a form select, starting with "None".
     *
     * Activities that have no page of their own (such as text and media areas), syllabi and activities being deleted
     * are left out. They come in the order of the course page.
     *
     * @param int $courseid The course.
     * @return array Course module ID => display name; 0 for none.
     */
    public static function options(int $courseid): array {
        $options = [0 => get_string('assessmentactivity_none', 'syllabus')];
        $modinfo = get_fast_modinfo($courseid);
        foreach ($modinfo->get_cms() as $cm) {
            if (!self::can_link($cm)) {
                continue;
            }
            $options[(int) $cm->id] = get_string('assessmentactivity_option', 'syllabus', (object) [
                'name' => $cm->get_formatted_name(),
                'type' => $cm->get_module_type_name(),
            ]);
        }
        return $options;
    }

    /**
     * A course module ID that can be stored as a link for a syllabus in the given course, or null.
     *
     * @param int|null $cmid The course module ID asked for; 0 or null for none.
     * @param int $courseid The syllabus's course.
     * @return int|null
     */
    public static function clean(?int $cmid, int $courseid): ?int {
        return self::get_cm($cmid, $courseid) ? (int) $cmid : null;
    }

    /**
     * The linked activity, or null when the link does not resolve in the course.
     *
     * @param int|null $cmid The stored course module ID.
     * @param int $courseid The syllabus's course.
     * @return \cm_info|null
     */
    public static function get_cm(?int $cmid, int $courseid): ?\cm_info {
        if (empty($cmid)) {
            return null;
        }
        $cms = get_fast_modinfo($courseid)->get_cms();
        $cm = $cms[$cmid] ?? null;
        return $cm && self::can_link($cm) ? $cm : null;
    }

    /**
     * Whether an activity can be the one an assessment is done in.
     *
     * @param \cm_info $cm The activity.
     * @return bool
     */
    private static function can_link(\cm_info $cm): bool {
        return $cm->modname !== 'syllabus' && !$cm->deletioninprogress && $cm->has_view();
    }

    /**
     * After a restore, point each link of a syllabus at the restored copy of its activity.
     *
     * A link whose activity was restored too follows it. Otherwise the link is kept only when the activity it names
     * is in the course restored into (a syllabus duplicated within its own course); anywhere else it is dropped.
     *
     * @param int $syllabusid The restored syllabus.
     * @param int $courseid The course it was restored into.
     * @param callable $mapped Given an old course module ID, returns its restored ID, or 0 when it was not restored.
     */
    public static function remap_after_restore(int $syllabusid, int $courseid, callable $mapped): void {
        global $DB;
        $items = $DB->get_records_select(
            'syllabus_assessment_items',
            'syllabusid = :syllabusid AND cmid IS NOT NULL',
            ['syllabusid' => $syllabusid],
            '',
            'id, cmid'
        );
        foreach ($items as $item) {
            $newcmid = (int) $mapped((int) $item->cmid);
            if (!$newcmid && $DB->record_exists('course_modules', ['id' => $item->cmid, 'course' => $courseid])) {
                $newcmid = (int) $item->cmid;
            }
            if ($newcmid !== (int) $item->cmid) {
                $DB->update_record('syllabus_assessment_items', (object) [
                    'id' => $item->id,
                    'cmid' => $newcmid ?: null,
                ]);
            }
        }
    }
}
