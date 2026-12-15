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
 * Tests for the syllabus API other plugins read.
 *
 * @package     mod_syllabus
 * @category    test
 * @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_syllabus;

use mod_syllabus\local\alignment_manager;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Tests for api.
 */
#[CoversClass(api::class)]
final class api_test extends \advanced_testcase {
    /** @var \stdClass The course. */
    private \stdClass $course;

    /** @var \stdClass The syllabus. */
    private \stdClass $syllabus;

    /**
     * A course with a syllabus.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->course = $this->getDataGenerator()->create_course();
        $this->syllabus = $this->getDataGenerator()->create_module('syllabus', ['course' => $this->course->id]);
    }

    /**
     * The syllabus's section of a type.
     *
     * @param string $type The section type.
     * @return \stdClass
     */
    private function section(string $type): \stdClass {
        global $DB;
        return $DB->get_record(
            'syllabus_sections',
            ['syllabusid' => $this->syllabus->id, 'sectiontype' => $type],
            '*',
            MUST_EXIST
        );
    }

    /**
     * Save assessments in the syllabus's Assessments section.
     *
     * @param array $items Item data, as save_assessments_from_form takes them.
     */
    private function assessments(array $items): void {
        alignment_manager::save_assessments_from_form($this->syllabus->id, (int) $this->section('assessments')->id, $items);
    }

    /**
     * The id of an assessment by its label.
     *
     * @param string $label The label.
     * @return int
     */
    private function item(string $label): int {
        global $DB;
        return (int) $DB->get_field(
            'syllabus_assessment_items',
            'id',
            ['syllabusid' => $this->syllabus->id, 'shortname' => $label],
            MUST_EXIST
        );
    }

    /**
     * A linked assessment is found, with everything the course designers wrote about it.
     */
    public function test_linked_assessment(): void {
        global $DB;
        $assign = $this->getDataGenerator()->create_module('assign', ['course' => $this->course->id, 'name' => 'Final paper']);
        $section = $this->section('assessments');
        $DB->update_record('syllabus_sections', (object) [
            'id' => $section->id,
            'content' => '<p>All essays use footnotes.</p>',
        ]);
        alignment_manager::save_outcomes_from_form($this->syllabus->id, (int) $this->section('outcomes')->id, [
            ['shortname' => 'LO1', 'description' => 'Interpret a text', 'bloomlevel' => 'analyse'],
        ]);
        $outcomeid = (int) $DB->get_field('syllabus_outcome_items', 'id', ['shortname' => 'LO1']);
        $this->assessments([
            ['shortname' => 'Essay 2', 'description' => '<p>Write 1,500 words.</p>', 'weight' => 40,
                'cmid' => $assign->cmid, 'outcomeids' => [$outcomeid],
                'markernotes' => '<p>Reward a clear thesis.</p>', 'markernotesformat' => FORMAT_HTML],
        ]);

        $found = api::assessment_for_activity((int) $assign->cmid);

        $this->assertSame('link', $found['match']);
        $this->assertSame((int) $this->syllabus->cmid, $found['syllabuscmid']);
        $this->assertSame('Essay 2', $found['label']);
        $this->assertSame('assignment', $found['type'], 'The type is taken from the linked activity.');
        $this->assertSame(40, $found['weight']);
        $this->assertSame('<p>Write 1,500 words.</p>', $found['description']);
        $this->assertSame('<p>Reward a clear thesis.</p>', $found['markernotes']);
        $this->assertSame([['shortname' => 'LO1', 'description' => 'Interpret a text']], $found['outcomes']);
        $this->assertSame('<p>All essays use footnotes.</p>', $found['sectiontext']);
    }

    /**
     * Without a link, an assessment whose label matches the activity's name is used, if it is the only one.
     */
    public function test_name_match(): void {
        $assign = $this->getDataGenerator()->create_module(
            'assign',
            ['course' => $this->course->id, 'name' => 'Essay 2: Hesed in Ruth']
        );
        $this->assessments([
            ['shortname' => 'Essay 1', 'description' => 'First', 'assessmenttype' => 'assignment'],
            ['shortname' => 'essay  2', 'description' => 'Second', 'assessmenttype' => 'assignment'],
            ['shortname' => 'Essay 20', 'description' => 'Twentieth', 'assessmenttype' => ''],
        ]);

        $found = api::assessment_for_activity((int) $assign->cmid);

        $this->assertSame('name', $found['match']);
        $this->assertSame('essay  2', $found['label']);
    }

    /**
     * Two matching names, a type that does not fit, or an item linked elsewhere give no answer by name.
     */
    public function test_no_name_match_when_unsure(): void {
        $assign = $this->getDataGenerator()->create_module('assign', ['course' => $this->course->id, 'name' => 'Essay']);
        $other = $this->getDataGenerator()->create_module('assign', ['course' => $this->course->id, 'name' => 'Other']);

        $this->assessments([['shortname' => 'Essay', 'description' => '', 'assessmenttype' => 'quiz']]);
        $this->assertNull(api::assessment_for_activity((int) $assign->cmid), 'A quiz is not an assignment.');

        $this->assessments([['shortname' => 'Essay', 'description' => '', 'cmid' => $other->cmid]]);
        $this->assertNull(api::assessment_for_activity((int) $assign->cmid), 'It is linked to another activity.');

        $this->assessments([
            ['shortname' => 'Essay', 'description' => 'One'],
            ['shortname' => 'Essay', 'description' => 'Two'],
        ]);
        $this->assertNull(api::assessment_for_activity((int) $assign->cmid), 'Two match.');
    }

    /**
     * A link wins over a name that matches.
     */
    public function test_link_wins(): void {
        $assign = $this->getDataGenerator()->create_module('assign', ['course' => $this->course->id, 'name' => 'Essay']);
        $this->assessments([
            ['shortname' => 'Essay', 'description' => 'By name'],
            ['shortname' => 'Paper', 'description' => 'By link', 'cmid' => $assign->cmid],
        ]);

        $this->assertSame('Paper', api::assessment_for_activity((int) $assign->cmid)['label']);
    }

    /**
     * What students cannot see does not count: a hidden section or a hidden syllabus.
     */
    public function test_hidden_is_left_out(): void {
        global $DB;
        $assign = $this->getDataGenerator()->create_module('assign', ['course' => $this->course->id, 'name' => 'Essay']);
        $this->assessments([['shortname' => 'Essay', 'description' => 'x', 'cmid' => $assign->cmid]]);
        $this->assertNotNull(api::assessment_for_activity((int) $assign->cmid));

        $DB->set_field('syllabus_sections', 'visible', 0, ['id' => $this->section('assessments')->id]);
        $this->assertNull(api::assessment_for_activity((int) $assign->cmid));

        $DB->set_field('syllabus_sections', 'visible', 1, ['id' => $this->section('assessments')->id]);
        set_coursemodule_visible($this->syllabus->cmid, 0);
        $this->assertNull(api::assessment_for_activity((int) $assign->cmid));
    }

    /**
     * Nothing for an activity that does not exist, a syllabus itself, or a course without a syllabus.
     */
    public function test_nothing_to_find(): void {
        $this->assertNull(api::assessment_for_activity(999999));
        $this->assertNull(api::assessment_for_activity((int) $this->syllabus->cmid));

        $course = $this->getDataGenerator()->create_course();
        $assign = $this->getDataGenerator()->create_module('assign', ['course' => $course->id, 'name' => 'Essay']);
        $this->assessments([['shortname' => 'Essay', 'description' => 'x']]);
        $this->assertNull(api::assessment_for_activity((int) $assign->cmid), 'The syllabus is in another course.');
    }

    /**
     * Saving notes for markers only when the form offered them; the link and the notes are kept otherwise.
     */
    public function test_saving_leaves_link_and_notes_alone_when_not_given(): void {
        global $DB;
        $assign = $this->getDataGenerator()->create_module('assign', ['course' => $this->course->id, 'name' => 'Paper']);
        $this->assessments([['shortname' => 'Paper', 'description' => 'x', 'cmid' => $assign->cmid,
            'markernotes' => '<p>Strict on length.</p>']]);
        $id = $this->item('Paper');

        $this->assessments([['id' => $id, 'shortname' => 'Paper', 'description' => 'y']]);

        $item = $DB->get_record('syllabus_assessment_items', ['id' => $id]);
        $this->assertSame((int) $assign->cmid, (int) $item->cmid);
        $this->assertSame('<p>Strict on length.</p>', $item->markernotes);

        $this->assessments([['id' => $id, 'shortname' => 'Paper', 'description' => 'y', 'cmid' => 0,
            'markernotes' => '<p><br></p>']]);
        $item = $DB->get_record('syllabus_assessment_items', ['id' => $id]);
        $this->assertNull($item->cmid);
        $this->assertSame('', $item->markernotes);
    }
}
