<?php
// This file is part of Moodle - http://moodle.org/

namespace local_onboarding;

defined('MOODLE_INTERNAL') || die();

/**
 * Shared helpers for settings, the admin CRUD pages and the scheduled task.
 */
class manager {

    /** @var string[] Supported profile field types for the account creation date. */
    private const SUPPORTED_HIREDATE_DATATYPES = ['datetime', 'text'];

    /**
     * Lists existing user profile fields that could hold an account creation date -
     * both native "Date" fields and plain "Text" fields (some sites store the
     * account date as a string, e.g. "YYYY-MM-DD HH:MM:SS", in a text field).
     *
     * Used to populate the account date field setting so admins point the plugin
     * at whichever custom profile field they already use, without hard-coding
     * a shortname.
     *
     * @return array shortname => display name (with field type shown)
     */
    public static function get_hiredate_field_options(): array {
        global $DB;

        [$insql, $inparams] = $DB->get_in_or_equal(self::SUPPORTED_HIREDATE_DATATYPES, SQL_PARAMS_NAMED, 'dt');
        $fields = $DB->get_records_select(
            'user_info_field',
            "datatype $insql",
            $inparams,
            'name ASC',
            'id, shortname, name, datatype'
        );

        $options = [];
        foreach ($fields as $field) {
            $typelabel = $field->datatype === 'datetime'
                ? \get_string('fieldtype:date', 'local_onboarding')
                : \get_string('fieldtype:text', 'local_onboarding');
            $options[$field->shortname] = \format_string($field->name) . ' (' . $typelabel . ')';
        }

        return $options;
    }

    /**
     * Returns the configured account creation profile field record, if any.
     * The method and configuration key retain their historic hire-date names.
     *
     * @return \stdClass|null
     */
    public static function get_hiredate_field(): ?\stdClass {
        global $DB;

        $shortname = \get_config('local_onboarding', 'hiredatefield');
        if (empty($shortname)) {
            return null;
        }

        [$insql, $inparams] = $DB->get_in_or_equal(self::SUPPORTED_HIREDATE_DATATYPES, SQL_PARAMS_NAMED, 'dt');
        $inparams['shortname'] = $shortname;

        $field = $DB->get_record_select(
            'user_info_field',
            "shortname = :shortname AND datatype $insql",
            $inparams,
            'id, shortname, name, datatype'
        );

        return $field ?: null;
    }

    /**
     * Converts a raw user_info_data value into a unix timestamp.
     *
     * Native "Date" profile fields store a unix timestamp directly. "Text"
     * fields are assumed to hold a date string - "YYYY-MM-DD HH:MM:SS" (UTC)
     * is tried first since that's the common export format, with a couple of
     * fallbacks for slightly different formats.
     *
     * @param string|null $rawvalue
     * @param string $datatype 'datetime' or 'text'
     * @return int|null Unix timestamp, or null if it couldn't be parsed.
     */
    public static function parse_hiredate_value(?string $rawvalue, string $datatype): ?int {
        $rawvalue = trim((string)$rawvalue);
        if ($rawvalue === '') {
            return null;
        }

        // A plain integer is treated as a unix timestamp regardless of field
        // type - covers native Date fields, and text fields that happen to
        // store a raw timestamp.
        if (preg_match('/^-?\d+$/', $rawvalue)) {
            return (int)$rawvalue;
        }

        if ($datatype !== 'text') {
            return null; // Date fields should always be numeric - bail out rather than guess.
        }

        $utc = new \DateTimeZone('UTC');
        foreach (['Y-m-d H:i:s', 'Y-m-d\TH:i:s', 'Y-m-d\TH:i:sP', 'Y-m-d'] as $format) {
            $dt = \DateTime::createFromFormat('!' . $format, $rawvalue, $utc);
            if ($dt instanceof \DateTime) {
                return $dt->getTimestamp();
            }
        }

        // Last resort - let PHP guess the format, still anchored to UTC.
        $timestamp = @strtotime($rawvalue . ' UTC');
        return $timestamp !== false ? $timestamp : null;
    }

    /**
     * Returns all configured onboarding steps, ordered by day.
     *
     * @return array
     */
    public static function get_steps(): array {
        global $DB;

        return $DB->get_records('local_onboarding_step', null, 'dayoffset ASC, id ASC');
    }

    /**
     * Returns a single step.
     *
     * @param int $id
     * @return \stdClass
     */
    public static function get_step(int $id): \stdClass {
        global $DB;

        return $DB->get_record('local_onboarding_step', ['id' => $id], '*', MUST_EXIST);
    }

    /**
     * Creates or updates a step.
     *
     * @param \stdClass $data
     */
    public static function save_step(\stdClass $data): void {
        global $DB;

        $now = time();
        $data->emaildomain = self::normalize_email_domain($data->emaildomain ?? '');
        if ($data->emaildomain === null) {
            throw new \moodle_exception('error:invalidemaildomain', 'local_onboarding');
        }
        $data->cohortid = (int)($data->cohortid ?? 0);
        if (!self::is_valid_cohort($data->cohortid)) {
            throw new \moodle_exception('error:invalidcohort', 'local_onboarding');
        }

        if (!empty($data->id)) {
            $data->timemodified = $now;
            $DB->update_record('local_onboarding_step', $data);
        } else {
            unset($data->id);
            $data->timecreated = $now;
            $data->timemodified = $now;
            $DB->insert_record('local_onboarding_step', $data);
        }
    }

    /**
     * Deletes a step. Does not touch any enrolments already granted.
     *
     * @param int $id
     */
    public static function delete_step(int $id): void {
        global $DB;

        $DB->delete_records('local_onboarding_step', ['id' => $id]);
    }

    /** Returns system cohorts only; category cohorts are outside this rule's scope. */
    public static function get_cohort_options(): array {
        global $DB;

        $cohorts = $DB->get_records('cohort', ['contextid' => \context_system::instance()->id],
            'name ASC, id ASC', 'id, name, idnumber');
        $options = [0 => \get_string('allcohorts', 'local_onboarding')];
        foreach ($cohorts as $cohort) {
            $options[$cohort->id] = \format_string($cohort->name);
            if ($cohort->idnumber !== '') {
                $options[$cohort->id] .= ' (' . $cohort->idnumber . ')';
            }
        }
        return $options;
    }

    /** Membership is required; a selected cohort must exist at system level. */
    public static function is_valid_cohort(int $cohortid): bool {
        global $DB;

        return $cohortid > 0 && $DB->record_exists('cohort', [
            'id' => $cohortid,
            'contextid' => \context_system::instance()->id,
        ]);
    }

    /** Reads relevant memberships once per user, ignoring deleted/category cohorts. */
    public static function get_user_cohort_ids(int $userid, array $requiredids): array {
        global $DB;

        if (!$requiredids) {
            return [];
        }
        [$insql, $params] = $DB->get_in_or_equal($requiredids, SQL_PARAMS_NAMED, 'cohort');
        $params['userid'] = $userid;
        $params['contextid'] = \context_system::instance()->id;
        $records = $DB->get_records_sql("SELECT c.id
                                         FROM {cohort} c
                                         JOIN {cohort_members} cm ON cm.cohortid = c.id
                                        WHERE cm.userid = :userid AND c.contextid = :contextid
                                          AND c.id $insql", $params);
        return array_map('intval', array_keys($records));
    }

    /** A cohort is required; an optional email domain further narrows the audience. */
    public static function step_matches_user(\stdClass $step, ?string $email, array $cohortids): bool {
        if (!self::step_matches_email($step, $email)) {
            return false;
        }
        $cohortid = (int)($step->cohortid ?? 0);
        return $cohortid > 0 && in_array($cohortid, $cohortids, true);
    }

    /**
     * Normalizes an admin-entered email domain.
     *
     * @param string|null $domain
     * @return string|null Empty string for all domains, null for invalid input.
     */
    public static function normalize_email_domain(?string $domain): ?string {
        $domain = strtolower(trim((string)$domain));
        $domain = ltrim($domain, '@');

        if ($domain === '') {
            return '';
        }

        if (strlen($domain) > 255) {
            return null;
        }

        if (!preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])$/', $domain)) {
            return null;
        }

        return $domain;
    }

    /**
     * Checks whether a schedule step applies to a user's email address.
     *
     * @param \stdClass $step
     * @param string|null $email
     * @return bool
     */
    public static function step_matches_email(\stdClass $step, ?string $email): bool {
        $domain = self::normalize_email_domain($step->emaildomain ?? '');
        if ($domain === '') {
            return true;
        }
        if ($domain === null) {
            return false;
        }

        $email = strtolower(trim((string)$email));
        $atpos = strrpos($email, '@');
        if ($atpos === false) {
            return false;
        }

        return substr($email, $atpos + 1) === $domain;
    }
}
