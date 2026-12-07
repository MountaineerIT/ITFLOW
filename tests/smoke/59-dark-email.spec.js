// Emails' own text colours in dark mode (js/mit_dark_content.js, loaded by mitThemeHead for every look; 26.12.7.2): Outlook's
// style="color: black" / <font color> text gets the page's colour on a dark card, a link the link colour; text on a background
// the email set itself (a white signature block) keeps its colour; light mode puts the email's colours back.
const { test, expect } = require('@playwright/test');
const { watch, visit } = require('./helpers');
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
