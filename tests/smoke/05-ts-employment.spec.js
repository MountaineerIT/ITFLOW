// Employment on a user's account (26.12.10.4 - after 26.12.9 the pay type was only in Admin > Timesheets > People): Admin > Users > Edit has
// Employment and "Keeps a timesheet" (functions/mit_ts_employment.php), saving them writes ITFlow's timesheet_people, and a tech who keeps a
// timesheet has it in their menu and can open it. Puts the tech back as they were.
const path = require('path');
const { test, expect } = require('@playwright/test');
const { watch, expectClean, visit, openModal, fillForm, submit, flash } = require('./helpers');
const db = require('./mitdb');

test('Admin > Users sets a tech\'s employment, and the tech keeps their timesheet', async ({ page, browser }, testInfo) => {
    const errors = watch(page);
    test.skip(!db.val("SHOW TABLES LIKE 'timesheet_people'"), 'ITFlow\'s timesheets not here');
    const user = Number(db.val("SELECT user_id FROM users WHERE user_email = 'tech@test.test'"));
    const before = db.one(`SELECT timesheet_person_pay_type AS pay, timesheet_person_keeps AS keeps FROM timesheet_people WHERE timesheet_person_user_id = ${user}`);
    try {
        await visit(page, 'admin/users.php', errors);
        const modal = await openModal(page, `modals/user/user_edit.php?id=${user}`, 'lg');
        const field = modal.locator('[data-mit-ts-employment]');
        await expect(field, 'Employment is on the user\'s account').toHaveCount(1);
        await expect(field.locator('select[name="mit_pay_type"] option')).toHaveText([/Hourly/, /Salaried/, /Contractor/]);
        await fillForm(modal, { mit_pay_type: 'salary' });
        await submit(modal, 'edit_user');
        expect(await flash(page)).not.toMatch(/error|could not/i);
        expect(db.val(`SELECT timesheet_person_pay_type FROM timesheet_people WHERE timesheet_person_user_id = ${user}`), 'saved on ITFlow\'s timesheet row').toBe('salary');
        expect(db.val(`SELECT log_description FROM logs WHERE log_type = 'User' AND log_action = 'Edit' AND log_entity_id = ${user} ORDER BY log_id DESC LIMIT 1`)).toContain('employment Salaried');

        // The tech sees their timesheet
        const use = testInfo.project.use;
        const tech = await browser.newContext({ storageState: path.join(__dirname, '.auth', 'tech.json'), baseURL: use.baseURL, ignoreHTTPSErrors: use.ignoreHTTPSErrors });
        const tpage = await tech.newPage();
        const terrors = watch(tpage);
        await visit(tpage, 'agent/dashboard.php', terrors);
        const link = tpage.locator('.app-sidebar [data-mit-nav-time] ~ li a[href*="timesheet"]').first();
        await expect(link, 'Timesheets in the tech\'s menu').toBeVisible();
        await link.click();
        await expect(tpage.locator('body')).toContainText(/My Timesheet/);
        await expect(tpage.locator('body')).not.toContainText(/You don't keep a timesheet/);
        await expectClean(tpage, terrors);
        await tech.close();
        await expectClean(page, errors);
    } finally {
        if (before) {
            db.exec(`UPDATE timesheet_people SET timesheet_person_pay_type = ${db.q(before.pay)}, timesheet_person_keeps = ${Number(before.keeps)} WHERE timesheet_person_user_id = ${user}`);
        } else {
            db.exec(`DELETE FROM timesheet_people WHERE timesheet_person_user_id = ${user}`);
        }
    }
});

test('California rules: the People window starts at the pay period, and earlier days have Work times', async ({ page, browser }, testInfo) => {
    const errors = watch(page);
    test.skip(!db.val("SHOW TABLES LIKE 'timesheet_people'"), 'ITFlow\'s timesheets not here');
    const user = Number(db.val("SELECT user_id FROM users WHERE user_email = 'tech@test.test'"));
    const before = db.one(`SELECT timesheet_person_pay_type AS pay, timesheet_person_california_from AS ca FROM timesheet_people WHERE timesheet_person_user_id = ${user}`);
    const periodStart = db.php(`echo timesheetPeriodFor(timesheetToday(${user}))['start'];`).trim();
    try {
        db.exec(`UPDATE timesheet_people SET timesheet_person_pay_type = 'hourly', timesheet_person_california_from = NULL WHERE timesheet_person_user_id = ${user}`);
        await visit(page, 'admin/timesheet_people.php', errors);
        const modal = await openModal(page, `modals/timesheet/timesheet_person_edit.php?id=${user}`);
        await expect(modal.locator('input[name="timesheet_person_california_from"]'), 'switching the rules on starts them at the pay period, not today').toHaveValue(periodStart);

        // On the rules from the period's start: a day before today has Work times, as today does
        db.exec(`UPDATE timesheet_people SET timesheet_person_california_from = ${db.q(periodStart)} WHERE timesheet_person_user_id = ${user}`);
        const use = testInfo.project.use;
        const tech = await browser.newContext({ storageState: path.join(__dirname, '.auth', 'tech.json'), baseURL: use.baseURL, ignoreHTTPSErrors: use.ignoreHTTPSErrors });
        const tpage = await tech.newPage();
        const terrors = watch(tpage);
        await visit(tpage, 'agent/timesheet.php', terrors);
        const days = tpage.locator('.itflow-timesheet-day');
        await expect(days.first()).toBeVisible();
        const dates = await days.evaluateAll((els) => els.map((el) => el.dataset.date));
        const today = db.php(`echo timesheetToday(${user});`).trim();
        const earlier = dates.filter((d) => d < today && d >= periodStart).pop();
        for (const d of [today, earlier].filter(Boolean)) {
            await tpage.locator(`.itflow-timesheet-day[data-date="${d}"]`).click();
            const panel = tpage.locator('#timesheetDay');
            await expect(panel.locator('#timesheetDayTitle')).toContainText(new Date(d + 'T12:00:00').toLocaleDateString('en-US', { month: 'short', day: 'numeric' }));
            await expect(panel, `${d} has Work times`).toContainText(/Work times/i);
            await panel.locator('.btn-close').click();
            await expect(panel).toBeHidden();
        }
        await expectClean(tpage, terrors);
        await tech.close();
        await expectClean(page, errors);
    } finally {
        if (before) {
            db.exec(`UPDATE timesheet_people SET timesheet_person_pay_type = ${db.q(before.pay)}, timesheet_person_california_from = ${before.ca ? db.q(before.ca) : 'NULL'} WHERE timesheet_person_user_id = ${user}`);
        }
    }
});

test('a timesheet says when this computer is on another time zone, and Admin > Users sets a person\'s zone', async ({ page, browser }, testInfo) => {
    const errors = watch(page);
    test.skip(!db.val("SHOW COLUMNS FROM user_settings LIKE 'user_config_timezone'"), 'ITFlow\'s own time zones not here');
    const user = Number(db.val("SELECT user_id FROM users WHERE user_email = 'tech@test.test'"));
    const zoneBefore = db.val(`SELECT user_config_timezone FROM user_settings WHERE user_id = ${user}`);
    // Our zone history (mit_ts_zone_changes) records the save below: taken off again with it, or the tech's timesheet stays on Tokyo
    const lastChange = db.val("SHOW TABLES LIKE 'mit_ts_zone_changes'") ? Number(db.val('SELECT COALESCE(MAX(change_id), 0) FROM mit_ts_zone_changes')) : null;
    const use = testInfo.project.use;
    try {
        db.exec(`UPDATE user_settings SET user_config_timezone = NULL WHERE user_id = ${user}`);
        // A computer in Tokyo, the account on the company's zone: the notice
        for (const [zone, shown] of [['Asia/Tokyo', true], ['America/Los_Angeles', false]]) {
            const ctx = await browser.newContext({ storageState: path.join(__dirname, '.auth', 'tech.json'), baseURL: use.baseURL, ignoreHTTPSErrors: use.ignoreHTTPSErrors, timezoneId: zone });
            const tpage = await ctx.newPage();
            await visit(tpage, 'agent/timesheet.php', watch(tpage));
            const notice = tpage.locator('[data-mit-ts-zone-check]');
            if (shown) {
                await expect(notice, 'a computer on Tokyo time is told').toBeVisible();
                await expect(notice).toContainText('Asia/Tokyo'.replace('_', ' '));
            } else {
                await expect(notice, 'a computer on the company\'s time is not').toBeHidden();
            }
            await ctx.close();
        }
        // Admin > Users > Edit has the zone; saving it sets theirs
        await visit(page, 'admin/users.php', errors);
        const modal = await openModal(page, `modals/user/user_edit.php?id=${user}`, 'lg');
        await expect(modal.locator('select[name="timezone"]'), 'the user\'s time zone is on Admin > Users > Edit').toHaveCount(1);
        await fillForm(modal, { timezone: 'Asia/Tokyo' });
        await submit(modal, 'edit_user');
        expect(db.val(`SELECT user_config_timezone FROM user_settings WHERE user_id = ${user}`)).toBe('Asia/Tokyo');
        expect(db.val(`SELECT log_description FROM logs WHERE log_type = 'User' AND log_action = 'Edit' AND log_entity_id = ${user} ORDER BY log_id DESC LIMIT 1`)).toContain('time zone Asia/Tokyo');
        await expectClean(page, errors);
    } finally {
        db.exec(`UPDATE user_settings SET user_config_timezone = ${zoneBefore ? db.q(zoneBefore) : 'NULL'} WHERE user_id = ${user}`);
        if (lastChange !== null) {
            db.exec(`DELETE FROM mit_ts_zone_changes WHERE user_id = ${user} AND change_id > ${lastChange}`);
        }
    }
});
