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
 * Modal view fallback for mod_syllabus view.php page.
 *
 * When a user navigates directly to view.php with modal display style,
 * the content is shown inline with smooth tab transitions.
 * The primary modal experience is handled by course_modal.js on the course page.
 *
 * @module      mod_syllabus/modal_view
 * @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Initialise — on view.php, modal style falls back to regular tab display with smooth transitions.
 * The primary modal entry point is course_modal.js on the course page.
 *
 * @param {number} syllabusId The syllabus instance ID.
 */
export const init = (syllabusId) => {
    const container = document.getElementById(`mod-syllabus-${syllabusId}`);
    if (!container) {
        return;
    }

    // On view.php, modal style displays using regular tabs — add smooth transitions.
    const tabContent = container.querySelector('.tab-content');
    if (tabContent) {
        tabContent.style.transition = 'opacity 0.2s ease';
    }
};
