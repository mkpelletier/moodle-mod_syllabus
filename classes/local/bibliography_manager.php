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
 * Bibliography entry manager for mod_syllabus.
 *
 * @package     mod_syllabus
 * @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_syllabus\local;

defined('MOODLE_INTERNAL') || die();

/**
 * Manages structured bibliography entries with citation formatting.
 */
class bibliography_manager {
    /** @var array Valid entry types. */
    public const ENTRY_TYPES = ['book', 'article', 'chapter', 'webpage', 'thesis', 'report'];

    /** @var array Valid citation styles. */
    public const CITATION_STYLES = ['apa', 'harvard', 'turabian', 'sbl', 'chicago', 'mla'];

    /**
     * Get all bibliography entries for a syllabus, sorted by author.
     *
     * @param int $syllabusid The syllabus ID.
     * @return array Array of entry records.
     */
    public static function get_entries(int $syllabusid): array {
        global $DB;
        return $DB->get_records('syllabus_bib_entries', ['syllabusid' => $syllabusid], 'sortorder ASC');
    }

    /**
     * Get entries for a specific section.
     *
     * @param int $sectionid The section ID.
     * @return array Array of entry records.
     */
    public static function get_section_entries(int $sectionid): array {
        global $DB;
        return $DB->get_records('syllabus_bib_entries', ['sectionid' => $sectionid], 'sortorder ASC');
    }

    /**
     * Save a bibliography entry (insert or update).
     *
     * @param object $data The entry data.
     * @return int The entry ID.
     */
    public static function save_entry(object $data): int {
        global $DB;

        $now = time();
        $data->timemodified = $now;

        if (!empty($data->id)) {
            $DB->update_record('syllabus_bib_entries', $data);
            return $data->id;
        }

        $data->timecreated = $now;
        return $DB->insert_record('syllabus_bib_entries', $data);
    }

    /**
     * Delete a bibliography entry.
     *
     * @param int $id The entry ID.
     */
    public static function delete_entry(int $id): void {
        global $DB;
        $DB->delete_records('syllabus_bib_entries', ['id' => $id]);
    }

    /**
     * Delete all entries for a section.
     *
     * @param int $sectionid The section ID.
     */
    public static function delete_section_entries(int $sectionid): void {
        global $DB;
        $DB->delete_records('syllabus_bib_entries', ['sectionid' => $sectionid]);
    }

    /**
     * Save multiple entries from form data, replacing existing ones.
     *
     * @param int $syllabusid The syllabus ID.
     * @param int $sectionid The section ID.
     * @param array $entries Array of entry data arrays.
     */
    public static function save_entries_from_form(int $syllabusid, int $sectionid, array $entries): void {
        self::delete_section_entries($sectionid);

        $sortorder = 0;
        foreach ($entries as $entry) {
            // Skip entries with no title and no raw text.
            if (empty(trim($entry['title'] ?? '')) && empty(trim($entry['rawtext'] ?? ''))) {
                continue;
            }
            $record = (object) [
                'syllabusid' => $syllabusid,
                'sectionid' => $sectionid,
                'entrytype' => $entry['entrytype'] ?? 'book',
                'authors' => $entry['authors'] ?? '[]',
                'title' => trim($entry['title'] ?? ''),
                'year' => trim($entry['year'] ?? ''),
                'publisher' => trim($entry['publisher'] ?? ''),
                'journal' => trim($entry['journal'] ?? ''),
                'volume' => trim($entry['volume'] ?? ''),
                'issue' => trim($entry['issue'] ?? ''),
                'pages' => trim($entry['pages'] ?? ''),
                'doi' => trim($entry['doi'] ?? ''),
                'isbn' => trim($entry['isbn'] ?? ''),
                'url' => trim($entry['url'] ?? ''),
                'edition' => trim($entry['edition'] ?? ''),
                'editors' => $entry['editors'] ?? '[]',
                'rawtext' => trim($entry['rawtext'] ?? ''),
                'sortorder' => $sortorder++,
            ];
            self::save_entry($record);
        }
    }

    /**
     * Render all bibliography entries as formatted HTML.
     *
     * @param int $sectionid The section ID.
     * @param string $style The citation style.
     * @return string HTML string, empty if no entries.
     */
    public static function render_html(int $sectionid, string $style = 'apa'): string {
        $entries = self::get_section_entries($sectionid);
        if (empty($entries)) {
            return '';
        }

        // Sort by first author surname.
        usort($entries, function ($a, $b) {
            $authorsa = json_decode($a->authors ?? '[]', true);
            $authorsb = json_decode($b->authors ?? '[]', true);
            $surnamea = $authorsa[0]['family'] ?? $a->rawtext ?? '';
            $surnameb = $authorsb[0]['family'] ?? $b->rawtext ?? '';
            return strcasecmp($surnamea, $surnameb);
        });

        $stylename = get_string('citationstyle_' . $style, 'syllabus');
        $html = '<div class="mod-syllabus-bibliography mt-3">';
        $html .= '<div class="mb-2"><span class="badge bg-secondary">' . s($stylename) . '</span></div>';
        $html .= '<div class="mod-syllabus-bib-entries">';

        foreach ($entries as $entry) {
            $formatted = citation_formatter::format($entry, $style);
            $html .= '<p class="mod-syllabus-bib-entry" data-entryid="' . $entry->id . '">';
            $html .= $formatted;
            $html .= '</p>';
        }

        $html .= '</div></div>';
        return $html;
    }

    /**
     * Lookup DOI metadata via CrossRef API.
     *
     * @param string $doi The DOI to look up.
     * @return object|null Structured entry data or null on failure.
     */
    public static function lookup_doi(string $doi): ?object {
        $doi = trim($doi);
        // Strip URL prefix if present.
        $doi = preg_replace('#^https?://doi\.org/#', '', $doi);

        $url = 'https://api.crossref.org/works/' . urlencode($doi);
        $curl = new \curl();
        $curl->setopt(['CURLOPT_TIMEOUT' => 10]);
        $response = $curl->get($url);

        if ($curl->get_errno() || empty($response)) {
            return null;
        }

        $data = json_decode($response, true);
        if (empty($data['message'])) {
            return null;
        }

        $msg = $data['message'];
        $authors = [];
        foreach ($msg['author'] ?? [] as $author) {
            $authors[] = [
                'family' => $author['family'] ?? '',
                'given' => $author['given'] ?? '',
            ];
        }

        $entry = (object) [
            'entrytype' => !empty($msg['container-title']) ? 'article' : 'book',
            'authors' => json_encode($authors),
            'title' => $msg['title'][0] ?? '',
            'year' => (string) ($msg['published-print']['date-parts'][0][0]
                ?? $msg['published-online']['date-parts'][0][0]
                ?? $msg['created']['date-parts'][0][0]
                ?? ''),
            'publisher' => $msg['publisher'] ?? '',
            'journal' => $msg['container-title'][0] ?? '',
            'volume' => $msg['volume'] ?? '',
            'issue' => $msg['issue'] ?? '',
            'pages' => $msg['page'] ?? '',
            'doi' => $doi,
            'isbn' => $msg['ISBN'][0] ?? '',
            'url' => '',
        ];

        return $entry;
    }

    /**
     * Lookup ISBN metadata via Open Library API.
     *
     * @param string $isbn The ISBN to look up.
     * @return object|null Structured entry data or null on failure.
     */
    public static function lookup_isbn(string $isbn): ?object {
        $isbn = preg_replace('/[^0-9X]/', '', strtoupper(trim($isbn)));

        $url = 'https://openlibrary.org/api/books?bibkeys=ISBN:' . urlencode($isbn) . '&format=json&jscmd=data';
        $curl = new \curl();
        $curl->setopt(['CURLOPT_TIMEOUT' => 10]);
        $response = $curl->get($url);

        if ($curl->get_errno() || empty($response)) {
            return null;
        }

        $data = json_decode($response, true);
        $key = 'ISBN:' . $isbn;
        if (empty($data[$key])) {
            return null;
        }

        $book = $data[$key];
        $authors = [];
        foreach ($book['authors'] ?? [] as $author) {
            $nameparts = explode(' ', $author['name'] ?? '', 2);
            $authors[] = [
                'given' => $nameparts[0] ?? '',
                'family' => $nameparts[1] ?? $nameparts[0] ?? '',
            ];
        }

        $entry = (object) [
            'entrytype' => 'book',
            'authors' => json_encode($authors),
            'title' => $book['title'] ?? '',
            'year' => (string) ($book['publish_date'] ?? ''),
            'publisher' => $book['publishers'][0]['name'] ?? '',
            'journal' => '',
            'volume' => '',
            'issue' => '',
            'pages' => (string) ($book['number_of_pages'] ?? ''),
            'doi' => '',
            'isbn' => $isbn,
            'url' => $book['url'] ?? '',
        ];

        return $entry;
    }

    /**
     * Get available entry types.
     *
     * @return array Associative array of type => display name.
     */
    public static function get_entry_types(): array {
        $types = [];
        foreach (self::ENTRY_TYPES as $type) {
            $types[$type] = get_string('bibtype_' . $type, 'syllabus');
        }
        return $types;
    }

    /**
     * Get available citation styles.
     *
     * @return array Associative array of style => display name.
     */
    public static function get_citation_styles(): array {
        $styles = [];
        foreach (self::CITATION_STYLES as $style) {
            $styles[$style] = get_string('citationstyle_' . $style, 'syllabus');
        }
        return $styles;
    }
}
