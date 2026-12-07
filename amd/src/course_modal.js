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
 * Course page modal launcher for mod_syllabus.
 *
 * This module runs on the course page when the syllabus display style is 'modal'.
 * It intercepts clicks on the activity link and opens the syllabus in a large modal,
 * fetching the content via AJAX.
 *
 * @module      mod_syllabus/course_modal
 * @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';
import Modal from 'core/modal';
import Notification from 'core/notification';
import {getString} from 'core/str';
import {applyToggle, isDark} from 'mod_syllabus/darkmode';
import {init as initEditLink} from 'mod_syllabus/edit_link';

/**
 * Initialise the course page modal for a syllabus instance.
 *
 * @param {number} cmId The course module ID.
 * @param {number} syllabusId The syllabus instance ID.
 */
export const init = (cmId, syllabusId) => {
    initEditLink();
    // Find the activity link on the course page.
    const cmElement = document.getElementById(`module-${cmId}`);
    if (!cmElement) {
        return;
    }

    const activityLink = cmElement.querySelector('a.aalink, a.activityname a, a[data-action="view-activity"]');
    if (!activityLink) {
        return;
    }

    // Intercept clicks on the activity link.
    activityLink.addEventListener('click', async(e) => {
        e.preventDefault();
        e.stopPropagation();
        await openModal(cmId, syllabusId, activityLink.textContent.trim());
    });
};

/**
 * Open the syllabus modal, fetching content via AJAX.
 *
 * @param {number} cmId The course module ID.
 * @param {number} syllabusId The syllabus instance ID.
 * @param {string} fallbackTitle Fallback title for the modal.
 */
const openModal = async(cmId, syllabusId, fallbackTitle) => {
    try {
        // Fetch syllabus content.
        const data = await Ajax.call([{
            methodname: 'mod_syllabus_get_content',
            args: {cmid: cmId},
        }])[0];

        // Build the modal body HTML.
        const bodyHtml = buildModalBody(data);

        // Create and show modal. core/modal_factory was removed in Moodle 5.1; Modal.create exists since 4.3.
        const modal = await Modal.create({
            title: data.name || fallbackTitle,
            body: bodyHtml,
            large: true,
            removeOnClose: true,
        });

        modal.getRoot().addClass('mod-syllabus-modal');
        modal.show();

        // Initialise dark mode toggle in the modal body.
        const modalBody = modal.getRoot()[0].querySelector('.modal-body');
        const darkBtn = modal.getRoot()[0].querySelector('#modal-darkmode-toggle');
        if (modalBody && darkBtn) {
            applyToggle(modalBody, darkBtn);
        }

        // Initialise tab behaviour inside the modal after it's shown.
        initModalTabs(modal);

        // Initialise acknowledgement inside the modal.
        if (data.completionacknowledge && !data.acknowledged) {
            initModalAcknowledge(modal, syllabusId, cmId);
        }

    } catch (err) {
        Notification.exception(err);
    }
};

/**
 * Build the HTML body for the modal from syllabus data.
 *
 * @param {Object} data The syllabus data from the web service.
 * @returns {string} The HTML string.
 */
const buildModalBody = (data) => {
    const isPills = data.tabstyle === 'pills';
    const navClass = isPills ? 'nav-pills' : 'nav-tabs';
    const darkIcon = isDark() ? 'fa-sun-o' : 'fa-moon-o';

    let html = '';

    // Dark mode toggle.
    html += '<div class="d-flex justify-content-end mb-2">';
    html += '<button class="btn btn-outline-secondary btn-sm mod-syllabus-darkmode-toggle" ';
    html += 'id="modal-darkmode-toggle" title="Toggle dark mode">';
    html += `<i class="fa ${darkIcon}"></i></button>`;
    html += '</div>';

    // Tab navigation.
    html += `<ul class="nav ${navClass} mod-syllabus-nav mb-3" role="tablist">`;
    data.sections.forEach((section, index) => {
        const active = index === 0 ? 'active' : '';
        const selected = index === 0 ? 'true' : 'false';
        html += `<li class="nav-item" role="presentation">`;
        html += `<button class="nav-link ${active}" data-bs-toggle="tab" `;
        html += `data-bs-target="#modal-section-${section.id}" type="button" role="tab" `;
        html += `aria-controls="modal-section-${section.id}" aria-selected="${selected}">`;
        html += `${section.title}</button></li>`;
    });
    html += `</ul>`;

    // Tab content.
    html += `<div class="tab-content mod-syllabus-content">`;
    data.sections.forEach((section, index) => {
        const active = index === 0 ? 'show active' : '';
        html += `<div class="tab-pane fade ${active}" id="modal-section-${section.id}" `;
        html += `role="tabpanel" data-sectionid="${section.id}" data-sectiontype="${section.sectiontype}">`;
        html += `<div class="mod-syllabus-section-content">${section.content}</div>`;
        html += `</div>`;
    });
    html += `</div>`;

    // Acknowledgement area.
    if (data.completionacknowledge) {
        if (data.acknowledged) {
            html += `<div class="alert alert-success mt-3 mb-0">`;
            html += `<i class="fa fa-check-circle"></i> `;
            html += `<span class="modal-ack-message"></span>`;
            html += `</div>`;
        } else {
            html += `<div class="mod-syllabus-acknowledgement mt-3 p-3 border rounded">`;
            html += `<div class="form-check mb-2">`;
            html += `<input class="form-check-input" type="checkbox" id="modal-ack-check">`;
            html += `<label class="form-check-label" for="modal-ack-check">`;
            html += `<span class="modal-ack-label"></span>`;
            html += `</label></div>`;
            html += `<button class="btn btn-primary" id="modal-ack-btn" disabled>`;
            html += `<span class="modal-ack-btn-label"></span></button>`;
            html += `</div>`;
        }
    }

    // Edit link.
    if (data.canedit) {
        html += `<div class="mt-3"><a href="${data.editurl}" class="btn btn-outline-primary btn-sm" `;
        html += `data-action="mod-syllabus-edit-section">`;
        html += `<i class="fa fa-pencil"></i> `;
        html += `<span class="modal-edit-label"></span></a></div>`;
    }

    return html;
};

/**
 * Initialise Bootstrap tab behaviour inside the modal.
 *
 * @param {Object} modal The modal instance.
 */
const initModalTabs = (modal) => {
    const root = modal.getRoot()[0];
    if (!root) {
        return;
    }

    // Populate string placeholders.
    populateStrings(root);

    // Bootstrap tabs should work automatically via data-bs-toggle,
    // but we add smooth transitions.
    root.querySelectorAll('[data-bs-toggle="tab"]').forEach((tab) => {
        tab.addEventListener('shown.bs.tab', () => {
            const content = root.querySelector('.tab-content');
            if (content) {
                content.style.opacity = '0';
                content.style.transition = 'opacity 0.2s ease';
                requestAnimationFrame(() => {
                    content.style.opacity = '1';
                });
            }
        });
    });
};

/**
 * Populate language string placeholders in the modal.
 *
 * @param {HTMLElement} root The modal root element.
 */
const populateStrings = async(root) => {
    const ackLabel = root.querySelector('.modal-ack-label');
    const ackBtnLabel = root.querySelector('.modal-ack-btn-label');
    const ackMessage = root.querySelector('.modal-ack-message');
    const editLabel = root.querySelector('.modal-edit-label');

    const [ackStr, ackDoneStr, editStr] = await Promise.all([
        getString('acknowledgesyllabus', 'syllabus'),
        getString('syllabusacknowledged', 'syllabus'),
        getString('editsection', 'syllabus'),
    ]);

    if (ackLabel) {
        ackLabel.textContent = ackStr;
    }
    if (ackBtnLabel) {
        ackBtnLabel.textContent = ackStr;
    }
    if (ackMessage) {
        ackMessage.textContent = ackDoneStr;
    }
    if (editLabel) {
        editLabel.textContent = editStr;
    }
};

/**
 * Initialise the acknowledgement checkbox/button inside the modal.
 *
 * @param {Object} modal The modal instance.
 * @param {number} syllabusId The syllabus instance ID.
 * @param {number} cmId The course module ID.
 */
const initModalAcknowledge = (modal, syllabusId, cmId) => {
    const root = modal.getRoot()[0];
    const checkbox = root.querySelector('#modal-ack-check');
    const btn = root.querySelector('#modal-ack-btn');

    if (!checkbox || !btn) {
        return;
    }

    checkbox.addEventListener('change', () => {
        btn.disabled = !checkbox.checked;
    });

    btn.addEventListener('click', async() => {
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status"></span>';

        try {
            await Ajax.call([{
                methodname: 'mod_syllabus_acknowledge',
                args: {syllabusid: syllabusId, cmid: cmId},
            }])[0];

            const successMsg = await getString('syllabusacknowledged', 'syllabus');
            const wrapper = checkbox.closest('.mod-syllabus-acknowledgement');
            if (wrapper) {
                wrapper.innerHTML = `<div class="alert alert-success mb-0">
                    <i class="fa fa-check-circle"></i> ${successMsg}
                </div>`;
            }
        } catch (err) {
            Notification.exception(err);
            btn.disabled = false;
            const label = await getString('acknowledgesyllabus', 'syllabus');
            btn.textContent = label;
        }
    });
};
