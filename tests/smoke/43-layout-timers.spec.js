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

// ITFlow's Linked box shows only its filled tabs (agent/js/mit_ticket_linked.js, the user's choice 26.12.12.1 - eight labelled tabs
// crowded the side column): nothing linked = only the + and a line; a linked document = just Documents, open; a kind picked from the +
// opens its tab after the live redraw.
test('linked box: only the tabs with something in them', async ({ page }) => {
    const errors = watch(page);
    await visit(page, ticketPage(1), errors);
    const card = page.locator('#ticketLinked');
    await expect(card.locator('.ticket-linked-plus'), 'the + is there').toBeVisible();
    await expect(card.locator('.ticket-linked-tabs > [data-linked-tab]:visible'), 'no empty tabs').toHaveCount(0);
    await expect(card.locator('[data-mit-linked-none]'), 'a line pointing at the +').toBeVisible();
    await expect(card.locator('[data-linked-pane]:visible'), 'no empty pane').toHaveCount(0);
    expect(await card.locator('.ticket-linked-tabs > [data-linked-tab]').count(), 'ITFlow still drew every kind (hidden)').toBeGreaterThan(2);

    db.run(`INSERT INTO documents SET document_name = ${db.q(smokeName('linked doc'))}, document_content = '<p>x</p>', document_content_raw = 'x', document_client_id = ${made.clientId}, document_created_by = 1`);
    made.documentId = Number(db.value(`SELECT MAX(document_id) FROM documents WHERE document_client_id = ${made.clientId}`));
    db.run(`INSERT INTO ticket_documents SET ticket_id = ${made.tickets[1]}, document_id = ${made.documentId}`);
    await visit(page, ticketPage(1), errors);
    const shown = card.locator('.ticket-linked-tabs > [data-linked-tab]:visible');
    await expect(shown, 'one tab').toHaveCount(1);
    await expect(shown.first()).toHaveAttribute('data-linked-tab', 'document');
    await expect(shown.first()).toHaveClass(/active/);
    await expect(card.locator('[data-linked-pane="document"]'), 'its list shows').toBeVisible();
    await expect(card.locator('[data-mit-linked-none]')).toHaveCount(0);
    const box = await shown.first().boundingBox();
    expect(box.width, 'the tab takes its own width, not the whole strip').toBeLessThan(140);
    await expectClean(page, errors);
});

// The client header on a client's pages (ITFlow's agent/includes/inc_client_top_head.php) shows each of the client's tags once and
// no + - a line left over from the 26.12.10 merge drew them a second time, with the +.
test('client header: each tag once', async ({ page }) => {
    const errors = watch(page);
    const name = smokeName('t1 header tag');
    db.run(`INSERT INTO tags SET tag_name = ${db.q(name)}, tag_type = 1, tag_color = '#0d6efd', tag_icon = 'phone'`);
    made.tagId = Number(db.value(`SELECT tag_id FROM tags WHERE tag_name = ${db.q(name)}`));
    db.run(`INSERT INTO client_tags SET client_id = ${made.clientId}, tag_id = ${made.tagId}`);
    await visit(page, ticketPage(0), errors);
    const head = page.locator('.itflow-client-head-main');
    await expect(head, 'the client header').toHaveCount(1);
    expect(await head.evaluate((el, n) => el.textContent.split(n).length - 1, name), 'the tag once').toBe(1);
    await expect(head.locator('[data-tag-picker]'), 'no + to change tags in the header').toHaveCount(0);
    await expectClean(page, errors);
});

// Emailed replies fold only the email they quote (ITFlow's foldQuotes in agent/ticket.php - a plain fix): the parser wraps the whole email
// in one block under "Email from: ... :-", and the quote's start climbed to it, so the client's own words went behind the ••• too.
test('email replies: only the quoted email folds', async ({ page }) => {
    const errors = watch(page);
    const wrap = (inner) => `<i>Email from: client@example.com at 2026-12-17 09:00:00:-</i> <br><br><div style='line-height:1.5;'>${inner}</div>`;
    const replies = [
        wrap('<div class="WordSection1"><p>OUTLOOK-OWN the printer works now</p><div><p>On Dec 15, 2026, at 9:00 AM, Support wrote:</p><p>OUTLOOK-OLD did you restart it</p></div></div>'),
        wrap('<div dir="ltr">GMAIL-OWN thanks for the fix</div><div class="gmail_quote"><div>On Tue, Dec 15, 2026 at 9:00 AM Support wrote:</div><blockquote>GMAIL-OLD try this</blockquote></div>'),
        wrap('<div class="gmail_quote"><div>On Tue, Dec 15, 2026 at 9:00 AM Support wrote:</div><blockquote>ONLY-QUOTE nothing typed above</blockquote></div>'),
    ];
    for (const html of replies) {
        db.run(`INSERT INTO ticket_replies SET ticket_reply = ${db.q(html)}, ticket_reply_type = 'Client', ticket_reply_by = 0, ticket_reply_ticket_id = ${made.tickets[1]}`);
    }
    await visit(page, ticketPage(1), errors);
    for (const own of ['OUTLOOK-OWN', 'GMAIL-OWN']) {
        await expect(page.locator('.ticket-msg-body', { hasText: own }).getByText(own), `${own}: their words show`).toBeVisible();
    }
    for (const old of ['OUTLOOK-OLD', 'GMAIL-OLD']) {
        await expect(page.locator('.ticket-msg-body').getByText(old), `${old}: the quote is put away`).toBeHidden();
    }
    await expect(page.locator('.ticket-msg-body').getByText('ONLY-QUOTE'), 'nothing typed above the quote: the message stays open').toBeVisible();
    const outlook = page.locator('.ticket-msg-body', { hasText: 'OUTLOOK-OWN' });
    await outlook.locator('.ticket-msg-quote-toggle').click();
    await expect(page.locator('.ticket-msg-body').getByText('OUTLOOK-OLD'), '••• shows the quote').toBeVisible();
    await expectClean(page, errors);
});

// Pictures from other sites in a message show straight away (mitRemoteImagesShown, the user's choice 26.12.12.1) - ITFlow held them back
// behind Show Pictures (ticketRemoteImagesHold).
test('email pictures from other sites show straight away', async ({ page }) => {
    const errors = watch(page);
    const html = `<i>Email from: client@example.com at 2026-12-17 09:00:00:-</i> <br><br><div style='line-height:1.5;'><p>REMOTE-PIC see the logo</p><img src="https://example.com/logo.png" alt="remote logo"></div>`;
    db.run(`INSERT INTO ticket_replies SET ticket_reply = ${db.q(html)}, ticket_reply_type = 'Client', ticket_reply_by = 0, ticket_reply_ticket_id = ${made.tickets[0]}`);
    await page.route('https://example.com/**', (route) => route.fulfill({ status: 200, contentType: 'image/gif', body: Buffer.from('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7', 'base64') }));
    await visit(page, ticketPage(0), errors);
    const img = page.locator('.ticket-msg-body img[alt="remote logo"]');
    await expect(img, 'the picture keeps its own address').toHaveAttribute('src', 'https://example.com/logo.png');
    await expect(img).not.toHaveAttribute('data-remote-src', /./);
    await expect(page.locator('[data-remote-images-note]').first(), 'no Show Pictures note').toBeHidden();
    await expectClean(page, errors);
});

// The ticket's ⋮ menu in groups with a search box (agent/js/mit_ticket_menu.js, the user's choice 26.12.12.1): ITFlow's items moved
// under headings, Print / Copy / Shortcuts as an icon row that still works, typing filters, Enter runs the one left, Escape clears.
test('ticket menu: groups, an icon row and Find an action', async ({ page }) => {
    const errors = watch(page);
    await visit(page, ticketPage(0), errors);
    await page.locator('.ticket-actions button[title="More actions"]').click();
    const menu = page.locator('.ticket-actions .dropdown-menu[data-mit-menu]');
    await expect(menu, 'organized').toBeVisible();
    await expect(menu.locator('[data-mit-menu-find]'), 'the search box has the focus').toBeFocused();
    await expect(menu.locator('[data-mit-menu-row] .mit-menu-icon'), 'print, copy number, copy link, shortcuts').toHaveCount(4);
    for (const group of ['ticket', 'add', 'move']) {
        await expect(menu.locator(`[data-mit-menu-group="${group}"]`), `a ${group} heading`).toBeVisible();
    }
    await expect(menu.locator('[data-mit-menu-in="move"]', { hasText: 'Merge into Another Ticket' })).toHaveCount(1);
    await expect(menu.locator('[data-mit-menu-in="move"]', { hasText: 'Escalate to another board' }), 'ours placed too').toHaveCount(1);
    await expect(menu.locator('[data-mit-menu-in="other"]'), 'nothing left unplaced').toHaveCount(0);

    await page.keyboard.type('merge');
    await expect(menu.locator('.dropdown-item:visible'), 'only Merge left').toHaveCount(1);
    await expect(menu.locator('[data-mit-menu-group="ticket"]'), 'empty headings hide').toBeHidden();
    await page.keyboard.press('Escape');
    await expect(menu.locator('[data-mit-menu-find]'), 'Escape clears first').toHaveValue('');
    await expect(menu, 'and keeps the menu open').toBeVisible();
    await expect(menu.locator('[data-mit-menu-in]:visible')).not.toHaveCount(1);

    await page.keyboard.type('merge');
    await page.keyboard.press('Enter');
    await expect(page.locator('.modal.show'), 'Enter opened the Merge window').toContainText(/Merge/);
    await page.locator('.modal.show [data-bs-dismiss="modal"]').first().click();
    await expect(page.locator('.modal.show')).toHaveCount(0);

    await page.locator('.ticket-actions button[title="More actions"]').click();
    await expect(menu.locator('[data-mit-menu-find]'), 'cleared when it shut').toHaveValue('');
    await menu.locator('[data-mit-menu-row] [data-bs-target="#ticketShortcuts"]').click();
    await expect(page.locator('#ticketShortcuts'), 'the icon row still works').toBeVisible();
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
    if (made.tagId) {
        db.run(`DELETE FROM client_tags WHERE tag_id = ${made.tagId}`);
        db.run(`DELETE FROM tags WHERE tag_id = ${made.tagId}`);
    }
    db.run(`DELETE FROM ticket_documents WHERE ticket_id IN (${ids})`);
    if (made.documentId) {
        db.run(`DELETE FROM documents WHERE document_id = ${made.documentId}`);
    }
    db.run(`DELETE FROM tickets WHERE ticket_id IN (${ids})`);
    if (made.clientId) {
        db.run(`DELETE FROM clients WHERE client_id = ${made.clientId}`);
    }
});

// The reply box opens as the page loads and ITFlow then puts the cursor in it, which shuts any open menu: a quick click on the ticket's menu
// was shut again at once (26.12.14.1, agent/js/mit_ticket_read.js). Left alone, the box still takes the cursor, ready to type.
test('ticket menu opened as the page loads stays open; left alone, the reply box is ready to type', async ({ page }) => {
    const { makeTicket, deleteTickets } = require('./t2db');
    const ticket = makeTicket({ subject: `ZZ quick menu ${Date.now() % 100000}`, client: 1 });
    const inEditor = () => page.evaluate(() => !!(document.activeElement && document.activeElement.id === 'ticket_reply_ifr'));
    try {
        await visit(page, `agent/ticket.php?ticket_id=${ticket}`);
        await page.locator('.ticket-actions button[title="More actions"]').click();
        await expect(page.locator('#replyComposer.collapse.show'), 'the reply box still opens').toBeVisible();
        await page.waitForTimeout(500);
        await expect(page.locator('.ticket-actions .dropdown-menu[data-mit-menu]'), 'the menu stays open').toBeVisible();
        expect(await inEditor(), 'the cursor was not taken').toBe(false);

        await visit(page, `agent/ticket.php?ticket_id=${ticket}`);
        await expect.poll(inEditor, { message: 'left alone, the cursor is in the reply' }).toBe(true);
    } finally {
        deleteTickets([ticket]);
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
