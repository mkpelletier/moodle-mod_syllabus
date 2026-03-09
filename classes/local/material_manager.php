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
 * Study material items manager for mod_syllabus.
 *
 * @package     mod_syllabus
 * @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_syllabus\local;

defined('MOODLE_INTERNAL') || die();

/**
 * Manages structured study material items with type icons.
 */
class material_manager {
    /** @var array Material type to FontAwesome icon mapping. */
    private const TYPE_ICONS = [
        'textbook' => 'fa-book',
        'article' => 'fa-file-text-o',
        'video' => 'fa-play-circle',
        'link' => 'fa-external-link',
        'podcast' => 'fa-podcast',
        'software' => 'fa-laptop',
        'other' => 'fa-file-o',
    ];

    /** @var array Material type to colour mapping. */
    private const TYPE_COLOURS = [
        'textbook' => '#6a1b9a',
        'article' => '#1565c0',
        'video' => '#c62828',
        'link' => '#2e7d32',
        'podcast' => '#e65100',
        'software' => '#37474f',
        'other' => '#757575',
    ];

    /**
     * Get all material items for a syllabus.
     *
     * @param int $syllabusid The syllabus ID.
     * @return array Array of material item records.
     */
    public static function get_items(int $syllabusid): array {
        global $DB;
        return $DB->get_records('syllabus_material_items', ['syllabusid' => $syllabusid], 'sortorder ASC');
    }

    /**
     * Get material items for a specific section.
     *
     * @param int $sectionid The section ID.
     * @return array Array of material item records.
     */
    public static function get_section_items(int $sectionid): array {
        global $DB;
        return $DB->get_records('syllabus_material_items', ['sectionid' => $sectionid], 'sortorder ASC');
    }

    /**
     * Save a material item (insert or update).
     *
     * @param object $data The item data.
     * @return int The item ID.
     */
    public static function save_item(object $data): int {
        global $DB;

        $now = time();
        $data->timemodified = $now;

        if (!empty($data->id)) {
            $DB->update_record('syllabus_material_items', $data);
            return $data->id;
        }

        $data->timecreated = $now;
        return $DB->insert_record('syllabus_material_items', $data);
    }

    /**
     * Delete a material item.
     *
     * @param int $id The item ID.
     */
    public static function delete_item(int $id): void {
        global $DB;
        $DB->delete_records('syllabus_material_items', ['id' => $id]);
    }

    /**
     * Delete all material items for a section.
     *
     * @param int $sectionid The section ID.
     */
    public static function delete_section_items(int $sectionid): void {
        global $DB;
        $DB->delete_records('syllabus_material_items', ['sectionid' => $sectionid]);
    }

    /**
     * Save multiple material items from form data, replacing existing ones.
     *
     * @param int $syllabusid The syllabus ID.
     * @param int $sectionid The section ID.
     * @param array $items Array of item data arrays.
     */
    public static function save_items_from_form(int $syllabusid, int $sectionid, array $items): void {
        global $DB;

        // Delete existing items for this section.
        self::delete_section_items($sectionid);

        // Insert new items.
        $sortorder = 0;
        foreach ($items as $item) {
            if (empty(trim($item['title'] ?? ''))) {
                continue;
            }
            $record = (object) [
                'syllabusid' => $syllabusid,
                'sectionid' => $sectionid,
                'materialtype' => $item['materialtype'] ?? 'other',
                'title' => trim($item['title']),
                'author' => trim($item['author'] ?? ''),
                'description' => trim($item['description'] ?? ''),
                'url' => trim($item['url'] ?? ''),
                'required' => (int) ($item['required'] ?? 0),
                'sortorder' => $sortorder++,
            ];
            self::save_item($record);
        }
    }

    /**
     * Get the FontAwesome icon class for a material type.
     *
     * @param string $type The material type.
     * @return string The icon class.
     */
    public static function get_type_icon(string $type): string {
        return self::TYPE_ICONS[$type] ?? self::TYPE_ICONS['other'];
    }

    /**
     * Get available material types.
     *
     * @return array Associative array of type => display name.
     */
    public static function get_types(): array {
        $types = [];
        foreach (array_keys(self::TYPE_ICONS) as $type) {
            $types[$type] = get_string('materialtype_' . $type, 'syllabus');
        }
        return $types;
    }

    /**
     * Render study material items as HTML.
     *
     * @param int $sectionid The section ID.
     * @return string HTML string, empty if no items.
     */
    public static function render_html(int $sectionid): string {
        $items = self::get_section_items($sectionid);
        if (empty($items)) {
            return '';
        }

        $prescribed = array_filter($items, fn($i) => (int) $i->required === 1);
        $recommended = array_filter($items, fn($i) => (int) $i->required === 0);

        $html = '<div class="mod-syllabus-materials-list mt-3">';

        if (!empty($prescribed)) {
            $html .= '<h4 class="h6 fw-bold">' . get_string('prescribedmaterials', 'syllabus') . '</h4>';
            $html .= self::render_items_list($prescribed);
        }

        if (!empty($recommended)) {
            $html .= '<h4 class="h6 fw-bold mt-3">' . get_string('recommendedmaterials', 'syllabus') . '</h4>';
            $html .= self::render_items_list($recommended);
        }

        $html .= '</div>';
        return $html;
    }

    /**
     * Render a list of material items.
     *
     * @param array $items Array of item records.
     * @return string HTML string.
     */
    private static function render_items_list(array $items): string {
        $html = '<ul class="list-unstyled">';
        foreach ($items as $item) {
            $icon = self::get_type_icon($item->materialtype);
            $colour = self::TYPE_COLOURS[$item->materialtype] ?? self::TYPE_COLOURS['other'];
            $typename = get_string('materialtype_' . $item->materialtype, 'syllabus');

            $html .= '<li class="mod-syllabus-material-item d-flex align-items-start mb-2">';
            $html .= '<span class="mod-syllabus-material-icon me-2" title="' . s($typename) . '">';
            $html .= '<i class="fa ' . $icon . '" style="color:' . $colour . '"></i>';
            $html .= '</span>';
            $html .= '<div>';
            $html .= '<strong>' . s($item->title) . '</strong>';
            if (!empty($item->author)) {
                $html .= ' &mdash; ' . s($item->author);
            }
            if (!empty($item->description)) {
                $html .= '<br><small class="text-muted">' . s($item->description) . '</small>';
            }
            if (!empty($item->url)) {
                $html .= '<br><a href="' . s($item->url) . '" target="_blank" rel="noopener">';
                $html .= '<i class="fa fa-external-link"></i> ';
                $html .= get_string('accessmaterial', 'syllabus') . '</a>';
            }
            $html .= '</div></li>';
        }
        $html .= '</ul>';
        return $html;
    }
}
