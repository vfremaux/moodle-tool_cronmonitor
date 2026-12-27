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
 * Checks the size of the sessions table, and that expired sessions are really garbage collected.
 *
 * @package     tool_cronmonitor
 * @author      Valery Fremaux <valery.fremaux@gmail.com>
 * @copyright   2016 Valery Fremaux (http://www.mylearningfactory.com)
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace tool_cronmonitor\check;

// Abusive PSR12 rule : adds useless spaces in string concatenation.
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceBefore
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceAfter

use core\check\check;
use core\check\result;
use tool_cronmonitor\local\dbhealth;

/**
 * Checks the size of the sessions table, and that expired sessions are really garbage collected.
 *
 * The table is only used when sessions are stored in the database. With another handler
 * (Redis, files) it simply stays empty and the check reports OK.
 *
 * @package     tool_cronmonitor
 * @category    tool
 * @author      Valery Fremaux <valery.fremaux@gmail.com>
 * @copyright   2016 Valery Fremaux (http://www.mylearningfactory.com)
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class sessions extends check {
    /**
     * Measures the table and builds the result.
     * @return result
     */
    public function get_result(): result {
        global $CFG, $DB;

        $warn = dbhealth::get_threshold('sessionswarn');
        $error = dbhealth::get_threshold('sessionserror');
        $stalewarn = dbhealth::get_threshold('sessionsstalewarn');
        $staleerror = dbhealth::get_threshold('sessionsstaleerror');

        // Moodle garbage collects sessions older than the session timeout; leave a grace delay.
        $timeout = !empty($CFG->sessiontimeout) ? (int)$CFG->sessiontimeout : 8 * HOURSECS;
        $grace = 2 * $timeout;

        $size = dbhealth::get_row_count('sessions');
        $stale = dbhealth::count_capped('sessions', 'timemodified < ?', [time() - $grace]);

        $sizestatus = dbhealth::get_status($size->count, $warn, $error);
        $stalestatus = dbhealth::get_status($stale->count, $stalewarn, $staleerror);
        $status = dbhealth::worst_status($sizestatus, $stalestatus);

        $a = (object) [
            'count' => dbhealth::format_count($size),
            'stale' => dbhealth::format_count($stale),
            'grace' => format_time($grace),
            'warn' => $warn,
            'error' => $error,
            'stalewarn' => $stalewarn,
            'staleerror' => $staleerror,
            'handler' => !empty($CFG->session_handler_class) ? s($CFG->session_handler_class) : get_string('default'),
            'table' => $DB->get_prefix().'sessions',
        ];
        $summary = get_string('checksessions_summary', 'tool_cronmonitor', $a);

        $details = \html_writer::tag('p', get_string('checksessions_details', 'tool_cronmonitor', $a));
        if ($sizestatus !== result::OK) {
            $details .= \html_writer::tag('p', get_string('checksessions_toomany', 'tool_cronmonitor', $a));
        }
        if ($stalestatus !== result::OK) {
            $details .= \html_writer::tag('p', get_string('checksessions_stale', 'tool_cronmonitor', $a));
        }

        return new result($status, $summary, $details);
    }
}
