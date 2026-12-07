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
 * Course page inline renderer for mod_syllabus.
 *
 * Renders the syllabus content directly within the course section,
 * fetching content via AJAX and injecting it below the activity link.
 *
 * @module      mod_syllabus/course_inline
 * @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';
import Notification from 'core/notification';
import {getString} from 'core/str';
import {init as initEditLink} from 'mod_syllabus/edit_link';

/**
 * Initialise the inline syllabus display on the course page.
 *
 * @param {number} cmId The course module ID.
 * @param {number} syllabusId The syllabus instance ID.
 */
export const init = async(cmId, syllabusId) => {
    initEditLink();
    const cmElement = document.getElementById(`module-${cmId}`);
    if (!cmElement) {
        return;
    }

    // Hide the activity item (link, icon, etc.) since content renders inline.
    // But keep it visible in edit mode so the teacher can access the module settings menu.
    const isEditMode = document.body.classList.contains('editing');
    const activityItem = cmElement.querySelector('.activity-item');
    if (activityItem && !isEditMode) {
        activityItem.style.display = 'none';
    }

    // Create a container for the inline content.
    const inlineContainer = document.createElement('div');
    inlineContainer.className = 'mod-syllabus mod-syllabus-inline mt-2';
    inlineContainer.id = `mod-syllabus-inline-${syllabusId}`;

    // Show a loading spinner while fetching.
    inlineContainer.innerHTML = '<div class="text-center p-3">' +
        '<span class="spinner-border spinner-border-sm" role="status"></span>' +
        '</div>';

    // Insert the container directly into the course module element.
    cmElement.appendChild(inlineContainer);

    try {
        const data = await Ajax.call([{
            methodname: 'mod_syllabus_get_content',
            args: {cmid: cmId},
        }])[0];

        inlineContainer.innerHTML = buildInlineContent(data, cmId, syllabusId);

        // Initialise acknowledgement if needed.
        if (data.completionacknowledge && !data.acknowledged) {
            initAcknowledge(inlineContainer, syllabusId, cmId);
        }
    } catch (err) {
        Notification.exception(err);
        inlineContainer.innerHTML = '<div class="alert alert-danger">Failed to load syllabus content.</div>';
    }
};

/**
 * Build the inline HTML content with tabs.
 *
 * @param {Object} data The syllabus data from the web service.
 * @param {number} cmId The course module ID.
 * @param {number} syllabusId The syllabus instance ID.
 * @returns {string} The HTML string.
 */
const buildInlineContent = (data, cmId, syllabusId) => {
    const isPills = data.tabstyle === 'pills';
    const navClass = isPills ? 'nav-pills' : 'nav-tabs';
    const uniqueId = `inline-${syllabusId}`;

    let html = '';

    // Toolbar: search + PDF + edit.
    html += '<div class="mod-syllabus-toolbar d-flex justify-content-between align-items-center mb-3">';
    html += '<div class="mod-syllabus-search flex-grow-1 me-2">';
    html += `<input type="text" class="form-control form-control-sm" `;
    html += `id="syllabus-search-${uniqueId}" placeholder="" `;
    html += `aria-label="Search syllabus">`;
    html += '</div>';
    html += '<div class="mod-syllabus-actions d-flex gap-2">';
    html += `<button class="btn btn-outline-secondary btn-sm" id="syllabus-pdf-${uniqueId}" `;
    html += `title="Export as PDF">`;
    html += '<i class="fa fa-file-pdf-o"></i></button>';
    if (data.canedit) {
        html += `<a href="${data.editurl}" class="btn btn-outline-primary btn-sm" data-action="mod-syllabus-edit-section">`;
        html += '<i class="fa fa-pencil"></i></a>';
    }
    html += '</div></div>';

    // Tab navigation.
    html += `<ul class="nav ${navClass} mod-syllabus-nav mb-3" id="syllabus-tabs-${uniqueId}" role="tablist">`;
    data.sections.forEach((section, index) => {
        const active = index === 0 ? 'active' : '';
        const selected = index === 0 ? 'true' : 'false';
        html += '<li class="nav-item" role="presentation">';
        html += `<button class="nav-link ${active}" data-bs-toggle="tab" `;
        html += `data-bs-target="#${uniqueId}-section-${section.id}" type="button" role="tab" `;
        html += `aria-controls="${uniqueId}-section-${section.id}" aria-selected="${selected}">`;
        html += `${section.title}</button></li>`;
    });
    html += '</ul>';

    // Tab content.
    html += `<div class="tab-content mod-syllabus-content" id="syllabus-content-${uniqueId}">`;
    data.sections.forEach((section, index) => {
        const active = index === 0 ? 'show active' : '';
        html += `<div class="tab-pane fade ${active}" id="${uniqueId}-section-${section.id}" `;
        html += `role="tabpanel" data-sectionid="${section.id}" data-sectiontype="${section.sectiontype}">`;
        html += `<div class="mod-syllabus-section-content">${section.content}</div>`;
        html += '</div>';
    });
    html += '</div>';

    // Acknowledgement area.
    if (data.completionacknowledge) {
        if (data.acknowledged) {
            html += '<div class="alert alert-success mt-3 mb-0">';
            html += '<i class="fa fa-check-circle"></i> ';
            html += '<span class="inline-ack-message"></span>';
            html += '</div>';
        } else {
            html += '<div class="mod-syllabus-acknowledgement mt-3 p-3 border rounded">';
            html += '<div class="form-check mb-2">';
            html += `<input class="form-check-input" type="checkbox" id="inline-ack-check-${uniqueId}">`;
            html += `<label class="form-check-label" for="inline-ack-check-${uniqueId}">`;
            html += '<span class="inline-ack-label"></span>';
            html += '</label></div>';
            html += `<button class="btn btn-primary" id="inline-ack-btn-${uniqueId}" disabled>`;
            html += '<span class="inline-ack-btn-label"></span></button>';
            html += '</div>';
        }
    }

    // Populate language strings asynchronously.
    populateStrings(uniqueId);

    return html;
};

/**
 * Populate language string placeholders.
 *
 * @param {string} uniqueId The unique ID prefix.
 */
const populateStrings = async(uniqueId) => {
    // Small delay to let the DOM render first.
    await new Promise((resolve) => setTimeout(resolve, 50));

    const [searchStr, ackStr, ackDoneStr] = await Promise.all([
        getString('searchsyllabus', 'syllabus'),
        getString('acknowledgesyllabus', 'syllabus'),
        getString('syllabusacknowledged', 'syllabus'),
    ]);

    const searchInput = document.getElementById(`syllabus-search-${uniqueId}`);
    if (searchInput) {
        searchInput.placeholder = searchStr;
        searchInput.setAttribute('aria-label', searchStr);
    }

    document.querySelectorAll(`#mod-syllabus-inline-${uniqueId.replace('inline-', '')} .inline-ack-label`)
        .forEach((el) => {
            el.textContent = ackStr;
        });
    document.querySelectorAll(`#mod-syllabus-inline-${uniqueId.replace('inline-', '')} .inline-ack-btn-label`)
        .forEach((el) => {
            el.textContent = ackStr;
        });
    document.querySelectorAll(`#mod-syllabus-inline-${uniqueId.replace('inline-', '')} .inline-ack-message`)
        .forEach((el) => {
            el.textContent = ackDoneStr;
        });

    // Initialise inline search.
    if (searchInput) {
        initInlineSearch(searchInput);
    }

    // Initialise PDF export.
    const pdfBtn = document.getElementById(`syllabus-pdf-${uniqueId}`);
    if (pdfBtn) {
        pdfBtn.addEventListener('click', (e) => {
            e.preventDefault();
            exportInlinePdf(uniqueId);
        });
    }
};

/**
 * Simple search within the inline content.
 *
 * @param {HTMLElement} input The search input element.
 */
const initInlineSearch = (input) => {
    let timer = null;
    input.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(() => {
            const query = input.value.trim().toLowerCase();
            const container = input.closest('.mod-syllabus');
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
                return;
            }

            // Highlight matches in all section content.
            container.querySelectorAll('.mod-syllabus-section-content').forEach((section) => {
                highlightText(section, query);
            });
        }, 300);
    });
};

/**
 * Highlight matching text within an element.
 *
 * @param {HTMLElement} element The element to search within.
 * @param {string} query The text to highlight (lowercase).
 */
const highlightText = (element, query) => {
    const walker = document.createTreeWalker(element, NodeFilter.SHOW_TEXT, null);
    const textNodes = [];
    while (walker.nextNode()) {
        textNodes.push(walker.currentNode);
    }
    textNodes.forEach((node) => {
        const index = node.textContent.toLowerCase().indexOf(query);
        if (index === -1) {
            return;
        }
        const text = node.textContent;
        const before = document.createTextNode(text.substring(0, index));
        const mark = document.createElement('mark');
        mark.className = 'mod-syllabus-highlight';
        mark.textContent = text.substring(index, index + query.length);
        const after = document.createTextNode(text.substring(index + query.length));
        const parent = node.parentNode;
        parent.insertBefore(before, node);
        parent.insertBefore(mark, node);
        parent.insertBefore(after, node);
        parent.removeChild(node);
    });
};

/**
 * Export the inline syllabus content as a printable page.
 *
 * @param {string} uniqueId The unique ID prefix.
 */
const exportInlinePdf = (uniqueId) => {
    const container = document.getElementById(`mod-syllabus-inline-${uniqueId.replace('inline-', '')}`);
    if (!container) {
        return;
    }

    let printContent = '';
    container.querySelectorAll('.tab-pane').forEach((pane) => {
        const tabId = pane.id;
        const tabBtn = container.querySelector(`[data-bs-target="#${tabId}"]`);
        const title = tabBtn ? tabBtn.textContent.trim() : 'Section';
        const content = pane.querySelector('.mod-syllabus-section-content');
        if (content) {
            printContent += `<div class="syllabus-print-section"><h2>${title}</h2>${content.innerHTML}</div>`;
        }
    });

    const printWindow = window.open('', '_blank');
    if (!printWindow) {
        return;
    }
    printWindow.document.write(`<!DOCTYPE html><html><head><title>${document.title}</title>
        <style>body{font-family:Georgia,serif;max-width:800px;margin:0 auto;padding:2rem;color:#333;line-height:1.6}
        h1{text-align:center;border-bottom:2px solid #333;padding-bottom:.5rem;margin-bottom:2rem}
        h2{color:#444;border-bottom:1px solid #ccc;padding-bottom:.3rem;margin-top:2rem}
        .syllabus-print-section{page-break-inside:avoid;margin-bottom:1.5rem}
        table{width:100%;border-collapse:collapse;margin:1rem 0}th,td{border:1px solid #ccc;padding:.5rem;text-align:left}
        img{max-width:100%}@media print{body{padding:0}}</style>
        </head><body><h1>${document.title}</h1>${printContent}</body></html>`);
    printWindow.document.close();
    printWindow.focus();
    printWindow.print();
};

/**
 * Initialise acknowledgement within the inline view.
 *
 * @param {HTMLElement} container The inline container.
 * @param {number} syllabusId The syllabus instance ID.
 * @param {number} cmId The course module ID.
 */
const initAcknowledge = (container, syllabusId, cmId) => {
    const uniqueId = `inline-${syllabusId}`;
    // Small delay for DOM to be ready.
    setTimeout(() => {
        const checkbox = document.getElementById(`inline-ack-check-${uniqueId}`);
        const btn = document.getElementById(`inline-ack-btn-${uniqueId}`);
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
                const msg = await getString('syllabusacknowledged', 'syllabus');
                const wrapper = checkbox.closest('.mod-syllabus-acknowledgement');
                if (wrapper) {
                    wrapper.innerHTML = `<div class="alert alert-success mb-0">
                        <i class="fa fa-check-circle"></i> ${msg}</div>`;
                }
            } catch (err) {
                Notification.exception(err);
                btn.disabled = false;
                const label = await getString('acknowledgesyllabus', 'syllabus');
                btn.textContent = label;
            }
        });
    }, 100);
};
