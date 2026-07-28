# Changelog

All notable changes to mod_syllabus are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

Releases before 0.8.3 predate this changelog.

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
