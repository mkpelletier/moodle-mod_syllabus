<?php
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
 * Renderer for mod_syllabus.
 *
 * @package     mod_syllabus
 * @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_syllabus\output;

use plugin_renderer_base;

/**
 * Renderer class for mod_syllabus.
 */
class renderer extends plugin_renderer_base {
    /**
     * Render the view page.
     *
     * @param view_page $page The view page renderable.
     * @return string HTML output.
     */
    protected function render_view_page(view_page $page): string {
        $data = $page->export_for_template($this);
        return $this->render_from_template('mod_syllabus/view', $data);
    }

    /**
     * Render the revision history page.
     *
     * @param revision_history_page $page The revision history page renderable.
     * @return string HTML output.
     */
    protected function render_revision_history_page(revision_history_page $page): string {
        $data = $page->export_for_template($this);
        return $this->render_from_template('mod_syllabus/revision_history', $data);
    }
}
