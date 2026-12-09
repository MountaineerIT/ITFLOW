// Our pieces on ITFlow's shared pages (one-line hooks): the admin menus list our settings and integration pages, Billing lists our
// pages, Admin > Update and the admin footer show our build's version (with ITFlow's under it) and our release notes, Admin > Roles
// explains our modules' levels, and the calendar loads its script with a version in the address (so browsers fetch our changes).

const fs = require('fs');
const path = require('path');
const { test, expect } = require('@playwright/test');
const { watch, visit, openModal, expectClean } = require('./helpers');

const read = (file) => fs.readFileSync(path.join(__dirname, '../..', file), 'utf8');
const MIT_VERSION = read('includes/mit_version.php').match(/'MIT_VERSION',\s*'([^']+)'/)[1];
const APP_VERSION = read('includes/app_version.php').match(/APP_VERSION["'],\s*["']([^"']+)/i)[1];

test('admin menus: our settings pages in Settings, our integrations as Integrations tabs', async ({ page }) => {
    const errors = watch(page);
    await visit(page, 'admin/settings_company.php', errors);
    for (const file of ['mit_boards.php', 'mit_timesheets.php']) {
        await expect(page.locator(`.app-sidebar a[href="/admin/${file}"]`), `admin menu: ${file}`).toHaveCount(1);
    }
    await visit(page, 'admin/integrations.php', errors);
    for (const file of ['mit_ninjaone.php', 'mit_qbo.php', 'mit_align.php', 'mit_ai_helper.php']) {
        await expect(page.locator(`a.nav-link[href="${file}"]`), `Integrations tab: ${file}`).toHaveCount(1);
    }
    await expectClean(page, errors);
});

test('Billing menu: Invoice Approvals and QuickBooks Batches with Purchasing off too (they need Sales, not Purchasing)', async ({ page }) => {
    const { sql, one } = require('./t2db');
    test.skip(!one("SELECT setting_value FROM mit_settings WHERE setting_name = 'qbo_client_id'"), 'QuickBooks is not set up on this install');
    const was = one('SELECT config_module_enable_purchasing FROM settings WHERE company_id = 1');
    try {
        sql('UPDATE settings SET config_module_enable_purchasing = 0 WHERE company_id = 1');
        await visit(page, 'agent/invoices.php');
        await expect(page.locator('.app-sidebar a[href="/agent/mit_invoice_approvals.php"]'), 'Invoice Approvals').toHaveCount(1);
        await expect(page.locator('.app-sidebar a[href="/agent/mit_qbo_batches.php"]'), 'QuickBooks Batches').toHaveCount(1);
    } finally {
        sql(`UPDATE settings SET config_module_enable_purchasing = ${Number(was) || 0} WHERE company_id = 1`);
    }
});

test('Billing menu: To Bill (ITFlow\'s Unbilled Time with parts), no separate Unbilled Parts', async ({ page }) => {
    const errors = watch(page);
    await visit(page, 'agent/invoices.php', errors);
    await expect(page.locator('nav.itflow-asset-tabs a[href^="unbilled_time.php"]'), 'Invoices > To Bill tab (ITFlow 26.12.8)').toContainText('To Bill');
    await expect(page.locator('.app-sidebar a[href="/agent/mit_unbilled_parts.php"]'), 'the old entry is gone').toHaveCount(0);
});

test('Admin > Update and the admin footer: our version, ITFlow\'s under it, our release notes', async ({ page }) => {
    const errors = watch(page);
    await visit(page, 'admin/update.php', errors);
    // ITFlow's This install card (26.11.4's rebuilt page): Version row
    await expect(page.locator('[data-update-install] [data-mit-version]'), 'our build\'s version').toHaveText(MIT_VERSION);
    await expect(page.locator('[data-update-install] [data-mit-itflow-version]'), 'ITFlow\'s version under it').toHaveText(`ITFlow ${APP_VERSION}`);
    await expect(page.locator(`#mit-release-${MIT_VERSION.replace(/\./g, '\\.')}`), 'our release notes, this version first').toHaveCount(1);
    await expect(page.locator('footer.app-footer'), 'the admin footer').toContainText(`ITFlow ${MIT_VERSION}`);
    await expectClean(page, errors);
});

test('Admin > Roles: our modules say what each level allows', async ({ page }) => {
    const errors = watch(page);
    await visit(page, 'admin/roles.php', errors);
    const modal = await openModal(page, 'modals/role/role_add.php', 'lg');
    // Since ITFlow 26.12.3 a module is one row, what each level allows in its data-role-allows (shown as the level is picked)
    const allows = (await modal.locator('[data-role-allows]').evaluateAll((els) => els.map((el) => el.getAttribute('data-role-allows')))).join(' ');
    for (const text of ['Approve and cancel purchase orders', 'See everyone\'s and the payroll report', 'Book, move, assign and merge tickets']) {
        expect(allows, `level text: ${text}`).toContain(text);
    }
});

test('the calendar loads its script with a version in the address', async ({ page }) => {
    const errors = watch(page);
    await visit(page, 'agent/calendar.php', errors);
    const src = await page.locator('script[src*="/agent/js/calendar.js"]').getAttribute('src');
    expect(src, 'calendar.js?v=<file time>').toMatch(/calendar\.js\?v=\d+/);
});

test('our settings pages light their Settings entry, and Account has its Outlook calendar entry', async ({ page }) => {
    const errors = watch(page);
    await visit(page, 'admin/mit_boards.php', errors);
    await expect(page.locator('.app-sidebar a.nav-link.active[href="/admin/mit_boards.php"]'), 'Boards lit in the Settings entries').toHaveCount(1);
    await visit(page, 'agent/user/user_details.php', errors);
    await expect(page.locator('a[href="/agent/user/mit_outlook.php"]'), 'Account > Outlook calendar').toHaveCount(1);
});

// ITFlow calendar entries go to Outlook too (M072, mitOutlookEntries): the connected account's page counts them beside the bookings.
// The sync itself is proved against the Microsoft stand-in by tests/scenarios/scenario-outlook-entries.php.
test('Account > Outlook calendar counts calendar entries in Outlook', async ({ page }) => {
    const errors = watch(page);
    await visit(page, 'agent/user/mit_outlook.php', errors);
    const count = page.locator('[data-mit-outlook-entries]');
    test.skip(await page.getByText('Connected as').count() === 0, 'this login has no Outlook link on the test install');
    await expect(count, 'the calendar entries count').toHaveCount(1);
    await expect(count).toContainText(/calendar entr(y|ies)/);
    await expect(page.locator('body')).toContainText('the entries on ITFlow\'s calendar assigned to you');
});
