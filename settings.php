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
 * Global settings.
 *
 * @package     tool_cronmonitor
 * @author      Valery Fremaux <valery.fremaux@gmail.com>
 * @copyright   2016 Valery Fremaux (http://www.mylearningfactory.com)
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

// Abusive PSR12 rule : adds useless spaces in string concatenation.
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceBefore
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceAfter

if ($hassiteconfig) {
    /*
     * Global limits
     * Detailed per context might override
     * Capability enabled people might override
     */
    $settings = new admin_settingpage('tool_cronmonitor', get_string('pluginname', 'tool_cronmonitor'));
    $ADMIN->add('tools', $settings);

    $label = get_string('configpositivemail', 'tool_cronmonitor');
    $desc = get_string('configpositivemail_desc', 'tool_cronmonitor');
    $settings->add(new admin_setting_configcheckbox('tool_cronmonitor/positivemail', $label, $desc, 0));

    $label = get_string('configuserstosendto', 'tool_cronmonitor');
    $desc = get_string('configuserstosendto_desc', 'tool_cronmonitor');
    $settings->add(new admin_setting_configtext('tool_cronmonitor/userstosendto', $label, $desc, ''));

    $label = get_string('configsavecronfailures', 'tool_cronmonitor');
    $desc = get_string('configsavecronfailures_desc', 'tool_cronmonitor');
    $default = 0;
    $settings->add(new admin_setting_configcheckbox('tool_cronmonitor/savecronfailures', $label, $desc, $default));

    $label = get_string('configcronfailuresmaxfiles', 'tool_cronmonitor');
    $desc = get_string('configcronfailuresmaxfiles_desc', 'tool_cronmonitor');
    $default = 10;
    $settings->add(new admin_setting_configtext('tool_cronmonitor/cronfailuresmaxfiles', $label, $desc, $default, PARAM_INT));

    // Database health checks.
    $label = get_string('confighealthheading', 'tool_cronmonitor');
    $desc = get_string('confighealthheading_desc', 'tool_cronmonitor');
    $settings->add(new admin_setting_heading('tool_cronmonitor/healthheading', $label, $desc));

    $thresholds = ['lockdbwarn', 'lockdberror', 'sessionswarn', 'sessionserror', 'sessionsstalewarn', 'sessionsstaleerror'];
    foreach ($thresholds as $name) {
        $label = get_string('config'.$name, 'tool_cronmonitor');
        $desc = get_string('config'.$name.'_desc', 'tool_cronmonitor');
        $default = \tool_cronmonitor\local\dbhealth::DEFAULTS[$name];
        $settings->add(new admin_setting_configtext('tool_cronmonitor/'.$name, $label, $desc, $default, PARAM_INT));
    }
}
