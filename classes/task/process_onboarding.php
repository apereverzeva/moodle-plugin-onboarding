<?php
// This file is part of Moodle - http://moodle.org/

namespace local_onboarding\task;

defined('MOODLE_INTERNAL') || die();

use local_onboarding\manager;

/**
 * Enrols cohort members into due courses, counting from account creation.
 * Joining a cohort permits processing but never resets the start timestamp.
 * Cohort management is handled separately by local_keycloaksync.
 */
class process_onboarding extends \core\task\scheduled_task {

    /**
     * @return string
     */
    public function get_name() {
        return \get_string('task:processonboarding', 'local_onboarding');
    }

    /**
     * Runs the sync.
     */
    public function execute() {
        global $DB, $CFG;

        require_once($CFG->dirroot . '/enrol/locallib.php');

        $field = manager::get_hiredate_field();
        if (!$field) {
            \mtrace('local_onboarding: no account creation profile field configured, skipping.');
            return;
        }

        $steps = manager::get_steps();
        if (empty($steps)) {
            \mtrace('local_onboarding: no onboarding courses configured, skipping.');
            return;
        }

        $requiredcohortids = [];
        foreach ($steps as $stepid => $step) {
            if ((int)($step->cohortid ?? 0) > 0) {
                $requiredcohortids[] = (int)$step->cohortid;
            } else {
                unset($steps[$stepid]); // Unconfigured rules never grant access.
            }
        }
        $requiredcohortids = array_values(array_unique($requiredcohortids));
        if (!$steps) {
            \mtrace('local_onboarding: no course rules with a selected cohort, skipping.');
            return;
        }

        $studentroleid = $DB->get_field('role', 'id', ['shortname' => 'student']);
        $manualplugin = \enrol_get_plugin('manual');

        $sql = "SELECT u.id AS userid, u.email, d.data AS hiredate
                  FROM {user} u
                  JOIN {user_info_data} d ON d.userid = u.id AND d.fieldid = :fieldid
                 WHERE u.deleted = 0 AND u.suspended = 0 AND u.confirmed = 1
                   AND d.data IS NOT NULL AND d.data <> ''";
        $records = $DB->get_recordset_sql($sql, ['fieldid' => $field->id]);

        $now = time();
        $processed = 0;
        $unparsed = 0;

        foreach ($records as $record) {
            $cohortids = manager::get_user_cohort_ids((int)$record->userid, $requiredcohortids);
            if (!$cohortids) {
                continue; // Account age alone never starts course assignments.
            }
            $hiretime = manager::parse_hiredate_value($record->hiredate, $field->datatype);
            if ($hiretime === null) {
                $unparsed++;
                continue; // Couldn't make sense of the stored value - skip rather than guess.
            }
            if ($hiretime > $now) {
                continue; // Stored account creation date is in the future.
            }

            // Preserve the original elapsed-day calculation from account creation.
            $daynumber = (int)floor(($now - $hiretime) / DAYSECS) + 1;

            if ($manualplugin && $studentroleid) {
                $this->enrol_due_steps(
                    $manualplugin,
                    (int)$studentroleid,
                    $steps,
                    (int)$record->userid,
                    $record->email,
                    $daynumber,
                    $cohortids
                );
            }

            $processed++;
        }

        $records->close();

        \mtrace("local_onboarding: processed {$processed} cohort member(s), {$unparsed} unparsable account date value(s) skipped.");
    }

    /**
     * Enrols the user into any course whose day has arrived.
     *
     * Enrolment is cumulative: earlier courses are never unenrolled when a
     * later one becomes due.
     *
     * @param \enrol_plugin $manualplugin
     * @param int $studentroleid
     * @param array $steps
     * @param int $userid
     * @param string|null $email
     * @param int $daynumber
     * @param int[] $cohortids Current system cohort memberships relevant to these steps.
     */
    private function enrol_due_steps(
        \enrol_plugin $manualplugin,
        int $studentroleid,
        array $steps,
        int $userid,
        ?string $email,
        int $daynumber,
        array $cohortids
    ): void {
        global $DB;

        foreach ($steps as $step) {
            if ($daynumber < (int)$step->dayoffset) {
                continue; // Not due yet.
            }

            if (!manager::step_matches_user($step, $email, $cohortids)) {
                continue; // Every configured audience restriction must match.
            }

            $context = \context_course::instance((int)$step->courseid, IGNORE_MISSING);
            if (!$context) {
                continue; // Course was deleted.
            }

            if (\is_enrolled($context, $userid)) {
                continue; // Already enrolled (manually or otherwise) - nothing to do.
            }

            $instance = $DB->get_record('enrol', ['courseid' => $step->courseid, 'enrol' => 'manual']);
            if (!$instance) {
                $course = \get_course($step->courseid);
                $instanceid = $manualplugin->add_instance($course);
                $instance = $DB->get_record('enrol', ['id' => $instanceid]);
            }

            if (!$instance || (int)$instance->status !== ENROL_INSTANCE_ENABLED) {
                continue; // Manual enrolment disabled for this course - don't override that decision.
            }

            $manualplugin->enrol_user($instance, $userid, $studentroleid);
        }
    }
}
