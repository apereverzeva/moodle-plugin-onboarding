# Onboarding

**Moodle local plugin** · local_onboarding · 0.4.1 (Alpha)

Enrol learners in a sequence of courses based on account age and audience.

Each rule specifies a course, a day offset and a required system cohort. An optional email domain narrows eligibility. Joining late does not reset the clock. Previous assignments remain available.

## Install in a test environment

Use a clean, isolated Moodle instance. Minimum Moodle build from version.php is 2022041900. Copy the repository contents into local/onboarding/ so version.php sits directly inside that directory. Open Site administration → Notifications and finish setup. Use synthetic data only.

## Smoke test

Set up a disposable learner, system cohort and timestamp profile field. Configure two rules for different days and courses with manual enrolment enabled. Run the scheduled task in the test instance. Compare an eligible learner with a non-member and run again to check duplicate handling.

## Scope and limitations

This schedules enrolments. It does not create future calendar entries or automatically reverse previous enrolments when audience membership changes.

## Project

Developed by Anna Pereverzeva. English and Russian language packs are included. This is a sanitised source snapshot, not an official Moodle distribution.
