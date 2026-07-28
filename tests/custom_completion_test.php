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
 * Unit tests for mod_syllabus custom_completion.
 *
 * @package     mod_syllabus
 * @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_syllabus;

use mod_syllabus\completion\custom_completion;
use PHPUnit\Framework\Attributes\CoversClass;

defined('MOODLE_INTERNAL') || die();

/**
 * Tests for custom_completion class.
 */
#[CoversClass(custom_completion::class)]
final class custom_completion_test extends \advanced_testcase {
    /**
     * Test get_defined_custom_rules returns expected rules.
     */
    public function test_get_defined_custom_rules(): void {
        $rules = custom_completion::get_defined_custom_rules();
        $this->assertCount(1, $rules);
        $this->assertContains('completionacknowledge', $rules);
    }

    /**
     * Test completion state is incomplete when user has not acknowledged.
     */
    public function test_get_state_incomplete(): void {
        global $DB;
        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course(['enablecompletion' => 1]);
        $syllabus = $this->getDataGenerator()->create_module('syllabus', [
            'course' => $course->id,
            'completion' => COMPLETION_TRACKING_AUTOMATIC,
            'completionacknowledge' => 1,
        ]);
        $user = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($user->id, $course->id);

        $cm = get_coursemodule_from_instance('syllabus', $syllabus->id);
        $cminfo = \cm_info::create($cm);

        $completion = new custom_completion($cminfo, $user->id);
        $state = $completion->get_state('completionacknowledge');

        $this->assertEquals(COMPLETION_INCOMPLETE, $state);
    }

    /**
     * Test completion state is complete when user has acknowledged.
     */
    public function test_get_state_complete(): void {
        global $DB;
        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course(['enablecompletion' => 1]);
        $syllabus = $this->getDataGenerator()->create_module('syllabus', [
            'course' => $course->id,
            'completion' => COMPLETION_TRACKING_AUTOMATIC,
            'completionacknowledge' => 1,
        ]);
        $user = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($user->id, $course->id);

        // Insert acknowledgement.
        $DB->insert_record('syllabus_acknowledgements', [
            'syllabusid' => $syllabus->id,
            'userid' => $user->id,
            'timeacknowledged' => time(),
        ]);

        $cm = get_coursemodule_from_instance('syllabus', $syllabus->id);
        $cminfo = \cm_info::create($cm);

        $completion = new custom_completion($cminfo, $user->id);
        $state = $completion->get_state('completionacknowledge');

        $this->assertEquals(COMPLETION_COMPLETE, $state);
    }

    /**
     * Test get_custom_rule_descriptions returns descriptions for all rules.
     */
    public function test_get_custom_rule_descriptions(): void {
        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course(['enablecompletion' => 1]);
        $syllabus = $this->getDataGenerator()->create_module('syllabus', [
            'course' => $course->id,
            'completion' => COMPLETION_TRACKING_AUTOMATIC,
            'completionacknowledge' => 1,
        ]);
        $user = $this->getDataGenerator()->create_user();

        $cm = get_coursemodule_from_instance('syllabus', $syllabus->id);
        $cminfo = \cm_info::create($cm);

        $completion = new custom_completion($cminfo, $user->id);
        $descriptions = $completion->get_custom_rule_descriptions();

        $this->assertArrayHasKey('completionacknowledge', $descriptions);
        $this->assertIsString($descriptions['completionacknowledge']);
    }

    /**
     * Test get_sort_order returns expected order.
     */
    public function test_get_sort_order(): void {
        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course(['enablecompletion' => 1]);
        $syllabus = $this->getDataGenerator()->create_module('syllabus', [
            'course' => $course->id,
            'completion' => COMPLETION_TRACKING_AUTOMATIC,
            'completionacknowledge' => 1,
        ]);
        $user = $this->getDataGenerator()->create_user();

        $cm = get_coursemodule_from_instance('syllabus', $syllabus->id);
        $cminfo = \cm_info::create($cm);

        $completion = new custom_completion($cminfo, $user->id);
        $order = $completion->get_sort_order();

        $this->assertEquals(['completionview', 'completionacknowledge'], $order);
    }

    /**
     * Test that an invalid rule throws an exception.
     */
    public function test_invalid_rule_throws(): void {
        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course(['enablecompletion' => 1]);
        $syllabus = $this->getDataGenerator()->create_module('syllabus', [
            'course' => $course->id,
            'completion' => COMPLETION_TRACKING_AUTOMATIC,
            'completionacknowledge' => 1,
        ]);
        $user = $this->getDataGenerator()->create_user();

        $cm = get_coursemodule_from_instance('syllabus', $syllabus->id);
        $cminfo = \cm_info::create($cm);

        $completion = new custom_completion($cminfo, $user->id);

        $this->expectException(\coding_exception::class);
        $completion->get_state('invalidrule');
    }
}
