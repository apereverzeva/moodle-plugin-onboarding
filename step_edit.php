<?php
// This file is part of Moodle - http://moodle.org/

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');
require_once($CFG->libdir . '/formslib.php');

require_login();
require_capability('moodle/site:config', context_system::instance());

admin_externalpage_setup('local_onboarding_steps');

$id = optional_param('id', 0, PARAM_INT);
$step = $id ? \local_onboarding\manager::get_step($id) : null;

$returnurl = new moodle_url('/local/onboarding/steps.php');
$PAGE->set_url(new moodle_url('/local/onboarding/step_edit.php', ['id' => $id]));

$form = new \local_onboarding\form\step_form(null, ['step' => $step]);

if ($form->is_cancelled()) {
    redirect($returnurl);
} else if ($data = $form->get_data()) {
    \local_onboarding\manager::save_step($data);
    redirect($returnurl, get_string('stepsaved', 'local_onboarding'), null, \core\output\notification::NOTIFY_SUCCESS);
} else if ($step) {
    $form->set_data($step);
}

$title = $id ? get_string('editstep', 'local_onboarding') : get_string('addstep', 'local_onboarding');
$PAGE->set_title($title);
$PAGE->set_heading($title);

echo $OUTPUT->header();
echo $OUTPUT->heading($title);
$form->display();
echo $OUTPUT->footer();
