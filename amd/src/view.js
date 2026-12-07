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
 * Main view module for mod_syllabus.
 *
 * @module      mod_syllabus/view
 * @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {init as initSearch} from 'mod_syllabus/search';
import {init as initPdf} from 'mod_syllabus/pdf_export';
import {init as initAcknowledge} from 'mod_syllabus/acknowledge';
import {init as initCards} from 'mod_syllabus/cards';
import {init as initModal} from 'mod_syllabus/modal_view';
import {init as initDarkmode} from 'mod_syllabus/darkmode';
import {init as initEditLink} from 'mod_syllabus/edit_link';

/**
 * Initialise the syllabus view.
 *
 * @param {number} syllabusId The syllabus instance ID.
 * @param {number} cmId The course module ID.
 * @param {string} displayStyle The display style.
 */
export const init = (syllabusId, cmId, displayStyle) => {
    initEditLink();
    const container = document.getElementById(`mod-syllabus-${syllabusId}`);
    if (!container) {
        return;
    }

    // Initialise search.
    initSearch(syllabusId);

    // Initialise PDF export.
    initPdf(syllabusId);

    // Initialise acknowledgement.
    initAcknowledge(syllabusId, cmId);

    // Initialise display-style-specific features.
    if (displayStyle === 'cards') {
        initCards(syllabusId);
    }

    if (displayStyle === 'modal') {
        initModal(syllabusId);
    }

    // Initialise dark mode toggle.
    initDarkmode(syllabusId);
};
