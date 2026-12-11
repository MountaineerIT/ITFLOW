// Recurring invoices "Kept as a draft" (functions/mit_recurring_drafts.php, 26.12.10.1 - ITFlow 26.12.10 emails every invoice a recurring
// invoice makes): the Edit window's "Each invoice" choice is saved and the page's Sending line says the invoices are made as drafts.
// The making itself (ITFlow's recurringInvoiceGenerate) is in tests/scenarios/scenario-recurring-drafts.php. Makes its own recurring invoice.
const { test, expect } = require('@playwright/test');
const { watch, expectClean, visit, openModal, submit, flash } = require('./helpers');
const db = require('./mitdb');

test('a recurring invoice can keep each invoice as a draft', async ({ page }) => {
    const errors = watch(page);
    const client = Number(db.val("SELECT client_id FROM clients WHERE client_archived_at IS NULL AND client_lead = 0 ORDER BY client_id LIMIT 1"));
    const category = Number(db.val("SELECT category_id FROM categories WHERE category_type = 'Income' AND category_archived_at IS NULL ORDER BY category_id LIMIT 1"));
    const rn = Number(db.val('SELECT COALESCE(MAX(recurring_invoice_number), 0) + 1 FROM recurring_invoices'));
    const id = db.insert(`INSERT INTO recurring_invoices SET recurring_invoice_prefix = 'REC-', recurring_invoice_number = ${rn}, recurring_invoice_scope = 'Smoke 48 draft',
        recurring_invoice_frequency = 'month', recurring_invoice_next_date = CURDATE() + INTERVAL 1 MONTH, recurring_invoice_anchor_day = 1, recurring_invoice_status = 1,
        recurring_invoice_discount_amount = 0, recurring_invoice_amount = 0, recurring_invoice_currency_code = 'USD', recurring_invoice_category_id = ${category},
        recurring_invoice_quote_id = 0, recurring_invoice_client_id = ${client}`);
    try {
        await visit(page, `agent/recurring_invoice.php?client_id=${client}&recurring_invoice_id=${id}`, errors);
        await expect(page.locator('[data-mit-recurring-draft-why]')).toHaveCount(db.val("SELECT setting_value FROM mit_settings WHERE setting_name = 'qbo_refresh_token'") ? 1 : 0);
        const modal = await openModal(page, `modals/recurring_invoice/recurring_invoice_edit.php?id=${id}`, 'lg');
        const pick = modal.locator('[data-mit-recurring-draft] select[name="mit_keep_draft"]');
        await expect(pick).toHaveValue('0');
        await pick.selectOption('1');
        await submit(modal, 'edit_recurring_invoice');
        expect(Number(db.val(`SELECT COUNT(*) FROM mit_recurring_invoice_drafts WHERE recurring_invoice_id = ${id}`))).toBe(1);
        await visit(page, `agent/recurring_invoice.php?client_id=${client}&recurring_invoice_id=${id}`, errors);
        await expect(page.locator('[data-mit-recurring-draft-why]')).toContainText('draft');
        await expectClean(page, errors);
    } finally {
        db.exec(`DELETE FROM history WHERE history_recurring_invoice_id = ${id}`);
        db.exec(`DELETE FROM recurring_invoices WHERE recurring_invoice_id = ${id}`);
    }
});
