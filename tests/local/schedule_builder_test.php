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
 * Tests for override handling in the schedule builder.
 *
 * @package     mod_syllabus
 * @category    test
 * @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_syllabus\local;

use PHPUnit\Framework\Attributes\CoversClass;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/syllabus/lib.php');

/**
 * Tests for schedule_builder.
 */
#[CoversClass(schedule_builder::class)]
final class schedule_builder_test extends \advanced_testcase {
    /** @var \stdClass */
    private $course;

    /** @var \stdClass */
    private $student;

    /** @var \stdClass */
    private $group;

    /** @var int */
    private $baseclose;

    protected function setUp(): void {
        parent::setUp();
        schedule_builder::wipe_static_cache();

        $this->resetAfterTest();
        $this->setAdminUser();

        $gen = $this->getDataGenerator();
        $this->course = $gen->create_course();
        $this->student = $gen->create_and_enrol($this->course, 'student');
        $this->group = $gen->create_group(['courseid' => $this->course->id, 'name' => 'Extended']);
        $this->baseclose = time() + WEEKSECS;
    }

    protected function tearDown(): void {
        schedule_builder::wipe_static_cache();
        parent::tearDown();
    }

    /**
     * Build the schedule for a user, indexed by activity name.
     *
     * @param int $userid
     * @return array
     */
    private function schedule_for(int $userid): array {
        schedule_builder::wipe_static_cache();
        get_fast_modinfo($this->course->id, 0, true);

        $modinfo = get_fast_modinfo($this->course->id, $userid);
        $rows = schedule_builder::build(
            (int)$this->course->id,
            ['showduedates' => true, 'showclosedates' => true],
            $modinfo,
            $userid
        );

        $indexed = [];
        foreach ($rows as $row) {
            $indexed[$row['name']][] = $row;
        }
        return $indexed;
    }

    /**
     * A group override replaces the base date for members, and is invisible to non-members.
     */
    public function test_group_override_replaces_base_date(): void {
        $gen = $this->getDataGenerator();
        $quiz = $gen->create_module('quiz', [
            'course' => $this->course->id,
            'name' => 'Unit Test',
            'timeclose' => $this->baseclose,
        ]);
        $gen->create_module('syllabus', ['course' => $this->course->id]);

        $overrideclose = $this->baseclose + (2 * DAYSECS);
        $gen->get_plugin_generator('mod_quiz')->create_override([
            'quiz' => $quiz->id,
            'groupid' => $this->group->id,
            'timeclose' => $overrideclose,
        ]);

        rebuild_course_cache($this->course->id, true);

        // Not in the group: base date only, exactly one row.
        $rows = $this->schedule_for((int)$this->student->id);
        $this->assertArrayHasKey('Unit Test', $rows);
        $this->assertCount(
            1,
            $rows['Unit Test'],
            'A non-member must not see another group\'s override alongside the base date'
        );
        $this->assertSame($this->baseclose, $rows['Unit Test'][0]['timestamp']);

        // In the group: the override replaces the base date, still exactly one row.
        groups_add_member($this->group, $this->student);
        get_fast_modinfo($this->course->id, 0, true);

        $rows = $this->schedule_for((int)$this->student->id);
        $this->assertCount(
            1,
            $rows['Unit Test'],
            'The base event must be suppressed when an override applies'
        );
        $this->assertSame($overrideclose, $rows['Unit Test'][0]['timestamp']);
    }

    /**
     * A user override beats a group override, and is stored with courseid 0 - which is why
     * the builder needs a second query to find it at all.
     */
    public function test_user_override_beats_group_override(): void {
        global $DB;

        $gen = $this->getDataGenerator();
        $quiz = $gen->create_module('quiz', [
            'course' => $this->course->id,
            'name' => 'Unit Test',
            'timeclose' => $this->baseclose,
        ]);
        $gen->create_module('syllabus', ['course' => $this->course->id]);

        groups_add_member($this->group, $this->student);

        $quizgen = $gen->get_plugin_generator('mod_quiz');
        $quizgen->create_override([
            'quiz' => $quiz->id,
            'groupid' => $this->group->id,
            'timeclose' => $this->baseclose + (2 * DAYSECS),
        ]);

        $userclose = $this->baseclose + (5 * DAYSECS);
        $quizgen->create_override([
            'quiz' => $quiz->id,
            'userid' => $this->student->id,
            'timeclose' => $userclose,
        ]);

        rebuild_course_cache($this->course->id, true);

        // The premise of the second query: user override events are not in the course.
        $this->assertEquals(0, $DB->get_field('event', 'courseid', [
            'modulename' => 'quiz',
            'instance' => $quiz->id,
            'userid' => $this->student->id,
        ], IGNORE_MULTIPLE), 'mod_quiz writes user override events with courseid 0');

        $rows = $this->schedule_for((int)$this->student->id);

        $this->assertCount(1, $rows['Unit Test']);
        $this->assertSame(
            $userclose,
            $rows['Unit Test'][0]['timestamp'],
            'The personal override must win over the group override'
        );
    }

    /**
     * Another student's personal override must never appear.
     */
    public function test_other_users_override_is_hidden(): void {
        $gen = $this->getDataGenerator();
        $other = $gen->create_and_enrol($this->course, 'student');

        $quiz = $gen->create_module('quiz', [
            'course' => $this->course->id,
            'name' => 'Unit Test',
            'timeclose' => $this->baseclose,
        ]);
        $gen->create_module('syllabus', ['course' => $this->course->id]);

        $gen->get_plugin_generator('mod_quiz')->create_override([
            'quiz' => $quiz->id,
            'userid' => $other->id,
            'timeclose' => $this->baseclose + (9 * DAYSECS),
        ]);

        rebuild_course_cache($this->course->id, true);

        $rows = $this->schedule_for((int)$this->student->id);

        $this->assertCount(1, $rows['Unit Test']);
        $this->assertSame($this->baseclose, $rows['Unit Test'][0]['timestamp']);
    }

    /**
     * Create a quiz with a quizaccess_duedate class due date, or skip if that plugin is absent.
     *
     * The calendar event is written the way quizaccess_duedate 1.9 wrote it, so the tests
     * also prove the builder no longer trusts those events.
     *
     * @return \stdClass The quiz.
     */
    private function create_duedate_quiz(): \stdClass {
        global $DB;

        $dbman = $DB->get_manager();
        if (
            !$dbman->table_exists('quizaccess_duedate_instances')
            || !$dbman->table_exists('quizaccess_duedate_overrides')
        ) {
            $this->markTestSkipped('quizaccess_duedate is not installed.');
        }

        $gen = $this->getDataGenerator();
        $quiz = $gen->create_module('quiz', ['course' => $this->course->id, 'name' => 'Unit Test']);
        $gen->create_module('syllabus', ['course' => $this->course->id]);

        $DB->insert_record('quizaccess_duedate_instances', [
            'quizid' => $quiz->id,
            'duedate' => $this->baseclose,
            'penaltyenabled' => 0,
            'penaltycapenabled' => 0,
        ]);
        $DB->insert_record('event', [
            'name' => 'Unit Test due',
            'description' => '',
            'courseid' => $this->course->id,
            'groupid' => 0,
            'userid' => 0,
            'modulename' => 'quiz',
            'instance' => $quiz->id,
            'eventtype' => 'due',
            'timestart' => $this->baseclose,
            'visible' => 1,
        ]);

        rebuild_course_cache($this->course->id, true);
        return $quiz;
    }

    /**
     * Give a user or group a quizaccess_duedate due date, including the course-wide calendar
     * event that quizaccess_duedate 1.9 wrote for it.
     *
     * @param \stdClass $quiz
     * @param int $duedate
     * @param int $userid
     * @param int $groupid
     */
    private function create_duedate_override(\stdClass $quiz, int $duedate, int $userid = 0, int $groupid = 0): void {
        global $DB;

        $DB->insert_record('quizaccess_duedate_overrides', [
            'quizid' => $quiz->id,
            'userid' => $userid ?: null,
            'groupid' => $groupid ?: null,
            'duedate' => $duedate,
            'timemodified' => time(),
        ]);
        $DB->insert_record('event', [
            'name' => 'Unit Test due',
            'description' => '',
            'courseid' => $this->course->id,
            'groupid' => $groupid,
            'userid' => $userid,
            'modulename' => 'quiz',
            'instance' => $quiz->id,
            'eventtype' => 'due',
            'timestart' => $duedate,
            'visible' => 1,
        ]);
    }

    /**
     * One student's quizaccess_duedate extension is theirs alone, and is labelled for them.
     */
    public function test_duedate_extension_shown_only_to_that_student(): void {
        $quiz = $this->create_duedate_quiz();
        $other = $this->getDataGenerator()->create_and_enrol($this->course, 'student');

        $extended = $this->baseclose + (3 * DAYSECS);
        $this->create_duedate_override($quiz, $extended, (int)$this->student->id);

        $rows = $this->schedule_for((int)$this->student->id);
        $this->assertCount(1, $rows['Unit Test']);
        $this->assertSame($extended, $rows['Unit Test'][0]['timestamp']);
        $classdate = userdate($this->baseclose, get_string('strftimedate', 'langconfig'));
        $this->assertSame(
            get_string('schedule_datenote_extended', 'mod_syllabus', $classdate),
            $rows['Unit Test'][0]['datenote']
        );

        $rows = $this->schedule_for((int)$other->id);
        $this->assertCount(1, $rows['Unit Test'], 'A classmate must not see the extension as well');
        $this->assertSame($this->baseclose, $rows['Unit Test'][0]['timestamp']);
        $this->assertSame('', $rows['Unit Test'][0]['datenote']);
    }

    /**
     * A quizaccess_duedate group date is labelled as the group's, and the student's own
     * extension still wins over it.
     */
    public function test_duedate_group_date_labelled_and_beaten_by_extension(): void {
        $quiz = $this->create_duedate_quiz();
        groups_add_member($this->group, $this->student);

        $groupdate = $this->baseclose + (2 * DAYSECS);
        $this->create_duedate_override($quiz, $groupdate, 0, (int)$this->group->id);

        $rows = $this->schedule_for((int)$this->student->id);
        $this->assertCount(1, $rows['Unit Test']);
        $this->assertSame($groupdate, $rows['Unit Test'][0]['timestamp']);
        $classdate = userdate($this->baseclose, get_string('strftimedate', 'langconfig'));
        $this->assertSame(
            get_string('schedule_datenote_group', 'mod_syllabus', $classdate),
            $rows['Unit Test'][0]['datenote']
        );

        $extended = $this->baseclose + (6 * DAYSECS);
        $this->create_duedate_override($quiz, $extended, (int)$this->student->id);

        $rows = $this->schedule_for((int)$this->student->id);
        $this->assertCount(1, $rows['Unit Test']);
        $this->assertSame($extended, $rows['Unit Test'][0]['timestamp']);
        $this->assertSame(
            get_string('schedule_datenote_extended', 'mod_syllabus', $classdate),
            $rows['Unit Test'][0]['datenote']
        );
    }

    /**
     * An assignment extension is labelled like a quiz one.
     */
    public function test_assign_extension_is_labelled(): void {
        global $CFG;
        require_once($CFG->dirroot . '/mod/assign/locallib.php');

        $gen = $this->getDataGenerator();
        $instance = $gen->create_module('assign', [
            'course' => $this->course->id,
            'name' => 'Reflective Essay',
            'duedate' => $this->baseclose,
        ]);
        $gen->create_module('syllabus', ['course' => $this->course->id]);

        $cm = get_coursemodule_from_instance('assign', $instance->id);
        $assign = new \assign(\context_module::instance($cm->id), $cm, $this->course);
        $extended = $this->baseclose + (4 * DAYSECS);
        $this->assertTrue($assign->save_user_extension((int)$this->student->id, $extended));

        rebuild_course_cache($this->course->id, true);

        $rows = $this->schedule_for((int)$this->student->id);
        $this->assertCount(1, $rows['Reflective Essay']);
        $this->assertSame($extended, $rows['Reflective Essay'][0]['timestamp']);
        $classdate = userdate($this->baseclose, get_string('strftimedate', 'langconfig'));
        $this->assertSame(
            get_string('schedule_datenote_extended', 'mod_syllabus', $classdate),
            $rows['Reflective Essay'][0]['datenote']
        );
    }

    /**
     * A plain class date, and an overridden close date, carry no label.
     */
    public function test_close_date_override_is_not_labelled(): void {
        $gen = $this->getDataGenerator();
        $quiz = $gen->create_module('quiz', [
            'course' => $this->course->id,
            'name' => 'Unit Test',
            'timeclose' => $this->baseclose,
        ]);
        $gen->create_module('syllabus', ['course' => $this->course->id]);
        $gen->get_plugin_generator('mod_quiz')->create_override([
            'quiz' => $quiz->id,
            'userid' => $this->student->id,
            'timeclose' => $this->baseclose + DAYSECS,
        ]);
        rebuild_course_cache($this->course->id, true);

        $rows = $this->schedule_for((int)$this->student->id);
        $this->assertSame('', $rows['Unit Test'][0]['datenote']);
    }

    /**
     * Activity names come from modinfo now, not from a per-event query on the module table.
     */
    public function test_row_carries_cmid_and_name_from_modinfo(): void {
        $gen = $this->getDataGenerator();
        $assign = $gen->create_module('assign', [
            'course' => $this->course->id,
            'name' => 'Reflective Essay',
            'duedate' => $this->baseclose,
        ]);
        $gen->create_module('syllabus', ['course' => $this->course->id]);
        rebuild_course_cache($this->course->id, true);

        $rows = $this->schedule_for((int)$this->student->id);

        $this->assertArrayHasKey('Reflective Essay', $rows);
        $cm = get_coursemodule_from_instance('assign', $assign->id);
        $this->assertSame((int)$cm->id, $rows['Reflective Essay'][0]['cmid']);
    }
}
