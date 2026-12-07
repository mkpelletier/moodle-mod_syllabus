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
 * Generates iCalendar (ICS) format from course schedule events.
 *
 * @package     mod_syllabus
 * @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_syllabus\local;

/**
 * ICS Calendar builder for Course Schedule events.
 *
 * Generates RFC 5545 compliant iCalendar format from schedule data.
 *
 * Text in the generated calendar is deliberately fixed English rather than translated. The
 * SUMMARY is what a calendar client shows as the entry title, and a title that changes when
 * the site language changes would make every subscribed entry look like a new event.
 */
class ics_builder {
    /** @var string Suffix for a merged placeholder covering several unassigned options. */
    private const PLACEHOLDER_SUFFIX = ' (topic to be assigned)';

    /** @var string Course shortname */
    private string $courseshortname;

    /** @var string Course ID */
    private string $courseid;

    /** @var string Calendar name */
    private string $calendarname;

    /** @var array Schedule events */
    private array $schedule;

    /** @var string Site WWW root URL */
    private string $wwwroot;

    /**
     * Constructor.
     *
     * @param string $courseshortname Short name of the course (e.g., "BIB3129 Romans")
     * @param string $courseid Course ID
     * @param array $schedule Schedule array from schedule_builder
     * @param string $calendarname Optional name for the calendar
     * @param string $wwwroot Site WWW root URL (e.g., "https://moodle.example.com")
     */
    public function __construct(
        string $courseshortname,
        string $courseid,
        array $schedule,
        string $calendarname = '',
        string $wwwroot = ''
    ) {
        $this->courseshortname = $courseshortname;
        $this->courseid = $courseid;
        $this->schedule = $schedule;
        $this->calendarname = $calendarname ?: $courseshortname . ' Schedule';
        $this->wwwroot = $wwwroot ?: 'http://localhost/moodle';
    }

    /**
     * Generate ICS content as a string.
     *
     * @return string ICS formatted calendar
     */
    public function generate(): string {
        $ics = "BEGIN:VCALENDAR\r\n";
        $ics .= "VERSION:2.0\r\n";
        $ics .= "PRODID:-//South African Theological Seminary//Moodle Syllabus Schedule//EN\r\n";
        $ics .= "CALSCALE:GREGORIAN\r\n";
        $ics .= "METHOD:PUBLISH\r\n";
        $ics .= "X-WR-CALNAME:" . $this->escape_text($this->calendarname) . "\r\n";
        $ics .= "X-WR-TIMEZONE:UTC\r\n";
        $ics .= "BEGIN:VTIMEZONE\r\n";
        $ics .= "TZID:UTC\r\n";
        $ics .= "BEGIN:STANDARD\r\n";
        $ics .= "TZOFFSETFROM:+0000\r\n";
        $ics .= "TZOFFSETTO:+0000\r\n";
        $ics .= "TZNAME:UTC\r\n";
        $ics .= "DTSTART:19700101T000000\r\n";
        $ics .= "END:STANDARD\r\n";
        $ics .= "END:VTIMEZONE\r\n";

        // Add events.
        foreach ($this->collapse_option_sets($this->schedule) as $event) {
            $ics .= $this->build_event($event);
        }

        $ics .= "END:VCALENDAR\r\n";

        return $ics;
    }

    /**
     * Merge each set of not-yet-assigned options into a single placeholder entry.
     *
     * A student who has not been put in a topic group yet sees every option in the web
     * schedule, which is useful there. In a calendar it would be three identical-looking
     * entries on one date, so they collapse to one.
     *
     * @param array $schedule
     * @return array
     */
    private function collapse_option_sets(array $schedule): array {
        $sets = [];
        foreach ($schedule as $index => $row) {
            if (($row['visibility'] ?? '') !== 'pending') {
                continue;
            }
            $key = (string)($row['optionsetkey'] ?? '');
            if ($key === '') {
                continue;
            }
            $sets[$key][] = $index;
        }

        // Only sets with more than one member are worth merging.
        $merge = [];
        foreach ($sets as $key => $indexes) {
            if (count($indexes) > 1) {
                $merge[$key] = $indexes;
            }
        }

        if (empty($merge)) {
            return $schedule;
        }

        $consumed = [];
        foreach ($merge as $indexes) {
            foreach ($indexes as $index) {
                $consumed[$index] = true;
            }
        }

        $result = [];
        $emitted = [];

        foreach ($schedule as $index => $row) {
            if (!isset($consumed[$index])) {
                $result[] = $row;
                continue;
            }

            $key = (string)$row['optionsetkey'];
            if (isset($emitted[$key])) {
                continue;
            }
            $emitted[$key] = true;

            $names = [];
            foreach ($merge[$key] as $memberindex) {
                $names[] = (string)($schedule[$memberindex]['name'] ?? '');
            }

            $placeholder = $row;
            $placeholder['name'] = $this->placeholder_name($names);
            $placeholder['isplaceholder'] = true;
            // No single activity to link to.
            $placeholder['modulename'] = '';
            $placeholder['instance'] = 0;
            $placeholder['cmid'] = 0;

            $result[] = $placeholder;
        }

        return $result;
    }

    /**
     * Derive a readable name for a merged placeholder from the option names.
     *
     * @param array $names
     * @return string
     */
    private function placeholder_name(array $names): string {
        $names = array_values(array_filter($names, 'strlen'));
        if (empty($names)) {
            return 'Scheduled activity' . self::PLACEHOLDER_SUFFIX;
        }

        // Longest common prefix, so "Unit 3 Essay A/B/C" becomes "Unit 3 Essay".
        $prefix = $names[0];
        foreach ($names as $name) {
            $length = min(strlen($prefix), strlen($name));
            $i = 0;
            while ($i < $length && $prefix[$i] === $name[$i]) {
                $i++;
            }
            $prefix = substr($prefix, 0, $i);
            if ($prefix === '') {
                break;
            }
        }

        $prefix = trim($prefix, " \t\n\r-–—:_/(");

        if (strlen($prefix) < 4) {
            $prefix = $names[0];
        }

        return $prefix . self::PLACEHOLDER_SUFFIX;
    }

    /**
     * Build a single VEVENT entry.
     *
     * @param array $event Event data from schedule
     * @return string ICS VEVENT block
     */
    private function build_event(array $event): string {
        $timestamp = (int)($event['timestamp'] ?? 0);
        if ($timestamp === 0) {
            return '';
        }

        $name = $event['name'] ?? 'Untitled';
        $category = $event['category'] ?? 'event';

        $uid = $this->build_uid($event, $timestamp, $name) . '@moodle.sats.ac.za';

        // Determine event type label.
        $typestring = $this->get_event_type_string($category);

        // Extract first word of event type (Due, Closing, Opening, Reminder, etc.)
        $typeword = strtoupper(explode(' ', $typestring)[0]);

        // Build title: "{SHORTNAME} - {ACTIVITYNAME} {TYPE}"
        // e.g., "BIB3129 Romans - Module 1 Quiz CLOSING".
        $summary = $this->escape_text(
            $this->courseshortname . ' - ' . $name . ' ' . $typeword
        );

        // Build description with category and timestamp info.
        $description = 'Type: ' . $typestring . "\n";
        $description .= 'Course: ' . $this->courseshortname . "\n";
        $shorttime = $event['formattedtime']
            ?? userdate($timestamp, get_string('strftimedatetimeshort', 'langconfig'));
        $description .= 'Time: ' . $shorttime . "\n";
        if (!empty($event['datenote'])) {
            $description .= $event['datenote'] . "\n";
        }

        // Add activity link if available.
        if (!empty($event['cmid'])) {
            $activityurl = $this->build_activity_url((int)$event['cmid'], (string)($event['modulename'] ?? ''));
            if (!empty($activityurl)) {
                $description .= 'Activity: ' . $activityurl;
            }
        }

        $description = $this->escape_text($description);

        // DTSTART/DTEND are absolute UTC (the trailing Z). A TZID parameter must not be
        // combined with a UTC value - RFC 5545 section 3.3.5 makes them mutually exclusive.
        $dtstart = $this->timestamp_to_ics($timestamp);

        // Event lasts 1 hour by default.
        $dtend = $this->timestamp_to_ics($timestamp + 3600);
        $now = $this->timestamp_to_ics(time());

        $lines = [
            'BEGIN:VEVENT',
            'UID:' . $uid,
            'DTSTAMP:' . $now,
            'DTSTART:' . $dtstart,
            'DTEND:' . $dtend,
            'SEQUENCE:0',
            'SUMMARY:' . $summary,
            'DESCRIPTION:' . $description,
            'CATEGORIES:' . $this->escape_text($category),
            'STATUS:CONFIRMED',
            'CREATED:' . $now,
            'LAST-MODIFIED:' . $now,
            'X-MOODLE-COURSE:' . $this->courseid,
            'X-MOODLE-EVENTTYPE:' . $this->escape_text($category),
        ];

        if (!empty($event['optionsetkey'])) {
            $lines[] = 'X-MOODLE-OPTIONSET:' . $this->escape_text((string)$event['optionsetkey']);
        }

        // Add alarm/reminder for future events.
        if (!empty($event['isfuture'])) {
            $lines[] = 'BEGIN:VALARM';
            $lines[] = 'ACTION:DISPLAY';
            $lines[] = 'TRIGGER:-PT24H'; // 24 hours before
            $lines[] = 'DESCRIPTION:Reminder';
            $lines[] = 'END:VALARM';
        }

        $lines[] = 'END:VEVENT';

        $vevent = '';
        foreach ($lines as $line) {
            $vevent .= $this->fold_line($line);
        }

        return $vevent;
    }

    /**
     * Build a stable, unique UID for a calendar entry.
     *
     * Stability matters because subscribed clients treat a changed UID as a different event.
     * Uniqueness matters just as much: RFC 5545 requires UIDs to be unique within a calendar,
     * and both Google Calendar and Outlook silently discard a duplicate.
     *
     * A merged placeholder is keyed on its option set; a real activity is keyed on its course
     * module and event type, so a student in two groups of one set still gets two entries.
     *
     * @param array $event
     * @param int $timestamp
     * @param string $name
     * @return string
     */
    private function build_uid(array $event, int $timestamp, string $name): string {
        if (!empty($event['isplaceholder']) && !empty($event['optionsetkey'])) {
            return sha1('optionset|' . $event['optionsetkey']);
        }

        if (!empty($event['cmid'])) {
            return sha1('cm|' . (int)$event['cmid'] . '|' . (string)($event['eventtype'] ?? ''));
        }

        // Site and course events have no course module.
        return sha1('event|' . $this->courseid . '|' . $timestamp . '|' . $name);
    }

    /**
     * Fold a content line to 75 octets, as required by RFC 5545 section 3.1.
     *
     * @param string $line
     * @return string
     */
    private function fold_line(string $line): string {
        if (strlen($line) <= 75) {
            return $line . "\r\n";
        }

        $folded = substr($line, 0, 75);
        $rest = substr($line, 75);

        foreach (str_split($rest, 74) as $chunk) {
            $folded .= "\r\n " . $chunk;
        }

        return $folded . "\r\n";
    }

    /**
     * Convert Unix timestamp to ICS datetime format.
     *
     * @param int $timestamp Unix timestamp
     * @return string ICS formatted datetime (YYYYMMDDTHHMMSS)
     */
    private function timestamp_to_ics(int $timestamp): string {
        return gmdate('Ymd\THis\Z', $timestamp);
    }

    /**
     * Escape text for ICS format.
     *
     * @param string $text Text to escape
     * @return string Escaped text
     */
    private function escape_text(string $text): string {
        $text = str_replace('\\', '\\\\', $text);
        $text = str_replace(',', '\\,', $text);
        $text = str_replace(';', '\\;', $text);
        $text = str_replace("\r\n", '\\n', $text);
        $text = str_replace("\n", '\\n', $text);
        $text = str_replace("\r", '\\n', $text);
        return $text;
    }

    /**
     * Get human-readable string for event type/category.
     *
     * @param string $category Event category
     * @return string Type label
     */
    private function get_event_type_string(string $category): string {
        $strings = [
            'due'      => 'Due Date',
            'close'    => 'Closing Date',
            'open'     => 'Opening Date',
            'timeline' => 'Reminder',
            'course'   => 'Course Event',
            'grading'  => 'Grading Due',
        ];
        return $strings[$category] ?? 'Event';
    }

    /**
     * Build a URL to the course module/activity.
     *
     * The cmid comes from the schedule row, which reads it from modinfo. Resolving it here
     * with get_coursemodule_from_instance() would be one database query per calendar entry.
     *
     * @param int $cmid Course module ID
     * @param string $modulename Module name (e.g., 'quiz', 'assign')
     * @return string URL or empty string if unable to build URL
     */
    private function build_activity_url(int $cmid, string $modulename): string {
        if ($cmid <= 0 || $modulename === '') {
            return '';
        }

        $safename = preg_replace('/[^a-z0-9]/i', '', $modulename);
        if ($safename === '') {
            return '';
        }

        // Every activity module exposes /mod/<name>/view.php?id=<cmid>.
        return $this->wwwroot . '/mod/' . $safename . '/view.php?id=' . $cmid;
    }
}
