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
 * Import preview and mode toggle for mod_syllabus.
 *
 * @module      mod_syllabus/import_preview
 * @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Initialise the import page interactivity.
 */
export const init = () => {
    const modeSelect = document.getElementById('id_importmode');
    const replaceWarning = document.getElementById('import-replace-warning');

    if (!modeSelect || !replaceWarning) {
        return;
    }

    const toggleWarning = () => {
        if (modeSelect.value === 'replace') {
            replaceWarning.classList.remove('d-none');
        } else {
            replaceWarning.classList.add('d-none');
        }
    };

    modeSelect.addEventListener('change', toggleWarning);
    toggleWarning();
};
