// Admin > Settings > Mail with our Microsoft 365 app (functions/mit_m365.php, hooks in admin/settings_mail.php and
// admin/post/settings_mail.php): the app card is on the page; saving the OAuth settings for our app keeps its certificate marker in
// place of a typed secret; and Connect Microsoft 365 for our app asks to pick an account (prompt=select_account), not for admin
// consent. The OAuth settings are put back exactly as they were; the trip to Microsoft is stopped in the browser.

const { test, expect } = require('@playwright/test');
const { watch, visit, csrf, expectClean } = require('./helpers');
const db = require('./mitdb');

const COLS = ['config_mail_oauth_client_id', 'config_mail_oauth_client_secret', 'config_mail_oauth_tenant_id', 'config_mail_oauth_refresh_token',
    'config_mail_oauth_access_token', 'config_mail_oauth_access_token_expires_at'];
const made = { before: null };

test.afterAll(() => {
    if (made.before) {
        db.exec(`UPDATE settings SET ${COLS.map((c) => `${c} = ${made.before[c] === null ? 'NULL' : db.q(made.before[c])}`).join(', ')} WHERE company_id = 1`);
    }
});

test('Admin > Mail: our app card, its certificate marker kept on save, Connect asks to pick an account', async ({ page }) => {
    const errors = watch(page);
    const app = db.val("SELECT setting_value FROM mit_settings WHERE setting_name = 'm365_client_id'");
    test.skip(!app, 'no Microsoft 365 app here');
    made.before = db.one(`SELECT ${COLS.join(', ')} FROM settings WHERE company_id = 1`);
    test.skip(made.before.config_mail_oauth_client_id !== app, 'mail is not on our app here');

    await visit(page, 'admin/settings_mail.php', errors);
    await expect(page.locator('#mitM365'), 'the Microsoft 365 app card').toHaveCount(1);

    // A secret typed over our app's: the certificate marker stays
    const token = await csrf(page);
    await db.pagePost(page, '/admin/post.php', { csrf_token: token, tab: 'oauth', edit_mail_oauth_settings: '1', config_mail_oauth_client_id: app,
        config_mail_oauth_client_secret: 'typed-over-secret', config_mail_oauth_tenant_id: made.before.config_mail_oauth_tenant_id });
    // Stored sealed since ITFlow 26.12.3 (functions/mail_secret.php) - read as ITFlow reads it
    expect(db.php("echo mailSecretOpen(mysqli_fetch_row(mysqli_query($mysqli, 'SELECT config_mail_oauth_client_secret FROM settings WHERE company_id = 1'))[0]);"), 'still the certificate marker').toBe('mit-m365-certificate');

    // Test receiving: through Microsoft Graph, the way the mail parser reads the mailbox (not ITFlow's IMAP test)
    const imap = await db.pagePost(page, '/admin/post.php', { csrf_token: token, tab: 'oauth', test_email_imap: '1' });
    // (the page's own app card also names Microsoft Graph, so look for the test's message itself)
    expect(imap.text, 'the mailbox test went through Graph').toMatch(/Connected through Microsoft Graph to|Microsoft Graph mailbox test failed/);
    // Test the token: ITFlow's own refresh, signed with our certificate (the stand-in refuses the placeholder secret)
    const usesStandIn = db.php("echo defined('MICROSOFT_OAUTH_BASE_URL') && strpos(MICROSOFT_OAUTH_BASE_URL, '127.0.0.1') !== false ? 1 : 0;").trim() === '1';
    if (usesStandIn) {
        const tokenTest = await db.pagePost(page, '/admin/post.php', { csrf_token: token, tab: 'oauth', test_oauth_token_refresh: '1', oauth_provider: 'microsoft_oauth' });
        expect(tokenTest.text, 'the token test passes on the certificate').not.toContain('OAuth token test failed');
    }

    // Connect: catch the trip to Microsoft and read what it asks for
    // (a redirect is followed by the browser itself, so it is read from the request events; anything at Microsoft is stopped)
    let authorize = '';
    page.on('request', (request) => {
        if (request.url().includes('/oauth2/v2.0/authorize')) {
            authorize = request.url();
        }
    });
    await page.route('https://login.microsoftonline.com/**', (route) => route.fulfill({ status: 200, body: 'stopped by the smoke test' }));
    await visit(page, 'admin/settings_mail.php?tab=oauth', errors);
    await page.locator('button[name=oauth_connect_microsoft_mail]').first().click();
    await expect.poll(() => authorize, { message: 'went to Microsoft' }).toContain('/oauth2/v2.0/authorize');
    expect(new URL(authorize).searchParams.get('prompt'), 'pick an account, not admin consent').toBe('select_account');
});

// Our app inside ITFlow's tabs (admin/includes/mit_m365_card.php): with Microsoft 365 picked it is the OAuth tab's "The app" section and
// ITFlow's client ID / secret / tenant fields and redirect address step aside; "Use a different app instead" brings them back; with
// Google picked (before saving) ITFlow's fields are back and our card returns to the top (the app still serves the calendar-only app and sign-in).
test('Admin > Mail: the app is the OAuth tab\'s first section with Microsoft 365, ITFlow\'s fields with Google', async ({ page }) => {
    const errors = watch(page);
    const app = db.val("SELECT setting_value FROM mit_settings WHERE setting_name = 'm365_client_id'");
    test.skip(!app, 'no Microsoft 365 app here');
    const row = db.one('SELECT config_smtp_provider, config_imap_provider, config_mail_oauth_client_id FROM settings WHERE company_id = 1');
    test.skip(row.config_mail_oauth_client_id !== app || ![row.config_smtp_provider, row.config_imap_provider].includes('microsoft_oauth'), 'mail is not on our app here');

    await visit(page, 'admin/settings_mail.php?tab=oauth', errors);
    const ours = page.locator('#tab-oauth #section-mit-m365');
    await expect(ours, 'our app is the OAuth tab\'s first section').toBeVisible();
    await expect(ours).toContainText('Replace certificate');
    await expect(page.locator('#section-oauth-app'), 'ITFlow\'s client ID / secret / tenant step aside').toBeHidden();
    await expect(page.locator('#mailOauthRedirect'), 'and the redirect address (ours registers it)').toBeHidden();
    await expect(page.locator('button[name=oauth_connect_microsoft_mail]'), 'Connect stays').toBeVisible();

    await ours.locator('[data-mit-m365-own]').click();
    await expect(page.locator('#section-oauth-app'), 'Use a different app: ITFlow\'s fields come back').toBeVisible();

    await page.evaluate(() => ['smtp', 'imap'].forEach((s) => {
        const select = document.getElementById(`config_${s}_provider`);
        select.value = 'google_oauth';
        select.dispatchEvent(new Event('change', { bubbles: true }));
    }));
    await expect(page.locator('#section-mit-m365'), 'Google: not in the OAuth tab').toHaveCount(0);
    await expect(page.locator('#section-oauth-app'), 'ITFlow\'s fields for Google').toBeVisible();
    expect(await page.locator('#mitM365').evaluate((el) => !el.hidden && !el.closest('#tab-oauth')), 'our card back on top (the app still in use)').toBe(true);
    await expectClean(page, errors);
});

// Admin > Identity Providers: "Sign in with Microsoft - set up for you" (functions/mit_m365_signin.php, 26.12.5.2). Set up automatically
// signs in with a code (the stand-in answers at once), makes the sign-in app and the Microsoft 365 provider - on, for agents, not
// required - and the card says Ready; the sign-in page then has the button; Remove turns the provider off and offers the setup again.
test('Admin > Identity Providers: Sign in with Microsoft set up automatically, then removed', async ({ page, browser }) => {
    const errors = watch(page);
    test.skip(!db.val("SELECT setting_value FROM mit_settings WHERE setting_name = 'm365_client_id'"), 'no Microsoft 365 app here');
    test.skip(!!db.val("SELECT setting_value FROM mit_settings WHERE setting_name = 'm365_signin_client_id'"), 'sign-in already set up here');
    const before = db.val('SELECT COALESCE(MAX(identity_provider_id), 0) FROM identity_providers');
    const parked = db.val("SELECT GROUP_CONCAT(identity_provider_id) FROM identity_providers WHERE identity_provider_kind = 'microsoft'");
    if (parked) {
        db.exec(`UPDATE identity_providers SET identity_provider_kind = 'zz_parked' WHERE identity_provider_id IN (${parked})`);
    }
    try {
        await visit(page, 'admin/identity_providers.php', errors);
        const card = page.locator('#mitM365SignIn');
        await expect(card).toHaveAttribute('data-mit-m365-signin', 'offer');
        await card.locator('[data-mit-m365-signin-start]').click();
        await expect(card.locator('.js-code'), 'the sign-in code').toHaveText(/MOCK\d+/);
        await page.waitForURL(/identity_providers\.php$/, { timeout: 60000 });
        await expect(page.locator('#mitM365SignIn')).toHaveAttribute('data-mit-m365-signin', 'ready');
        await expect(page.locator('#mitM365SignIn .badge')).toHaveText('Ready');
        await expect(page.locator('[data-mit-m365-signin-provider]')).toContainText('mountaineerit.test');
        const row = db.one(`SELECT * FROM identity_providers WHERE identity_provider_id > ${before} AND identity_provider_kind = 'microsoft'`);
        expect([row.identity_provider_enabled, row.identity_provider_agents, row.identity_provider_contacts, row.identity_provider_required].map(Number), 'on, agents, not required').toEqual([1, 1, 0, 0]);
        expect(row.identity_provider_client_id).toBe(db.val("SELECT setting_value FROM mit_settings WHERE setting_name = 'm365_signin_client_id'"));

        // The sign-in page offers it
        const context = await browser.newContext({ storageState: { cookies: [], origins: [] } });
        const signin = await context.newPage();
        await signin.goto('/login.php');
        await expect(signin.locator('a[href*="login_provider.php?provider="]', { hasText: 'Microsoft' }), 'the sign-in page has the button').toHaveCount(1);
        await context.close();

        // Remove: the provider off, the setup offered again
        await page.goto('/admin/' + await page.locator('[data-mit-m365-signin-remove]').getAttribute('href'));
        await expect(page.locator('#mitM365SignIn')).toHaveAttribute('data-mit-m365-signin', 'offer');
        expect(Number(db.val(`SELECT identity_provider_enabled FROM identity_providers WHERE identity_provider_id = ${row.identity_provider_id}`)), 'turned off').toBe(0);
        await expectClean(page, errors);
    } finally {
        db.exec("DELETE FROM mit_settings WHERE setting_name LIKE 'm365\\_signin\\_%'");
        db.exec(`DELETE FROM identity_providers WHERE identity_provider_id > ${before}`);
        if (parked) {
            db.exec(`UPDATE identity_providers SET identity_provider_kind = 'microsoft' WHERE identity_provider_id IN (${parked})`);
        }
    }
});

// Admin > Integrations > Calendar Sync sets up ITFlow's calendar-only app itself (admin/includes/mit_calendar_sync_card.php - the user's report,
// Dec 18: the page only showed ITFlow's empty fields, the setup lived on Settings > Mail): no calendar app -> "Set up automatically" makes it and
// Calendar Sync uses it with the certificate; an older app -> "Update the app" brings it up to date the same way.
test('Admin > Calendar Sync: the calendar app set up automatically from its own page', async ({ page }) => {
    const errors = watch(page);
    test.skip(!db.val("SELECT setting_value FROM mit_settings WHERE setting_name = 'm365_client_id'"), 'no Microsoft 365 app here');
    const keep = db.one("SELECT config_calendar_sync_microsoft_tenant AS t, config_calendar_sync_microsoft_client_id AS c, config_calendar_sync_microsoft_client_secret AS s FROM settings WHERE company_id = 1");
    const keptCal = db.rows("SELECT setting_name, setting_value FROM mit_settings WHERE setting_name LIKE 'm365\\_cal\\_%'");
    const tenant = db.val("SELECT setting_value FROM mit_settings WHERE setting_name = 'm365_tenant_id'");
    db.exec("DELETE FROM mit_settings WHERE setting_name LIKE 'm365\\_cal\\_%'");
    db.exec("UPDATE settings SET config_calendar_sync_microsoft_tenant = '', config_calendar_sync_microsoft_client_id = '', config_calendar_sync_microsoft_client_secret = '' WHERE company_id = 1");
    const runFlow = async (button) => {
        const card = page.locator('#mitCalendarSyncSetup');
        await expect(card.locator('[data-mit-calendar-sync-start]')).toContainText(button);
        await card.locator('[data-mit-calendar-sync-start]').click();
        await expect(card.locator('.js-code'), 'the sign-in code').toHaveText(/MOCK\d+/);
        await page.waitForURL(/settings_calendar_sync\.php$/, { timeout: 60000 });
        await expect(page.locator('#mitCalendarSyncSetup'), 'Calendar Sync uses our app now').toHaveAttribute('data-mit-calendar-sync-setup', 'ours');
        await expect(page.locator('#mitCalendarSyncSetup .badge')).toHaveText('Ready');
        const calId = db.val("SELECT setting_value FROM mit_settings WHERE setting_name = 'm365_cal_client_id'");
        expect(calId, 'the calendar app was made').toBeTruthy();
        const now = db.one("SELECT config_calendar_sync_microsoft_tenant AS t, config_calendar_sync_microsoft_client_id AS c, config_calendar_sync_microsoft_client_secret AS s FROM settings WHERE company_id = 1");
        expect([now.t, now.c], 'its tenant and client id filled in').toEqual([tenant, calId]);
        expect(now.s, 'a sealed certificate marker, no secret typed').toBeTruthy();
        await expect(page.locator('input[name="config_calendar_sync_microsoft_client_id"]'), 'shown in ITFlow\'s field').toHaveValue(calId);
    };
    try {
        await visit(page, 'admin/settings_calendar_sync.php', errors);
        await expect(page.locator('#mitCalendarSyncSetup')).toHaveAttribute('data-mit-calendar-sync-setup', 'make');
        await runFlow('Set up automatically');

        // An app from before Calendar Sync (permissions 2) - not used until updated
        db.exec("UPDATE mit_settings SET setting_value = '2' WHERE setting_name = 'm365_cal_permissions_version'");
        db.exec("UPDATE settings SET config_calendar_sync_microsoft_tenant = '', config_calendar_sync_microsoft_client_id = '', config_calendar_sync_microsoft_client_secret = '' WHERE company_id = 1");
        await visit(page, 'admin/settings_calendar_sync.php', errors);
        await expect(page.locator('#mitCalendarSyncSetup')).toHaveAttribute('data-mit-calendar-sync-setup', 'update');
        await runFlow('Update the app');
        await expectClean(page, errors);
    } finally {
        db.exec("DELETE FROM mit_settings WHERE setting_name LIKE 'm365\\_cal\\_%'");
        for (const row of keptCal) {
            db.exec(`INSERT INTO mit_settings SET setting_name = ${db.q(row.setting_name)}, setting_value = ${db.q(row.setting_value)}`);
        }
        db.exec(`UPDATE settings SET config_calendar_sync_microsoft_tenant = ${db.q(keep.t || '')}, config_calendar_sync_microsoft_client_id = ${db.q(keep.c || '')},
            config_calendar_sync_microsoft_client_secret = ${db.q(keep.s || '')} WHERE company_id = 1`);
    }
});

