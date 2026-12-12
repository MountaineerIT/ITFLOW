// Our settings on ITFlow's Admin > Settings (functions/mit_settings_index.php): Timesheets and Boards are tiles with how they are
// set now (one grid since ITFlow 26.12.7), and entries in the Settings menu (once each); Find a setting finds our pages and the settings on
// our cards inside ITFlow's pages, and a result opens the page at the field. Our notice switches (ITFlow removed its Notifications page in
// 26.12.7) are sections of Settings > Tickets and Billing > Purchase Orders, and fields on Admin > Timesheets. Our integrations are tabs
// and overview cards of ITFlow's Admin > Integrations.

const { test, expect } = require('@playwright/test');
const { watch, visit, expectClean } = require('./helpers');

test('Settings overview: our pages as tiles and in the menu, found by Find a setting', async ({ page }) => {
    const errors = watch(page);
    await visit(page, 'admin/settings.php', errors);
    const work = page.locator('[data-settings-tiles]');
    for (const [key, title] of [['mit_boards', 'Boards']]) {
        const tile = work.locator(`[data-settings-tile="${key}"]`);
        if (!(await tile.count())) {
            continue; // its module is off here
        }
        await expect(tile, `${title} is a tile`).toContainText(title);
        await expect(tile.locator('[data-settings-now]'), `with how it is set now`).not.toBeEmpty();
    }
    // Timesheets are ITFlow's own page since 26.12.9 - no tile of ours. The Settings menu lists ours once
    await expect(work.locator('[data-settings-tile="mit_timesheets"]'), 'no Timesheets tile of ours').toHaveCount(0);
    await expect(page.locator('.app-sidebar a[href="/admin/mit_boards.php"]')).toHaveCount(1);

    // Find a setting: a page of ours, and a setting on our card in ITFlow's Tickets page
    const find = page.locator('[data-settings-find-input]');
    await find.fill('round-robin');
    await expect(page.locator('[data-settings-results]'), 'our Boards page is found').toContainText('Boards');
    await find.fill('booked service tickets');
    const result = page.locator('[data-settings-results] a', { hasText: 'Colour of booked service tickets' }).first();
    await expect(result, 'a setting on our calendar colour card').toHaveAttribute('href', /settings_ticket\.php#setting=mit_service_ticket_color/);
    await Promise.all([page.waitForURL(/settings_ticket\.php/), result.click()]);
    await expect(page.locator('[name="mit_service_ticket_color"]').first(), 'it opens the page at the field').toBeVisible();
    await expectClean(page, errors);
});

test('Our notice switches: Settings > Tickets, Billing > Purchase Orders and Settings > Timesheets', async ({ page }) => {
    const errors = watch(page);
    await visit(page, 'admin/settings_ticket.php', errors);
    const scheduling = page.locator('section#section-mit-scheduling');
    await expect(scheduling, 'booking email defaults are a section of Tickets').toBeVisible();
    await expect(scheduling.locator('[data-mit-schedule-defaults]')).toHaveCount(1);
    const boards = page.locator('section#section-mit-tickets-service-boards');
    await expect(boards, 'board notices are a section of Tickets').toBeVisible();
    await expect(boards.locator('input[data-mit-notify="board_app"]'), 'with its bell switch').toHaveAttribute('role', 'switch');
    await expect(boards.locator('label[for="mitNotify_board_email"]')).toHaveText('By email');
    // Touching one shows ITFlow's save bar, as its own fields do
    await boards.locator('label[for="mitNotify_board_email"]').click();
    await expect(page.locator('[data-settings-dirty-note]'), 'ITFlow\'s save bar notices').toBeVisible();
    await boards.locator('label[for="mitNotify_board_email"]').click();
    await expect(page.locator('input[data-mit-notify="po_app"]'), 'not the purchase order switches here').toHaveCount(0);

    // Purchase orders: its own section, saved with ITFlow's Save (and put back)
    await visit(page, 'admin/settings_purchase_order.php', errors);
    const po = page.locator('input[data-mit-notify="po_email"]');
    await expect(po, 'the approvers\' email switch on Purchase Orders').toHaveCount(1);
    const was = await po.isChecked();
    await page.locator('label[for="mitNotify_po_email"]').click();
    await Promise.all([page.waitForLoadState('load'), page.locator('button[name=edit_purchase_order_settings]').click()]);
    await expect(page.locator('input[data-mit-notify="po_email"]'), 'saved by ITFlow\'s Save').toBeChecked({ checked: !was });
    await page.locator('label[for="mitNotify_po_email"]').click();
    await Promise.all([page.waitForLoadState('load'), page.locator('button[name=edit_purchase_order_settings]').click()]);
    await expect(page.locator('input[data-mit-notify="po_email"]'), 'put back').toBeChecked({ checked: was });

    // Timesheet notices: our switches on ITFlow's Admin > Settings > Timesheets (they switch its timesheetNotify - 26.12.9.1)
    await visit(page, 'admin/settings_timesheet.php', errors);
    await expect(page.locator('input[data-mit-notify="timesheet_app"]'), 'the bell switch on ITFlow\'s timesheet settings').toHaveCount(1);
    await expect(page.locator('input[data-mit-notify="timesheet_email"]')).toHaveCount(1);
    await expectClean(page, errors);
});

test('Admin > Integrations: our integrations are tabs and overview cards', async ({ page }) => {
    const errors = watch(page);
    await visit(page, 'admin/integrations.php', errors);
    for (const name of ['mit_qbo', 'mit_usage_connectors', 'mit_customer_thermometer', 'mit_align']) {
        await expect(page.locator(`[data-integration="${name}"]`), `${name} has a card`).toHaveCount(1);
    }
    await expect(page.locator('.app-sidebar a[href="/admin/mit_qbo.php"]'), 'no menu entries of our own any more').toHaveCount(0);
    await expect(page.locator('[data-integration="mit_ninjaone"]'), 'NinjaOne is under RMM Providers, not a card of its own (26.12.10.3)').toHaveCount(0);
    await visit(page, 'admin/mit_qbo.php', errors);
    await expect(page.locator('a.nav-link.active[href="mit_qbo.php"]'), 'its tab lit on its page').toHaveCount(1);
    await expect(page.locator('a.nav-link[href="integrations.php"]'), 'with the Overview tab beside it').toHaveCount(1);
    await expect(page.locator('.app-sidebar a.nav-link.active[href="/admin/integrations.php"]'), 'the menu\'s Integrations entry lit').toHaveCount(1);
    await expectClean(page, errors);
});
