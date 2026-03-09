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
 * Acknowledgement functionality for mod_syllabus.
 *
 * @module      mod_syllabus/acknowledge
 * @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';
import {getString} from 'core/str';
import Notification from 'core/notification';

/**
 * Initialise the acknowledgement functionality.
 *
 * @param {number} syllabusId The syllabus instance ID.
 * @param {number} cmId The course module ID.
 */
export const init = (syllabusId, cmId) => {
    const checkbox = document.getElementById(`acknowledge-check-${syllabusId}`);
    const btn = document.getElementById(`acknowledge-btn-${syllabusId}`);
    const form = document.getElementById(`syllabus-acknowledge-form-${syllabusId}`);

    if (!checkbox || !btn || !form) {
        return;
    }

    // Enable/disable button based on checkbox.
    checkbox.addEventListener('change', () => {
        btn.disabled = !checkbox.checked;
    });

    // Handle form submission via AJAX.
    form.addEventListener('submit', async(e) => {
        e.preventDefault();

        if (!checkbox.checked) {
            return;
        }

        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status"></span>';

        try {
            await Ajax.call([{
                methodname: 'mod_syllabus_acknowledge',
                args: {
                    syllabusid: syllabusId,
                    cmid: cmId,
                },
            }])[0];

            const successMsg = await getString('syllabusacknowledged', 'syllabus');
            const wrapper = form.parentNode;
            wrapper.innerHTML = `<div class="alert alert-success mb-0">
                <i class="fa fa-check-circle"></i> ${successMsg}
            </div>`;
        } catch (err) {
            Notification.exception(err);
            btn.disabled = false;
            btn.textContent = await getString('acknowledgesyllabus', 'syllabus');
        }
    });
};
