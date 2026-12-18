// Times on ticket notes are ITFlow's own since 26.12 (the reply box's When it was worked - ticket_replies.ticket_reply_work_start /
// _end), and so are the timesheets that count them (26.12.9). Ours: js/mit_time_inputs.js fills ITFlow's time fields. Makes its own
// client and ticket (deleted again, with their notes, even when a step fails).

const { test, expect } = require('@playwright/test');
const { smokeName, watch, visit, openModal, fillForm, submit, sent, flash, action, expectClean, clearTime } = require('./helpers');

test.describe.configure({ mode: 'serial' });

const made = { clientName: smokeName('client'), clientId: 0, ticketId: 0 };
const yesterday = (() => {
    const d = new Date(Date.now() - 86400000);
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
})();

// A public note (counted on timesheets whatever the internal-notes setting) with these times
async function note(page, text, start, end) {
    await page.click('label[for=public_reply_type_opt1]');
    await page.locator('#replyComposer.show').waitFor();
    await page.evaluate((text) => window.tinymce.get(document.querySelector('#replyComposer textarea').id).setContent(text), text);
    // ITFlow 26.12.12: the date / start / end show once "When it was worked" is clicked
    if (!(await page.locator('#work_date').isVisible())) {
        await page.click('[data-work-when]');
    }
    await page.fill('#work_date', yesterday);
    await page.fill('#work_start', start);
    await page.fill('#work_end', end);
    const wait = await sent(page); // sent without a reload (agent/js/ticket_live.js)
    await Promise.all([wait.done, page.click('#ticket_add_reply')]);
    await expectClean(page);
}

test('note times: a client, a ticket and a timed note', async ({ page }) => {
    const errors = watch(page);
    await visit(page, 'agent/clients.php');
    let modal = await openModal(page, 'modals/client/client_add.php', 'lg');
    await fillForm(modal, { name: made.clientName, contact: 'Smoke Contact' });
    await submit(modal, 'add_client');
    await visit(page, `agent/clients.php?q=${encodeURIComponent(made.clientName)}`);
    made.clientId = Number(new URL(await page.locator('a[href*="client_id="]', { hasText: made.clientName }).first().getAttribute('href'), page.url()).searchParams.get('client_id'));
    modal = await openModal(page, `modals/ticket/ticket_add.php?client_id=${made.clientId}`, 'lg');
    await fillForm(modal, { subject: smokeName('ticket'), details: 'Opened by the smoke tests.', priority: 'Low' });
    await submit(modal, 'add_ticket');
    made.ticketId = Number(new URL(page.url()).searchParams.get('ticket_id'));
    expect(made.ticketId, `ticket page after saving (${await flash(page)})`).toBeGreaterThan(0);
    const ticketPage = `agent/ticket.php?client_id=${made.clientId}&ticket_id=${made.ticketId}`;

    await visit(page, ticketPage, errors);
    await note(page, 'Smoke test timed note', '09:00', '09:45');
    await expectClean(page, errors);
});

// Ours (functions/mit_ts_entries.php): a note's times fixed from the timesheet day panel, and "After the one before"
test('note times: changed from the timesheet day panel', async ({ page }) => {
    const errors = watch(page);
    test.skip(!made.ticketId, 'no ticket from the step before');
    await visit(page, `agent/ticket.php?client_id=${made.clientId}&ticket_id=${made.ticketId}`, errors);
    await note(page, 'Smoke test second timed note', '13:00', '13:20');
    await visit(page, `agent/timesheet.php?start=${yesterday}`, errors);
    await page.locator(`.itflow-timesheet-day[data-date="${yesterday}"]`).click();
    const first = page.locator('[data-mit-entry-edit][data-start="09:00"]');
    await expect(first).toBeVisible();
    await first.click();
    const form = page.locator('[data-mit-entry-form]');
    await form.locator('[data-mit-entry-from]').fill('10:00');
    await form.locator('[data-mit-entry-to]').fill('10:30');
    await form.locator('[data-mit-entry-save]').click();
    await expect(page.locator('[data-mit-when][data-start="10:00"][data-end="10:30"]')).toBeVisible();
    // The second note goes straight after it, keeping its 20 minutes
    await page.locator('[data-mit-entry-edit][data-start="13:00"]').click();
    await form.locator('[data-mit-entry-after]').click();
    await expect(form.locator('[data-mit-entry-from]')).toHaveValue('10:30');
    await expect(form.locator('[data-mit-entry-to]')).toHaveValue('10:50');
    await form.locator('[data-mit-entry-save]').click();
    await expect(page.locator('[data-mit-when][data-start="10:30"][data-end="10:50"]')).toBeVisible();
    // The ticket shows the new times
    await visit(page, `agent/ticket.php?client_id=${made.clientId}&ticket_id=${made.ticketId}`, errors);
    await expect(page.locator('body')).toContainText('10:30');
    await expectClean(page, errors);
});

// js/mit_time_inputs.js, on every agent / admin page
test('time fields: the clock icon puts in now, typing the hour and minutes fills AM / PM from now, a click alone fills nothing', async ({ page }) => {
    test.skip(!made.ticketId, 'no ticket');
    await page.clock.setFixedTime(new Date('2026-10-21T21:36:00'));
    const errors = watch(page);
    await visit(page, `agent/ticket.php?client_id=${made.clientId}&ticket_id=${made.ticketId}`, errors);
    await page.click('label[for=public_reply_type_opt1]');
    await page.locator('#replyComposer.show').waitFor();
    await page.click('[data-work-when]'); // ITFlow 26.12.12: shows the date / start / end
    const start = page.locator('#work_start');
    const end = page.locator('#work_end');
    await clearTime(start);
    await start.scrollIntoViewIfNeeded();
    const box = await start.boundingBox();
    await page.mouse.click(box.x + box.width - 14, box.y + box.height / 2);
    await expect(start, 'the clock icon: now').toHaveValue('21:36');
    await clearTime(end);
    await end.click({ position: { x: 12, y: box.height / 2 } });
    await expect(end, 'clicked into: nothing filled').toHaveValue('');
    await page.keyboard.type('915');
    await expect(end, '9:15 typed in the evening is 9:15 PM').toHaveValue('21:15');
    await expectClean(page, errors);
});

test.afterAll(async ({ browser }) => {
    const use = test.info().project.use;
    const context = await browser.newContext({ storageState: use.storageState, baseURL: use.baseURL, ignoreHTTPSErrors: use.ignoreHTTPSErrors });
    const page = await context.newPage();
    if (made.ticketId) {
        await action(page, `delete_ticket=${made.ticketId}`, `agent/ticket.php?client_id=${made.clientId}&ticket_id=${made.ticketId}`);
    }
    if (made.clientId) {
        await action(page, `delete_client=${made.clientId}`, `agent/client_overview.php?client_id=${made.clientId}`);
    }
    await context.close();
});
