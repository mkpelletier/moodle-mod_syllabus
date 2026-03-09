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
 * Dark mode toggle for mod_syllabus.
 *
 * Persists the user's preference in localStorage so it carries
 * across page loads without needing a server round-trip.
 *
 * @module      mod_syllabus/darkmode
 * @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

const STORAGE_KEY = 'mod_syllabus_darkmode';
const DARK_CLASS = 'mod-syllabus-dark';

/**
 * Initialise the dark mode toggle for view.php (by syllabus ID).
 *
 * @param {number} syllabusId The syllabus instance ID.
 */
export const init = (syllabusId) => {
    const container = document.getElementById(`mod-syllabus-${syllabusId}`);
    const btn = document.getElementById(`syllabus-darkmode-${syllabusId}`);
    if (!container || !btn) {
        return;
    }
    applyToggle(container, btn);
};

/**
 * Apply dark mode toggle to any container/button pair.
 *
 * @param {HTMLElement} container The container to toggle dark mode on.
 * @param {HTMLElement} btn The toggle button.
 */
export const applyToggle = (container, btn) => {
    // Restore saved preference.
    const saved = localStorage.getItem(STORAGE_KEY);
    if (saved === 'true') {
        container.classList.add(DARK_CLASS);
        updateIcon(btn, true);
    }

    btn.addEventListener('click', (e) => {
        e.preventDefault();
        const isDark = container.classList.toggle(DARK_CLASS);
        localStorage.setItem(STORAGE_KEY, isDark ? 'true' : 'false');
        updateIcon(btn, isDark);
    });
};

/**
 * Check if dark mode is currently enabled.
 *
 * @returns {boolean} True if dark mode is saved as active.
 */
export const isDark = () => localStorage.getItem(STORAGE_KEY) === 'true';

/**
 * Update the toggle button icon.
 *
 * @param {HTMLElement} btn The toggle button.
 * @param {boolean} dark Whether dark mode is active.
 */
const updateIcon = (btn, dark) => {
    const icon = btn.querySelector('i');
    if (icon) {
        icon.className = dark ? 'fa fa-sun-o' : 'fa fa-moon-o';
    }
};
