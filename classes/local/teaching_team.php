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
 * Teaching team helper for mod_syllabus.
 *
 * @package     mod_syllabus
 * @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_syllabus\local;

/**
 * Retrieves teaching team data from course enrolments.
 */
class teaching_team {
    /**
     * Get the teaching team members for a course.
     *
     * Returns users with editingteacher or teacher role in the course context.
     *
     * @param int $courseid The course ID.
     * @param \context $context The course or module context.
     * @return array Array of teacher data objects.
     */
    public static function get_team_members(int $courseid, \context $context): array {
        global $CFG, $DB, $PAGE;

        $coursecontext = \context_course::instance($courseid);

        // Get role IDs for teacher archetypes.
        $teacherroles = $DB->get_records_list('role', 'archetype', ['editingteacher', 'teacher']);
        if (empty($teacherroles)) {
            return [];
        }

        $roleids = array_keys($teacherroles);

        // Get users with teacher roles in this course.
        $teachers = [];
        foreach ($roleids as $roleid) {
            $users = get_role_users($roleid, $coursecontext, false, 'u.*, ra.roleid', 'u.lastname, u.firstname');
            foreach ($users as $user) {
                if (!isset($teachers[$user->id])) {
                    $userpicture = new \user_picture($user);
                    $userpicture->size = 100;
                    $pictureurl = $userpicture->get_url($PAGE);

                    // Determine messaging URL: use satsmail if installed, enabled, and user is enrolled;
                    // otherwise fall back to core messaging.
                    $usesatsmail = \core_component::get_component_directory('local_satsmail') !== null
                        && get_config('mod_syllabus', 'usesatsmail')
                        && is_enrolled($coursecontext);
                    if ($usesatsmail) {
                        $messageurl = (new \moodle_url('/local/satsmail/create_draft.php', [
                            'c' => $courseid,
                            'to' => $user->id,
                        ]))->out(false);
                    } else if (!empty($CFG->messaging)) {
                        $messageurl = (new \moodle_url('/message/index.php', [
                            'id' => $user->id,
                        ]))->out(false);
                    } else {
                        $messageurl = '';
                    }

                    $teachers[$user->id] = (object) [
                        'userid' => $user->id,
                        'fullname' => fullname($user),
                        'pictureurl' => $pictureurl->out(false),
                        'role' => $teacherroles[$user->roleid]->name
                            ?: role_get_name($teacherroles[$user->roleid], $coursecontext),
                        'rolename' => role_get_name($teacherroles[$user->roleid], $coursecontext),
                        'email' => $user->email,
                        'messageurl' => $messageurl,
                        'profileurl' => (new \moodle_url('/user/profile.php', ['id' => $user->id]))->out(false),
                    ];
                }
            }
        }

        return array_values($teachers);
    }

    /**
     * Render the teaching team as HTML for AJAX responses.
     *
     * @param array $members Array of teacher data objects from get_team_members().
     * @return string HTML string.
     */
    public static function render_html(array $members): string {
        if (empty($members)) {
            return '<div class="alert alert-info">' .
                get_string('noteachingteam', 'syllabus') . '</div>';
        }

        $html = '<div class="mod-syllabus-teaching-team row g-3">';
        foreach ($members as $member) {
            $html .= '<div class="col-12 col-sm-6 col-lg-4">';
            $html .= '<div class="card mod-syllabus-team-card h-100">';
            $html .= '<div class="card-body text-center">';
            $html .= '<div class="mb-3">';
            $html .= '<img src="' . s($member->pictureurl) . '" ';
            $html .= 'alt="' . s($member->fullname) . '" ';
            $html .= 'class="rounded-circle mod-syllabus-team-avatar">';
            $html .= '</div>';
            $html .= '<h5 class="card-title mb-1">' . s($member->fullname) . '</h5>';
            $html .= '<p class="text-muted small mb-3">' . s($member->rolename) . '</p>';
            $html .= '<div class="d-flex justify-content-center gap-2">';
            if (!empty($member->messageurl)) {
                $html .= '<a href="' . s($member->messageurl) . '" class="btn btn-sm btn-outline-primary">';
                $html .= '<i class="fa fa-envelope"></i> ';
                $html .= get_string('contactteacher', 'syllabus') . '</a>';
            }
            $html .= '<a href="' . s($member->profileurl) . '" class="btn btn-sm btn-outline-secondary">';
            $html .= '<i class="fa fa-user"></i> ';
            $html .= get_string('viewprofile', 'syllabus') . '</a>';
            $html .= '</div>';
            $html .= '</div></div></div>';
        }
        $html .= '</div>';

        return $html;
    }
}
