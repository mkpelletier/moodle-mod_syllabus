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
 * Search functionality for mod_syllabus.
 *
 * @module      mod_syllabus/search
 * @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {getString} from 'core/str';

/** @var {number|null} Debounce timer. */
let debounceTimer = null;

/**
 * Initialise the search functionality.
 *
 * @param {number} syllabusId The syllabus instance ID.
 */
export const init = (syllabusId) => {
    const searchInput = document.getElementById(`syllabus-search-${syllabusId}`);
    if (!searchInput) {
        return;
    }

    searchInput.addEventListener('input', (e) => {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(() => {
            performSearch(syllabusId, e.target.value.trim());
        }, 300);
    });

    // Allow clearing with Escape key.
    searchInput.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            e.target.value = '';
            performSearch(syllabusId, '');
        }
    });
};

/**
 * Perform a search across all syllabus section content.
 *
 * @param {number} syllabusId The syllabus instance ID.
 * @param {string} query The search query.
 */
const performSearch = async(syllabusId, query) => {
    const container = document.getElementById(`mod-syllabus-${syllabusId}`);
    if (!container) {
        return;
    }

    // Remove previous highlights.
    container.querySelectorAll('.mod-syllabus-highlight').forEach((el) => {
        const parent = el.parentNode;
        parent.replaceChild(document.createTextNode(el.textContent), el);
        parent.normalize();
    });

    if (!query) {
        // Reset visibility.
        container.querySelectorAll('.mod-syllabus-search-hidden').forEach((el) => {
            el.classList.remove('mod-syllabus-search-hidden');
        });
        return;
    }

    const lowerQuery = query.toLowerCase();
    const sections = container.querySelectorAll('.mod-syllabus-section-content');
    let foundAny = false;

    sections.forEach((section) => {
        const sectionEl = section.closest('[data-sectionid]');
        const text = section.textContent.toLowerCase();

        if (text.includes(lowerQuery)) {
            foundAny = true;
            if (sectionEl) {
                sectionEl.classList.remove('mod-syllabus-search-hidden');
            }
            highlightText(section, query);
        } else {
            if (sectionEl) {
                sectionEl.classList.add('mod-syllabus-search-hidden');
            }
        }
    });

    // Also search tab/accordion titles.
    container.querySelectorAll('.nav-link, .accordion-button, .card-title').forEach((el) => {
        const text = el.textContent.toLowerCase();
        if (text.includes(lowerQuery)) {
            foundAny = true;
        }
    });

    if (!foundAny) {
        const noResults = await getString('searchnoresults', 'syllabus');
        showNoResults(container, noResults);
    } else {
        hideNoResults(container);
    }
};

/**
 * Highlight matching text within an element.
 *
 * @param {HTMLElement} element The element to search within.
 * @param {string} query The text to highlight.
 */
const highlightText = (element, query) => {
    const walker = document.createTreeWalker(element, NodeFilter.SHOW_TEXT, null);
    const textNodes = [];

    while (walker.nextNode()) {
        textNodes.push(walker.currentNode);
    }

    textNodes.forEach((node) => {
        const text = node.textContent;
        const lowerText = text.toLowerCase();
        const lowerQuery = query.toLowerCase();
        const index = lowerText.indexOf(lowerQuery);

        if (index === -1) {
            return;
        }

        const before = document.createTextNode(text.substring(0, index));
        const highlight = document.createElement('mark');
        highlight.className = 'mod-syllabus-highlight';
        highlight.textContent = text.substring(index, index + query.length);
        const after = document.createTextNode(text.substring(index + query.length));

        const parent = node.parentNode;
        parent.insertBefore(before, node);
        parent.insertBefore(highlight, node);
        parent.insertBefore(after, node);
        parent.removeChild(node);
    });
};

/**
 * Show a "no results" message.
 *
 * @param {HTMLElement} container The syllabus container.
 * @param {string} message The message to display.
 */
const showNoResults = (container, message) => {
    hideNoResults(container);
    const alert = document.createElement('div');
    alert.className = 'alert alert-info mod-syllabus-no-results';
    alert.textContent = message;
    const content = container.querySelector('.tab-content, .mod-syllabus-accordion, .mod-syllabus-cards');
    if (content) {
        content.prepend(alert);
    }
};

/**
 * Hide the "no results" message.
 *
 * @param {HTMLElement} container The syllabus container.
 */
const hideNoResults = (container) => {
    const existing = container.querySelector('.mod-syllabus-no-results');
    if (existing) {
        existing.remove();
    }
};
