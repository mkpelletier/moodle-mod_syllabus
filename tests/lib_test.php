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
 * Unit tests for mod_syllabus lib.php functions.
 *
 * @package     mod_syllabus
 * @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_syllabus;

defined('MOODLE_INTERNAL') || die();

use PHPUnit\Framework\Attributes\CoversFunction;

global $CFG;
require_once($CFG->dirroot . '/mod/syllabus/lib.php');

/**
 * Tests for mod_syllabus lib.php functions.
 */
#[CoversFunction('syllabus_supports')]
#[CoversFunction('syllabus_add_instance')]
#[CoversFunction('syllabus_update_instance')]
#[CoversFunction('syllabus_delete_instance')]
#[CoversFunction('syllabus_get_completion_state')]
#[CoversFunction('syllabus_get_coursemodule_info')]
final class lib_test extends \advanced_testcase {
    /**
     * Test syllabus_supports returns correct values.
     */
    public function test_supports_intro(): void {
        $this->assertTrue(syllabus_supports(FEATURE_MOD_INTRO));
    }

    /**
     * Test syllabus_supports for show description.
     */
    public function test_supports_show_description(): void {
        $this->assertTrue(syllabus_supports(FEATURE_SHOW_DESCRIPTION));
    }

    /**
     * Test syllabus_supports for completion tracks views.
     */
    public function test_supports_completion_tracks_views(): void {
        $this->assertTrue(syllabus_supports(FEATURE_COMPLETION_TRACKS_VIEWS));
    }

    /**
     * Test syllabus_supports for completion has rules.
     */
    public function test_supports_completion_has_rules(): void {
        $this->assertTrue(syllabus_supports(FEATURE_COMPLETION_HAS_RULES));
    }

    /**
     * Test syllabus_supports for backup.
     */
    public function test_supports_backup(): void {
        $this->assertTrue(syllabus_supports(FEATURE_BACKUP_MOODLE2));
    }

    /**
     * Test syllabus_supports for mod purpose.
     */
    public function test_supports_mod_purpose(): void {
        $this->assertEquals(MOD_PURPOSE_CONTENT, syllabus_supports(FEATURE_MOD_PURPOSE));
    }

    /**
     * Test syllabus_supports for groups (not supported).
     */
    public function test_supports_groups(): void {
        $this->assertFalse(syllabus_supports(FEATURE_GROUPS));
        $this->assertFalse(syllabus_supports(FEATURE_GROUPINGS));
    }

    /**
     * Test syllabus_supports returns null for unknown features.
     */
    public function test_supports_unknown(): void {
        $this->assertNull(syllabus_supports('unknownfeature'));
    }

    /**
     * Test adding a syllabus instance creates a record and default sections.
     */
    public function test_add_instance(): void {
        global $DB;
        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course();
        $syllabus = $this->getDataGenerator()->create_module('syllabus', ['course' => $course->id]);

        $this->assertTrue($DB->record_exists('syllabus', ['id' => $syllabus->id]));

        // Default sections should be created.
        $sections = $DB->get_records('syllabus_sections', ['syllabusid' => $syllabus->id]);
        $this->assertCount(7, $sections);
    }

    /**
     * Test updating a syllabus instance.
     */
    public function test_update_instance(): void {
        global $DB;
        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course();
        $syllabus = $this->getDataGenerator()->create_module('syllabus', ['course' => $course->id]);

        $record = $DB->get_record('syllabus', ['id' => $syllabus->id]);
        $record->instance = $record->id;
        $record->name = 'Updated Syllabus';

        $result = syllabus_update_instance($record);
        $this->assertTrue($result);

        $updated = $DB->get_record('syllabus', ['id' => $syllabus->id]);
        $this->assertEquals('Updated Syllabus', $updated->name);
    }

    /**
     * Test deleting a syllabus instance removes all related records.
     */
    public function test_delete_instance(): void {
        global $DB;
        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course();
        $syllabus = $this->getDataGenerator()->create_module('syllabus', ['course' => $course->id]);
        $syllabusid = $syllabus->id;

        // Confirm records exist before deletion.
        $this->assertTrue($DB->record_exists('syllabus', ['id' => $syllabusid]));
        $this->assertTrue($DB->record_exists('syllabus_sections', ['syllabusid' => $syllabusid]));

        $result = syllabus_delete_instance($syllabusid);
        $this->assertTrue($result);

        $this->assertFalse($DB->record_exists('syllabus', ['id' => $syllabusid]));
        $this->assertFalse($DB->record_exists('syllabus_sections', ['syllabusid' => $syllabusid]));
    }

    /**
     * Test deleting a nonexistent instance returns false.
     */
    public function test_delete_instance_nonexistent(): void {
        $this->resetAfterTest();
        $this->assertFalse(syllabus_delete_instance(999999));
    }

    /**
     * Test syllabus_get_coursemodule_info returns correct data.
     */
    public function test_get_coursemodule_info(): void {
        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course();
        $syllabus = $this->getDataGenerator()->create_module('syllabus', [
            'course' => $course->id,
            'name' => 'My Syllabus',
        ]);

        $cm = get_coursemodule_from_instance('syllabus', $syllabus->id);
        $info = syllabus_get_coursemodule_info($cm);

        $this->assertEquals('My Syllabus', $info->name);
    }

    /**
     * Test completion state when acknowledgement is not required.
     */
    public function test_completion_state_not_required(): void {
        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course(['enablecompletion' => 1]);
        $syllabus = $this->getDataGenerator()->create_module('syllabus', [
            'course' => $course->id,
            'completionacknowledge' => 0,
        ]);
        $user = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($user->id, $course->id);

        $cm = get_coursemodule_from_instance('syllabus', $syllabus->id);
        $result = syllabus_get_completion_state($course, $cm, $user->id, true);
        $this->assertTrue($result);
    }

    /**
     * Test completion state when acknowledgement is required but not done.
     */
    public function test_completion_state_not_acknowledged(): void {
        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course(['enablecompletion' => 1]);
        $syllabus = $this->getDataGenerator()->create_module('syllabus', [
            'course' => $course->id,
            'completionacknowledge' => 1,
        ]);
        $user = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($user->id, $course->id);

        $cm = get_coursemodule_from_instance('syllabus', $syllabus->id);
        $result = syllabus_get_completion_state($course, $cm, $user->id, true);
        $this->assertFalse($result);
    }

    /**
     * Test completion state when user has acknowledged.
     */
    public function test_completion_state_acknowledged(): void {
        global $DB;
        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course(['enablecompletion' => 1]);
        $syllabus = $this->getDataGenerator()->create_module('syllabus', [
            'course' => $course->id,
            'completionacknowledge' => 1,
        ]);
        $user = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($user->id, $course->id);

        // Insert acknowledgement record.
        $DB->insert_record('syllabus_acknowledgements', [
            'syllabusid' => $syllabus->id,
            'userid' => $user->id,
            'timeacknowledged' => time(),
        ]);

        $cm = get_coursemodule_from_instance('syllabus', $syllabus->id);
        $result = syllabus_get_completion_state($course, $cm, $user->id, true);
        $this->assertTrue($result);
    }
}
