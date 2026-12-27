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
 * @package     tool_cronmonitor
 * @author      Valery Fremaux <valery.fremaux@gmail.com>
 * @copyright   2016 Valery Fremaux (https://www.activeprolearn.com)
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

global $CLI_VMOODLE_PRECHECK;

define('CLI_SCRIPT', true);
define('CACHE_DISABLE_ALL', true);
$CLI_VMOODLE_PRECHECK = true; // Force first config to be minimal.

require(dirname(dirname(dirname(dirname(dirname(__FILE__))))).'/config.php');
require_once(dirname(dirname(dirname(dirname(dirname(__FILE__))))).'/lib/clilib.php'); // Cli only functions.

// Now get cli options.

[$options, $unrecognized] = cli_get_params(
    [
        'help' => false,
        'file' => false,
        'mode' => false,
        'debug' => false,
        'host' => false,
        'user' => false,
        'verbose' => false,
        'savetest' => false,
        'checkonly' => false,
        'nocheck' => false,
    ],
    [
        'h' => 'help',
        'H' => 'host',
        'm' => 'mode',
        'd' => 'debug',
        'f' => 'file',
        'u' => 'user',
        'v' => 'verbose',
        't' => 'savetest',
        'c' => 'checkonly',
        'n' => 'nocheck',
    ]
);

if ($unrecognized) {
    $unrecognized = implode("\n ", $unrecognized);
    cli_error($unrecognized. " is not a recognized option\n");
}

if ($options['help']) {
    $help = "
Monitors the platform cron and checks its sanity. Mails an alert if blocked or erroneous.
Also checks the health of the database (size of the lock_db and sessions tables) before the cron check.

Options:
    -h, --help            Print out this help
    -H, --host            The virtual moodle to play for. Main moodle install if missing.
    -m, --mode            Mode (web, cli or vcli)
    -d, --debug           Debug mode
    -f, --file            If file is given, will check the cron result in the given file. If not, the monitor will fire
        a cron execution to get the cron result.
    -u, --user            the system user that operates the script (via sudo). www-data as default.
    -v, --verbose         Verbose mode.
    -t, --savetest        Test saving the cronfails log (even if no error).
    -c, --checkonly       Only run the health checks (no cron check). Exit code is 0 (fine), 1 (warning) or 2 (error).
    -n, --nocheck         Skip the health checks.

Example in crontab :
0 */4 * * * /usr/bin/php admin/tool/cronmonitor/cli/cron.php -f /var/log/moodlecrons/moodle.myorg.org.cron.log > outputfile.log
";

    echo $help;
    die;
}

if (!empty($options['host'])) {
    // Arms the vmoodle switching.
    echo('Arming for '.$options['host']."\n"); // Mtrace not yet available.
    define('CLI_VMOODLE_OVERRIDE', $options['host']);
}

// Replay full config whenever. If vmoodle switch is armed, will switch now config.

if (!defined('MOODLE_INTERNAL')) {
    /*
     * If we are still in precheck, this means this is NOT a VMoodle install and full setup has already run.
     * Otherwise we only have a tiny config at this location, so run full config again forcing playing host if required.
     */
    require(dirname(dirname(dirname(dirname(dirname(__FILE__))))).'/config.php'); // Global moodle config file.
}
echo('Config check : playing for '.$CFG->wwwroot."\n");

require_once($CFG->dirroot.'/admin/tool/cronmonitor/lib.php'); // Common cronmonitor libs.

// Health checks run first: if the cron itself hangs, the alert has already been sent.
if (empty($options['nocheck'])) {
    $health = tool_cronmonitor_run_health_checks($options);
    echo "Health checks:\n\t".implode("\n\t", $health->lines)."\n";
    tool_cronmonitor_notify_health($health, $options);

    if (!empty($options['checkonly'])) {
        exit($health->level);
    }
} else if (!empty($options['checkonly'])) {
    cli_error("--checkonly and --nocheck cannot be used together.\n");
}

if (empty($options['user'])) {
    $options['user'] = 'www-data';
}

if (empty($options['mode'])) {
    $options['mode'] = 'cli';
}

$phpbin = !empty($CFG->pathtophp) ? $CFG->pathtophp : PHP_BINARY;

$debugcli = '';
if (!empty($options['debug'])) {
    $CFG->debug = E_ALL;
    $CFG->debugdisplay = true;
    $debugcli = ' --debug ';
}

if (!empty($options['file'])) {
    // We designated a file where the cron log was output.
    if (!file_exists($options['file'])) {
        cli_error("Error reading cron output file {$options['file']}\n");
    }

    if (!is_readable($options['file'])) {
        cli_error("could not read in cronlog file {$options['file']}\n");
    }
    $outputstr = file_get_contents($options['file']);
} else {
    if ($options['mode'] == 'cli') {
        // We play a cli cron.
        $user = tool_cronmonitor_get_running_user();
        echo "Running as user $user\n";
        $cmd = escapeshellarg($phpbin).' '.escapeshellarg($CFG->dirroot.'/admin/cli/cron.php');
        if ($user != $options['user']) {
            echo "Sudoing\n";
            $cmd = 'sudo -u '.escapeshellarg($options['user']).' '.$cmd;
        }

        echo "Executing moodle cron $cmd\n";
        // Stderr is captured too, as fatal errors are written there.
        exec($cmd.' 2>&1', $output);
        $outputstr = implode("\n", $output);
    } else if ($options['mode'] == 'vcli') {
        // We play a vmoodle cli cron in a vmoodle environment.
        $user = tool_cronmonitor_get_running_user();
        $cmd = '';
        if ($user != $options['user']) {
            $cmd .= 'sudo -u '.escapeshellarg($options['user']).' ';
        }
        $cmd .= escapeshellarg($phpbin).' ';
        $cmd .= escapeshellarg($CFG->dirroot.'/local/vmoodle/cli/cron.php').' --host='.escapeshellarg($options['host']).' ';
        $cmd .= $debugcli;

        echo 'Executing vmoodle cron '.$cmd."\n";
        exec($cmd.' 2>&1', $output);
        $outputstr = implode("\n", $output);
    } else {
        // We play a web curl cron.
        $params = [];
        $faulttype = '';
        $notification = '';

        if (!empty($CFG->cronremotepassword)) {
            $params = ['password' => $CFG->cronremotepassword];
        }

        $url = new moodle_url('/admin/cron.php', $params);
        $ch = curl_init();

        // Set URL and other appropriate options.
        curl_setopt($ch, CURLOPT_URL, $url->out(false));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);

        if (!empty($CFG->proxyhost)) {
            if (empty($CFG->proxyport)) {
                $proxyhost = $CFG->proxyhost;
            } else {
                $proxyhost = $CFG->proxyhost.':'.$CFG->proxyport;
            }
            curl_setopt($ch, CURLOPT_PROXY, $proxyhost);

            if (!empty($CFG->proxyuser) and !empty($CFG->proxypassword)) {
                $proxyauth = $CFG->proxyuser.':'.$CFG->proxypassword;
                curl_setopt($ch, CURLOPT_PROXYAUTH, CURLAUTH_BASIC);
                curl_setopt($ch, CURLOPT_PROXYUSERPWD, $proxyauth);
            }

            if (!empty($CFG->proxytype)) {
                if ($CFG->proxytype == 'SOCKS5') {
                    $proxytype = CURLPROXY_SOCKS5;
                } else {
                    $proxytype = CURLPROXY_HTTP;
                }
                curl_setopt($ch, CURLOPT_PROXYTYPE, $proxytype);
            }
        }

        $outputstr = curl_exec($ch);
        $error = curl_error($ch);
        $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        // A transport error leaves the HTTP code at 0, so it must be tested first.
        if (!empty($error)) {
            $faulttype = 'HTTP FETCH ERROR';
            $notification = '['.$CFG->wwwroot.'] CURL error on '.$url->out(false).' : '.$error;
        } else if ($httpcode != 200) {
            $faulttype = 'HTTP RETURN ERROR';
            $notification = '['.$CFG->wwwroot.'] CURL HTTP error '.$httpcode.' on '.$url->out(false);
        }

        // Close cURL resource, and free up system resources.
        curl_close($ch);

        if (!empty($notification)) {
            $targets = tool_cronmonitor_get_notification_targets($options);
            tool_cronmonitor_notify($targets, $faulttype, $notification, $options);
            die("Done.\n");
        }
    }
}

// Does the two calls above plus getting notification in cronlogfile.
tool_cronmonitor_send_notifications($outputstr, $options);
