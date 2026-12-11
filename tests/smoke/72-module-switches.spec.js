// Timesheets are ITFlow's own module since 26.12.9 (Admin > Settings > Modules, config_module_enable_timesheets). Ours on them follow its
// switch: off, a ticket's ⋮ menu has no "Add a purchase", our purchase window answers "switched off" and its handler refuses; on again, they
// are back. Uses the mysql CLI for the before / after check (ITFLOW_DB, default itflow).

const { execSync } = require('child_process');
const { test, expect } = require('@playwright/test');
const { visit, csrf } = require('./helpers');

const DB = process.env.ITFLOW_DB || 'itflow';
const sql = (q) => execSync(`mysql -N -B ${DB}`, { input: q }).toString().trim();
const timesheetsOn = () => sql('SELECT config_module_enable_timesheets FROM settings WHERE company_id = 1');

async function saveModules(page, values) {
    await visit(page, 'admin/settings_module.php');
    const form = page.locator('form[data-settings-form]');
    for (const [name, on] of Object.entries(values)) {
        const box = form.locator(`input[type=checkbox][name="${name}"]`);
        if (on) { await box.check({ force: true }); } else { await box.uncheck({ force: true }); }
    }
    const fields = await form.evaluate((f) => [...new FormData(f).entries()]);
    // ITFlow's form posts with its own save button name
    const status = await page.evaluate(async (fields) => {
        const body = new URLSearchParams(fields);
        body.set('edit_module_settings', '1');
        return (await fetch('/admin/post.php', { method: 'POST', body, credentials: 'same-origin' })).status;
    }, fields);
    expect(status).toBeLessThan(400);
}

test('ITFlow\'s Timesheets switch off closes our purchases on tickets too, and on again opens them', async ({ page }) => {
    test.skip(timesheetsOn() !== '1', 'Timesheets are off on this install');
    const ticket = sql("SELECT CONCAT(ticket_client_id, ',', ticket_id) FROM tickets WHERE ticket_closed_at IS NULL AND ticket_resolved_at IS NULL AND ticket_archived_at IS NULL AND ticket_client_id > 0 ORDER BY ticket_id DESC LIMIT 1");
    test.skip(!ticket, 'no open ticket');
    const [clientId, ticketId] = ticket.split(',');
    const url = `agent/ticket.php?client_id=${clientId}&ticket_id=${ticketId}`;
    const modal = `/agent/modals/mit_reimburse/reimburse.php?ticket_id=${ticketId}&kind=purchase`;
    try {
        await saveModules(page, { config_module_enable_timesheets: false });
        expect(timesheetsOn(), 'ITFlow\'s switch was saved').toBe('0');
        await visit(page, url);
        await expect(page.locator('[data-mit-reimb-menu]'), 'no Add a purchase').toHaveCount(0);
        const answer = await page.evaluate(async (m) => (await fetch(m, { credentials: 'same-origin' })).text(), modal);
        expect(answer, 'the purchase window').toContain('switched off');
        const token = await csrf(page);
        const posted = await page.evaluate(async ([token, ticketId]) => {
            const r = await fetch('/agent/post.php', { method: 'POST', body: new URLSearchParams({ csrf_token: token, mit_reimb_save: '1', ticket_id: ticketId, kind: 'purchase', amount: '1', description: 'x' }), credentials: 'same-origin' });
            return r.url;
        }, [token, ticketId]);
        expect(sql(`SELECT COUNT(*) FROM mit_reimbursements WHERE ticket_id = ${Number(ticketId)} AND description = 'x'`), 'nothing saved while off').toBe('0');
        void posted;
    } finally {
        await saveModules(page, { config_module_enable_timesheets: true });
    }
    expect(timesheetsOn()).toBe('1');
    await visit(page, url);
    await expect(page.locator('[data-mit-reimb-menu]'), 'Add a purchase back').toHaveCount(1);
});
