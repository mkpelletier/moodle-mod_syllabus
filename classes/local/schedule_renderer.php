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
 * Course schedule renderer for mod_syllabus.
 *
 * Renders the course schedule timeline by reusing mod_courseschedule's
 * schedule_builder and render functions. Falls back gracefully when
 * mod_courseschedule is not installed.
 *
 * @package     mod_syllabus
 * @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_syllabus\local;

defined('MOODLE_INTERNAL') || die();

/**
 * Renders the course schedule section using mod_courseschedule components.
 */
class schedule_renderer {
    /** @var array Valid schedule themes. */
    public const VALID_THEMES = ['classic', 'dark', 'minimal', 'streaming', 'academic', 'colorful'];

    /**
     * Check whether the courseschedule plugin is available.
     *
     * @return bool
     */
    public static function is_available(): bool {
        return class_exists(\mod_courseschedule\local\schedule_builder::class);
    }

    /**
     * Render the course schedule HTML for a given course.
     *
     * @param int $courseid The course ID.
     * @param string $theme The schedule theme.
     * @param array $options Filter options: showduedates, showclosedates, showopendates, showtimeline.
     * @param int $cmid Course module ID for ICS export link (0 to omit).
     * @return string HTML output.
     */
    public static function render_html(
        int $courseid,
        string $theme = 'classic',
        array $options = [],
        int $cmid = 0
    ): string {
        if (!self::is_available()) {
            return \html_writer::div(
                get_string('schedule_nocourseschedule', 'syllabus'),
                'alert alert-warning'
            );
        }

        if (!in_array($theme, self::VALID_THEMES, true)) {
            $theme = 'classic';
        }

        $filteroptions = [
            'showduedates' => !empty($options['showduedates'] ?? true),
            'showclosedates' => !empty($options['showclosedates'] ?? false),
            'showopendates' => !empty($options['showopendates'] ?? false),
            'showtimeline' => !empty($options['showtimeline'] ?? false),
        ];

        $schedule = \mod_courseschedule\local\schedule_builder::build($courseid, $filteroptions);

        $html = '';
        if (function_exists('courseschedule_render_schedule')) {
            $html = courseschedule_render_schedule($schedule, $theme);
        } else if (empty($schedule)) {
            return \html_writer::div(
                get_string('schedule_empty', 'syllabus'),
                'alert alert-info'
            );
        } else {
            $html = self::render_fallback($schedule, $theme);
        }

        // Append ICS export link if cmid is provided and ics_builder is available.
        if ($cmid > 0 && class_exists(\mod_courseschedule\local\ics_builder::class)) {
            $html .= self::render_ics_link($cmid);
        }

        return $html;
    }

    /**
     * Render the ICS export download link.
     *
     * @param int $cmid The course module ID.
     * @return string HTML.
     */
    private static function render_ics_link(int $cmid): string {
        $downloadurl = new \moodle_url('/mod/syllabus/feed.php', [
            'cmid' => $cmid,
            'format' => 'ics',
        ]);

        $icon = \html_writer::link(
            $downloadurl,
            \html_writer::tag('i', '', ['class' => 'fa-regular fa-calendar-plus']) . ' ' .
                get_string('schedule_exportics', 'syllabus'),
            [
                'class' => 'btn btn-outline-secondary btn-sm mt-2',
                'title' => get_string('schedule_exportics', 'syllabus'),
            ]
        );

        return \html_writer::div($icon, 'courseschedule-footer mt-2');
    }

    /**
     * Minimal fallback renderer if courseschedule lib.php isn't loaded.
     *
     * @param array $schedule Schedule data.
     * @param string $theme Theme identifier.
     * @return string HTML.
     */
    private static function render_fallback(array $schedule, string $theme): string {
        $html = \html_writer::start_div('courseschedule-playlist courseschedule-theme-' . $theme);

        foreach ($schedule as $row) {
            $classes = ['schedule-item'];
            $classes[] = !empty($row['isfuture']) ? 'future' : 'past';
            $category = $row['category'] ?? 'due';
            $classes[] = 'type-' . preg_replace('/[^a-z0-9_-]+/i', '', $category);

            $datestring = $row['datestring'] ?? userdate(
                (int) $row['timestamp'],
                get_string('strftimedate', 'langconfig')
            );
            $timestring = $row['timestring'] ?? userdate(
                (int) $row['timestamp'],
                get_string('strftimetime', 'langconfig')
            );

            $html .= \html_writer::start_tag('div', ['class' => implode(' ', $classes)]);
            $html .= \html_writer::tag('div', $datestring, ['class' => 'item-date']);

            $badge = '';
            $badgemap = [
                'due' => 'Due',
                'close' => 'Closes',
                'open' => 'Opens',
                'timeline' => 'Reminder',
            ];
            if (isset($badgemap[$category])) {
                $badge = '<span class="badge badge-' . $category . '">' . $badgemap[$category] . '</span>';
            }
            $html .= \html_writer::tag('div', $badge . ' ' . s($row['name']), ['class' => 'item-title']);
            $html .= \html_writer::tag('div', $timestring, ['class' => 'item-time']);
            $html .= \html_writer::end_tag('div');
        }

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
