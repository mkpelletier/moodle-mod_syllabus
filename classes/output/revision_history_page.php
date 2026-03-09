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
 * Revision history page renderable for mod_syllabus.
 *
 * @package     mod_syllabus
 * @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_syllabus\output;

use renderable;
use renderer_base;
use templatable;
use stdClass;

/**
 * Revision history page renderable class.
 */
class revision_history_page implements renderable, templatable {
    /** @var stdClass The syllabus record. */
    protected stdClass $syllabus;

    /** @var stdClass The course module record. */
    protected stdClass $cm;

    /** @var \context_module The module context. */
    protected \context_module $context;

    /** @var int|null Optional section ID filter. */
    protected ?int $sectionid;

    /** @var int Current page number. */
    protected int $page;

    /** @var int Items per page. */
    protected int $perpage;

    /**
     * Constructor.
     *
     * @param stdClass $syllabus The syllabus record.
     * @param stdClass $cm The course module record.
     * @param \context_module $context The module context.
     * @param int|null $sectionid Optional section filter.
     * @param int $page Current page number.
     * @param int $perpage Items per page.
     */
    public function __construct(
        stdClass $syllabus,
        stdClass $cm,
        \context_module $context,
        ?int $sectionid = null,
        int $page = 0,
        int $perpage = 50
    ) {
        $this->syllabus = $syllabus;
        $this->cm = $cm;
        $this->context = $context;
        $this->sectionid = $sectionid;
        $this->page = $page;
        $this->perpage = $perpage;
    }

    /**
     * Export this data so it can be used as the context for a mustache template.
     *
     * @param renderer_base $output The renderer.
     * @return stdClass Template context.
     */
    public function export_for_template(renderer_base $output): stdClass {
        $revisions = \mod_syllabus\local\revision_manager::get_revisions(
            $this->syllabus->id,
            $this->sectionid,
            $this->page * $this->perpage,
            $this->perpage
        );
        $totalcount = \mod_syllabus\local\revision_manager::get_revision_count(
            $this->syllabus->id,
            $this->sectionid
        );

        $sections = \mod_syllabus\local\section_manager::get_sections($this->syllabus->id);

        $revisionsdata = [];
        foreach ($revisions as $revision) {
            $item = new stdClass();
            $item->id = $revision->id;
            $item->userfullname = fullname($revision);
            $item->action = $revision->action;
            $item->actionlabel = get_string('revision_' . $revision->action, 'syllabus');
            $item->field = $revision->field;
            $item->fieldlabel = $revision->field ? get_string('revision_field_' . $revision->field, 'syllabus') : '';
            $item->sectiontitle = $revision->sectiontitle ?? get_string('deletesection', 'syllabus');
            $item->timecreated = userdate($revision->timecreated, get_string('strftimedatetimeshort', 'langconfig'));
            $item->hasoldvalue = !empty($revision->oldvalue);
            $item->hasnewvalue = !empty($revision->newvalue);
            $item->oldvalue = $revision->oldvalue;
            $item->newvalue = $revision->newvalue;
            $item->iscontentchange = ($revision->field === 'content');

            // Map action to Bootstrap badge class for the template.
            $badgemap = [
                'created' => 'success',
                'updated' => 'primary',
                'deleted' => 'danger',
                'reordered' => 'info',
                'visibility' => 'warning',
                'imported' => 'secondary',
                'template_applied' => 'secondary',
            ];
            $item->badgeclass = $badgemap[$revision->action] ?? 'secondary';

            $revisionsdata[] = $item;
        }

        // Build section filter options.
        $sectionoptions = [];
        foreach ($sections as $section) {
            $opt = new stdClass();
            $opt->id = $section->id;
            $opt->title = format_string($section->title);
            $opt->selected = ($this->sectionid !== null && $this->sectionid == $section->id);
            $sectionoptions[] = $opt;
        }

        $data = new stdClass();
        $data->syllabusid = $this->syllabus->id;
        $data->cmid = $this->cm->id;
        $data->revisions = $revisionsdata;
        $data->hasrevisions = !empty($revisionsdata);
        $data->sectionoptions = $sectionoptions;
        $data->hassectionoptions = !empty($sectionoptions);
        $data->currentsectionid = $this->sectionid ?? 0;
        $data->page = $this->page;
        $data->perpage = $this->perpage;
        $data->totalcount = $totalcount;
        $data->totalpages = ceil($totalcount / $this->perpage);
        $data->haspagination = ($totalcount > $this->perpage);
        $data->viewurl = (new \moodle_url('/mod/syllabus/view.php', ['id' => $this->cm->id]))->out(false);
        $data->baseurl = (new \moodle_url('/mod/syllabus/history.php', ['cmid' => $this->cm->id]))->out(false);

        // Build pagination links.
        if ($data->haspagination) {
            $pages = [];
            for ($i = 0; $i < $data->totalpages; $i++) {
                $p = new stdClass();
                $p->pagenumber = $i + 1;
                $p->page = $i;
                $p->iscurrent = ($i == $this->page);
                $urlparams = ['cmid' => $this->cm->id, 'page' => $i];
                if ($this->sectionid) {
                    $urlparams['sectionid'] = $this->sectionid;
                }
                $p->url = (new \moodle_url('/mod/syllabus/history.php', $urlparams))->out(false);
                $pages[] = $p;
            }
            $data->pages = $pages;
        }

        return $data;
    }
}
