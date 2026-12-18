// After merging ITFlow 26.11: our hooks that met its new features.
//  - "View portal as them" (ITFlow's, agent/contact.php) opens the portal in the agent's own session - our portal sign-in check
//    (client/includes/check_login.php) used to end that session, signing the agent out of ITFlow.
// (The ticket layout check went with the layout itself - retired in 26.12.12.1, ITFlow's thread page.)

const { test, expect } = require('@playwright/test');
const { smokeName, watch, visit, openModal, fillForm, submit, action, expectClean } = require('./helpers');

test('View portal as a contact keeps the agent signed in', async ({ page }) => {
    const errors = watch(page);
    await visit(page, 'agent/contacts.php', errors);
    const contact = page.locator('a[href*="contact.php?"][href*="contact_id="]').first();
    test.skip(await contact.count() === 0, 'no contacts on this install');
    await visit(page, new URL(await contact.getAttribute('href'), page.url()).href.replace(/#.*$/, ''), errors);
    const viewAs = page.locator('a[href*="portal_view_as="]');
    test.skip(await viewAs.count() === 0, 'the client portal is off, or this contact is archived');
    await page.goto(new URL(await viewAs.first().getAttribute('href'), page.url()).href);
    expect(page.url(), 'the portal opens as the contact').toContain('/client/');
    await expect(page.locator('body')).not.toContainText('Fatal error');
    // Back in ITFlow: still signed in
    await page.goto('agent/dashboard.php');
    expect(page.url(), 'the agent is still signed in').toContain('/agent/dashboard.php');
});

const made = { clientName: smokeName('Post-merge client'), clientId: 0, ticketId: 0 };

test.afterAll(async ({ browser }) => {
    const page = await browser.newPage();
    if (made.ticketId) {
        await action(page, `delete_ticket=${made.ticketId}`, `agent/ticket.php?client_id=${made.clientId}&ticket_id=${made.ticketId}`).catch(() => {});
    }
    if (made.clientId) {
        await action(page, `delete_client=${made.clientId}`, `agent/client_overview.php?client_id=${made.clientId}`).catch(() => {});
    }
    await page.close();
});
