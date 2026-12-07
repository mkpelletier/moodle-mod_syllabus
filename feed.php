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
 * Two ways in:
 *  - /mod/syllabus/feed.php?cmid=<cmid>&format=ics
 *        A one-off download for the logged-in user.
 *  - /mod/syllabus/feed.php?cmid=<cmid>&userid=<id>&authtoken=<token>&format=ics
 *        A personal subscription URL for calendar applications, which cannot log in. The
 *        token proves the URL was issued to that user; see \mod_syllabus\local\schedule_feed.
 *
 * Either way the schedule is built for that one user, filtered by their groups.
 *
 * @package     mod_syllabus
 * @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// Calendar applications poll this without a session; do not start one for them.
if (!empty($_GET['authtoken'])) {
    define('NO_MOODLE_COOKIES', true);
}

require_once(__DIR__ . '/../../config.php');

use mod_syllabus\local\ics_builder;
use mod_syllabus\local\schedule_builder;
use mod_syllabus\local\schedule_feed;
use mod_syllabus\local\schedule_renderer;

$cmid = required_param('cmid', PARAM_INT);
$feeduserid = optional_param('userid', 0, PARAM_INT);
$authtoken = optional_param('authtoken', '', PARAM_ALPHANUM);

if ($feeduserid > 0 || $authtoken !== '') {
    // Personal subscription URL. Every failure answers the same 404, so the feed does not
    // reveal which part of a guessed URL was wrong.
    try {
        $cm = get_coursemodule_from_id('syllabus', $cmid, 0, false, MUST_EXIST);
        $course = get_course($cm->course);
        $syllabus = $DB->get_record('syllabus', ['id' => $cm->instance], '*', MUST_EXIST);
        $context = context_module::instance($cm->id);

        if (!schedule_feed::verify($feeduserid, $authtoken, $syllabus)) {
            throw new moodle_exception('invalidtoken', 'error');
        }

        // Core_user::get_user() has no deleted = 0 filter, so MUST_EXIST alone would return
        // a deleted account.
        $targetuser = core_user::get_user($feeduserid, '*', MUST_EXIST);
        if (
            !empty($targetuser->deleted) || !empty($targetuser->suspended)
                || empty($targetuser->confirmed) || isguestuser($targetuser)
        ) {
            throw new moodle_exception('invalidtoken', 'error');
        }

        // The user must still be an active participant who can open this syllabus. The final
        // argument of is_enrolled() is $onlyactive: without it, suspended and expired
        // enrolments still count.
        $modinfo = get_fast_modinfo($course, (int) $targetuser->id);
        if (
            !is_enrolled($context, $targetuser, '', true)
                || !has_capability('mod/syllabus:view', $context, $targetuser)
                || !$modinfo->get_cm($cm->id)->uservisible
        ) {
            throw new moodle_exception('invalidtoken', 'error');
        }

        // Dates and strings in the subscriber's own timezone and language. Set through the
        // builder options, not $USER: there is no session here to borrow them from.
        $options = schedule_renderer::options_for($syllabus);
        $options['tz'] = core_date::get_user_timezone($targetuser);
        $options['lang'] = !empty($targetuser->lang) ? $targetuser->lang : null;

        $schedule = schedule_builder::build($course->id, $options, $modinfo, (int) $targetuser->id);
    } catch (Throwable $t) {
        header('HTTP/1.1 404 Not Found');
        echo 'Calendar feed not found or access denied.';
        exit;
    }
} else {
    $cm = get_coursemodule_from_id('syllabus', $cmid, 0, false, MUST_EXIST);
    $course = get_course($cm->course);
    $syllabus = $DB->get_record('syllabus', ['id' => $cm->instance], '*', MUST_EXIST);

    require_login($course, true, $cm);
    $context = context_module::instance($cm->id);
    require_capability('mod/syllabus:view', $context);

    $schedule = schedule_builder::build($course->id, schedule_renderer::options_for($syllabus));
}

$courseshortname = format_string($course->shortname ?: $course->fullname, true, ['context' => $context]);
$calendarname = format_string($syllabus->name, true, ['context' => $context]) . ' - ' . $courseshortname;

$icsbuilder = new ics_builder(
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
