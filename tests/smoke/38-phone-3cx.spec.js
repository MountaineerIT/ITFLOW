// 3CX as a phone system (functions/mit_phone_3cx.php): Admin > Integrations > Phone Systems offers 3CX in ITFlow's New Phone System window;
// saving it opens our Setup window (not ITFlow's FusionPBX steps) with Download template - the file has this system's addresses and key and
// both of 3CX's scenarios; its Edit window has a switch per feature that saves; the page the 3CX app opens names the caller, with New Ticket.
// A phone system and a client of its own, removed at the end.

const { test, expect } = require('@playwright/test');
const { smokeName, watch, visit, openModal, fillForm, submit, expectClean } = require('./helpers');
const db = require('./db');

test.describe.configure({ mode: 'serial' });

const made = { systemId: 0, clientId: 0, name: smokeName('Office 3CX') };

test.afterAll(() => {
    if (made.systemId) {
        db.run(`DELETE FROM phone_domains WHERE phone_domain_system_id = ${made.systemId}`);
        db.run(`DELETE FROM phone_systems WHERE phone_system_id = ${made.systemId}`);
        db.run(`DELETE FROM mit_settings WHERE setting_name LIKE 'phone3cx\\_${made.systemId}\\_%'`);
    }
    if (made.clientId) {
        db.run(`DELETE FROM contacts WHERE contact_client_id = ${made.clientId}`);
        db.run(`DELETE FROM clients WHERE client_id = ${made.clientId}`);
    }
});

test('a 3CX system is added, set up with its own template and its switches saved', async ({ page }) => {
    const errors = watch(page);
    test.skip(db.value("SHOW TABLES LIKE 'phone_systems'") === null, 'phone systems (ITFlow 4.1.4) not here');
    await visit(page, 'admin/phone_systems.php', errors);
    const add = await openModal(page, 'modals/phone/phone_system_add.php');
    await expect(add.locator('select[name=kind] option[value=mit3cx]'), '3CX among the kinds').toHaveCount(1);
    await add.locator('select[name=kind]').evaluate((select) => { select.value = 'mit3cx'; select.dispatchEvent(new Event('change', { bubbles: true })); });
    await fillForm(add, { name: made.name, web_url: 'https://zz-smoke.3cx.us' });
    await submit(add, 'save_phone_system');
    made.systemId = Number(db.value(`SELECT phone_system_id FROM phone_systems WHERE phone_system_name = ${db.q(made.name)}`));
    expect(db.value(`SELECT phone_system_kind FROM phone_systems WHERE phone_system_id = ${made.systemId}`), 'kept as 3CX').toBe('mit3cx');

    // The setup window opens on its own after Create - ours, with the template
    const setup = page.locator('.modal.show [data-mit-phone-3cx-setup]');
    await expect(setup, 'our setup window, not the FusionPBX steps').toBeVisible();
    await expect(page.locator('.modal.show'), 'no FreeSWITCH steps').not.toContainText('xml_cdr.conf.xml');
    const key = db.value(`SELECT phone_system_key FROM phone_systems WHERE phone_system_id = ${made.systemId}`);
    const [download] = await Promise.all([page.waitForEvent('download'), setup.locator('[data-mit-phone-3cx-download]').click()]);
    const fs = require('fs');
    const xml = fs.readFileSync(await download.path(), 'utf8');
    expect(download.suggestedFilename(), 'the file name').toMatch(/^itflow-.*\.xml$/);
    expect(xml, 'the lookup address with the key').toContain(`/api/phone/mit_3cx.php?key=${key}&amp;action=lookup`);
    expect(xml, 'call journaling').toContain('Scenario Id="ReportCall"');
    await expect(setup.locator('[data-mit-phone-3cx-feature=phones]'), 'desk phones start off').toHaveAttribute('data-on', '0');
    await expectClean(page, errors);

    // Edit: a switch per feature
    await visit(page, 'admin/phone_systems.php', errors);
    const edit = await openModal(page, `modals/phone/phone_system_edit.php?id=${made.systemId}`);
    await expect(edit.locator('[data-mit-phone-3cx-switch]'), 'five switches').toHaveCount(5);
    await expect(edit.locator('[data-mit-phone-3cx-switch=calls]')).toBeChecked();
    await edit.locator('label[for=mit3cx_phones]').click();
    await edit.locator('label[for=mit3cx_names]').click();
    await submit(edit, 'save_phone_system');
    expect(db.value(`SELECT setting_value FROM mit_settings WHERE setting_name = 'phone3cx_${made.systemId}_phones'`), 'desk phones on').toBe('1');
    expect(db.value(`SELECT setting_value FROM mit_settings WHERE setting_name = 'phone3cx_${made.systemId}_names'`), 'caller names off').toBe('0');
    expect(db.value(`SELECT COUNT(*) FROM logs WHERE log_entity_id = ${made.systemId} AND log_type = 'Phone System' AND log_description LIKE '%desk phones on%'`), 'in the audit log').not.toBe('0');
    await expectClean(page, errors);
});

test('the page the 3CX app opens names the caller, with New Ticket', async ({ page }) => {
    const errors = watch(page);
    test.skip(db.value("SHOW TABLES LIKE 'phone_systems'") === null, 'phone systems (ITFlow 4.1.4) not here');
    const clientName = smokeName('3CX caller co');
    db.run(`INSERT INTO clients SET client_name = ${db.q(clientName)}, client_currency_code = 'USD'`);
    made.clientId = Number(db.value(`SELECT client_id FROM clients WHERE client_name = ${db.q(clientName)} ORDER BY client_id DESC LIMIT 1`));
    const digits = '304555' + String(1000 + Math.floor(Math.random() * 8999));
    db.run(`INSERT INTO contacts SET contact_name = 'Nell Popper', contact_phone = '${digits}', contact_phone_country_code = '1', contact_client_id = ${made.clientId}`);
    await visit(page, `agent/mit_phone_3cx_pop.php?number=1${digits}`, errors);
    await expect(page.locator('[data-mit-phone-3cx-pop=contact]'), 'the caller matched').toHaveCount(1);
    await expect(page.locator('[data-mit-pop-contact]')).toHaveText('Nell Popper');
    await expect(page.locator('[data-mit-pop-client]')).toContainText('3CX caller co');
    await expect(page.locator('[data-mit-pop-new-ticket]'), 'New Ticket').toBeVisible();
    await visit(page, 'agent/mit_phone_3cx_pop.php?number=13045550000', errors);
    await expect(page.locator('[data-mit-pop-unknown]'), 'an unknown number says so').toBeVisible();
    await expectClean(page, errors);
});
