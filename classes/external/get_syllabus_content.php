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
 * External function to get syllabus content for modal display.
 *
 * @package     mod_syllabus
 * @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_syllabus\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_multiple_structure;
use core_external\external_value;

/**
 * External function to retrieve syllabus sections for AJAX/modal rendering.
 */
class get_syllabus_content extends external_api {
    /**
     * Define the parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'cmid' => new external_value(PARAM_INT, 'The course module ID'),
        ]);
    }

    /**
     * Get the syllabus content.
     *
     * @param int $cmid The course module ID.
     * @return array
     */
    public static function execute(int $cmid): array {
        global $DB, $USER, $PAGE;

        $params = self::validate_parameters(self::execute_parameters(), ['cmid' => $cmid]);

        $cm = get_coursemodule_from_id('syllabus', $params['cmid'], 0, false, MUST_EXIST);
        $context = \context_module::instance($cm->id);
        self::validate_context($context);
        require_capability('mod/syllabus:view', $context);

        $syllabus = $DB->get_record('syllabus', ['id' => $cm->instance], '*', MUST_EXIST);
        $canedit = has_capability('mod/syllabus:edit', $context);

        $sections = \mod_syllabus\local\section_manager::get_sections($syllabus->id);
        if (!$canedit) {
            $sections = array_filter($sections, fn($s) => (bool) $s->visible);
        }

        $sectionsdata = [];
        foreach ($sections as $section) {
            $content = format_text(
                $section->content,
                $section->contentformat,
                ['context' => $context, 'noclean' => false]
            );

            // For teaching team sections, generate content dynamically from enrolments.
            if ($section->sectiontype === 'teachingteam') {
                $members = \mod_syllabus\local\teaching_team::get_team_members($cm->course, $context);
                $content = \mod_syllabus\local\teaching_team::render_html($members);
            }

            // For schedule sections, generate content from course events.
            if ($section->sectiontype === 'schedule') {
                $scheduletheme = $syllabus->scheduletheme ?? 'classic';
                $scheduleoptions = [
                    'showduedates' => !empty($syllabus->showduedates ?? 1),
                    'showclosedates' => !empty($syllabus->showclosedates ?? 0),
                    'showopendates' => !empty($syllabus->showopendates ?? 0),
                    'showtimeline' => !empty($syllabus->showtimeline ?? 0),
                ];
                $content .= \mod_syllabus\local\schedule_renderer::render_html(
                    $cm->course,
                    $scheduletheme,
                    $scheduleoptions,
                    (int) $cm->id
                );
            }

            // Append structured content for specific section types.
            if ($section->sectiontype === 'studymaterials') {
                $content .= \mod_syllabus\local\material_manager::render_html($section->id);
            }
            if ($section->sectiontype === 'bibliography') {
                $citationstyle = $syllabus->citationstyle ?? 'apa';
                $content .= \mod_syllabus\local\bibliography_manager::render_html($section->id, $citationstyle);
            }
            if ($section->sectiontype === 'outcomes') {
                $content .= \mod_syllabus\local\alignment_manager::render_html($syllabus->id);
            }

            $sectionsdata[] = [
                'id' => $section->id,
                'title' => format_string($section->title),
                'content' => $content,
                'sectiontype' => $section->sectiontype,
                'visible' => (bool) $section->visible,
            ];
        }

        $acknowledged = $DB->record_exists('syllabus_acknowledgements', [
            'syllabusid' => $syllabus->id,
            'userid' => $USER->id,
        ]);

        return [
            'syllabusid' => $syllabus->id,
            'name' => format_string($syllabus->name),
            'tabstyle' => $syllabus->tabstyle,
            'completionacknowledge' => (bool) $syllabus->completionacknowledge,
            'acknowledged' => $acknowledged,
            'canedit' => $canedit,
            'editurl' => (new \moodle_url('/mod/syllabus/edit.php', ['cmid' => $cm->id]))->out(false),
            'sections' => $sectionsdata,
        ];
    }

    /**
     * Define the return value.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'syllabusid' => new external_value(PARAM_INT, 'The syllabus instance ID'),
            'name' => new external_value(PARAM_TEXT, 'The syllabus name'),
            'tabstyle' => new external_value(PARAM_TEXT, 'Tab style: tabs or pills'),
            'completionacknowledge' => new external_value(PARAM_BOOL, 'Whether acknowledgement is required'),
            'acknowledged' => new external_value(PARAM_BOOL, 'Whether the user has acknowledged'),
            'canedit' => new external_value(PARAM_BOOL, 'Whether the user can edit'),
            'editurl' => new external_value(PARAM_URL, 'URL to the section editor'),
            'sections' => new external_multiple_structure(
                new external_single_structure([
                    'id' => new external_value(PARAM_INT, 'Section ID'),
                    'title' => new external_value(PARAM_TEXT, 'Section title'),
                    'content' => new external_value(PARAM_RAW, 'Section content HTML'),
                    'sectiontype' => new external_value(PARAM_TEXT, 'Section type'),
                    'visible' => new external_value(PARAM_BOOL, 'Whether the section is visible'),
                ])
            ),
        ]);
    }
}
