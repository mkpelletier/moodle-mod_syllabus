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
 * Library of interface functions and constants for mod_syllabus.
 *
 * @package     mod_syllabus
 * @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Returns the information on whether the module supports a feature.
 *
 * @param string $feature FEATURE_xx constant for requested feature
 * @return mixed True if module supports feature, false if not, null if doesn't know or string for the module purpose.
 */
function syllabus_supports(string $feature): mixed {
    switch ($feature) {
        case FEATURE_MOD_INTRO:
            return true;
        case FEATURE_SHOW_DESCRIPTION:
            return true;
        case FEATURE_COMPLETION_TRACKS_VIEWS:
            return true;
        case FEATURE_COMPLETION_HAS_RULES:
            return true;
        case FEATURE_BACKUP_MOODLE2:
            return true;
        case FEATURE_MOD_PURPOSE:
            return MOD_PURPOSE_CONTENT;
        case FEATURE_GROUPS:
            return false;
        case FEATURE_GROUPINGS:
            return false;
        default:
            return null;
    }
}

/**
 * Saves a new instance of the syllabus into the database.
 *
 * @param stdClass $data An object from the form.
 * @param mod_syllabus_mod_form $mform The form instance.
 * @return int The id of the newly inserted record.
 */
function syllabus_add_instance(stdClass $data, mod_syllabus_mod_form $mform = null): int {
    global $DB;

    $data->timecreated = time();
    $data->timemodified = $data->timecreated;

    // Schedule filter settings start from the site defaults; they are edited on the schedule
    // section. The feed secret is never shown to anyone.
    if (!isset($data->groupaware)) {
        $data->groupaware = \mod_syllabus\local\schedule_renderer::default_groupaware();
    }
    if (!isset($data->showpending)) {
        $data->showpending = \mod_syllabus\local\schedule_renderer::default_showpending();
    }
    $data->feedsecret = \mod_syllabus\local\schedule_feed::generate_secret();
    $data->feedtokenversion = 1;

    $data->id = $DB->insert_record('syllabus', $data);

    // Create default sections.
    \mod_syllabus\local\section_manager::create_default_sections($data->id);

    return $data->id;
}

/**
 * Updates an instance of the syllabus in the database.
 *
 * @param stdClass $data An object from the form.
 * @param mod_syllabus_mod_form $mform The form instance.
 * @return bool True if successful.
 */
function syllabus_update_instance(stdClass $data, mod_syllabus_mod_form $mform = null): bool {
    global $DB;

    $data->timemodified = time();
    $data->id = $data->instance;

    return $DB->update_record('syllabus', $data);
}

/**
 * Removes an instance of the syllabus from the database.
 *
 * @param int $id Id of the module instance.
 * @return bool True if successful.
 */
function syllabus_delete_instance(int $id): bool {
    global $DB;

    if (!$DB->record_exists('syllabus', ['id' => $id])) {
        return false;
    }

    // Delete structured data tables first (foreign key dependencies).
    $DB->delete_records('syllabus_alignment', ['syllabusid' => $id]);
    $DB->delete_records('syllabus_outcome_items', ['syllabusid' => $id]);
    $DB->delete_records('syllabus_assessment_items', ['syllabusid' => $id]);
    $DB->delete_records('syllabus_material_items', ['syllabusid' => $id]);
    $DB->delete_records('syllabus_coi_tags', ['syllabusid' => $id]);
    $DB->delete_records('syllabus_bib_entries', ['syllabusid' => $id]);

    // Delete core tables.
    $DB->delete_records('syllabus_sections', ['syllabusid' => $id]);
    $DB->delete_records('syllabus_acknowledgements', ['syllabusid' => $id]);
    $DB->delete_records('syllabus_revisions', ['syllabusid' => $id]);
    $DB->delete_records('syllabus', ['id' => $id]);

    return true;
}

/**
 * Obtains the automatic completion state for this syllabus.
 *
 * @param stdClass $course Course record.
 * @param cm_info|stdClass $cm Course module record.
 * @param int $userid User ID.
 * @param bool $type Type of comparison.
 * @return bool True if the user has acknowledged the syllabus.
 */
function syllabus_get_completion_state(stdClass $course, $cm, int $userid, bool $type): bool {
    global $DB;

    $syllabus = $DB->get_record('syllabus', ['id' => $cm->instance], '*', MUST_EXIST);

    if (!$syllabus->completionacknowledge) {
        return $type;
    }

    $acknowledged = $DB->record_exists('syllabus_acknowledgements', [
        'syllabusid' => $syllabus->id,
        'userid' => $userid,
    ]);

    return $acknowledged ? $type : false;
}

/**
 * Add a get_coursemodule_info function to add extra information to the course module.
 *
 * @param stdClass $coursemodule The course module record.
 * @return cached_cm_info An object with extra information for the course module.
 */
function syllabus_get_coursemodule_info(stdClass $coursemodule): cached_cm_info {
    global $DB;

    $syllabus = $DB->get_record(
        'syllabus',
        ['id' => $coursemodule->instance],
        'id, name, intro, introformat, displaystyle, completionacknowledge'
    );

    if (!$syllabus) {
        return new cached_cm_info();
    }

    $info = new cached_cm_info();
    $info->name = $syllabus->name;

    if ($coursemodule->showdescription) {
        $info->content = format_module_intro('syllabus', $syllabus, $coursemodule->id, false);
    }

    // Set custom completion rules so Moodle knows which rules are active.
    $info->customdata['customcompletionrules']['completionacknowledge'] = $syllabus->completionacknowledge;

    return $info;
}

/**
 * Dynamically modify the course module info for display on the course page.
 *
 * For modal display style, this intercepts the normal link and launches a modal instead.
 *
 * @param cm_info $cm The course module info object.
 */
function syllabus_cm_info_dynamic(cm_info $cm): void {
    global $DB, $PAGE;

    $syllabus = $DB->get_record('syllabus', ['id' => $cm->instance], 'id, displaystyle');
    if (!$syllabus) {
        return;
    }

    if ($syllabus->displaystyle === 'modal') {
        // Override the URL to prevent navigation — the JS will handle the click.
        $cm->set_on_click('return false;');

        // Load the course-page modal launcher JS.
        $PAGE->requires->js_call_amd('mod_syllabus/course_modal', 'init', [
            $cm->id,
            $syllabus->id,
        ]);
    }

    if ($syllabus->displaystyle === 'inline') {
        // Load the inline renderer JS that embeds content directly in the course section.
        $PAGE->requires->js_call_amd('mod_syllabus/course_inline', 'init', [
            $cm->id,
            $syllabus->id,
        ]);
    }

    if ($syllabus->displaystyle === 'sidebar') {
        // Override the URL to prevent navigation — the floating sidebar handles display.
        $cm->set_on_click('return false;');
    }
}

/**
 * Extend the course navigation to inject the floating sidebar JS on every course page.
 *
 * When a syllabus instance uses the 'sidebar' display style, this callback ensures
 * the floating tab and panel are available on all pages within the course.
 *
 * @param navigation_node $navigation The course navigation node.
 * @param stdClass $course The course record.
 * @param context_course $context The course context.
 */
function syllabus_extend_navigation_course(navigation_node $navigation, stdClass $course, context_course $context): void {
    global $DB, $PAGE;

    // Find all syllabus instances in this course that use the sidebar display style.
    $sql = "SELECT s.id, s.name, cm.id AS cmid
              FROM {syllabus} s
              JOIN {course_modules} cm ON cm.instance = s.id
              JOIN {modules} m ON m.id = cm.module AND m.name = 'syllabus'
             WHERE s.course = :courseid
               AND s.displaystyle = 'sidebar'
               AND cm.deletioninprogress = 0";
    $sidebars = $DB->get_records_sql($sql, ['courseid' => $course->id]);

    foreach ($sidebars as $sidebar) {
        $modcontext = \context_module::instance($sidebar->cmid, IGNORE_MISSING);
        if (!$modcontext || !has_capability('mod/syllabus:view', $modcontext)) {
            continue;
        }

        // Inject the floating sidebar JS — only one per course is needed.
        $PAGE->requires->js_call_amd('mod_syllabus/floating_sidebar', 'init', [
            $sidebar->cmid,
            $sidebar->id,
            format_string($sidebar->name),
        ]);
        break; // Only inject for the first sidebar-style syllabus.
    }
}

/**
 * File serving callback for mod_syllabus.
 *
 * @param stdClass $course The course object.
 * @param stdClass $cm The course module object.
 * @param context $context The context.
 * @param string $filearea The name of the file area.
 * @param array $args Extra arguments.
 * @param bool $forcedownload Whether or not force download.
 * @param array $options Additional options affecting the file serving.
 * @return bool True if the file was served, false otherwise.
 */
function syllabus_pluginfile(
    $course,
    $cm,
    $context,
    string $filearea,
    array $args,
    bool $forcedownload,
    array $options = []
): bool {
    require_login($course, true, $cm);

    if ($context->contextlevel != CONTEXT_MODULE) {
        return false;
    }

    $validareas = ['intro', 'sectioncontent'];
    if (!in_array($filearea, $validareas)) {
        return false;
    }

    $itemid = array_shift($args);
    $filename = array_pop($args);
    $filepath = $args ? '/' . implode('/', $args) . '/' : '/';

    $fs = get_file_storage();
    $file = $fs->get_file($context->id, 'mod_syllabus', $filearea, $itemid, $filepath, $filename);

    if (!$file) {
        return false;
    }

    send_stored_file($file, null, 0, $forcedownload, $options);
    return true;
}
