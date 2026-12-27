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
 * Helpers measuring the size of database tables that may grow out of control.
 *
 * @package     tool_cronmonitor
 * @author      Valery Fremaux <valery.fremaux@gmail.com>
 * @copyright   2016 Valery Fremaux (http://www.activeprolearn.com)
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace tool_cronmonitor\local;

// Abusive PSR12 rule : adds useless spaces in string concatenation.
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceBefore
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceAfter

use core\check\result;

/**
 * Helpers measuring the size of database tables that may grow out of control.
 *
 * A plain COUNT(*) on a table holding millions of rows can run for minutes, and a monitoring
 * tool must never be the thing that hangs. Counts are therefore taken from the database
 * statistics when the table is big, and from a bounded scan otherwise.
 *
 * @package     tool_cronmonitor
 * @author      Valery Fremaux <valery.fremaux@gmail.com>
 * @copyright   2016 Valery Fremaux (http://www.mylearningfactory.com)
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class dbhealth {
    /** The count is exact. */
    const EXACT = 'exact';

    /** The count comes from database statistics and is approximate. */
    const ESTIMATE = 'estimate';

    /** The scan stopped at the cap: the real count is at least this value. */
    const ATLEAST = 'atleast';

    /** Maximum number of rows a bounded count iterates over. */
    const CAP = 1000000;

    /** Under this estimated size, a bounded exact count is cheap enough. */
    const EXACTLIMIT = 100000;

    /** Default thresholds, used until the administrator saves the settings. */
    const DEFAULTS = [
        'lockdbwarn' => 1000000,
        'lockdberror' => 10000000,
        'sessionswarn' => 100000,
        'sessionserror' => 1000000,
        'sessionsstalewarn' => 1000,
        'sessionsstaleerror' => 100000,
    ];

    /**
     * Gets a threshold from the plugin settings, with its default as a fallback.
     * @param string $name A key of self::DEFAULTS.
     * @return int
     */
    public static function get_threshold(string $name): int {
        $value = get_config('tool_cronmonitor', $name);
        if ($value === false || $value === '') {
            return self::DEFAULTS[$name];
        }
        return (int)$value;
    }

    /**
     * Counts the rows of a table without risking a very long query.
     * @param string $table The table name, without prefix.
     * @return \stdClass With "count" and "precision" (one of the class constants).
     */
    public static function get_row_count(string $table): \stdClass {
        $estimate = self::get_estimate($table);
        if ($estimate !== null && $estimate >= self::EXACTLIMIT) {
            return (object) ['count' => $estimate, 'precision' => self::ESTIMATE];
        }
        return self::count_capped($table);
    }

    /**
     * Counts rows with a hard upper bound on the work done.
     * @param string $table The table name, without prefix.
     * @param string $select Optional SQL condition.
     * @param array $params Parameters of the condition.
     * @return \stdClass With "count" and "precision" (EXACT, or ATLEAST when the cap was reached).
     */
    public static function count_capped(string $table, string $select = '', array $params = []): \stdClass {
        global $DB;

        $count = 0;
        $rs = $DB->get_recordset_select($table, $select, $params, '', 'id', 0, self::CAP);
        while ($rs->valid()) {
            $count++;
            $rs->next();
        }
        $rs->close();

        $precision = ($count >= self::CAP) ? self::ATLEAST : self::EXACT;
        return (object) ['count' => $count, 'precision' => $precision];
    }

    /**
     * Reads the number of rows known by the database statistics. Instantaneous, but approximate.
     * @param string $table The table name, without prefix.
     * @return int|null The estimate, or null when it is not available for this database.
     */
    protected static function get_estimate(string $table): ?int {
        global $DB;

        $family = $DB->get_dbfamily();
        $fulltable = $DB->get_prefix().$table;

        try {
            if ($family === 'mysql') {
                $sql = "SELECT table_rows
                          FROM information_schema.tables
                         WHERE table_schema = DATABASE() AND table_name = ?";
            } else if ($family === 'postgres') {
                $sql = "SELECT c.reltuples::bigint
                          FROM pg_class c
                          JOIN pg_namespace n ON n.oid = c.relnamespace
                         WHERE n.nspname = current_schema() AND c.relname = ?";
            } else {
                return null;
            }
            $value = $DB->get_field_sql($sql, [$fulltable]);
        } catch (\Throwable $e) {
            return null;
        }

        // Postgres reports -1 when the table was never analyzed.
        if ($value === false || $value === null || $value < 0) {
            return null;
        }
        return (int)$value;
    }

    /**
     * Converts a count into a check status.
     * @param int $count The measured value.
     * @param int $warn Warning threshold, 0 to disable.
     * @param int $error Error threshold, 0 to disable.
     * @return string A \core\check\result status.
     */
    public static function get_status(int $count, int $warn, int $error): string {
        if ($error > 0 && $count >= $error) {
            return result::ERROR;
        }
        if ($warn > 0 && $count >= $warn) {
            return result::WARNING;
        }
        return result::OK;
    }

    /**
     * Returns the most severe of two statuses given by get_status().
     * @param string $first A status.
     * @param string $second A status.
     * @return string
     */
    public static function worst_status(string $first, string $second): string {
        $order = [result::OK => 0, result::WARNING => 1, result::ERROR => 2];
        return ($order[$second] > $order[$first]) ? $second : $first;
    }

    /**
     * Formats a count for display, flagging approximate values.
     * @param \stdClass $size As returned by get_row_count() or count_capped().
     * @return string
     */
    public static function format_count(\stdClass $size): string {
        $decsep = get_string('decsep', 'langconfig');
        $thousandssep = get_string('thousandssep', 'langconfig');
        $formatted = number_format($size->count, 0, $decsep, $thousandssep);

        if ($size->precision === self::ESTIMATE) {
            return '~'.$formatted;
        }
        if ($size->precision === self::ATLEAST) {
            return '>= '.$formatted;
        }
        return $formatted;
    }
}
