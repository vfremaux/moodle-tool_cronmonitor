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
 * Checks tests.
 *
 * @package     tool_cronmonitor
 * @author      Valery Fremaux <valery.fremaux@gmail.com>
 * @copyright   2016 Valery Fremaux (http://www.mylearningfactory.com)
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace tool_cronmonitor;

// Abusive PSR12 rule : adds useless spaces in string concatenation.
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceBefore
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceAfter

use core\check\result;
use tool_cronmonitor\check\lockdb;
use tool_cronmonitor\check\sessions;

/**
 * Tests for the database health checks.
 *
 * @package     tool_cronmonitor
 * @author      Valery Fremaux <valery.fremaux@gmail.com>
 * @copyright   2016 Valery Fremaux (http://www.mylearningfactory.com)
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers      \tool_cronmonitor\check\lockdb
 * @covers      \tool_cronmonitor\check\sessions
 * @covers      \tool_cronmonitor\local\dbhealth
 */
final class check_test extends \advanced_testcase {
    /**
     * The lock table check goes from OK to warning to error as rows are added.
     */
    public function test_lockdb_status(): void {
        global $DB;
        $this->resetAfterTest();

        set_config('lockdbwarn', 3, 'tool_cronmonitor');
        set_config('lockdberror', 5, 'tool_cronmonitor');
        $DB->delete_records('lock_db');

        $this->assertEquals(result::OK, (new lockdb())->get_result()->get_status());

        for ($i = 0; $i < 3; $i++) {
            $DB->insert_record('lock_db', (object) ['resourcekey' => 'cronmonitortest_'.$i]);
        }
        $this->assertEquals(result::WARNING, (new lockdb())->get_result()->get_status());

        for ($i = 3; $i < 5; $i++) {
            $DB->insert_record('lock_db', (object) ['resourcekey' => 'cronmonitortest_'.$i]);
        }
        $this->assertEquals(result::ERROR, (new lockdb())->get_result()->get_status());
    }

    /**
     * A threshold set to 0 disables its level.
     */
    public function test_lockdb_thresholds_disabled(): void {
        global $DB;
        $this->resetAfterTest();

        set_config('lockdbwarn', 0, 'tool_cronmonitor');
        set_config('lockdberror', 0, 'tool_cronmonitor');
        $DB->delete_records('lock_db');
        for ($i = 0; $i < 10; $i++) {
            $DB->insert_record('lock_db', (object) ['resourcekey' => 'cronmonitortest_'.$i]);
        }

        $this->assertEquals(result::OK, (new lockdb())->get_result()->get_status());
    }

    /**
     * Expired sessions that were not garbage collected are detected, recent ones are not.
     */
    public function test_sessions_stale(): void {
        global $DB;
        $this->resetAfterTest();

        set_config('sessionswarn', 0, 'tool_cronmonitor');
        set_config('sessionserror', 0, 'tool_cronmonitor');
        set_config('sessionsstalewarn', 2, 'tool_cronmonitor');
        set_config('sessionsstaleerror', 4, 'tool_cronmonitor');
        $DB->delete_records('sessions');

        $now = time();
        // Recent sessions are never stale, whatever their number.
        for ($i = 0; $i < 6; $i++) {
            $this->add_session('recent'.$i, $now);
        }
        $this->assertEquals(result::OK, (new sessions())->get_result()->get_status());

        // Sessions untouched for far longer than the session timeout.
        for ($i = 0; $i < 2; $i++) {
            $this->add_session('old'.$i, $now - 30 * DAYSECS);
        }
        $this->assertEquals(result::WARNING, (new sessions())->get_result()->get_status());

        for ($i = 2; $i < 4; $i++) {
            $this->add_session('old'.$i, $now - 30 * DAYSECS);
        }
        $this->assertEquals(result::ERROR, (new sessions())->get_result()->get_status());
    }

    /**
     * Too many sessions raise a warning, even if none of them is expired.
     */
    public function test_sessions_size(): void {
        global $DB;
        $this->resetAfterTest();

        set_config('sessionswarn', 3, 'tool_cronmonitor');
        set_config('sessionserror', 0, 'tool_cronmonitor');
        $DB->delete_records('sessions');

        for ($i = 0; $i < 3; $i++) {
            $this->add_session('recent'.$i, time());
        }
        $this->assertEquals(result::WARNING, (new sessions())->get_result()->get_status());
    }

    /**
     * Inserts a session row.
     * @param string $sid The session id.
     * @param int $timemodified The last modification time.
     */
    protected function add_session(string $sid, int $timemodified): void {
        global $DB;

        $DB->insert_record('sessions', (object) [
            'state' => 0,
            'sid' => $sid,
            'userid' => 0,
            'timecreated' => $timemodified,
            'timemodified' => $timemodified,
        ]);
    }
}
