// 3CX as a phone system (functions/mit_phone_3cx.php): Admin > Integrations > Phone Systems offers 3CX in ITFlow's New Phone System window;
// saving it opens our Setup window (not ITFlow's FusionPBX steps) with Download template - the file has this system's addresses and key and
// both of 3CX's scenarios; its Edit window has a switch per feature that saves; the page the 3CX app opens names the caller, with New Ticket.
// A phone system and a client of its own, removed at the end.

const { test, expect } = require('@playwright/test');
const { smokeName, watch, visit, openModal, fillForm, submit, flash, expectClean } = require('./helpers');
const db = require('./db');

test.describe.configure({ mode: 'serial' });

const made = { systemId: 0, clientId: 0, name: smokeName('Office 3CX'), adminId: 0, lineBefore: null };
const MOCK = 'http://127.0.0.1/3cx-mock/index.php';
const { execSync } = require('child_process');
const root = process.env.ITFLOW_ROOT || '/var/www/itflow';
const mock = (path) => JSON.parse(execSync(`curl -s --noproxy '*' '${MOCK}${path}'`).toString() || '{}');

test.afterAll(() => {
    if (made.adminId) {
        db.run(`UPDATE user_settings SET user_config_phone_line = ${made.lineBefore === null ? 'NULL' : db.q(made.lineBefore)} WHERE user_id = ${made.adminId}`);
    }
    try { mock('/_reset'); } catch (e) { /* stand-in not there */ }
    if (made.systemId) {
        db.run(`DELETE FROM phone_events WHERE phone_event_system_id = ${made.systemId}`);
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
    await expect(edit.locator('[data-mit-phone-3cx-switch]'), 'six switches').toHaveCount(6);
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

test('Pop while ringing: the API key is saved and tested, and a ringing call pops up on an agent page', async ({ page }) => {
    const errors = watch(page);
    test.skip(!made.systemId, 'no 3CX system from the first test');
    let ok = false;
    try { ok = mock('/_reset').ok === true; } catch (e) { ok = false; }
    test.skip(!ok, 'the 3CX stand-in is not installed (php tests/mocks/install.php)');
    db.run(`UPDATE phone_systems SET phone_system_web_url = ${db.q(MOCK)} WHERE phone_system_id = ${made.systemId}`);

    // The API key in the Edit window
    await visit(page, 'admin/phone_systems.php', errors);
    const edit = await openModal(page, `modals/phone/phone_system_edit.php?id=${made.systemId}`);
    await expect(edit.locator('[data-mit-phone-3cx-switch=live_pop]'), 'Pop while ringing on').toBeChecked();
    await fillForm(edit, { mit_3cx_api_client: 'cc-client', mit_3cx_api_secret: 'cc-secret' });
    await submit(edit, 'save_phone_system');
    const stored = db.value(`SELECT setting_value FROM mit_settings WHERE setting_name = 'phone3cx_${made.systemId}_api_secret'`) || '';
    expect(stored, 'the key kept encrypted').toMatch(/^v[12]:/);
    expect(stored, 'never as typed').not.toContain('cc-secret');

    // Test it from the Setup window
    await visit(page, `admin/phone_domains.php?phone_system_id=${made.systemId}`, errors);
    await page.locator('[data-phone-setup]').first().click();
    const setup = page.locator('.modal.show [data-mit-phone-3cx-setup]');
    await expect(setup.locator('[data-mit-phone-3cx-live]'), 'not read yet').toHaveAttribute('data-mit-phone-3cx-live', 'waiting');
    await Promise.all([page.waitForNavigation(), setup.locator('[data-mit-phone-3cx-test]').click()]);
    expect(await flash(page), 'the test names the watched extensions').toContain('watching 2 extensions: 101, 102');

    // A call rings on the signed-in agent's extension - the watcher reads it - ITFlow's pop-up shows it
    made.adminId = Number(db.value("SELECT user_id FROM users WHERE user_email = 'admin@mountaineerit.test'"));
    made.lineBefore = db.value(`SELECT user_config_phone_line FROM user_settings WHERE user_id = ${made.adminId}`);
    db.run(`UPDATE user_settings SET user_config_phone_line = '101@127.0.0.1' WHERE user_id = ${made.adminId}`);
    const digits = '304557' + String(1000 + Math.floor(Math.random() * 8999));
    if (!made.clientId) {
        const clientName = smokeName('3CX live caller');
        db.run(`INSERT INTO clients SET client_name = ${db.q(clientName)}, client_currency_code = 'USD'`);
        made.clientId = Number(db.value(`SELECT client_id FROM clients WHERE client_name = ${db.q(clientName)} ORDER BY client_id DESC LIMIT 1`));
    }
    db.run(`INSERT INTO contacts SET contact_name = 'Lively Ringer', contact_phone = '${digits}', contact_phone_country_code = '1', contact_client_id = ${made.clientId}`);
    mock(`/_call?dn=101&callid=501&status=Ringing&number=%2B1${digits}`);
    execSync('php scripts/mit_3cx_watch_worker.php 1', { cwd: root, env: { ...process.env, TZ: 'America/Los_Angeles' } });
    await visit(page, 'agent/dashboard.php', errors);
    const popUp = page.locator('[data-phone-pop]');
    await expect(popUp, 'the call pops up while it rings').toHaveCount(1, { timeout: 15000 });
    await expect(popUp, 'with the caller').toContainText('Lively Ringer');
    mock('/_hangup?dn=101&callid=501');
    await expectClean(page, errors);
});
