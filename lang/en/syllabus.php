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
 * English language strings for mod_syllabus.
 *
 * @package     mod_syllabus
 * @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$string['pluginname'] = 'Syllabus';
$string['modulename'] = 'Syllabus';
$string['modulenameplural'] = 'Syllabi';
$string['pluginadministration'] = 'Syllabus administration';
$string['syllabusname'] = 'Syllabus name';
$string['syllabusname_help'] = 'The name of this syllabus as it will appear in the course.';
$string['syllabussettings'] = 'Syllabus settings';

// Capabilities.
$string['syllabus:addinstance'] = 'Add a new syllabus';
$string['syllabus:view'] = 'View syllabus';
$string['syllabus:edit'] = 'Edit syllabus sections';
$string['syllabus:managesections'] = 'Manage syllabus sections';
$string['syllabus:viewhistory'] = 'View revision history';

// Mod purpose.
$string['modpurpose'] = 'Content';

// Display styles.
$string['displaystyle'] = 'Display style';
$string['displaystyle_help'] = 'Choose how the syllabus is displayed to students.<br><br><strong>Standard page</strong> – Opens as a full Moodle page with tabbed navigation between sections.<br><strong>Modal overlay</strong> – Opens in a large animated overlay on the course page without navigating away.<br><strong>Inline in course</strong> – Renders the syllabus content directly within the course section, with no click required.<br><strong>Accordion</strong> – Stacks all sections vertically; students expand one section at a time.<br><strong>Card tiles</strong> – Displays sections as clickable card tiles that reveal their content.<br><strong>Floating sidebar</strong> – Adds a persistent tab on the left edge of every course page. Clicking the tab opens a slide-out panel with the full syllabus.';
$string['displaystyle_standard'] = 'Standard page';
$string['displaystyle_modal'] = 'Modal overlay';
$string['displaystyle_inline'] = 'Inline in course';
$string['displaystyle_accordion'] = 'Accordion';
$string['displaystyle_cards'] = 'Card tiles';
$string['displaystyle_sidebar'] = 'Floating sidebar';

// Floating sidebar.
$string['sidebar_open'] = 'Open syllabus';
$string['sidebar_close'] = 'Close syllabus panel';
$string['sidebar_tablabel'] = 'Syllabus';

// Tab styles.
$string['tabstyle'] = 'Navigation style';
$string['tabstyle_help'] = 'Choose tabs or pills for section navigation.';
$string['tabstyle_tabs'] = 'Tabs';
$string['tabstyle_pills'] = 'Pills';

// Dark mode.
$string['toggledarkmode'] = 'Toggle dark mode';

// Default section titles.
$string['section_introduction'] = 'Introduction';
$string['section_outcomes'] = 'Outcomes';
$string['section_studymaterials'] = 'Study Materials';
$string['section_assessments'] = 'Assessments';
$string['section_bibliography'] = 'Bibliography';
$string['section_teachingteam'] = 'Teaching Team';
$string['section_schedule'] = 'Course Schedule';

// Course schedule.
$string['scheduleauto'] = 'This section is automatically populated from course activity dates. You can edit the title, but the content is generated dynamically from due dates in this course.';
$string['scheduletheme'] = 'Schedule theme';
$string['scheduletheme_help'] = 'Choose the visual theme for the course schedule section. This determines the styling of the date timeline displayed to students.';
$string['scheduletheme_classic'] = 'Classic';
$string['scheduletheme_dark'] = 'Dark';
$string['scheduletheme_minimal'] = 'Minimal';
$string['scheduletheme_streaming'] = 'Streaming';
$string['scheduletheme_academic'] = 'Academic';
$string['scheduletheme_colorful'] = 'Colorful';
$string['schedule_nocourseschedule'] = 'The Course Schedule plugin (mod_courseschedule) must be installed to display the course schedule in the syllabus.';
$string['schedule_empty'] = 'No scheduled dates found for this course.';
$string['showduedates'] = 'Show due dates';
$string['showduedates_help'] = 'Display activity due dates in the course schedule.';
$string['showclosedates'] = 'Show close dates';
$string['showclosedates_help'] = 'Display activity close dates in the course schedule.';
$string['showopendates'] = 'Show open dates';
$string['showopendates_help'] = 'Display activity open dates in the course schedule.';
$string['showtimeline'] = 'Show reminders/timeline';
$string['showtimeline_help'] = 'Display timeline reminders in the course schedule.';
$string['schedule_exportics'] = 'Export to calendar (ICS)';
$string['schedule_exportics_help'] = 'Download an ICS file to import the course schedule into your calendar application.';

// Teaching team.
$string['noteachingteam'] = 'No teaching staff are currently assigned to this course.';
$string['contactteacher'] = 'Message';
$string['viewprofile'] = 'Profile';
$string['teachingteamauto'] = 'This section is automatically populated from the course enrolments. You can edit the title, but the content is generated dynamically.';

// Section management.
$string['addsection'] = 'Add section';
$string['deletesection'] = 'Delete section';
$string['deletesectionconfirm'] = 'Are you sure you want to delete this section? This action cannot be undone.';
$string['editsection'] = 'Edit section';
$string['hidesection'] = 'Hide section';
$string['showsection'] = 'Show section';
$string['movesectionup'] = 'Move section up';
$string['movesectiondown'] = 'Move section down';
$string['sectiontitle'] = 'Section title';
$string['sectioncontent'] = 'Section content';
$string['sectiontype'] = 'Section type';
$string['sectiontype_custom'] = 'Custom';
$string['nosections'] = 'No sections have been added to this syllabus yet.';
$string['sectionvisibility'] = 'Visibility';
$string['visible'] = 'Visible';
$string['hidden'] = 'Hidden';

// Bloom's taxonomy.
$string['bloomverbs'] = 'Bloom\'s taxonomy verbs';
$string['bloomverbs_help'] = 'Select verbs from Bloom\'s taxonomy to structure your learning outcomes.';
$string['bloom_remember'] = 'Remember';
$string['bloom_understand'] = 'Understand';
$string['bloom_apply'] = 'Apply';
$string['bloom_analyse'] = 'Analyse';
$string['bloom_evaluate'] = 'Evaluate';
$string['bloom_create'] = 'Create';
$string['bloom_remember_verbs'] = 'Define, Describe, Identify, Label, List, Match, Name, Recall, Recognise, State';
$string['bloom_understand_verbs'] = 'Classify, Compare, Discuss, Distinguish, Explain, Illustrate, Interpret, Paraphrase, Summarise';
$string['bloom_apply_verbs'] = 'Apply, Demonstrate, Execute, Implement, Operate, Solve, Use';
$string['bloom_analyse_verbs'] = 'Analyse, Categorise, Compare, Contrast, Deconstruct, Differentiate, Examine, Organise';
$string['bloom_evaluate_verbs'] = 'Appraise, Argue, Assess, Critique, Defend, Evaluate, Judge, Justify, Support';
$string['bloom_create_verbs'] = 'Assemble, Compose, Construct, Create, Design, Develop, Formulate, Produce, Write';

// Completion.
$string['completionacknowledge'] = 'Require syllabus acknowledgement';
$string['completionacknowledge_help'] = 'Students must acknowledge they have read the syllabus to complete this activity.';
$string['acknowledgesyllabus'] = 'I have read and understand the syllabus';
$string['syllabusacknowledged'] = 'Syllabus acknowledged';
$string['completiondetail:acknowledge'] = 'Acknowledge syllabus';
$string['assessmentcomplete'] = 'Complete';
$string['assessmentincomplete'] = 'Incomplete';

// PDF export.
$string['exportpdf'] = 'Export as PDF';
$string['exportpdf_help'] = 'Download a clean, printable PDF version of this syllabus.';
$string['printview'] = 'Print view';

// Search.
$string['searchsyllabus'] = 'Search syllabus...';
$string['searchnoresults'] = 'No results found.';
$string['searchresults'] = 'Search results';

// View.
$string['viewsyllabus'] = 'View';
$string['syllabusfor'] = 'Syllabus for {$a}';
$string['lastmodified'] = 'Last modified: {$a}';

// Events.
$string['eventcoursemoduleviewed'] = 'Syllabus viewed';
$string['eventsyllabusacknowledged'] = 'Syllabus acknowledged';

// Errors.
$string['errornosyllabus'] = 'No syllabus instance found.';
$string['errornopermission'] = 'You do not have permission to perform this action.';

// Revision history.
$string['revisionhistory'] = 'Revision history';
$string['revisionhistory_help'] = 'View a complete log of changes made to this syllabus for accreditation auditing.';
$string['revisionentries'] = 'entries';
$string['revision_created'] = 'Created';
$string['revision_updated'] = 'Updated';
$string['revision_deleted'] = 'Deleted';
$string['revision_reordered'] = 'Reordered';
$string['revision_visibility'] = 'Visibility changed';
$string['revision_imported'] = 'Imported';
$string['revision_template_applied'] = 'Template applied';
$string['revision_field_title'] = 'title';
$string['revision_field_content'] = 'content';
$string['revision_field_sortorder'] = 'sort order';
$string['revision_field_visible'] = 'visibility';
$string['revision_oldvalue'] = 'Previous value';
$string['revision_newvalue'] = 'New value';
$string['revision_nohistory'] = 'No revision history found.';
$string['revision_filter_section'] = 'Filter by section';
$string['revision_filter_allsections'] = 'All sections';

// Import.
$string['importsyllabus'] = 'Import syllabus';
$string['importsyllabus_help'] = 'Copy sections from another syllabus into this one.';
$string['importsource'] = 'Source syllabus';
$string['importsource_help'] = 'Select the syllabus to import sections from.';
$string['importmode'] = 'Import mode';
$string['importmode_replace'] = 'Replace all sections';
$string['importmode_replace_help'] = 'Delete all existing sections and replace with the imported ones.';
$string['importmode_append'] = 'Append sections';
$string['importmode_append_help'] = 'Add imported sections after the existing ones.';
$string['importmode_merge'] = 'Merge sections';
$string['importmode_merge_help'] = 'Update existing sections of the same type and append new ones.';
$string['importconfirm_replace'] = 'Warning: This will permanently delete all current sections. This action cannot be undone.';
$string['importsuccess'] = 'Syllabus sections imported successfully.';
$string['importnosyllabi'] = 'No other syllabi are available for import.';

// Section templates.
$string['templates'] = 'Section templates';
$string['templates_help'] = 'Start with a pre-built content template to save time.';
$string['browsetemplates'] = 'Browse templates';
$string['applytemplate'] = 'Apply template';
$string['applytemplate_confirm'] = 'This will replace the current content. Continue?';
$string['templatepreview'] = 'Template preview';
$string['notemplates'] = 'No templates available for this section type.';
$string['templatenotfound'] = 'The requested template was not found.';

// Built-in template names and descriptions.
$string['template_introduction_standard'] = 'Standard introduction';
$string['template_introduction_standard_desc'] = 'Course overview with purpose, prerequisites, and delivery mode.';
$string['template_introduction_standard_content'] = '<h3>Course Overview</h3>
<p>[Provide a brief overview of the course, its purpose, and what students can expect to learn.]</p>
<h3>Prerequisites</h3>
<p>[List any prerequisite knowledge, courses, or skills required.]</p>
<h3>Mode of Delivery</h3>
<p>[Describe how the course is delivered: online, face-to-face, blended, etc.]</p>
<h3>Course Duration</h3>
<p>[Specify the duration and credit hours.]</p>';

$string['template_introduction_accreditation'] = 'Accreditation introduction';
$string['template_introduction_accreditation_desc'] = 'Introduction with accreditation details, credit value, and NQF level.';
$string['template_introduction_accreditation_content'] = '<h3>Course Overview</h3>
<p>[Provide a brief overview of the course, its purpose, and what students can expect to learn.]</p>
<h3>Accreditation Details</h3>
<table class="table table-bordered">
<tbody>
<tr><th>Accreditation Body</th><td>[e.g. CHE, SAQA]</td></tr>
<tr><th>NQF Level</th><td>[e.g. Level 7]</td></tr>
<tr><th>Credit Value</th><td>[e.g. 12 credits]</td></tr>
<tr><th>Module Code</th><td>[e.g. THE401]</td></tr>
</tbody>
</table>
<h3>Prerequisites</h3>
<p>[List any prerequisite knowledge, courses, or skills required.]</p>
<h3>Mode of Delivery</h3>
<p>[Describe how the course is delivered: online, face-to-face, blended, etc.]</p>';

$string['template_outcomes_blooms'] = 'Bloom\'s taxonomy outcomes';
$string['template_outcomes_blooms_desc'] = 'Learning outcomes scaffolded by Bloom\'s cognitive levels with verb suggestions.';
$string['template_outcomes_blooms_content'] = '<p>On successful completion of this module, students will be able to:</p>
<h4>Remember &amp; Understand</h4>
<ul>
<li>[Define/Describe/Explain...] [concept].</li>
<li>[Identify/Classify/Summarise...] [concept].</li>
</ul>
<h4>Apply &amp; Analyse</h4>
<ul>
<li>[Apply/Demonstrate/Analyse/Compare...] [concept] in [context].</li>
<li>[Examine/Differentiate/Organise...] [concept].</li>
</ul>
<h4>Evaluate &amp; Create</h4>
<ul>
<li>[Evaluate/Critique/Justify...] [concept] in relation to [context].</li>
<li>[Design/Construct/Formulate...] [concept] to [purpose].</li>
</ul>';

$string['template_outcomes_simple'] = 'Simple outcomes list';
$string['template_outcomes_simple_desc'] = 'A numbered list of learning outcomes.';
$string['template_outcomes_simple_content'] = '<p>On completion of this course, students will be able to:</p>
<ol>
<li>[Learning outcome 1]</li>
<li>[Learning outcome 2]</li>
<li>[Learning outcome 3]</li>
<li>[Learning outcome 4]</li>
<li>[Learning outcome 5]</li>
</ol>';

$string['template_studymaterials_structured'] = 'Structured study materials';
$string['template_studymaterials_structured_desc'] = 'Prescribed and recommended resources organised by type.';
$string['template_studymaterials_structured_content'] = '<h3>Prescribed Textbooks</h3>
<ul>
<li>[Author, A. A. (Year). <em>Title of textbook</em>. Publisher.]</li>
</ul>
<h3>Recommended Reading</h3>
<ul>
<li>[Author, B. B. (Year). <em>Title of book</em>. Publisher.]</li>
</ul>
<h3>Journal Articles</h3>
<ul>
<li>[Author, C. C. (Year). Title of article. <em>Journal Name</em>, Volume(Issue), pages.]</li>
</ul>
<h3>Online Resources</h3>
<ul>
<li>[Description of resource and access instructions.]</li>
</ul>';

$string['template_assessments_table'] = 'Assessment table';
$string['template_assessments_table_desc'] = 'Assessment summary table with tasks, weights, and due dates.';
$string['template_assessments_table_content'] = '<table class="table table-bordered">
<thead>
<tr>
<th>Assessment Task</th>
<th>Weight</th>
<th>Due Date</th>
<th>Description</th>
</tr>
</thead>
<tbody>
<tr>
<td>[Assignment 1]</td>
<td>[20%]</td>
<td>[Date]</td>
<td>[Brief description of the task and requirements.]</td>
</tr>
<tr>
<td>[Assignment 2]</td>
<td>[30%]</td>
<td>[Date]</td>
<td>[Brief description of the task and requirements.]</td>
</tr>
<tr>
<td>[Examination]</td>
<td>[50%]</td>
<td>[Date]</td>
<td>[Brief description of the exam format and coverage.]</td>
</tr>
</tbody>
</table>
<p><strong>Pass mark:</strong> [e.g. 50%]</p>
<p><strong>Submission method:</strong> [e.g. Online via Moodle assignment submission]</p>';

$string['template_assessments_rubric'] = 'Assessment with rubrics';
$string['template_assessments_rubric_desc'] = 'Assessment tasks with criteria and rubric scaffolding.';
$string['template_assessments_rubric_content'] = '<h3>Assessment 1: [Title]</h3>
<p><strong>Weight:</strong> [%] | <strong>Due:</strong> [Date]</p>
<p>[Description of the assessment task.]</p>
<h4>Assessment Criteria</h4>
<table class="table table-bordered">
<thead>
<tr>
<th>Criterion</th>
<th>Excellent (80-100%)</th>
<th>Good (60-79%)</th>
<th>Adequate (50-59%)</th>
<th>Inadequate (0-49%)</th>
</tr>
</thead>
<tbody>
<tr>
<td>[Criterion 1]</td>
<td>[Description]</td>
<td>[Description]</td>
<td>[Description]</td>
<td>[Description]</td>
</tr>
<tr>
<td>[Criterion 2]</td>
<td>[Description]</td>
<td>[Description]</td>
<td>[Description]</td>
<td>[Description]</td>
</tr>
</tbody>
</table>';

$string['template_bibliography_apa'] = 'APA 7th edition bibliography';
$string['template_bibliography_apa_desc'] = 'Reference list template with APA 7th edition formatting examples.';
$string['template_bibliography_apa_content'] = '<h3>Reference List</h3>
<p><em>Formatted in APA 7th edition style.</em></p>
<h4>Books</h4>
<p class="ms-4" style="text-indent: -2em; padding-left: 2em;">Author, A. A. (Year). <em>Title of work: Capital letter also for subtitle</em>. Publisher. https://doi.org/xxxxx</p>
<p class="ms-4" style="text-indent: -2em; padding-left: 2em;">Author, B. B., &amp; Author, C. C. (Year). <em>Title of work</em> (Edition). Publisher.</p>
<h4>Journal Articles</h4>
<p class="ms-4" style="text-indent: -2em; padding-left: 2em;">Author, D. D. (Year). Title of article. <em>Title of Periodical</em>, <em>Volume</em>(Issue), page range. https://doi.org/xxxxx</p>
<h4>Online Sources</h4>
<p class="ms-4" style="text-indent: -2em; padding-left: 2em;">Author, E. E. (Year, Month Day). <em>Title of page</em>. Site Name. URL</p>';

$string['template_bibliography_harvard'] = 'Harvard bibliography';
$string['template_bibliography_harvard_desc'] = 'Reference list template with Harvard formatting examples.';
$string['template_bibliography_harvard_content'] = '<h3>Reference List</h3>
<p><em>Formatted in Harvard style.</em></p>
<h4>Books</h4>
<p class="ms-4" style="text-indent: -2em; padding-left: 2em;">Author, A.A. Year. <em>Title of work: Subtitle</em>. Place: Publisher.</p>
<p class="ms-4" style="text-indent: -2em; padding-left: 2em;">Author, B.B. and Author, C.C. Year. <em>Title of work</em>. Edition. Place: Publisher.</p>
<h4>Journal Articles</h4>
<p class="ms-4" style="text-indent: -2em; padding-left: 2em;">Author, D.D. Year. \'Title of article\'. <em>Journal Title</em>, Volume(Issue), pp. page range. doi: xxxxx</p>
<h4>Online Sources</h4>
<p class="ms-4" style="text-indent: -2em; padding-left: 2em;">Author, E.E. Year. <em>Title of page</em>. [Online]. Available at: URL [Accessed Day Month Year].</p>';

$string['template_bibliography_sbl'] = 'SBL bibliography';
$string['template_bibliography_sbl_desc'] = 'Reference list template with Society of Biblical Literature formatting examples.';
$string['template_bibliography_sbl_content'] = '<h3>Bibliography</h3>
<p><em>Formatted in SBL (Society of Biblical Literature) style.</em></p>
<h4>Books</h4>
<p class="ms-4" style="text-indent: -2em; padding-left: 2em;">Author, First. <em>Title of Work: Subtitle</em>. Series Name. Place: Publisher, Year.</p>
<p class="ms-4" style="text-indent: -2em; padding-left: 2em;">Author, First, and Second Author. <em>Title of Work</em>. Place: Publisher, Year.</p>
<h4>Journal Articles</h4>
<p class="ms-4" style="text-indent: -2em; padding-left: 2em;">Author, First. &ldquo;Title of Article.&rdquo; <em>Journal Title</em> Volume (Year): pages.</p>
<h4>Edited Volumes</h4>
<p class="ms-4" style="text-indent: -2em; padding-left: 2em;">Author, First. &ldquo;Title of Chapter.&rdquo; Pages xx&ndash;xx in <em>Title of Volume</em>. Edited by First Last. Place: Publisher, Year.</p>';

$string['template_bibliography_turabian'] = 'Turabian bibliography';
$string['template_bibliography_turabian_desc'] = 'Reference list template with Turabian formatting examples.';
$string['template_bibliography_turabian_content'] = '<h3>Bibliography</h3>
<p><em>Formatted in Turabian style (Chicago Manual variant).</em></p>
<h4>Books</h4>
<p class="ms-4" style="text-indent: -2em; padding-left: 2em;">Surname, First Name. <em>Title of Work: Subtitle</em>. Place: Publisher, Year.</p>
<p class="ms-4" style="text-indent: -2em; padding-left: 2em;">Surname, First Name, and First Name Surname. <em>Title of Work</em>. Place: Publisher, Year.</p>
<h4>Journal Articles</h4>
<p class="ms-4" style="text-indent: -2em; padding-left: 2em;">Surname, First Name. &ldquo;Title of Article.&rdquo; <em>Journal Title</em> Volume, no. Issue (Year): pages. https://doi.org/xxxxx.</p>
<h4>Online Sources</h4>
<p class="ms-4" style="text-indent: -2em; padding-left: 2em;">Surname, First Name. &ldquo;Title of Page.&rdquo; Site Name. Last modified Month Day, Year. URL.</p>';

$string['template_bibliography_chicago'] = 'Chicago bibliography';
$string['template_bibliography_chicago_desc'] = 'Reference list template with Chicago Notes-Bibliography formatting examples.';
$string['template_bibliography_chicago_content'] = '<h3>Bibliography</h3>
<p><em>Formatted in Chicago Notes-Bibliography style.</em></p>
<h4>Books</h4>
<p class="ms-4" style="text-indent: -2em; padding-left: 2em;">Surname, First Name. <em>Title of Work: Subtitle</em>. Place of Publication: Publisher, Year.</p>
<h4>Journal Articles</h4>
<p class="ms-4" style="text-indent: -2em; padding-left: 2em;">Surname, First Name. &ldquo;Title of Article.&rdquo; <em>Journal Title</em> Volume, no. Issue (Year): page range.</p>
<h4>Chapters in Edited Volumes</h4>
<p class="ms-4" style="text-indent: -2em; padding-left: 2em;">Surname, First Name. &ldquo;Title of Chapter.&rdquo; In <em>Title of Book</em>, edited by First Name Surname, page range. Place: Publisher, Year.</p>';

$string['template_bibliography_mla'] = 'MLA bibliography';
$string['template_bibliography_mla_desc'] = 'Works cited list template with MLA 9th edition formatting examples.';
$string['template_bibliography_mla_content'] = '<h3>Works Cited</h3>
<p><em>Formatted in MLA 9th edition style.</em></p>
<h4>Books</h4>
<p class="ms-4" style="text-indent: -2em; padding-left: 2em;">Surname, First Name. <em>Title of Work: Subtitle</em>. Publisher, Year.</p>
<h4>Journal Articles</h4>
<p class="ms-4" style="text-indent: -2em; padding-left: 2em;">Surname, First Name. &ldquo;Title of Article.&rdquo; <em>Journal Title</em>, vol. Volume, no. Issue, Year, pp. page range.</p>
<h4>Web Sources</h4>
<p class="ms-4" style="text-indent: -2em; padding-left: 2em;">Surname, First Name. &ldquo;Title of Page.&rdquo; <em>Website Name</em>, Day Month Year, URL.</p>';

$string['template_custom_policies'] = 'Course policies';
$string['template_custom_policies_desc'] = 'Academic integrity, late submissions, and special considerations.';
$string['template_custom_policies_content'] = '<h3>Academic Integrity</h3>
<p>Students are expected to maintain the highest standards of academic honesty. Plagiarism, fabrication, cheating, and collusion are prohibited. All submitted work must be the student\'s own original work, properly citing all sources used.</p>
<h3>Late Submission Policy</h3>
<ul>
<li>Assignments submitted up to 24 hours late: [e.g. 10% penalty]</li>
<li>Assignments submitted 24-48 hours late: [e.g. 20% penalty]</li>
<li>Assignments submitted more than 48 hours late: [e.g. not accepted without prior arrangement]</li>
</ul>
<h3>Special Considerations</h3>
<p>Students who experience circumstances beyond their control that affect their ability to meet assessment requirements may apply for special consideration. Applications must be submitted within [timeframe] of the assessment due date, with supporting documentation.</p>
<h3>Communication Policy</h3>
<p>[Describe expected response times, preferred communication channels, and office hours.]</p>';

$string['template_custom_weeklyplan'] = 'Weekly study plan';
$string['template_custom_weeklyplan_desc'] = 'Week-by-week study plan with topics and activities.';
$string['template_custom_weeklyplan_content'] = '<table class="table table-bordered">
<thead>
<tr>
<th>Week</th>
<th>Topic</th>
<th>Reading</th>
<th>Activities</th>
</tr>
</thead>
<tbody>
<tr>
<td>1</td>
<td>[Introduction and overview]</td>
<td>[Chapter/pages]</td>
<td>[Discussion forum, orientation task]</td>
</tr>
<tr>
<td>2</td>
<td>[Topic 2]</td>
<td>[Chapter/pages]</td>
<td>[Activities]</td>
</tr>
<tr>
<td>3</td>
<td>[Topic 3]</td>
<td>[Chapter/pages]</td>
<td>[Activities]</td>
</tr>
<tr>
<td>4</td>
<td>[Topic 4]</td>
<td>[Chapter/pages]</td>
<td>[Activities, Assignment 1 due]</td>
</tr>
<tr>
<td>5</td>
<td>[Topic 5]</td>
<td>[Chapter/pages]</td>
<td>[Activities]</td>
</tr>
<tr>
<td>6</td>
<td>[Topic 6]</td>
<td>[Chapter/pages]</td>
<td>[Activities]</td>
</tr>
<tr>
<td>7</td>
<td>[Review and synthesis]</td>
<td>[All prescribed readings]</td>
<td>[Revision, Assignment 2 due]</td>
</tr>
</tbody>
</table>';

// Study material types.
$string['materialtype_textbook'] = 'Textbook';
$string['materialtype_article'] = 'Article';
$string['materialtype_video'] = 'Video';
$string['materialtype_link'] = 'Web link';
$string['materialtype_podcast'] = 'Podcast';
$string['materialtype_software'] = 'Software';
$string['materialtype_other'] = 'Other';
$string['prescribedmaterials'] = 'Prescribed materials';
$string['recommendedmaterials'] = 'Recommended materials';
$string['accessmaterial'] = 'Access material';
$string['materialtitle'] = 'Title';
$string['materialtitle_help'] = 'The title of the study material (e.g. book title, article title, video name).';
$string['materialauthor'] = 'Author';
$string['materialauthor_help'] = 'The author or creator of this material.';
$string['materialdescription'] = 'Description';
$string['materialdescription_help'] = 'A brief description of this material and how it relates to the course.';
$string['materialurl'] = 'URL';
$string['materialurl_help'] = 'A web link where students can access this material (e.g. library catalogue, publisher site, or direct link).';
$string['materialrequired'] = 'Prescribed';
$string['materialrequired_help'] = 'Tick this if the material is prescribed (required). Leave unticked for recommended materials.';
$string['materialtype'] = 'Type';
$string['materialtype_help'] = 'The type of study material. This determines the icon displayed alongside the item.';
$string['addmaterial'] = 'Add material';

// Community of Inquiry presence indicators.
$string['coi_teaching'] = 'Teaching presence';
$string['coi_social'] = 'Social presence';
$string['coi_cognitive'] = 'Cognitive presence';
$string['coi_tags'] = 'CoI presence tags';
$string['enablecoi'] = 'Enable CoI indicators';
$string['enablecoi_help'] = 'When enabled, each section can be tagged with Community of Inquiry presence types (teaching, social, cognitive) to visualise pedagogical design.';

// Bibliography.
$string['citationstyle'] = 'Citation style';
$string['citationstyle_help'] = 'Select the citation formatting style for bibliography sections.';
$string['citationstyle_apa'] = 'APA 7th edition';
$string['citationstyle_harvard'] = 'Harvard';
$string['citationstyle_turabian'] = 'Turabian';
$string['citationstyle_sbl'] = 'SBL (Society of Biblical Literature)';
$string['citationstyle_chicago'] = 'Chicago (Notes-Bibliography)';
$string['citationstyle_mla'] = 'MLA 9th edition';
$string['bibtype_book'] = 'Book';
$string['bibtype_article'] = 'Journal article';
$string['bibtype_chapter'] = 'Book chapter';
$string['bibtype_webpage'] = 'Web page';
$string['bibtype_thesis'] = 'Thesis/Dissertation';
$string['bibtype_report'] = 'Report';
$string['bibentrytype'] = 'Entry type';
$string['bibentrytype_help'] = 'The type of bibliographic source. This affects how the citation is formatted in the selected style.';
$string['bibauthors'] = 'Authors';
$string['bibauthors_help'] = 'Enter authors in "Surname, Given name" format, separated by semicolons. For example: "Smith, John; Doe, Jane".';
$string['bibtitle'] = 'Title';
$string['bibtitle_help'] = 'The full title of the work, including any subtitle.';
$string['bibyear'] = 'Year';
$string['bibyear_help'] = 'The year of publication.';
$string['bibpublisher'] = 'Publisher';
$string['bibpublisher_help'] = 'The publishing house or organisation (for books and reports).';
$string['bibjournal'] = 'Journal';
$string['bibjournal_help'] = 'The journal or periodical title (for articles).';
$string['bibvolume'] = 'Volume';
$string['bibvolume_help'] = 'The volume number of the journal or book series.';
$string['bibissue'] = 'Issue';
$string['bibissue_help'] = 'The issue number within the volume.';
$string['bibpages'] = 'Pages';
$string['bibpages_help'] = 'The page range, e.g. "45-67".';
$string['bibdoi'] = 'DOI';
$string['bibdoi_help'] = 'The Digital Object Identifier, e.g. "10.1234/example". Do not include the https://doi.org/ prefix.';
$string['bibisbn'] = 'ISBN';
$string['bibisbn_help'] = 'The International Standard Book Number (10 or 13 digits).';
$string['biburl'] = 'URL';
$string['biburl_help'] = 'A direct URL to the resource (used when no DOI is available).';
$string['bibedition'] = 'Edition';
$string['bibedition_help'] = 'The edition of the work, e.g. "2nd ed." or "Revised edition".';
$string['bibeditors'] = 'Editors';
$string['bibrawtext'] = 'Raw citation text';
$string['bibrawtext_help'] = 'Enter a complete citation as plain text. Use this for entries that do not fit the structured fields.';
$string['addbibentry'] = 'Add bibliography entry';
$string['lookupdoi'] = 'Look up DOI';
$string['lookupisbn'] = 'Look up ISBN';
$string['lookupfailed'] = 'Lookup failed. Please enter details manually.';
$string['lookupsuccess'] = 'Entry details populated from lookup.';
$string['authorfamily'] = 'Surname';
$string['authorgiven'] = 'Given name(s)';
$string['addauthor'] = 'Add author';

// Alignment matrix.
$string['alignmentmatrix'] = 'Outcome–Assessment alignment matrix';
$string['alignmentmatrix_help'] = 'The alignment matrix shows which assessments measure which learning outcomes, making constructive alignment visible.';
$string['outcomeshortname'] = 'Label';
$string['outcomeshortname_help'] = 'A short label for this outcome, e.g. "LO1", "LO2". Used as column/row headers in the alignment matrix.';
$string['outcomedescription'] = 'Outcome description';
$string['outcomedescription_help'] = 'The full learning outcome statement. Begin with an action verb from Bloom\'s taxonomy (e.g. "Analyse the key arguments...").';
$string['outcomebloomlevel'] = 'Bloom\'s level';
$string['outcomebloomlevel_help'] = 'The cognitive level of this outcome according to Bloom\'s revised taxonomy: Remember, Understand, Apply, Analyse, Evaluate, or Create. Higher levels build on lower ones.';
$string['assessmentshortname'] = 'Label';
$string['assessmentshortname_help'] = 'A short label for this assessment, e.g. "A1", "Exam". Used as column/row headers in the alignment matrix.';
$string['assessmentdescription'] = 'Assessment description';
$string['assessmentdescription_help'] = 'A brief description of the assessment task and its requirements.';
$string['assessmentweight'] = 'Weight (%)';
$string['assessmentweight_help'] = 'The percentage weighting of this assessment towards the final mark. All weights should total 100%.';
$string['addoutcome'] = 'Add outcome';
$string['addassessment'] = 'Add assessment';
$string['unalignedoutcome'] = 'This outcome has no linked assessment.';
$string['unalignedassessment'] = 'This assessment has no linked outcome.';

// Privacy.
$string['privacy:metadata:syllabus_acknowledgements'] = 'Information about user acknowledgements of syllabi.';
$string['privacy:metadata:syllabus_acknowledgements:userid'] = 'The ID of the user who acknowledged the syllabus.';
$string['privacy:metadata:syllabus_acknowledgements:timeacknowledged'] = 'The time when the user acknowledged the syllabus.';
$string['privacy:metadata:syllabus_revisions'] = 'Records of changes made to syllabus sections.';
$string['privacy:metadata:syllabus_revisions:userid'] = 'The user who made the change.';
$string['privacy:metadata:syllabus_revisions:action'] = 'The type of change made.';
$string['privacy:metadata:syllabus_revisions:timecreated'] = 'The time the change was made.';
