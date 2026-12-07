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
 * Tests for assessment types.
 *
 * @package     mod_syllabus
 * @category    test
 * @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_syllabus\local;

use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Tests for assessment_types, and for saving the type with an assessment.
 */
#[CoversClass(assessment_types::class)]
#[CoversClass(alignment_manager::class)]
final class assessment_types_test extends \advanced_testcase {
    /**
     * Every type has a name and the form offers them all after "Not specified".
     */
    public function test_options_cover_every_type(): void {
        $options = assessment_types::options();

        $this->assertSame('', array_key_first($options));
        $this->assertSame(get_string('assessmenttype_none', 'syllabus'), $options['']);
        $this->assertSame(array_merge([''], assessment_types::keys()), array_keys($options));
        foreach (assessment_types::keys() as $type) {
            $this->assertNotSame('', assessment_types::name($type));
        }
        $this->assertSame('Quiz', assessment_types::name('quiz'));
        $this->assertSame('', assessment_types::name(''));
    }

    /**
     * Each type's icon module, where it has one, is an installed activity module.
     */
    public function test_icon_modules_exist(): void {
        $installed = \core_component::get_plugin_list('mod');
        foreach (assessment_types::keys() as $type) {
            $module = assessment_types::icon_module($type);
            if ($module !== null) {
                $this->assertArrayHasKey($module, $installed, "The icon module for '$type' must exist");
            }
        }
        $this->assertSame('assign', assessment_types::icon_module('assignment'));
        $this->assertNull(assessment_types::icon_module('other'));
        $this->assertNull(assessment_types::icon_module(''));
    }

    /**
     * Unknown types are cleaned to "not specified".
     */
    public function test_clean(): void {
        $this->assertSame('quiz', assessment_types::clean('quiz'));
        $this->assertSame('', assessment_types::clean('exam'));
        $this->assertSame('', assessment_types::clean(null));
    }

    /**
     * The type is saved with the assessment, and an unknown one is not.
     */
    public function test_type_is_saved_with_the_assessment(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $syllabus = $this->getDataGenerator()->create_module('syllabus', ['course' => $course->id]);
        $sectionid = $syllabus->id * 10 + 2;

        alignment_manager::save_assessments_from_form($syllabus->id, $sectionid, [
            ['shortname' => 'Oral', 'assessmenttype' => 'bigbluebutton', 'description' => '', 'weight' => 30],
            ['shortname' => 'Essay', 'assessmenttype' => 'nonsense', 'description' => '', 'weight' => 70],
            ['shortname' => 'Notes', 'description' => '', 'weight' => 0],
        ]);

        $types = [];
        foreach (alignment_manager::get_section_assessments($sectionid) as $item) {
            $types[$item->shortname] = $item->assessmenttype;
        }
        $this->assertSame(['Oral' => 'bigbluebutton', 'Essay' => '', 'Notes' => ''], $types);
    }
}
