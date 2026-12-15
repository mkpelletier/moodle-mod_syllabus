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
     * @throws \dml_missing_record_exception If either item does not belong to the syllabus.
     */
    public static function set_alignment(int $syllabusid, int $outcomeid, int $assessmentid, bool $aligned): void {
        global $DB;
        // Both items must belong to this syllabus, so an editor of one syllabus cannot touch another's mappings.
        $DB->get_record('syllabus_outcome_items', ['id' => $outcomeid, 'syllabusid' => $syllabusid], 'id', MUST_EXIST);
        $DB->get_record('syllabus_assessment_items', ['id' => $assessmentid, 'syllabusid' => $syllabusid], 'id', MUST_EXIST);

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
     * Save a section's outcome items from form data.
     *
     * Items are updated in place, matched by id, so their alignments survive the save. Submitted items without an
     * id are added; existing items that were not submitted, or were emptied, are deleted with their alignments.
     *
     * @param int $syllabusid The syllabus ID.
     * @param int $sectionid The section ID.
     * @param array $items Array of item data arrays: id, shortname, description, bloomlevel.
     */
    public static function save_outcomes_from_form(int $syllabusid, int $sectionid, array $items): void {
        $existing = self::get_section_outcomes($sectionid);
        $kept = [];
        $sortorder = 0;
        foreach ($items as $item) {
            $shortname = trim($item['shortname'] ?? '');
            $description = trim($item['description'] ?? '');
            if ($shortname === '' && $description === '') {
                continue;
            }
            $record = (object) [
                'syllabusid' => $syllabusid,
                'sectionid' => $sectionid,
                'shortname' => $shortname !== '' ? $shortname : 'LO' . ($sortorder + 1),
                'description' => $description,
                'bloomlevel' => $item['bloomlevel'] ?? '',
                'sortorder' => $sortorder++,
            ];
            $id = self::claim_existing_id($item, $existing, $kept);
            if ($id) {
                $record->id = $id;
            }
            self::save_outcome($record);
        }
        foreach (array_diff_key($existing, $kept) as $id => $unused) {
            self::delete_outcome($id);
        }
    }

    /**
     * Save a section's assessment items from form data.
     *
     * Items are updated in place, matched by id, so their alignments survive the save. Submitted items without an
     * id are added; existing items that were not submitted, or were emptied, are deleted with their alignments.
     * When an item carries 'outcomeids', its alignments are set to exactly those outcomes.
     *
     * The activity link is only changed when an item carries 'cmid'; one that does not name an activity of the
     * syllabus's course is dropped (see activity_link). When an item is linked and has no type, the type is taken
     * from the activity. Notes for markers are only changed when an item carries 'markernotes', so a form that did
     * not offer them leaves them alone.
     *
     * @param int $syllabusid The syllabus ID.
     * @param int $sectionid The section ID.
     * @param array $items Array of item data arrays: id, shortname, assessmenttype, description, descriptionformat,
     *     weight and, optionally, cmid, outcomeids, markernotes and markernotesformat.
     */
    public static function save_assessments_from_form(int $syllabusid, int $sectionid, array $items): void {
        global $DB;
        $courseid = (int) $DB->get_field('syllabus', 'course', ['id' => $syllabusid], MUST_EXIST);
        $existing = self::get_section_assessments($sectionid);
        $kept = [];
        $sortorder = 0;
        foreach ($items as $item) {
            $shortname = trim($item['shortname'] ?? '');
            $description = trim($item['description'] ?? '');
            // An emptied editor still leaves markup such as <p><br></p>.
            if (self::is_blank_html($description)) {
                $description = '';
            }
            if ($shortname === '' && $description === '') {
                continue;
            }
            $haslink = array_key_exists('cmid', $item);
            $cm = $haslink ? activity_link::get_cm((int) $item['cmid'], $courseid) : null;
            $type = assessment_types::clean($item['assessmenttype'] ?? '');
            if ($type === '' && $cm) {
                $type = assessment_types::for_module($cm->modname);
            }
            $record = (object) [
                'syllabusid' => $syllabusid,
                'sectionid' => $sectionid,
                'shortname' => $shortname !== '' ? $shortname : 'A' . ($sortorder + 1),
                'description' => $description,
                'descriptionformat' => (int) ($item['descriptionformat'] ?? FORMAT_HTML),
                'assessmenttype' => $type,
                'weight' => (int) ($item['weight'] ?? 0),
                'sortorder' => $sortorder++,
            ];
            if ($haslink) {
                $record->cmid = $cm ? (int) $cm->id : null;
            }
            if (array_key_exists('markernotes', $item)) {
                $notes = trim((string) $item['markernotes']);
                $record->markernotes = self::is_blank_html($notes) ? '' : $notes;
                $record->markernotesformat = (int) ($item['markernotesformat'] ?? FORMAT_HTML);
            }
            $id = self::claim_existing_id($item, $existing, $kept);
            if ($id) {
                $record->id = $id;
            }
            $id = self::save_assessment($record);
            if (array_key_exists('outcomeids', $item)) {
                self::set_assessment_outcomes($syllabusid, $id, (array) $item['outcomeids']);
            }
        }
        foreach (array_diff_key($existing, $kept) as $id => $unused) {
            self::delete_assessment($id);
        }
    }

    /**
     * The id of an existing item that a submitted item updates, or 0 to add it as new.
     *
     * Only an id of an item already in the section counts, and only once, so a tampered form cannot move another
     * section's item or save two rows onto one.
     *
     * @param array $item The submitted item.
     * @param array $existing The section's existing items, keyed by id.
     * @param array $kept Ids already claimed; updated.
     * @return int
     */
    private static function claim_existing_id(array $item, array $existing, array &$kept): int {
        $id = (int) ($item['id'] ?? 0);
        if ($id && isset($existing[$id]) && !isset($kept[$id])) {
            $kept[$id] = true;
            return $id;
        }
        return 0;
    }

    /**
     * Set the outcomes an assessment is aligned with to exactly the given ones.
     *
     * Outcome ids that are not part of this syllabus are ignored.
     *
     * @param int $syllabusid The syllabus ID.
     * @param int $assessmentid The assessment item ID.
     * @param int[] $outcomeids The outcome item IDs.
     */
    public static function set_assessment_outcomes(int $syllabusid, int $assessmentid, array $outcomeids): void {
        global $DB;
        $valid = array_intersect_key(self::get_outcomes($syllabusid), array_flip(array_map('intval', $outcomeids)));
        $current = $DB->get_records_menu('syllabus_alignment', ['assessmentid' => $assessmentid], '', 'outcomeid, id');

        foreach (array_diff_key($current, $valid) as $alignmentid) {
            $DB->delete_records('syllabus_alignment', ['id' => $alignmentid]);
        }
        foreach (array_diff_key($valid, $current) as $outcomeid => $unused) {
            $DB->insert_record('syllabus_alignment', (object) [
                'syllabusid' => $syllabusid,
                'outcomeid' => $outcomeid,
                'assessmentid' => $assessmentid,
                'timecreated' => time(),
            ]);
        }
    }

    /**
     * The outcome ids each assessment of a section is aligned with.
     *
     * @param int $sectionid The assessments section ID.
     * @return array Assessment ID => list of outcome IDs.
     */
    public static function get_section_assessment_outcomeids(int $sectionid): array {
        global $DB;
        $sql = "SELECT al.id, al.assessmentid, al.outcomeid
                  FROM {syllabus_alignment} al
                  JOIN {syllabus_assessment_items} a ON a.id = al.assessmentid
                 WHERE a.sectionid = :sectionid";
        $result = [];
        foreach ($DB->get_records_sql($sql, ['sectionid' => $sectionid]) as $row) {
            $result[(int) $row->assessmentid][] = (int) $row->outcomeid;
        }
        return $result;
    }

    /**
     * Choices for picking a syllabus's outcomes in a form: short name and the start of the description.
     *
     * @param int $syllabusid The syllabus ID.
     * @return array Outcome ID => label.
     */
    public static function outcome_options(int $syllabusid): array {
        $options = [];
        foreach (self::get_outcomes($syllabusid) as $outcome) {
            $label = $outcome->shortname;
            if (trim($outcome->description ?? '') !== '') {
                $label .= ' – ' . shorten_text($outcome->description, 80);
            }
            $options[(int) $outcome->id] = $label;
        }
        return $options;
    }

    /**
     * Turn a plain-text description into HTML that shows the same way.
     *
     * @param string $text Plain text.
     * @return string HTML, or an empty string for empty text.
     */
    public static function plain_to_html(string $text): string {
        if (trim($text) === '') {
            return '';
        }
        return '<p>' . nl2br(s($text)) . '</p>';
    }

    /**
     * Whether HTML from an editor holds no text and no image.
     *
     * @param string $html The HTML.
     * @return bool
     */
    private static function is_blank_html(string $html): bool {
        if (stripos($html, '<img') !== false) {
            return false;
        }
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return trim(str_replace("\u{00A0}", ' ', $text)) === '';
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
     * In editable mode each cell is a toggle button, wired up by the mod_syllabus/alignment_matrix module.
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

        $html = '<div class="mod-syllabus-alignment-matrix mt-3" data-syllabusid="' . $syllabusid . '"';
        if ($editable) {
            $html .= ' data-editable="1"';
        }
        $html .= '>';
        $html .= '<h4 class="h6 fw-bold">' . get_string('alignmentmatrix', 'syllabus') . '</h4>';
        if ($editable) {
            $html .= '<p class="small text-muted mod-syllabus-matrix-edithint">' .
                get_string('alignmentmatrix_edithint', 'syllabus') . '</p>';
        }
        $html .= '<div class="table-responsive">';
        $html .= '<table class="table table-bordered table-sm mod-syllabus-matrix-table">';

        // Header row with assessment shortnames.
        $html .= '<thead><tr>';
        $html .= '<th class="mod-syllabus-matrix-corner"></th>';
        foreach ($matrix->assessments as $assessment) {
            $class = ($matrix->assessmentaligned[$assessment->id] ?? false) ? '' : ' mod-syllabus-matrix-unaligned';
            $html .= '<th scope="col" class="mod-syllabus-matrix-col-header' . $class . '"';
            $tooltip = content_to_text($assessment->description ?? '', $assessment->descriptionformat ?? FORMAT_HTML);
            $html .= ' data-assessmentid="' . $assessment->id . '" title="' . s(trim($tooltip)) . '">';
            $html .= s($assessment->shortname);
            if (!empty($assessment->weight)) {
                $html .= '<br><small class="text-muted">' . $assessment->weight . '%</small>';
            }
            $html .= '</th>';
        }
        $html .= '</tr></thead>';

        $shortnames = [];
        foreach ($matrix->assessments as $assessment) {
            $shortnames[$assessment->id] = $assessment->shortname;
        }

        // Body rows with outcome shortnames and cells.
        $html .= '<tbody>';
        foreach ($matrix->rows as $row) {
            $rowclass = $row->hasalignment ? '' : ' mod-syllabus-matrix-unaligned';
            $html .= '<tr>';
            $html .= '<th scope="row" class="mod-syllabus-matrix-row-header' . $rowclass . '"';
            $html .= ' title="' . s($row->outcome->description) . '">';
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
                    $label = get_string('alignmenttoggle', 'syllabus', (object) [
                        'outcome' => $row->outcome->shortname,
                        'assessment' => $shortnames[$cell->assessmentid],
                    ]);
                    $html .= ' data-outcomeid="' . $cell->outcomeid . '"';
                    $html .= ' data-assessmentid="' . $cell->assessmentid . '"';
                    $html .= ' role="button" tabindex="0"';
                    $html .= ' aria-pressed="' . ($cell->aligned ? 'true' : 'false') . '"';
                    $html .= ' aria-label="' . s($label) . '" title="' . s($label) . '"';
                }
                $html .= '>';
                if ($cell->aligned) {
                    $html .= '<i class="fa fa-check text-success" aria-hidden="true"></i>';
                }
                $html .= '</td>';
            }
            $html .= '</tr>';
        }
        $html .= '</tbody></table></div></div>';

        return $html;
    }

    /**
     * Render a section's assessment items as a list of blocks, each with its type, weight and linked outcomes.
     *
     * Callers put it above the section's own text. People who can edit the syllabus also see a note when the
     * weights do not add up to 100%. A linked activity is offered as a link to those who can open it, and the notes
     * for markers are shown only to people with mod/syllabus:viewmarkernotes, never printed.
     *
     * @param int $sectionid The section ID.
     * @param \context $context The module context, for formatting the descriptions and checking capabilities.
     * @return string HTML string, empty if the section has no items.
     */
    public static function render_assessments_html(int $sectionid, \context $context): string {
        global $OUTPUT;

        $items = self::get_section_assessments($sectionid);
        if (empty($items)) {
            return '';
        }

        $canedit = has_capability('mod/syllabus:edit', $context);
        $cannotes = has_capability('mod/syllabus:viewmarkernotes', $context);
        $outcomes = self::get_assessment_outcomes(array_keys($items), $canedit);
        $courseid = (int) $context->get_course_context()->instanceid;

        $total = 0;
        foreach ($items as $item) {
            $total += (int) $item->weight;
        }
        $hasweights = $total > 0;
        $slices = self::weight_slices($items);

        $itemsdata = [];
        foreach ($items as $item) {
            $weight = max(0, (int) $item->weight);
            // Every ring shows the whole course: each weighted item's slice, with this item's own picked out.
            $segments = [];
            foreach ($slices as $sliceid => $slice) {
                $segments[] = $slice + ['own' => $sliceid === (int) $item->id];
            }
            $type = assessment_types::clean($item->assessmenttype ?? '');
            $module = assessment_types::icon_module($type);
            if ($module !== null) {
                $icon = $OUTPUT->image_icon('monologo', '', 'mod_' . $module, ['class' => 'mod-syllabus-assessment-typeimg']);
            } else {
                $icon = $OUTPUT->pix_icon('i/grades', '', 'core', ['class' => 'mod-syllabus-assessment-typefa']);
            }

            $itemoutcomes = [];
            foreach ($outcomes[$item->id] ?? [] as $outcome) {
                $itemoutcomes[] = [
                    'shortname' => $outcome->shortname,
                    'description' => $outcome->description,
                    'hasdescription' => trim($outcome->description) !== '',
                ];
            }

            // The activity is linked only for those who can open it.
            $activity = activity_link::get_cm(isset($item->cmid) ? (int) $item->cmid : null, $courseid);
            $hasactivity = $activity && $activity->uservisible && $activity->url;
            $notes = $cannotes ? trim((string) ($item->markernotes ?? '')) : '';
            $hasnotes = $notes !== '' && !self::is_blank_html($notes);

            // Plain-text values are escaped by the template; the icon, description and notes are already HTML.
            $itemsdata[] = [
                'id' => (int) $item->id,
                'name' => $item->shortname,
                'typename' => assessment_types::name($type),
                'typeicon' => $icon,
                'description' => format_text(
                    $item->description ?? '',
                    $item->descriptionformat ?? FORMAT_HTML,
                    ['context' => $context]
                ),
                'hasactivity' => (bool) $hasactivity,
                'activityurl' => $hasactivity ? $activity->url->out(false) : '',
                'activitylinktext' => $hasactivity
                    ? get_string('assessmentactivity_go', 'syllabus', $activity->get_formatted_name()) : '',
                'hasmarkernotes' => $hasnotes,
                'markernotes' => $hasnotes ? format_text(
                    $notes,
                    $item->markernotesformat ?? FORMAT_HTML,
                    ['context' => $context]
                ) : '',
                'hasweight' => $weight > 0,
                'weighttext' => get_string('assessmentweightvalue', 'syllabus', $weight),
                'segments' => $segments,
                'outcomes' => $itemoutcomes,
                'hasoutcomes' => !empty($itemoutcomes),
            ];
        }

        $count = count($itemsdata);
        $data = [
            'counttext' => $count === 1 ? get_string('assessmentcountone', 'syllabus') :
                get_string('assessmentcount', 'syllabus', $count),
            'hasweights' => $hasweights,
            'totaltext' => get_string('assessmentweighttotalvalue', 'syllabus', $total),
            'showweightwarning' => $hasweights && $canedit && $total !== 100,
            'weightwarning' => get_string('assessmentweightwarning', 'syllabus', $total),
            'items' => $itemsdata,
        ];
        return $OUTPUT->render_from_template('mod_syllabus/assessment_items', $data);
    }

    /**
     * Where each weighted item's slice sits on a donut whose circumference is 100.
     *
     * Slices follow the items' order clockwise from twelve o'clock, so an item's slice is in the same place on
     * every ring. Weights over 100 in total are scaled down to fit; under 100, the rest of the ring stays empty.
     *
     * @param array $items Assessment item records, in display order.
     * @return array Item ID => ['dasharray' => string, 'dashoffset' => string] for an SVG circle of r = 100 / 2π.
     */
    private static function weight_slices(array $items): array {
        $total = 0;
        foreach ($items as $item) {
            $total += max(0, (int) $item->weight);
        }
        $scale = 100 / max(100, $total);
        $weighted = array_filter($items, fn($item) => (int) $item->weight > 0);
        // A small gap between neighbouring slices, unless one slice fills the ring alone.
        $gap = (count($weighted) > 1 || $total * $scale < 100) ? 0.8 : 0;

        $slices = [];
        $start = 0.0;
        foreach ($weighted as $item) {
            $length = (int) $item->weight * $scale;
            $visible = max(0.5, $length - $gap);
            $slices[(int) $item->id] = [
                'dasharray' => self::svg_number($visible) . ' ' . self::svg_number(100 - $visible),
                // A dash starts at three o'clock; 25 moves it back to twelve, then clockwise by the start.
                'dashoffset' => self::svg_number(25 - $start - $gap / 2),
            ];
            $start += $length;
        }
        return $slices;
    }

    /**
     * A number for an SVG attribute: at most two decimals, dot-separated whatever the locale.
     *
     * @param float $value The number.
     * @return string
     */
    private static function svg_number(float $value): string {
        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
    }

    /**
     * The outcomes linked to each of a set of assessments, in the outcomes' own order.
     *
     * Outcomes in a hidden section are left out unless the viewer can edit the syllabus.
     *
     * @param int[] $assessmentids The assessment item IDs.
     * @param bool $includehidden Whether to include outcomes from hidden sections.
     * @return array Assessment ID => list of outcome records (id, shortname, description).
     */
    public static function get_assessment_outcomes(array $assessmentids, bool $includehidden = false): array {
        global $DB;
        if (empty($assessmentids)) {
            return [];
        }
        [$insql, $params] = $DB->get_in_or_equal($assessmentids, SQL_PARAMS_NAMED);
        $visiblesql = $includehidden ? '' : 'AND (s.id IS NULL OR s.visible = 1)';
        $sql = "SELECT al.id AS alignmentid, al.assessmentid, o.id, o.shortname, o.description
                  FROM {syllabus_alignment} al
                  JOIN {syllabus_outcome_items} o ON o.id = al.outcomeid
             LEFT JOIN {syllabus_sections} s ON s.id = o.sectionid
                 WHERE al.assessmentid $insql $visiblesql
              ORDER BY o.sortorder ASC, o.id ASC";
        $result = [];
        foreach ($DB->get_records_sql($sql, $params) as $row) {
            $result[$row->assessmentid][] = (object) [
                'id' => (int) $row->id,
                'shortname' => $row->shortname,
                'description' => $row->description,
            ];
        }
        return $result;
    }
}
