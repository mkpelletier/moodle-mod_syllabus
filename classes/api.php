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
 * What other plugins may read from the syllabus.
 *
 * @package     mod_syllabus
 * @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_syllabus;

use mod_syllabus\local\activity_link;
use mod_syllabus\local\alignment_manager;
use mod_syllabus\local\assessment_types;

/**
 * What other plugins may read from the syllabus.
 *
 * This is the stable way in: the tables behind it may change between releases, this class's answers will not.
 * Nothing here checks the current user's capabilities; callers decide who sees what they return.
 */
class api {
    /**
     * The syllabus's assessment for a course activity: what the course designers wrote about the task.
     *
     * Only what students of the course can see counts: syllabi that are hidden or being deleted, and hidden sections,
     * are left out. An assessment linked to the activity comes first. When none is, an assessment whose label matches
     * the activity's name is used (case, spacing and punctuation aside, either name may run on past the other,
     * as "Essay 2" and "Essay 2: Hesed in Ruth" do), provided its type is unset or fits the activity, it is not
     * linked to another activity, and it is the only such match in the course.
     *
     * The answer includes the notes for markers. Show them only to people with mod/syllabus:viewmarkernotes in the
     * syllabus's context ('syllabuscmid'), and never to students.
     *
     * @param int $cmid The course module ID of the activity.
     * @return array|null Null when no assessment applies. Otherwise: match ('link' or 'name'), syllabuscmid,
     *     syllabusname, id, label, type (a key such as 'assignment', or ''), typename, weight (a percentage, 0 when not
     *     given), description, descriptionformat, markernotes, markernotesformat, outcomes (each with shortname and
     *     description, plain text), sectiontitle, sectiontext and sectiontextformat (the text of the section the
     *     assessment is in, which may set rules for every assessment). Formatted fields are as stored: run them
     *     through format_text() in the syllabus's context before showing them.
     */
    public static function assessment_for_activity(int $cmid): ?array {
        global $DB;

        $courseid = (int) $DB->get_field('course_modules', 'course', ['id' => $cmid]);
        if (!$courseid) {
            return null;
        }
        $modinfo = get_fast_modinfo($courseid);
        $cm = $modinfo->get_cms()[$cmid] ?? null;
        if (!$cm || $cm->modname === 'syllabus') {
            return null;
        }
        $syllabi = [];
        foreach ($modinfo->get_instances_of('syllabus') as $syllabuscm) {
            if ($syllabuscm->visible && !$syllabuscm->deletioninprogress) {
                $syllabi[(int) $syllabuscm->instance] = $syllabuscm;
            }
        }
        if (!$syllabi) {
            return null;
        }

        [$insql, $params] = $DB->get_in_or_equal(array_keys($syllabi), SQL_PARAMS_NAMED);
        $sql = "SELECT a.*, s.title AS sectiontitle, s.content AS sectiontext, s.contentformat AS sectiontextformat
                  FROM {syllabus_assessment_items} a
                  JOIN {syllabus_sections} s ON s.id = a.sectionid
                 WHERE a.syllabusid $insql AND s.visible = 1
              ORDER BY s.sortorder ASC, a.sortorder ASC, a.id ASC";
        $items = $DB->get_records_sql($sql, $params);

        $match = 'link';
        $chosen = null;
        foreach ($items as $item) {
            if ((int) $item->cmid === $cmid) {
                $chosen = $item;
                break;
            }
        }
        if ($chosen === null) {
            $match = 'name';
            $type = assessment_types::for_module($cm->modname);
            $name = self::normalise($cm->name);
            $candidates = array_filter($items, function (\stdClass $item) use ($type, $name, $courseid): bool {
                return activity_link::get_cm((int) $item->cmid, $courseid) === null
                    && in_array((string) $item->assessmenttype, ['', $type], true)
                    && self::names_match(self::normalise($item->shortname), $name);
            });
            if (count($candidates) !== 1) {
                return null;
            }
            $chosen = reset($candidates);
        }

        $syllabuscm = $syllabi[(int) $chosen->syllabusid];
        $outcomes = [];
        foreach (alignment_manager::get_assessment_outcomes([$chosen->id])[$chosen->id] ?? [] as $outcome) {
            $outcomes[] = ['shortname' => (string) $outcome->shortname, 'description' => (string) $outcome->description];
        }
        $type = assessment_types::clean($chosen->assessmenttype);
        return [
            'match' => $match,
            'syllabuscmid' => (int) $syllabuscm->id,
            'syllabusname' => $syllabuscm->get_formatted_name(),
            'id' => (int) $chosen->id,
            'label' => (string) $chosen->shortname,
            'type' => $type,
            'typename' => assessment_types::name($type),
            'weight' => max(0, (int) $chosen->weight),
            'description' => (string) $chosen->description,
            'descriptionformat' => (int) $chosen->descriptionformat,
            'markernotes' => (string) $chosen->markernotes,
            'markernotesformat' => (int) $chosen->markernotesformat,
            'outcomes' => $outcomes,
            'sectiontitle' => (string) $chosen->sectiontitle,
            'sectiontext' => (string) $chosen->sectiontext,
            'sectiontextformat' => (int) $chosen->sectiontextformat,
        ];
    }

    /**
     * A name reduced to lower-case words and numbers, single-spaced.
     *
     * @param string $name The name.
     * @return string
     */
    private static function normalise(string $name): string {
        $name = \core_text::strtolower(strip_tags($name));
        return trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', $name) ?? '');
    }

    /**
     * Whether two normalised names are the same, or one is the other followed by more words.
     *
     * @param string $label The assessment's label.
     * @param string $name The activity's name.
     * @return bool
     */
    private static function names_match(string $label, string $name): bool {
        if ($label === '' || $name === '') {
            return false;
        }
        return $label === $name || str_starts_with($name, $label . ' ') || str_starts_with($label, $name . ' ');
    }
}
