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
 * Template picker for the syllabus section editor.
 *
 * @module      mod_syllabus/template_picker
 * @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';
import Notification from 'core/notification';
import {get_string as getString} from 'core/str';
import Templates from 'core/templates';

/** @var {Object} Store templates data after fetching. */
let templatesCache = null;

/**
 * Fetch available templates from the server.
 *
 * @param {string|null} sectiontype Optional section type filter.
 * @returns {Promise<Array>}
 */
const fetchTemplates = async(sectiontype) => {
    if (templatesCache && templatesCache.sectiontype === sectiontype) {
        return templatesCache.templates;
    }

    const result = await Ajax.call([{
        methodname: 'mod_syllabus_get_templates',
        args: {sectiontype: sectiontype || ''},
    }])[0];

    templatesCache = {sectiontype, templates: result.templates};
    return result.templates;
};

/**
 * Find the TinyMCE editor instance for the content editor.
 *
 * Moodle's TinyMCE registers editors under the textarea ID, not the
 * editable div ID. We search all tinymce instances for a match.
 *
 * @returns {Object|null} The TinyMCE editor instance, or null.
 */
const findTinyMCE = () => {
    if (typeof window.tinymce === 'undefined') {
        return null;
    }
    // Try the textarea ID directly (Moodle names it id_content_editor).
    const editor = window.tinymce.get('id_content_editor');
    if (editor) {
        return editor;
    }
    // Fallback: find any editor whose target textarea ID contains 'content_editor'.
    for (const ed of window.tinymce.get()) {
        if (ed.getElement && ed.getElement().id && ed.getElement().id.includes('content_editor')) {
            return ed;
        }
    }
    return null;
};

/**
 * Set content in the Moodle editor (TinyMCE or Atto).
 *
 * @param {string} editorId The editor element ID.
 * @param {string} content The HTML content to set.
 */
const setEditorContent = (editorId, content) => {
    // Try TinyMCE first.
    const tinyEditor = findTinyMCE();
    if (tinyEditor) {
        tinyEditor.setContent(content);
        tinyEditor.fire('change');
        return;
    }

    // Try Atto - the content is in an editable div.
    const attoEditor = document.getElementById(editorId)
        || document.querySelector(`[data-fieldtype="editor"] [contenteditable="true"]`);
    if (attoEditor && attoEditor.getAttribute('contenteditable') === 'true') {
        attoEditor.innerHTML = content;
        attoEditor.dispatchEvent(new Event('input', {bubbles: true}));

        // Also update the hidden textarea.
        const textarea = document.getElementById('id_content_editor');
        if (textarea) {
            textarea.value = content;
        }
        return;
    }

    // Fallback: directly set the textarea.
    const textarea = document.getElementById('id_content_editor') || document.getElementById(editorId);
    if (textarea) {
        textarea.value = content;
    }
};

/**
 * Initialise the template picker.
 *
 * @param {number} cmid The course module ID.
 * @param {number} sectionid The section ID being edited.
 * @param {string} sectiontype The section type.
 * @param {string} editorId The editor element ID.
 */
export const init = async(cmid, sectionid, sectiontype, editorId) => {
    const browseBtn = document.getElementById('template-browse-btn');
    if (!browseBtn) {
        return;
    }

    const pickerContainer = document.getElementById('template-picker-container');
    if (!pickerContainer) {
        return;
    }

    browseBtn.addEventListener('click', async() => {
        try {
            const templates = await fetchTemplates(sectiontype);

            const templateContext = {
                templates: templates,
                hastemplates: templates.length > 0,
                sectionid: sectionid,
            };

            const html = await Templates.renderForPromise('mod_syllabus/template_picker', templateContext);
            Templates.replaceNodeContents(pickerContainer, html.html, html.js);

            // Attach event handlers for the rendered picker.
            attachPickerEvents(pickerContainer, editorId);
        } catch (err) {
            Notification.exception(err);
        }
    });
};

/**
 * Attach event handlers to the template picker.
 *
 * @param {HTMLElement} container The picker container.
 * @param {string} editorId The editor element ID.
 */
const attachPickerEvents = (container, editorId) => {
    // Close button.
    container.querySelector('.mod-syllabus-template-picker-close')?.addEventListener('click', () => {
        container.innerHTML = '';
    });

    // Preview buttons.
    container.querySelectorAll('.mod-syllabus-template-preview-btn').forEach((btn) => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            const key = btn.dataset.templatekey;
            const preview = document.getElementById(`template-preview-${key}`);
            if (preview) {
                preview.classList.toggle('d-none');
            }
        });
    });

    // Apply buttons.
    container.querySelectorAll('.mod-syllabus-template-apply-btn').forEach((btn) => {
        btn.addEventListener('click', async(e) => {
            e.preventDefault();
            e.stopPropagation();
            const key = btn.dataset.templatekey;

            // Find the template content.
            const templates = templatesCache?.templates || [];
            const template = templates.find(t => t.key === key);
            if (!template) {
                return;
            }

            const applyTemplate = () => {
                setEditorContent(editorId, template.content);
                container.innerHTML = '';
            };

            // Confirm before replacing content the editor already holds.
            if (checkEditorHasContent(editorId)) {
                const [title, confirmMsg] = await Promise.all([
                    getString('applytemplate', 'syllabus'),
                    getString('applytemplate_confirm', 'syllabus'),
                ]);
                Notification.saveCancel(title, confirmMsg, title, applyTemplate);
                return;
            }

            applyTemplate();
        });
    });
};

/**
 * Check if the editor currently has content.
 *
 * @param {string} editorId The editor element ID.
 * @returns {boolean}
 */
const checkEditorHasContent = (editorId) => {
    // Try TinyMCE.
    const tinyEditor = findTinyMCE();
    if (tinyEditor) {
        const content = tinyEditor.getContent({format: 'text'}).trim();
        return content.length > 0;
    }

    // Try Atto.
    const attoEditor = document.getElementById(editorId)
        || document.querySelector(`[data-fieldtype="editor"] [contenteditable="true"]`);
    if (attoEditor && attoEditor.getAttribute('contenteditable') === 'true') {
        return attoEditor.textContent.trim().length > 0;
    }

    // Fallback to textarea.
    const textarea = document.getElementById('id_content_editor') || document.getElementById(editorId);
    if (textarea) {
        return textarea.value.trim().length > 0;
    }

    return false;
};
