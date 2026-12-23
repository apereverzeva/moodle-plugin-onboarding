<?php
// This file is part of Moodle - http://moodle.org/

defined('MOODLE_INTERNAL') || die();

/**
 * Nothing to bootstrap - this plugin only manages the course enrolment
 * schedule (local_onboarding_step table, created from install.xml). Cohort
 * management (e.g. "NewJoiners") lives in local_keycloaksync.
 *
 * @return bool
 */
function xmldb_local_onboarding_install(): bool {
    return true;
}
