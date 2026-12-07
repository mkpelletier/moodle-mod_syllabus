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
 * Makes "Edit section" open the section on screen rather than the list of sections.
 *
 * Works in every display style: the active tab, the open accordion panel, or the card being read. With no section
 * on screen, the link keeps its own target.
 *
 * @module      mod_syllabus/edit_link
 * @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

const SELECTORS = {
    link: '[data-action="mod-syllabus-edit-section"]',
    root: '.mod-syllabus, .modal-content, .mod-syllabus-sidebar-panel',
};

let initialised = false;

/**
 * The ID of the section on screen inside a syllabus view.
 *
 * @param {HTMLElement} root The view's root element.
 * @returns {string|null} The section ID, or null when no single section is on screen.
 */
export const activeSectionId = (root) => {
    const pane = root.querySelector('.tab-pane.active[data-sectionid]');
    if (pane) {
        return pane.dataset.sectionid;
    }
    const openPanel = root.querySelector('.accordion-item[data-sectionid] .accordion-collapse.show');
    if (openPanel) {
        return openPanel.closest('[data-sectionid]').dataset.sectionid;
    }
    const card = root.querySelector('.mod-syllabus-card-content[data-sectionid]:not(.d-none)');
    if (card) {
        return card.dataset.sectionid;
    }
    return null;
};

/**
 * Point edit links at the section on screen when they are followed.
 */
export const init = () => {
    if (initialised) {
        return;
    }
    initialised = true;

    // Mouse clicks, keyboard activation and middle clicks all pass through here before the browser follows the link.
    const retarget = (e) => {
        const link = e.target.closest(SELECTORS.link);
        const root = link?.closest(SELECTORS.root);
        const sectionId = root ? activeSectionId(root) : null;
        if (!sectionId) {
            return;
        }
        const url = new URL(link.href, window.location.href);
        url.searchParams.set('sectionid', sectionId);
        link.href = url.toString();
    };
    document.addEventListener('click', retarget, true);
    document.addEventListener('auxclick', retarget, true);
};
