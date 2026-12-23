<?php
// This file is part of Moodle - http://moodle.org/

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

require_login();
require_capability('moodle/site:config', context_system::instance());

admin_externalpage_setup('local_onboarding_steps');

$id = required_param('id', PARAM_INT);
$confirm = optional_param('confirm', 0, PARAM_BOOL);

$step = \local_onboarding\manager::get_step($id);
$returnurl = new moodle_url('/local/onboarding/steps.php');

$PAGE->set_url(new moodle_url('/local/onboarding/step_delete.php', ['id' => $id]));

if ($confirm && confirm_sesskey()) {
    \local_onboarding\manager::delete_step($id);
    redirect($returnurl, get_string('stepdeleted', 'local_onboarding'), null, \core\output\notification::NOTIFY_SUCCESS);
}

$course = $DB->get_record('course', ['id' => $step->courseid]);
$coursename = $course ? format_string($course->fullname) : get_string('missingcourse', 'local_onboarding');

$title = get_string('deletestep', 'local_onboarding');
$PAGE->set_title($title);
$PAGE->set_heading($title);

echo $OUTPUT->header();
echo $OUTPUT->confirm(
    get_string('deletestepconfirm', 'local_onboarding', $coursename),
    new moodle_url('/local/onboarding/step_delete.php', ['id' => $id, 'confirm' => 1, 'sesskey' => sesskey()]),
    $returnurl
);
echo $OUTPUT->footer();
