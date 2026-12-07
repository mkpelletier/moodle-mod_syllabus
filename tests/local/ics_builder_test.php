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
 * Tests for ICS generation, option-set collapsing and UID stability.
 *
 * @package     mod_syllabus
 * @category    test
 * @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_syllabus\local;

use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Tests for ics_builder.
 */
#[CoversClass(ics_builder::class)]
final class ics_builder_test extends \advanced_testcase {
    /**
     * Build a schedule row.
     *
     * @param array $overrides
     * @return array
     */
    private function row(array $overrides = []): array {
        return $overrides + [
            'name' => 'Unit 3 Essay A',
            'timestamp' => 1780000000,
            'datestring' => '1 June 2026',
            'timestring' => '23:59',
            'formattedtime' => '1/06/26, 23:59',
            'isfuture' => true,
            'category' => 'due',
            'courseid' => 7,
            'modulename' => 'assign',
            'instance' => 11,
            'cmid' => 101,
            'eventtype' => 'due',
            'visibility' => access_filter::VISIBLE,
            'optionsetkey' => '',
            'grouplabel' => '',
        ];
    }

    /**
     * Extract every UID from generated ICS.
     *
     * @param string $ics
     * @return array
     */
    private function uids(string $ics): array {
        preg_match_all('/^UID:(.+)$/m', $ics, $matches);
        return array_map('trim', $matches[1]);
    }

    /**
     * Count VEVENT blocks.
     *
     * @param string $ics
     * @return int
     */
    private function event_count(string $ics): int {
        return substr_count($ics, 'BEGIN:VEVENT');
    }

    /**
     * Three pending options collapse into a single placeholder entry.
     */
    public function test_pending_option_set_collapses_to_one_event(): void {
        $key = sha1('optionset-under-test');

        $schedule = [];
        foreach (['A', 'B', 'C'] as $i => $label) {
            $schedule[] = $this->row([
                'name' => 'Unit 3 Essay ' . $label,
                'cmid' => 100 + $i,
                'instance' => 10 + $i,
                'visibility' => access_filter::PENDING,
                'optionsetkey' => $key,
            ]);
        }

        $builder = new ics_builder('BIB3129', '7', $schedule, 'Schedule', 'https://example.com');
        $ics = $builder->generate();

        $this->assertSame(
            1,
            $this->event_count($ics),
            'Three unassigned options must produce one calendar entry, not three'
        );
        $this->assertStringContainsString('topic to be assigned', $ics);
        $this->assertStringContainsString(
            'Unit 3 Essay',
            $ics,
            'The placeholder should keep the common part of the option names'
        );
    }

    /**
     * Two option sets sharing a date and category must not merge into one another.
     *
     * The option set key includes the participating course module ids precisely so that an
     * essay and a forum post due at the same moment stay separate.
     */
    public function test_distinct_option_sets_do_not_merge(): void {
        $schedule = [
            $this->row(['name' => 'Essay A', 'cmid' => 101, 'visibility' => access_filter::PENDING,
                'optionsetkey' => sha1('set-one')]),
            $this->row(['name' => 'Essay B', 'cmid' => 102, 'visibility' => access_filter::PENDING,
                'optionsetkey' => sha1('set-one')]),
            $this->row(['name' => 'Forum A', 'cmid' => 201, 'visibility' => access_filter::PENDING,
                'optionsetkey' => sha1('set-two')]),
            $this->row(['name' => 'Forum B', 'cmid' => 202, 'visibility' => access_filter::PENDING,
                'optionsetkey' => sha1('set-two')]),
        ];

        $builder = new ics_builder('BIB3129', '7', $schedule, 'Schedule', 'https://example.com');
        $ics = $builder->generate();

        $this->assertSame(
            2,
            $this->event_count($ics),
            'Two independent option sets must yield two placeholders, not one'
        );
        $this->assertCount(2, array_unique($this->uids($ics)));
    }

    /**
     * A student in two options of one set gets two entries with distinct UIDs.
     *
     * RFC 5545 requires UIDs to be unique within a calendar, and calendar clients silently
     * drop a duplicate - which would lose a real deadline.
     */
    public function test_two_visible_options_have_distinct_uids(): void {
        $schedule = [
            $this->row(['name' => 'Unit 3 Essay A', 'cmid' => 101]),
            $this->row(['name' => 'Unit 3 Essay C', 'cmid' => 103]),
        ];

        $builder = new ics_builder('BIB3129', '7', $schedule, 'Schedule', 'https://example.com');
        $uids = $this->uids($builder->generate());

        $this->assertCount(2, $uids);
        $this->assertCount(2, array_unique($uids), 'Duplicate UIDs would lose one of the two deadlines');
    }

    /**
     * An activity's UID does not change when its date changes, so a client updates the
     * existing entry rather than creating a second one.
     */
    public function test_uid_is_stable_across_a_date_change(): void {
        $before = new ics_builder('BIB3129', '7', [$this->row()], 'S', 'https://example.com');
        $after = new ics_builder(
            'BIB3129',
            '7',
            [$this->row(['timestamp' => 1780000000 + (7 * DAYSECS)])],
            'S',
            'https://example.com'
        );

        $this->assertSame(
            $this->uids($before->generate()),
            $this->uids($after->generate()),
            'A rescheduled activity must keep its UID'
        );
    }

    /**
     * Renaming an activity must not orphan the calendar entry either.
     */
    public function test_uid_is_stable_across_a_rename(): void {
        $before = new ics_builder('BIB3129', '7', [$this->row()], 'S', 'https://example.com');
        $after = new ics_builder(
            'BIB3129',
            '7',
            [$this->row(['name' => 'Unit 3 Essay A (revised)'])],
            'S',
            'https://example.com'
        );

        $this->assertSame($this->uids($before->generate()), $this->uids($after->generate()));
    }

    /**
     * DTSTART must be plain UTC. A Z suffix combined with a TZID parameter is invalid under
     * RFC 5545 section 3.3.5 and strict parsers reject it.
     */
    public function test_dtstart_is_valid_utc(): void {
        $builder = new ics_builder('BIB3129', '7', [$this->row()], 'S', 'https://example.com');
        $ics = $builder->generate();

        $this->assertMatchesRegularExpression('/^DTSTART:\d{8}T\d{6}Z\r?$/m', $ics);
        $this->assertStringNotContainsString('DTSTART;TZID=UTC:', $ics);
    }

    /**
     * No content line may exceed 75 octets.
     */
    public function test_long_lines_are_folded(): void {
        $schedule = [$this->row(['name' => str_repeat('Extremely Long Activity Name ', 8)])];

        $builder = new ics_builder('BIB3129', '7', $schedule, 'S', 'https://example.com');
        $ics = $builder->generate();

        foreach (explode("\r\n", $ics) as $line) {
            $this->assertLessThanOrEqual(
                75,
                strlen($line),
                'ICS content lines must be folded at 75 octets: ' . substr($line, 0, 40)
            );
        }
    }
}
