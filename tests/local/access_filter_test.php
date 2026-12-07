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
 * Tests for group-aware schedule filtering.
 *
 * @package     mod_syllabus
 * @category    test
 * @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_syllabus\local;

use core_availability\tree;
use PHPUnit\Framework\Attributes\CoversClass;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/syllabus/lib.php');

/**
 * Tests for access_filter.
 */
#[CoversClass(access_filter::class)]
final class access_filter_test extends \advanced_testcase {
    /** @var \stdClass */
    private $course;

    /** @var \stdClass */
    private $student;

    /** @var \stdClass */
    private $teacher;

    /** @var array Topic groups keyed A, B, C. */
    private $groups = [];

    /** @var int Shared due date. */
    private $due;

    protected function setUp(): void {
        parent::setUp();
        schedule_builder::wipe_static_cache();
    }

    protected function tearDown(): void {
        schedule_builder::wipe_static_cache();
        parent::tearDown();
    }

    /**
     * Build the "three topic options, one shared deadline" fixture.
     *
     * @param bool $withgrouping Whether to place the topic groups in a grouping.
     * @param bool $eyeopen Whether the restriction is shown greyed out instead of hidden.
     * @return array The three assign instances, keyed A, B, C.
     */
    private function setup_option_set(bool $withgrouping = true, bool $eyeopen = false): array {
        global $CFG;

        $this->resetAfterTest();
        $this->setAdminUser();

        // Cm_info skips availability evaluation entirely when this is off.
        $CFG->enableavailability = 1;

        $gen = $this->getDataGenerator();
        $this->course = $gen->create_course();
        $this->student = $gen->create_and_enrol($this->course, 'student');
        $this->teacher = $gen->create_and_enrol($this->course, 'editingteacher');

        foreach (['A', 'B', 'C'] as $label) {
            $this->groups[$label] = $gen->create_group([
                'courseid' => $this->course->id,
                'name' => 'Topic ' . $label,
            ]);
        }

        if ($withgrouping) {
            $grouping = $gen->create_grouping([
                'courseid' => $this->course->id,
                'name' => 'Unit 3 Topic',
            ]);
            foreach ($this->groups as $group) {
                $gen->create_grouping_group([
                    'groupingid' => $grouping->id,
                    'groupid' => $group->id,
                ]);
            }
        }

        $this->due = time() + WEEKSECS;

        $assigns = [];
        foreach ($this->groups as $label => $group) {
            $assigns[$label] = $this->create_restricted_assign(
                'Unit 3 Essay ' . $label,
                $this->due,
                tree::get_root_json(
                    [\availability_group\condition::get_json((int)$group->id)],
                    tree::OP_AND,
                    $eyeopen
                )
            );
        }

        $gen->create_module('syllabus', ['course' => $this->course->id]);
        rebuild_course_cache($this->course->id, true);

        return $assigns;
    }

    /**
     * Create an assignment with an availability restriction.
     *
     * @param string $name
     * @param int $duedate
     * @param \stdClass|null $availability Decoded JSON structure, or null for no restriction.
     * @return \stdClass
     */
    private function create_restricted_assign(string $name, int $duedate, $availability = null): \stdClass {
        $record = [
            'course' => $this->course->id,
            'name' => $name,
            'duedate' => $duedate,
        ];

        if ($availability !== null) {
            $record['availability'] = json_encode($availability);
        }

        return $this->getDataGenerator()->create_module('assign', $record);
    }

    /**
     * Build the schedule as a given user and index it by activity name.
     *
     * @param int $userid
     * @return array name => row
     */
    private function schedule_for(int $userid): array {
        schedule_builder::wipe_static_cache();
        // Group membership does not live in modinfo, so reset the instance cache rather
        // than rebuilding the course cache.
        get_fast_modinfo($this->course->id, 0, true);

        $modinfo = get_fast_modinfo($this->course->id, $userid);
        $rows = schedule_builder::build((int)$this->course->id, ['showduedates' => true], $modinfo, $userid);

        $indexed = [];
        foreach ($rows as $row) {
            $indexed[$row['name']] = $row;
        }
        return $indexed;
    }

    /**
     * Add the student to a group and clear the caches that would otherwise go stale.
     *
     * @param string $label
     */
    private function assign_student_to(string $label): void {
        groups_add_member($this->groups[$label], $this->student);
        get_fast_modinfo($this->course->id, 0, true);
        schedule_builder::wipe_static_cache();
    }

    /**
     * An ungrouped student sees every option, marked pending, sharing one option set key.
     */
    public function test_ungrouped_student_sees_all_options_as_pending(): void {
        $this->setup_option_set();
        $this->setUser($this->student);

        $rows = $this->schedule_for((int)$this->student->id);

        $keys = [];
        foreach (['A', 'B', 'C'] as $label) {
            $name = 'Unit 3 Essay ' . $label;
            $this->assertArrayHasKey($name, $rows, "Option $label should be visible while unassigned");
            $this->assertSame(access_filter::PENDING, $rows[$name]['visibility']);
            $this->assertNotSame('', $rows[$name]['optionsetkey']);
            $keys[] = $rows[$name]['optionsetkey'];
        }

        $this->assertCount(1, array_unique($keys), 'All three options must share one option set key');
    }

    /**
     * Once assigned, the student sees only their own option.
     */
    public function test_assigned_student_sees_only_their_option(): void {
        $this->setup_option_set();
        $this->assign_student_to('B');
        $this->setUser($this->student);

        $rows = $this->schedule_for((int)$this->student->id);

        $this->assertArrayHasKey('Unit 3 Essay B', $rows);
        $this->assertSame(access_filter::VISIBLE, $rows['Unit 3 Essay B']['visibility']);
        $this->assertArrayNotHasKey('Unit 3 Essay A', $rows);
        $this->assertArrayNotHasKey('Unit 3 Essay C', $rows);
    }

    /**
     * A student who is only in an unrelated group is still pending, not filtered out.
     *
     * This is the regression that made the first design unusable: scope derived from
     * groupings treated any group membership as "assigned".
     */
    public function test_unrelated_group_membership_still_pending(): void {
        $this->setup_option_set();

        $gen = $this->getDataGenerator();
        $tutorgrouping = $gen->create_grouping(['courseid' => $this->course->id, 'name' => 'Tutor groups']);
        $tutorgroup = $gen->create_group(['courseid' => $this->course->id, 'name' => 'Tutor 1']);
        $gen->create_grouping_group(['groupingid' => $tutorgrouping->id, 'groupid' => $tutorgroup->id]);
        groups_add_member($tutorgroup, $this->student);
        get_fast_modinfo($this->course->id, 0, true);

        $this->setUser($this->student);
        $rows = $this->schedule_for((int)$this->student->id);

        foreach (['A', 'B', 'C'] as $label) {
            $name = 'Unit 3 Essay ' . $label;
            $this->assertArrayHasKey($name, $rows, "Option $label vanished for a student in an unrelated group");
            $this->assertSame(access_filter::PENDING, $rows[$name]['visibility']);
        }
    }

    /**
     * The same, with no grouping in the course at all - the default configuration.
     */
    public function test_pending_without_any_grouping(): void {
        $this->setup_option_set(false);

        $gen = $this->getDataGenerator();
        $tutorgroup = $gen->create_group(['courseid' => $this->course->id, 'name' => 'Tutor 1']);
        groups_add_member($tutorgroup, $this->student);
        get_fast_modinfo($this->course->id, 0, true);

        $this->setUser($this->student);
        $rows = $this->schedule_for((int)$this->student->id);

        foreach (['A', 'B', 'C'] as $label) {
            $this->assertSame(access_filter::PENDING, $rows['Unit 3 Essay ' . $label]['visibility']);
        }

        // And assignment still narrows correctly without a grouping.
        $this->assign_student_to('C');
        $rows = $this->schedule_for((int)$this->student->id);
        $this->assertArrayHasKey('Unit 3 Essay C', $rows);
        $this->assertArrayNotHasKey('Unit 3 Essay A', $rows);
    }

    /**
     * An eye-open restriction is shown greyed out by core, so it must stay in the schedule.
     */
    public function test_eye_open_restriction_stays_visible(): void {
        $this->setup_option_set(true, true);
        $this->setUser($this->student);

        $rows = $this->schedule_for((int)$this->student->id);

        foreach (['A', 'B', 'C'] as $label) {
            $name = 'Unit 3 Essay ' . $label;
            $this->assertArrayHasKey($name, $rows);
            $this->assertSame(access_filter::VISIBLE, $rows[$name]['visibility']);
        }
    }

    /**
     * "Must NOT be in group A" hides the activity from members of A and shows it to others.
     */
    public function test_negated_group_condition(): void {
        $this->setup_option_set();

        $notgroupa = $this->create_restricted_assign(
            'Not For A',
            $this->due + DAYSECS,
            tree::get_root_json(
                [\availability_group\condition::get_json((int)$this->groups['A']->id)],
                tree::OP_NOT_AND,
                false
            )
        );
        rebuild_course_cache($this->course->id, true);

        // Not in group A: the activity applies to them.
        $this->setUser($this->student);
        $rows = $this->schedule_for((int)$this->student->id);
        $this->assertArrayHasKey('Not For A', $rows);
        $this->assertSame(access_filter::VISIBLE, $rows['Not For A']['visibility']);

        // In group A: core hides it, and so must we.
        $this->assign_student_to('A');
        $rows = $this->schedule_for((int)$this->student->id);
        $this->assertArrayNotHasKey(
            'Not For A',
            $rows,
            'A negated group condition must not leak to members of the named group'
        );
    }

    /**
     * "Group A OR after a past date" is open to everyone, so it must not be filtered.
     */
    public function test_or_with_satisfied_date_stays_visible(): void {
        $this->setup_option_set();

        $this->create_restricted_assign(
            'Open By Date',
            $this->due + DAYSECS,
            tree::get_root_json(
                [
                \availability_group\condition::get_json((int)$this->groups['A']->id),
                \availability_date\condition::get_json(\availability_date\condition::DIRECTION_FROM, time() - DAYSECS),
                ],
                tree::OP_OR,
                false
            )
        );
        rebuild_course_cache($this->course->id, true);

        $this->setUser($this->student);
        $rows = $this->schedule_for((int)$this->student->id);

        $this->assertArrayHasKey(
            'Open By Date',
            $rows,
            'An activity already opened by its date branch must not be filtered out'
        );
    }

    /**
     * A future date restriction must not remove a row - that is the schedule's whole job.
     */
    public function test_future_date_restriction_row_is_kept(): void {
        $this->setup_option_set();

        $this->create_restricted_assign(
            'Opens Later',
            $this->due + DAYSECS,
            tree::get_root_json(
                [
                \availability_date\condition::get_json(\availability_date\condition::DIRECTION_FROM, time() + WEEKSECS),
                ],
                tree::OP_AND,
                false
            )
        );
        rebuild_course_cache($this->course->id, true);

        $this->setUser($this->student);
        $rows = $this->schedule_for((int)$this->student->id);

        $this->assertArrayHasKey(
            'Opens Later',
            $rows,
            'A date-restricted future activity must still appear in the schedule'
        );
        $this->assertSame(access_filter::VISIBLE, $rows['Opens Later']['visibility']);
    }

    /**
     * The activity-grouping form of the grouping condition carries no id and must be
     * resolved through the course module's own groupingid.
     */
    public function test_activity_grouping_condition(): void {
        $this->setup_option_set();

        $gen = $this->getDataGenerator();
        $grouping = $gen->create_grouping(['courseid' => $this->course->id, 'name' => 'Seminar']);
        $seminargroup = $gen->create_group(['courseid' => $this->course->id, 'name' => 'Seminar 1']);
        $gen->create_grouping_group(['groupingid' => $grouping->id, 'groupid' => $seminargroup->id]);

        $assign = $gen->create_module('assign', [
            'course' => $this->course->id,
            'name' => 'Seminar Paper',
            'duedate' => $this->due + DAYSECS,
            'groupingid' => $grouping->id,
            'availability' => json_encode(tree::get_root_json(
                [(object)['type' => 'grouping', 'activity' => true]],
                tree::OP_AND,
                false
            )),
        ]);
        rebuild_course_cache($this->course->id, true);

        // The condition is recognised, so the student is not simply passed through as
        // visible. Being in none of the grouping's groups makes them pending rather than
        // filtered out - a lone gated activity is treated as an option set of one, which is
        // what lets the three-option case work before topics are assigned.
        $this->setUser($this->student);
        $rows = $this->schedule_for((int)$this->student->id);
        $this->assertArrayHasKey('Seminar Paper', $rows);
        $this->assertSame(
            access_filter::PENDING,
            $rows['Seminar Paper']['visibility'],
            'A grouping condition using the activity grouping must be recognised, not ignored'
        );

        groups_add_member($seminargroup, $this->student);
        get_fast_modinfo($this->course->id, 0, true);
        $rows = $this->schedule_for((int)$this->student->id);
        $this->assertArrayHasKey('Seminar Paper', $rows);
        $this->assertSame(access_filter::VISIBLE, $rows['Seminar Paper']['visibility']);
    }

    /**
     * A student in two options of the same set sees both.
     */
    public function test_membership_of_two_options_shows_both(): void {
        $this->setup_option_set();
        groups_add_member($this->groups['A'], $this->student);
        groups_add_member($this->groups['C'], $this->student);
        get_fast_modinfo($this->course->id, 0, true);

        $this->setUser($this->student);
        $rows = $this->schedule_for((int)$this->student->id);

        $this->assertArrayHasKey('Unit 3 Essay A', $rows);
        $this->assertArrayHasKey('Unit 3 Essay C', $rows);
        $this->assertArrayNotHasKey('Unit 3 Essay B', $rows);
    }

    /**
     * A hidden activity is dropped for students but kept, and labelled, for staff.
     */
    public function test_hidden_activity_student_versus_staff(): void {
        $assigns = $this->setup_option_set();
        $this->assign_student_to('B');

        $cm = get_coursemodule_from_instance('assign', $assigns['B']->id);
        set_coursemodule_visible($cm->id, 0);
        rebuild_course_cache($this->course->id, true);

        $this->setUser($this->student);
        $rows = $this->schedule_for((int)$this->student->id);
        $this->assertArrayNotHasKey('Unit 3 Essay B', $rows);

        $this->setUser($this->teacher);
        $rows = $this->schedule_for((int)$this->teacher->id);
        $this->assertArrayHasKey('Unit 3 Essay A', $rows, 'Staff should see every option');
        $this->assertNotSame(
            '',
            $rows['Unit 3 Essay A']['grouplabel'],
            'Staff rows should name the gating group'
        );
        $this->assertStringContainsString('Topic A', $rows['Unit 3 Essay A']['grouplabel']);
    }

    /**
     * An event whose activity has been deleted is dropped rather than rendered.
     */
    public function test_orphaned_event_is_dropped(): void {
        global $DB;

        $assigns = $this->setup_option_set();
        $this->assign_student_to('B');

        // Detach the event from any real activity.
        $DB->set_field(
            'event',
            'instance',
            999999,
            ['modulename' => 'assign', 'instance' => $assigns['B']->id]
        );

        $this->setUser($this->student);
        $rows = $this->schedule_for((int)$this->student->id);

        $this->assertArrayNotHasKey('Unit 3 Essay B', $rows);
    }

    /**
     * With filtering off, nothing is removed and nothing is marked pending.
     */
    public function test_groupaware_disabled_shows_everything(): void {
        $this->setup_option_set();
        $this->setUser($this->student);

        schedule_builder::wipe_static_cache();
        $modinfo = get_fast_modinfo($this->course->id, (int)$this->student->id);
        $rows = schedule_builder::build(
            (int)$this->course->id,
            ['showduedates' => true, 'groupaware' => false],
            $modinfo,
            (int)$this->student->id
        );

        $names = array_column($rows, 'name');
        foreach (['A', 'B', 'C'] as $label) {
            $this->assertContains('Unit 3 Essay ' . $label, $names);
        }
        foreach ($rows as $row) {
            $this->assertSame(access_filter::VISIBLE, $row['visibility']);
        }
    }

    /**
     * The verdict must not depend on who is looking.
     *
     * groups_get_user_groups() evaluates capabilities against the current $USER rather than
     * the user being asked about, and caches the result under the target user's id. This
     * test guards against anyone reintroducing it.
     */
    public function test_verdict_is_independent_of_viewer(): void {
        $this->setup_option_set();
        $this->assign_student_to('B');

        $expected = null;

        foreach (['admin', 'student', 'none'] as $viewer) {
            if ($viewer === 'admin') {
                $this->setAdminUser();
            } else if ($viewer === 'student') {
                $this->setUser($this->student);
            } else {
                $this->setUser(null);
            }

            $rows = $this->schedule_for((int)$this->student->id);
            $names = array_keys($rows);
            sort($names);

            if ($expected === null) {
                $expected = $names;
            } else {
                $this->assertSame(
                    $expected,
                    $names,
                    "Schedule for the student changed when viewed as '$viewer'"
                );
            }
        }

        $this->assertContains('Unit 3 Essay B', $expected);
        $this->assertNotContains('Unit 3 Essay A', $expected);
    }

    /**
     * A guest is shown no group-gated activities at all.
     */
    public function test_guest_sees_no_gated_options(): void {
        $this->setup_option_set();
        $this->setGuestUser();

        global $USER;
        $rows = $this->schedule_for((int)$USER->id);

        foreach (['A', 'B', 'C'] as $label) {
            $this->assertArrayNotHasKey(
                'Unit 3 Essay ' . $label,
                $rows,
                'Topic option names must not be exposed to a guest'
            );
        }
    }

    /**
     * With pending switched off, an unassigned student is shown none of the options.
     */
    public function test_showpending_disabled_hides_options_from_unassigned(): void {
        $this->setup_option_set();
        $this->setUser($this->student);

        schedule_builder::wipe_static_cache();
        $modinfo = get_fast_modinfo($this->course->id, (int)$this->student->id);
        $rows = schedule_builder::build(
            (int)$this->course->id,
            ['showduedates' => true, 'showpending' => false],
            $modinfo,
            (int)$this->student->id
        );

        $names = array_column($rows, 'name');
        foreach (['A', 'B', 'C'] as $label) {
            $this->assertNotContains('Unit 3 Essay ' . $label, $names);
        }

        // An assigned student still sees their own option.
        $this->assign_student_to('B');
        $modinfo = get_fast_modinfo($this->course->id, (int)$this->student->id);
        $rows = schedule_builder::build(
            (int)$this->course->id,
            ['showduedates' => true, 'showpending' => false],
            $modinfo,
            (int)$this->student->id
        );
        $names = array_column($rows, 'name');
        $this->assertContains('Unit 3 Essay B', $names);
        $this->assertNotContains('Unit 3 Essay A', $names);
    }

    /**
     * Written exam for most students, oral exam in its place for a few.
     *
     * Mirrors the production setup: the written exam is a quiz restricted with "must not be in
     * grouping Oral examination", the oral exam is a BigBlueButton session restricted to that
     * grouping in separate groups mode, and each oral student has a group of their own.
     *
     * @param int $showpending The schedule's showpending setting.
     * @return array Users keyed oral, written, tutored, plus 'instance' and 'course'.
     */
    private function setup_oral_exam(int $showpending): array {
        global $CFG;

        $this->resetAfterTest();
        $this->setAdminUser();
        $CFG->enableavailability = 1;

        $gen = $this->getDataGenerator();
        $course = $gen->create_course(['groupmode' => SEPARATEGROUPS]);
        $this->course = $course;

        $oral = $gen->create_and_enrol($course, 'student');
        $oral2 = $gen->create_and_enrol($course, 'student');
        $written = $gen->create_and_enrol($course, 'student');
        $tutored = $gen->create_and_enrol($course, 'student');

        $grouping = $gen->create_grouping(['courseid' => $course->id, 'name' => 'Oral examination']);
        foreach ([$oral, $oral2] as $index => $student) {
            $group = $gen->create_group(['courseid' => $course->id, 'name' => 'Oral ' . ($index + 1)]);
            $gen->create_grouping_group(['groupingid' => $grouping->id, 'groupid' => $group->id]);
            groups_add_member($group, $student);
        }

        // A tutor group outside the grouping, so that membership of an unrelated group is
        // covered as well as membership of none.
        $tutor = $gen->create_group(['courseid' => $course->id, 'name' => 'Tutor group']);
        groups_add_member($tutor, $tutored);

        $date = time() + 2 * WEEKSECS;
        $oraljson = json_encode(tree::get_root_json(
            [\availability_grouping\condition::get_json((int)$grouping->id)],
            tree::OP_AND,
            false
        ));
        $writtenjson = json_encode(tree::get_root_json(
            [\availability_grouping\condition::get_json((int)$grouping->id)],
            tree::OP_NOT_AND,
            false
        ));

        $gen->create_module('quiz', [
            'course' => $course->id,
            'name' => 'Final written exam',
            'timeclose' => $date,
            'availability' => $writtenjson,
        ]);
        $gen->create_module('bigbluebuttonbn', [
            'course' => $course->id,
            'name' => 'Final oral exam',
            'openingtime' => $date,
            'groupmode' => SEPARATEGROUPS,
            'groupingid' => $grouping->id,
            'availability' => $oraljson,
        ]);

        $instance = $gen->create_module('syllabus', [
            'course' => $course->id,
            'showclosedates' => 1,
            'showpending' => $showpending,
        ]);
        rebuild_course_cache($course->id, true);

        return [
            'oral' => $oral,
            'written' => $written,
            'tutored' => $tutored,
            'instance' => $instance,
            'course' => $course,
        ];
    }

    /**
     * The schedule as a given user, built from the instance's own settings.
     *
     * @param array $fixture From setup_oral_exam().
     * @param \stdClass $user
     * @return array name => row
     */
    private function oral_schedule_for(array $fixture, \stdClass $user): array {
        global $DB;

        $this->setUser($user);
        schedule_builder::wipe_static_cache();
        access_filter::wipe_static_cache();
        get_fast_modinfo($fixture['course']->id, 0, true);

        $instance = $DB->get_record('syllabus', ['id' => $fixture['instance']->id], '*', MUST_EXIST);
        $modinfo = get_fast_modinfo($fixture['course']->id, (int)$user->id);
        $rows = schedule_builder::build(
            (int)$fixture['course']->id,
            schedule_renderer::options_for($instance),
            $modinfo,
            (int)$user->id
        );

        $indexed = [];
        foreach ($rows as $row) {
            $indexed[$row['name']] = $row;
        }
        return $indexed;
    }

    /**
     * Pending off: each student sees only the exam that is theirs.
     */
    public function test_oral_exam_replaces_written_with_pending_off(): void {
        $fixture = $this->setup_oral_exam(0);

        $rows = $this->oral_schedule_for($fixture, $fixture['oral']);
        $this->assertArrayHasKey('Final oral exam', $rows);
        $this->assertSame(access_filter::VISIBLE, $rows['Final oral exam']['visibility']);
        $this->assertArrayNotHasKey('Final written exam', $rows);

        foreach (['written', 'tutored'] as $who) {
            $rows = $this->oral_schedule_for($fixture, $fixture[$who]);
            $this->assertArrayHasKey('Final written exam', $rows, "The $who student must see the written exam");
            $this->assertArrayNotHasKey(
                'Final oral exam',
                $rows,
                "The $who student is not in the oral grouping and must not see the oral exam"
            );
        }
    }

    /**
     * Pending on (the default): unchanged behaviour, the oral exam reads as pending to others.
     */
    public function test_oral_exam_with_pending_on_keeps_existing_behaviour(): void {
        $fixture = $this->setup_oral_exam(1);

        $rows = $this->oral_schedule_for($fixture, $fixture['oral']);
        $this->assertArrayHasKey('Final oral exam', $rows);
        $this->assertArrayNotHasKey('Final written exam', $rows);

        $rows = $this->oral_schedule_for($fixture, $fixture['written']);
        $this->assertArrayHasKey('Final written exam', $rows);
        $this->assertArrayHasKey('Final oral exam', $rows);
        $this->assertSame(access_filter::PENDING, $rows['Final oral exam']['visibility']);
    }

    /**
     * Staff see both exams whatever the setting.
     */
    public function test_oral_exam_staff_see_both(): void {
        $fixture = $this->setup_oral_exam(0);
        $teacher = $this->getDataGenerator()->create_and_enrol($fixture['course'], 'editingteacher');

        $rows = $this->oral_schedule_for($fixture, $teacher);
        $this->assertArrayHasKey('Final oral exam', $rows);
        $this->assertArrayHasKey('Final written exam', $rows);

        // The label names the grouping, not its member groups, and honours "must not".
        $this->assertSame('Restricted to: Oral examination', $rows['Final oral exam']['grouplabel']);
        $this->assertSame('Not for: Oral examination', $rows['Final written exam']['grouplabel']);
    }

    /**
     * A tree mixing a required group with an excluded one labels each side.
     */
    public function test_staff_label_mixes_required_and_excluded(): void {
        $this->setup_option_set();

        $this->create_restricted_assign(
            'A but not B',
            $this->due + DAYSECS,
            tree::get_root_json([
                \availability_group\condition::get_json((int)$this->groups['A']->id),
                tree::get_nested_json(
                    [\availability_group\condition::get_json((int)$this->groups['B']->id)],
                    tree::OP_NOT_AND
                ),
            ], tree::OP_AND, false)
        );
        rebuild_course_cache($this->course->id, true);

        $this->setUser($this->teacher);
        $rows = $this->schedule_for((int)$this->teacher->id);
        $this->assertSame('Restricted to: Topic A; Not for: Topic B', $rows['A but not B']['grouplabel']);
    }
}
