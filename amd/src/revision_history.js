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
 * Revision history interactive features for mod_syllabus.
 *
 * @module      mod_syllabus/revision_history
 * @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Initialise the revision history page interactivity.
 *
 * @param {number} cmid The course module ID.
 */
export const init = (cmid) => {
    const container = document.querySelector(`.mod-syllabus-revision-history[data-cmid="${cmid}"]`);
    if (!container) {
        return;
    }

    // Handle expand/collapse of content diff rows.
    container.addEventListener('click', (e) => {
        const toggleBtn = e.target.closest('.mod-syllabus-revision-toggle');
        if (!toggleBtn) {
            return;
        }

        const revisionId = toggleBtn.dataset.revisionid;
        const detailRow = document.getElementById(`revision-detail-${revisionId}`);
        if (!detailRow) {
            return;
        }

        const isExpanded = toggleBtn.getAttribute('aria-expanded') === 'true';
        toggleBtn.setAttribute('aria-expanded', !isExpanded);
        detailRow.classList.toggle('d-none');

        // Swap the icon direction.
        const icon = toggleBtn.querySelector('img');
        if (icon) {
            if (isExpanded) {
                icon.src = icon.src.replace('expanded', 'collapsed');
            } else {
                icon.src = icon.src.replace('collapsed', 'expanded');
            }
        }
    });
};
