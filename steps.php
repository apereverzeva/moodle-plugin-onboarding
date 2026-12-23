<?php
// This file is part of Moodle - http://moodle.org/

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

require_login();
require_capability('moodle/site:config', context_system::instance());

admin_externalpage_setup('local_onboarding_steps');

$title = get_string('managesteps', 'local_onboarding');
$PAGE->set_title($title);
$PAGE->set_heading($title);

echo $OUTPUT->header();
echo $OUTPUT->heading($title);

echo $OUTPUT->single_button(new moodle_url('/local/onboarding/step_edit.php'), get_string('addstep', 'local_onboarding'));

$steps = \local_onboarding\manager::get_steps();

if (empty($steps)) {
    echo $OUTPUT->notification(get_string('nosteps', 'local_onboarding'), 'info');
} else {
    $table = new html_table();
    $table->head = [
        get_string('course'),
        get_string('dayoffset', 'local_onboarding'),
        get_string('emaildomain', 'local_onboarding'),
        get_string('cohort', 'local_onboarding'),
        '',
    ];

    $cohortoptions = \local_onboarding\manager::get_cohort_options();

    foreach ($steps as $step) {
        $course = $DB->get_record('course', ['id' => $step->courseid]);
        $coursename = $course ? format_string($course->fullname) : get_string('missingcourse', 'local_onboarding');

        $editurl = new moodle_url('/local/onboarding/step_edit.php', ['id' => $step->id]);
        $deleteurl = new moodle_url('/local/onboarding/step_delete.php', ['id' => $step->id]);

        $actions = html_writer::link($editurl, get_string('edit')) . ' | ' . html_writer::link($deleteurl, get_string('delete'));

        $emaildomain = empty($step->emaildomain)
            ? get_string('alldomains', 'local_onboarding')
            : '@' . $step->emaildomain;

        $cohortid = (int)($step->cohortid ?? 0);
        $cohortname = $cohortoptions[$cohortid]
            ?? get_string('missingcohort', 'local_onboarding', $cohortid);

        $table->data[] = [$coursename, $step->dayoffset, s($emaildomain), s($cohortname), $actions];
    }

    echo html_writer::table($table);
}

echo $OUTPUT->footer();
