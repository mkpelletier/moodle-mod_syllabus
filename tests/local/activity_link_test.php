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
 * Tests for the link between an assessment and a course activity.
 *
 * @package     mod_syllabus
 * @category    test
 * @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_syllabus\local;

use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Tests for activity_link.
 */
#[CoversClass(activity_link::class)]
final class activity_link_test extends \advanced_testcase {
    /**
     * The choices are the course's activities with a page of their own, syllabi left out.
     */
    public function test_options(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $assign = $this->getDataGenerator()->create_module('assign', ['course' => $course->id, 'name' => 'Essay']);
        $label = $this->getDataGenerator()->create_module('label', ['course' => $course->id]);
        $syllabus = $this->getDataGenerator()->create_module('syllabus', ['course' => $course->id]);
        $othercourse = $this->getDataGenerator()->create_course();
        $elsewhere = $this->getDataGenerator()->create_module('assign', ['course' => $othercourse->id]);

        $options = activity_link::options((int) $course->id);

        $this->assertSame(get_string('assessmentactivity_none', 'syllabus'), $options[0]);
        $this->assertSame('Essay (Assignment)', $options[$assign->cmid]);
        $this->assertArrayNotHasKey($label->cmid, $options);
        $this->assertArrayNotHasKey($syllabus->cmid, $options);
        $this->assertArrayNotHasKey($elsewhere->cmid, $options);
    }

    /**
     * Only an activity of the course is a link; anything else is none.
     */
    public function test_clean(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $assign = $this->getDataGenerator()->create_module('assign', ['course' => $course->id]);
        $othercourse = $this->getDataGenerator()->create_course();
        $elsewhere = $this->getDataGenerator()->create_module('assign', ['course' => $othercourse->id]);

        $this->assertSame((int) $assign->cmid, activity_link::clean((int) $assign->cmid, (int) $course->id));
        $this->assertNull(activity_link::clean((int) $elsewhere->cmid, (int) $course->id));
        $this->assertNull(activity_link::clean(0, (int) $course->id));
        $this->assertNull(activity_link::clean(null, (int) $course->id));
        $this->assertNull(activity_link::clean(999999, (int) $course->id));
    }

    /**
     * Restoring a whole course moves each link to the restored activity.
     */
    public function test_course_restore_follows_the_activity(): void {
        global $DB, $CFG;
        require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
        require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $assign = $this->getDataGenerator()->create_module('assign', ['course' => $course->id, 'name' => 'Essay']);
        $syllabus = $this->getDataGenerator()->create_module('syllabus', ['course' => $course->id]);
        $sectionid = (int) $DB->get_field(
            'syllabus_sections',
            'id',
            ['syllabusid' => $syllabus->id, 'sectiontype' => 'assessments']
        );
        alignment_manager::save_assessments_from_form($syllabus->id, $sectionid, [
            ['shortname' => 'Essay', 'description' => 'x', 'cmid' => $assign->cmid, 'markernotes' => '<p>Notes</p>'],
        ]);

        $bc = new \backup_controller(
            \backup::TYPE_1COURSE,
            $course->id,
            \backup::FORMAT_MOODLE,
            \backup::INTERACTIVE_NO,
            \backup::MODE_IMPORT,
            get_admin()->id
        );
        $bc->execute_plan();
        $backupid = $bc->get_backupid();
        $bc->destroy();

        $newcourse = $this->getDataGenerator()->create_course();
        $rc = new \restore_controller(
            $backupid,
            $newcourse->id,
            \backup::INTERACTIVE_NO,
            \backup::MODE_IMPORT,
            get_admin()->id,
            \backup::TARGET_EXISTING_ADDING
        );
        $rc->execute_precheck();
        $rc->execute_plan();
        $rc->destroy();

        $newassign = $DB->get_record('assign', ['course' => $newcourse->id], 'id', MUST_EXIST);
        $newcmid = (int) get_coursemodule_from_instance('assign', $newassign->id, $newcourse->id)->id;
        $newsyllabus = $DB->get_record('syllabus', ['course' => $newcourse->id], 'id', MUST_EXIST);
        $item = $DB->get_record('syllabus_assessment_items', ['syllabusid' => $newsyllabus->id], '*', MUST_EXIST);
        $this->assertSame($newcmid, (int) $item->cmid);
        $this->assertSame('<p>Notes</p>', $item->markernotes);
    }

    /**
     * Without a restored copy, a link stays only when its activity is in the course restored into.
     */
    public function test_remap_without_a_restored_copy(): void {
        global $DB;
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $other = $this->getDataGenerator()->create_course();
        $assign = $this->getDataGenerator()->create_module('assign', ['course' => $course->id]);
        $syllabus = $this->getDataGenerator()->create_module('syllabus', ['course' => $course->id]);
        $DB->insert_record('syllabus_assessment_items', (object) [
            'syllabusid' => $syllabus->id, 'sectionid' => 1, 'shortname' => 'A', 'cmid' => $assign->cmid,
        ]);
        $none = fn(int $cmid): int => 0;

        activity_link::remap_after_restore((int) $syllabus->id, (int) $course->id, $none);
        $this->assertSame(
            (int) $assign->cmid,
            (int) $DB->get_field('syllabus_assessment_items', 'cmid', ['syllabusid' => $syllabus->id])
        );

        activity_link::remap_after_restore((int) $syllabus->id, (int) $other->id, $none);
        $this->assertNull($DB->get_field('syllabus_assessment_items', 'cmid', ['syllabusid' => $syllabus->id]));
    }
}
