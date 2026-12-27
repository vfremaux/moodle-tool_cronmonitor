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
 * Checks that the lock_db table of the database lock factory does not grow out of control.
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
 * Checks that the lock_db table.
 *
 * @package     tool_cronmonitor
 * @author      Valery Fremaux <valery.fremaux@gmail.com>
 * @copyright   2016 Valery Fremaux (http://www.mylearningfactory.com)
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class lockdb extends check {
    /**
     * Measures the table and builds the result.
     * @return result
     */
    public function get_result(): result {
        global $DB;

        $warn = dbhealth::get_threshold('lockdbwarn');
        $error = dbhealth::get_threshold('lockdberror');

        $size = dbhealth::get_row_count('lock_db');
        $status = dbhealth::get_status($size->count, $warn, $error);

        $a = (object) [
            'count' => dbhealth::format_count($size),
            'warn' => $warn,
            'error' => $error,
            'table' => $DB->get_prefix().'lock_db',
        ];
        $summary = get_string('checklockdb_'.$status, 'tool_cronmonitor', $a);

        $details = \html_writer::tag('p', get_string('checklockdb_details', 'tool_cronmonitor', $a));
        if ($status !== result::OK) {
            $details .= \html_writer::tag('p', get_string('checklockdb_howto', 'tool_cronmonitor', $a));
        }

        return new result($status, $summary, $details);
    }
}
