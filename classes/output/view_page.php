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
 * View page renderable for mod_syllabus.
 *
 * @package     mod_syllabus
 * @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_syllabus\output;

use renderable;
use renderer_base;
use templatable;
use stdClass;

/**
 * View page renderable class.
 */
class view_page implements renderable, templatable {
    /** @var stdClass The syllabus record. */
    protected stdClass $syllabus;

    /** @var stdClass The course module record. */
    protected stdClass $cm;

    /** @var stdClass The course record. */
    protected stdClass $course;

    /** @var \context_module The module context. */
    protected \context_module $context;

    /**
     * Constructor.
     *
     * @param stdClass $syllabus The syllabus record.
     * @param stdClass $cm The course module record.
     * @param stdClass $course The course record.
     * @param \context_module $context The module context.
     */
    public function __construct(stdClass $syllabus, stdClass $cm, stdClass $course, \context_module $context) {
        $this->syllabus = $syllabus;
        $this->cm = $cm;
        $this->course = $course;
        $this->context = $context;
    }

    /**
     * Export this data so it can be used as the context for a mustache template.
     *
     * @param renderer_base $output The renderer.
     * @return stdClass Template context.
     */
    public function export_for_template(renderer_base $output): stdClass {
        global $USER, $DB;

        $sections = \mod_syllabus\local\section_manager::get_sections($this->syllabus->id);
        $canedit = has_capability('mod/syllabus:edit', $this->context);

        // Filter to visible sections for non-editors.
        if (!$canedit) {
            $sections = array_filter($sections, function ($section) {
                return (bool) $section->visible;
            });
        }

        $sectionsdata = [];
        $activeset = false;
        foreach ($sections as $section) {
            $sectiondata = new stdClass();
            $sectiondata->id = $section->id;
            $sectiondata->title = format_string($section->title);
            $sectiondata->content = format_text(
                $section->content,
                $section->contentformat,
                ['context' => $this->context, 'noclean' => false]
            );
            $sectiondata->sectiontype = $section->sectiontype;
            $sectiondata->visible = (bool) $section->visible;
            // Only set the first visible section as active.
            $sectiondata->active = (!$activeset && $sectiondata->visible);
            if ($sectiondata->active) {
                $activeset = true;
            }
            $sectiondata->isoutcomes = ($section->sectiontype === 'outcomes');
            $sectiondata->isassessments = ($section->sectiontype === 'assessments');
            $sectiondata->isstudymaterials = ($section->sectiontype === 'studymaterials');
            $sectiondata->isbibliography = ($section->sectiontype === 'bibliography');
            $sectiondata->isteachingteam = ($section->sectiontype === 'teachingteam');
            $sectiondata->isschedule = ($section->sectiontype === 'schedule');

            if ($sectiondata->isschedule) {
                $scheduletheme = $this->syllabus->scheduletheme ?? 'classic';
                $scheduleoptions = [
                    'showduedates' => !empty($this->syllabus->showduedates ?? 1),
                    'showclosedates' => !empty($this->syllabus->showclosedates ?? 0),
                    'showopendates' => !empty($this->syllabus->showopendates ?? 0),
                    'showtimeline' => !empty($this->syllabus->showtimeline ?? 0),
                ];
                $sectiondata->content .= \mod_syllabus\local\schedule_renderer::render_html(
                    $this->course->id,
                    $scheduletheme,
                    $scheduleoptions,
                    (int) $this->cm->id
                );
            }

            if ($sectiondata->isteachingteam) {
                $members = \mod_syllabus\local\teaching_team::get_team_members(
                    $this->course->id,
                    $this->context
                );
                $sectiondata->teachingteam = $members;
                $sectiondata->hasteachingteam = !empty($members);
            }

            // Append structured content for specific section types.
            if ($sectiondata->isstudymaterials) {
                $sectiondata->content .= \mod_syllabus\local\material_manager::render_html($section->id);
            }
            if ($sectiondata->isbibliography) {
                $citationstyle = $this->syllabus->citationstyle ?? 'apa';
                $sectiondata->content .= \mod_syllabus\local\bibliography_manager::render_html(
                    $section->id,
                    $citationstyle
                );
            }
            if ($sectiondata->isoutcomes) {
                $sectiondata->content .= \mod_syllabus\local\alignment_manager::render_html($this->syllabus->id);
            }

            // CoI badges.
            if (!empty($this->syllabus->enablecoi)) {
                $coitags = \mod_syllabus\local\coi_manager::get_section_tags($section->id);
                $sectiondata->coibadges = \mod_syllabus\local\coi_manager::get_badge_data($coitags);
                $sectiondata->hascoibadges = !empty($sectiondata->coibadges);
            }

            $sectionsdata[] = $sectiondata;
        }

        // Check acknowledgement status.
        $acknowledged = $DB->record_exists('syllabus_acknowledgements', [
            'syllabusid' => $this->syllabus->id,
            'userid' => $USER->id,
        ]);

        $data = new stdClass();
        $data->syllabusid = $this->syllabus->id;
        $data->cmid = $this->cm->id;
        $data->name = format_string($this->syllabus->name);
        $data->displaystyle = $this->syllabus->displaystyle;
        $data->tabstyle = $this->syllabus->tabstyle;
        $data->completionacknowledge = (bool) $this->syllabus->completionacknowledge;
        $data->acknowledged = $acknowledged;
        $data->canedit = $canedit;
        $data->canviewhistory = has_capability('mod/syllabus:viewhistory', $this->context);
        $data->editurl = (new \moodle_url('/mod/syllabus/edit.php', ['cmid' => $this->cm->id]))->out(false);
        $data->historyurl = (new \moodle_url('/mod/syllabus/history.php', ['cmid' => $this->cm->id]))->out(false);
        $data->sections = array_values($sectionsdata);
        $data->hassections = !empty($sectionsdata);
        $data->lastmodified = userdate($this->syllabus->timemodified);

        // Display style booleans for template logic.
        $data->isstandardstyle = ($this->syllabus->displaystyle === 'standard');
        $data->ismodalstyle = ($this->syllabus->displaystyle === 'modal');
        $data->isinlinestyle = ($this->syllabus->displaystyle === 'inline');
        $data->isaccordionstyle = ($this->syllabus->displaystyle === 'accordion');
        $data->iscardsstyle = ($this->syllabus->displaystyle === 'cards');
        // Sidebar style falls back to standard tab view when accessed directly.
        $data->issidebarstyle = ($this->syllabus->displaystyle === 'sidebar');
        if ($data->issidebarstyle) {
            $data->isstandardstyle = true;
        }

        // Tab style booleans.
        $data->istabs = ($this->syllabus->tabstyle === 'tabs');
        $data->ispills = ($this->syllabus->tabstyle === 'pills');

        // Bloom's taxonomy data for outcomes sections.
        $data->bloomlevels = self::get_bloom_levels();

        // Session key for AJAX actions.
        $data->sesskey = sesskey();

        return $data;
    }

    /**
     * Get Bloom's taxonomy levels and their verbs.
     *
     * @return array
     */
    private static function get_bloom_levels(): array {
        $levels = ['remember', 'understand', 'apply', 'analyse', 'evaluate', 'create'];
        $data = [];

        foreach ($levels as $level) {
            $item = new stdClass();
            $item->level = $level;
            $item->name = get_string('bloom_' . $level, 'syllabus');
            $item->verbs = get_string('bloom_' . $level . '_verbs', 'syllabus');
            $data[] = $item;
        }

        return $data;
    }
}
