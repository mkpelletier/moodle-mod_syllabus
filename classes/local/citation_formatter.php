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
 * Citation formatter for mod_syllabus bibliography entries.
 *
 * @package     mod_syllabus
 * @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_syllabus\local;

defined('MOODLE_INTERNAL') || die();

/**
 * Formats bibliography entries according to citation styles.
 */
class citation_formatter {
    /**
     * Format a single entry according to the given style.
     *
     * @param object $entry The bibliography entry.
     * @param string $style The citation style (apa, harvard, turabian).
     * @return string Formatted HTML string.
     */
    public static function format(object $entry, string $style): string {
        // If raw text is provided and no structured data, use it as-is.
        if (!empty($entry->rawtext) && empty($entry->title)) {
            return s($entry->rawtext);
        }

        switch ($style) {
            case 'harvard':
                return self::format_harvard($entry);
            case 'turabian':
                return self::format_turabian($entry);
            case 'sbl':
                return self::format_sbl($entry);
            case 'chicago':
                return self::format_chicago($entry);
            case 'mla':
                return self::format_mla($entry);
            case 'apa':
            default:
                return self::format_apa($entry);
        }
    }

    /**
     * Format authors from JSON array into a string for APA style.
     *
     * @param string $authorsjson JSON array of author objects [{family, given}].
     * @return string Formatted author string.
     */
    private static function format_authors_apa(string $authorsjson): string {
        $authors = json_decode($authorsjson, true);
        if (empty($authors)) {
            return '';
        }

        $parts = [];
        foreach ($authors as $i => $author) {
            $family = $author['family'] ?? '';
            $given = $author['given'] ?? '';
            // APA: Last, F. M.
            $initials = '';
            if ($given) {
                $names = preg_split('/\s+/', $given);
                foreach ($names as $name) {
                    $initials .= mb_strtoupper(mb_substr($name, 0, 1)) . '.';
                    if (count($names) > 1) {
                        $initials .= ' ';
                    }
                }
                $initials = trim($initials);
            }
            $parts[] = s($family) . ', ' . $initials;
        }

        if (count($parts) === 1) {
            return $parts[0];
        }
        if (count($parts) === 2) {
            return $parts[0] . ' & ' . $parts[1];
        }
        $last = array_pop($parts);
        return implode(', ', $parts) . ', & ' . $last;
    }

    /**
     * Format authors for Harvard style.
     *
     * @param string $authorsjson JSON array of author objects.
     * @return string Formatted author string.
     */
    private static function format_authors_harvard(string $authorsjson): string {
        $authors = json_decode($authorsjson, true);
        if (empty($authors)) {
            return '';
        }

        $parts = [];
        foreach ($authors as $author) {
            $family = $author['family'] ?? '';
            $given = $author['given'] ?? '';
            $initials = '';
            if ($given) {
                foreach (preg_split('/\s+/', $given) as $name) {
                    $initials .= mb_strtoupper(mb_substr($name, 0, 1)) . '.';
                }
            }
            $parts[] = s($family) . ', ' . $initials;
        }

        if (count($parts) <= 2) {
            return implode(' and ', $parts);
        }
        $last = array_pop($parts);
        return implode(', ', $parts) . ' and ' . $last;
    }

    /**
     * Format authors for Turabian style.
     *
     * @param string $authorsjson JSON array of author objects.
     * @return string Formatted author string.
     */
    private static function format_authors_turabian(string $authorsjson): string {
        $authors = json_decode($authorsjson, true);
        if (empty($authors)) {
            return '';
        }

        $parts = [];
        foreach ($authors as $i => $author) {
            $family = $author['family'] ?? '';
            $given = $author['given'] ?? '';
            if ($i === 0) {
                // First author: Last, First.
                $parts[] = s($family) . ', ' . s($given);
            } else {
                // Subsequent: First Last.
                $parts[] = s($given) . ' ' . s($family);
            }
        }

        if (count($parts) <= 2) {
            return implode(' and ', $parts);
        }
        $last = array_pop($parts);
        return implode(', ', $parts) . ', and ' . $last;
    }

    /**
     * Format in APA 7th edition style.
     *
     * @param object $entry The bibliography entry.
     * @return string Formatted HTML.
     */
    private static function format_apa(object $entry): string {
        $parts = [];

        // Authors.
        if (!empty($entry->authors)) {
            $parts[] = self::format_authors_apa($entry->authors);
        }

        // Year.
        if (!empty($entry->year)) {
            $parts[] = '(' . s($entry->year) . ').';
        }

        // Title.
        if (!empty($entry->title)) {
            if (in_array($entry->entrytype, ['book', 'chapter', 'thesis', 'report'])) {
                $parts[] = '<em>' . s($entry->title) . '</em>.';
            } else {
                $parts[] = s($entry->title) . '.';
            }
        }

        // Journal (articles).
        if (!empty($entry->journal)) {
            $journal = '<em>' . s($entry->journal) . '</em>';
            if (!empty($entry->volume)) {
                $journal .= ', <em>' . s($entry->volume) . '</em>';
                if (!empty($entry->issue)) {
                    $journal .= '(' . s($entry->issue) . ')';
                }
            }
            if (!empty($entry->pages)) {
                $journal .= ', ' . s($entry->pages);
            }
            $parts[] = $journal . '.';
        }

        // Publisher (books).
        if (!empty($entry->publisher) && empty($entry->journal)) {
            $pub = s($entry->publisher) . '.';
            if (!empty($entry->edition)) {
                $pub = '(' . s($entry->edition) . '). ' . $pub;
            }
            $parts[] = $pub;
        }

        // DOI or URL.
        if (!empty($entry->doi)) {
            $parts[] = '<a href="https://doi.org/' . s($entry->doi) . '" target="_blank" rel="noopener">'
                . 'https://doi.org/' . s($entry->doi) . '</a>';
        } else if (!empty($entry->url)) {
            $parts[] = '<a href="' . s($entry->url) . '" target="_blank" rel="noopener">'
                . s($entry->url) . '</a>';
        }

        return implode(' ', $parts);
    }

    /**
     * Format in Harvard style.
     *
     * @param object $entry The bibliography entry.
     * @return string Formatted HTML.
     */
    private static function format_harvard(object $entry): string {
        $parts = [];

        if (!empty($entry->authors)) {
            $parts[] = self::format_authors_harvard($entry->authors);
        }

        if (!empty($entry->year)) {
            $parts[] = s($entry->year) . '.';
        }

        if (!empty($entry->title)) {
            if (in_array($entry->entrytype, ['book', 'chapter', 'thesis', 'report'])) {
                $parts[] = '<em>' . s($entry->title) . '</em>.';
            } else {
                $parts[] = '\'' . s($entry->title) . '\'.';
            }
        }

        if (!empty($entry->journal)) {
            $journal = '<em>' . s($entry->journal) . '</em>';
            if (!empty($entry->volume)) {
                $journal .= ', ' . s($entry->volume);
                if (!empty($entry->issue)) {
                    $journal .= '(' . s($entry->issue) . ')';
                }
            }
            if (!empty($entry->pages)) {
                $journal .= ', pp. ' . s($entry->pages);
            }
            $parts[] = $journal . '.';
        }

        if (!empty($entry->publisher) && empty($entry->journal)) {
            $parts[] = s($entry->publisher) . '.';
        }

        if (!empty($entry->doi)) {
            $parts[] = 'doi: <a href="https://doi.org/' . s($entry->doi) . '" target="_blank" rel="noopener">'
                . s($entry->doi) . '</a>';
        } else if (!empty($entry->url)) {
            $parts[] = 'Available at: <a href="' . s($entry->url) . '" target="_blank" rel="noopener">'
                . s($entry->url) . '</a>';
        }

        return implode(' ', $parts);
    }

    /**
     * Format in Turabian style.
     *
     * @param object $entry The bibliography entry.
     * @return string Formatted HTML.
     */
    private static function format_turabian(object $entry): string {
        $parts = [];

        if (!empty($entry->authors)) {
            $parts[] = self::format_authors_turabian($entry->authors) . '.';
        }

        if (!empty($entry->title)) {
            if (in_array($entry->entrytype, ['book', 'chapter', 'thesis', 'report'])) {
                $parts[] = '<em>' . s($entry->title) . '</em>.';
            } else {
                $parts[] = '&ldquo;' . s($entry->title) . '.&rdquo;';
            }
        }

        if (!empty($entry->journal)) {
            $journal = '<em>' . s($entry->journal) . '</em>';
            if (!empty($entry->volume)) {
                $journal .= ' ' . s($entry->volume);
                if (!empty($entry->issue)) {
                    $journal .= ', no. ' . s($entry->issue);
                }
            }
            if (!empty($entry->year)) {
                $journal .= ' (' . s($entry->year) . ')';
            }
            if (!empty($entry->pages)) {
                $journal .= ': ' . s($entry->pages);
            }
            $parts[] = $journal . '.';
        }

        if (!empty($entry->publisher) && empty($entry->journal)) {
            $pub = s($entry->publisher);
            if (!empty($entry->year)) {
                $pub .= ', ' . s($entry->year);
            }
            $parts[] = $pub . '.';
        }

        if (!empty($entry->doi)) {
            $parts[] = '<a href="https://doi.org/' . s($entry->doi) . '" target="_blank" rel="noopener">'
                . 'https://doi.org/' . s($entry->doi) . '</a>.';
        } else if (!empty($entry->url)) {
            $parts[] = '<a href="' . s($entry->url) . '" target="_blank" rel="noopener">'
                . s($entry->url) . '</a>.';
        }

        return implode(' ', $parts);
    }

    /**
     * Format in SBL (Society of Biblical Literature) style.
     *
     * SBL bibliography format: Surname, Given. Title. Place: Publisher, Year.
     *
     * @param object $entry The bibliography entry.
     * @return string Formatted HTML.
     */
    private static function format_sbl(object $entry): string {
        $parts = [];

        // SBL uses Turabian-style author formatting.
        if (!empty($entry->authors)) {
            $parts[] = self::format_authors_turabian($entry->authors) . '.';
        }

        // Title.
        if (!empty($entry->title)) {
            if (in_array($entry->entrytype, ['book', 'chapter', 'thesis', 'report'])) {
                $parts[] = '<em>' . s($entry->title) . '</em>.';
            } else {
                $parts[] = '&ldquo;' . s($entry->title) . '.&rdquo;';
            }
        }

        // Journal (articles): Journal Volume (Year): pages.
        if (!empty($entry->journal)) {
            $journal = '<em>' . s($entry->journal) . '</em>';
            if (!empty($entry->volume)) {
                $journal .= ' ' . s($entry->volume);
            }
            if (!empty($entry->year)) {
                $journal .= ' (' . s($entry->year) . ')';
            }
            if (!empty($entry->pages)) {
                $journal .= ': ' . s($entry->pages);
            }
            $parts[] = $journal . '.';
        }

        // Publisher (books): Place: Publisher, Year.
        if (!empty($entry->publisher) && empty($entry->journal)) {
            $pub = s($entry->publisher);
            if (!empty($entry->year)) {
                $pub .= ', ' . s($entry->year);
            }
            $parts[] = $pub . '.';
        }

        // DOI or URL.
        if (!empty($entry->doi)) {
            $parts[] = '<a href="https://doi.org/' . s($entry->doi) . '" target="_blank" rel="noopener">'
                . 'https://doi.org/' . s($entry->doi) . '</a>.';
        } else if (!empty($entry->url)) {
            $parts[] = '<a href="' . s($entry->url) . '" target="_blank" rel="noopener">'
                . s($entry->url) . '</a>.';
        }

        return implode(' ', $parts);
    }

    /**
     * Format in Chicago Notes-Bibliography style.
     *
     * Very similar to Turabian (Turabian is based on Chicago).
     *
     * @param object $entry The bibliography entry.
     * @return string Formatted HTML.
     */
    private static function format_chicago(object $entry): string {
        // Chicago bibliography format is essentially Turabian.
        return self::format_turabian($entry);
    }

    /**
     * Format authors for MLA style.
     *
     * MLA: First author "Surname, First Name." Subsequent: "First Name Surname."
     *
     * @param string $authorsjson JSON array of author objects.
     * @return string Formatted author string.
     */
    private static function format_authors_mla(string $authorsjson): string {
        $authors = json_decode($authorsjson, true);
        if (empty($authors)) {
            return '';
        }

        $parts = [];
        foreach ($authors as $i => $author) {
            $family = $author['family'] ?? '';
            $given = $author['given'] ?? '';
            if ($i === 0) {
                $parts[] = s($family) . ', ' . s($given);
            } else {
                $parts[] = s($given) . ' ' . s($family);
            }
        }

        if (count($parts) === 1) {
            return $parts[0];
        }
        if (count($parts) === 2) {
            return $parts[0] . ', and ' . $parts[1];
        }
        // MLA: for 3+ authors, use first author + "et al."
        return $parts[0] . ', et al';
    }

    /**
     * Format in MLA 9th edition style.
     *
     * @param object $entry The bibliography entry.
     * @return string Formatted HTML.
     */
    private static function format_mla(object $entry): string {
        $parts = [];

        if (!empty($entry->authors)) {
            $parts[] = self::format_authors_mla($entry->authors) . '.';
        }

        // Title: books in italics, articles in quotes.
        if (!empty($entry->title)) {
            if (in_array($entry->entrytype, ['book', 'chapter', 'thesis', 'report'])) {
                $parts[] = '<em>' . s($entry->title) . '</em>.';
            } else {
                $parts[] = '&ldquo;' . s($entry->title) . '.&rdquo;';
            }
        }

        // Journal: MLA uses vol., no., year, pp.
        if (!empty($entry->journal)) {
            $journal = '<em>' . s($entry->journal) . '</em>';
            $extras = [];
            if (!empty($entry->volume)) {
                $extras[] = 'vol. ' . s($entry->volume);
            }
            if (!empty($entry->issue)) {
                $extras[] = 'no. ' . s($entry->issue);
            }
            if (!empty($entry->year)) {
                $extras[] = s($entry->year);
            }
            if (!empty($entry->pages)) {
                $extras[] = 'pp. ' . s($entry->pages);
            }
            if (!empty($extras)) {
                $journal .= ', ' . implode(', ', $extras);
            }
            $parts[] = $journal . '.';
        }

        // Publisher (books).
        if (!empty($entry->publisher) && empty($entry->journal)) {
            $pub = s($entry->publisher);
            if (!empty($entry->year)) {
                $pub .= ', ' . s($entry->year);
            }
            $parts[] = $pub . '.';
        }

        // DOI or URL.
        if (!empty($entry->doi)) {
            $parts[] = '<a href="https://doi.org/' . s($entry->doi) . '" target="_blank" rel="noopener">'
                . 'https://doi.org/' . s($entry->doi) . '</a>.';
        } else if (!empty($entry->url)) {
            $parts[] = '<a href="' . s($entry->url) . '" target="_blank" rel="noopener">'
                . s($entry->url) . '</a>.';
        }

        return implode(' ', $parts);
    }
}
