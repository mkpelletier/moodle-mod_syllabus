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
 * Section edit form for mod_syllabus.
 *
 * @package     mod_syllabus
 * @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_syllabus\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Form for editing a syllabus section.
 */
class section_form extends \moodleform {
    /**
     * Define the form elements.
     */
    public function definition(): void {
        global $PAGE;

        $mform = $this->_form;
        $customdata = $this->_customdata;

        $mform->addElement('hidden', 'cmid', $customdata['cmid']);
        $mform->setType('cmid', PARAM_INT);

        $mform->addElement('hidden', 'sectionid', $customdata['sectionid'] ?? 0);
        $mform->setType('sectionid', PARAM_INT);

        $mform->addElement('text', 'title', get_string('sectiontitle', 'syllabus'), ['size' => '64']);
        $mform->setType('title', PARAM_TEXT);
        $mform->addRule('title', null, 'required', null, 'client');
        $mform->addRule('title', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');

        $sectiontype = $customdata['sectiontype'] ?? '';
        $isteachingteam = ($sectiontype === 'teachingteam');
        $isschedule = ($sectiontype === 'schedule');

        // CoI tags (if enabled on this syllabus).
        if (!empty($customdata['enablecoi'])) {
            $mform->addElement('header', 'coiheader', get_string('coi_tags', 'syllabus'));
            $coitypes = \mod_syllabus\local\coi_manager::get_presence_types();
            foreach ($coitypes as $key => $name) {
                $mform->addElement('advcheckbox', 'coi_' . $key, $name);
            }
        }

        // Schedule settings (theme and filter options).
        if ($isschedule) {
            $mform->addElement('header', 'scheduleheader', get_string('section_schedule', 'syllabus'));

            $schedulethemes = \mod_syllabus\local\schedule_renderer::get_theme_options();
            $mform->addElement('select', 'scheduletheme', get_string('scheduletheme', 'syllabus'), $schedulethemes);
            $mform->setDefault('scheduletheme', 'classic');
            $mform->addHelpButton('scheduletheme', 'scheduletheme', 'syllabus');

            $mform->addElement('advcheckbox', 'showduedates', get_string('showduedates', 'syllabus'));
            $mform->addHelpButton('showduedates', 'showduedates', 'syllabus');
            $mform->setDefault('showduedates', 1);

            $mform->addElement('advcheckbox', 'showclosedates', get_string('showclosedates', 'syllabus'));
            $mform->addHelpButton('showclosedates', 'showclosedates', 'syllabus');
            $mform->setDefault('showclosedates', 0);

            $mform->addElement('advcheckbox', 'showopendates', get_string('showopendates', 'syllabus'));
            $mform->addHelpButton('showopendates', 'showopendates', 'syllabus');
            $mform->setDefault('showopendates', 0);

            $mform->addElement('advcheckbox', 'showtimeline', get_string('showtimeline', 'syllabus'));
            $mform->addHelpButton('showtimeline', 'showtimeline', 'syllabus');
            $mform->setDefault('showtimeline', 0);

            $mform->addElement('advcheckbox', 'groupaware', get_string('schedule_groupaware', 'syllabus'));
            $mform->addHelpButton('groupaware', 'schedule_groupaware', 'syllabus');
            $mform->setDefault('groupaware', \mod_syllabus\local\schedule_renderer::default_groupaware());

            $mform->addElement('advcheckbox', 'showpending', get_string('schedule_showpending', 'syllabus'));
            $mform->addHelpButton('showpending', 'schedule_showpending', 'syllabus');
            $mform->setDefault('showpending', \mod_syllabus\local\schedule_renderer::default_showpending());
            $mform->hideIf('showpending', 'groupaware', 'notchecked');
        }

        if (!$isteachingteam && !$isschedule) {
            // Template picker button and container (before the editor).
            $mform->addElement(
                'html',
                '<div class="mb-2">' .
                    '<button type="button" class="btn btn-outline-secondary btn-sm" id="template-browse-btn">' .
                        get_string('browsetemplates', 'syllabus') .
                    '</button>' .
                '</div>' .
                '<div id="template-picker-container"></div>'
            );

            $mform->addElement('editor', 'content_editor', get_string('sectioncontent', 'syllabus'), null, [
                'maxfiles' => EDITOR_UNLIMITED_FILES,
                'noclean' => false,
                'context' => $customdata['context'],
                'subdirs' => false,
            ]);
            $mform->setType('content_editor', PARAM_RAW);

            // Initialise template picker JS.
            $sectionid = $customdata['sectionid'] ?? 0;
            $stype = $sectiontype ?: 'custom';
            $cmid = $customdata['cmid'];
            $PAGE->requires->js_call_amd(
                'mod_syllabus/template_picker',
                'init',
                [$cmid, $sectionid, $stype, 'id_content_editoreditable']
            );
        }

        // Structured data sections for specific types.
        if ($sectiontype === 'studymaterials') {
            $this->add_material_fields($mform, $customdata);
        } else if ($sectiontype === 'bibliography') {
            $this->add_bibliography_fields($mform, $customdata);
        } else if ($sectiontype === 'outcomes') {
            $this->add_outcome_fields($mform, $customdata);
        } else if ($sectiontype === 'assessments') {
            $this->add_assessment_fields($mform, $customdata);
        }

        $this->add_action_buttons(true, get_string('savechanges'));
    }

    /**
     * Add study material item fields.
     *
     * @param \MoodleQuickForm $mform The form.
     * @param array $customdata Custom data.
     */
    private function add_material_fields(\MoodleQuickForm $mform, array $customdata): void {
        $mform->addElement('header', 'materialheader', get_string('section_studymaterials', 'syllabus'));

        $existingcount = $customdata['material_count'] ?? 1;
        $repeatcount = max($existingcount, 1);

        $types = \mod_syllabus\local\material_manager::get_types();

        $this->repeat_elements(
            [
                $mform->createElement('html', '<hr class="mt-2 mb-2">'),
                $mform->createElement('select', 'material_type', get_string('materialtype', 'syllabus'), $types),
                $mform->createElement('text', 'material_title', get_string('materialtitle', 'syllabus'), ['size' => '64']),
                $mform->createElement('text', 'material_author', get_string('materialauthor', 'syllabus'), ['size' => '64']),
                $mform->createElement(
                    'text',
                    'material_description',
                    get_string('materialdescription', 'syllabus'),
                    ['size' => '64']
                ),
                $mform->createElement('text', 'material_url', get_string('materialurl', 'syllabus'), ['size' => '64']),
                $mform->createElement('advcheckbox', 'material_required', get_string('materialrequired', 'syllabus')),
            ],
            $repeatcount,
            [
                'material_type' => ['type' => PARAM_ALPHA, 'helpbutton' => ['materialtype', 'syllabus']],
                'material_title' => ['type' => PARAM_TEXT, 'helpbutton' => ['materialtitle', 'syllabus']],
                'material_author' => ['type' => PARAM_TEXT, 'helpbutton' => ['materialauthor', 'syllabus']],
                'material_description' => ['type' => PARAM_TEXT, 'helpbutton' => ['materialdescription', 'syllabus']],
                'material_url' => ['type' => PARAM_URL, 'helpbutton' => ['materialurl', 'syllabus']],
                'material_required' => ['helpbutton' => ['materialrequired', 'syllabus']],
            ],
            'material_repeats',
            'material_add',
            1,
            get_string('addmaterial', 'syllabus'),
            true
        );
    }

    /**
     * Add bibliography entry fields.
     *
     * @param \MoodleQuickForm $mform The form.
     * @param array $customdata Custom data.
     */
    private function add_bibliography_fields(\MoodleQuickForm $mform, array $customdata): void {
        $mform->addElement('header', 'bibheader', get_string('section_bibliography', 'syllabus'));

        $existingcount = $customdata['bib_count'] ?? 1;
        $repeatcount = max($existingcount, 1);

        $entrytypes = \mod_syllabus\local\bibliography_manager::get_entry_types();

        $this->repeat_elements(
            [
                $mform->createElement('html', '<hr class="mt-2 mb-2">'),
                $mform->createElement('select', 'bib_entrytype', get_string('bibentrytype', 'syllabus'), $entrytypes),
                $mform->createElement('text', 'bib_title', get_string('bibtitle', 'syllabus'), ['size' => '64']),
                $mform->createElement('text', 'bib_authors_text', get_string('bibauthors', 'syllabus'), ['size' => '64']),
                $mform->createElement('hidden', 'bib_authors_json', '[]'),
                $mform->createElement('text', 'bib_year', get_string('bibyear', 'syllabus'), ['size' => '10']),
                $mform->createElement('text', 'bib_publisher', get_string('bibpublisher', 'syllabus'), ['size' => '40']),
                $mform->createElement('text', 'bib_journal', get_string('bibjournal', 'syllabus'), ['size' => '40']),
                $mform->createElement('text', 'bib_volume', get_string('bibvolume', 'syllabus'), ['size' => '10']),
                $mform->createElement('text', 'bib_issue', get_string('bibissue', 'syllabus'), ['size' => '10']),
                $mform->createElement('text', 'bib_pages', get_string('bibpages', 'syllabus'), ['size' => '20']),
                $mform->createElement('text', 'bib_doi', get_string('bibdoi', 'syllabus'), ['size' => '40']),
                $mform->createElement('text', 'bib_isbn', get_string('bibisbn', 'syllabus'), ['size' => '20']),
                $mform->createElement('text', 'bib_url', get_string('biburl', 'syllabus'), ['size' => '64']),
                $mform->createElement('text', 'bib_edition', get_string('bibedition', 'syllabus'), ['size' => '20']),
                $mform->createElement('textarea', 'bib_rawtext', get_string('bibrawtext', 'syllabus'), ['rows' => 2, 'cols' => 64]),
            ],
            $repeatcount,
            [
                'bib_entrytype' => ['type' => PARAM_ALPHA, 'helpbutton' => ['bibentrytype', 'syllabus']],
                'bib_title' => ['type' => PARAM_TEXT, 'helpbutton' => ['bibtitle', 'syllabus']],
                'bib_authors_text' => ['type' => PARAM_TEXT, 'helpbutton' => ['bibauthors', 'syllabus']],
                'bib_authors_json' => ['type' => PARAM_RAW],
                'bib_year' => ['type' => PARAM_TEXT, 'helpbutton' => ['bibyear', 'syllabus']],
                'bib_publisher' => ['type' => PARAM_TEXT, 'helpbutton' => ['bibpublisher', 'syllabus']],
                'bib_journal' => ['type' => PARAM_TEXT, 'helpbutton' => ['bibjournal', 'syllabus']],
                'bib_volume' => ['type' => PARAM_TEXT, 'helpbutton' => ['bibvolume', 'syllabus']],
                'bib_issue' => ['type' => PARAM_TEXT, 'helpbutton' => ['bibissue', 'syllabus']],
                'bib_pages' => ['type' => PARAM_TEXT, 'helpbutton' => ['bibpages', 'syllabus']],
                'bib_doi' => ['type' => PARAM_TEXT, 'helpbutton' => ['bibdoi', 'syllabus']],
                'bib_isbn' => ['type' => PARAM_TEXT, 'helpbutton' => ['bibisbn', 'syllabus']],
                'bib_url' => ['type' => PARAM_URL, 'helpbutton' => ['biburl', 'syllabus']],
                'bib_edition' => ['type' => PARAM_TEXT, 'helpbutton' => ['bibedition', 'syllabus']],
                'bib_rawtext' => ['type' => PARAM_TEXT, 'helpbutton' => ['bibrawtext', 'syllabus']],
            ],
            'bib_repeats',
            'bib_add',
            1,
            get_string('addbibentry', 'syllabus'),
            true
        );
    }

    /**
     * Add outcome item fields for alignment matrix.
     *
     * @param \MoodleQuickForm $mform The form.
     * @param array $customdata Custom data.
     */
    private function add_outcome_fields(\MoodleQuickForm $mform, array $customdata): void {
        $mform->addElement('header', 'outcomeheader', get_string('addoutcome', 'syllabus'));
        $mform->addElement('static', 'outcomelinkhint', '', get_string('outcomelinkhint', 'syllabus'));

        $existingcount = $customdata['outcome_count'] ?? 1;
        $repeatcount = max($existingcount, 1);

        $bloomlevels = ['', 'remember', 'understand', 'apply', 'analyse', 'evaluate', 'create'];
        $bloomoptions = ['' => ''];
        foreach ($bloomlevels as $level) {
            if ($level !== '') {
                $bloomoptions[$level] = get_string('bloom_' . $level, 'syllabus');
            }
        }

        $this->repeat_elements(
            [
                $mform->createElement('html', '<hr class="mt-2 mb-2">'),
                $mform->createElement('hidden', 'outcome_id', 0),
                $mform->createElement('text', 'outcome_shortname', get_string('outcomeshortname', 'syllabus'), ['size' => '10']),
                $mform->createElement(
                    'textarea',
                    'outcome_description',
                    get_string('outcomedescription', 'syllabus'),
                    ['rows' => 2, 'cols' => 64]
                ),
                $mform->createElement('select', 'outcome_bloomlevel', get_string('outcomebloomlevel', 'syllabus'), $bloomoptions),
            ],
            $repeatcount,
            [
                'outcome_id' => ['type' => PARAM_INT],
                'outcome_shortname' => ['type' => PARAM_TEXT, 'helpbutton' => ['outcomeshortname', 'syllabus']],
                'outcome_description' => ['type' => PARAM_TEXT, 'helpbutton' => ['outcomedescription', 'syllabus']],
                'outcome_bloomlevel' => ['type' => PARAM_ALPHA, 'helpbutton' => ['outcomebloomlevel', 'syllabus']],
            ],
            'outcome_repeats',
            'outcome_add',
            1,
            get_string('addoutcome', 'syllabus'),
            true
        );
    }

    /**
     * Add assessment item fields for alignment matrix.
     *
     * @param \MoodleQuickForm $mform The form.
     * @param array $customdata Custom data.
     */
    private function add_assessment_fields(\MoodleQuickForm $mform, array $customdata): void {
        $mform->addElement('header', 'assessmentheader', get_string('section_assessments', 'syllabus'));

        $existingcount = $customdata['assessment_count'] ?? 1;
        $repeatcount = max($existingcount, 1);

        $outcomeoptions = $customdata['outcome_options'] ?? [];
        if (empty($outcomeoptions)) {
            $mform->addElement('static', 'assessmentoutcomesnone', '', get_string('assessmentoutcomes_none', 'syllabus'));
        }

        $elements = [
            $mform->createElement('html', '<hr class="mt-2 mb-2">'),
            $mform->createElement('hidden', 'assessment_id', 0),
            $mform->createElement(
                'text',
                'assessment_shortname',
                get_string('assessmentshortname', 'syllabus'),
                ['size' => '30']
            ),
            $mform->createElement(
                'select',
                'assessment_cmid',
                get_string('assessmentactivity', 'syllabus'),
                $customdata['activity_options'] ?? [0 => get_string('assessmentactivity_none', 'syllabus')]
            ),
            $mform->createElement(
                'select',
                'assessment_type',
                get_string('assessmenttype', 'syllabus'),
                \mod_syllabus\local\assessment_types::options()
            ),
            $mform->createElement(
                'editor',
                'assessment_description',
                get_string('assessmentdescription', 'syllabus'),
                ['rows' => 6],
                [
                    'context' => $customdata['context'] ?? null,
                    'maxfiles' => 0,
                    'noclean' => false,
                    'autosave' => false,
                ]
            ),
        ];
        if (!empty($customdata['canmarkernotes'])) {
            $elements[] = $mform->createElement(
                'editor',
                'assessment_markernotes',
                get_string('assessmentmarkernotes', 'syllabus'),
                ['rows' => 4],
                [
                    'context' => $customdata['context'] ?? null,
                    'maxfiles' => 0,
                    'noclean' => false,
                    'autosave' => false,
                ]
            );
        }
        $elements[] = $mform->createElement(
            'text',
            'assessment_weight',
            get_string('assessmentweight', 'syllabus'),
            ['size' => '5']
        );
        if (!empty($outcomeoptions)) {
            $elements[] = $mform->createElement(
                'autocomplete',
                'assessment_outcomes',
                get_string('assessmentoutcomes', 'syllabus'),
                $outcomeoptions,
                ['multiple' => true, 'noselectionstring' => get_string('assessmentoutcomes_noselection', 'syllabus')]
            );
        }

        $this->repeat_elements(
            $elements,
            $repeatcount,
            [
                'assessment_id' => ['type' => PARAM_INT],
                'assessment_outcomes' => ['type' => PARAM_INT, 'helpbutton' => ['assessmentoutcomes', 'syllabus']],
                'assessment_shortname' => ['type' => PARAM_TEXT, 'helpbutton' => ['assessmentshortname', 'syllabus']],
                'assessment_type' => ['type' => PARAM_ALPHA, 'helpbutton' => ['assessmenttype', 'syllabus']],
                'assessment_description' => ['type' => PARAM_RAW, 'helpbutton' => ['assessmentdescription', 'syllabus']],
                'assessment_cmid' => ['type' => PARAM_INT, 'helpbutton' => ['assessmentactivity', 'syllabus']],
                'assessment_markernotes' => ['type' => PARAM_RAW, 'helpbutton' => ['assessmentmarkernotes', 'syllabus']],
                'assessment_weight' => ['type' => PARAM_INT, 'helpbutton' => ['assessmentweight', 'syllabus']],
            ],
            'assessment_repeats',
            'assessment_add',
            1,
            get_string('addassessment', 'syllabus'),
            true
        );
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

        if (empty(trim($data['title']))) {
            $errors['title'] = get_string('required');
        }

        // An activity is done for one assessment only.
        $seen = [];
        foreach ((array) ($data['assessment_cmid'] ?? []) as $i => $cmid) {
            $cmid = (int) $cmid;
            if (!$cmid) {
                continue;
            }
            if (isset($seen[$cmid])) {
                $errors["assessment_cmid[$i]"] = get_string('assessmentactivity_twice', 'syllabus');
            }
            $seen[$cmid] = true;
        }

        return $errors;
    }
}
