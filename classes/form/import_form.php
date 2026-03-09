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
 * Import form for mod_syllabus.
 *
 * @package     mod_syllabus
 * @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_syllabus\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Form for importing syllabus sections from another course.
 */
class import_form extends \moodleform {
    /**
     * Define the form elements.
     */
    public function definition(): void {
        $mform = $this->_form;
        $customdata = $this->_customdata;

        $mform->addElement('hidden', 'cmid', $customdata['cmid']);
        $mform->setType('cmid', PARAM_INT);

        // Source syllabus selector.
        $syllabioptions = [];
        foreach ($customdata['syllabi'] as $syllabus) {
            $label = format_string($syllabus->coursename) . ': ' . format_string($syllabus->name) .
                     ' (' . $syllabus->sectioncount . ' ' . get_string('sections') . ')';
            $syllabioptions[$syllabus->id] = $label;
        }

        if (empty($syllabioptions)) {
            $mform->addElement('static', 'nosyllabi', '', get_string('importnosyllabi', 'syllabus'));
            return;
        }

        $mform->addElement('autocomplete', 'sourcesyllabusid', get_string('importsource', 'syllabus'), $syllabioptions);
        $mform->addHelpButton('sourcesyllabusid', 'importsource', 'syllabus');
        $mform->addRule('sourcesyllabusid', null, 'required', null, 'client');

        // Import mode.
        $modeoptions = [
            'merge' => get_string('importmode_merge', 'syllabus'),
            'append' => get_string('importmode_append', 'syllabus'),
            'replace' => get_string('importmode_replace', 'syllabus'),
        ];
        $mform->addElement('select', 'importmode', get_string('importmode', 'syllabus'), $modeoptions);
        $mform->setDefault('importmode', 'merge');
        $mform->addHelpButton('importmode', 'importmode_merge', 'syllabus');

        // Warning for replace mode.
        $mform->addElement(
            'static',
            'replacewarning',
            '',
            '<div class="alert alert-warning d-none" id="import-replace-warning">' .
                get_string('importconfirm_replace', 'syllabus') .
            '</div>'
        );

        // Preview container.
        $mform->addElement('html', '<div id="import-preview-container" class="mb-3"></div>');

        $this->add_action_buttons(true, get_string('importsyllabus', 'syllabus'));
    }

    /**
     * Validate form data.
     *
     * @param array $data The form data.
     * @param array $files The uploaded files.
     * @return array Array of errors.
     */
    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);

        if (empty($data['sourcesyllabusid'])) {
            $errors['sourcesyllabusid'] = get_string('required');
        }

        return $errors;
    }
}
