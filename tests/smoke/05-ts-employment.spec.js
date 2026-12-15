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
