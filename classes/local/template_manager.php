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
 * Section template manager for mod_syllabus.
 *
 * @package     mod_syllabus
 * @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_syllabus\local;

defined('MOODLE_INTERNAL') || die();

/**
 * Manages pre-built section content templates with Bloom's scaffolding.
 */
class template_manager {
    /** @var array Built-in template definitions. */
    private const BUILTIN_TEMPLATES = [
        [
            'key' => 'introduction_standard',
            'sectiontype' => 'introduction',
            'namekey' => 'template_introduction_standard',
            'descriptionkey' => 'template_introduction_standard_desc',
            'contentkey' => 'template_introduction_standard_content',
        ],
        [
            'key' => 'introduction_accreditation',
            'sectiontype' => 'introduction',
            'namekey' => 'template_introduction_accreditation',
            'descriptionkey' => 'template_introduction_accreditation_desc',
            'contentkey' => 'template_introduction_accreditation_content',
        ],
        [
            'key' => 'outcomes_blooms',
            'sectiontype' => 'outcomes',
            'namekey' => 'template_outcomes_blooms',
            'descriptionkey' => 'template_outcomes_blooms_desc',
            'contentkey' => 'template_outcomes_blooms_content',
        ],
        [
            'key' => 'outcomes_simple',
            'sectiontype' => 'outcomes',
            'namekey' => 'template_outcomes_simple',
            'descriptionkey' => 'template_outcomes_simple_desc',
            'contentkey' => 'template_outcomes_simple_content',
        ],
        [
            'key' => 'studymaterials_structured',
            'sectiontype' => 'studymaterials',
            'namekey' => 'template_studymaterials_structured',
            'descriptionkey' => 'template_studymaterials_structured_desc',
            'contentkey' => 'template_studymaterials_structured_content',
        ],
        [
            'key' => 'assessments_table',
            'sectiontype' => 'assessments',
            'namekey' => 'template_assessments_table',
            'descriptionkey' => 'template_assessments_table_desc',
            'contentkey' => 'template_assessments_table_content',
        ],
        [
            'key' => 'assessments_rubric',
            'sectiontype' => 'assessments',
            'namekey' => 'template_assessments_rubric',
            'descriptionkey' => 'template_assessments_rubric_desc',
            'contentkey' => 'template_assessments_rubric_content',
        ],
        [
            'key' => 'bibliography_apa',
            'sectiontype' => 'bibliography',
            'namekey' => 'template_bibliography_apa',
            'descriptionkey' => 'template_bibliography_apa_desc',
            'contentkey' => 'template_bibliography_apa_content',
        ],
        [
            'key' => 'custom_policies',
            'sectiontype' => 'custom',
            'namekey' => 'template_custom_policies',
            'descriptionkey' => 'template_custom_policies_desc',
            'contentkey' => 'template_custom_policies_content',
        ],
        [
            'key' => 'custom_weeklyplan',
            'sectiontype' => 'custom',
            'namekey' => 'template_custom_weeklyplan',
            'descriptionkey' => 'template_custom_weeklyplan_desc',
            'contentkey' => 'template_custom_weeklyplan_content',
        ],
    ];

    /**
     * Get available templates, optionally filtered by section type.
     *
     * Templates for a specific section type always include 'custom' templates
     * as well, since custom templates can be applied to any section.
     *
     * @param string|null $sectiontype Optional section type filter.
     * @return array Array of template data.
     */
    public static function get_templates(?string $sectiontype = null): array {
        $templates = [];

        foreach (self::BUILTIN_TEMPLATES as $tpl) {
            if ($sectiontype !== null && $tpl['sectiontype'] !== $sectiontype && $tpl['sectiontype'] !== 'custom') {
                continue;
            }

            $templates[] = [
                'key' => $tpl['key'],
                'sectiontype' => $tpl['sectiontype'],
                'name' => get_string($tpl['namekey'], 'syllabus'),
                'description' => get_string($tpl['descriptionkey'], 'syllabus'),
                'content' => get_string($tpl['contentkey'], 'syllabus'),
            ];
        }

        return $templates;
    }

    /**
     * Get a single template by key.
     *
     * @param string $templatekey The template key.
     * @return array|null The template data or null if not found.
     */
    public static function get_template(string $templatekey): ?array {
        foreach (self::BUILTIN_TEMPLATES as $tpl) {
            if ($tpl['key'] === $templatekey) {
                return [
                    'key' => $tpl['key'],
                    'sectiontype' => $tpl['sectiontype'],
                    'name' => get_string($tpl['namekey'], 'syllabus'),
                    'description' => get_string($tpl['descriptionkey'], 'syllabus'),
                    'content' => get_string($tpl['contentkey'], 'syllabus'),
                ];
            }
        }
        return null;
    }

    /**
     * Apply a template to a section, replacing its content.
     *
     * @param int $sectionid The section ID.
     * @param string $templatekey The template key.
     * @param int $userid The user applying the template.
     */
    public static function apply_template(int $sectionid, string $templatekey, int $userid): void {
        global $DB;

        $template = self::get_template($templatekey);
        if (!$template) {
            throw new \moodle_exception('templatenotfound', 'syllabus');
        }

        $section = section_manager::get_section($sectionid);

        $record = new \stdClass();
        $record->id = $sectionid;
        $record->content = $template['content'];
        $record->contentformat = FORMAT_HTML;
        $record->timemodified = time();

        $DB->update_record('syllabus_sections', $record);

        revision_manager::log_change(
            $section->syllabusid,
            $sectionid,
            $userid,
            'template_applied',
            'content',
            $section->content,
            $template['content']
        );
    }
}
