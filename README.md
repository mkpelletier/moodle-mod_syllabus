# Syllabus (mod_syllabus)

A Moodle activity module for designing, storing, and displaying course syllabi with structured pedagogical content.

## Features

- **Multiple display styles**: Standard page, modal overlay, inline in course, accordion, card tiles, and floating sidebar.
- **Structured data sections**: Learning outcomes (with Bloom's taxonomy levels), assessments (with weightings), study materials, and bibliography entries.
- **Outcome-Assessment alignment matrix**: Visual mapping of which assessments measure which learning outcomes.
- **Assessments linked to activities**: Each assessment can name the course activity it is done in, and carry notes for markers that only staff see. Other plugins can read both through `\mod_syllabus\api`.
- **Citation management**: Structured bibliography entries with automatic formatting in APA 7th, Harvard, Turabian, SBL, Chicago, and MLA 9th styles. DOI and ISBN lookup via CrossRef and Open Library APIs.
- **Community of Inquiry (CoI) tagging**: Tag sections with teaching, social, and cognitive presence indicators.
- **Section templates**: Pre-built content templates for common section types.
- **Import/export**: Import sections from other syllabi within the same Moodle instance. PDF export for printing.
- **Revision history**: Full audit trail of all syllabus changes for accreditation purposes.
- **Completion tracking**: Require students to acknowledge the syllabus for activity completion.
- **Course schedule**: A dated list of the course's due, open and close dates, built by this plugin alone. Each student sees only their own dates: group and grouping restrictions, group overrides, personal extensions and quizaccess_duedate dates are applied per student. Students can download the dates or subscribe with a personal calendar URL.
- **Teaching team**: Automatically populated from course enrolments with profile cards.
- **Dark mode**: Toggle dark/light theme in sidebar and modal display styles.
- **Backup and restore**: Full support for Moodle backup/restore including all structured data.
- **Mobile app support**: Basic mobile rendering via Moodle Mobile web services.

## Requirements

- Moodle 5.0 or later (version 2024100700+)

## Installation

1. Copy the `syllabus` folder into `mod/syllabus` in your Moodle installation.
2. Log in as an administrator and visit the notifications page to complete the installation.
3. Configure default settings under Site administration > Plugins > Activity modules > Syllabus.

## Configuration

- **Default display style**: Set the default display style for new syllabus instances.
- **Default navigation style**: Choose tabs or pills for section navigation.
- **Teaching team roles**: Select which roles appear in the teaching team section.

## Usage

1. Turn editing on in a course.
2. Add a "Syllabus" activity to any section.
3. Choose a display style and configure settings.
4. Edit sections to add content using the rich text editor or structured data forms.

## Licence

This plugin is licensed under the [GNU GPL v3 or later](https://www.gnu.org/licenses/gpl-3.0.html).
The full licence text is in [LICENSE](LICENSE). Every source file carries the standard
Moodle GPL header. The plugin bundles no third-party libraries.

## Copyright

2026 South African Theological Seminary (https://www.sats.ac.za)
