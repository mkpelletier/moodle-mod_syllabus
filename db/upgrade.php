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
 * Upgrade steps for mod_syllabus.
 *
 * @package     mod_syllabus
 * @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Execute mod_syllabus upgrade from the given old version.
 *
 * @param int $oldversion The old version of the plugin.
 * @return bool
 */
function xmldb_syllabus_upgrade(int $oldversion): bool {
    global $DB;

    $dbman = $DB->get_manager();

    if ($oldversion < 2026030802) {
        // Add 'Teaching Team' section to all existing syllabus instances.
        $syllabi = $DB->get_records('syllabus', null, '', 'id');
        $now = time();
        $title = get_string('section_teachingteam', 'syllabus');

        foreach ($syllabi as $syllabus) {
            // Check if this syllabus already has a teachingteam section.
            $exists = $DB->record_exists('syllabus_sections', [
                'syllabusid' => $syllabus->id,
                'sectiontype' => 'teachingteam',
            ]);
            if (!$exists) {
                $maxorder = $DB->get_field_sql(
                    'SELECT MAX(sortorder) FROM {syllabus_sections} WHERE syllabusid = ?',
                    [$syllabus->id]
                );
                $record = new \stdClass();
                $record->syllabusid = $syllabus->id;
                $record->title = $title;
                $record->content = '';
                $record->contentformat = FORMAT_HTML;
                $record->sectiontype = 'teachingteam';
                $record->sortorder = ($maxorder !== false) ? $maxorder + 1 : 0;
                $record->visible = 1;
                $record->timecreated = $now;
                $record->timemodified = $now;
                $DB->insert_record('syllabus_sections', $record);
            }
        }

        upgrade_mod_savepoint(true, 2026030802, 'syllabus');
    }

    if ($oldversion < 2026031000) {
        // NOTE: This block kept for history; see below for actual table creation.
        // Define table syllabus_revisions.
        $table = new xmldb_table('syllabus_revisions');

        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('syllabusid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('sectionid', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('action', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, null);
        $table->add_field('field', XMLDB_TYPE_CHAR, '50', null, null, null, null);
        $table->add_field('oldvalue', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('newvalue', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');

        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('syllabusid', XMLDB_KEY_FOREIGN, ['syllabusid'], 'syllabus', ['id']);
        $table->add_key('userid', XMLDB_KEY_FOREIGN, ['userid'], 'user', ['id']);

        $table->add_index('syllabusid_timecreated', XMLDB_INDEX_NOTUNIQUE, ['syllabusid', 'timecreated']);
        $table->add_index('sectionid', XMLDB_INDEX_NOTUNIQUE, ['sectionid']);

        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        upgrade_mod_savepoint(true, 2026031000, 'syllabus');
    }

    if ($oldversion < 2026031100) {
        // Add citationstyle and enablecoi columns to syllabus table.
        $table = new xmldb_table('syllabus');

        $field = new xmldb_field('citationstyle', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'apa', 'completionacknowledge');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field('enablecoi', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0', 'citationstyle');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Create syllabus_material_items table.
        $table = new xmldb_table('syllabus_material_items');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('syllabusid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('sectionid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('materialtype', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'other');
        $table->add_field('title', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null);
        $table->add_field('author', XMLDB_TYPE_CHAR, '255', null, null, null, null);
        $table->add_field('description', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('url', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('required', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('sortorder', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('syllabusid', XMLDB_KEY_FOREIGN, ['syllabusid'], 'syllabus', ['id']);
        $table->add_index('sectionid_sortorder', XMLDB_INDEX_NOTUNIQUE, ['sectionid', 'sortorder']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Create syllabus_coi_tags table.
        $table = new xmldb_table('syllabus_coi_tags');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('syllabusid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('sectionid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('presence', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, null);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('syllabusid', XMLDB_KEY_FOREIGN, ['syllabusid'], 'syllabus', ['id']);
        $table->add_index('sectionid_presence', XMLDB_INDEX_UNIQUE, ['sectionid', 'presence']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Create syllabus_bib_entries table.
        $table = new xmldb_table('syllabus_bib_entries');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('syllabusid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('sectionid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('entrytype', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'book');
        $table->add_field('authors', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('title', XMLDB_TYPE_CHAR, '500', null, XMLDB_NOTNULL, null, null);
        $table->add_field('year', XMLDB_TYPE_CHAR, '10', null, null, null, null);
        $table->add_field('publisher', XMLDB_TYPE_CHAR, '255', null, null, null, null);
        $table->add_field('journal', XMLDB_TYPE_CHAR, '255', null, null, null, null);
        $table->add_field('volume', XMLDB_TYPE_CHAR, '20', null, null, null, null);
        $table->add_field('issue', XMLDB_TYPE_CHAR, '20', null, null, null, null);
        $table->add_field('pages', XMLDB_TYPE_CHAR, '50', null, null, null, null);
        $table->add_field('doi', XMLDB_TYPE_CHAR, '255', null, null, null, null);
        $table->add_field('isbn', XMLDB_TYPE_CHAR, '20', null, null, null, null);
        $table->add_field('url', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('edition', XMLDB_TYPE_CHAR, '50', null, null, null, null);
        $table->add_field('editors', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('rawtext', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('sortorder', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('syllabusid', XMLDB_KEY_FOREIGN, ['syllabusid'], 'syllabus', ['id']);
        $table->add_index('sectionid_sortorder', XMLDB_INDEX_NOTUNIQUE, ['sectionid', 'sortorder']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Create syllabus_outcome_items table.
        $table = new xmldb_table('syllabus_outcome_items');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('syllabusid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('sectionid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('shortname', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, null);
        $table->add_field('description', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('bloomlevel', XMLDB_TYPE_CHAR, '30', null, null, null, null);
        $table->add_field('sortorder', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('syllabusid', XMLDB_KEY_FOREIGN, ['syllabusid'], 'syllabus', ['id']);
        $table->add_index('sectionid_sortorder', XMLDB_INDEX_NOTUNIQUE, ['sectionid', 'sortorder']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Create syllabus_assessment_items table.
        $table = new xmldb_table('syllabus_assessment_items');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('syllabusid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('sectionid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('shortname', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, null);
        $table->add_field('description', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('weight', XMLDB_TYPE_INTEGER, '3', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('sortorder', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('syllabusid', XMLDB_KEY_FOREIGN, ['syllabusid'], 'syllabus', ['id']);
        $table->add_index('sectionid_sortorder', XMLDB_INDEX_NOTUNIQUE, ['sectionid', 'sortorder']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Create syllabus_alignment table.
        $table = new xmldb_table('syllabus_alignment');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('syllabusid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('outcomeid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('assessmentid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('syllabusid', XMLDB_KEY_FOREIGN, ['syllabusid'], 'syllabus', ['id']);
        $table->add_key('outcomeid', XMLDB_KEY_FOREIGN, ['outcomeid'], 'syllabus_outcome_items', ['id']);
        $table->add_key('assessmentid', XMLDB_KEY_FOREIGN, ['assessmentid'], 'syllabus_assessment_items', ['id']);
        $table->add_index('outcomeid_assessmentid', XMLDB_INDEX_UNIQUE, ['outcomeid', 'assessmentid']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        upgrade_mod_savepoint(true, 2026031100, 'syllabus');
    }

    if ($oldversion < 2026031200) {
        // Add scheduletheme column to syllabus table.
        $table = new xmldb_table('syllabus');
        $field = new xmldb_field('scheduletheme', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'classic', 'enablecoi');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Add 'Course Schedule' section to all existing syllabus instances.
        $syllabi = $DB->get_records('syllabus', null, '', 'id');
        $now = time();
        $title = get_string('section_schedule', 'syllabus');

        foreach ($syllabi as $syllabus) {
            $exists = $DB->record_exists('syllabus_sections', [
                'syllabusid' => $syllabus->id,
                'sectiontype' => 'schedule',
            ]);
            if (!$exists) {
                $maxorder = $DB->get_field_sql(
                    'SELECT MAX(sortorder) FROM {syllabus_sections} WHERE syllabusid = ?',
                    [$syllabus->id]
                );
                $record = new \stdClass();
                $record->syllabusid = $syllabus->id;
                $record->title = $title;
                $record->content = '';
                $record->contentformat = FORMAT_HTML;
                $record->sectiontype = 'schedule';
                $record->sortorder = ($maxorder !== false) ? $maxorder + 1 : 0;
                $record->visible = 1;
                $record->timecreated = $now;
                $record->timemodified = $now;
                $DB->insert_record('syllabus_sections', $record);
            }
        }

        upgrade_mod_savepoint(true, 2026031200, 'syllabus');
    }

    if ($oldversion < 2026031300) {
        // Add schedule filter fields to syllabus table.
        $table = new xmldb_table('syllabus');

        $field = new xmldb_field('showduedates', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1', 'scheduletheme');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field('showclosedates', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0', 'showduedates');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field('showopendates', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0', 'showclosedates');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field('showtimeline', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0', 'showopendates');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        upgrade_mod_savepoint(true, 2026031300, 'syllabus');
    }

    if ($oldversion < 2026031400) {
        // Widen shortname columns from CHAR(20) to CHAR(255) on outcome and assessment tables.
        $table = new xmldb_table('syllabus_outcome_items');
        $field = new xmldb_field('shortname', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null);
        $dbman->change_field_precision($table, $field);

        $table = new xmldb_table('syllabus_assessment_items');
        $field = new xmldb_field('shortname', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null);
        $dbman->change_field_precision($table, $field);

        upgrade_mod_savepoint(true, 2026031400, 'syllabus');
    }

    if ($oldversion < 2026120700) {
        // The course schedule is now built by this plugin, with group filtering and personal
        // calendar feed URLs. Both filter settings are on for existing syllabi, matching what
        // mod_courseschedule's builder did for them before.
        $table = new xmldb_table('syllabus');

        $field = new xmldb_field('groupaware', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1', 'showtimeline');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field('showpending', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1', 'groupaware');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field('feedsecret', XMLDB_TYPE_CHAR, '64', null, null, null, null, 'showpending');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field('feedtokenversion', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '1', 'feedsecret');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Generated inline: the plugin's classes are not guaranteed to autoload mid-upgrade.
        $ids = $DB->get_fieldset_select('syllabus', 'id', 'feedsecret IS NULL');
        foreach ($ids as $id) {
            $DB->set_field('syllabus', 'feedsecret', bin2hex(random_bytes(32)), ['id' => $id]);
        }

        upgrade_mod_savepoint(true, 2026120700, 'syllabus');
    }

    if ($oldversion < 2026120701) {
        // Assessment descriptions move from plain text to the HTML editor.
        $table = new xmldb_table('syllabus_assessment_items');
        $field = new xmldb_field('descriptionformat', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL, null, '1', 'description');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);

            // Every existing description is plain text: keep its line breaks and escape it, as it was shown before.
            $rs = $DB->get_recordset_select('syllabus_assessment_items', 'description IS NOT NULL', null, '', 'id, description');
            foreach ($rs as $item) {
                if (trim($item->description) === '') {
                    continue;
                }
                $html = '<p>' . nl2br(htmlspecialchars($item->description, ENT_QUOTES, 'UTF-8')) . '</p>';
                $DB->set_field('syllabus_assessment_items', 'description', $html, ['id' => $item->id]);
            }
            $rs->close();
        }

        upgrade_mod_savepoint(true, 2026120701, 'syllabus');
    }

    if ($oldversion < 2026120702) {
        // Each assessment can say what kind it is: quiz, forum, assignment and so on.
        $table = new xmldb_table('syllabus_assessment_items');
        $field = new xmldb_field('assessmenttype', XMLDB_TYPE_CHAR, '30', null, XMLDB_NOTNULL, null, null, 'descriptionformat');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        upgrade_mod_savepoint(true, 2026120702, 'syllabus');
    }

    if ($oldversion < 2026121500) {
        // An assessment can name the course activity it is done in, and carry notes for markers.
        $table = new xmldb_table('syllabus_assessment_items');
        $fields = [
            new xmldb_field('cmid', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'weight'),
            new xmldb_field('markernotes', XMLDB_TYPE_TEXT, null, null, null, null, null, 'cmid'),
            new xmldb_field('markernotesformat', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL, null, '1', 'markernotes'),
        ];
        foreach ($fields as $field) {
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }
        $key = new xmldb_key('cmid', XMLDB_KEY_FOREIGN, ['cmid'], 'course_modules', ['id']);
        $dbman->add_key($table, $key);

        upgrade_mod_savepoint(true, 2026121500, 'syllabus');
    }

    return true;
}
