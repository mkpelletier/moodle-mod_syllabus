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
 * Revision history page for mod_syllabus.
 *
 * @package     mod_syllabus
 * @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');

$cmid = required_param('cmid', PARAM_INT);
$sectionid = optional_param('sectionid', 0, PARAM_INT);
$page = optional_param('page', 0, PARAM_INT);

$cm = get_coursemodule_from_id('syllabus', $cmid, 0, false, MUST_EXIST);
$course = $DB->get_record('course', ['id' => $cm->course], '*', MUST_EXIST);
$syllabus = $DB->get_record('syllabus', ['id' => $cm->instance], '*', MUST_EXIST);

require_login($course, true, $cm);

$context = context_module::instance($cm->id);
require_capability('mod/syllabus:viewhistory', $context);

$PAGE->set_url('/mod/syllabus/history.php', ['cmid' => $cmid]);
$PAGE->set_title(format_string($syllabus->name) . ' - ' . get_string('revisionhistory', 'syllabus'));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_context($context);

$output = $PAGE->get_renderer('mod_syllabus');
$historypage = new \mod_syllabus\output\revision_history_page(
    $syllabus,
    $cm,
    $context,
    $sectionid ?: null,
    $page
);

echo $output->header();
echo $output->heading(get_string('revisionhistory', 'syllabus'));
echo $output->render($historypage);
echo $output->footer();
