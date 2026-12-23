<?php
// This file is part of Moodle - http://moodle.org/

namespace local_onboarding\form;

defined('MOODLE_INTERNAL') || die();

/**
 * Add/edit form for a course, day number, required cohort and optional domain.
 *
 * Note: the calling script is responsible for require_once-ing
 * lib/formslib.php before instantiating this class.
 */
class step_form extends \moodleform {

    /**
     * Builds the form.
     */
    protected function definition(): void {
        global $DB, $SITE;

        $mform = $this->_form;
        $step = $this->_customdata['step'] ?? null;

        $courses = $DB->get_records_select(
            'course',
            'id <> :siteid',
            ['siteid' => $SITE->id],
            'fullname ASC',
            'id, fullname, shortname'
        );

        $options = [];
        foreach ($courses as $course) {
            $options[$course->id] = \format_string($course->fullname) . ' (' . $course->shortname . ')';
        }

        $mform->addElement('select', 'courseid', \get_string('course'), $options);
        $mform->addRule('courseid', null, 'required', null, 'client');

        $mform->addElement('text', 'dayoffset', \get_string('dayoffset', 'local_onboarding'));
        $mform->setType('dayoffset', PARAM_INT);
        $mform->setDefault('dayoffset', 1);
        $mform->addRule('dayoffset', null, 'required', null, 'client');
        $mform->addHelpButton('dayoffset', 'dayoffset', 'local_onboarding');

        $mform->addElement('text', 'emaildomain', \get_string('emaildomain', 'local_onboarding'));
        $mform->setType('emaildomain', PARAM_RAW_TRIMMED);
        $mform->addHelpButton('emaildomain', 'emaildomain', 'local_onboarding');

        $cohortoptions = \local_onboarding\manager::get_cohort_options();
        if ($step && !empty($step->cohortid) && !isset($cohortoptions[$step->cohortid])) {
            // Keep an invalid selection visible until the administrator explicitly fixes it.
            $cohortoptions[$step->cohortid] = \get_string('missingcohort', 'local_onboarding', $step->cohortid);
        }
        $mform->addElement('select', 'cohortid', \get_string('cohort', 'local_onboarding'), $cohortoptions);
        $mform->setType('cohortid', PARAM_INT);
        $mform->setDefault('cohortid', 0);
        $mform->addHelpButton('cohortid', 'cohort', 'local_onboarding');

        if ($step) {
            $mform->addElement('hidden', 'id');
            $mform->setType('id', PARAM_INT);
        }

        $this->add_action_buttons();
    }

    /**
     * Extra validation.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);

        if (isset($data['dayoffset']) && (int)$data['dayoffset'] < 1) {
            $errors['dayoffset'] = \get_string('error:invaliddayoffset', 'local_onboarding');
        }

        if (!empty($data['emaildomain'])) {
            $domain = \local_onboarding\manager::normalize_email_domain($data['emaildomain']);
            if ($domain === null) {
                $errors['emaildomain'] = \get_string('error:invalidemaildomain', 'local_onboarding');
            }
        }

        if (!\local_onboarding\manager::is_valid_cohort((int)($data['cohortid'] ?? 0))) {
            $errors['cohortid'] = \get_string('error:invalidcohort', 'local_onboarding');
        }

        return $errors;
    }
}
