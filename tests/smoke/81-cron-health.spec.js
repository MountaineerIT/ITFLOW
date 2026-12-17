// Cron health (functions/mit_cron_health.php): a job that failed shows our warning next to the bell for admins (includes/mit_cron_nav.php
// in ITFlow's top bar). The alert emails and their card on Maintenance > Cron are ITFlow's own since 26.12. One job is marked Failed for
// the test and put back as it was. Since 26.12.x ITFlow leaves out jobs not in use, jobs that never ran and an interval job's first failures
// (cron_job_failing_since), so the job is one in use, marked as run and failed with no failing start (counted at once).

const { test, expect } = require('@playwright/test');
const { watch, visit, expectClean } = require('./helpers');
const db = require('./mitdb');

const made = { job: null };

test.afterAll(() => {
    if (made.job) {
        db.exec(`UPDATE cron_jobs SET cron_job_last_status = ${made.job.cron_job_last_status === null ? 'NULL' : db.q(made.job.cron_job_last_status)},
            cron_job_last_error = ${made.job.cron_job_last_error === null ? 'NULL' : db.q(made.job.cron_job_last_error)},
            cron_job_last_error_at = ${made.job.cron_job_last_error_at === null ? 'NULL' : db.q(made.job.cron_job_last_error_at)},
            cron_job_last_run_at = ${made.job.cron_job_last_run_at === null ? 'NULL' : db.q(made.job.cron_job_last_run_at)},
            cron_job_failing_since = ${made.job.cron_job_failing_since === null ? 'NULL' : db.q(made.job.cron_job_failing_since)}
            WHERE cron_job_id = ${made.job.cron_job_id}`);
    }
});

test('a failed cron job: the warning beside the bell', async ({ page }) => {
    const errors = watch(page);
    const inUse = JSON.parse(db.php('echo json_encode(array_keys(cronHealthJobs()));').trim() || '[]');
    test.skip(!inUse.length, 'no cron jobs in use here');
    made.job = db.one(`SELECT cron_job_id, cron_job_last_status, cron_job_last_error, cron_job_last_error_at, cron_job_last_run_at, cron_job_failing_since FROM cron_jobs
        WHERE cron_job_name = ${db.q(inUse[0])}`);
    db.exec(`UPDATE cron_jobs SET cron_job_last_status = 'Failed', cron_job_last_error = 'Smoke test failure', cron_job_last_error_at = NOW(), cron_job_last_run_at = NOW(),
        cron_job_failing_since = NULL WHERE cron_job_id = ${made.job.cron_job_id}`);
    await visit(page, 'agent/dashboard.php', errors);
    const warning = page.locator('#mitCronHealth');
    await expect(warning, 'the warning beside the bell').toHaveCount(1);
    await expect(warning.locator('.dropdown-menu')).toContainText('Smoke test failure');

    await expectClean(page, errors);
});
