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
 * Import syllabus page for mod_syllabus.
 *
 * @package     mod_syllabus
 * @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');

$cmid = required_param('cmid', PARAM_INT);

$cm = get_coursemodule_from_id('syllabus', $cmid, 0, false, MUST_EXIST);
$course = $DB->get_record('course', ['id' => $cm->course], '*', MUST_EXIST);
$syllabus = $DB->get_record('syllabus', ['id' => $cm->instance], '*', MUST_EXIST);

require_login($course, true, $cm);

$context = context_module::instance($cm->id);
require_capability('mod/syllabus:edit', $context);

$PAGE->set_url('/mod/syllabus/import.php', ['cmid' => $cmid]);
$PAGE->set_title(format_string($syllabus->name) . ' - ' . get_string('importsyllabus', 'syllabus'));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_context($context);

// Load the JS for import mode warning toggle.
$PAGE->requires->js_call_amd('mod_syllabus/import_preview', 'init', [$cmid]);

$editurl = new moodle_url('/mod/syllabus/edit.php', ['cmid' => $cmid]);

// Get importable syllabi.
$syllabi = \mod_syllabus\local\import_manager::get_importable_syllabi($USER->id, $syllabus->id);

$importform = new \mod_syllabus\form\import_form(null, [
    'cmid' => $cmid,
    'syllabi' => $syllabi,
]);

if ($importform->is_cancelled()) {
    redirect($editurl);
} else if ($data = $importform->get_data()) {
    // Find the source syllabus CM for context.
    $sourcesyllabus = $DB->get_record('syllabus', ['id' => $data->sourcesyllabusid], '*', MUST_EXIST);
    $sourcecm = get_coursemodule_from_instance('syllabus', $sourcesyllabus->id, 0, false, MUST_EXIST);
    $sourcecontext = context_module::instance($sourcecm->id);

    require_capability('mod/syllabus:view', $sourcecontext);

    \mod_syllabus\local\import_manager::import_sections(
        $data->sourcesyllabusid,
        $syllabus->id,
        $data->importmode,
        $USER->id,
        $sourcecontext,
        $context
    );

    // Update timemodified on the syllabus.
    $DB->set_field('syllabus', 'timemodified', time(), ['id' => $syllabus->id]);

    redirect($editurl, get_string('importsuccess', 'syllabus'), null, \core\output\notification::NOTIFY_SUCCESS);
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('importsyllabus', 'syllabus'));
$importform->display();

echo html_writer::tag(
    'div',
    html_writer::link($editurl, get_string('back'), ['class' => 'btn btn-secondary mt-3'])
);

echo $OUTPUT->footer();
