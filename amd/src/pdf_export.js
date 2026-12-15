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
 * PDF export functionality for mod_syllabus.
 *
 * Uses the browser's print API with a clean print stylesheet
 * to generate a printable/PDF version of the syllabus.
 *
 * @module      mod_syllabus/pdf_export
 * @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Initialise the PDF export functionality.
 *
 * @param {number} syllabusId The syllabus instance ID.
 */
export const init = (syllabusId) => {
    const btn = document.getElementById(`syllabus-pdf-${syllabusId}`);
    if (!btn) {
        return;
    }

    btn.addEventListener('click', (e) => {
        e.preventDefault();
        exportPdf(syllabusId);
    });
};

/**
 * Generate a printable view of the syllabus and trigger print dialog.
 *
 * @param {number} syllabusId The syllabus instance ID.
 */
const exportPdf = (syllabusId) => {
    const container = document.getElementById(`mod-syllabus-${syllabusId}`);
    if (!container) {
        return;
    }

    let printContent = '';

    // Gather all section content (visible across all display styles).
    // Exclude hidden sections (marked with mod-syllabus-hidden-section class).
    const sections = container.querySelectorAll('[data-sectionid]:not(.mod-syllabus-hidden-section)');
    const hiddenContents = container.querySelectorAll(
        '.mod-syllabus-card-content:not(.mod-syllabus-hidden-section)'
    );

    // Use visible tab/accordion content or hidden card content.
    let contentSources = hiddenContents.length > 0 ? hiddenContents : sections;

    // Also filter out sections whose parent card is hidden (cards layout).
    contentSources = Array.from(contentSources).filter(
        (el) => !el.closest('.mod-syllabus-hidden-section')
    );

    contentSources.forEach((section) => {
        const title = getTitle(section, container);
        const content = section.querySelector('.mod-syllabus-section-content');
        if (content) {
            // Notes for markers are for staff on screen only: never print them.
            const copy = content.cloneNode(true);
            copy.querySelectorAll('.mod-syllabus-assessment-notes').forEach((notes) => notes.remove());
            printContent += `<div class="syllabus-print-section">`;
            printContent += `<h2>${title}</h2>`;
            printContent += copy.innerHTML;
            printContent += `</div>`;
        }
    });

    // Open print window.
    const printWindow = window.open('', '_blank');
    if (!printWindow) {
        return;
    }

    printWindow.document.write(`
        <!DOCTYPE html>
        <html>
        <head>
            <title>${document.title}</title>
            <style>
                body {
                    font-family: Georgia, 'Times New Roman', serif;
                    max-width: 800px;
                    margin: 0 auto;
                    padding: 2rem;
                    color: #333;
                    line-height: 1.6;
                }
                h1 {
                    text-align: center;
                    border-bottom: 2px solid #333;
                    padding-bottom: 0.5rem;
                    margin-bottom: 2rem;
                }
                h2 {
                    color: #444;
                    border-bottom: 1px solid #ccc;
                    padding-bottom: 0.3rem;
                    margin-top: 2rem;
                }
                .syllabus-print-section {
                    page-break-inside: avoid;
                    margin-bottom: 1.5rem;
                }
                table {
                    width: 100%;
                    border-collapse: collapse;
                    margin: 1rem 0;
                }
                th, td {
                    border: 1px solid #ccc;
                    padding: 0.5rem;
                    text-align: left;
                }
                img {
                    max-width: 100%;
                }
                .mod-syllabus-bloom-picker,
                .mod-syllabus-completion-badge,
                .mod-syllabus-matrix-edithint,
                .mod-syllabus-assessment-warning,
                .mod-syllabus-assessment-icon,
                .mod-syllabus-assessment-outcomes summary .mod-syllabus-assessment-outcome-badge,
                .d-print-none {
                    display: none;
                }
                .visually-hidden,
                .sr-only,
                .mod-syllabus-assessment-sr {
                    position: absolute;
                    width: 1px;
                    height: 1px;
                    margin: -1px;
                    overflow: hidden;
                    clip: rect(0, 0, 0, 0);
                    white-space: nowrap;
                }
                .mod-syllabus-assessment-summary {
                    margin: 0 0 0.75rem;
                    color: #555;
                }
                .mod-syllabus-assessment-summary-sep {
                    margin: 0 0.4rem;
                }
                .mod-syllabus-assessment-list,
                .mod-syllabus-assessment-outcome-list {
                    list-style: none;
                    padding: 0;
                    margin: 0;
                }
                .mod-syllabus-assessment-item {
                    border: 1px solid #ccc;
                    border-radius: 6px;
                    padding: 0.75rem 1rem;
                    margin-bottom: 0.75rem;
                    page-break-inside: avoid;
                    break-inside: avoid;
                }
                .mod-syllabus-assessment-head {
                    display: flex;
                    align-items: center;
                    gap: 0.75rem;
                }
                .mod-syllabus-assessment-title {
                    flex: 1;
                }
                .mod-syllabus-assessment-name {
                    margin: 0;
                    font-size: 1.05rem;
                }
                .mod-syllabus-assessment-type,
                .mod-syllabus-assessment-noweight {
                    margin: 0;
                    font-size: 0.85rem;
                    color: #555;
                }
                .mod-syllabus-assessment-weight {
                    display: flex;
                    align-items: center;
                    gap: 0.5rem;
                }
                .mod-syllabus-assessment-donut {
                    width: 2.25rem;
                    height: 2.25rem;
                    -webkit-print-color-adjust: exact;
                    print-color-adjust: exact;
                }
                .mod-syllabus-assessment-donut-track {
                    stroke: #eee;
                }
                .mod-syllabus-assessment-donut-slice {
                    stroke: #bbb;
                }
                .mod-syllabus-assessment-donut-own {
                    stroke: #333;
                }
                .mod-syllabus-assessment-weight-value {
                    font-weight: bold;
                }
                .mod-syllabus-assessment-description,
                .mod-syllabus-assessment-outcomes {
                    margin-top: 0.5rem;
                }
                .mod-syllabus-assessment-outcomes {
                    font-size: 0.9rem;
                }
                .mod-syllabus-assessment-outcomes summary {
                    list-style: none;
                    font-weight: bold;
                }
                .mod-syllabus-assessment-outcomes summary::-webkit-details-marker {
                    display: none;
                }
                .mod-syllabus-assessment-outcome-badge {
                    display: inline-block;
                    margin-right: 0.35rem;
                    padding: 0 0.45rem;
                    border: 1px solid #999;
                    border-radius: 1rem;
                    font-size: 0.8rem;
                    font-weight: bold;
                }
                @media print {
                    body { padding: 0; }
                }
            </style>
        </head>
        <body>
            <h1>${document.title}</h1>
            ${printContent}
        </body>
        </html>
    `);
    printWindow.document.close();
    // Collapsible details, such as the outcomes an assessment measures, are printed open.
    printWindow.document.querySelectorAll('details').forEach((details) => {
        details.open = true;
    });
    printWindow.focus();
    printWindow.print();
};

/**
 * Get the title for a section element.
 *
 * @param {HTMLElement} section The section element.
 * @param {HTMLElement} container The main syllabus container.
 * @returns {string} The section title.
 */
const getTitle = (section, container) => {
    const sectionId = section.dataset.sectionid;

    // Try tab button.
    const tab = container.querySelector(`#tab-${sectionId}`);
    if (tab) {
        return tab.textContent.trim();
    }

    // Try accordion header.
    const accordionBtn = container.querySelector(`#heading-${sectionId} .accordion-button`);
    if (accordionBtn) {
        return accordionBtn.textContent.trim();
    }

    // Try card title.
    const card = container.querySelector(`[data-sectionid="${sectionId}"] .card-title`);
    if (card) {
        return card.textContent.trim();
    }

    return 'Section';
};
