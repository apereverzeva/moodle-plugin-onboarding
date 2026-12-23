<?php
// This file is part of Moodle - http://moodle.org/

$string['pluginname'] = 'Onboarding schedule';
$string['managesteps'] = 'Manage onboarding courses';
$string['addstep'] = 'Add course';
$string['editstep'] = 'Edit course';
$string['deletestep'] = 'Remove course from schedule';
$string['deletestepconfirm'] = 'Remove "{$a}" from the onboarding schedule? Users already enrolled will keep their access.';
$string['stepsaved'] = 'Onboarding step saved.';
$string['stepdeleted'] = 'Onboarding step removed.';
$string['nosteps'] = 'No onboarding courses configured yet.';
$string['dayoffset'] = 'Day (since account creation)';
$string['dayoffset_help'] = 'Days are counted from the account creation date in the configured profile field. Joining the system cohort permits assignment but never resets the start date. Steps already due when a user joins are assigned on the next task run. Access to earlier courses is preserved.';
$string['emaildomain'] = 'Email domain';
$string['emaildomain_help'] = 'Optional user email domain. Enter it with or without @, for example @example.com or example.com. Leave empty for no domain restriction. Membership of the selected system cohort is always required.';
$string['alldomains'] = 'All domains';
$string['cohort'] = 'System cohort';
$string['cohort_help'] = 'A required system-level cohort. Only its current members can receive new assignments. When an email domain is set, it must also match. Days are counted from account creation; joining the cohort does not shift the dates. Leaving the cohort stops new assignments but preserves existing access.';
$string['allcohorts'] = 'No cohort selected - assignments paused';
$string['missingcohort'] = 'Cohort ID {$a} was deleted or is not a system cohort';
$string['error:invalidcohort'] = 'Select an existing system-level cohort. Courses cannot be assigned without one.';
$string['missingcourse'] = 'Course no longer exists';
$string['setting:hiredatefield'] = 'Account creation date profile field';
$string['setting:hiredatefield_desc'] = 'Select the profile field storing the original account creation date. For Keycloak sync use keycloak_created_at. Text fields accept YYYY-MM-DD HH:MM:SS in UTC or a Unix timestamp; Date fields are also supported. Joining a system cohort permits assignment without changing the start date.';
$string['fieldtype:date'] = 'Date field';
$string['fieldtype:text'] = 'Text field';
$string['task:processonboarding'] = 'Process onboarding course enrolments';
$string['error:invaliddayoffset'] = 'Day must be 1 or greater.';
$string['error:invalidemaildomain'] = 'Enter an email domain like example.com or @example.com.';
