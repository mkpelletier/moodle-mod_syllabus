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
 * ICS calendar feed for the syllabus schedule section.
 *
 * Serves an ICS download of course schedule dates using the courseschedule
 * plugin's ics_builder class.
 *
 * Usage: /mod/syllabus/feed.php?cmid=<cmid>&format=ics
 *
 * @package     mod_syllabus
 * @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

$cmid = required_param('cmid', PARAM_INT);
$format = optional_param('format', 'ics', PARAM_ALPHA);

$cm = get_coursemodule_from_id('syllabus', $cmid, 0, false, MUST_EXIST);
$course = get_course($cm->course);
$syllabus = $DB->get_record('syllabus', ['id' => $cm->instance], '*', MUST_EXIST);

require_login($course, true, $cm);
$context = context_module::instance($cm->id);
require_capability('mod/syllabus:view', $context);

// Check that courseschedule plugin is available.
if (
    !class_exists(\mod_courseschedule\local\schedule_builder::class)
    || !class_exists(\mod_courseschedule\local\ics_builder::class)
) {
    throw new \moodle_exception('schedule_nocourseschedule', 'syllabus');
}

// Build schedule with syllabus filter options.
$filteroptions = [
    'showduedates' => !empty($syllabus->showduedates ?? 1),
    'showclosedates' => !empty($syllabus->showclosedates ?? 0),
    'showopendates' => !empty($syllabus->showopendates ?? 0),
    'showtimeline' => !empty($syllabus->showtimeline ?? 0),
];

$schedule = \mod_courseschedule\local\schedule_builder::build($course->id, $filteroptions);

$courseshortname = format_string($course->shortname ?: $course->fullname);
$calendarname = format_string($syllabus->name) . ' - ' . $courseshortname;

$icsbuilder = new \mod_courseschedule\local\ics_builder(
    $courseshortname,
    (string) $course->id,
    $schedule,
    $calendarname,
    $CFG->wwwroot
);

$content = $icsbuilder->generate();

$filename = preg_replace('/[^a-z0-9._-]/i', '-', strtolower($courseshortname . '-schedule')) . '.ics';

header('Content-Type: text/calendar; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: private, max-age=3600');
header('Pragma: no-cache');

echo $content;
exit;
