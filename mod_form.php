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
 * The mod_syllabus instance configuration form.
 *
 * @package     mod_syllabus
 * @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/course/moodleform_mod.php');

/**
 * Module instance settings form.
 */
class mod_syllabus_mod_form extends moodleform_mod {
    /**
     * Defines forms elements.
     */
    public function definition(): void {
        $mform = $this->_form;

        // General section.
        $mform->addElement('header', 'general', get_string('general', 'form'));

        $mform->addElement('text', 'name', get_string('syllabusname', 'syllabus'), ['size' => '64']);
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', null, 'required', null, 'client');
        $mform->addRule('name', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');
        $mform->addHelpButton('name', 'syllabusname', 'syllabus');

        $this->standard_intro_elements();

        // Display settings.
        $mform->addElement('header', 'displaysettings', get_string('syllabussettings', 'syllabus'));

        $displayoptions = [
            'standard' => get_string('displaystyle_standard', 'syllabus'),
            'modal' => get_string('displaystyle_modal', 'syllabus'),
            'inline' => get_string('displaystyle_inline', 'syllabus'),
            'accordion' => get_string('displaystyle_accordion', 'syllabus'),
            'cards' => get_string('displaystyle_cards', 'syllabus'),
            'sidebar' => get_string('displaystyle_sidebar', 'syllabus'),
        ];
        $mform->addElement('select', 'displaystyle', get_string('displaystyle', 'syllabus'), $displayoptions);
        $mform->setDefault('displaystyle', get_config('mod_syllabus', 'defaultdisplaystyle') ?: 'standard');
        $mform->addHelpButton('displaystyle', 'displaystyle', 'syllabus');

        $taboptions = [
            'tabs' => get_string('tabstyle_tabs', 'syllabus'),
            'pills' => get_string('tabstyle_pills', 'syllabus'),
        ];
        $mform->addElement('select', 'tabstyle', get_string('tabstyle', 'syllabus'), $taboptions);
        $mform->setDefault('tabstyle', get_config('mod_syllabus', 'defaulttabstyle') ?: 'tabs');
        $mform->addHelpButton('tabstyle', 'tabstyle', 'syllabus');

        // Pedagogical settings.
        $mform->addElement('header', 'pedagogicalsettings', get_string('citationstyle', 'syllabus'));

        $citationoptions = \mod_syllabus\local\bibliography_manager::get_citation_styles();
        $mform->addElement('select', 'citationstyle', get_string('citationstyle', 'syllabus'), $citationoptions);
        $mform->setDefault('citationstyle', 'apa');
        $mform->addHelpButton('citationstyle', 'citationstyle', 'syllabus');

        $mform->addElement('advcheckbox', 'enablecoi', get_string('enablecoi', 'syllabus'));
        $mform->addHelpButton('enablecoi', 'enablecoi', 'syllabus');
        $mform->setDefault('enablecoi', 0);

        // Completion settings.
        $mform->addElement('header', 'completionsettings', get_string('completionacknowledge', 'syllabus'));

        $mform->addElement(
            'advcheckbox',
            'completionacknowledge',
            get_string('completionacknowledge', 'syllabus')
        );
        $mform->addHelpButton('completionacknowledge', 'completionacknowledge', 'syllabus');

        // Standard elements.
        $this->standard_coursemodule_elements();
        $this->add_action_buttons();
    }

    /**
     * Enforce validation rules here.
     *
     * @param array $data Array of form data.
     * @param array $files Array of uploaded files.
     * @return array Array of errors.
     */
    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);
        return $errors;
    }
}
