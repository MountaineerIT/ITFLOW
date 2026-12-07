// Emails' own text colours in dark mode (js/mit_dark_content.js, loaded by mitThemeHead for every look; 26.12.7.2): Outlook's
// style="color: black" / <font color> text gets the page's colour on a dark card, a link the link colour; text on a background
// the email set itself (a white signature block) keeps its colour; light mode puts the email's colours back. Also in the client
// portal's dark mode (ITFlow 26.12.8's light / dark switch - one script line in client/includes/footer.php).
const { test, expect } = require('@playwright/test');
const { watch, visit, smokeName, openModal, fillForm, submit, action } = require('./helpers');
const { sql, one, deleteTickets, makeTicket } = require('./t2db');

const body = '<p><span style="color: black">MIT black line</span></p>'
    + '<p><font color="#000000">MIT font line</font></p>'
    + '<p><a href="https://example.com/x" style="color: #0563C1">MIT dark link</a></p>'
    + '<table style="background-color: #ffffff"><tr><td><span style="color: #000000">MIT signature line</span></td></tr></table>'
    + '<p><span style="color: #ff8800">MIT orange line</span></p>';

function lum(rgb) {
    const v = rgb.match(/\d+(\.\d+)?/g).slice(0, 3).map(Number).map((x) => { x /= 255; return x <= 0.03928 ? x / 12.92 : Math.pow((x + 0.055) / 1.055, 2.4); });
    return 0.2126 * v[0] + 0.7152 * v[1] + 0.0722 * v[2];
}

test('an email\'s black text is readable on a dark ticket, its white signature block left as it is', async ({ page }) => {
    const errors = watch(page);
    const user = Number(one("SELECT user_id FROM users WHERE user_email = 'admin@mountaineerit.test'"));
    const dark = one(`SELECT user_config_theme_dark FROM user_settings WHERE user_id = ${user}`);
    const ticket = makeTicket({ subject: `ZZ dark email ${Date.now() % 100000}`, client: 1 });
    sql(`UPDATE tickets SET ticket_details = '${body.replace(/'/g, "\\'")}' WHERE ticket_id = ${ticket}`);
    try {
        sql(`UPDATE user_settings SET user_config_theme_dark = 1 WHERE user_id = ${user}`);
        await visit(page, `/agent/ticket.php?ticket_id=${ticket}`);
        const details = page.locator('#ticketDetails');
        const colour = (text) => details.getByText(text, { exact: true }).evaluate((el) => getComputedStyle(el).color);
        await expect(details.getByText('MIT black line')).toBeVisible();
        await expect.poll(async () => lum(await colour('MIT black line'))).toBeGreaterThan(0.3);
        expect(lum(await colour('MIT font line'))).toBeGreaterThan(0.3);
        expect(lum(await colour('MIT dark link'))).toBeGreaterThan(0.15);
        // On the email's own white block: still black
        expect(lum(await colour('MIT signature line'))).toBeLessThan(0.05);
        // Readable already: untouched
        expect(await colour('MIT orange line')).toBe('rgb(255, 136, 0)');

        // Light mode: the email's colours as sent
        sql(`UPDATE user_settings SET user_config_theme_dark = 0 WHERE user_id = ${user}`);
        await visit(page, `/agent/ticket.php?ticket_id=${ticket}`);
        await expect(details.getByText('MIT black line')).toBeVisible();
        await page.waitForTimeout(300);
        expect(await colour('MIT black line')).toBe('rgb(0, 0, 0)');
        expect(await details.locator('[data-mit-dark-color]').count()).toBe(0);
    } finally {
        sql(`UPDATE user_settings SET user_config_theme_dark = ${Number(dark) || 0} WHERE user_id = ${user}`);
        deleteTickets([ticket]);
    }
    expect(errors).toEqual([]);
});

test('the same in the client portal\'s dark mode', async ({ page, browser }) => {
    test.setTimeout(90000);
    const clientName = smokeName('Dark portal client');
    const email = `smoke-dark-${Date.now()}@example.invalid`;
    const password = `Smoke-${Date.now()}-Dark!`;
    let clientId = 0;
    let ticket = 0;
    try {
        await visit(page, 'agent/clients.php');
        let modal = await openModal(page, 'modals/client/client_add.php', 'lg');
        await fillForm(modal, { name: clientName, contact: 'Dana Dark', contact_email: email });
        await submit(modal, 'add_client');
        clientId = Number(one(`SELECT client_id FROM clients WHERE client_name = '${clientName.replace(/'/g, "''")}' ORDER BY client_id DESC LIMIT 1`));
        const contactId = Number(one(`SELECT contact_id FROM contacts WHERE contact_client_id = ${clientId} LIMIT 1`));
        modal = await openModal(page, `modals/contact/contact_edit.php?id=${contactId}`, 'lg');
        test.skip(await modal.locator('select[name=auth_method]').count() === 0, 'the client portal is off on this install');
        await fillForm(modal, { auth_method: 'local', contact_password: password });
        await submit(modal, 'edit_contact');
        ticket = makeTicket({ subject: `ZZ dark portal ${Date.now() % 100000}`, client: clientId, contact: contactId });
        sql(`UPDATE tickets SET ticket_details = '${body.replace(/'/g, "\\'")}' WHERE ticket_id = ${ticket}`);

        const use = test.info().project.use;
        const context = await browser.newContext({ baseURL: use.baseURL, ignoreHTTPSErrors: use.ignoreHTTPSErrors, storageState: { cookies: [], origins: [] } });
        const portal = await context.newPage();
        await portal.goto('login.php');
        await portal.fill('input[name=email]', email);
        await portal.fill('input[name=password]', password);
        await Promise.all([portal.waitForNavigation(), portal.click('button[name=login]')]);
        await context.addCookies([{ name: 'itflow_portal_theme', value: 'dark', url: new URL(portal.url()).origin }]);
        await portal.goto(`client/ticket.php?id=${ticket}`);
        expect(await portal.locator('html').getAttribute('data-bs-theme')).toBe('dark');
        const colour = (text) => portal.getByText(text, { exact: true }).first().evaluate((el) => getComputedStyle(el).color);
        await expect.poll(async () => lum(await colour('MIT black line'))).toBeGreaterThan(0.3);
        expect(lum(await colour('MIT signature line'))).toBeLessThan(0.05);
        await context.close();
    } finally {
        if (ticket) deleteTickets([ticket]);
        if (clientId) await action(page, `delete_client=${clientId}`, `agent/client_overview.php?client_id=${clientId}`).catch(() => {});
    }
});
