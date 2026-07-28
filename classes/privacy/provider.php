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
 * Privacy provider for mod_syllabus.
 *
 * @package     mod_syllabus
 * @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_syllabus\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Privacy subsystem implementation for mod_syllabus.
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /**
     * Returns metadata about this plugin's data stores.
     *
     * @param collection $collection The initialised collection.
     * @return collection The updated collection.
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table(
            'syllabus_acknowledgements',
            [
                'userid' => 'privacy:metadata:syllabus_acknowledgements:userid',
                'timeacknowledged' => 'privacy:metadata:syllabus_acknowledgements:timeacknowledged',
            ],
            'privacy:metadata:syllabus_acknowledgements'
        );

        $collection->add_database_table(
            'syllabus_revisions',
            [
                'userid' => 'privacy:metadata:syllabus_revisions:userid',
                'action' => 'privacy:metadata:syllabus_revisions:action',
                'timecreated' => 'privacy:metadata:syllabus_revisions:timecreated',
            ],
            'privacy:metadata:syllabus_revisions'
        );

        return $collection;
    }

    /**
     * Get the list of contexts that contain user information for the specified user.
     *
     * @param int $userid The user to search.
     * @return contextlist The list of contexts.
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();

        $sql = "SELECT ctx.id
                  FROM {context} ctx
                  JOIN {course_modules} cm ON cm.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                  JOIN {syllabus} s ON s.id = cm.instance
                  JOIN {syllabus_acknowledgements} sa ON sa.syllabusid = s.id
                 WHERE sa.userid = :userid
                 UNION
                SELECT ctx.id
                  FROM {context} ctx
                  JOIN {course_modules} cm ON cm.id = ctx.instanceid AND ctx.contextlevel = :contextlevel2
                  JOIN {modules} m2 ON m2.id = cm.module AND m2.name = :modname2
                  JOIN {syllabus} s2 ON s2.id = cm.instance
                  JOIN {syllabus_revisions} sr ON sr.syllabusid = s2.id
                 WHERE sr.userid = :userid2";

        $contextlist->add_from_sql($sql, [
            'contextlevel' => CONTEXT_MODULE,
            'modname' => 'syllabus',
            'userid' => $userid,
            'contextlevel2' => CONTEXT_MODULE,
            'modname2' => 'syllabus',
            'userid2' => $userid,
        ]);

        return $contextlist;
    }

    /**
     * Get the list of users who have data within a context.
     *
     * @param userlist $userlist The userlist containing the list of users.
     */
    public static function get_users_in_context(userlist $userlist): void {
        $context = $userlist->get_context();

        if (!$context instanceof \context_module) {
            return;
        }

        $sql = "SELECT sa.userid
                  FROM {syllabus_acknowledgements} sa
                  JOIN {syllabus} s ON s.id = sa.syllabusid
                  JOIN {course_modules} cm ON cm.instance = s.id
                  JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                 WHERE cm.id = :cmid";

        $userlist->add_from_sql('userid', $sql, [
            'modname' => 'syllabus',
            'cmid' => $context->instanceid,
        ]);

        $sql = "SELECT sr.userid
                  FROM {syllabus_revisions} sr
                  JOIN {syllabus} s ON s.id = sr.syllabusid
                  JOIN {course_modules} cm ON cm.instance = s.id
                  JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                 WHERE cm.id = :cmid";

        $userlist->add_from_sql('userid', $sql, [
            'modname' => 'syllabus',
            'cmid' => $context->instanceid,
        ]);
    }

    /**
     * Export all user data for the specified approved contexts.
     *
     * @param approved_contextlist $contextlist The approved contexts.
     */
    public static function export_user_data(approved_contextlist $contextlist): void {
        global $DB;

        $userid = $contextlist->get_user()->id;

        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel != CONTEXT_MODULE) {
                continue;
            }

            $cm = get_coursemodule_from_id('syllabus', $context->instanceid);
            if (!$cm) {
                continue;
            }

            $acknowledgement = $DB->get_record('syllabus_acknowledgements', [
                'syllabusid' => $cm->instance,
                'userid' => $userid,
            ]);

            if ($acknowledgement) {
                $data = (object) [
                    'timeacknowledged' => \core_privacy\local\request\transform::datetime($acknowledgement->timeacknowledged),
                ];

                writer::with_context($context)->export_data(
                    [get_string('pluginname', 'syllabus')],
                    $data
                );
            }
        }
    }

    /**
     * Delete all data for all users in the specified context.
     *
     * @param \context $context The specific context to delete data for.
     */
    public static function delete_data_for_all_users_in_context(\context $context): void {
        global $DB;

        if ($context->contextlevel != CONTEXT_MODULE) {
            return;
        }

        $cm = get_coursemodule_from_id('syllabus', $context->instanceid);
        if (!$cm) {
            return;
        }

        $DB->delete_records('syllabus_acknowledgements', ['syllabusid' => $cm->instance]);
        $DB->delete_records('syllabus_revisions', ['syllabusid' => $cm->instance]);
    }

    /**
     * Delete all user data for the specified user in the specified contexts.
     *
     * @param approved_contextlist $contextlist The approved contexts and user.
     */
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        global $DB;

        $userid = $contextlist->get_user()->id;

        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel != CONTEXT_MODULE) {
                continue;
            }

            $cm = get_coursemodule_from_id('syllabus', $context->instanceid);
            if (!$cm) {
                continue;
            }

            $DB->delete_records('syllabus_acknowledgements', [
                'syllabusid' => $cm->instance,
                'userid' => $userid,
            ]);
            $DB->delete_records('syllabus_revisions', [
                'syllabusid' => $cm->instance,
                'userid' => $userid,
            ]);
        }
    }

    /**
     * Delete multiple users within a single context.
     *
     * @param approved_userlist $userlist The approved context and user information.
     */
    public static function delete_data_for_users(approved_userlist $userlist): void {
        global $DB;

        $context = $userlist->get_context();

        if ($context->contextlevel != CONTEXT_MODULE) {
            return;
        }

        $cm = get_coursemodule_from_id('syllabus', $context->instanceid);
        if (!$cm) {
            return;
        }

        $userids = $userlist->get_userids();
        if (empty($userids)) {
            return;
        }

        [$insql, $inparams] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);
        $inparams['syllabusid'] = $cm->instance;

        $DB->delete_records_select(
            'syllabus_acknowledgements',
            "syllabusid = :syllabusid AND userid {$insql}",
            $inparams
        );

        // Need fresh params for second query since in_or_equal generates unique param names.
        [$insql2, $inparams2] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);
        $inparams2['syllabusid'] = $cm->instance;

        $DB->delete_records_select(
            'syllabus_revisions',
            "syllabusid = :syllabusid AND userid {$insql2}",
            $inparams2
        );
    }
}
