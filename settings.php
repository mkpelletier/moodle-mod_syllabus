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
 * Admin settings for mod_syllabus.
 *
 * @package     mod_syllabus
 * @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($ADMIN->fulltree) {
    // Default display style.
    $displayoptions = [
        'standard' => get_string('displaystyle_standard', 'syllabus'),
        'modal' => get_string('displaystyle_modal', 'syllabus'),
        'inline' => get_string('displaystyle_inline', 'syllabus'),
        'accordion' => get_string('displaystyle_accordion', 'syllabus'),
        'cards' => get_string('displaystyle_cards', 'syllabus'),
        'sidebar' => get_string('displaystyle_sidebar', 'syllabus'),
    ];
    $settings->add(new admin_setting_configselect(
        'mod_syllabus/defaultdisplaystyle',
        get_string('displaystyle', 'syllabus'),
        get_string('displaystyle_help', 'syllabus'),
        'standard',
        $displayoptions
    ));

    // Default tab style.
    $taboptions = [
        'tabs' => get_string('tabstyle_tabs', 'syllabus'),
        'pills' => get_string('tabstyle_pills', 'syllabus'),
    ];
    $settings->add(new admin_setting_configselect(
        'mod_syllabus/defaulttabstyle',
        get_string('tabstyle', 'syllabus'),
        get_string('tabstyle_help', 'syllabus'),
        'tabs',
        $taboptions
    ));

    // Course schedule: defaults for new syllabi.
    $settings->add(new admin_setting_configcheckbox(
        'mod_syllabus/defaultgroupaware',
        get_string('schedule_defaultgroupaware', 'syllabus'),
        get_string('schedule_defaultgroupaware_desc', 'syllabus'),
        1
    ));
    $settings->add(new admin_setting_configcheckbox(
        'mod_syllabus/defaultshowpending',
        get_string('schedule_defaultshowpending', 'syllabus'),
        get_string('schedule_defaultshowpending_desc', 'syllabus'),
        1
    ));

    // Messaging provider — only show satsmail option if the plugin is installed.
    if (\core_component::get_component_directory('local_satsmail') !== null) {
        $settings->add(new admin_setting_configcheckbox(
            'mod_syllabus/usesatsmail',
            get_string('setting_usesatsmail', 'syllabus'),
            get_string('setting_usesatsmail_desc', 'syllabus'),
            1
        ));
    }
}
