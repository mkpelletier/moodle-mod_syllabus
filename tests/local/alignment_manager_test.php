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
 * Tests for the outcome-assessment alignment manager.
 *
 * @package     mod_syllabus
 * @category    test
 * @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_syllabus\local;

use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Tests for alignment_manager.
 */
#[CoversClass(alignment_manager::class)]
final class alignment_manager_test extends \advanced_testcase {
    /**
     * A section ID for a syllabus's items. The items tables do not check it, but saving replaces a section's items,
     * so each syllabus needs its own.
     *
     * @param int $syllabusid The syllabus ID.
     * @param string $kind 'outcomes' or 'assessments'.
     * @return int
     */
    private static function section(int $syllabusid, string $kind): int {
        return $syllabusid * 10 + ($kind === 'outcomes' ? 1 : 2);
    }

    /**
     * A syllabus with two outcomes and two assessments.
     *
     * @param array $weights The weight of each assessment.
     * @return \stdClass The syllabus record.
     */
    private function make_syllabus(array $weights = [60, 40]): \stdClass {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $syllabus = $this->getDataGenerator()->create_module('syllabus', ['course' => $course->id]);

        alignment_manager::save_outcomes_from_form($syllabus->id, self::section($syllabus->id, 'outcomes'), [
            ['shortname' => 'LO1', 'description' => 'Explain things', 'bloomlevel' => 'understand'],
            ['shortname' => 'LO2', 'description' => 'Build things', 'bloomlevel' => 'create'],
        ]);
        alignment_manager::save_assessments_from_form($syllabus->id, self::section($syllabus->id, 'assessments'), [
            [
                'shortname' => 'Essay',
                'description' => '<p>Write an <strong>essay</strong> &amp; reflect</p><script>alert(1)</script>',
                'descriptionformat' => FORMAT_HTML,
                'weight' => $weights[0],
            ],
            [
                'shortname' => 'Exam',
                'description' => '<p>Final exam</p>',
                'descriptionformat' => FORMAT_HTML,
                'weight' => $weights[1],
            ],
        ]);
        return $syllabus;
    }

    /**
     * The items of a syllabus, keyed by short name.
     *
     * @param int $syllabusid The syllabus ID.
     * @return array [outcomes, assessments]
     */
    private function items(int $syllabusid): array {
        $outcomes = [];
        foreach (alignment_manager::get_outcomes($syllabusid) as $item) {
            $outcomes[$item->shortname] = $item;
        }
        $assessments = [];
        foreach (alignment_manager::get_assessments($syllabusid) as $item) {
            $assessments[$item->shortname] = $item;
        }
        return [$outcomes, $assessments];
    }

    /**
     * Setting and clearing an alignment shows in the matrix data.
     */
    public function test_set_alignment_round_trip(): void {
        $syllabus = $this->make_syllabus();
        [$outcomes, $assessments] = $this->items($syllabus->id);

        alignment_manager::set_alignment($syllabus->id, $outcomes['LO1']->id, $assessments['Exam']->id, true);
        // Setting it twice must not duplicate it.
        alignment_manager::set_alignment($syllabus->id, $outcomes['LO1']->id, $assessments['Exam']->id, true);
        $this->assertCount(1, alignment_manager::get_alignments($syllabus->id));

        $matrix = alignment_manager::get_matrix_data($syllabus->id);
        $this->assertTrue($matrix->rows[0]->hasalignment);
        $this->assertFalse($matrix->rows[1]->hasalignment);
        $this->assertTrue($matrix->assessmentaligned[$assessments['Exam']->id]);
        $this->assertFalse($matrix->assessmentaligned[$assessments['Essay']->id]);

        alignment_manager::set_alignment($syllabus->id, $outcomes['LO1']->id, $assessments['Exam']->id, false);
        $this->assertCount(0, alignment_manager::get_alignments($syllabus->id));
    }

    /**
     * Items from another syllabus are refused.
     */
    public function test_set_alignment_refuses_items_of_another_syllabus(): void {
        global $DB;

        $mine = $this->make_syllabus();
        $other = $this->make_syllabus();
        [$myoutcomes] = $this->items($mine->id);
        [, $otherassessments] = $this->items($other->id);

        try {
            alignment_manager::set_alignment($mine->id, $myoutcomes['LO1']->id, $otherassessments['Exam']->id, true);
            $this->fail('An assessment from another syllabus must be refused');
        } catch (\dml_missing_record_exception $e) {
            $this->assertEquals(0, $DB->count_records('syllabus_alignment'));
        }
    }

    /**
     * The read-only matrix has no controls; the editable one has a toggle per cell.
     */
    public function test_render_html_editable_controls(): void {
        $syllabus = $this->make_syllabus();
        [$outcomes, $assessments] = $this->items($syllabus->id);
        alignment_manager::set_alignment($syllabus->id, $outcomes['LO2']->id, $assessments['Essay']->id, true);

        $readonly = alignment_manager::render_html($syllabus->id);
        $this->assertStringNotContainsString('role="button"', $readonly);
        $this->assertStringNotContainsString('data-editable', $readonly);
        $this->assertStringContainsString('fa-check', $readonly);

        $editable = alignment_manager::render_html($syllabus->id, true);
        $this->assertStringContainsString('data-editable="1"', $editable);
        $this->assertSame(4, substr_count($editable, 'role="button"'));
        $this->assertSame(1, substr_count($editable, 'aria-pressed="true"'));
        $this->assertSame(3, substr_count($editable, 'aria-pressed="false"'));
        $this->assertStringContainsString('aria-label="Link LO2 with Essay"', $editable);
        // Column tooltips are plain text, whatever the description's markup.
        $this->assertStringContainsString('title="Write an ESSAY &amp; reflect', $editable);
    }

    /**
     * The matrix needs both outcomes and assessments.
     */
    public function test_render_html_empty_without_both_kinds(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $syllabus = $this->getDataGenerator()->create_module('syllabus', ['course' => $course->id]);
        alignment_manager::save_assessments_from_form($syllabus->id, self::section($syllabus->id, 'assessments'), [
            ['shortname' => 'Exam', 'description' => '', 'weight' => 100],
        ]);

        $this->assertSame('', alignment_manager::render_html($syllabus->id, true));
    }

    /**
     * Each item is a block with its escaped name, cleaned description and weight, under a total.
     */
    public function test_render_assessments_html_with_weights(): void {
        $syllabus = $this->make_syllabus([60, 40]);
        $context = \context_module::instance($syllabus->cmid);

        $html = alignment_manager::render_assessments_html(self::section($syllabus->id, 'assessments'), $context);
        $this->assertSame(2, substr_count($html, 'class="mod-syllabus-assessment-item"'));
        $this->assertStringContainsString('<h3 class="mod-syllabus-assessment-name">Essay</h3>', $html);
        $this->assertStringContainsString('<strong>essay</strong>', $html);
        $this->assertStringNotContainsString('<script', $html, 'Descriptions must be cleaned');
        $this->assertStringContainsString('2 assessments', $html);
        $this->assertStringContainsString('Total weight: 100%', $html);
        // The weight is given as text, with a label for screen readers; the donut is decorative.
        $this->assertStringContainsString('<span class="mod-syllabus-assessment-sr">Weight: </span>60%', $html);
        $this->assertSame(2, substr_count($html, 'class="mod-syllabus-assessment-donut" viewBox="0 0 42 42" width="40" '
            . 'height="40" aria-hidden="true"'));
        // Each donut holds both slices, in the same places, with its own item's slice picked out.
        $this->assertSame(2, substr_count($html, 'stroke-dasharray="59.2 40.8" stroke-dashoffset="24.6"'));
        $this->assertSame(2, substr_count($html, 'stroke-dasharray="39.2 60.8" stroke-dashoffset="-35.4"'));
        $this->assertSame(2, substr_count($html, 'mod-syllabus-assessment-donut-own'));
        // The items come in their saved order.
        $this->assertLessThan(strpos($html, '>Exam</h3>'), strpos($html, '>Essay</h3>'));
    }

    /**
     * Without any weight there are no weights, donuts or total.
     */
    public function test_render_assessments_html_without_weights(): void {
        $syllabus = $this->make_syllabus([0, 0]);
        $context = \context_module::instance($syllabus->cmid);

        $html = alignment_manager::render_assessments_html(self::section($syllabus->id, 'assessments'), $context);
        $this->assertStringContainsString('>Exam</h3>', $html);
        $this->assertStringNotContainsString('%', $html);
        $this->assertStringNotContainsString('mod-syllabus-assessment-donut', $html);
        $this->assertStringNotContainsString('Not weighted', $html);
    }

    /**
     * When some items have a weight, an item without one says so instead of showing a donut.
     */
    public function test_render_assessments_html_item_without_weight(): void {
        $syllabus = $this->make_syllabus([100, 0]);
        $context = \context_module::instance($syllabus->cmid);

        $html = alignment_manager::render_assessments_html(self::section($syllabus->id, 'assessments'), $context);
        $this->assertSame(1, substr_count($html, 'class="mod-syllabus-assessment-donut"'));
        // A single slice fills the ring, with no gap.
        $this->assertStringContainsString('stroke-dasharray="100 0" stroke-dashoffset="25"', $html);
        $this->assertSame(1, substr_count($html, 'Not weighted'));
        $this->assertStringContainsString('Total weight: 100%', $html);
    }

    /**
     * Weights over 100% in total are scaled to fit the ring; under 100%, the rest of the ring stays empty.
     */
    public function test_donut_slices_scale_and_leave_room(): void {
        $syllabus = $this->make_syllabus([80, 40]);
        $context = \context_module::instance($syllabus->cmid);
        $html = alignment_manager::render_assessments_html(self::section($syllabus->id, 'assessments'), $context);
        // 80 and 40 of 120 become 66.67 and 33.33 of the ring.
        $this->assertStringContainsString('stroke-dasharray="65.87 34.13" stroke-dashoffset="24.6"', $html);
        $this->assertStringContainsString('stroke-dasharray="32.53 67.47" stroke-dashoffset="-42.07"', $html);

        $other = $this->make_syllabus([50, 0]);
        $context = \context_module::instance($other->cmid);
        $html = alignment_manager::render_assessments_html(self::section($other->id, 'assessments'), $context);
        // One slice of half the ring keeps its gap, so it stays distinct from the empty half.
        $this->assertStringContainsString('stroke-dasharray="49.2 50.8" stroke-dashoffset="24.6"', $html);
    }

    /**
     * Weights that do not total 100% raise a note for editors only.
     */
    public function test_render_assessments_html_weight_warning_for_editors_only(): void {
        $syllabus = $this->make_syllabus([60, 30]);
        $context = \context_module::instance($syllabus->cmid);
        $sectionid = self::section($syllabus->id, 'assessments');
        $student = $this->getDataGenerator()->create_and_enrol(get_course($syllabus->course), 'student');
        $teacher = $this->getDataGenerator()->create_and_enrol(get_course($syllabus->course), 'editingteacher');

        $this->setUser($teacher);
        $html = alignment_manager::render_assessments_html($sectionid, $context);
        $this->assertStringContainsString('mod-syllabus-assessment-warning', $html);
        $this->assertStringContainsString('The weights add up to 90%, not 100%.', $html);

        $this->setUser($student);
        $html = alignment_manager::render_assessments_html($sectionid, $context);
        $this->assertStringNotContainsString('mod-syllabus-assessment-warning', $html);
        $this->assertStringNotContainsString('not 100%', $html);
        // Students still see the total itself.
        $this->assertStringContainsString('Total weight: 90%', $html);
    }

    /**
     * Weights that total 100% raise no note, even for editors.
     */
    public function test_render_assessments_html_no_warning_at_100(): void {
        $syllabus = $this->make_syllabus([60, 40]);
        $this->setAdminUser();

        $html = alignment_manager::render_assessments_html(
            self::section($syllabus->id, 'assessments'),
            \context_module::instance($syllabus->cmid)
        );
        $this->assertStringNotContainsString('mod-syllabus-assessment-warning', $html);
    }

    /**
     * Each item shows the outcomes it assesses, with their descriptions, in the outcomes' order.
     */
    public function test_render_assessments_html_outcomes(): void {
        $syllabus = $this->make_syllabus();
        [$outcomes, $assessments] = $this->items($syllabus->id);
        alignment_manager::set_alignment($syllabus->id, $outcomes['LO2']->id, $assessments['Essay']->id, true);
        alignment_manager::set_alignment($syllabus->id, $outcomes['LO1']->id, $assessments['Essay']->id, true);

        $html = alignment_manager::render_assessments_html(
            self::section($syllabus->id, 'assessments'),
            \context_module::instance($syllabus->cmid)
        );
        $this->assertSame(1, substr_count($html, '<details class="mod-syllabus-assessment-outcomes">'));
        $this->assertStringContainsString('Outcomes assessed', $html);
        $this->assertStringContainsString('Explain things', $html);
        $this->assertStringContainsString('Build things', $html);
        $this->assertLessThan(strpos($html, 'Build things'), strpos($html, 'Explain things'));

        $linked = alignment_manager::get_assessment_outcomes([$assessments['Essay']->id, $assessments['Exam']->id]);
        $this->assertSame(['LO1', 'LO2'], array_column($linked[$assessments['Essay']->id], 'shortname'));
        $this->assertArrayNotHasKey($assessments['Exam']->id, $linked);
        $this->assertSame([], alignment_manager::get_assessment_outcomes([]));
    }

    /**
     * Outcomes in a hidden Outcomes section are shown to editors but not to students.
     */
    public function test_render_assessments_html_outcomes_in_hidden_section(): void {
        global $DB;
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $syllabus = $this->getDataGenerator()->create_module('syllabus', ['course' => $course->id]);
        $context = \context_module::instance($syllabus->cmid);
        $outcomesection = $DB->get_record('syllabus_sections', ['syllabusid' => $syllabus->id, 'sectiontype' => 'outcomes']);
        $assessmentsection = self::section($syllabus->id, 'assessments');

        alignment_manager::save_outcomes_from_form($syllabus->id, $outcomesection->id, [
            ['shortname' => 'LO1', 'description' => 'A secret outcome', 'bloomlevel' => ''],
        ]);
        alignment_manager::save_assessments_from_form($syllabus->id, $assessmentsection, [
            ['shortname' => 'Exam', 'description' => '', 'weight' => 100],
        ]);
        [$outcomes, $assessments] = $this->items($syllabus->id);
        alignment_manager::set_alignment($syllabus->id, $outcomes['LO1']->id, $assessments['Exam']->id, true);
        $DB->set_field('syllabus_sections', 'visible', 0, ['id' => $outcomesection->id]);

        $this->setUser($this->getDataGenerator()->create_and_enrol($course, 'student'));
        $html = alignment_manager::render_assessments_html($assessmentsection, $context);
        $this->assertStringNotContainsString('A secret outcome', $html);
        $this->assertStringNotContainsString('mod-syllabus-assessment-outcomes', $html);

        $this->setUser($this->getDataGenerator()->create_and_enrol($course, 'editingteacher'));
        $html = alignment_manager::render_assessments_html($assessmentsection, $context);
        $this->assertStringContainsString('A secret outcome', $html);
    }

    /**
     * The type shows as a label with its activity icon; an item without a type has neither label nor module icon.
     */
    public function test_render_assessments_html_types(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $syllabus = $this->getDataGenerator()->create_module('syllabus', ['course' => $course->id]);
        $sectionid = self::section($syllabus->id, 'assessments');
        alignment_manager::save_assessments_from_form($syllabus->id, $sectionid, [
            ['shortname' => 'Quiz <1>', 'description' => '', 'assessmenttype' => 'quiz', 'weight' => 50],
            ['shortname' => 'Untyped', 'description' => '', 'assessmenttype' => '', 'weight' => 50],
        ]);

        $html = alignment_manager::render_assessments_html($sectionid, \context_module::instance($syllabus->cmid));
        $this->assertStringContainsString('>Quiz &lt;1&gt;</h3>', $html);
        $this->assertStringContainsString('<p class="mod-syllabus-assessment-type">Quiz</p>', $html);
        $this->assertSame(1, substr_count($html, 'class="mod-syllabus-assessment-type"'));
        $this->assertSame(1, substr_count($html, 'mod-syllabus-assessment-typeimg'));
        $this->assertStringContainsString('mod_quiz', $html);
        // Every item still gets an icon, so the blocks line up.
        $this->assertSame(2, substr_count($html, 'class="mod-syllabus-assessment-icon"'));
    }

    /**
     * Students get a link to the linked activity and never the notes for markers; teachers see the notes.
     */
    public function test_render_assessments_html_activity_and_notes(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $assign = $this->getDataGenerator()->create_module('assign', ['course' => $course->id, 'name' => 'Essay, part 1']);
        $syllabus = $this->getDataGenerator()->create_module('syllabus', ['course' => $course->id]);
        $sectionid = self::section($syllabus->id, 'assessments');
        alignment_manager::save_assessments_from_form($syllabus->id, $sectionid, [
            ['shortname' => 'Essay', 'description' => '<p>Write.</p>', 'cmid' => $assign->cmid,
                'markernotes' => '<p>Secret guidance</p>', 'markernotesformat' => FORMAT_HTML],
        ]);
        $context = \context_module::instance($syllabus->cmid);
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'teacher');

        $this->setUser($student);
        $html = alignment_manager::render_assessments_html($sectionid, $context);
        $this->assertStringContainsString('mod/assign/view.php?id=' . $assign->cmid, $html);
        $this->assertStringContainsString('Go to Essay, part 1', $html);
        $this->assertStringNotContainsString('Secret guidance', $html);
        $this->assertStringNotContainsString('mod-syllabus-assessment-notes', $html);

        $this->setUser($teacher);
        $html = alignment_manager::render_assessments_html($sectionid, $context);
        $this->assertStringContainsString('Secret guidance', $html);
        $this->assertStringContainsString('mod-syllabus-assessment-notes d-print-none', $html);
    }

    /**
     * A section with no items renders nothing.
     */
    public function test_render_assessments_html_empty(): void {
        $this->resetAfterTest();
        $this->assertSame('', alignment_manager::render_assessments_html(123456, \context_system::instance()));
    }

    /**
     * An editor left empty does not keep its markup, and a row with nothing in it is not saved.
     */
    public function test_blank_editor_description_is_dropped(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $syllabus = $this->getDataGenerator()->create_module('syllabus', ['course' => $course->id]);
        $section = self::section($syllabus->id, 'assessments');

        alignment_manager::save_assessments_from_form($syllabus->id, $section, [
            ['shortname' => 'Exam', 'description' => '<p><br></p>', 'descriptionformat' => FORMAT_HTML, 'weight' => 100],
            ['shortname' => '', 'description' => "<p>&nbsp;</p>\n", 'descriptionformat' => FORMAT_HTML, 'weight' => 0],
        ]);

        $items = array_values(alignment_manager::get_section_assessments($section));
        $this->assertCount(1, $items);
        $this->assertSame('', $items[0]->description);
    }

    /**
     * Plain text becomes escaped HTML with its line breaks kept.
     */
    public function test_plain_to_html(): void {
        $this->assertSame('', alignment_manager::plain_to_html("  \n"));
        $this->assertSame(
            "<p>Essay &amp; exam<br />\non &lt;topic&gt;</p>",
            alignment_manager::plain_to_html("Essay & exam\non <topic>")
        );
    }

    /**
     * Saving the sections again keeps the items' ids, so their links survive an edit.
     */
    public function test_saving_updates_items_in_place_and_keeps_links(): void {
        $syllabus = $this->make_syllabus();
        [$outcomes, $assessments] = $this->items($syllabus->id);
        alignment_manager::set_alignment($syllabus->id, $outcomes['LO1']->id, $assessments['Exam']->id, true);

        // Edit both sections as the form would: same ids, changed text, no outcome picker.
        alignment_manager::save_outcomes_from_form($syllabus->id, self::section($syllabus->id, 'outcomes'), [
            ['id' => $outcomes['LO1']->id, 'shortname' => 'LO1', 'description' => 'Explain things well', 'bloomlevel' => ''],
            ['id' => $outcomes['LO2']->id, 'shortname' => 'LO2', 'description' => 'Build things', 'bloomlevel' => 'create'],
        ]);
        alignment_manager::save_assessments_from_form($syllabus->id, self::section($syllabus->id, 'assessments'), [
            ['id' => $assessments['Essay']->id, 'shortname' => 'Essay', 'description' => '<p>Changed</p>', 'weight' => 50],
            ['id' => $assessments['Exam']->id, 'shortname' => 'Exam', 'description' => '<p>Final exam</p>', 'weight' => 50],
        ]);

        [$after, $afterassessments] = $this->items($syllabus->id);
        $this->assertEquals($outcomes['LO1']->id, $after['LO1']->id);
        $this->assertEquals($assessments['Exam']->id, $afterassessments['Exam']->id);
        $this->assertSame('Explain things well', $after['LO1']->description);
        $this->assertCount(1, alignment_manager::get_alignments($syllabus->id), 'An edit must not drop the links');
    }

    /**
     * The form's outcomes picker sets an assessment's links exactly, ignoring outcomes of other syllabi.
     */
    public function test_saving_assessments_sets_their_outcomes(): void {
        $syllabus = $this->make_syllabus();
        $other = $this->make_syllabus();
        [$outcomes, $assessments] = $this->items($syllabus->id);
        [$otheroutcomes] = $this->items($other->id);
        alignment_manager::set_alignment($syllabus->id, $outcomes['LO1']->id, $assessments['Essay']->id, true);
        $section = self::section($syllabus->id, 'assessments');

        alignment_manager::save_assessments_from_form($syllabus->id, $section, [
            [
                'id' => $assessments['Essay']->id,
                'shortname' => 'Essay',
                'description' => '',
                'weight' => 60,
                'outcomeids' => [$outcomes['LO2']->id, $otheroutcomes['LO1']->id],
            ],
            ['shortname' => 'Project', 'description' => '', 'weight' => 40, 'outcomeids' => [$outcomes['LO1']->id]],
        ]);

        $linked = alignment_manager::get_section_assessment_outcomeids($section);
        [, $after] = $this->items($syllabus->id);
        $this->assertSame([(int) $outcomes['LO2']->id], $linked[$after['Essay']->id]);
        $this->assertSame([(int) $outcomes['LO1']->id], $linked[$after['Project']->id]);
        $this->assertArrayNotHasKey('Exam', $after, 'A row left out of the form is deleted');
        $this->assertCount(2, alignment_manager::get_alignments($syllabus->id));
    }

    /**
     * Removing an outcome or an assessment removes its links; an id from another section is saved as a new item.
     */
    public function test_removed_items_lose_their_links(): void {
        global $DB;
        $syllabus = $this->make_syllabus();
        $other = $this->make_syllabus();
        [$outcomes, $assessments] = $this->items($syllabus->id);
        [, $otherassessments] = $this->items($other->id);
        alignment_manager::set_alignment($syllabus->id, $outcomes['LO2']->id, $assessments['Exam']->id, true);

        alignment_manager::save_outcomes_from_form($syllabus->id, self::section($syllabus->id, 'outcomes'), [
            ['id' => $outcomes['LO1']->id, 'shortname' => 'LO1', 'description' => '', 'bloomlevel' => ''],
        ]);
        $this->assertCount(0, alignment_manager::get_alignments($syllabus->id));

        // A tampered id pointing at another syllabus's assessment must not take it over.
        alignment_manager::save_assessments_from_form($syllabus->id, self::section($syllabus->id, 'assessments'), [
            ['id' => $otherassessments['Exam']->id, 'shortname' => 'Stolen', 'description' => '', 'weight' => 0],
        ]);
        $othername = $DB->get_field('syllabus_assessment_items', 'shortname', ['id' => $otherassessments['Exam']->id]);
        $this->assertSame('Exam', $othername);
        [, $after] = $this->items($syllabus->id);
        $this->assertSame(['Stolen'], array_keys($after));
    }

    /**
     * The picker lists the syllabus's outcomes with the start of their description.
     */
    public function test_outcome_options(): void {
        $syllabus = $this->make_syllabus();
        [$outcomes] = $this->items($syllabus->id);

        $options = alignment_manager::outcome_options($syllabus->id);
        $this->assertSame([(int) $outcomes['LO1']->id, (int) $outcomes['LO2']->id], array_keys($options));
        $this->assertSame('LO1 – Explain things', $options[$outcomes['LO1']->id]);
    }
}
