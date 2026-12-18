// Shared steps for the smoke tests.

const { expect } = require('@playwright/test');

// What PHP prints when something is wrong (display_errors on a test install)
const PHP_ERROR = /Fatal error|Parse error|Uncaught|Warning:|Notice:|Deprecated:|mysqli_sql_exception|Stack trace:/;

// A name nobody else uses, so the tests find - and tidy up - only their own records
function smokeName(what) {
    return `Smoke test ${what} ${new Date().toISOString().replace(/\D/g, '').slice(0, 14)}`;
}

// Collect JavaScript errors on a page; check them with expectClean()
function watch(page) {
    const errors = [];
    page.on('pageerror', (e) => errors.push(e.message));
    return errors;
}

async function expectClean(page, errors = []) {
    const text = await page.locator('body').innerText().catch(() => '');
    const php = PHP_ERROR.exec(text);
    expect(php ? text.slice(Math.max(0, php.index - 100), php.index + 300) : '', `PHP error on ${page.url()}`).toBe('');
    expect(errors, `JavaScript errors on ${page.url()}`).toEqual([]);
}

// Open a page and check it loaded cleanly, logged in
async function visit(page, url, errors = []) {
    const response = await page.goto(url);
    expect(response.status(), `HTTP status of ${url}`).toBeLessThan(400);
    expect(page.url(), `${url} sent us to the login page`).not.toMatch(/\/login\.php/);
    await expectClean(page, errors);
    return response;
}

// The session's CSRF token, from any form or link on the page
async function csrf(page) {
    const token = await page.evaluate(() => {
        const input = document.querySelector('input[name=csrf_token]');
        if (input && input.value) {
            return input.value;
        }
        const link = document.querySelector('a[href*="csrf_token="]');
        if (link) {
            return new URL(link.href).searchParams.get('csrf_token');
        }
        // ITFlow 26.12.8 dropped the top bar's ticket form - the bell and the vault window carry it as data-csrf
        const holder = document.querySelector('[data-csrf]');
        return holder ? holder.getAttribute('data-csrf') : '';
    });
    expect(token, 'CSRF token on the page').toBeTruthy();
    return token;
}

// Open one of ITFlow's ajax modals the way its buttons do, and wait for its form
async function openModal(page, url, size = '') {
    await page.evaluate(([url, size]) => {
        const button = document.createElement('button');
        button.className = 'ajax-modal d-none';
        button.dataset.modalUrl = url;
        if (size) {
            button.dataset.modalSize = size;
        }
        document.body.appendChild(button);
        button.click();
    }, [url, size]);
    const modal = page.locator('.modal.show').last();
    await modal.locator('form').first().waitFor({ state: 'attached' });
    await page.waitForTimeout(300); // select2 / TinyMCE settle
    await expectClean(page);
    return modal;
}

/*
 * Fill form fields by name, inside `scope` (a form or modal locator). Works
 * on selects hidden behind select2 and on TinyMCE editors. Values: string,
 * array (multi-select) or boolean (checkbox / radio by value).
 */
async function fillForm(scope, values) {
    await scope.evaluate((root, values) => {
        for (const [name, value] of Object.entries(values)) {
            const fields = root.querySelectorAll(`[name="${name}"]`);
            if (!fields.length) {
                throw new Error(`No field named ${name}`);
            }
            for (const field of fields) {
                if (field.type === 'radio') {
                    field.checked = field.value === String(value);
                } else if (field.type === 'checkbox') {
                    field.checked = !!value;
                } else if (field.multiple) {
                    for (const option of field.options) {
                        option.selected = value.map(String).includes(option.value);
                    }
                } else {
                    if (field.disabled) {
                        continue;
                    }
                    field.value = String(value);
                    if (field.tagName === 'TEXTAREA' && window.tinymce && field.id && window.tinymce.get(field.id)) {
                        window.tinymce.get(field.id).setContent(String(value));
                    }
                }
                field.dispatchEvent(new Event('change', { bubbles: true }));
            }
        }
    }, values);
}

// What to wait for once a form is sent: on ITFlow's live ticket page (agent/js/ticket_live.js) the page drawn
// again in place (or the page it went to instead), elsewhere the next page. Await it before sending, then await .done:
//   const wait = await sent(page); <send>; await wait.done;
async function sent(page) {
    // ticket_live.js fires ticket:refreshed once the page is drawn again, its message shown
    const live = await page.evaluate(() => {
        if (!window.itflowLive) {
            return false;
        }
        window.smokeLiveDrawn = false;
        document.addEventListener('ticket:refreshed', () => { window.smokeLiveDrawn = true; }, { once: true });
        return true;
    });
    const done = live
        ? Promise.race([
            page.waitForNavigation(),
            // Never rejects - a page that goes elsewhere instead takes its context with it
            page.waitForFunction(() => window.smokeLiveDrawn === true, null, { timeout: 0 }).catch(() => new Promise(() => {})),
        ])
        : page.waitForNavigation();
    return { done };
}

// Submit with the named button and wait for the redirect back - or, on ITFlow 26.12.12's ticket page, which sends its forms without
// leaving it (agent/js/ticket_live.js), for the page drawn again (sent())
async function submit(scope, buttonName) {
    const page = scope.page();
    const { done } = await sent(page);
    await Promise.all([
        done,
        scope.evaluate((root, name) => {
            if (window.tinymce) {
                window.tinymce.triggerSave();
            }
            const button = root.querySelector(`button[name="${name}"], input[type=submit][name="${name}"]`);
            if (!button) {
                throw new Error(`No submit button named ${name}`);
            }
            // Say which field the browser would stop on, rather than wait for a page that never comes
            const invalid = [...button.form.elements].filter((field) => field.willValidate && !field.checkValidity());
            if (invalid.length) {
                throw new Error('The form would not send: ' + invalid.map((field) => `${field.name} (${field.validationMessage})`).join(', '));
            }
            button.form.requestSubmit(button);
        }, buttonName),
    ]);
    await expectClean(page);
}

// The message ITFlow showed after the last action
async function flash(page) {
    return (await page.locator('.toast-body, .alert:not([data-remote-images-note])').allInnerTexts()).join(' | ').replace(/\s+/g, ' ');
}

// A GET action link (archive, delete...) with the session's token, read from the page `from`
async function action(page, query, from) {
    await page.goto(from);
    const token = await csrf(page);
    const response = await page.goto(`agent/post.php?${query}&csrf_token=${encodeURIComponent(token)}`);
    expect(response.status()).toBeLessThan(400);
    await expectClean(page);
}

// Ask one of the JSON endpoints from inside the page, as its own scripts do
async function fetchText(page, url) {
    return page.evaluate(async (url) => {
        const response = await fetch(url, { credentials: 'same-origin' });
        return { status: response.status, text: await response.text() };
    }, new URL(url, page.url().replace(/[^/]*$/, '')).href);
}

async function getJson(page, url) {
    const { status, text } = await fetchText(page, url);
    expect(status, `HTTP status of ${url}`).toBe(200);
    expect(text, `PHP error in ${url}`).not.toMatch(PHP_ERROR);
    return JSON.parse(text);
}

// Empty a time field as a person deleting it would (fill('') focuses it after, and js/mit_time_inputs.js then starts it from now)
async function clearTime(locator) {
    await locator.evaluate((el) => {
        el.value = '';
        el.dispatchEvent(new Event('input', { bubbles: true }));
        el.dispatchEvent(new Event('change', { bubbles: true }));
    });
}

/*
 * Is one of our features switched on, by the install's own function (mitProcOn, mitTsOn ...)? A test skips only when it
 * is off - an element of ours missing while it is on is a lost hook, and must fail (Nov 23: skips hid lost hooks).
 */
function featureOn(fn) {
    if (!/^mit[A-Za-z]+$/.test(fn)) {
        throw new Error('featureOn takes one of our function names');
    }
    return require('./mitdb').php(`echo function_exists('${fn}') && ${fn}() ? 1 : 0;`).trim().endsWith('1');
}

module.exports = { featureOn, PHP_ERROR, clearTime, smokeName, watch, expectClean, visit, csrf, openModal, fillForm, submit, sent, flash, action, fetchText, getJson };
