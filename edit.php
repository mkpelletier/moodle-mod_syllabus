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
 * Section editor for mod_syllabus.
 *
 * @package     mod_syllabus
 * @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');

$cmid = required_param('cmid', PARAM_INT);
$sectionid = optional_param('sectionid', 0, PARAM_INT);
$action = optional_param('action', '', PARAM_ALPHA);

$cm = get_coursemodule_from_id('syllabus', $cmid, 0, false, MUST_EXIST);
$course = $DB->get_record('course', ['id' => $cm->course], '*', MUST_EXIST);
$syllabus = $DB->get_record('syllabus', ['id' => $cm->instance], '*', MUST_EXIST);

require_login($course, true, $cm);

$context = context_module::instance($cm->id);
require_capability('mod/syllabus:edit', $context);

$PAGE->set_url('/mod/syllabus/edit.php', ['cmid' => $cmid]);
$PAGE->set_title(format_string($syllabus->name) . ' - ' . get_string('editsection', 'syllabus'));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_context($context);

$returnurl = new moodle_url('/mod/syllabus/view.php', ['id' => $cmid]);

// Handle actions.
if ($action && confirm_sesskey()) {
    switch ($action) {
        case 'delete':
            if ($sectionid) {
                \mod_syllabus\local\section_manager::delete_section($sectionid);
            }
            redirect($PAGE->url);
            break;

        case 'hide':
            if ($sectionid) {
                \mod_syllabus\local\section_manager::set_visibility($sectionid, false);
            }
            redirect($PAGE->url);
            break;

        case 'show':
            if ($sectionid) {
                \mod_syllabus\local\section_manager::set_visibility($sectionid, true);
            }
            redirect($PAGE->url);
            break;

        case 'moveup':
            if ($sectionid) {
                \mod_syllabus\local\section_manager::move_section($sectionid, 'up');
            }
            redirect($PAGE->url);
            break;

        case 'movedown':
            if ($sectionid) {
                \mod_syllabus\local\section_manager::move_section($sectionid, 'down');
            }
            redirect($PAGE->url);
            break;
    }
}

// Handle section form submission.
// Determine if we're editing a teaching team section (no content editor needed).
$sectiontype = '';
if ($sectionid) {
    $sectiontype = $DB->get_field('syllabus_sections', 'sectiontype', ['id' => $sectionid]);
}

// Count existing structured items for repeat_elements.
$materialcount = 1;
$bibcount = 1;
$outcomecount = 1;
$assessmentcount = 1;
if ($sectionid) {
    if ($sectiontype === 'studymaterials') {
        $items = \mod_syllabus\local\material_manager::get_section_items($sectionid);
        $materialcount = max(count($items), 1);
    } else if ($sectiontype === 'bibliography') {
        $entries = \mod_syllabus\local\bibliography_manager::get_section_entries($sectionid);
        $bibcount = max(count($entries), 1);
    } else if ($sectiontype === 'outcomes') {
        $items = \mod_syllabus\local\alignment_manager::get_section_outcomes($sectionid);
        $outcomecount = max(count($items), 1);
    } else if ($sectiontype === 'assessments') {
        $items = \mod_syllabus\local\alignment_manager::get_section_assessments($sectionid);
        $assessmentcount = max(count($items), 1);
    }
}

$sectionform = new \mod_syllabus\form\section_form(null, [
    'cmid' => $cmid,
    'sectionid' => $sectionid,
    'syllabusid' => $syllabus->id,
    'context' => $context,
    'sectiontype' => $sectiontype,
    'enablecoi' => !empty($syllabus->enablecoi),
    'material_count' => $materialcount,
    'bib_count' => $bibcount,
    'outcome_count' => $outcomecount,
    'assessment_count' => $assessmentcount,
    'outcome_options' => $sectiontype === 'assessments'
        ? \mod_syllabus\local\alignment_manager::outcome_options($syllabus->id) : [],
    'activity_options' => $sectiontype === 'assessments'
        ? \mod_syllabus\local\activity_link::options((int) $course->id) : [],
    'canmarkernotes' => has_capability('mod/syllabus:viewmarkernotes', $context),
]);

if ($sectionform->is_cancelled()) {
    redirect($PAGE->url);
} else if ($data = $sectionform->get_data()) {
    $content = isset($data->content_editor) ? $data->content_editor['text'] : '';
    $contentformat = isset($data->content_editor) ? $data->content_editor['format'] : FORMAT_HTML;

    if (!empty($data->sectionid)) {
        \mod_syllabus\local\section_manager::update_section(
            $data->sectionid,
            $data->title,
            $content,
            $contentformat
        );
        $savesectionid = $data->sectionid;
    } else {
        $savesectionid = \mod_syllabus\local\section_manager::add_section(
            $syllabus->id,
            $data->title,
            $content,
            $contentformat
        );
    }

    // Save CoI tags if enabled.
    if (!empty($syllabus->enablecoi) && $savesectionid) {
        $coitags = [];
        foreach (['teaching', 'social', 'cognitive'] as $presence) {
            if (!empty($data->{'coi_' . $presence})) {
                $coitags[] = $presence;
            }
        }
        \mod_syllabus\local\coi_manager::save_section_tags($syllabus->id, $savesectionid, $coitags);
    }

    // Save structured data for specific section types.
    if ($sectiontype === 'studymaterials' && $savesectionid) {
        $materials = [];
        $repeats = $data->material_repeats ?? 0;
        for ($i = 0; $i < $repeats; $i++) {
            $materials[] = [
                'materialtype' => $data->material_type[$i] ?? 'other',
                'title' => $data->material_title[$i] ?? '',
                'author' => $data->material_author[$i] ?? '',
                'description' => $data->material_description[$i] ?? '',
                'url' => $data->material_url[$i] ?? '',
                'required' => $data->material_required[$i] ?? 0,
            ];
        }
        \mod_syllabus\local\material_manager::save_items_from_form($syllabus->id, $savesectionid, $materials);
    }

    if ($sectiontype === 'bibliography' && $savesectionid) {
        $entries = [];
        $repeats = $data->bib_repeats ?? 0;
        for ($i = 0; $i < $repeats; $i++) {
            $authorsjson = $data->bib_authors_json[$i] ?? '[]';
            // If no JSON provided, parse the text field as "Family, Given; Family, Given".
            if ($authorsjson === '[]' && !empty($data->bib_authors_text[$i])) {
                $authors = [];
                $parts = explode(';', $data->bib_authors_text[$i]);
                foreach ($parts as $part) {
                    $nameparts = array_map('trim', explode(',', $part, 2));
                    $authors[] = [
                        'family' => $nameparts[0] ?? '',
                        'given' => $nameparts[1] ?? '',
                    ];
                }
                $authorsjson = json_encode($authors);
            }
            $entries[] = [
                'entrytype' => $data->bib_entrytype[$i] ?? 'book',
                'authors' => $authorsjson,
                'title' => $data->bib_title[$i] ?? '',
                'year' => $data->bib_year[$i] ?? '',
                'publisher' => $data->bib_publisher[$i] ?? '',
                'journal' => $data->bib_journal[$i] ?? '',
                'volume' => $data->bib_volume[$i] ?? '',
                'issue' => $data->bib_issue[$i] ?? '',
                'pages' => $data->bib_pages[$i] ?? '',
                'doi' => $data->bib_doi[$i] ?? '',
                'isbn' => $data->bib_isbn[$i] ?? '',
                'url' => $data->bib_url[$i] ?? '',
                'edition' => $data->bib_edition[$i] ?? '',
                'rawtext' => $data->bib_rawtext[$i] ?? '',
            ];
        }
        \mod_syllabus\local\bibliography_manager::save_entries_from_form($syllabus->id, $savesectionid, $entries);
    }

    if ($sectiontype === 'outcomes' && $savesectionid) {
        $outcomes = [];
        $repeats = $data->outcome_repeats ?? 0;
        for ($i = 0; $i < $repeats; $i++) {
            $outcomes[] = [
                'id' => $data->outcome_id[$i] ?? 0,
                'shortname' => $data->outcome_shortname[$i] ?? '',
                'description' => $data->outcome_description[$i] ?? '',
                'bloomlevel' => $data->outcome_bloomlevel[$i] ?? '',
            ];
        }
        \mod_syllabus\local\alignment_manager::save_outcomes_from_form($syllabus->id, $savesectionid, $outcomes);
    }

    if ($sectiontype === 'assessments' && $savesectionid) {
        $assessments = [];
        $repeats = $data->assessment_repeats ?? 0;
        for ($i = 0; $i < $repeats; $i++) {
            $assessment = [
                'id' => $data->assessment_id[$i] ?? 0,
                'shortname' => $data->assessment_shortname[$i] ?? '',
                'assessmenttype' => $data->assessment_type[$i] ?? '',
                'description' => $data->assessment_description[$i]['text'] ?? '',
                'descriptionformat' => $data->assessment_description[$i]['format'] ?? FORMAT_HTML,
                'weight' => $data->assessment_weight[$i] ?? 0,
                'cmid' => $data->assessment_cmid[$i] ?? 0,
            ];
            // Only when the form offered the notes; otherwise they are left alone.
            if (has_capability('mod/syllabus:viewmarkernotes', $context)) {
                $assessment['markernotes'] = $data->assessment_markernotes[$i]['text'] ?? '';
                $assessment['markernotesformat'] = $data->assessment_markernotes[$i]['format'] ?? FORMAT_HTML;
            }
            // Only when the form offered the outcomes picker; otherwise existing links are left alone.
            if (!empty(\mod_syllabus\local\alignment_manager::outcome_options($syllabus->id))) {
                $assessment['outcomeids'] = $data->assessment_outcomes[$i] ?? [];
            }
            $assessments[] = $assessment;
        }
        \mod_syllabus\local\alignment_manager::save_assessments_from_form($syllabus->id, $savesectionid, $assessments);
    }

    // Save schedule settings to the syllabus record.
    if ($sectiontype === 'schedule') {
        $syllabus->scheduletheme = $data->scheduletheme ?? 'classic';
        $syllabus->showduedates = !empty($data->showduedates) ? 1 : 0;
        $syllabus->showclosedates = !empty($data->showclosedates) ? 1 : 0;
        $syllabus->showopendates = !empty($data->showopendates) ? 1 : 0;
        $syllabus->showtimeline = !empty($data->showtimeline) ? 1 : 0;
        $syllabus->groupaware = !empty($data->groupaware) ? 1 : 0;
        $syllabus->showpending = !empty($data->showpending) ? 1 : 0;
        $syllabus->timemodified = time();
        $DB->update_record('syllabus', $syllabus);
    }

    redirect($PAGE->url);
}

// If editing an existing section, load its data.
if ($sectionid) {
    $section = \mod_syllabus\local\section_manager::get_section($sectionid);
    $formdata = [
        'sectionid' => $section->id,
        'title' => $section->title,
    ];
    if ($sectiontype !== 'teachingteam' && $sectiontype !== 'schedule') {
        $formdata['content_editor'] = [
            'text' => $section->content,
            'format' => $section->contentformat,
        ];
    }

    // Load CoI tags.
    if (!empty($syllabus->enablecoi)) {
        $coitags = \mod_syllabus\local\coi_manager::get_section_tags($sectionid);
        foreach ($coitags as $presence) {
            $formdata['coi_' . $presence] = 1;
        }
    }

    // Load structured data for specific section types.
    if ($sectiontype === 'studymaterials') {
        $items = array_values(\mod_syllabus\local\material_manager::get_section_items($sectionid));
        foreach ($items as $i => $item) {
            $formdata['material_type'][$i] = $item->materialtype;
            $formdata['material_title'][$i] = $item->title;
            $formdata['material_author'][$i] = $item->author;
            $formdata['material_description'][$i] = $item->description ?? '';
            $formdata['material_url'][$i] = $item->url ?? '';
            $formdata['material_required'][$i] = $item->required;
        }
    } else if ($sectiontype === 'bibliography') {
        $entries = array_values(\mod_syllabus\local\bibliography_manager::get_section_entries($sectionid));
        foreach ($entries as $i => $entry) {
            $formdata['bib_entrytype'][$i] = $entry->entrytype;
            $formdata['bib_title'][$i] = $entry->title;
            // Convert JSON authors back to text representation.
            $authors = json_decode($entry->authors ?? '[]', true);
            $authortext = [];
            foreach ($authors as $author) {
                $authortext[] = ($author['family'] ?? '') . ', ' . ($author['given'] ?? '');
            }
            $formdata['bib_authors_text'][$i] = implode('; ', $authortext);
            $formdata['bib_authors_json'][$i] = $entry->authors ?? '[]';
            $formdata['bib_year'][$i] = $entry->year ?? '';
            $formdata['bib_publisher'][$i] = $entry->publisher ?? '';
            $formdata['bib_journal'][$i] = $entry->journal ?? '';
            $formdata['bib_volume'][$i] = $entry->volume ?? '';
            $formdata['bib_issue'][$i] = $entry->issue ?? '';
            $formdata['bib_pages'][$i] = $entry->pages ?? '';
            $formdata['bib_doi'][$i] = $entry->doi ?? '';
            $formdata['bib_isbn'][$i] = $entry->isbn ?? '';
            $formdata['bib_url'][$i] = $entry->url ?? '';
            $formdata['bib_edition'][$i] = $entry->edition ?? '';
            $formdata['bib_rawtext'][$i] = $entry->rawtext ?? '';
        }
    } else if ($sectiontype === 'outcomes') {
        $items = array_values(\mod_syllabus\local\alignment_manager::get_section_outcomes($sectionid));
        foreach ($items as $i => $item) {
            $formdata['outcome_id'][$i] = $item->id;
            $formdata['outcome_shortname'][$i] = $item->shortname;
            $formdata['outcome_description'][$i] = $item->description ?? '';
            $formdata['outcome_bloomlevel'][$i] = $item->bloomlevel ?? '';
        }
    } else if ($sectiontype === 'assessments') {
        $items = array_values(\mod_syllabus\local\alignment_manager::get_section_assessments($sectionid));
        $linked = \mod_syllabus\local\alignment_manager::get_section_assessment_outcomeids($sectionid);
        foreach ($items as $i => $item) {
            $formdata['assessment_id'][$i] = $item->id;
            $formdata['assessment_outcomes'][$i] = $linked[$item->id] ?? [];
            $formdata['assessment_shortname'][$i] = $item->shortname;
            $formdata['assessment_type'][$i] = $item->assessmenttype ?? '';
            $formdata['assessment_description'][$i] = [
                'text' => $item->description ?? '',
                'format' => $item->descriptionformat ?? FORMAT_HTML,
            ];
            $formdata['assessment_weight'][$i] = $item->weight ?? 0;
            $formdata['assessment_cmid'][$i] = \mod_syllabus\local\activity_link::clean(
                isset($item->cmid) ? (int) $item->cmid : null,
                (int) $course->id
            ) ?? 0;
            $formdata['assessment_markernotes'][$i] = [
                'text' => $item->markernotes ?? '',
                'format' => $item->markernotesformat ?? FORMAT_HTML,
            ];
        }
    } else if ($sectiontype === 'schedule') {
        // Load schedule settings from the syllabus record.
        $formdata['scheduletheme'] = $syllabus->scheduletheme ?? 'classic';
        $formdata['showduedates'] = $syllabus->showduedates ?? 1;
        $formdata['showclosedates'] = $syllabus->showclosedates ?? 0;
        $formdata['showopendates'] = $syllabus->showopendates ?? 0;
        $formdata['showtimeline'] = $syllabus->showtimeline ?? 0;
        $formdata['groupaware'] = $syllabus->groupaware ?? 1;
        $formdata['showpending'] = $syllabus->showpending ?? 1;
    }

    $sectionform->set_data($formdata);
}

// Display the page.
echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('editsection', 'syllabus'));

// Display existing sections with management controls.
$sections = \mod_syllabus\local\section_manager::get_sections($syllabus->id);

if (!empty($sections)) {
    echo html_writer::start_tag('div', ['class' => 'mod-syllabus-section-list mb-4']);
    echo html_writer::start_tag('table', ['class' => 'table table-striped']);
    echo html_writer::start_tag('thead');
    echo html_writer::tag(
        'tr',
        html_writer::tag('th', get_string('sectiontitle', 'syllabus')) .
        html_writer::tag('th', get_string('sectiontype', 'syllabus')) .
        html_writer::tag('th', get_string('sectionvisibility', 'syllabus')) .
        html_writer::tag('th', get_string('actions'))
    );
    echo html_writer::end_tag('thead');
    echo html_writer::start_tag('tbody');

    foreach ($sections as $section) {
        $editurl = new moodle_url($PAGE->url, ['sectionid' => $section->id]);
        $visurl = new moodle_url($PAGE->url, [
            'sectionid' => $section->id,
            'action' => $section->visible ? 'hide' : 'show',
            'sesskey' => sesskey(),
        ]);
        $moveupurl = new moodle_url($PAGE->url, [
            'sectionid' => $section->id,
            'action' => 'moveup',
            'sesskey' => sesskey(),
        ]);
        $movedownurl = new moodle_url($PAGE->url, [
            'sectionid' => $section->id,
            'action' => 'movedown',
            'sesskey' => sesskey(),
        ]);
        $deleteurl = new moodle_url($PAGE->url, [
            'sectionid' => $section->id,
            'action' => 'delete',
            'sesskey' => sesskey(),
        ]);

        $visicon = $section->visible
            ? $OUTPUT->pix_icon('t/hide', get_string('hidesection', 'syllabus'))
            : $OUTPUT->pix_icon('t/show', get_string('showsection', 'syllabus'));
        $vistext = $section->visible ? get_string('visible', 'syllabus') : get_string('hidden', 'syllabus');

        $actions = html_writer::link($editurl, $OUTPUT->pix_icon('t/edit', get_string('editsection', 'syllabus')));
        $actions .= ' ' . html_writer::link($visurl, $visicon);
        $actions .= ' ' . html_writer::link($moveupurl, $OUTPUT->pix_icon('t/up', get_string('movesectionup', 'syllabus')));
        $actions .= ' ' . html_writer::link($movedownurl, $OUTPUT->pix_icon('t/down', get_string('movesectiondown', 'syllabus')));

        if ($section->sectiontype === 'custom') {
            $confirmstr = addslashes_js(get_string('deletesectionconfirm', 'syllabus'));
            $actions .= ' ' . html_writer::link(
                $deleteurl,
                $OUTPUT->pix_icon('t/delete', get_string('deletesection', 'syllabus')),
                ['onclick' => "return confirm('" . $confirmstr . "');"]
            );
        }

        $typename = ($section->sectiontype === 'custom')
            ? get_string('sectiontype_custom', 'syllabus')
            : get_string('section_' . $section->sectiontype, 'syllabus');

        echo html_writer::tag(
            'tr',
            html_writer::tag('td', format_string($section->title)) .
            html_writer::tag('td', $typename) .
            html_writer::tag('td', $vistext) .
            html_writer::tag('td', $actions),
            $section->visible ? [] : ['class' => 'text-muted']
        );
    }

    echo html_writer::end_tag('tbody');
    echo html_writer::end_tag('table');
    echo html_writer::end_tag('div');
}

// Import button.
$importurl = new moodle_url('/mod/syllabus/import.php', ['cmid' => $cmid]);
echo html_writer::tag(
    'div',
    html_writer::link($importurl, get_string('importsyllabus', 'syllabus'), ['class' => 'btn btn-outline-secondary mb-3']),
    ['class' => 'mod-syllabus-import-actions']
);

// Display the form.
echo html_writer::tag('h3', $sectionid ? get_string('editsection', 'syllabus') : get_string('addsection', 'syllabus'));
if ($sectiontype === 'teachingteam') {
    echo html_writer::div(
        get_string('teachingteamauto', 'syllabus'),
        'alert alert-info'
    );
}
if ($sectiontype === 'schedule') {
    echo html_writer::div(
        get_string('scheduleauto', 'syllabus'),
        'alert alert-info'
    );
}
$sectionform->display();

echo html_writer::tag(
    'div',
    html_writer::link($returnurl, get_string('back'), ['class' => 'btn btn-secondary mt-3'])
);

echo $OUTPUT->footer();
