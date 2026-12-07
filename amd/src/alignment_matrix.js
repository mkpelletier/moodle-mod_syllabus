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
 * Lets editors link outcomes and assessments by toggling alignment matrix cells.
 *
 * @module      mod_syllabus/alignment_matrix
 * @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';
import Notification from 'core/notification';

const SELECTORS = {
    cell: '.mod-syllabus-alignment-matrix[data-editable] .mod-syllabus-matrix-cell[data-outcomeid]',
};

const CLASSES = {
    aligned: 'mod-syllabus-matrix-aligned',
    unaligned: 'mod-syllabus-matrix-unaligned',
    busy: 'mod-syllabus-matrix-busy',
};

let initialised = false;

/**
 * Show or clear the "unaligned" warning on the row and column headers of a cell.
 *
 * @param {HTMLElement} cell The cell that changed.
 */
const refreshHeaders = (cell) => {
    const row = cell.closest('tr');
    const table = cell.closest('table');
    const assessmentId = cell.dataset.assessmentid;

    const rowHeader = row.querySelector('th');
    const rowAligned = row.querySelector(`.${CLASSES.aligned}`) !== null;
    rowHeader?.classList.toggle(CLASSES.unaligned, !rowAligned);

    const colHeader = table.querySelector(`thead th[data-assessmentid="${assessmentId}"]`);
    const colAligned = table.querySelector(
        `tbody .${CLASSES.aligned}[data-assessmentid="${assessmentId}"]`
    ) !== null;
    colHeader?.classList.toggle(CLASSES.unaligned, !colAligned);
};

/**
 * Show a cell as linked or not.
 *
 * @param {HTMLElement} cell The cell.
 * @param {boolean} aligned Whether the outcome and assessment are linked.
 */
const setCellState = (cell, aligned) => {
    cell.classList.toggle(CLASSES.aligned, aligned);
    cell.setAttribute('aria-pressed', aligned ? 'true' : 'false');
    cell.innerHTML = aligned ? '<i class="fa fa-check text-success" aria-hidden="true"></i>' : '';
    refreshHeaders(cell);
};

/**
 * Save the opposite state of a cell, then show it.
 *
 * @param {HTMLElement} cell The cell to toggle.
 * @param {number} cmId The course module ID.
 */
const toggleCell = async(cell, cmId) => {
    if (cell.classList.contains(CLASSES.busy)) {
        return;
    }
    const aligned = !cell.classList.contains(CLASSES.aligned);
    cell.classList.add(CLASSES.busy);
    cell.setAttribute('aria-busy', 'true');

    try {
        await Ajax.call([{
            methodname: 'mod_syllabus_toggle_alignment',
            args: {
                cmid: cmId,
                outcomeid: parseInt(cell.dataset.outcomeid, 10),
                assessmentid: parseInt(cell.dataset.assessmentid, 10),
                aligned: aligned,
            },
        }])[0];
        setCellState(cell, aligned);
    } catch (err) {
        Notification.exception(err);
    } finally {
        cell.classList.remove(CLASSES.busy);
        cell.removeAttribute('aria-busy');
    }
};

/**
 * Listen for clicks and Enter or Space on editable matrix cells.
 *
 * @param {number} cmId The course module ID.
 */
export const init = (cmId) => {
    if (initialised) {
        return;
    }
    initialised = true;

    document.addEventListener('click', (e) => {
        const cell = e.target.closest(SELECTORS.cell);
        if (cell) {
            e.preventDefault();
            toggleCell(cell, cmId);
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key !== 'Enter' && e.key !== ' ') {
            return;
        }
        const cell = e.target.closest(SELECTORS.cell);
        if (cell) {
            e.preventDefault();
            toggleCell(cell, cmId);
        }
    });
};
