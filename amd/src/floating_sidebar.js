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
 * Floating sidebar for mod_syllabus.
 *
 * Renders a persistent floating tab on the left edge of the viewport.
 * Clicking the tab slides out a panel with the full syllabus content,
 * tab navigation, search, and dark mode support.
 *
 * @module      mod_syllabus/floating_sidebar
 * @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';
import Notification from 'core/notification';
import {getString} from 'core/str';
import {applyToggle, isDark} from 'mod_syllabus/darkmode';
import {init as initEditLink} from 'mod_syllabus/edit_link';

/** @type {HTMLElement|null} The sidebar panel element. */
let panel = null;

/** @type {HTMLElement|null} The floating tab element. */
let tab = null;

/** @type {HTMLElement|null} The backdrop overlay. */
let backdrop = null;

/** @type {boolean} Whether content has been loaded. */
let contentLoaded = false;

/** @type {Object|null} Cached syllabus data. */
let cachedData = null;

/**
 * Map section types to Font Awesome icon classes.
 * @type {Object<string, string>}
 */
const SECTION_ICONS = {
    introduction: 'fa-info-circle',
    outcomes: 'fa-bullseye',
    studymaterials: 'fa-book',
    assessments: 'fa-tasks',
    bibliography: 'fa-quote-left',
    schedule: 'fa-calendar',
    teachingteam: 'fa-users',
    custom: 'fa-file-text-o',
};

/**
 * Initialise the floating sidebar.
 *
 * @param {number} cmId The course module ID.
 * @param {number} syllabusId The syllabus instance ID.
 * @param {string} syllabusName The syllabus name.
 */
export const init = (cmId, syllabusId, syllabusName) => {
    initEditLink();
    // Prevent double-initialisation.
    if (document.getElementById('mod-syllabus-floating-tab')) {
        return;
    }

    createFloatingTab(syllabusName);
    createBackdrop();
    createPanel(syllabusName);

    tab.addEventListener('click', async() => {
        if (!contentLoaded) {
            await loadContent(cmId);
        }
        openPanel();
    });

    // Also intercept the activity link on the course page.
    const cmElement = document.getElementById(`module-${cmId}`);
    if (cmElement) {
        const activityLink = cmElement.querySelector('a.aalink, a.activityname a, a[data-action="view-activity"]');
        if (activityLink) {
            activityLink.addEventListener('click', async(e) => {
                e.preventDefault();
                e.stopPropagation();
                if (!contentLoaded) {
                    await loadContent(cmId);
                }
                openPanel();
            });
        }
    }
};

/**
 * Try to append the tab inside format_simple's cog container.
 *
 * @returns {boolean} True if successfully appended.
 */
const appendToContainer = () => {
    const container = document.querySelector('.simple-cog-container');
    if (container) {
        tab.classList.add('mod-syllabus-floating-tab--inline');
        container.appendChild(tab);
        return true;
    }
    return false;
};

/**
 * Create the floating tab element on the left edge.
 *
 * @param {string} name The syllabus name.
 */
const createFloatingTab = (name) => {
    tab = document.createElement('button');
    tab.id = 'mod-syllabus-floating-tab';
    tab.className = 'mod-syllabus-floating-tab';
    tab.setAttribute('aria-label', name);
    tab.setAttribute('title', name);
    tab.innerHTML = '<i class="fa fa-info-circle"></i>';

    // Try to slot into format_simple's button stack.
    if (appendToContainer()) {
        return;
    }

    // Standalone: append to body. CSS handles positioning below the drawer toggle.
    document.body.appendChild(tab);

    // The format_simple container may appear after our init; watch for it.
    const observer = new MutationObserver(() => {
        if (appendToContainer()) {
            observer.disconnect();
        }
    });
    observer.observe(document.body, {childList: true, subtree: true});
};

/**
 * Create the backdrop overlay.
 */
const createBackdrop = () => {
    backdrop = document.createElement('div');
    backdrop.className = 'mod-syllabus-sidebar-backdrop';
    backdrop.addEventListener('click', closePanel);
    document.body.appendChild(backdrop);
};

/**
 * Create the sidebar panel.
 *
 * @param {string} name The syllabus name.
 */
const createPanel = (name) => {
    panel = document.createElement('div');
    panel.id = 'mod-syllabus-sidebar-panel';
    panel.className = 'mod-syllabus-sidebar-panel';
    panel.setAttribute('role', 'dialog');
    panel.setAttribute('aria-label', name);
    panel.setAttribute('aria-modal', 'true');

    panel.innerHTML = `
        <div class="mod-syllabus-sidebar-header">
            <h5 class="mod-syllabus-sidebar-title">${escapeHtml(name)}</h5>
            <div class="mod-syllabus-sidebar-actions">
                <button class="btn btn-outline-secondary btn-sm mod-syllabus-darkmode-toggle"
                        id="sidebar-darkmode-toggle" data-str="toggledarkmode">
                    <i class="fa ${isDark() ? 'fa-sun-o' : 'fa-moon-o'}"></i>
                </button>
                <button class="btn btn-outline-secondary btn-sm mod-syllabus-sidebar-close"
                        id="mod-syllabus-sidebar-close" data-str-aria="sidebar_close">
                    <i class="fa fa-times"></i>
                </button>
            </div>
        </div>
        <div class="mod-syllabus-sidebar-search">
            <input type="text" class="form-control form-control-sm"
                   id="mod-syllabus-sidebar-search-input"
                   data-str-placeholder="searchsyllabus">
        </div>
        <div class="mod-syllabus-sidebar-nav-container"></div>
        <div class="mod-syllabus-sidebar-body">
            <div class="d-flex justify-content-center py-5">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden" data-str-text="loading">${''}</span>
                </div>
            </div>
        </div>
        <div class="mod-syllabus-sidebar-footer"></div>
    `;

    document.body.appendChild(panel);

    // Populate panel-level language strings.
    populateStrings();

    // Close button handler.
    panel.querySelector('#mod-syllabus-sidebar-close').addEventListener('click', closePanel);

    // Dark mode toggle.
    const darkBtn = panel.querySelector('#sidebar-darkmode-toggle');
    applyToggle(panel, darkBtn);

    // Search handler.
    const searchInput = panel.querySelector('#mod-syllabus-sidebar-search-input');
    let searchTimer = null;
    searchInput.addEventListener('input', () => {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => handleSearch(searchInput.value.trim()), 300);
    });

    // Keyboard: Escape to close.
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && panel.classList.contains('open')) {
            closePanel();
        }
    });
};

/**
 * Open the sidebar panel with animation.
 */
const openPanel = () => {
    panel.classList.add('open');
    backdrop.classList.add('open');
    tab.classList.add('hidden');
    document.body.classList.add('mod-syllabus-sidebar-open');

    // Trap focus inside panel.
    const firstFocusable = panel.querySelector('button, input, [tabindex]');
    if (firstFocusable) {
        firstFocusable.focus();
    }
};

/**
 * Close the sidebar panel with animation.
 */
const closePanel = () => {
    panel.classList.remove('open');
    backdrop.classList.remove('open');
    tab.classList.remove('hidden');
    document.body.classList.remove('mod-syllabus-sidebar-open');
};

/**
 * Load syllabus content via AJAX.
 *
 * @param {number} cmId The course module ID.
 */
const loadContent = async(cmId) => {
    try {
        const data = await Ajax.call([{
            methodname: 'mod_syllabus_get_content',
            args: {cmid: cmId},
        }])[0];

        cachedData = data;
        contentLoaded = true;
        renderContent(data, cmId);

    } catch (err) {
        Notification.exception(err);
        const body = panel.querySelector('.mod-syllabus-sidebar-body');
        const message = await getString('errornosyllabus', 'syllabus');
        body.innerHTML = '<div class="alert alert-danger m-3">' + escapeHtml(message) + '</div>';
    }
};

/**
 * Render the syllabus content inside the sidebar panel.
 *
 * @param {Object} data The syllabus data from the AJAX service.
 * @param {number} cmId The course module ID.
 */
const renderContent = (data, cmId) => {
    const navContainer = panel.querySelector('.mod-syllabus-sidebar-nav-container');
    const body = panel.querySelector('.mod-syllabus-sidebar-body');
    const footer = panel.querySelector('.mod-syllabus-sidebar-footer');

    const isPills = data.tabstyle === 'pills';
    const navClass = isPills ? 'nav-pills' : 'nav-tabs';

    // Filter out hidden sections (editors receive them with visible=false).
    const visibleSections = data.sections.filter(s => s.visible !== false);

    // Build navigation tabs with icons and tooltips.
    let navHtml = `<ul class="nav ${navClass} mod-syllabus-nav mod-syllabus-sidebar-nav" role="tablist">`;
    visibleSections.forEach((section, index) => {
        const active = index === 0 ? 'active' : '';
        const selected = index === 0 ? 'true' : 'false';
        const iconClass = SECTION_ICONS[section.sectiontype] || SECTION_ICONS.custom;
        const title = escapeHtml(section.title);
        navHtml += `<li class="nav-item" role="presentation">`;
        navHtml += `<button class="nav-link ${active}" data-bs-toggle="tab" `;
        navHtml += `data-bs-target="#sidebar-section-${section.id}" type="button" role="tab" `;
        navHtml += `aria-controls="sidebar-section-${section.id}" aria-selected="${selected}" `;
        navHtml += `title="${title}" data-bs-tooltip="tooltip" data-bs-placement="bottom">`;
        navHtml += `<i class="fa ${iconClass}"></i>`;
        navHtml += `</button></li>`;
    });
    navHtml += `</ul>`;
    navContainer.innerHTML = navHtml;

    // Initialise Bootstrap tooltips on the nav buttons.
    initTooltips(navContainer);

    // Build tab content.
    let contentHtml = '<div class="tab-content mod-syllabus-content">';
    visibleSections.forEach((section, index) => {
        const active = index === 0 ? 'show active' : '';
        contentHtml += `<div class="tab-pane fade ${active}" id="sidebar-section-${section.id}" `;
        contentHtml += `role="tabpanel" data-sectiontype="${section.sectiontype}" data-sectionid="${section.id}">`;
        contentHtml += `<div class="mod-syllabus-section-content">${section.content}</div>`;
        contentHtml += `</div>`;
    });
    contentHtml += '</div>';
    body.innerHTML = contentHtml;

    // Build footer.
    let footerHtml = '';

    // Acknowledgement.
    if (data.completionacknowledge) {
        if (data.acknowledged) {
            footerHtml += '<div class="alert alert-success mb-2 py-2 px-3">';
            footerHtml += '<i class="fa fa-check-circle"></i> ';
            footerHtml += '<span class="sidebar-ack-message"></span></div>';
        } else {
            footerHtml += '<div class="mod-syllabus-acknowledgement p-2 border rounded mb-2">';
            footerHtml += '<div class="form-check mb-1">';
            footerHtml += '<input class="form-check-input" type="checkbox" id="sidebar-ack-check">';
            footerHtml += '<label class="form-check-label small" for="sidebar-ack-check">';
            footerHtml += '<span class="sidebar-ack-label"></span></label></div>';
            footerHtml += '<button class="btn btn-primary btn-sm" id="sidebar-ack-btn" disabled>';
            footerHtml += '<span class="sidebar-ack-btn-label"></span></button></div>';
        }
    }

    // PDF export button.
    footerHtml += '<button class="btn btn-outline-secondary btn-sm me-2" id="sidebar-pdf-btn">';
    footerHtml += '<i class="fa fa-file-pdf-o"></i> <span class="sidebar-pdf-label"></span></button>';

    // Edit link.
    if (data.canedit) {
        footerHtml += `<a href="${data.editurl}" class="btn btn-outline-primary btn-sm" `;
        footerHtml += 'data-action="mod-syllabus-edit-section">';
        footerHtml += '<i class="fa fa-pencil"></i> <span class="sidebar-edit-label"></span></a>';
    }

    footer.innerHTML = footerHtml;

    // PDF export handler.
    const pdfBtn = footer.querySelector('#sidebar-pdf-btn');
    if (pdfBtn) {
        pdfBtn.addEventListener('click', () => {
            exportSidebarPdf(data);
        });
    }

    // Populate language strings.
    populateStrings();

    // Initialise acknowledgement.
    if (data.completionacknowledge && !data.acknowledged) {
        initAcknowledge(data.syllabusid, cmId);
    }

    // Add smooth tab transitions.
    navContainer.querySelectorAll('[data-bs-toggle="tab"]').forEach((tabBtn) => {
        tabBtn.addEventListener('shown.bs.tab', () => {
            const tabContent = body.querySelector('.tab-content');
            if (tabContent) {
                tabContent.style.opacity = '0';
                tabContent.style.transition = 'opacity 0.2s ease';
                requestAnimationFrame(() => {
                    tabContent.style.opacity = '1';
                });
            }
        });
    });
};

/**
 * Export the sidebar content as a printable PDF.
 *
 * @param {Object} data The syllabus data from the AJAX service.
 */
const exportSidebarPdf = (data) => {
    const visibleSections = data.sections.filter(s => s.visible !== false);
    let printContent = '';

    visibleSections.forEach((section) => {
        // Get the rendered content from the sidebar DOM (includes dynamic content).
        const pane = panel.querySelector(`#sidebar-section-${section.id}`);
        const sectionContent = pane
            ? pane.querySelector('.mod-syllabus-section-content')
            : null;
        const html = sectionContent ? sectionContent.innerHTML : section.content;

        printContent += `<div class="syllabus-print-section">`;
        printContent += `<h2>${escapeHtml(section.title)}</h2>`;
        printContent += html;
        printContent += `</div>`;
    });

    const printWindow = window.open('', '_blank');
    if (!printWindow) {
        return;
    }

    printWindow.document.write(`
        <!DOCTYPE html>
        <html>
        <head>
            <title>${escapeHtml(data.name)}</title>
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
                table { width: 100%; border-collapse: collapse; margin: 1rem 0; }
                th, td { border: 1px solid #ccc; padding: 0.5rem; text-align: left; }
                img { max-width: 100%; }
                .mod-syllabus-bloom-picker,
                .mod-syllabus-completion-badge { display: none; }
                .schedule-item { display: flex; gap: 1rem; padding: 0.5rem 0; border-bottom: 1px solid #eee; }
                .item-date { flex: 0 0 120px; font-weight: 600; }
                .item-title { flex: 1; }
                .item-time { flex: 0 0 100px; text-align: right; }
                @media print { body { padding: 0; } }
            </style>
        </head>
        <body>
            <h1>${escapeHtml(data.name)}</h1>
            ${printContent}
        </body>
        </html>
    `);
    printWindow.document.close();
    printWindow.focus();
    printWindow.print();
};

/**
 * Populate language string placeholders.
 */
const populateStrings = async() => {
    const ackLabel = panel.querySelector('.sidebar-ack-label');
    const ackBtnLabel = panel.querySelector('.sidebar-ack-btn-label');
    const ackMessage = panel.querySelector('.sidebar-ack-message');
    const editLabel = panel.querySelector('.sidebar-edit-label');
    const pdfLabel = panel.querySelector('.sidebar-pdf-label');

    const [ackStr, ackDoneStr, editStr, darkStr, closeStr, searchStr, loadingStr, pdfStr] = await Promise.all([
        getString('acknowledgesyllabus', 'syllabus'),
        getString('syllabusacknowledged', 'syllabus'),
        getString('editsection', 'syllabus'),
        getString('toggledarkmode', 'syllabus'),
        getString('sidebar_close', 'syllabus'),
        getString('searchsyllabus', 'syllabus'),
        getString('loading', 'core'),
        getString('exportpdf', 'syllabus'),
    ]);

    // Populate panel-level strings.
    const darkBtn = panel.querySelector('[data-str="toggledarkmode"]');
    if (darkBtn) {
        darkBtn.title = darkStr;
    }
    const closeBtn = panel.querySelector('[data-str-aria="sidebar_close"]');
    if (closeBtn) {
        closeBtn.setAttribute('aria-label', closeStr);
    }
    const searchInput = panel.querySelector('[data-str-placeholder="searchsyllabus"]');
    if (searchInput) {
        searchInput.placeholder = searchStr;
    }
    const loadingEl = panel.querySelector('[data-str-text="loading"]');
    if (loadingEl) {
        loadingEl.textContent = loadingStr;
    }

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
    if (pdfLabel) {
        pdfLabel.textContent = pdfStr;
    }
};

/**
 * Initialise the acknowledgement checkbox/button.
 *
 * @param {number} syllabusId The syllabus instance ID.
 * @param {number} cmId The course module ID.
 */
const initAcknowledge = (syllabusId, cmId) => {
    const checkbox = panel.querySelector('#sidebar-ack-check');
    const btn = panel.querySelector('#sidebar-ack-btn');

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
                wrapper.innerHTML = `<div class="alert alert-success mb-0 py-2 px-3">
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

/**
 * Handle search within the sidebar content.
 *
 * @param {string} query The search query.
 */
const handleSearch = (query) => {
    if (!cachedData) {
        return;
    }

    const body = panel.querySelector('.mod-syllabus-sidebar-body');
    const navContainer = panel.querySelector('.mod-syllabus-sidebar-nav-container');
    const panes = body.querySelectorAll('.tab-pane');
    const navLinks = navContainer.querySelectorAll('.nav-link');

    if (!query) {
        // Clear search: restore all sections and remove highlights.
        panes.forEach((pane) => {
            pane.classList.remove('mod-syllabus-search-hidden');
            removeHighlights(pane);
        });
        navLinks.forEach((link) => {
            link.classList.remove('mod-syllabus-search-hidden');
        });
        return;
    }

    const lowerQuery = query.toLowerCase();
    let firstVisible = null;

    cachedData.sections.forEach((section, index) => {
        const pane = body.querySelector(`#sidebar-section-${section.id}`);
        const navLink = navLinks[index];
        if (!pane || !navLink) {
            return;
        }

        const titleMatch = section.title.toLowerCase().includes(lowerQuery);
        const contentText = pane.textContent.toLowerCase();
        const contentMatch = contentText.includes(lowerQuery);

        if (titleMatch || contentMatch) {
            pane.classList.remove('mod-syllabus-search-hidden');
            navLink.classList.remove('mod-syllabus-search-hidden');
            if (!firstVisible) {
                firstVisible = {pane, navLink};
            }
            // Highlight matches in content.
            removeHighlights(pane);
            highlightText(pane, query);
        } else {
            pane.classList.add('mod-syllabus-search-hidden');
            navLink.classList.add('mod-syllabus-search-hidden');
        }
    });

    // Activate the first visible section.
    if (firstVisible) {
        navLinks.forEach((l) => l.classList.remove('active'));
        panes.forEach((p) => p.classList.remove('show', 'active'));
        firstVisible.navLink.classList.add('active');
        firstVisible.pane.classList.add('show', 'active');
    }
};

/**
 * Highlight matching text in an element.
 *
 * @param {HTMLElement} container The container to search within.
 * @param {string} query The text to highlight.
 */
const highlightText = (container, query) => {
    const walker = document.createTreeWalker(container, NodeFilter.SHOW_TEXT, null);
    const regex = new RegExp(`(${escapeRegex(query)})`, 'gi');
    const textNodes = [];

    let node;
    while ((node = walker.nextNode())) {
        if (regex.test(node.textContent)) {
            textNodes.push(node);
        }
        regex.lastIndex = 0;
    }

    textNodes.forEach((textNode) => {
        const span = document.createElement('span');
        span.innerHTML = textNode.textContent.replace(regex, '<mark class="mod-syllabus-highlight">$1</mark>');
        textNode.parentNode.replaceChild(span, textNode);
    });
};

/**
 * Remove all highlights from a container.
 *
 * @param {HTMLElement} container The container to clean.
 */
const removeHighlights = (container) => {
    container.querySelectorAll('mark.mod-syllabus-highlight').forEach((mark) => {
        const parent = mark.parentNode;
        parent.replaceChild(document.createTextNode(mark.textContent), mark);
        parent.normalize();
    });
    // Clean up wrapper spans from highlightText.
    container.querySelectorAll('span').forEach((span) => {
        if (!span.className && !span.id && span.attributes.length === 0) {
            const parent = span.parentNode;
            while (span.firstChild) {
                parent.insertBefore(span.firstChild, span);
            }
            parent.removeChild(span);
            parent.normalize();
        }
    });
};

/**
 * Initialise Bootstrap tooltips within a container.
 *
 * @param {HTMLElement} container The container with tooltip elements.
 */
const initTooltips = (container) => {
    require(['theme_boost/bootstrap/tooltip'], (Tooltip) => {
        container.querySelectorAll('[data-bs-tooltip="tooltip"]').forEach((el) => {
            const tip = new Tooltip(el, {trigger: 'hover'});
            el.addEventListener('click', () => {
                tip.hide();
            });
        });
    });
};

/**
 * Escape HTML to prevent XSS.
 *
 * @param {string} str The string to escape.
 * @returns {string} The escaped string.
 */
const escapeHtml = (str) => {
    const div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
};

/**
 * Escape a string for use in a regular expression.
 *
 * @param {string} str The string to escape.
 * @returns {string} The escaped string.
 */
const escapeRegex = (str) => str.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
