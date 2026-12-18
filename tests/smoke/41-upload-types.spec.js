// More kinds of file for tickets and a client's Files (functions/mit_upload_types.php, 26.12.12.4 - the user's report: a .m4a couldn't be
// uploaded into Files). An .m4a goes into Files through Upload Files and onto a ticket through the reply box; a web page (.html) is still
// turned away. Everything made is removed afterwards.
const { test, expect } = require('@playwright/test');
const { watch, visit, openModal, fillForm, sent, expectClean } = require('./helpers');
const { sql, one, deleteTickets, makeTicket } = require('./t2db');

const audio = { name: 'ZZ voice memo.m4a', mimeType: 'audio/mp4', buffer: Buffer.from('\x00\x00\x00\x18ftypM4A \x00\x00\x02\x00M4A isomiso2') };

test('an .m4a uploads into Files, a web page does not', async ({ page }) => {
    const errors = watch(page);
    try {
        await visit(page, 'agent/files.php?client_id=1', errors);
        const modal = await openModal(page, 'modals/file/file_upload.php?client_id=1', 'lg');
        await expect(modal.locator('[data-upload-input]'), 'the picker offers .m4a').toHaveAttribute('accept', /\.m4a(,|$)/);
        await modal.locator('[data-upload-input]').setInputFiles([audio, { name: 'ZZ page.html', mimeType: 'text/html', buffer: Buffer.from('<p>hi</p>') }]);
        const done = page.waitForResponse((r) => r.url().includes('/agent/post.php') && r.request().method() === 'POST');
        await modal.locator('[data-upload-submit]').click();
        await done;
        await expect.poll(() => one("SELECT COUNT(*) FROM files WHERE file_client_id = 1 AND file_name = 'ZZ voice memo.m4a' AND file_ext = 'm4a'"), { timeout: 10000 }).toBe('1');
        expect(one("SELECT COUNT(*) FROM files WHERE file_client_id = 1 AND file_name LIKE 'ZZ page%'"), 'the web page was turned away').toBe('0');
    } finally {
        sql("DELETE FROM files WHERE file_client_id = 1 AND (file_name LIKE 'ZZ voice memo%' OR file_name LIKE 'ZZ page%')");
    }
    expect(errors).toEqual([]);
});

test('an .m4a attaches to a ticket reply', async ({ page }) => {
    const errors = watch(page);
    const ticket = makeTicket({ subject: `ZZ upload types ${Date.now() % 100000}`, client: 1 });
    try {
        await visit(page, `agent/ticket.php?client_id=1&ticket_id=${ticket}`, errors);
        await expect(page.locator('#ticket_reply_attachments'), 'the reply box offers .m4a').toHaveAttribute('accept', /\.m4a(,|$)/);
        await page.click('label[for=public_reply_type_opt0]');
        await page.locator('#replyComposer.show').waitFor();
        const form = page.locator('form:has(#replyComposer)');
        await page.locator('#ticket_reply_attachments').setInputFiles(audio);
        await fillForm(form, { ticket_reply: 'Voice memo attached' });
        const wait = await sent(page);
        await Promise.all([wait.done, form.evaluate((f) => {
            window.tinymce && window.tinymce.triggerSave();
            f.dataset.noTimeOk = '1';
            f.requestSubmit(f.querySelector('#ticket_add_reply'));
        })]);
        await expect.poll(() => one(`SELECT COUNT(*) FROM ticket_attachments WHERE ticket_attachment_ticket_id = ${ticket} AND ticket_attachment_name = 'ZZ voice memo.m4a'`), { timeout: 10000 }).toBe('1');
        await expectClean(page, errors);
    } finally {
        deleteTickets([ticket]);
    }
});
