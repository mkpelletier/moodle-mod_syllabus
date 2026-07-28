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

use mod_syllabus\local\schedule_renderer;
use PHPUnit\Framework\Attributes\CoversClass;

defined('MOODLE_INTERNAL') || die();

/**
 * Tests for schedule_renderer class.
 */
#[CoversClass(schedule_renderer::class)]
final class schedule_renderer_test extends \advanced_testcase {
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
     * Test is_available returns correct value based on courseschedule installation.
     */
    public function test_is_available(): void {
        $expected = class_exists(\mod_courseschedule\local\schedule_builder::class);
        $this->assertEquals($expected, schedule_renderer::is_available());
    }

    /**
     * Test render_html produces output for a course.
     */
    public function test_render_html(): void {
        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course();
        $html = schedule_renderer::render_html($course->id, 'classic');

        // Should return some HTML regardless of whether courseschedule is installed.
        $this->assertNotEmpty($html);

        if (!schedule_renderer::is_available()) {
            $this->assertStringContainsString('alert-warning', $html);
        }
    }

    /**
     * Test render_html with invalid theme does not throw.
     */
    public function test_render_html_invalid_theme(): void {
        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course();
        // Should not throw, even with invalid theme — falls back to 'classic'.
        $html = schedule_renderer::render_html($course->id, 'nonexistent_theme');
        $this->assertNotEmpty($html);
    }

    /**
     * Test render_fallback produces expected HTML structure.
     */
    public function test_render_fallback(): void {
        $this->resetAfterTest();

        // Use reflection to call the private render_fallback method.
        $method = new \ReflectionMethod(schedule_renderer::class, 'render_fallback');
        $method->setAccessible(true);

        $schedule = [
            [
                'name' => 'Assignment 1',
                'timestamp' => time() + 86400,
                'category' => 'due',
                'isfuture' => true,
            ],
            [
                'name' => 'Quiz 1',
                'timestamp' => time() - 86400,
                'category' => 'close',
                'isfuture' => false,
            ],
        ];

        $html = $method->invoke(null, $schedule, 'classic');

        $this->assertStringContainsString('courseschedule-theme-classic', $html);
        $this->assertStringContainsString('Assignment 1', $html);
        $this->assertStringContainsString('Quiz 1', $html);
        $this->assertStringContainsString('type-due', $html);
        $this->assertStringContainsString('type-close', $html);
        $this->assertStringContainsString('future', $html);
        $this->assertStringContainsString('past', $html);
        $this->assertStringContainsString('badge-due', $html);
        $this->assertStringContainsString('badge-close', $html);
    }
}
