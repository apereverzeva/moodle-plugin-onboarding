<?php
// This file is part of Moodle - http://moodle.org/

defined('MOODLE_INTERNAL') || die();

/**
 * Upgrade steps for local_onboarding.
 *
 * @param int $oldversion
 * @return bool
 */
function xmldb_local_onboarding_upgrade($oldversion) {
    global $DB;

    $dbman = $DB->get_manager();

    if ($oldversion < 2026090200) {
        $table = new xmldb_table('local_onboarding_step');
        $field = new xmldb_field('emaildomain', XMLDB_TYPE_CHAR, '255', null, null, null, null, 'dayoffset');

        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $index = new xmldb_index('emaildomain', XMLDB_INDEX_NOTUNIQUE, ['emaildomain']);
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        upgrade_plugin_savepoint(true, 2026090200, 'local', 'onboarding');
    }

    if ($oldversion < 2026112600) {
        $table = new xmldb_table('local_onboarding_step');
        $field = new xmldb_field('cohortid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'emaildomain');

        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        upgrade_plugin_savepoint(true, 2026112600, 'local', 'onboarding');
    }

    if ($oldversion < 2026112601) {
        // No data rewrite: cohortid=0 now means unconfigured, so those rules
        // wait for an administrator to select the intended system cohort.
        upgrade_plugin_savepoint(true, 2026112601, 'local', 'onboarding');
    }

    return true;
}
