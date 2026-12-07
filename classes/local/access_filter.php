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

namespace mod_syllabus\local;

use context_course;
use course_modinfo;

/**
 * Filters schedule rows down to the activities a given user can actually access.
 *
 * The problem this solves: a course offers a choice of topic within a study unit by
 * creating one activity per topic, each gated by "Restrict access -> Group" with the eye
 * shut. Without this filter every student sees all the options, only one of which they can
 * open.
 *
 * Three verdicts are possible for a row:
 *  - VISIBLE  the user can reach this activity, or we cannot prove otherwise
 *  - PENDING  the user has not yet been assigned to any of the groups in this option set,
 *             so we show every option and mark it, rather than showing them nothing
 *  - (drop)   the user belongs to a different option in the same set, or the schedule has
 *             pending switched off and the user is not in any group the activity names
 *
 * Pending can be switched off per schedule. A lone activity restricted to a group or grouping
 * (an oral exam offered to a few students in place of the written one, say) cannot be told
 * apart from one topic in a choice whose options fall on different dates, so with pending on
 * every student outside that grouping is shown it as an option still to be assigned.
 *
 * @package     mod_syllabus
 * @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class access_filter {
    /** @var string The user can see this row. */
    public const VISIBLE = 'visible';

    /** @var string The user has no group in this option set yet; show all options, badged. */
    public const PENDING = 'pending';

    /** @var int Availability outcome: the group conditions are satisfied. */
    private const AVAIL_TRUE = 1;

    /** @var int Availability outcome: a group condition is not satisfied. */
    private const AVAIL_FALSE = -1;

    /**
     * Availability outcome: no group condition decided this, or we could not tell.
     *
     * Everything that is not a group or grouping condition evaluates to this, which is what
     * keeps date-restricted future work in the schedule.
     *
     * @var int
     */
    private const AVAIL_UNKNOWN = 0;

    /** @var array Per-request memo of group membership, keyed "courseid|userid". */
    private static $membershipcache = [];

    /**
     * Reset the per-request caches. Used by tests.
     */
    public static function wipe_static_cache(): void {
        self::$membershipcache = [];
    }

    /**
     * Filter and annotate schedule rows for one user.
     *
     * Each surviving row gains three keys:
     *  - visibility    self::VISIBLE or self::PENDING
     *  - optionsetkey  non-empty only for pending rows; identifies the choice they belong to
     *  - grouplabel    the group restrictions, as display text; populated for staff only
     *
     * Must be called after the rows have been transformed, because the option set key
     * depends on the resolved category and timestamp, not on the raw event's timestart
     * (quizzes in particular resolve a different date).
     *
     * @param course_modinfo $modinfo Modinfo for the user being filtered for.
     * @param int $userid The user whose access is being evaluated.
     * @param array $rows Transformed schedule rows.
     * @param bool $showpending Whether an unassigned user is shown the options as pending. When
     *     false, an activity hidden from the user by a group condition is always dropped.
     * @return array Filtered and annotated rows.
     */
    public static function annotate(
        course_modinfo $modinfo,
        int $userid,
        array $rows,
        bool $showpending = true
    ): array {
        global $CFG;

        if ($userid <= 0 || empty($rows)) {
            return $rows;
        }

        $courseid = (int)$modinfo->get_course_id();
        $context = context_course::instance($courseid);
        $isstaff = has_capability('moodle/course:viewhiddenactivities', $context, $userid);

        // With availability disabled site-wide, core opens every restricted activity to
        // everyone. Do not second-guess that.
        $availabilityon = !empty($CFG->enableavailability);

        $usergroups = self::user_group_ids($courseid, $userid);

        // A guest is in no groups, so every option would otherwise read as "pending" and the
        // full set of topic names would be exposed to someone who is not even a student.
        $isguest = isguestuser($userid);

        // First pass: classify every row and collect the group ids each activity names.
        // The group ids are needed from the visible siblings too, so that a student who has
        // been assigned to one option can be told apart from one who has been assigned to none.
        $classified = [];
        foreach ($rows as $index => $row) {
            $classified[$index] = self::classify_row($row, $modinfo, $usergroups, $isstaff, $availabilityon);
        }

        // Second pass: group the undecided rows into option sets, and use membership of the
        // set as a whole to tell "not assigned yet" apart from "assigned to a different one".
        $scopegroups = self::build_option_set_scopes($rows, $classified);

        $result = [];
        foreach ($rows as $index => $row) {
            $verdict = $classified[$index];

            if ($verdict['state'] === self::VISIBLE) {
                $row['visibility'] = self::VISIBLE;
                $row['optionsetkey'] = '';
                $row['grouplabel'] = $verdict['grouplabel'];
                $result[] = $row;
                continue;
            }

            if ($verdict['state'] === 'drop') {
                continue;
            }

            // Undecided: a group condition failed. Which way it falls depends on whether the
            // user belongs to any group in this option set.
            if ($isguest || !$showpending) {
                continue;
            }

            $setkey = self::option_set_signature($row);
            $scope = $scopegroups[$setkey]['groupids'] ?? [];

            if (!empty(array_intersect($usergroups, $scope))) {
                // Assigned to a different option in this set.
                continue;
            }

            $row['visibility'] = self::PENDING;
            $row['optionsetkey'] = $scopegroups[$setkey]['key'] ?? '';
            $row['grouplabel'] = $verdict['grouplabel'];
            $result[] = $row;
        }

        return $result;
    }

    /**
     * Decide what happens to a single row, before option-set context is known.
     *
     * @param array $row A transformed schedule row.
     * @param course_modinfo $modinfo
     * @param array $usergroups Group ids the user belongs to in this course.
     * @param bool $isstaff Whether the user may see hidden activities.
     * @param bool $availabilityon Whether availability is enabled site-wide.
     * @return array ['state' => VISIBLE|'drop'|'undecided', 'groupids' => int[], 'grouplabel' => string]
     */
    private static function classify_row(
        array $row,
        course_modinfo $modinfo,
        array $usergroups,
        bool $isstaff,
        bool $availabilityon
    ): array {

        $blank = ['state' => self::VISIBLE, 'groupids' => [], 'grouplabel' => ''];

        $modulename = (string)($row['modulename'] ?? '');
        $instance = (int)($row['instance'] ?? 0);

        // Site and course events carry no module; they are always shown.
        if ($modulename === '' || $instance <= 0) {
            return $blank;
        }

        $instances = $modinfo->get_instances_of($modulename);
        $cm = $instances[$instance] ?? null;

        // Orphaned event: the activity is gone from modinfo.
        if ($cm === null) {
            return ['state' => 'drop', 'groupids' => [], 'grouplabel' => ''];
        }

        $groupids = $availabilityon ? self::collect_group_ids($cm) : [];

        if ($isstaff) {
            return [
                'state' => self::VISIBLE,
                'groupids' => $groupids,
                'grouplabel' => $availabilityon ? self::describe_restrictions($cm, $modinfo) : '',
            ];
        }

        // Defence in depth. Core already hides the calendar events of a hidden activity
        // (see core_courseformat cmactions::set_visibility), so this rarely fires, but a
        // stealth or half-updated activity should not leak through here.
        if (empty($cm->visible)) {
            return ['state' => 'drop', 'groupids' => $groupids, 'grouplabel' => ''];
        }

        if (!$availabilityon) {
            return $blank;
        }

        // If core says the user can see it, we are done.
        //
        // Both checks are needed. uservisible means "can open it", which covers cases such
        // as "Group A OR after 1 May" once the date branch opens. is_visible_on_course_page()
        // additionally covers an eye-OPEN restriction, where the activity is listed greyed
        // out with its restriction text: uservisible is false there, but the student can
        // plainly see the activity and its deadline, so the schedule must agree.
        if ($cm->uservisible || $cm->is_visible_on_course_page()) {
            return ['state' => self::VISIBLE, 'groupids' => $groupids, 'grouplabel' => ''];
        }

        // Hidden from this user. Work out whether a group condition is the reason.
        $outcome = self::evaluate_group_availability($cm, $modinfo, $usergroups);

        if ($outcome !== self::AVAIL_FALSE) {
            // Hidden for some other reason - a date, a grade, a completion condition. Those
            // must not remove rows: showing upcoming work is the whole point of the schedule.
            return ['state' => self::VISIBLE, 'groupids' => $groupids, 'grouplabel' => ''];
        }

        return ['state' => 'undecided', 'groupids' => $groupids, 'grouplabel' => ''];
    }

    /**
     * Build the group scope for each option set.
     *
     * An option set is the group of rows sharing a category and timestamp. Its scope is the
     * union of every group id named by its members, including the ones the user can already
     * see. That union is what distinguishes "not assigned to any option yet" from "assigned
     * to a different option".
     *
     * Scope is deliberately not derived from groupings. Most courses never create a
     * grouping, and a student is commonly in an unrelated group (a tutor or marking group)
     * before topics are assigned - deriving scope from groupings drops every option for
     * those students instead of marking them pending.
     *
     * @param array $rows
     * @param array $classified
     * @return array Signature => ['groupids' => int[], 'key' => string]
     */
    private static function build_option_set_scopes(array $rows, array $classified): array {
        $sets = [];

        foreach ($rows as $index => $row) {
            $groupids = $classified[$index]['groupids'] ?? [];
            if (empty($groupids)) {
                continue;
            }

            $signature = self::option_set_signature($row);
            if (!isset($sets[$signature])) {
                $sets[$signature] = ['groupids' => [], 'cmids' => [], 'courseid' => (int)($row['courseid'] ?? 0),
                    'category' => (string)($row['category'] ?? ''), 'timestamp' => (int)($row['timestamp'] ?? 0)];
            }

            $sets[$signature]['groupids'] = array_merge($sets[$signature]['groupids'], $groupids);
            if (!empty($row['cmid'])) {
                $sets[$signature]['cmids'][] = (int)$row['cmid'];
            }
        }

        foreach ($sets as $signature => $set) {
            $cmids = array_values(array_unique($set['cmids']));
            sort($cmids);

            // The cmids must be in the key. Without them, two unrelated option sets that
            // share a deadline and category (say an essay and a forum post both due at the
            // same time) collide, and the merged calendar placeholder silently swallows one
            // of the two deadlines.
            $sets[$signature]['groupids'] = array_values(array_unique($set['groupids']));
            $sets[$signature]['key'] = sha1($set['courseid'] . '|' . $set['category'] . '|'
                . $set['timestamp'] . '|' . implode(',', $cmids));
        }

        return $sets;
    }

    /**
     * Signature grouping rows that are alternatives to one another.
     *
     * @param array $row
     * @return string
     */
    private static function option_set_signature(array $row): string {
        return (int)($row['courseid'] ?? 0) . '|' . (string)($row['category'] ?? '')
            . '|' . (int)($row['timestamp'] ?? 0);
    }

    /**
     * Evaluate only the group and grouping conditions of an activity, with three-valued logic.
     *
     * Every other condition type evaluates to AVAIL_UNKNOWN, which propagates through the
     * operators and leaves the row visible. That is deliberate: showing one row too many is
     * cosmetic, hiding a real deadline means a student misses an assessment.
     *
     * @param \cm_info $cm
     * @param course_modinfo $modinfo
     * @param array $usergroups
     * @return int One of the AVAIL_* constants.
     */
    private static function evaluate_group_availability(
        \cm_info $cm,
        course_modinfo $modinfo,
        array $usergroups
    ): int {

        $outcomes = [];

        $outcomes[] = self::evaluate_tree($cm->availability, $cm, $modinfo, $usergroups);

        // A group restriction can also sit on the section, or on a parent section when
        // subsections are in use. Core evaluates the activity's own tree and the section's
        // separately, so reading both here is not double counting.
        $section = $cm->get_section_info();
        $guard = 0;
        while ($section !== null && $guard++ < 10) {
            $outcomes[] = self::evaluate_tree($section->availability, $cm, $modinfo, $usergroups);
            $section = self::get_parent_section($section, $modinfo);
        }

        return self::combine_and($outcomes);
    }

    /**
     * Resolve the parent section of a delegated (sub)section, if any.
     *
     * @param \section_info $section
     * @param course_modinfo $modinfo
     * @return \section_info|null
     */
    private static function get_parent_section(\section_info $section, course_modinfo $modinfo): ?\section_info {
        if (!method_exists($section, 'get_component_instance')) {
            return null;
        }

        try {
            $delegate = $section->get_component_instance();
            if (empty($delegate) || !method_exists($delegate, 'get_parent_section')) {
                return null;
            }
            $parent = $delegate->get_parent_section();
            return ($parent instanceof \section_info) ? $parent : null;
        } catch (\Throwable $t) {
            self::rethrow_in_tests($t);
            return null;
        }
    }

    /**
     * Evaluate one availability JSON tree.
     *
     * We parse the raw JSON rather than going through core_availability\tree. This is purely
     * for speed on a path that runs for every event on every course page render; the
     * condition classes do expose their data publicly via save(), so if this ever needs to
     * become more sophisticated, that is the supported route.
     *
     * @param string|null $json
     * @param \cm_info $cm
     * @param course_modinfo $modinfo
     * @param array $usergroups
     * @return int One of the AVAIL_* constants.
     */
    private static function evaluate_tree(
        ?string $json,
        \cm_info $cm,
        course_modinfo $modinfo,
        array $usergroups
    ): int {

        if (empty($json)) {
            return self::AVAIL_UNKNOWN;
        }

        $tree = json_decode($json);
        if (!is_object($tree)) {
            return self::AVAIL_UNKNOWN;
        }

        return self::evaluate_node($tree, $cm, $modinfo, $usergroups, 0);
    }

    /**
     * Recursively evaluate a node of the availability tree.
     *
     * @param object $node
     * @param \cm_info $cm
     * @param course_modinfo $modinfo
     * @param array $usergroups
     * @param int $depth
     * @return int One of the AVAIL_* constants.
     */
    private static function evaluate_node(
        object $node,
        \cm_info $cm,
        course_modinfo $modinfo,
        array $usergroups,
        int $depth
    ): int {

        if ($depth > 20) {
            return self::AVAIL_UNKNOWN;
        }

        // Leaf condition.
        if (!isset($node->op)) {
            return self::evaluate_condition($node, $cm, $modinfo, $usergroups);
        }

        $children = [];
        foreach (($node->c ?? []) as $child) {
            if (is_object($child)) {
                $children[] = self::evaluate_node($child, $cm, $modinfo, $usergroups, $depth + 1);
            }
        }

        if (empty($children)) {
            return self::AVAIL_UNKNOWN;
        }

        // Operators are "&", "|", "!&" and "!|". The leading "!" negates the whole node.
        $op = (string)$node->op;
        $negate = (strpos($op, '!') === 0);
        $base = ltrim($op, '!');

        $outcome = ($base === '|') ? self::combine_or($children) : self::combine_and($children);

        return $negate ? self::negate($outcome) : $outcome;
    }

    /**
     * Evaluate a single leaf condition.
     *
     * @param object $node
     * @param \cm_info $cm
     * @param course_modinfo $modinfo
     * @param array $usergroups
     * @return int One of the AVAIL_* constants.
     */
    private static function evaluate_condition(
        object $node,
        \cm_info $cm,
        course_modinfo $modinfo,
        array $usergroups
    ): int {

        $required = self::condition_group_ids($node, $cm, $modinfo);

        // Not a group or grouping condition (date, grade, completion, profile, ...).
        if ($required === null) {
            return self::AVAIL_UNKNOWN;
        }

        // A condition that names no resolvable group cannot be judged.
        if (empty($required)) {
            return self::AVAIL_UNKNOWN;
        }

        return array_intersect($usergroups, $required) ? self::AVAIL_TRUE : self::AVAIL_FALSE;
    }

    /**
     * The group ids a leaf condition requires membership of.
     *
     * @param object $node
     * @param \cm_info $cm
     * @param course_modinfo $modinfo
     * @return array|null Group ids, or null if this is not a group/grouping condition.
     */
    private static function condition_group_ids(object $node, \cm_info $cm, course_modinfo $modinfo): ?array {
        $type = (string)($node->type ?? '');

        if ($type === 'group') {
            if (isset($node->id)) {
                return [(int)$node->id];
            }
            // Membership of any group in the course satisfies an "any group" condition.
            return self::all_course_group_ids($modinfo);
        }

        if ($type === 'grouping') {
            $groupingid = 0;
            if (isset($node->id)) {
                $groupingid = (int)$node->id;
            } else if (!empty($node->activity)) {
                // A grouping condition carrying an activity flag instead of an id means
                // "whichever grouping is configured on this activity".
                $groupingid = (int)$cm->groupingid;
            }

            return $groupingid > 0 ? self::grouping_group_ids($groupingid) : [];
        }

        return null;
    }

    /**
     * Group ids belonging to a grouping.
     *
     * @param int $groupingid
     * @return array
     */
    private static function grouping_group_ids(int $groupingid): array {
        global $DB;

        try {
            return array_map('intval', $DB->get_fieldset_select(
                'groupings_groups',
                'groupid',
                'groupingid = ?',
                [$groupingid]
            ));
        } catch (\Throwable $t) {
            self::rethrow_in_tests($t);
            return [];
        }
    }

    /**
     * Every group id in the course.
     *
     * @param course_modinfo $modinfo
     * @return array
     */
    private static function all_course_group_ids(course_modinfo $modinfo): array {
        global $DB;

        try {
            return array_map('intval', $DB->get_fieldset_select(
                'groups',
                'id',
                'courseid = ?',
                [(int)$modinfo->get_course_id()]
            ));
        } catch (\Throwable $t) {
            self::rethrow_in_tests($t);
            return [];
        }
    }

    /**
     * All group ids a user belongs to in a course.
     *
     * Deliberately a direct query rather than groups_get_user_groups(). That function
     * evaluates moodle/course:viewhiddengroups against the *current* $USER rather than the
     * user being asked about, and caches the result keyed on the target user id - so calling
     * it for another user (from the calendar feed, or from a page rendered by a teacher)
     * both returns the wrong answer and poisons core's cache for that user. What availability
     * needs here is plain membership, which is viewer-independent.
     *
     * @param int $courseid
     * @param int $userid
     * @return array Group ids.
     */
    public static function user_group_ids(int $courseid, int $userid): array {
        global $DB;

        if ($userid <= 0) {
            return [];
        }

        $key = $courseid . '|' . $userid;
        if (isset(self::$membershipcache[$key])) {
            return self::$membershipcache[$key];
        }

        try {
            $sql = "SELECT g.id
                      FROM {groups} g
                      JOIN {groups_members} gm ON gm.groupid = g.id
                     WHERE g.courseid = :courseid
                       AND gm.userid = :userid";
            $ids = array_map('intval', $DB->get_fieldset_sql(
                $sql,
                ['courseid' => $courseid, 'userid' => $userid]
            ));
        } catch (\Throwable $t) {
            self::rethrow_in_tests($t);
            $ids = [];
        }

        self::$membershipcache[$key] = $ids;
        return $ids;
    }

    /**
     * Describe an activity's group and grouping restrictions, for the staff view.
     *
     * Names what each condition names: a grouping condition gives the grouping's name, not
     * the groups inside it, and a condition under "must not" reads "Not for". The label used
     * to list the member groups of every condition regardless of negation, so an activity
     * barred to a grouping read as restricted to it.
     *
     * @param \cm_info $cm
     * @param course_modinfo $modinfo
     * @return string Display text, already escaped; empty when no group condition applies.
     */
    private static function describe_restrictions(\cm_info $cm, course_modinfo $modinfo): string {
        $found = [
            true => ['groups' => [], 'groupings' => [], 'any' => false],
            false => ['groups' => [], 'groupings' => [], 'any' => false],
        ];

        $trees = [$cm->availability];
        $section = $cm->get_section_info();
        $guard = 0;
        while ($section !== null && $guard++ < 10) {
            $trees[] = $section->availability;
            $section = self::get_parent_section($section, $modinfo);
        }

        foreach ($trees as $json) {
            if (empty($json)) {
                continue;
            }
            $tree = json_decode($json);
            if (is_object($tree)) {
                self::describe_node($tree, $cm, true, $found, 0);
            }
        }

        $courseid = (int)$modinfo->get_course_id();
        $parts = [];
        foreach ([true => 'schedule_grouplabel', false => 'schedule_grouplabelnot'] as $positive => $stringid) {
            $names = array_merge(
                self::names_of('groupings', $found[$positive]['groupings'], $courseid),
                self::names_of('groups', $found[$positive]['groups'], $courseid)
            );
            if ($found[$positive]['any']) {
                $names[] = get_string('schedule_grouplabelany', 'mod_syllabus');
            }
            if (!empty($names)) {
                $parts[] = get_string($stringid, 'mod_syllabus', implode(', ', array_unique($names)));
            }
        }

        return implode('; ', $parts);
    }

    /**
     * Walk one availability node, sorting group and grouping conditions by polarity.
     *
     * @param object $node
     * @param \cm_info $cm
     * @param bool $positive False beneath an odd number of negated operators.
     * @param array $found Collected ids, by reference, keyed by polarity.
     * @param int $depth
     */
    private static function describe_node(object $node, \cm_info $cm, bool $positive, array &$found, int $depth): void {
        if ($depth > 20) {
            return;
        }

        if (isset($node->op)) {
            // A leading "!" negates the whole node, so its conditions are exclusions.
            $childpositive = (strpos((string)$node->op, '!') === 0) ? !$positive : $positive;
            foreach (($node->c ?? []) as $child) {
                if (is_object($child)) {
                    self::describe_node($child, $cm, $childpositive, $found, $depth + 1);
                }
            }
            return;
        }

        $type = (string)($node->type ?? '');
        if ($type === 'group') {
            if (isset($node->id)) {
                $found[$positive]['groups'][] = (int)$node->id;
            } else {
                $found[$positive]['any'] = true;
            }
        } else if ($type === 'grouping') {
            $groupingid = isset($node->id) ? (int)$node->id : (!empty($node->activity) ? (int)$cm->groupingid : 0);
            if ($groupingid > 0) {
                $found[$positive]['groupings'][] = $groupingid;
            }
        }
    }

    /**
     * Escaped, sorted names of groups or groupings in a course.
     *
     * @param string $table 'groups' or 'groupings'.
     * @param array $ids
     * @param int $courseid
     * @return array
     */
    private static function names_of(string $table, array $ids, int $courseid): array {
        global $DB;

        $ids = array_values(array_unique($ids));
        if (empty($ids)) {
            return [];
        }

        try {
            [$insql, $params] = $DB->get_in_or_equal($ids, SQL_PARAMS_NAMED);
            $params['courseid'] = $courseid;
            $names = $DB->get_fieldset_sql(
                "SELECT name FROM {" . $table . "} WHERE courseid = :courseid AND id $insql ORDER BY name ASC",
                $params
            );
        } catch (\Throwable $t) {
            self::rethrow_in_tests($t);
            return [];
        }

        // Names are free text set by anyone with managegroups, so they must be escaped here
        // rather than trusted downstream.
        $context = context_course::instance($courseid);
        return array_map(static function ($name) use ($context) {
            return format_string($name, true, ['context' => $context]);
        }, $names);
    }

    /**
     * Three-valued AND.
     *
     * @param array $values
     * @return int
     */
    private static function combine_and(array $values): int {
        $sawunknown = false;

        foreach ($values as $value) {
            if ($value === self::AVAIL_FALSE) {
                return self::AVAIL_FALSE;
            }
            if ($value === self::AVAIL_UNKNOWN) {
                $sawunknown = true;
            }
        }

        return $sawunknown ? self::AVAIL_UNKNOWN : self::AVAIL_TRUE;
    }

    /**
     * Three-valued OR.
     *
     * @param array $values
     * @return int
     */
    private static function combine_or(array $values): int {
        $sawunknown = false;

        foreach ($values as $value) {
            if ($value === self::AVAIL_TRUE) {
                return self::AVAIL_TRUE;
            }
            if ($value === self::AVAIL_UNKNOWN) {
                $sawunknown = true;
            }
        }

        return $sawunknown ? self::AVAIL_UNKNOWN : self::AVAIL_FALSE;
    }

    /**
     * Three-valued NOT. Unknown stays unknown, which is what makes negated trees safe.
     *
     * @param int $value
     * @return int
     */
    private static function negate(int $value): int {
        if ($value === self::AVAIL_TRUE) {
            return self::AVAIL_FALSE;
        }
        if ($value === self::AVAIL_FALSE) {
            return self::AVAIL_TRUE;
        }
        return self::AVAIL_UNKNOWN;
    }

    /**
     * Re-throw swallowed exceptions under PHPUnit, so a broken filter fails loudly in tests
     * instead of quietly returning an empty schedule that every assertion agrees with.
     *
     * @param \Throwable $t
     */
    private static function rethrow_in_tests(\Throwable $t): void {
        if (defined('PHPUNIT_TEST') && PHPUNIT_TEST) {
            throw $t;
        }
    }

    /**
     * Collect every group id named anywhere in an activity's restrictions.
     *
     * @param \cm_info $cm
     * @return array
     */
    private static function collect_group_ids(\cm_info $cm): array {
        $ids = [];
        $modinfo = $cm->get_modinfo();

        self::collect_from_json($cm->availability, $cm, $modinfo, $ids);

        $section = $cm->get_section_info();
        $guard = 0;
        while ($section !== null && $guard++ < 10) {
            self::collect_from_json($section->availability, $cm, $modinfo, $ids);
            $section = self::get_parent_section($section, $modinfo);
        }

        return array_values(array_unique($ids));
    }

    /**
     * Walk an availability JSON tree collecting group ids.
     *
     * @param string|null $json
     * @param \cm_info $cm
     * @param course_modinfo $modinfo
     * @param array $ids Collected ids, by reference.
     * @param int $depth
     */
    private static function collect_from_json(
        ?string $json,
        \cm_info $cm,
        course_modinfo $modinfo,
        array &$ids,
        int $depth = 0
    ): void {

        if (empty($json)) {
            return;
        }

        $tree = json_decode($json);
        if (!is_object($tree)) {
            return;
        }

        self::collect_from_node($tree, $cm, $modinfo, $ids, $depth);
    }

    /**
     * Walk one node collecting group ids.
     *
     * @param object $node
     * @param \cm_info $cm
     * @param course_modinfo $modinfo
     * @param array $ids Collected ids, by reference.
     * @param int $depth
     */
    private static function collect_from_node(
        object $node,
        \cm_info $cm,
        course_modinfo $modinfo,
        array &$ids,
        int $depth
    ): void {

        if ($depth > 20) {
            return;
        }

        if (isset($node->op)) {
            foreach (($node->c ?? []) as $child) {
                if (is_object($child)) {
                    self::collect_from_node($child, $cm, $modinfo, $ids, $depth + 1);
                }
            }
            return;
        }

        $required = self::condition_group_ids($node, $cm, $modinfo);
        if (!empty($required)) {
            foreach ($required as $id) {
                $ids[] = (int)$id;
            }
        }
    }
}
