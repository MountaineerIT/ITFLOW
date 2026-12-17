// Mileage and purchases paid with payroll (functions/mit_reimbursements.php) on ITFlow's timesheets (26.12.9):
//  - our "Mileage and purchases" section on ITFlow's Admin > Settings > Timesheets saves with its form; the rate is ITFlow's own
//    "Paid back a mile" (Log a trip offers "In their own vehicle" only while that is set);
//  - a trip (ITFlow's Log a trip, own vehicle) and a purchase (the ticket's ⋮ menu) share the ticket's "Trips & purchases" box and
//    ITFlow's timesheet box of what they paid for themselves as "Goes to payroll" (our label); approving the timesheet (ITFlow's Approve,
//    our line in timesheetDecide) pays them through payroll; ITFlow then refuses to change the paid trip; reopening puts them back.
// Uses the admin's own timesheet for this period (approved, then reopened) - skipped when it is approved already or on California
// rules (those need the person's signature first).

const { test, expect } = require('@playwright/test');
const { featureOn, smokeName, watch, visit, openModal, fillForm, submit, flash, action } = require('./helpers');

test.describe.configure({ mode: 'serial' });

const made = { clientId: 0, ticketId: 0, tripId: 0, purchase: smokeName('payroll cable') };
const ticketUrl = () => `agent/ticket.php?client_id=${made.clientId}&ticket_id=${made.ticketId}`;
const tsBox = (page) => page.locator('.card').filter({ has: page.locator('.card-header i.fa-receipt') }).filter({ hasText: 'Paid for themselves' }).first();

test('Mileage and purchases on Admin > Settings > Timesheets: saved with ITFlow\'s form, the rate is ITFlow\'s', async ({ page }) => {
    const errors = watch(page);
    test.skip(!featureOn('mitReimbOn'), 'Reimbursements are off');
    await visit(page, 'admin/settings_timesheet.php', errors);
    const section = page.locator('[data-mit-reimb-settings]');
    await expect(section, 'our section on ITFlow\'s page').toHaveCount(1);
    await expect(section.locator('select[name="mit_reimb_payback"]')).toContainText('Expenses > To reimburse');
    await expect(section.locator('a[href*="config_mileage_rate"]'), 'the rate is ITFlow\'s - a link to it').toHaveCount(1);
    const form = page.locator('form:has(button[name=edit_timesheet_settings])');
    await form.locator('select[name="mit_reimb_payback"]').selectOption('payroll');
    const account = form.locator('select[name="mit_reimb_account"]');
    const was = await account.inputValue();
    await account.selectOption({ index: was === '0' ? 1 : 0 });
    await submit(form, 'edit_timesheet_settings');
    expect(await flash(page), 'ITFlow\'s save message names ours').toMatch(/Paid from/);
    await visit(page, 'admin/settings_timesheet.php', errors);
    // Put the account back (an account is needed to approve with payroll)
    await page.locator('form:has(button[name=edit_timesheet_settings]) select[name="mit_reimb_account"]').selectOption(was === '0' ? { index: 1 } : was);
    await submit(page.locator('form:has(button[name=edit_timesheet_settings])'), 'edit_timesheet_settings');
});

// No mileage rate: ITFlow's Log a trip hides "In their own vehicle", and our note in its window says why (mitReimbTripRateNote - one line in
// agent/modals/trip/trip_form.php). Written after the hook proof (Nov 23) found nothing opened the window with the rate missing.
test('no mileage rate: the trip window says why there is no own-vehicle switch', async ({ page }) => {
    test.skip(!featureOn('mitReimbOn'), 'Reimbursements are off');
    const db = require('./mitdb');
    const rate = db.val('SELECT config_mileage_rate FROM settings WHERE company_id = 1');
    db.exec('UPDATE settings SET config_mileage_rate = 0 WHERE company_id = 1');
    try {
        await visit(page, 'agent/trips.php');
        const modal = await openModal(page, 'modals/trip/trip_add.php', 'lg');
        await expect(modal.locator('[data-mit-trip-rate-missing]'), 'the note in Log a trip').toHaveCount(1);
    } finally {
        db.exec(`UPDATE settings SET config_mileage_rate = ${rate === null ? 0 : Number(rate)} WHERE company_id = 1`);
    }
});

test('a trip and a purchase go to payroll: one box, the timesheet, approve pays them, ITFlow keeps its hands off, reopen', async ({ page }) => {
    test.setTimeout(120000);
    const errors = watch(page);
    // The admin's own timesheet must be open and not on California rules
    await visit(page, 'agent/timesheet.php', errors);
    test.skip(await page.locator('button[name=reopen_timesheet]').count() > 0, 'this period is approved already');
    test.skip(await page.locator('[data-timesheet-submit] .fa-file-signature').count() > 0, 'California rules - approving needs a signature');
    test.skip(await page.locator('[data-modal-url*="decision=approve"]').count() === 0, 'approval is off');

    // A ticket for the first client
    await visit(page, 'agent/clients.php', errors);
    const links = await page.locator('a[href*="client_overview.php?client_id="]').evaluateAll((as) => as
        .filter((a) => a.textContent.trim() && !/^Smoke test/.test(a.textContent.trim())).map((a) => a.href));
    test.skip(!links.length, 'no clients');
    made.clientId = Number(new URL(links[0]).searchParams.get('client_id'));
    let modal = await openModal(page, `modals/ticket/ticket_add.php?client_id=${made.clientId}`, 'lg');
    await page.waitForTimeout(500);
    await fillForm(modal, { subject: smokeName('payroll ticket'), details: 'Opened by the smoke tests (29-payroll-payback).', priority: 'Low', contact_id: '0' });
    await submit(modal, 'add_ticket');
    made.ticketId = Number(new URL(page.url()).searchParams.get('ticket_id'));
    expect(made.ticketId).toBeGreaterThan(0);

    // ITFlow's Log a trip: "In their own vehicle" is offered (the rate is set) and on
    modal = await openModal(page, `modals/trip/trip_add.php?ticket_id=${made.ticketId}`, 'lg');
    await expect(modal.locator('[name="own_vehicle"]'), 'own vehicle offered').toBeChecked();
    await fillForm(modal, { source: 'Smoke office', destination: 'Smoke payroll client', miles: '15' });
    await submit(modal, 'add_trip');
    // A purchase from the ⋮ menu
    await visit(page, ticketUrl(), errors);
    modal = await openModal(page, await page.locator('[data-mit-reimb-menu]').getAttribute('data-modal-url'));
    await fillForm(modal, { amount: '12.34', description: made.purchase, vendor: 'Smoke store', ...(await modal.locator('[name="add_part"]').count() ? { add_part: false } : {}) });
    await submit(modal, 'mit_reimb_save');
    await page.waitForTimeout(600);

    // The trip in ITFlow's Trips tab (26.12.12's ticket page), the purchase in our Mileage & purchases box
    await visit(page, ticketUrl(), errors);
    await page.locator('[data-ticket-tab="trips"]').click();
    const trips = page.locator('[data-ticket-pane="trips"]');
    await expect(trips).toContainText('Smoke payroll client');
    made.tripId = Number(/id=(\d+)/.exec(await trips.locator('a[data-modal-url*="trip.php?id="]').first().getAttribute('data-modal-url'))[1]);
    const box = page.locator('[data-mit-reimb-card]');
    await expect(box).toContainText(made.purchase);
    await expect(box.locator('.list-group-item', { hasText: made.purchase }).locator('[data-mit-reimb-state]')).toHaveText('Goes to payroll');

    // ITFlow's timesheet box lists both, waiting for payroll (our label, our footer)
    await visit(page, 'agent/timesheet.php', errors);
    const line = (text) => tsBox(page).locator('.list-group-item', { hasText: text });
    await expect(line(made.purchase)).toContainText('Goes to payroll');
    await expect(tsBox(page).locator('.list-group-item', { has: page.locator('.fa-route') }).filter({ hasText: 'Smoke test payroll' })).toContainText('Goes to payroll');
    await expect(tsBox(page).locator('[data-mit-reimb-footer]')).toContainText('Paid with payroll');

    // Approve: paid through payroll
    await page.locator('[data-modal-url*="decision=approve"]').first().click();
    modal = page.locator('.modal.show').last();
    await modal.locator('form').waitFor();
    await submit(modal, 'decide_timesheet');
    expect(await flash(page), 'approved and paid').toMatch(/paid through payroll/i);
    await visit(page, 'agent/timesheet.php', errors);
    await expect(line(made.purchase)).toContainText('Paid back');
    await expect(tsBox(page).locator('.list-group-item', { has: page.locator('.fa-route') }).filter({ hasText: 'Smoke test payroll' })).toContainText('Paid back');

    // ITFlow won't change the trip payroll paid
    modal = await openModal(page, `modals/trip/trip_edit.php?id=${made.tripId}`, 'lg');
    await submit(modal, 'edit_trip');
    expect(await flash(page), 'ITFlow refuses').toMatch(/paid through payroll/i);

    // Reopen (ITFlow's button): back to waiting for payroll
    await visit(page, 'agent/timesheet.php', errors);
    await Promise.all([page.waitForURL(/timesheet\.php/, { waitUntil: 'load' }), page.waitForNavigation(), page.evaluate(() => {
        const form = document.getElementById('timesheetForm');
        const button = form.querySelector('button[name=reopen_timesheet]');
        const input = Object.assign(document.createElement('input'), { type: 'hidden', name: 'reopen_timesheet', value: button.value });
        form.append(input);
        HTMLFormElement.prototype.submit.call(form);
    })]);
    expect(await flash(page), 'reopened, payroll undone').toMatch(/waiting for payroll again/i);
    await visit(page, 'agent/timesheet.php', errors);
    await expect(line(made.purchase)).toContainText('Goes to payroll');
    await expect(tsBox(page).locator('.list-group-item', { has: page.locator('.fa-route') }).filter({ hasText: 'Smoke test payroll' })).toContainText('Goes to payroll');
});

test.afterAll(async ({ browser }) => {
    const context = await browser.newContext({ storageState: require('path').join(__dirname, '.auth', 'admin.json') });
    const page = await context.newPage();
    if (made.ticketId) {
        await page.goto(ticketUrl());
        for (const url of await page.locator('[data-modal-url*="mit_reimburse/reimburse.php?id="]').evaluateAll((els) => els.map((e) => e.dataset.modalUrl))) {
            await action(page, `mit_reimb_delete=${new URL(url, page.url()).searchParams.get('id')}`, ticketUrl());
        }
        if (made.tripId) {
            await action(page, `delete_trip=${made.tripId}`, ticketUrl());
        }
        await action(page, `delete_ticket=${made.ticketId}`, ticketUrl());
    }
    await context.close();
});
