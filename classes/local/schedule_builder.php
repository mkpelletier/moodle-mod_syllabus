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
 * Builds the syllabus course schedule for one user.
 *
 * @package     mod_syllabus
 * @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class schedule_builder {
    /** @var array Default display options. */
    private const OPTION_DEFAULTS = [
        'showduedates' => true,
        'showclosedates' => false,
        'showtimeline' => false,
        'showopendates' => false,
        'groupaware' => true,
        'showpending' => true,
    ];

    /** @var array Eventtype mappings. */
    private const OPEN_EVENT_TYPES = [
        'open', 'opens', 'openstart', 'availablefrom', 'openings', 'submissionstart',
    ];

    /** @var array Event types that mean "this is when the work is due". */
    private const DUE_EVENT_TYPES = [
        'due', 'duedate', 'deadline', 'submissiondue', 'expectsubmissionon', 'expecteddue', 'extension',
    ];

    /** @var array Event types that mean "this is when access closes". */
    private const CLOSE_EVENT_TYPES = [
        'close', 'closes', 'cutoff', 'expectcompletion', 'submissionend', 'end', 'closeby',
    ];

    /** @var array Event types used for expected-completion reminders. */
    private const TIMELINE_EVENT_TYPES = [
        'timeline', 'expectedcompletionon', 'expectcompletionon', 'completionexpected', 'expectcompletion',
    ];

    /** @var array Event types aimed at markers rather than students. */
    private const GRADING_EVENT_TYPES = [
        'gradingdue', 'gradingdueby', 'gradeby',
    ];

    /**
     * An assign extension supersedes both the base due date and any group override, so it is
     * ranked ahead of CALENDAR_EVENT_USER_OVERRIDE_PRIORITY (which is 0).
     *
     * @var int
     */
    private const EXTENSION_PRIORITY = -1;

    /** @var array Per-request memo of built schedules. */
    private static $memo = [];

    /** @var bool|null Whether quizaccess_duedate's tables exist; null until checked. */
    private static $duedateinstalled = null;

    /**
     * Reset the per-request cache. Used by tests.
     */
    public static function wipe_static_cache(): void {
        self::$memo = [];
        self::$duedateinstalled = null;
        access_filter::wipe_static_cache();
    }

    /**
     * Build a sorted schedule for a course, as seen by one user.
     *
     * @param int $courseid
     * @param array $options Display options. May also carry 'tz' and 'lang' overrides, which
     *                       the calendar feed uses to render for a user other than $USER
     *                       without mutating session globals.
     * @param course_modinfo|null $modinfo Pass the caller's existing modinfo where possible.
     * @param int $userid The viewing user; 0 means the current user.
     * @return array
     */
    public static function build(
        int $courseid,
        array $options = [],
        ?course_modinfo $modinfo = null,
        int $userid = 0
    ): array {
        global $USER;

        $settings = self::normalise_options($options);

        if ($userid <= 0) {
            $userid = (int)($USER->id ?? 0);
        }

        if ($modinfo === null) {
            try {
                $modinfo = get_fast_modinfo($courseid, $userid);
            } catch (\Throwable $t) {
                self::rethrow_in_tests($t);
                return [];
            }
        }

        $memokey = $courseid . '|' . $userid . '|' . md5(serialize($settings));
        if (isset(self::$memo[$memokey])) {
            return self::$memo[$memokey];
        }

        $events = self::get_course_events($courseid, $userid, $modinfo);
        $events = self::resolve_overrides($events, $courseid, $userid);
        $events = self::apply_quiz_due_dates($events, $courseid, $userid, $modinfo);

        $rows = [];
        foreach ($events as $event) {
            try {
                $row = self::transform_event($event, $settings, $modinfo);
                if ($row !== null) {
                    $rows[] = $row;
                }
            } catch (\Throwable $t) {
                self::rethrow_in_tests($t);
            }
        }

        if (!empty($settings['groupaware'])) {
            $rows = access_filter::annotate($modinfo, $userid, $rows, !empty($settings['showpending']));
        } else {
            foreach ($rows as $index => $row) {
                $rows[$index]['visibility'] = access_filter::VISIBLE;
                $rows[$index]['optionsetkey'] = '';
                $rows[$index]['grouplabel'] = '';
            }
        }

        usort($rows, function (array $a, array $b): int {
            if ($a['timestamp'] === $b['timestamp']) {
                return strnatcasecmp($a['name'], $b['name']);
            }
            return $a['timestamp'] <=> $b['timestamp'];
        });

        self::$memo[$memokey] = $rows;
        return $rows;
    }

    /**
     * Normalise display options.
     *
     * @param array $options
     * @return array
     */
    private static function normalise_options(array $options): array {
        $settings = self::OPTION_DEFAULTS;
        foreach ($options as $key => $value) {
            if (array_key_exists($key, $settings)) {
                $settings[$key] = (bool)$value;
            }
        }

        // Presentation overrides, used by the calendar feed. Not booleans.
        $settings['tz'] = $options['tz'] ?? null;
        $settings['lang'] = $options['lang'] ?? null;

        return $settings;
    }

    /**
     * Fetch the raw calendar events relevant to this course and user.
     *
     * Two queries are needed. Course and group events carry the courseid, but mod_assign and
     * mod_quiz both write user overrides with `$event->courseid = ($userid) ? 0 : $course`,
     * so a personal extension or override is invisible to a courseid-only query.
     *
     * @param int $courseid
     * @param int $userid
     * @param course_modinfo $modinfo
     * @return array
     */
    private static function get_course_events(int $courseid, int $userid, course_modinfo $modinfo): array {
        global $DB;

        try {
            $modulenames = array_keys($modinfo->get_used_module_names());

            $records = $DB->get_records('event', ['courseid' => $courseid], 'timestart ASC, id ASC');

            if ($userid > 0 && !empty($modulenames)) {
                [$insql, $params] = $DB->get_in_or_equal($modulenames, SQL_PARAMS_NAMED, 'mod');
                $params['userid'] = $userid;
                $sql = "SELECT *
                          FROM {event}
                         WHERE courseid = 0
                           AND userid = :userid
                           AND instance > 0
                           AND modulename $insql
                      ORDER BY timestart ASC, id ASC";
                foreach ($DB->get_records_sql($sql, $params) as $id => $record) {
                    $records[$id] = $record;
                }
            }

            return array_values($records);
        } catch (\Throwable $t) {
            self::rethrow_in_tests($t);
            return [];
        }
    }

    /**
     * Drop other people's overrides, then collapse each activity down to the one date that
     * actually applies to this user.
     *
     * Core resolves this with MIN(priority): user overrides carry
     * CALENDAR_EVENT_USER_OVERRIDE_PRIORITY (0), group overrides carry a rank where the
     * lowest number is the most generous, and base events carry NULL. Note that the comment
     * on the {event}.priority column in core's install.xml says the *higher* priority wins;
     * that comment is wrong, and core's own event retrieval uses MIN().
     *
     * @param array $events
     * @param int $courseid
     * @param int $userid
     * @return array
     */
    private static function resolve_overrides(array $events, int $courseid, int $userid): array {
        if ($userid <= 0) {
            return $events;
        }

        $usergroups = access_filter::user_group_ids($courseid, $userid);

        $candidates = [];
        $passthrough = [];

        foreach ($events as $event) {
            $eventuserid = (int)($event->userid ?? 0);
            $eventgroupid = (int)($event->groupid ?? 0);
            $modulename = (string)($event->modulename ?? '');
            $instance = (int)($event->instance ?? 0);

            // What marks a personal override is courseid 0, NOT a non-zero userid. Modules
            // stamp {event}.userid with whoever created the activity, so a base event
            // routinely carries the teacher's id - filtering on that would drop every
            // activity from every student's schedule.
            $ispersonal = ((int)($event->courseid ?? 0) === 0);
            if ($ispersonal && $eventuserid !== $userid) {
                continue;
            }

            // Another group's override.
            if ($eventgroupid > 0 && !in_array($eventgroupid, $usergroups, true)) {
                continue;
            }

            if ($modulename === '' || $instance <= 0) {
                $passthrough[] = $event;
                continue;
            }

            $eventtype = strtolower((string)($event->eventtype ?? ''));

            // An extension replaces the due date rather than sitting beside it.
            $bucket = ($eventtype === 'extension') ? 'due' : $eventtype;
            $priority = ($eventtype === 'extension')
                ? self::EXTENSION_PRIORITY
                : (isset($event->priority) && $event->priority !== null ? (int)$event->priority : null);

            $key = $modulename . '|' . $instance . '|' . $bucket;
            $candidates[$key][] = ['event' => $event, 'priority' => $priority];
        }

        $resolved = $passthrough;

        foreach ($candidates as $group) {
            $best = null;
            foreach ($group as $candidate) {
                if ($candidate['priority'] === null) {
                    continue;
                }
                if ($best === null || $candidate['priority'] < $best['priority']) {
                    $best = $candidate;
                }
            }

            if ($best !== null) {
                // An override applies: it supersedes the base event entirely.
                $resolved[] = self::mark_override($best['event'], $group);
                continue;
            }

            foreach ($group as $candidate) {
                $resolved[] = $candidate['event'];
            }
        }

        return $resolved;
    }

    /**
     * Record on a winning due-date override whose date it is and the class date it replaced.
     *
     * Only due dates are labelled; an overridden open or close date is shown unmarked.
     *
     * @param object $event The override that won.
     * @param array $candidates Every candidate for the same activity and date type.
     * @return object
     */
    private static function mark_override(object $event, array $candidates): object {
        if (self::categorise_event($event) !== 'due') {
            return $event;
        }

        $classtime = 0;
        foreach ($candidates as $candidate) {
            if ($candidate['priority'] === null && !empty($candidate['event']->timestart)) {
                $classtime = (int)$candidate['event']->timestart;
                break;
            }
        }
        if ($classtime === 0) {
            return $event;
        }

        $event = clone($event);
        $event->datekind = ((int)($event->groupid ?? 0) > 0) ? 'group' : 'extended';
        $event->classtimestart = $classtime;
        return $event;
    }

    /**
     * Replace quiz due-date events with the dates quizaccess_duedate actually holds.
     *
     * The plugin's own tables are read rather than its calendar events, for two reasons.
     * Versions before 2.0 wrote a student's extension as a course-wide event with no
     * priority, so every student saw it. And core's quiz_update_events() rewrites or deletes
     * every calendar event on a quiz - these included - whenever the quiz settings or one of
     * core's own overrides are saved, so the events cannot be trusted to exist.
     *
     * Resolution matches quizaccess_duedate\override_manager::get_effective_duedate(): the
     * student's own extension, else the latest date among their groups, else the class date.
     *
     * @param array $events Events already resolved for this user.
     * @param int $courseid
     * @param int $userid
     * @param course_modinfo $modinfo
     * @return array
     */
    private static function apply_quiz_due_dates(
        array $events,
        int $courseid,
        int $userid,
        course_modinfo $modinfo
    ): array {
        global $DB;

        $quizzes = $modinfo->get_instances_of('quiz');
        if (empty($quizzes) || !self::duedate_plugin_installed()) {
            return $events;
        }

        try {
            [$insql, $params] = $DB->get_in_or_equal(array_keys($quizzes), SQL_PARAMS_NAMED, 'quiz');
            $instances = $DB->get_records_select(
                'quizaccess_duedate_instances',
                "quizid $insql AND duedate > 0",
                $params,
                '',
                'quizid, duedate'
            );

            $overrides = [];
            if (!empty($instances) && $userid > 0) {
                [$insql, $params] = $DB->get_in_or_equal(array_keys($instances), SQL_PARAMS_NAMED, 'oquiz');
                $who = 'userid = :userid';
                $params['userid'] = $userid;

                $groupids = access_filter::user_group_ids($courseid, $userid);
                if (!empty($groupids)) {
                    [$groupsql, $groupparams] = $DB->get_in_or_equal($groupids, SQL_PARAMS_NAMED, 'ogroup');
                    $who = "($who OR groupid $groupsql)";
                    $params += $groupparams;
                }

                $overrides = $DB->get_records_select(
                    'quizaccess_duedate_overrides',
                    "quizid $insql AND $who",
                    $params,
                    '',
                    'id, quizid, userid, groupid, duedate'
                );
            }
        } catch (\Throwable $t) {
            self::rethrow_in_tests($t);
            return $events;
        }

        $kept = [];
        foreach ($events as $event) {
            $isquizdue = ((string)($event->modulename ?? '') === 'quiz')
                && isset($quizzes[(int)($event->instance ?? 0)])
                && (strtolower((string)($event->eventtype ?? '')) === 'due');
            if (!$isquizdue) {
                $kept[] = $event;
            }
        }

        foreach ($instances as $quizid => $instance) {
            $classtime = (int)$instance->duedate;
            $usertime = 0;
            $grouptime = 0;
            foreach ($overrides as $override) {
                if ((int)$override->quizid !== (int)$quizid) {
                    continue;
                }
                if (!empty($override->userid)) {
                    $usertime = (int)$override->duedate;
                } else {
                    $grouptime = max($grouptime, (int)$override->duedate);
                }
            }

            $event = (object)[
                'name' => $quizzes[$quizid]->name,
                'courseid' => $courseid,
                'groupid' => 0,
                'userid' => 0,
                'modulename' => 'quiz',
                'instance' => (int)$quizid,
                'eventtype' => 'due',
                'timestart' => $classtime,
                'visible' => 1,
                'priority' => null,
            ];

            if ($usertime > 0) {
                $event->timestart = $usertime;
                $event->datekind = 'extended';
                $event->classtimestart = $classtime;
            } else if ($grouptime > 0) {
                $event->timestart = $grouptime;
                $event->datekind = 'group';
                $event->classtimestart = $classtime;
            }

            $kept[] = $event;
        }

        return $kept;
    }

    /**
     * Whether quizaccess_duedate is installed at a version that has its overrides table.
     *
     * @return bool
     */
    private static function duedate_plugin_installed(): bool {
        global $DB;

        if (self::$duedateinstalled === null) {
            try {
                $dbman = $DB->get_manager();
                self::$duedateinstalled = $dbman->table_exists('quizaccess_duedate_instances')
                    && $dbman->table_exists('quizaccess_duedate_overrides');
            } catch (\Throwable $t) {
                self::rethrow_in_tests($t);
                self::$duedateinstalled = false;
            }
        }

        return self::$duedateinstalled;
    }

    /**
     * Turn a raw event into a schedule row.
     *
     * @param object $event
     * @param array $options
     * @param course_modinfo $modinfo
     * @return array|null
     */
    private static function transform_event(object $event, array $options, course_modinfo $modinfo): ?array {
        if (isset($event->visible) && (int)$event->visible === 0) {
            return null;
        }

        $category = self::categorise_event($event);
        if ($category === 'grading') {
            return null;
        }
        if ($category === 'quizclose') {
            if (!$options['showclosedates']) {
                return null;
            }
            $category = 'close';
        }
        if ($category === 'open' && !$options['showopendates']) {
            return null;
        }
        if ($category === 'due' && !$options['showduedates']) {
            return null;
        }
        if ($category === 'close' && !$options['showclosedates']) {
            return null;
        }
        if ($category === 'timeline' && !$options['showtimeline']) {
            return null;
        }

        $timestamp = self::resolve_event_timestamp($event, $category);
        if ($timestamp === null) {
            return null;
        }

        // A user override carries courseid 0; the course it belongs to comes from modinfo.
        $courseid = (int)$modinfo->get_course_id();

        try {
            $context = context_course::instance($courseid);
        } catch (\Throwable $t) {
            self::rethrow_in_tests($t);
            $context = context_course::instance(SITEID);
        }

        $modulename = (string)($event->modulename ?? '');
        $instance = (int)($event->instance ?? 0);
        $cmid = 0;
        $displayname = (string)($event->name ?? '');

        if ($modulename !== '' && $instance > 0) {
            $instances = $modinfo->get_instances_of($modulename);
            if (isset($instances[$instance])) {
                // Read the name from modinfo rather than querying the module's own table per
                // event, which was a table_exists() plus a get_record() for every row.
                $cm = $instances[$instance];
                $cmid = (int)$cm->id;
                if ($cm->name !== '') {
                    $displayname = $cm->name;
                }
            }
        }

        $name = format_string($displayname, true, [
            'context' => $context,
            'escape' => false,
        ]);

        $lang = $options['lang'] ?? null;
        $tz = $options['tz'] ?? 99;

        // The string manager, not get_string(): get_string()'s fourth argument is $lazyload,
        // so passing the language there silently formatted the feed in the session language.
        $strings = get_string_manager();
        $dateformat = $strings->get_string('strftimedate', 'langconfig', null, $lang);
        $timeformat = $strings->get_string('strftimetime', 'langconfig', null, $lang);
        $datetimeformat = $strings->get_string('strftimedatetimeshort', 'langconfig', null, $lang);

        // A personal or group due date says so, and names the class date it replaces, so a
        // student is not thrown when classmates quote a different deadline.
        $datenote = '';
        $classtime = (int)($event->classtimestart ?? 0);
        if ($category === 'due' && !empty($event->datekind) && $classtime > 0 && $classtime !== $timestamp) {
            $datenote = $strings->get_string(
                'schedule_datenote_' . $event->datekind,
                'mod_syllabus',
                userdate($classtime, $dateformat, $tz),
                $lang
            );
        }

        return [
            'name' => $name,
            'timestamp' => $timestamp,
            'datestring' => userdate($timestamp, $dateformat, $tz),
            'timestring' => userdate($timestamp, $timeformat, $tz),
            'formattedtime' => userdate($timestamp, $datetimeformat, $tz),
            'isfuture' => ($timestamp >= time()),
            'category' => $category,
            'courseid' => $courseid,
            'modulename' => $modulename,
            'instance' => $instance,
            'cmid' => $cmid,
            'eventtype' => strtolower((string)($event->eventtype ?? '')),
            'datenote' => $datenote,
        ];
    }

    /**
     * Map a raw eventtype onto a display category.
     *
     * @param object $event
     * @return string
     */
    private static function categorise_event(object $event): string {
        $type = strtolower((string)($event->eventtype ?? ''));

        if (in_array($type, self::GRADING_EVENT_TYPES, true)) {
            return 'grading';
        }
        if (in_array($type, self::OPEN_EVENT_TYPES, true)) {
            return 'open';
        }
        if (in_array($type, self::DUE_EVENT_TYPES, true)) {
            return 'due';
        }
        if (in_array($type, self::CLOSE_EVENT_TYPES, true)) {
            if (!empty($event->modulename) && $event->modulename === 'quiz') {
                return 'quizclose';
            }
            return 'close';
        }
        if (in_array($type, self::TIMELINE_EVENT_TYPES, true)) {
            return 'timeline';
        }
        if ($type === 'course' || empty($event->modulename)) {
            return 'course';
        }

        return 'course';
    }

    /**
     * Resolve the timestamp a row should display.
     *
     * @param object $event
     * @param string $category
     * @return int|null
     */
    private static function resolve_event_timestamp(object $event, string $category): ?int {
        $modulename = (string)($event->modulename ?? '');
        $timestart = isset($event->timestart) ? (int)$event->timestart : 0;

        // The event's own timestart is authoritative. It is what carries a group or user
        // override date; consulting quizaccess_duedate ahead of it would throw the override
        // away and redisplay the base date.
        if ($timestart > 0) {
            return $timestart;
        }

        if ($modulename === 'quiz' && ($category === 'due' || $category === 'close')) {
            return self::resolve_quiz_due_date($event);
        }

        return null;
    }

    /**
     * Fall back to quiz tables when an event carries no timestart.
     *
     * @param object $event
     * @return int|null
     */
    private static function resolve_quiz_due_date(object $event): ?int {
        global $DB;

        $quizid = isset($event->instance) ? (int)$event->instance : 0;
        if ($quizid <= 0) {
            return null;
        }

        try {
            $duedate = $DB->get_field(
                'quizaccess_duedate_instances',
                'duedate',
                ['quizid' => $quizid],
                IGNORE_MISSING
            );
            if ($duedate) {
                return (int)$duedate;
            }
        } catch (\Throwable $t) {
            // The quizaccess_duedate plugin may not be installed.
            unset($t);
        }

        try {
            $quiz = $DB->get_record('quiz', ['id' => $quizid], 'id,timeclose,timeopen', IGNORE_MISSING);
            if ($quiz && !empty($quiz->timeclose)) {
                return (int)$quiz->timeclose;
            }
            if ($quiz && !empty($quiz->timeopen)) {
                return (int)$quiz->timeopen;
            }
        } catch (\Throwable $t) {
            self::rethrow_in_tests($t);
        }

        return null;
    }

    /**
     * Re-throw swallowed exceptions under PHPUnit, so a broken builder fails loudly instead
     * of returning an empty schedule that every assertion agrees with.
     *
     * @param \Throwable $t
     */
    private static function rethrow_in_tests(\Throwable $t): void {
        if (defined('PHPUNIT_TEST') && PHPUNIT_TEST) {
            throw $t;
        }
    }
}
