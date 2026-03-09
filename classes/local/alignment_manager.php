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
 * Outcome-assessment alignment manager for mod_syllabus.
 *
 * @package     mod_syllabus
 * @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_syllabus\local;

defined('MOODLE_INTERNAL') || die();

/**
 * Manages outcome items, assessment items, and alignment mappings.
 */
class alignment_manager {
    /**
     * Get all outcome items for a syllabus.
     *
     * @param int $syllabusid The syllabus ID.
     * @return array Array of outcome item records.
     */
    public static function get_outcomes(int $syllabusid): array {
        global $DB;
        return $DB->get_records('syllabus_outcome_items', ['syllabusid' => $syllabusid], 'sortorder ASC');
    }

    /**
     * Get outcome items for a specific section.
     *
     * @param int $sectionid The section ID.
     * @return array Array of outcome item records.
     */
    public static function get_section_outcomes(int $sectionid): array {
        global $DB;
        return $DB->get_records('syllabus_outcome_items', ['sectionid' => $sectionid], 'sortorder ASC');
    }

    /**
     * Get all assessment items for a syllabus.
     *
     * @param int $syllabusid The syllabus ID.
     * @return array Array of assessment item records.
     */
    public static function get_assessments(int $syllabusid): array {
        global $DB;
        return $DB->get_records('syllabus_assessment_items', ['syllabusid' => $syllabusid], 'sortorder ASC');
    }

    /**
     * Get assessment items for a specific section.
     *
     * @param int $sectionid The section ID.
     * @return array Array of assessment item records.
     */
    public static function get_section_assessments(int $sectionid): array {
        global $DB;
        return $DB->get_records('syllabus_assessment_items', ['sectionid' => $sectionid], 'sortorder ASC');
    }

    /**
     * Get all alignment mappings for a syllabus.
     *
     * @param int $syllabusid The syllabus ID.
     * @return array Array of alignment records.
     */
    public static function get_alignments(int $syllabusid): array {
        global $DB;
        return $DB->get_records('syllabus_alignment', ['syllabusid' => $syllabusid]);
    }

    /**
     * Save an outcome item.
     *
     * @param object $data The item data.
     * @return int The item ID.
     */
    public static function save_outcome(object $data): int {
        global $DB;
        $now = time();
        $data->shortname = \core_text::substr(trim($data->shortname), 0, 255);
        $data->timemodified = $now;
        if (!empty($data->id)) {
            $DB->update_record('syllabus_outcome_items', $data);
            return $data->id;
        }
        $data->timecreated = $now;
        return $DB->insert_record('syllabus_outcome_items', $data);
    }

    /**
     * Save an assessment item.
     *
     * @param object $data The item data.
     * @return int The item ID.
     */
    public static function save_assessment(object $data): int {
        global $DB;
        $now = time();
        $data->shortname = \core_text::substr(trim($data->shortname), 0, 255);
        $data->timemodified = $now;
        if (!empty($data->id)) {
            $DB->update_record('syllabus_assessment_items', $data);
            return $data->id;
        }
        $data->timecreated = $now;
        return $DB->insert_record('syllabus_assessment_items', $data);
    }

    /**
     * Delete an outcome item and its alignments.
     *
     * @param int $id The item ID.
     */
    public static function delete_outcome(int $id): void {
        global $DB;
        $DB->delete_records('syllabus_alignment', ['outcomeid' => $id]);
        $DB->delete_records('syllabus_outcome_items', ['id' => $id]);
    }

    /**
     * Delete an assessment item and its alignments.
     *
     * @param int $id The item ID.
     */
    public static function delete_assessment(int $id): void {
        global $DB;
        $DB->delete_records('syllabus_alignment', ['assessmentid' => $id]);
        $DB->delete_records('syllabus_assessment_items', ['id' => $id]);
    }

    /**
     * Toggle an alignment mapping.
     *
     * @param int $syllabusid The syllabus ID.
     * @param int $outcomeid The outcome item ID.
     * @param int $assessmentid The assessment item ID.
     * @param bool $aligned Whether to set or unset.
     */
    public static function set_alignment(int $syllabusid, int $outcomeid, int $assessmentid, bool $aligned): void {
        global $DB;
        $existing = $DB->get_record('syllabus_alignment', [
            'outcomeid' => $outcomeid,
            'assessmentid' => $assessmentid,
        ]);

        if ($aligned && !$existing) {
            $DB->insert_record('syllabus_alignment', (object) [
                'syllabusid' => $syllabusid,
                'outcomeid' => $outcomeid,
                'assessmentid' => $assessmentid,
                'timecreated' => time(),
            ]);
        } else if (!$aligned && $existing) {
            $DB->delete_records('syllabus_alignment', ['id' => $existing->id]);
        }
    }

    /**
     * Save outcome items from form data, replacing existing ones for the section.
     *
     * @param int $syllabusid The syllabus ID.
     * @param int $sectionid The section ID.
     * @param array $items Array of item data arrays.
     */
    public static function save_outcomes_from_form(int $syllabusid, int $sectionid, array $items): void {
        global $DB;
        // Delete existing outcomes for this section (and their alignments).
        $existing = self::get_section_outcomes($sectionid);
        foreach ($existing as $item) {
            self::delete_outcome($item->id);
        }

        $sortorder = 0;
        foreach ($items as $item) {
            if (empty(trim($item['shortname'] ?? '')) && empty(trim($item['description'] ?? ''))) {
                continue;
            }
            $record = (object) [
                'syllabusid' => $syllabusid,
                'sectionid' => $sectionid,
                'shortname' => trim($item['shortname'] ?? 'LO' . ($sortorder + 1)),
                'description' => trim($item['description'] ?? ''),
                'bloomlevel' => $item['bloomlevel'] ?? '',
                'sortorder' => $sortorder++,
            ];
            self::save_outcome($record);
        }
    }

    /**
     * Save assessment items from form data, replacing existing ones for the section.
     *
     * @param int $syllabusid The syllabus ID.
     * @param int $sectionid The section ID.
     * @param array $items Array of item data arrays.
     */
    public static function save_assessments_from_form(int $syllabusid, int $sectionid, array $items): void {
        global $DB;
        $existing = self::get_section_assessments($sectionid);
        foreach ($existing as $item) {
            self::delete_assessment($item->id);
        }

        $sortorder = 0;
        foreach ($items as $item) {
            if (empty(trim($item['shortname'] ?? '')) && empty(trim($item['description'] ?? ''))) {
                continue;
            }
            $record = (object) [
                'syllabusid' => $syllabusid,
                'sectionid' => $sectionid,
                'shortname' => trim($item['shortname'] ?? 'A' . ($sortorder + 1)),
                'description' => trim($item['description'] ?? ''),
                'weight' => (int) ($item['weight'] ?? 0),
                'sortorder' => $sortorder++,
            ];
            self::save_assessment($record);
        }
    }

    /**
     * Build the full alignment matrix data.
     *
     * @param int $syllabusid The syllabus ID.
     * @return object Matrix data with outcomes, assessments, cells, and gap analysis.
     */
    public static function get_matrix_data(int $syllabusid): object {
        $outcomes = array_values(self::get_outcomes($syllabusid));
        $assessments = array_values(self::get_assessments($syllabusid));
        $alignments = self::get_alignments($syllabusid);

        // Build a set of aligned pairs.
        $aligned = [];
        foreach ($alignments as $a) {
            $aligned[$a->outcomeid . '_' . $a->assessmentid] = true;
        }

        // Build the matrix rows.
        $rows = [];
        foreach ($outcomes as $outcome) {
            $cells = [];
            $outcomealigned = false;
            foreach ($assessments as $assessment) {
                $isaligned = isset($aligned[$outcome->id . '_' . $assessment->id]);
                if ($isaligned) {
                    $outcomealigned = true;
                }
                $cells[] = (object) [
                    'outcomeid' => $outcome->id,
                    'assessmentid' => $assessment->id,
                    'aligned' => $isaligned,
                ];
            }
            $rows[] = (object) [
                'outcome' => $outcome,
                'cells' => $cells,
                'hasalignment' => $outcomealigned,
            ];
        }

        // Check which assessments have at least one alignment.
        $assessmentaligned = [];
        foreach ($assessments as $assessment) {
            $hasalignment = false;
            foreach ($outcomes as $outcome) {
                if (isset($aligned[$outcome->id . '_' . $assessment->id])) {
                    $hasalignment = true;
                    break;
                }
            }
            $assessmentaligned[$assessment->id] = $hasalignment;
        }

        return (object) [
            'outcomes' => $outcomes,
            'assessments' => $assessments,
            'rows' => $rows,
            'assessmentaligned' => $assessmentaligned,
            'hasdata' => !empty($outcomes) && !empty($assessments),
        ];
    }

    /**
     * Render the alignment matrix as HTML.
     *
     * @param int $syllabusid The syllabus ID.
     * @param bool $editable Whether the matrix cells should be interactive.
     * @return string HTML string, empty if no data.
     */
    public static function render_html(int $syllabusid, bool $editable = false): string {
        $matrix = self::get_matrix_data($syllabusid);
        if (!$matrix->hasdata) {
            return '';
        }

        $html = '<div class="mod-syllabus-alignment-matrix mt-3" data-syllabusid="' . $syllabusid . '">';
        $html .= '<h4 class="h6 fw-bold">' . get_string('alignmentmatrix', 'syllabus') . '</h4>';
        $html .= '<div class="table-responsive">';
        $html .= '<table class="table table-bordered table-sm mod-syllabus-matrix-table">';

        // Header row with assessment shortnames.
        $html .= '<thead><tr>';
        $html .= '<th class="mod-syllabus-matrix-corner"></th>';
        foreach ($matrix->assessments as $assessment) {
            $class = ($matrix->assessmentaligned[$assessment->id] ?? false) ? '' : ' mod-syllabus-matrix-unaligned';
            $html .= '<th class="mod-syllabus-matrix-col-header' . $class . '" title="' . s($assessment->description) . '">';
            $html .= s($assessment->shortname);
            if (!empty($assessment->weight)) {
                $html .= '<br><small class="text-muted">' . $assessment->weight . '%</small>';
            }
            $html .= '</th>';
        }
        $html .= '</tr></thead>';

        // Body rows with outcome shortnames and cells.
        $html .= '<tbody>';
        foreach ($matrix->rows as $row) {
            $rowclass = $row->hasalignment ? '' : ' mod-syllabus-matrix-unaligned';
            $html .= '<tr>';
            $html .= '<th class="mod-syllabus-matrix-row-header' . $rowclass . '" title="' . s($row->outcome->description) . '">';
            $html .= s($row->outcome->shortname);
            if (!empty($row->outcome->bloomlevel)) {
                $html .= '<br><small class="text-muted">' . s($row->outcome->bloomlevel) . '</small>';
            }
            $html .= '</th>';

            foreach ($row->cells as $cell) {
                $cellclass = 'mod-syllabus-matrix-cell';
                if ($cell->aligned) {
                    $cellclass .= ' mod-syllabus-matrix-aligned';
                }
                $html .= '<td class="' . $cellclass . ' text-center"';
                if ($editable) {
                    $html .= ' data-outcomeid="' . $cell->outcomeid . '"';
                    $html .= ' data-assessmentid="' . $cell->assessmentid . '"';
                    $html .= ' role="button" tabindex="0"';
                }
                $html .= '>';
                if ($cell->aligned) {
                    $html .= '<i class="fa fa-check text-success"></i>';
                } else if ($editable) {
                    $html .= '<i class="fa fa-times text-muted"></i>';
                }
                $html .= '</td>';
            }
            $html .= '</tr>';
        }
        $html .= '</tbody></table></div></div>';

        return $html;
    }
}
