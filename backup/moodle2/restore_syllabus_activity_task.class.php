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
 * Restore task for mod_syllabus.
 *
 * @package     mod_syllabus
 * @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/mod/syllabus/backup/moodle2/restore_syllabus_stepslib.php');

/**
 * Restore task class for mod_syllabus.
 */
class restore_syllabus_activity_task extends restore_activity_task {
    /**
     * No specific settings for this activity.
     */
    protected function define_my_settings(): void {
    }

    /**
     * Define restore steps.
     */
    protected function define_my_steps(): void {
        $this->add_step(new restore_syllabus_activity_structure_step('syllabus_structure', 'syllabus.xml'));
    }

    /**
     * Decode content links.
     *
     * @return array
     */
    public static function define_decode_contents(): array {
        $contents = [];

        $contents[] = new restore_decode_content('syllabus', ['intro'], 'syllabus');
        $contents[] = new restore_decode_content('syllabus_sections', ['content'], 'syllabus_section');

        return $contents;
    }

    /**
     * Define decode rules.
     *
     * @return array
     */
    public static function define_decode_rules(): array {
        $rules = [];

        $rules[] = new restore_decode_rule('SYLLABUSVIEWBYID', '/mod/syllabus/view.php?id=$1', 'course_module');
        $rules[] = new restore_decode_rule('SYLLABUSINDEX', '/mod/syllabus/index.php?id=$1', 'course');

        return $rules;
    }

    /**
     * Define restore log rules.
     *
     * @return array
     */
    public static function define_restore_log_rules(): array {
        $rules = [];

        $rules[] = new restore_log_rule('syllabus', 'view', 'view.php?id={course_module}', '{syllabus}');

        return $rules;
    }

    /**
     * Define restore log rules for course level.
     *
     * @return array
     */
    public static function define_restore_log_rules_for_course(): array {
        $rules = [];

        $rules[] = new restore_log_rule('syllabus', 'view all', 'index.php?id={course}', null);

        return $rules;
    }

    /**
     * Once every activity is restored, point the assessments' activity links at the restored activities.
     */
    public function after_restore(): void {
        $restoreid = $this->get_restoreid();
        \mod_syllabus\local\activity_link::remap_after_restore(
            (int) $this->get_activityid(),
            (int) $this->get_courseid(),
            function (int $oldcmid) use ($restoreid): int {
                $mapping = restore_dbops::get_backup_ids_record($restoreid, 'course_module', $oldcmid);
                return $mapping ? (int) $mapping->newitemid : 0;
            }
        );
    }
}
