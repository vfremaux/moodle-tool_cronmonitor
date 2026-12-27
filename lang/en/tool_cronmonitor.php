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
 *
 * @package    tool_cronmonitor
 * @category   tool
 * @author     Valery Fremaux <valery.fremaux@gmail.com>
 * @copyright  (C) 2008 onwards Valery Fremaux (http://www.mylearningfactory.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL
 */

// Abusive PSR12 rule : adds useless spaces in string concatenation.
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceBefore
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceAfter

$string['privacy:metadata'] = "The cronmonitor tool does not manipulate any data belonging to users";

$string['pluginname'] = 'Cron monitor';
$string['configpositivemail'] = 'Send positive mail';
$string['configpositivemail_desc'] = 'If enabled, sends a mail even on check success';
$string['configsavecronfailures'] = 'Save cron failures';
$string['configsavecronfailures_desc'] = 'If enabled, saves the full cron report file to <dataroot>/cronfails directory in moodledata. This let examine the complete log output in case of a failure.';
$string['configcronfailuresmaxfiles'] = 'Max number of cron failure files';
$string['configcronfailuresmaxfiles_desc'] = 'The max number of cron failure stored files. Older file discarded when reached. 0 stands for no limit.';
$string['configuserstosendto'] = 'Usernames to send to';
$string['configuserstosendto_desc'] = '
Give a comma separated list of usernames, or full qualified username@mnethostid identities
to send mails to. When empty, will notify all site admins.
';

// Database health checks.
$string['confighealthheading'] = 'Database health checks';
$string['confighealthheading_desc'] = 'Thresholds of the checks shown in Site administration > Reports > Status, and mailed by the CLI monitor. A threshold of 0 disables the level.';
$string['configlockdbwarn'] = 'lock_db: warning threshold';
$string['configlockdbwarn_desc'] = 'Number of rows in the lock_db table from which a warning is raised.';
$string['configlockdberror'] = 'lock_db: error threshold';
$string['configlockdberror_desc'] = 'Number of rows in the lock_db table from which an error is raised.';
$string['configsessionswarn'] = 'Sessions: warning threshold';
$string['configsessionswarn_desc'] = 'Number of rows in the sessions table from which a warning is raised.';
$string['configsessionserror'] = 'Sessions: error threshold';
$string['configsessionserror_desc'] = 'Number of rows in the sessions table from which an error is raised.';
$string['configsessionsstalewarn'] = 'Expired sessions: warning threshold';
$string['configsessionsstalewarn_desc'] = 'Number of expired sessions still present in the sessions table from which a warning is raised. It denotes a garbage collection that does not work.';
$string['configsessionsstaleerror'] = 'Expired sessions: error threshold';
$string['configsessionsstaleerror_desc'] = 'Number of expired sessions still present in the sessions table from which an error is raised.';

$string['checklockdb'] = 'Lock table size (lock_db)';
$string['checklockdb_ok'] = 'The lock table {$a->table} holds {$a->count} row(s).';
$string['checklockdb_warning'] = 'The lock table {$a->table} holds {$a->count} row(s), more than the warning threshold ({$a->warn}).';
$string['checklockdb_error'] = 'The lock table {$a->table} holds {$a->count} row(s), more than the error threshold ({$a->error}).';
$string['checklockdb_details'] = 'With the database lock factory, Moodle keeps one row per lock key and never deletes it: when a lock is released, only its owner and expiry are reset. The cron takes one key per ad hoc task, so the table grows with the number of ad hoc tasks run. Thresholds: warning at {$a->warn} rows, error at {$a->error} rows.';
$string['checklockdb_howto'] = 'A fast growth usually denotes a flood of ad hoc tasks: look at the task_adhoc and task_log tables. To see which keys fill the table, group a sample of the latest rows: SELECT SUBSTRING(resourcekey, 1, 30) AS keyprefix, COUNT(*) FROM (SELECT resourcekey FROM {$a->table} ORDER BY id DESC LIMIT 100000) t GROUP BY keyprefix ORDER BY 2 DESC LIMIT 10. Rows of released locks (owner IS NULL) can be deleted, preferably in batches and outside of a cron run. TRUNCATE the table only while no Moodle process is running.';

$string['checksessions'] = 'Sessions table size';
$string['checksessions_summary'] = '{$a->count} session row(s), of which {$a->stale} expired for more than {$a->grace}.';
$string['checksessions_details'] = 'Table {$a->table}, used when sessions are stored in the database. Session handler: {$a->handler}. Thresholds: size warning at {$a->warn} rows and error at {$a->error}; expired sessions warning at {$a->stalewarn} and error at {$a->staleerror}.';
$string['checksessions_toomany'] = 'The table is larger than expected. Look for a crawler or a bot creating one session per request, or for a session timeout set too high.';
$string['checksessions_stale'] = 'Expired sessions are not removed. The garbage collection is done by the "Session cleanup" scheduled task: check that the cron runs and completes, and that the database is not blocked.';
