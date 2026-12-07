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
 * Tests for personal schedule feed tokens.
 *
 * @package     mod_syllabus
 * @category    test
 * @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_syllabus\local;

use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Tests for schedule_feed.
 */
#[CoversClass(schedule_feed::class)]
final class schedule_feed_test extends \advanced_testcase {
    /**
     * A syllabus record with a usable site salt.
     *
     * @return \stdClass
     */
    private function make_syllabus(): \stdClass {
        global $CFG, $DB;

        $this->resetAfterTest();
        $CFG->calendar_exportsalt = str_repeat('x', 40);

        $course = $this->getDataGenerator()->create_course();
        $syllabus = $this->getDataGenerator()->create_module('syllabus', ['course' => $course->id]);
        return $DB->get_record('syllabus', ['id' => $syllabus->id], '*', MUST_EXIST);
    }

    /**
     * A new syllabus gets a secret, and the token it issues verifies for that user only.
     */
    public function test_token_verifies_for_its_user_only(): void {
        $syllabus = $this->make_syllabus();

        $this->assertSame(64, strlen($syllabus->feedsecret));
        $this->assertEquals(1, $syllabus->feedtokenversion);

        $token = schedule_feed::user_token(42, $syllabus);
        $this->assertTrue(schedule_feed::verify(42, $token, $syllabus));
        $this->assertFalse(schedule_feed::verify(43, $token, $syllabus), 'A token must not work for another user');
        $this->assertFalse(schedule_feed::verify(42, '', $syllabus));
        $this->assertFalse(schedule_feed::verify(0, $token, $syllabus));
    }

    /**
     * A token issued for one syllabus does not open another.
     */
    public function test_token_is_bound_to_its_syllabus(): void {
        global $DB;

        $first = $this->make_syllabus();
        $course = $this->getDataGenerator()->create_course();
        $other = $this->getDataGenerator()->create_module('syllabus', ['course' => $course->id]);
        $second = $DB->get_record('syllabus', ['id' => $other->id], '*', MUST_EXIST);

        $this->assertNotSame($first->feedsecret, $second->feedsecret);
        $this->assertFalse(schedule_feed::verify(42, schedule_feed::user_token(42, $first), $second));
    }

    /**
     * Bumping feedtokenversion revokes every URL already issued.
     */
    public function test_version_bump_revokes(): void {
        $syllabus = $this->make_syllabus();
        $token = schedule_feed::user_token(42, $syllabus);

        $syllabus->feedtokenversion = 2;
        $this->assertFalse(schedule_feed::verify(42, $token, $syllabus));
    }

    /**
     * No token is issued, and none verifies, without a strong site salt or a secret.
     */
    public function test_weak_salt_or_missing_secret_refused(): void {
        global $CFG;

        $syllabus = $this->make_syllabus();
        $token = schedule_feed::user_token(42, $syllabus);

        $CFG->calendar_exportsalt = '';
        $this->assertFalse(schedule_feed::verify(42, $token, $syllabus));
        try {
            schedule_feed::user_token(42, $syllabus);
            $this->fail('A token must not be issued with an empty salt');
        } catch (\moodle_exception $e) {
            $this->assertSame('invalidtoken', $e->errorcode);
        }

        $CFG->calendar_exportsalt = str_repeat('x', 40);
        $syllabus->feedsecret = '';
        $this->assertFalse(schedule_feed::verify(42, $token, $syllabus));
    }

    /**
     * The URL carries the course module, user and token.
     */
    public function test_user_url(): void {
        $syllabus = $this->make_syllabus();

        $url = schedule_feed::user_url(7, 42, $syllabus);
        $this->assertStringStartsWith('/mod/syllabus/feed.php?', $url->out_as_local_url(false));
        $this->assertEquals(7, $url->get_param('cmid'));
        $this->assertEquals(42, $url->get_param('userid'));
        $this->assertSame(schedule_feed::user_token(42, $syllabus), $url->get_param('authtoken'));
    }
}
