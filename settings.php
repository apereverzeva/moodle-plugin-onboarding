<?php
// This file is part of Moodle - http://moodle.org/

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_onboarding', get_string('pluginname', 'local_onboarding'));

    $fieldoptions = ['' => get_string('choosedots')] + \local_onboarding\manager::get_hiredate_field_options();
    $settings->add(new admin_setting_configselect(
        'local_onboarding/hiredatefield',
        get_string('setting:hiredatefield', 'local_onboarding'),
        get_string('setting:hiredatefield_desc', 'local_onboarding'),
        'keycloak_created_at',
        $fieldoptions
    ));

    $ADMIN->add('localplugins', $settings);

    $ADMIN->add('localplugins', new admin_externalpage(
        'local_onboarding_steps',
        get_string('managesteps', 'local_onboarding'),
        new moodle_url('/local/onboarding/steps.php')
    ));
}
