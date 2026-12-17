// A Technician (ITFLOW_TECH_EMAIL) can work tickets but not reach Admin or
// the admin-only parts of our features (our Mileage and purchases section of Admin > Settings > Timesheets, sent with their own token, changes nothing). Skipped when no technician login is given.

const fs = require('fs');
const path = require('path');
const { test, expect } = require('@playwright/test');
const { visit, csrf } = require('./helpers');

const techState = path.join(__dirname, '.auth', 'tech.json');
test.skip(!fs.existsSync(techState), 'no ITFLOW_TECH_EMAIL / ITFLOW_TECH_PASSWORD given');
test.use({ storageState: techState });

test('a technician can work tickets', async ({ page }) => {
    await visit(page, 'agent/tickets.php');
    await visit(page, 'agent/calendar.php');
    await visit(page, 'agent/timesheet.php');
});

test('a technician cannot open Admin', async ({ page }) => {
    for (const url of ['admin/users.php', 'admin/settings_mail.php', 'admin/settings_timesheet.php', 'admin/backup.php']) {
        await page.goto(url);
        const inAdmin = /\/admin\//.test(page.url()) && await page.locator('.app-sidebar a[href*="/admin/users.php"]').count() > 0;
        expect(inAdmin, `${url} opened for a technician`).toBe(false);
    }
});

test('a technician cannot save admin settings', async ({ page, browser }) => {
    // ITFlow's Admin > Settings > Timesheets form with our Mileage and purchases section, complete and valid, sent with the technician's own token
    const use = test.info().project.use;
    const admin = await browser.newContext({ storageState: path.join(__dirname, '.auth', 'admin.json'), baseURL: use.baseURL, ignoreHTTPSErrors: use.ignoreHTTPSErrors });
    const adminPage = await admin.newPage();
    const form = () => adminPage.locator('form:has(button[name=edit_timesheet_settings])');
    const readForm = async () => {
        await adminPage.goto('admin/settings_timesheet.php');
        return form().evaluate((f) => Object.fromEntries(new FormData(f)));
    };
    const before = await readForm();
    test.skip(before.mit_reimb_payback === undefined, 'no Mileage and purchases section (reimbursements not set up)');
    const changed = before.mit_reimb_payback === 'payroll' ? 'itflow' : 'payroll';

    await visit(page, 'agent/tickets.php');
    const fields = { ...before, csrf_token: await csrf(page), edit_timesheet_settings: '1', mit_reimb_payback: changed };
    await page.evaluate(async (fields) => {
        await fetch('/admin/post.php', { method: 'POST', body: new URLSearchParams(fields), credentials: 'same-origin' });
    }, fields);
    const after = await readForm();
    if (after.mit_reimb_payback !== before.mit_reimb_payback) {
        // It got through - put it back before failing
        await form().locator('select[name=mit_reimb_payback]').selectOption(before.mit_reimb_payback);
        await Promise.all([adminPage.waitForNavigation(), form().locator('button[name=edit_timesheet_settings]').click()]);
    }
    await admin.close();
    expect(after.mit_reimb_payback, 'a technician changed a timesheet setting').toBe(before.mit_reimb_payback);
});

test('ticket parts for everyone; purchasing only with its permission', async ({ page }) => {
    await visit(page, 'agent/dashboard.php');
    const hasProcurement = await page.locator('.app-sidebar a[href="/agent/to_order.php"]').count() > 0;
    // An open ticket (a closed one with no parts has no Parts box for anyone)
    await visit(page, 'agent/tickets.php?show=open');
    const ticket = page.locator('a[href*="ticket.php?"][href*="ticket_id="]').first();
    test.skip(await ticket.count() === 0, 'no open tickets');
    await visit(page, await ticket.evaluate((a) => a.href));
    await page.waitForTimeout(500);
    // Parts are ITFlow's since 26.12.12 - "Add a Part" in the ticket's menu for anyone working it (a client's ticket)
    expect(await page.locator('[data-modal-url*="modals/ticket/ticket_part.php?ticket_id="]').count(), 'Add a Part on the ticket').toBeGreaterThan(0);
    // Procurement's own pages: open with the permission, refused without it
    const text = await page.evaluate(async () => (await fetch('/agent/to_order.php')).text());
    expect(/To Order<\/h3>/i.test(text), 'Purchasing > To Order page').toBe(hasProcurement);
});

test('changing your password ends your other sign-ins', async ({ browser }, testInfo) => {
    const use = testInfo.project.use;
    const signIn = async () => {
        const context = await browser.newContext({ storageState: { cookies: [], origins: [] }, baseURL: use.baseURL, ignoreHTTPSErrors: use.ignoreHTTPSErrors });
        const page = await context.newPage();
        await page.goto('login.php');
        await page.fill('input[name=email]', process.env.ITFLOW_TECH_EMAIL);
        await page.fill('input[name=password]', process.env.ITFLOW_TECH_PASSWORD);
        await Promise.all([page.waitForNavigation(), page.click('button[name=login]')]);
        return [context, page];
    };
    const [one, page] = await signIn();
    const [two, otherPage] = await signIn();
    try {
        await otherPage.goto('agent/tickets.php');
        expect(otherPage.url()).toContain('/agent/tickets.php');

        // One sign-in sets the same password again - a new hash, so every other sign-in must end
        await visit(page, 'agent/user/user_security.php');
        const form = page.locator('form:has([name=edit_your_user_password])');
        await form.locator('input[name=current_password]').fill(process.env.ITFLOW_TECH_PASSWORD);
        await form.locator('input[name=new_password]').fill(process.env.ITFLOW_TECH_PASSWORD);
        await form.locator('input[name=confirm_password]').fill(process.env.ITFLOW_TECH_PASSWORD);
        await Promise.all([page.waitForNavigation(), form.locator('button[name=edit_your_user_password]').click()]);

        await otherPage.goto('agent/tickets.php');
        expect(otherPage.url()).toContain('login.php');
    } finally {
        await one.close();
        await two.close();
        // The saved technician sign-in ended too: sign in again for the tests after this one
        const [again, againPage] = await signIn();
        await againPage.context().storageState({ path: techState });
        await again.close();
    }
});
