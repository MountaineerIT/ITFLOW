// The ticket page's Read tick (functions/mit_ticket_layout.php + agent/js/mit_ticket_read.js) on ITFlow 26.12.12's thread page, checked as a
// person uses it and in what is stored: ticking Read in the request's header folds the request away, kept for that agent on that ticket
// (mit_user_preferences ticket.read) after a reload; an edited request opens again; unticking opens it. (Customize layout, which moved ITFlow's
// old boxes, was retired in 26.12.12.1 with ITFlow's rebuilt page.)
// A client and two tickets of its own; the agent's Read list put back at the end.

const { test, expect } = require('@playwright/test');
const { smokeName, watch, visit, expectClean } = require('./helpers');
const db = require('./db');

test.describe.configure({ mode: 'serial' });

const made = { clientId: 0, tickets: [], refs: [], read: null };
const ticketPage = (i = 0) => `agent/ticket.php?client_id=${made.clientId}&ticket_id=${made.tickets[i]}`;
const readPref = () => db.value("SELECT value FROM mit_user_preferences WHERE user_id = 1 AND preference = 'ticket.read'");

test('read tick: setup', async () => {
    const name = smokeName('t1 layout client');
    db.run(`INSERT INTO clients SET client_name = ${db.q(name)}, client_currency_code = 'USD'`);
    made.clientId = Number(db.value(`SELECT client_id FROM clients WHERE client_name = ${db.q(name)}`));
    for (const n of [1, 2]) {
        const number = Number(db.value('SELECT config_ticket_next_number FROM settings WHERE company_id = 1'));
        db.run(`UPDATE settings SET config_ticket_next_number = config_ticket_next_number + 1 WHERE company_id = 1`);
        db.run(`INSERT INTO tickets SET ticket_prefix = 'TCK-', ticket_number = ${number}, ticket_source = 'Agent', ticket_subject = ${db.q(`${smokeName('t1 layout ticket')} ${n}`)},
            ticket_details = '<p>Read test request ${n}</p>', ticket_priority = 'Low', ticket_status = 1, ticket_created_by = 1, ticket_assigned_to = 1, ticket_url_key = 'x${Date.now()}${n}', ticket_client_id = ${made.clientId}`);
        made.tickets.push(Number(db.value(`SELECT MAX(ticket_id) FROM tickets WHERE ticket_client_id = ${made.clientId}`)));
        made.refs.push(`TCK-${number}`);
    }
    made.read = readPref();
});

test('read tick: folds the request away, kept after a reload, opens again when the request is edited', async ({ page }) => {
    const errors = watch(page);
    await visit(page, ticketPage(0), errors);
    const request = page.locator('.ticket-msg-request');
    const tick = request.locator('[data-mit-ticket-read] input');
    await expect(tick, 'the Read tick in the request\'s header').toHaveCount(1);
    await expect(request.locator('.ticket-msg-body')).toBeVisible();
    await expect(request.locator('.ticket-msg-body')).toContainText('Read test request 1');
    const saved = page.waitForResponse((r) => r.url().includes('/agent/ajax.php') && r.request().method() === 'POST');
    await tick.check();
    expect((await saved).status(), 'saved').toBe(200);
    await expect(request.locator('.ticket-msg-body'), 'folded away').toBeHidden();
    expect(JSON.parse(readPref() || '{}')[`t${made.tickets[0]}`], 'kept for this agent and ticket').toBeTruthy();

    await visit(page, ticketPage(0), errors);
    await expect(page.locator('.ticket-msg-request [data-mit-ticket-read] input'), 'still ticked').toBeChecked();
    await expect(page.locator('.ticket-msg-request .ticket-msg-body'), 'still folded').toBeHidden();
    await visit(page, ticketPage(1), errors);
    await expect(page.locator('.ticket-msg-request .ticket-msg-body'), 'another ticket is not').toBeVisible();

    // The request edited: shown again, unread
    db.run(`UPDATE tickets SET ticket_details = '<p>Read test request 1 - changed</p>' WHERE ticket_id = ${made.tickets[0]}`);
    await visit(page, ticketPage(0), errors);
    await expect(page.locator('.ticket-msg-request .ticket-msg-body'), 'an edited request opens again').toBeVisible();
    await expect(page.locator('.ticket-msg-request [data-mit-ticket-read] input')).not.toBeChecked();

    // Ticked and unticked: open, and forgotten
    await page.locator('.ticket-msg-request [data-mit-ticket-read] input').check();
    await expect(page.locator('.ticket-msg-request .ticket-msg-body')).toBeHidden();
    const unsaved = page.waitForResponse((r) => r.url().includes('/agent/ajax.php') && r.request().method() === 'POST');
    await page.locator('.ticket-msg-request [data-mit-ticket-read] input').uncheck();
    await unsaved;
    await expect(page.locator('.ticket-msg-request .ticket-msg-body')).toBeVisible();
    expect(JSON.parse(readPref() || '{}')[`t${made.tickets[0]}`], 'unread - forgotten').toBeFalsy();
    await expectClean(page, errors);
});

// ITFlow 26.12.12 sends the ticket page's forms without reloading (agent/js/ticket_live.js) and draws the request again: the Read
// tick must come back with it, still folding the request, and the reply box opens again on Public note for the next reply.
test('read tick: kept when the live page draws the request again after a note, reply box open again', async ({ page }) => {
    const { sent, fillForm } = require('./helpers');
    const errors = watch(page);
    await visit(page, ticketPage(1), errors);
    const tick = page.locator('.ticket-msg-request [data-mit-ticket-read] input');
    await expect(page.locator('#public_reply_type_opt1'), 'opens on Public note').toBeChecked();
    const saved = page.waitForResponse((r) => r.url().includes('/agent/ajax.php') && r.request().method() === 'POST');
    await tick.check();
    await saved;
    await page.click('label[for=public_reply_type_opt0]');
    await page.locator('#replyComposer.show').waitFor(); // ITFlow refuses a send while the box is still opening
    const form = page.locator('form:has(#replyComposer)');
    await fillForm(form, { ticket_reply: 'Read tick live note' });
    const wait = await sent(page);
    await Promise.all([wait.done, form.evaluate((f) => {
        window.tinymce && window.tinymce.triggerSave();
        f.dataset.noTimeOk = '1'; // no "No time on this reply" question
        f.requestSubmit(f.querySelector('#ticket_add_reply'));
    })]);
    await expect(page.locator('.ticket-work'), 'the note is on the page').toContainText('Read tick live note');
    await expect(page.locator('.ticket-msg-request [data-mit-ticket-read]'), 'the Read tick drawn again, once').toHaveCount(1);
    await expect(tick, 'still ticked').toBeChecked();
    await expect(page.locator('.ticket-msg-request .ticket-msg-body'), 'still folded').toBeHidden();
    await expect(page.locator('#public_reply_type_opt1'), 'the reply box open again on Public note').toBeChecked();
    await expect(page.locator('#replyComposer.show')).toHaveCount(1);
    await expectClean(page, errors);
});

test.afterAll(async () => {
    db.run("DELETE FROM mit_user_preferences WHERE preference = 'ticket.read' AND user_id = 1");
    if (made.read !== null) {
        db.run(`INSERT INTO mit_user_preferences SET user_id = 1, preference = 'ticket.read', value = ${db.q(made.read)}`);
    }
    const ids = made.tickets.join(',') || '0';
    db.run(`DELETE FROM ticket_replies WHERE ticket_reply_ticket_id IN (${ids})`);
    db.run(`DELETE FROM ticket_history WHERE ticket_history_ticket_id IN (${ids})`);
    db.run(`DELETE FROM mit_ticket_boards WHERE ticket_id IN (${ids})`);
    db.run(`DELETE FROM tickets WHERE ticket_id IN (${ids})`);
    if (made.clientId) {
        db.run(`DELETE FROM clients WHERE client_id = ${made.clientId}`);
    }
});

// ITFlow 26.12.8's Internal tickets (no client): the reply box opens on Internal note - there is no client to see a public one; a
// client's ticket still opens on Public note (agent/js/mit_ticket_read.js, `internal` from mitTicketLayoutHtml)
test('layout: an Internal ticket\'s reply box opens on Internal note', async ({ page }) => {
    const { sql, one, makeTicket, deleteTickets } = require('./t2db');
    const internal = makeTicket({ subject: `ZZ internal reply ${Date.now() % 100000}`, client: 0 });
    sql(`UPDATE tickets SET ticket_internal = 1 WHERE ticket_id = ${internal}`);
    const client = makeTicket({ subject: `ZZ client reply ${Date.now() % 100000}`, client: Number(one('SELECT client_id FROM clients WHERE client_archived_at IS NULL ORDER BY client_id LIMIT 1')) });
    try {
        await visit(page, `agent/ticket.php?ticket_id=${internal}`);
        await expect(page.locator('#public_reply_type_opt0')).toBeChecked();
        await expect(page.locator('#replyAudience [data-audience="0"]')).toBeVisible();
        await visit(page, `agent/ticket.php?ticket_id=${client}`);
        await expect(page.locator('#public_reply_type_opt1')).toBeChecked();
    } finally {
        deleteTickets([internal, client]);
    }
});
