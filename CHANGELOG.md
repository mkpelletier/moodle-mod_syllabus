# Changelog

All notable changes to mod_syllabus are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

Releases before 0.8.3 predate this changelog.

## [1.1.0] - 2026-12-15

### Added

- **Link an assessment to its course activity.** Each assessment on the Assessments section's
  edit form has a "Linked activity" menu listing the course's activities, set to None by default.
  Students see a "Go to …" link to the activity under the assessment, if they can open it. When
  the type is not specified, it is taken from the linked activity. An activity can be linked to
  only one assessment in a section.
  - A course backup and restore, or a course copy, moves each link to the restored activity.
  - A syllabus duplicated within its course keeps its links.
  - A syllabus restored without its activities loses them, and its assessments keep their
    labels and types as before.
- **Notes for markers.** Each assessment can carry notes for the people who mark it, such as
  what sets a distinction apart or how strictly to apply the word limit.
  - Only people with the new capability *View notes for markers*
    (`mod/syllabus:viewmarkernotes`, given to teachers, editing teachers and managers) see
    them. They appear in a fold below the description, marked "staff only".
  - The notes are never printed and are left out of the PDF export.
  - Editors without the capability do not see the field, and saving the section leaves the
    notes as they were.
- **An API for other plugins**, `\mod_syllabus\api::assessment_for_activity($cmid)`. It
  returns what the syllabus says about the assessment done in an activity: its label, type,
  weight, description, notes for markers, the outcomes it assesses and the text of its section.
  - A linked assessment is used first. Otherwise the API uses the one assessment, if exactly
    one, whose label matches the activity's name.
  - Hidden syllabi and hidden sections are ignored.
  - Teach Assist uses it to read the course designers' instructions when it helps mark the
    activity.

### Changed

- The help for an assessment's Type no longer says it cannot be linked to an activity, and
  points to Linked activity.

### Fixed

- Installing the plugin no longer prints a database warning about the assessment type
  column, which had an empty default. The column itself is unchanged.

## [1.0.0] - 2026-12-07

### Changed

- **The course schedule no longer depends on mod_courseschedule.** The syllabus now
  builds, displays and exports the schedule with its own code, ported from
  mod_courseschedule 2.5.1. Before, the schedule section showed a warning unless that
  plugin was installed.
- On the Assessments section's edit form, the list of assessments is headed
  "Assessments" (it was "Add assessment"), and the Label field is wider.

### Added

- **Group-aware schedule.** Each student sees only the dates that are theirs: activities
  restricted to a group or grouping they are not in are left out, as on the course page,
  and group overrides, personal extensions and quizaccess_duedate dates replace the class
  date for the students they apply to. Staff see every activity, labelled with the
  restriction ("Restricted to: …" or "Not for: …").
- Two settings on the schedule section, with site defaults:
  "Filter by group access" and "Show unassigned students every option". Both are on by
  default. Turn the second off where a group-restricted activity is only for some
  students, for example an oral exam in place of the written one, so that other students
  do not see it marked as an option.
- **Personal calendar subscription.** Each student gets their own subscribe URL, filtered
  for them, that calendar applications can poll without logging in. There is no shared
  public URL.
- **Link outcomes to assessments.** Each assessment on the Assessments section's edit form
  has an "Outcomes assessed" field. Teachers can also select cells in the alignment matrix
  on the Outcomes section. Before, nothing could set these links and every matrix cell
  stayed empty. Students see the matrix read-only.
- **Assessments are shown in their section.** The assessments defined on the Assessments
  section appear at the top of it, above the section text, under a count and the total
  weight. Each is shown as a block with its type, its weight (as a figure and a small
  donut showing its share of the whole course), its description and the outcomes it
  assesses. Teachers see a note when the weights do not add up to 100%; students do not.
  Outcomes in a hidden Outcomes section are not shown to students. Before, assessments
  only appeared as matrix column headers.
- **Assessment descriptions use the text editor.** They can now carry formatting, lists
  and links. Existing plain-text descriptions are converted on upgrade, keeping their line
  breaks, and so are those restored from older backups. Images cannot be uploaded into
  them.
- **Assessment types.** Each assessment can say what kind it is: quiz, forum, assignment,
  workshop, live session (BigBlueButton), lesson, interactive activity (H5P) or other. The
  type is a label only, not a link to a course activity, so it carries over when the
  syllabus is copied into another course.

### Fixed

- Saving the Outcomes or Assessments section no longer deletes and re-creates every item,
  which silently removed all of their outcome–assessment links.
- "Edit section" opens the section on screen instead of the list of sections, in every
  display style and on the course page.
- The modal display style works on Moodle 5.1 and later, where `core/modal_factory` no
  longer exists.
- The alignment web service now refuses an outcome or assessment from another syllabus.

### Notes

- New fields on `syllabus`: `groupaware`, `showpending`, `feedsecret`,
  `feedtokenversion`. The upgrade sets both filter settings on for existing syllabi and
  generates a feed secret for each. The secret is never backed up; a restored syllabus
  gets a new one.
- New fields on `syllabus_assessment_items`: `descriptionformat`, `assessmenttype`.
- The full GNU GPL v3 text now ships with the plugin, in `LICENSE`.
- The schedule's CSS classes are renamed from `courseschedule-*` to
  `syllabus-schedule-*`, so the two plugins no longer style each other.

## [0.8.3] - 2026-07-28

Maturity raised from `MATURITY_BETA` to `MATURITY_STABLE`.

### Fixed

- **Backup and restore into a new course failed with `error/unknown_context_mapping`.**
  `restore_syllabus_activity_structure_step::define_structure()` returned its paths
  array directly instead of passing it through `prepare_activity_structure()`. That
  helper registers the `/activity` path element, whose handler is the only thing that
  records the old module context and maps it to the new one. Without it the restore
  aborted in `after_execute()` before copying a single file, so no syllabus could be
  restored into a new course.
- Restored rows no longer inherit the source course's IDs when a mapping is missing.
  Section IDs on material items, CoI tags, bibliography entries, outcome items and
  assessment items now fall back to `0`; `syllabus_revisions.sectionid` falls back to
  `null` and `.userid` to `0` when users are excluded from the backup; and
  `syllabus_alignment` rows are skipped unless both endpoints resolve, instead of
  writing an outcome/assessment pairing that pointed into another syllabus.
- `action=""` removed from the acknowledgement form. An empty `action` is invalid
  HTML, and the attribute was redundant because `acknowledge.js` cancels the native
  submit and posts over AJAX.

### Added

- Optional `usesatsmail` setting. When `local_satsmail` is installed, the Message
  button on the teaching team tab can open a new message in the course webmail
  instead of Moodle's internal messaging. The setting only appears when
  `local_satsmail` is present, and messaging falls back to core messaging when it is
  disabled or the user is not enrolled.
- GitHub Actions workflow running [moodle-plugin-ci](https://github.com/moodlehq/moodle-plugin-ci)
  on every push and pull request, covering Moodle 5.0, 5.1 and 5.2 across PostgreSQL
  and MariaDB: phplint, phpmd, phpcs, phpdoc, validate, savepoints, mustache lint,
  grunt, PHPUnit and Behat.
- `Example context (json)` blocks for the eight templates that lacked one.

### Changed

- The template picker now confirms replacement through Moodle's
  `Notification.saveCancel()` modal instead of the browser's `window.confirm()`.
- `lang/en/syllabus.php` is sorted by string key, as `moodle.Files.LangFilesOrdering`
  requires. All 302 string values are unchanged; only their order differs, and the
  grouping comments were removed because the sniff rejects them.
- The four unit test classes are declared `final`.
- `defined('MOODLE_INTERNAL') || die()` removed from the 13 files that only declare a
  namespaced class or plain functions. It is retained where the file has side effects.
- AMD bundles rebuilt. They had been generated against a much older `caniuse-lite`,
  which made Babel transpile template literals into `String.concat()` calls.
- `styles.css` reformatted to satisfy stylelint (whitespace only).
