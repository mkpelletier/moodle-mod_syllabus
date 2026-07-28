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
 * Unit tests for mod_syllabus section_manager.
 *
 * @package     mod_syllabus
 * @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_syllabus;

use mod_syllabus\local\section_manager;
use PHPUnit\Framework\Attributes\CoversClass;

defined('MOODLE_INTERNAL') || die();

/**
 * Tests for section_manager class.
 */
#[CoversClass(section_manager::class)]
final class section_manager_test extends \advanced_testcase {
    /**
     * Helper to create a syllabus instance and return its ID.
     *
     * @return \stdClass Object with syllabusid and course properties.
     */
    private function create_syllabus(): \stdClass {
        $course = $this->getDataGenerator()->create_course();
        $syllabus = $this->getDataGenerator()->create_module('syllabus', ['course' => $course->id]);
        $result = new \stdClass();
        $result->syllabusid = $syllabus->id;
        $result->course = $course;
        return $result;
    }

    /**
     * Test that default sections are created with correct types and order.
     */
    public function test_create_default_sections(): void {
        $this->resetAfterTest();
        $data = $this->create_syllabus();

        $sections = section_manager::get_sections($data->syllabusid);
        $this->assertCount(7, $sections);

        $types = array_column(array_values($sections), 'sectiontype');
        $this->assertEquals([
            'introduction',
            'outcomes',
            'studymaterials',
            'assessments',
            'bibliography',
            'schedule',
            'teachingteam',
        ], $types);
    }

    /**
     * Test getting sections with visible-only filter.
     */
    public function test_get_sections_visible_only(): void {
        global $DB;
        $this->resetAfterTest();
        $data = $this->create_syllabus();

        $sections = section_manager::get_sections($data->syllabusid);
        $firstsection = reset($sections);

        // Hide one section.
        section_manager::set_visibility($firstsection->id, false);

        $all = section_manager::get_sections($data->syllabusid);
        $visibleonly = section_manager::get_sections($data->syllabusid, true);

        $this->assertCount(7, $all);
        $this->assertCount(6, $visibleonly);
    }

    /**
     * Test getting a single section by ID.
     */
    public function test_get_section(): void {
        $this->resetAfterTest();
        $data = $this->create_syllabus();

        $sections = section_manager::get_sections($data->syllabusid);
        $firstsection = reset($sections);

        $section = section_manager::get_section($firstsection->id);
        $this->assertEquals($firstsection->id, $section->id);
        $this->assertEquals('introduction', $section->sectiontype);
    }

    /**
     * Test adding a custom section.
     */
    public function test_add_section(): void {
        $this->resetAfterTest();
        $data = $this->create_syllabus();

        $sectionid = section_manager::add_section($data->syllabusid, 'Custom Section', '<p>Content</p>');

        $section = section_manager::get_section($sectionid);
        $this->assertEquals('Custom Section', $section->title);
        $this->assertEquals('<p>Content</p>', $section->content);
        $this->assertEquals('custom', $section->sectiontype);
        $this->assertEquals(7, $section->sortorder); // After the 7 defaults (0-6).
    }

    /**
     * Test updating a section.
     */
    public function test_update_section(): void {
        $this->resetAfterTest();
        $data = $this->create_syllabus();

        $sections = section_manager::get_sections($data->syllabusid);
        $firstsection = reset($sections);

        section_manager::update_section($firstsection->id, 'New Title', '<p>New content</p>');

        $updated = section_manager::get_section($firstsection->id);
        $this->assertEquals('New Title', $updated->title);
        $this->assertEquals('<p>New content</p>', $updated->content);
    }

    /**
     * Test deleting a section.
     */
    public function test_delete_section(): void {
        global $DB;
        $this->resetAfterTest();
        $data = $this->create_syllabus();

        $sectionid = section_manager::add_section($data->syllabusid, 'To Delete');
        $this->assertTrue($DB->record_exists('syllabus_sections', ['id' => $sectionid]));

        section_manager::delete_section($sectionid);
        $this->assertFalse($DB->record_exists('syllabus_sections', ['id' => $sectionid]));
    }

    /**
     * Test toggling section visibility.
     */
    public function test_set_visibility(): void {
        $this->resetAfterTest();
        $data = $this->create_syllabus();

        $sections = section_manager::get_sections($data->syllabusid);
        $section = reset($sections);
        $this->assertEquals(1, $section->visible);

        section_manager::set_visibility($section->id, false);
        $hidden = section_manager::get_section($section->id);
        $this->assertEquals(0, $hidden->visible);

        section_manager::set_visibility($section->id, true);
        $shown = section_manager::get_section($section->id);
        $this->assertEquals(1, $shown->visible);
    }

    /**
     * Test moving a section down.
     */
    public function test_move_section_down(): void {
        $this->resetAfterTest();
        $data = $this->create_syllabus();

        $sections = array_values(section_manager::get_sections($data->syllabusid));
        $first = $sections[0];
        $second = $sections[1];

        section_manager::move_section($first->id, 'down');

        $moved = section_manager::get_section($first->id);
        $swapped = section_manager::get_section($second->id);

        $this->assertEquals($second->sortorder, $moved->sortorder);
        $this->assertEquals($first->sortorder, $swapped->sortorder);
    }

    /**
     * Test moving a section up.
     */
    public function test_move_section_up(): void {
        $this->resetAfterTest();
        $data = $this->create_syllabus();

        $sections = array_values(section_manager::get_sections($data->syllabusid));
        $second = $sections[1];
        $first = $sections[0];

        section_manager::move_section($second->id, 'up');

        $moved = section_manager::get_section($second->id);
        $swapped = section_manager::get_section($first->id);

        $this->assertEquals($first->sortorder, $moved->sortorder);
        $this->assertEquals($second->sortorder, $swapped->sortorder);
    }

    /**
     * Test moving the first section up does nothing.
     */
    public function test_move_first_section_up_noop(): void {
        $this->resetAfterTest();
        $data = $this->create_syllabus();

        $sections = array_values(section_manager::get_sections($data->syllabusid));
        $first = $sections[0];

        section_manager::move_section($first->id, 'up');

        $unchanged = section_manager::get_section($first->id);
        $this->assertEquals($first->sortorder, $unchanged->sortorder);
    }

    /**
     * Test moving the last section down does nothing.
     */
    public function test_move_last_section_down_noop(): void {
        $this->resetAfterTest();
        $data = $this->create_syllabus();

        $sections = array_values(section_manager::get_sections($data->syllabusid));
        $last = end($sections);

        section_manager::move_section($last->id, 'down');

        $unchanged = section_manager::get_section($last->id);
        $this->assertEquals($last->sortorder, $unchanged->sortorder);
    }
}
