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
 * Unit tests for mod_syllabus schedule_renderer.
 *
 * @package     mod_syllabus
 * @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_syllabus;

use mod_syllabus\local\access_filter;
use mod_syllabus\local\schedule_renderer;
use PHPUnit\Framework\Attributes\CoversClass;

defined('MOODLE_INTERNAL') || die();

/**
 * Tests for schedule_renderer class.
 */
#[CoversClass(schedule_renderer::class)]
final class schedule_renderer_test extends \advanced_testcase {
    protected function setUp(): void {
        parent::setUp();
        // The builder memoises per request, keyed on course id, and PHPUnit reuses course ids.
        \mod_syllabus\local\schedule_builder::wipe_static_cache();
    }

    /**
     * Test valid themes constant contains expected values.
     */
    public function test_valid_themes(): void {
        $expected = ['classic', 'dark', 'minimal', 'streaming', 'academic', 'colorful'];
        $this->assertEquals($expected, schedule_renderer::VALID_THEMES);
    }

    /**
     * Test get_theme_options returns all themes with string labels.
     */
    public function test_get_theme_options(): void {
        $options = schedule_renderer::get_theme_options();

        $this->assertCount(count(schedule_renderer::VALID_THEMES), $options);
        foreach (schedule_renderer::VALID_THEMES as $theme) {
            $this->assertArrayHasKey($theme, $options);
            $this->assertIsString($options[$theme]);
            $this->assertNotEmpty($options[$theme]);
        }
    }

    /**
     * The schedule renders with this plugin alone, whether or not mod_courseschedule exists.
     */
    public function test_render_html_without_courseschedule(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        $gen = $this->getDataGenerator();
        $course = $gen->create_course();
        $gen->create_module('assign', [
            'course' => $course->id,
            'name' => 'Essay one',
            'duedate' => time() + WEEKSECS,
        ]);
        $syllabus = $gen->create_module('syllabus', ['course' => $course->id]);

        $html = schedule_renderer::render_html($syllabus);

        $this->assertStringContainsString('syllabus-schedule-theme-classic', $html);
        $this->assertStringContainsString('Essay one', $html);
        $this->assertStringContainsString('badge-due', $html);
        $this->assertStringNotContainsString('courseschedule', $html);
    }

    /**
     * An empty course renders the empty notice, and an unknown theme falls back to classic.
     */
    public function test_render_html_empty_and_invalid_theme(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        $course = $this->getDataGenerator()->create_course();
        $syllabus = $this->getDataGenerator()->create_module('syllabus', [
            'course' => $course->id,
            'scheduletheme' => 'nonexistent_theme',
        ]);

        $html = schedule_renderer::render_html($syllabus);
        $this->assertStringContainsString('syllabus-schedule-empty', $html);

        $html = schedule_renderer::render_schedule([
            ['name' => 'X', 'timestamp' => time(), 'category' => 'due', 'isfuture' => true],
        ], 'nonexistent_theme');
        $this->assertStringContainsString('syllabus-schedule-theme-classic', $html);
    }

    /**
     * Rows render with their badges, pending marker, date note and staff label.
     */
    public function test_render_schedule(): void {
        $this->resetAfterTest();

        $schedule = [
            [
                'name' => 'Assignment 1',
                'timestamp' => time() + DAYSECS,
                'category' => 'due',
                'isfuture' => true,
                'datenote' => 'Extended for you; class date 1 May',
            ],
            [
                'name' => 'Quiz 1',
                'timestamp' => time() - DAYSECS,
                'category' => 'close',
                'isfuture' => false,
                'grouplabel' => 'Not for: Oral examination',
            ],
            [
                'name' => 'Essay <b>A</b>',
                'timestamp' => time() + DAYSECS,
                'category' => 'due',
                'isfuture' => true,
                'visibility' => access_filter::PENDING,
            ],
        ];

        $html = schedule_renderer::render_schedule($schedule, 'dark');

        $this->assertStringContainsString('syllabus-schedule-theme-dark', $html);
        $this->assertStringContainsString('type-due', $html);
        $this->assertStringContainsString('type-close', $html);
        $this->assertStringContainsString('future', $html);
        $this->assertStringContainsString('past', $html);
        $this->assertStringContainsString('badge-due', $html);
        $this->assertStringContainsString('badge-close', $html);
        $this->assertStringContainsString('Extended for you; class date 1 May', $html);
        $this->assertStringContainsString('Not for: Oral examination', $html);
        $this->assertStringContainsString('badge-option', $html);
        $this->assertStringContainsString('schedule-item future type-due pending', $html);
        $this->assertStringContainsString('Essay &lt;b&gt;A&lt;/b&gt;', $html, 'Activity names must be escaped');
    }

    /**
     * The syllabus's filter settings reach the builder, falling back to the site defaults.
     */
    public function test_options_for(): void {
        $this->resetAfterTest();

        $options = schedule_renderer::options_for((object) ['groupaware' => 0, 'showpending' => 0]);
        $this->assertFalse($options['groupaware']);
        $this->assertFalse($options['showpending']);
        $this->assertTrue($options['showduedates']);

        // A fresh install has never saved the settings page: both default on.
        $options = schedule_renderer::options_for((object) []);
        $this->assertTrue($options['groupaware']);
        $this->assertTrue($options['showpending']);

        set_config('defaultshowpending', 0, 'mod_syllabus');
        $options = schedule_renderer::options_for((object) []);
        $this->assertFalse($options['showpending']);
    }

    /**
     * A signed-in user is offered the download and their own subscribe URL.
     */
    public function test_feed_links_offer_personal_subscription(): void {
        global $CFG, $DB;
        $this->resetAfterTest();

        $CFG->calendar_exportsalt = str_repeat('s', 40);
        $gen = $this->getDataGenerator();
        $course = $gen->create_course();
        $student = $gen->create_and_enrol($course, 'student');
        $syllabus = $gen->create_module('syllabus', ['course' => $course->id]);
        $record = $DB->get_record('syllabus', ['id' => $syllabus->id]);

        $this->setUser($student);
        $html = schedule_renderer::render_html($record, (int) $syllabus->cmid);

        $this->assertStringContainsString('/mod/syllabus/feed.php?cmid=' . $syllabus->cmid, $html);
        $token = local\schedule_feed::user_token((int) $student->id, $record);
        $this->assertStringContainsString('authtoken=' . $token, $html);
        $this->assertStringContainsString('userid=' . $student->id, $html);
    }
}
