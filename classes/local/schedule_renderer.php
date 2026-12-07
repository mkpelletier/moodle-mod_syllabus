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
 * Renders the course schedule section of a syllabus.
 *
 * @package     mod_syllabus
 * @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_syllabus\local;

/**
 * Renders the course schedule section: the dated list and the calendar export links.
 *
 * Self-contained: the schedule is built by this plugin's own schedule_builder, with no
 * dependency on mod_courseschedule.
 */
class schedule_renderer {
    /** @var array Valid schedule themes. */
    public const VALID_THEMES = ['classic', 'dark', 'minimal', 'streaming', 'academic', 'colorful'];

    /**
     * The schedule_builder options a syllabus's settings translate to.
     *
     * Every caller (the page, the web service, the calendar feed) goes through this, so the
     * three cannot drift apart.
     *
     * @param \stdClass $syllabus A syllabus record.
     * @return array
     */
    public static function options_for(\stdClass $syllabus): array {
        return [
            'showduedates' => !empty($syllabus->showduedates ?? 1),
            'showclosedates' => !empty($syllabus->showclosedates ?? 0),
            'showopendates' => !empty($syllabus->showopendates ?? 0),
            'showtimeline' => !empty($syllabus->showtimeline ?? 0),
            'groupaware' => isset($syllabus->groupaware)
                ? !empty($syllabus->groupaware)
                : (bool) self::default_groupaware(),
            'showpending' => isset($syllabus->showpending)
                ? !empty($syllabus->showpending)
                : (bool) self::default_showpending(),
        ];
    }

    /**
     * The site default for "Filter by group access".
     *
     * get_config() returns false until the settings page has been saved at least once, and
     * (int) false is 0, so reading it naively would ship the feature switched off on a fresh
     * install despite the admin setting showing it on.
     *
     * @return int
     */
    public static function default_groupaware(): int {
        $default = get_config('mod_syllabus', 'defaultgroupaware');
        return ($default === false) ? 1 : (int) $default;
    }

    /**
     * The site default for "Show unassigned students every option". Read as default_groupaware().
     *
     * @return int
     */
    public static function default_showpending(): int {
        $default = get_config('mod_syllabus', 'defaultshowpending');
        return ($default === false) ? 1 : (int) $default;
    }

    /**
     * Render the course schedule section for the current user.
     *
     * @param \stdClass $syllabus The syllabus record; supplies the theme and filter options.
     * @param int $cmid Course module ID for the calendar links (0 to omit them).
     * @return string HTML output.
     */
    public static function render_html(\stdClass $syllabus, int $cmid = 0): string {
        $theme = (string) ($syllabus->scheduletheme ?? 'classic');
        if (!in_array($theme, self::VALID_THEMES, true)) {
            $theme = 'classic';
        }

        $schedule = schedule_builder::build((int) $syllabus->course, self::options_for($syllabus));

        $html = self::render_schedule($schedule, $theme);

        if ($cmid > 0) {
            $html .= self::render_feed_links($cmid, $syllabus);
        }

        return $html;
    }

    /**
     * Render schedule rows as HTML.
     *
     * @param array $schedule Rows from schedule_builder::build().
     * @param string $theme One of VALID_THEMES.
     * @return string HTML.
     */
    public static function render_schedule(array $schedule, string $theme = 'classic'): string {
        if (!in_array($theme, self::VALID_THEMES, true)) {
            $theme = 'classic';
        }

        if (empty($schedule)) {
            return \html_writer::div(
                get_string('schedule_empty', 'syllabus'),
                'alert alert-info syllabus-schedule-empty'
            );
        }

        $html = \html_writer::start_div('syllabus-schedule-playlist syllabus-schedule-theme-' . $theme);

        foreach ($schedule as $row) {
            $classes = ['schedule-item'];
            $classes[] = !empty($row['isfuture']) ? 'future' : 'past';

            $category = $row['category'] ?? 'due';
            $classes[] = 'type-' . preg_replace('/[^a-z0-9_-]+/i', '', $category);

            $ispending = (($row['visibility'] ?? '') === access_filter::PENDING);
            if ($ispending) {
                $classes[] = 'pending';
            }

            $datestring = $row['datestring'] ?? userdate((int) $row['timestamp'], get_string('strftimedate', 'langconfig'));
            $timestring = $row['timestring'] ?? userdate((int) $row['timestamp'], get_string('strftimetime', 'langconfig'));

            $html .= \html_writer::start_tag('div', ['class' => implode(' ', $classes)]);
            $html .= \html_writer::tag('div', $datestring, ['class' => 'item-date']);

            $badges = [
                'due' => 'schedule_badge_due',
                'close' => 'schedule_badge_close',
                'open' => 'schedule_badge_open',
                'timeline' => 'schedule_badge_reminder',
            ];
            $badge = '';
            if (isset($badges[$category])) {
                $badge = \html_writer::span(get_string($badges[$category], 'syllabus'), 'badge badge-' . $category);
            }

            if ($ispending) {
                $badge .= ' ' . \html_writer::span(
                    get_string('schedule_badge_option', 'syllabus'),
                    'badge badge-option',
                    ['title' => get_string('schedule_optionpending', 'syllabus')]
                );
            }

            // The activity name needs its own element rather than sitting as a bare text node:
            // .item-title is a flex container, and an anonymous text item will shrink to its
            // one-character minimum next to any sibling that refuses to shrink.
            $titlehtml = $badge . ' ' . \html_writer::span(s($row['name']), 'item-name');

            // This student's own or group due date, and the class date it replaces.
            if (!empty($row['datenote'])) {
                $titlehtml .= ' ' . \html_writer::span(s($row['datenote']), 'item-datenote');
            }

            // Staff only: which groups or groupings gate this activity, already worded and
            // escaped by access_filter.
            if (!empty($row['grouplabel'])) {
                $titlehtml .= ' ' . \html_writer::span($row['grouplabel'], 'item-grouplabel');
            }

            $html .= \html_writer::tag('div', $titlehtml, ['class' => 'item-title']);
            $html .= \html_writer::tag('div', $timestring, ['class' => 'item-time']);
            $html .= \html_writer::end_tag('div');
        }

        $html .= \html_writer::end_div();
        return $html;
    }

    /**
     * Render the calendar download button and the current user's personal subscribe URL.
     *
     * @param int $cmid The course module ID.
     * @param \stdClass $syllabus The syllabus record.
     * @return string HTML.
     */
    private static function render_feed_links(int $cmid, \stdClass $syllabus): string {
        global $USER;

        $downloadurl = new \moodle_url('/mod/syllabus/feed.php', [
            'cmid' => $cmid,
            'format' => 'ics',
        ]);

        $buttons = \html_writer::link(
            $downloadurl,
            \html_writer::tag('i', '', ['class' => 'fa-regular fa-calendar-plus', 'aria-hidden' => 'true']) . ' ' .
                get_string('schedule_exportics', 'syllabus'),
            [
                'class' => 'btn btn-outline-secondary btn-sm',
                'title' => get_string('schedule_exportics', 'syllabus'),
            ]
        );

        // A personal URL needs no login, because calendar applications cannot log in. It is
        // filtered for this user alone, so it is only offered to someone signed in as themselves.
        $subscribeurl = null;
        if (isloggedin() && !isguestuser()) {
            try {
                $subscribeurl = schedule_feed::user_url($cmid, (int) $USER->id, $syllabus);
            } catch (\moodle_exception $e) {
                // No usable salt or secret: offer the download only.
                $subscribeurl = null;
            }
        }

        if ($subscribeurl === null) {
            return \html_writer::div($buttons, 'syllabus-schedule-footer mt-2');
        }

        $buttons .= ' ' . \html_writer::link(
            $subscribeurl,
            \html_writer::tag('i', '', ['class' => 'fa-solid fa-rss', 'aria-hidden' => 'true']) . ' ' .
                get_string('schedule_subscribe', 'syllabus'),
            [
                'class' => 'btn btn-outline-secondary btn-sm',
                'target' => '_blank',
                'rel' => 'noopener noreferrer',
            ]
        );

        $html = \html_writer::start_div('syllabus-schedule-feed-options mt-2');
        $html .= \html_writer::div($buttons, 'feed-buttons');
        $html .= \html_writer::div(get_string('schedule_subscribe_help', 'syllabus'), 'feed-description small');
        $html .= \html_writer::div(
            \html_writer::tag('code', s($subscribeurl->out(false))),
            'feed-url'
        );
        $html .= \html_writer::end_div();

        return $html;
    }

    /**
     * Get available schedule themes as select options.
     *
     * @return array Associative array of theme => display name.
     */
    public static function get_theme_options(): array {
        $options = [];
        foreach (self::VALID_THEMES as $theme) {
            $options[$theme] = get_string('scheduletheme_' . $theme, 'syllabus');
        }
        return $options;
    }
}
