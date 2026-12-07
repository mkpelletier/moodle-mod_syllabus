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
 * Prints an instance of mod_syllabus.
 *
 * @package     mod_syllabus
 * @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');

$id = optional_param('id', 0, PARAM_INT); // Course module ID.
$s = optional_param('s', 0, PARAM_INT);   // Syllabus instance ID.

if ($id) {
    $cm = get_coursemodule_from_id('syllabus', $id, 0, false, MUST_EXIST);
    $course = $DB->get_record('course', ['id' => $cm->course], '*', MUST_EXIST);
    $syllabus = $DB->get_record('syllabus', ['id' => $cm->instance], '*', MUST_EXIST);
} else if ($s) {
    $syllabus = $DB->get_record('syllabus', ['id' => $s], '*', MUST_EXIST);
    $course = $DB->get_record('course', ['id' => $syllabus->course], '*', MUST_EXIST);
    $cm = get_coursemodule_from_instance('syllabus', $syllabus->id, $course->id, false, MUST_EXIST);
} else {
    throw new \moodle_exception('errornosyllabus', 'syllabus');
}

require_login($course, true, $cm);

$context = context_module::instance($cm->id);
require_capability('mod/syllabus:view', $context);

// Trigger course module viewed event.
$event = \mod_syllabus\event\course_module_viewed::create([
    'objectid' => $syllabus->id,
    'context' => $context,
]);
$event->add_record_snapshot('course', $course);
$event->add_record_snapshot('syllabus', $syllabus);
$event->trigger();

// Completion.
$completion = new completion_info($course);
$completion->set_module_viewed($cm);

// Set up the page.
$PAGE->set_url('/mod/syllabus/view.php', ['id' => $cm->id]);
$PAGE->set_title(format_string($syllabus->name));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_context($context);
$PAGE->set_activity_record($syllabus);

// Render the page.
$output = $PAGE->get_renderer('mod_syllabus');
$viewpage = new \mod_syllabus\output\view_page($syllabus, $cm, $course, $context);

// Editors can link outcomes and assessments directly in the alignment matrix.
if (has_capability('mod/syllabus:edit', $context)) {
    $PAGE->requires->js_call_amd('mod_syllabus/alignment_matrix', 'init', [$cm->id]);
}

echo $output->header();
echo $output->render($viewpage);
echo $output->footer();
