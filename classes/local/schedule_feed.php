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

namespace mod_syllabus\local;

use moodle_exception;
use moodle_url;
use stdClass;

/**
 * Personal calendar subscription URLs for the syllabus course schedule.
 *
 * A calendar application polls the URL without logging in, so the URL itself must prove who
 * it belongs to. It carries the user id and an HMAC of that id, keyed on a per-syllabus secret
 * plus the site's calendar export salt. The secret is never shown to anyone, so a token cannot
 * be forged from a URL someone else has shared. Bumping feedtokenversion revokes every URL
 * issued for a syllabus.
 *
 * There is deliberately no shared, unauthenticated URL: it could not be filtered by group.
 *
 * @package     mod_syllabus
 * @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class schedule_feed {
    /**
     * A new per-syllabus feed secret.
     *
     * @return string 64 hex characters.
     */
    public static function generate_secret(): string {
        return bin2hex(random_bytes(32));
    }

    /**
     * The personal feed token for one user and syllabus.
     *
     * @param int $userid
     * @param stdClass $syllabus Syllabus record, with feedsecret and feedtokenversion.
     * @return string
     * @throws moodle_exception If the site salt or the syllabus secret is unusable.
     */
    public static function user_token(int $userid, stdClass $syllabus): string {
        global $CFG;

        $salt = (string) ($CFG->calendar_exportsalt ?? '');

        // The salt is registered as PARAM_RAW with no non-empty validation, so an admin can
        // blank it. With an empty salt and a small syllabus id, anyone could derive every
        // user's feed URL offline.
        if (strlen($salt) < 32) {
            throw new moodle_exception('invalidtoken', 'error');
        }

        $secret = (string) ($syllabus->feedsecret ?? '');
        if ($secret === '') {
            throw new moodle_exception('invalidtoken', 'error');
        }

        $version = (int) ($syllabus->feedtokenversion ?? 1);

        return hash_hmac('sha256', $userid . '|' . (int) $syllabus->id . '|' . $version, $secret . $salt);
    }

    /**
     * Whether a token presented to the feed is the one issued to this user.
     *
     * @param int $userid
     * @param string $token
     * @param stdClass $syllabus
     * @return bool
     */
    public static function verify(int $userid, string $token, stdClass $syllabus): bool {
        if ($userid <= 0 || $token === '') {
            return false;
        }

        try {
            return hash_equals(self::user_token($userid, $syllabus), $token);
        } catch (moodle_exception $e) {
            return false;
        }
    }

    /**
     * The personal subscribe URL for one user.
     *
     * @param int $cmid The syllabus course module id.
     * @param int $userid
     * @param stdClass $syllabus
     * @return moodle_url
     * @throws moodle_exception If no token can be issued.
     */
    public static function user_url(int $cmid, int $userid, stdClass $syllabus): moodle_url {
        return new moodle_url('/mod/syllabus/feed.php', [
            'cmid' => $cmid,
            'userid' => $userid,
            'authtoken' => self::user_token($userid, $syllabus),
            'format' => 'ics',
        ]);
    }
}
