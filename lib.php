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
 * Plugins local library.
 *
 * @package     tool_cronmonitor
 * @author      Valery Fremaux <valery.fremaux@gmail.com>
 * @copyright   2016 Valery Fremaux (http://www.mylearningfactory.com)
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// Abusive PSR12 rule : adds useless spaces in string concatenation.
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceBefore
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceAfter
// phpcs:disable moodle.Commenting.ValidTags.Invalid

use core\check\result;

/**
 * Registers the health checks of this plugin in the site status report
 * (Site administration > Reports > Status).
 * @return \core\check\check[]
 */
function tool_cronmonitor_status_checks(): array {
    return [
        new \tool_cronmonitor\check\lockdb(),
        new \tool_cronmonitor\check\sessions(),
    ];
}

/**
 * Gets the last lines of a text.
 * @param string $str The text.
 * @param int $num The number of lines to keep.
 * @return string
 */
function tool_cronmonitor_tail($str, $num) {
    $lines = explode("\n", $str);
    return implode("\n", array_slice($lines, -$num));
}

/**
 * Gets the name of the system user running the current process.
 * get_current_user() is not suitable: it returns the owner of the script file.
 * @return string
 */
function tool_cronmonitor_get_running_user() {
    if (function_exists('posix_geteuid') && function_exists('posix_getpwuid')) {
        $info = posix_getpwuid(posix_geteuid());
        if (!empty($info['name'])) {
            return $info['name'];
        }
    }
    return get_current_user();
}

/**
 * We have a cron output got from a cronlogfile. Analyse and notify.
 * @param string $outputstr The cron output.
 * @param array $options Options come from CLI or task launcher.
 * @SuppressWarnings(PHPMD.CyclomaticComplexity)
 */
function tool_cronmonitor_send_notifications($outputstr, $options = []) {
    global $CFG;

    $config = get_config('tool_cronmonitor');

    $notification = '';
    $canlog = false;
    if (empty($outputstr)) {
        $faulttype = 'EMPTY';
        $notification = '['.$CFG->wwwroot.'] Empty cron output. ';
        $notification .= 'This is NOT an expected situation and may denote cron execution silent failure'."\n";
    } else {
        echo ("Output : ".$outputstr);

        if (preg_match('/Cron script completed correctly/', $outputstr)) {
            $faulttype = '';
            $notification = '['.$CFG->wwwroot.'] cron OK.'."\n";
        } else if (preg_match('/Moodle upgrade pending, cron execution suspended\./', $outputstr)) {
            $faulttype = 'UPGRADE';
            $notification = '['.$CFG->wwwroot.'] Unresolved upgrade pending.'."\n";
        } else if (preg_match('/Fatal error(.*)/', $outputstr, $matches)) {
            $faulttype = 'PHP ERROR';
            $notification = '['.$CFG->wwwroot.'] Fatal error in cron : '.$matches[0]."\n";
            $canlog = true;
        } else if (preg_match('/Error code: cronerrorpassword/', $outputstr)) {
            $faulttype = 'PASSWORD ERROR';
            $notification = '['.$CFG->wwwroot.'] cron locked by password.'."\n";
        } else {
            $faulttype = 'OTHER ERROR';
            $notification = '['.$CFG->wwwroot.'] cron has some unclassified error. The end of the script is:'."\n\n";
            $notification .= tool_cronmonitor_tail($outputstr, 10);
            $canlog = true;
        }
    }

    // We can log.
    if (($canlog && !empty($config->savecronfailures)) || !empty($options['savetest'])) {
        $logdir = make_upload_directory('cronfails');

        $maxfiles = (int)($config->cronfailuresmaxfiles ?? 0);
        if ($maxfiles > 0) {
            // Purge the oldest files, leaving room for the one about to be written.
            $filelist = glob($logdir.'/cronfail*');
            sort($filelist);
            while (count($filelist) >= $maxfiles) {
                unlink(array_shift($filelist));
            }
        }
        file_put_contents($logdir.'/cronfail_'.time().'.log', (string)$outputstr);
    }

    // We have some notifications.

    $targets = tool_cronmonitor_get_notification_targets($options);
    tool_cronmonitor_notify($targets, $faulttype, $notification, $options);
}

/**
 * Establishes the list of recipients to notify.
 * @param array $options Options come from CLI or task launcher
 * @SuppressWarnings(PHPMD.CyclomaticComplexity)
 */
function tool_cronmonitor_get_notification_targets($options) {
    global $DB, $CFG;

    $userstosendto = $DB->get_field('config_plugins', 'value', ['plugin' => 'tool_cronmonitor', 'name' => 'userstosendto']);

    $targets = [];
    if (empty($userstosendto)) {
        echo('Sending to default targets'."\n");
        $targets = $DB->get_records_list('user', 'id', explode(',', $CFG->siteadmins));
        foreach ($targets as $u) {
            echo "\t".fullname($u)."\n";
        }
    } else {
        $usernames = explode(',', $userstosendto);
        foreach ($usernames as $un) {
            $un = trim($un);
            if ($un === '') {
                continue;
            }

            if (preg_match('/^(.+)@(\d+)$/', $un, $matches)) {
                // This is a fully qualified username@mnethostid identity.
                if (!empty($options['verbose'])) {
                    echo('Targetting cronmon to qualified username target '.$un."\n");
                }
                $u = $DB->get_record('user', ['username' => $matches[1], 'mnethostid' => $matches[2], 'deleted' => 0]);
            } else if (strpos($un, '@') !== false) {
                // This is an email.
                if (!empty($options['verbose'])) {
                    echo('Targetting cronmon to email target '.$un."\n");
                }
                $params = ['email' => $un, 'mnethostid' => $CFG->mnet_localhost_id, 'deleted' => 0];
                $u = $DB->get_record('user', $params, '*', IGNORE_MULTIPLE);
            } else if (is_numeric($un)) {
                // This is an id.
                if (!empty($options['verbose'])) {
                    echo('Targetting cronmon to id target '.$un."\n");
                }
                $u = $DB->get_record('user', ['id' => $un, 'deleted' => 0]);
            } else {
                // This is a username.
                if (!empty($options['verbose'])) {
                    echo('Targetting cronmon to username target '.$un."\n");
                }
                $u = $DB->get_record('user', ['username' => $un, 'mnethostid' => $CFG->mnet_localhost_id, 'deleted' => 0]);
            }
            if ($u) {
                if (!empty($options['verbose'])) {
                    echo "\t".fullname($u)."\n";
                }
                $targets[$u->id] = $u;
            }
        }
    }

    return $targets;
}

/**
 * Process notifications.
 * @param array $targets The users to notify.
 * @param string $faulttype The type of fault. Empty if there is no fault.
 * @param string $notification The message.
 * @param array $options
 * @SuppressWarnings(PHPMD.CyclomaticComplexity)
 */
function tool_cronmonitor_notify($targets, $faulttype, $notification, $options = []) {
    global $DB, $SITE;

    if (empty($targets)) {
        echo "No notification targets... aborting.\n";
        return;
    }

    $positivemail = $DB->get_field('config_plugins', 'value', ['plugin' => 'tool_cronmonitor', 'name' => 'positivemail']);
    if (!empty($faulttype)) {
        if (!empty($options['verbose'])) {
            echo "Cron Monitor State:\n";
            echo "Fault Type : ".$faulttype."\n";
            echo "####\n".$notification."\n####\n";
        }

        foreach ($targets as $a) {
            if (!email_to_user($a, $a, '['.$SITE->shortname.':'.$faulttype.'] Cron Monitoring system', $notification)) {
                echo "Could not send the notification to ".fullname($a)."\n";
            }
        }
    } else if ($positivemail) {
        if (!empty($options['verbose'])) {
            echo "Cron Monitor State:\n";
            echo "OK.\n";
        }
        foreach ($targets as $a) {
            if (!email_to_user($a, $a, '['.$SITE->shortname.' CRON OK] Cron Monitoring system', 'Everything fine')) {
                echo "Could not send the positive signal to ".fullname($a)."\n";
            }
        }
        if (!empty($options['verbose'])) {
            echo "Positive signal sent.\n";
        }
    } else {
        if (!empty($options['verbose'])) {
            echo "Cron Monitor State:\n";
            echo "Silent OK.\nNo notification sent.\n";
        }
    }
}

/**
 * Converts a check status into a severity level.
 * @param string $status A \core\check\result status.
 * @return int 0 for fine, 1 for a warning, 2 for an error.
 */
function tool_cronmonitor_get_status_level($status) {
    if ($status === result::ERROR || $status === result::CRITICAL) {
        return 2;
    }
    if ($status === result::WARNING) {
        return 1;
    }
    return 0;
}

/**
 * Runs the health checks of this plugin (see tool_cronmonitor_status_checks()).
 * A failing check never stops the others: it is reported as an error.
 * @param array $options Options come from CLI or task launcher.
 * @return stdClass With "level" (worst severity: 0, 1 or 2) and "lines" (one text line per check).
 */
function tool_cronmonitor_run_health_checks($options = []) {
    $health = (object) ['level' => 0, 'lines' => []];

    foreach (tool_cronmonitor_status_checks() as $check) {
        try {
            $result = $check->get_result();
            $status = $result->get_status();
            $line = strtoupper($status).' '.$check->get_name().': '.strip_tags($result->get_summary());
            $details = html_to_text($result->get_details(), 0, false);
        } catch (\Throwable $e) {
            $status = result::ERROR;
            $line = 'ERROR '.get_class($check).': check failed ('.$e->getMessage().')';
            $details = '';
        }

        $health->level = max($health->level, tool_cronmonitor_get_status_level($status));
        $health->lines[] = $line;
        if (!empty($options['verbose']) && !empty($details)) {
            $health->lines[] = $details;
        }
    }

    return $health;
}

/**
 * Mails the health check report when something is wrong.
 * @param stdClass $health As returned by tool_cronmonitor_run_health_checks().
 * @param array $options Options come from CLI or task launcher.
 */
function tool_cronmonitor_notify_health($health, $options = []) {
    global $CFG;

    if ($health->level == 0) {
        return;
    }

    $faulttype = ($health->level >= 2) ? 'HEALTH ERROR' : 'HEALTH WARNING';
    $notification = '['.$CFG->wwwroot."] Platform health check reports a problem:\n\n".implode("\n", $health->lines)."\n";

    $targets = tool_cronmonitor_get_notification_targets($options);
    tool_cronmonitor_notify($targets, $faulttype, $notification, $options);
}
