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
 * Backup steps for mod_syllabus.
 *
 * @package     mod_syllabus
 * @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Define the complete backup structure for syllabus.
 */
class backup_syllabus_activity_structure_step extends backup_activity_structure_step {
    /**
     * Define the structure of the backup.
     *
     * @return backup_nested_element
     */
    protected function define_structure(): backup_nested_element {
        $userinfo = $this->get_setting_value('userinfo');

        // Define each element.
        $syllabus = new backup_nested_element('syllabus', ['id'], [
            'name', 'intro', 'introformat', 'displaystyle', 'tabstyle',
            'enabledarkmode', 'completionacknowledge', 'citationstyle', 'enablecoi', 'scheduletheme',
            'showduedates', 'showclosedates', 'showopendates', 'showtimeline', 'groupaware', 'showpending',
            'timecreated', 'timemodified',
        ]);

        $sections = new backup_nested_element('sections');
        $section = new backup_nested_element('section', ['id'], [
            'title', 'content', 'contentformat', 'sectiontype',
            'sortorder', 'visible', 'timecreated', 'timemodified',
        ]);

        $acknowledgements = new backup_nested_element('acknowledgements');
        $acknowledgement = new backup_nested_element('acknowledgement', ['id'], [
            'userid', 'timeacknowledged',
        ]);

        $revisions = new backup_nested_element('revisions');
        $revision = new backup_nested_element('revision', ['id'], [
            'sectionid', 'userid', 'action', 'field', 'oldvalue', 'newvalue', 'timecreated',
        ]);

        // Pedagogical enhancement tables.
        $materialitems = new backup_nested_element('material_items');
        $materialitem = new backup_nested_element('material_item', ['id'], [
            'sectionid', 'materialtype', 'title', 'author', 'description', 'url',
            'required', 'sortorder', 'timecreated', 'timemodified',
        ]);

        $coitags = new backup_nested_element('coi_tags');
        $coitag = new backup_nested_element('coi_tag', ['id'], [
            'sectionid', 'presence', 'timecreated',
        ]);

        $bibentries = new backup_nested_element('bib_entries');
        $bibentry = new backup_nested_element('bib_entry', ['id'], [
            'sectionid', 'entrytype', 'authors', 'title', 'year', 'publisher', 'journal',
            'volume', 'issue', 'pages', 'doi', 'isbn', 'url', 'edition', 'editors', 'rawtext',
            'sortorder', 'timecreated', 'timemodified',
        ]);

        $outcomeitems = new backup_nested_element('outcome_items');
        $outcomeitem = new backup_nested_element('outcome_item', ['id'], [
            'sectionid', 'shortname', 'description', 'bloomlevel',
            'sortorder', 'timecreated', 'timemodified',
        ]);

        $assessmentitems = new backup_nested_element('assessment_items');
        $assessmentitem = new backup_nested_element('assessment_item', ['id'], [
            'sectionid', 'shortname', 'description', 'descriptionformat', 'assessmenttype', 'weight',
            'cmid', 'markernotes', 'markernotesformat', 'sortorder', 'timecreated', 'timemodified',
        ]);

        $alignments = new backup_nested_element('alignments');
        $alignment = new backup_nested_element('alignment', ['id'], [
            'outcomeid', 'assessmentid', 'timecreated',
        ]);

        // Build the tree.
        $syllabus->add_child($sections);
        $sections->add_child($section);

        $syllabus->add_child($acknowledgements);
        $acknowledgements->add_child($acknowledgement);

        $syllabus->add_child($revisions);
        $revisions->add_child($revision);

        $syllabus->add_child($materialitems);
        $materialitems->add_child($materialitem);

        $syllabus->add_child($coitags);
        $coitags->add_child($coitag);

        $syllabus->add_child($bibentries);
        $bibentries->add_child($bibentry);

        $syllabus->add_child($outcomeitems);
        $outcomeitems->add_child($outcomeitem);

        $syllabus->add_child($assessmentitems);
        $assessmentitems->add_child($assessmentitem);

        $syllabus->add_child($alignments);
        $alignments->add_child($alignment);

        // Define data sources.
        $syllabus->set_source_table('syllabus', ['id' => backup::VAR_ACTIVITYID]);
        $section->set_source_table('syllabus_sections', ['syllabusid' => backup::VAR_PARENTID], 'id ASC');
        $revision->set_source_table('syllabus_revisions', ['syllabusid' => backup::VAR_PARENTID], 'id ASC');
        $materialitem->set_source_table('syllabus_material_items', ['syllabusid' => backup::VAR_PARENTID], 'id ASC');
        $coitag->set_source_table('syllabus_coi_tags', ['syllabusid' => backup::VAR_PARENTID], 'id ASC');
        $bibentry->set_source_table('syllabus_bib_entries', ['syllabusid' => backup::VAR_PARENTID], 'id ASC');
        $outcomeitem->set_source_table('syllabus_outcome_items', ['syllabusid' => backup::VAR_PARENTID], 'id ASC');
        $assessmentitem->set_source_table('syllabus_assessment_items', ['syllabusid' => backup::VAR_PARENTID], 'id ASC');
        $alignment->set_source_table('syllabus_alignment', ['syllabusid' => backup::VAR_PARENTID], 'id ASC');

        if ($userinfo) {
            $acknowledgement->set_source_table(
                'syllabus_acknowledgements',
                ['syllabusid' => backup::VAR_PARENTID],
                'id ASC'
            );
        }

        // Define ID annotations.
        $acknowledgement->annotate_ids('user', 'userid');
        $revision->annotate_ids('user', 'userid');

        // Define file annotations.
        $syllabus->annotate_files('mod_syllabus', 'intro', null);
        $section->annotate_files('mod_syllabus', 'sectioncontent', 'id');

        return $this->prepare_activity_structure($syllabus);
    }
}
