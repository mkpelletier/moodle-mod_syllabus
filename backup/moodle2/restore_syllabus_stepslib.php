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
 * Restore steps for mod_syllabus.
 *
 * @package     mod_syllabus
 * @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Structure step to restore one syllabus activity.
 */
class restore_syllabus_activity_structure_step extends restore_activity_structure_step {
    /**
     * Define the restore structure.
     *
     * @return array
     */
    protected function define_structure(): array {
        $userinfo = $this->get_setting_value('userinfo');

        $paths = [];
        $paths[] = new restore_path_element('syllabus', '/activity/syllabus');
        $paths[] = new restore_path_element('syllabus_section', '/activity/syllabus/sections/section');

        $paths[] = new restore_path_element(
            'syllabus_revision',
            '/activity/syllabus/revisions/revision'
        );

        // Pedagogical enhancement tables.
        $paths[] = new restore_path_element(
            'syllabus_material_item',
            '/activity/syllabus/material_items/material_item'
        );
        $paths[] = new restore_path_element(
            'syllabus_coi_tag',
            '/activity/syllabus/coi_tags/coi_tag'
        );
        $paths[] = new restore_path_element(
            'syllabus_bib_entry',
            '/activity/syllabus/bib_entries/bib_entry'
        );
        $paths[] = new restore_path_element(
            'syllabus_outcome_item',
            '/activity/syllabus/outcome_items/outcome_item'
        );
        $paths[] = new restore_path_element(
            'syllabus_assessment_item',
            '/activity/syllabus/assessment_items/assessment_item'
        );
        $paths[] = new restore_path_element(
            'syllabus_alignment',
            '/activity/syllabus/alignments/alignment'
        );

        if ($userinfo) {
            $paths[] = new restore_path_element(
                'syllabus_acknowledgement',
                '/activity/syllabus/acknowledgements/acknowledgement'
            );
        }

        // Must go through prepare_activity_structure() so the '/activity' path element is
        // registered. Its handler records the old module contextid and the context mapping
        // that add_related_files() relies on in after_execute().
        return $this->prepare_activity_structure($paths);
    }

    /**
     * Process the syllabus element.
     *
     * @param array $data The data to process.
     */
    protected function process_syllabus(array $data): void {
        global $DB;

        $data = (object) $data;
        $data->course = $this->get_courseid();
        $data->timecreated = $this->apply_date_offset($data->timecreated);
        $data->timemodified = $this->apply_date_offset($data->timemodified);

        // Backups from before the schedule filter settings existed.
        foreach (['groupaware', 'showpending'] as $field) {
            if (!isset($data->$field) || $data->$field === '') {
                $data->$field = 1;
            }
        }

        // The feed secret is a credential and is never backed up. Each restored copy gets its
        // own, so feed URLs issued for the original do not work for the copy.
        $data->feedsecret = \mod_syllabus\local\schedule_feed::generate_secret();
        $data->feedtokenversion = 1;

        $newitemid = $DB->insert_record('syllabus', $data);
        $this->apply_activity_instance($newitemid);
    }

    /**
     * Process a section element.
     *
     * @param array $data The data to process.
     */
    protected function process_syllabus_section(array $data): void {
        global $DB;

        $data = (object) $data;
        $oldid = $data->id;
        $data->syllabusid = $this->get_new_parentid('syllabus');
        $data->timecreated = $this->apply_date_offset($data->timecreated);
        $data->timemodified = $this->apply_date_offset($data->timemodified);

        $newitemid = $DB->insert_record('syllabus_sections', $data);
        $this->set_mapping('syllabus_section', $oldid, $newitemid, true);
    }

    /**
     * Process an acknowledgement element.
     *
     * @param array $data The data to process.
     */
    protected function process_syllabus_acknowledgement(array $data): void {
        global $DB;

        $data = (object) $data;
        $data->syllabusid = $this->get_new_parentid('syllabus');
        $data->userid = $this->get_mappingid('user', $data->userid);
        $data->timeacknowledged = $this->apply_date_offset($data->timeacknowledged);

        if ($data->userid) {
            $DB->insert_record('syllabus_acknowledgements', $data);
        }
    }

    /**
     * Process a revision element.
     *
     * @param array $data The data to process.
     */
    protected function process_syllabus_revision(array $data): void {
        global $DB;

        $data = (object) $data;
        $data->syllabusid = $this->get_new_parentid('syllabus');

        // Map the section ID if it exists. Null it rather than keeping the source id,
        // which would point at a section belonging to another syllabus.
        if (!empty($data->sectionid)) {
            $data->sectionid = $this->get_mappingid('syllabus_section', $data->sectionid) ?: null;
        }

        // Map the user ID. Unmappable users (restore without user data) become 0.
        $data->userid = $this->get_mappingid('user', $data->userid) ?: 0;

        $DB->insert_record('syllabus_revisions', $data);
    }

    /**
     * Process a material item element.
     *
     * @param array $data The data to process.
     */
    protected function process_syllabus_material_item(array $data): void {
        global $DB;

        $data = (object) $data;
        $data->syllabusid = $this->get_new_parentid('syllabus');
        $data->sectionid = $this->get_mappingid('syllabus_section', $data->sectionid) ?: 0;

        $DB->insert_record('syllabus_material_items', $data);
    }

    /**
     * Process a CoI tag element.
     *
     * @param array $data The data to process.
     */
    protected function process_syllabus_coi_tag(array $data): void {
        global $DB;

        $data = (object) $data;
        $data->syllabusid = $this->get_new_parentid('syllabus');
        $data->sectionid = $this->get_mappingid('syllabus_section', $data->sectionid) ?: 0;

        $DB->insert_record('syllabus_coi_tags', $data);
    }

    /**
     * Process a bibliography entry element.
     *
     * @param array $data The data to process.
     */
    protected function process_syllabus_bib_entry(array $data): void {
        global $DB;

        $data = (object) $data;
        $data->syllabusid = $this->get_new_parentid('syllabus');
        $data->sectionid = $this->get_mappingid('syllabus_section', $data->sectionid) ?: 0;

        $DB->insert_record('syllabus_bib_entries', $data);
    }

    /**
     * Process an outcome item element.
     *
     * @param array $data The data to process.
     */
    protected function process_syllabus_outcome_item(array $data): void {
        global $DB;

        $data = (object) $data;
        $oldid = $data->id;
        $data->syllabusid = $this->get_new_parentid('syllabus');
        $data->sectionid = $this->get_mappingid('syllabus_section', $data->sectionid) ?: 0;

        $newitemid = $DB->insert_record('syllabus_outcome_items', $data);
        $this->set_mapping('syllabus_outcome_item', $oldid, $newitemid);
    }

    /**
     * Process an assessment item element.
     *
     * @param array $data The data to process.
     */
    protected function process_syllabus_assessment_item(array $data): void {
        global $DB;

        $data = (object) $data;
        $oldid = $data->id;
        $data->syllabusid = $this->get_new_parentid('syllabus');
        $data->sectionid = $this->get_mappingid('syllabus_section', $data->sectionid) ?: 0;
        if (!isset($data->descriptionformat)) {
            // Backups from before 1.0.0 hold plain-text descriptions.
            $data->description = \mod_syllabus\local\alignment_manager::plain_to_html($data->description ?? '');
            $data->descriptionformat = FORMAT_HTML;
        }
        // Older backups have no type; an unknown one (from a newer version) is dropped.
        $data->assessmenttype = \mod_syllabus\local\assessment_types::clean($data->assessmenttype ?? '');
        // The activity link still names the backed-up activity: the restore task remaps it once every activity is
        // restored. Older backups have neither a link nor notes for markers.
        $data->cmid = empty($data->cmid) ? null : (int) $data->cmid;
        $data->markernotes = $data->markernotes ?? '';
        $data->markernotesformat = $data->markernotesformat ?? FORMAT_HTML;

        $newitemid = $DB->insert_record('syllabus_assessment_items', $data);
        $this->set_mapping('syllabus_assessment_item', $oldid, $newitemid);
    }

    /**
     * Process an alignment element.
     *
     * @param array $data The data to process.
     */
    protected function process_syllabus_alignment(array $data): void {
        global $DB;

        $data = (object) $data;
        $data->syllabusid = $this->get_new_parentid('syllabus');
        $outcomeid = $this->get_mappingid('syllabus_outcome_item', $data->outcomeid);
        $assessmentid = $this->get_mappingid('syllabus_assessment_item', $data->assessmentid);

        // Both ends must resolve, otherwise the pairing would point at another syllabus' rows.
        if (!$outcomeid || !$assessmentid) {
            return;
        }

        $data->outcomeid = $outcomeid;
        $data->assessmentid = $assessmentid;

        $DB->insert_record('syllabus_alignment', $data);
    }

    /**
     * After execution, add related files.
     */
    protected function after_execute(): void {
        $this->add_related_files('mod_syllabus', 'intro', null);
        $this->add_related_files('mod_syllabus', 'sectioncontent', 'syllabus_section');
    }
}
