// Ticket parts and invoice lines ordered, through the real windows and handlers, with the stock ledger checked underneath:
//  - a Technician adds a part from stock in ITFlow's Parts window (26.12.12 - the shelf is taken when billed, so still 5) - without Sales edit
//    not asked for our cost, which comes from the product -, and a part to order (our Comes from) goes on To Order and, removed again, comes off it;
//  - an invoice line that took stock is sent to procurement from the invoice ("Send to procurement" window - onto ITFlow 26.12's
//    To Order): the quantity is capped at the line, a second send has nothing left; received on ITFlow's Receiving with our
//    "Fill in each asset's details" (ITFlow's asset window opens for the new asset); the stock goes back exactly once - not again
//    when the line is removed or the invoice cancelled afterwards.
// Makes its own ticket / products / invoices and removes them.

const { test, expect } = require('@playwright/test');
const { watch, visit, openModal, fillForm, submit, flash, expectClean, csrf } = require('./helpers');
const db = require('./mitdb');
const fs = require('fs');
const path = require('path');

test.describe.configure({ mode: 'serial' });

const CLIENT = 1;
const VENDOR = Number(db.val('SELECT vendor_id FROM vendors WHERE vendor_client_id = 0 AND vendor_archived_at IS NULL ORDER BY vendor_id LIMIT 1'));
const made = { ticket: 0, products: [], invoices: [], pos: [], assets: [] };
const onHand = (pid) => Number(db.val(`SELECT COALESCE(SUM(stock_qty), 0) FROM product_stock WHERE stock_product_id = ${pid}`));
const techState = path.join(__dirname, '.auth', 'tech.json');

function product(name, stock) {
    const id = db.insert(`INSERT INTO products SET product_name = ${db.q(name)}, product_price = 120, product_cost = 70, product_type = 'product', product_track_stock = 1,
        product_currency_code = 'USD', product_tax_id = 0, product_category_id = 0`);
    made.products.push(id);
    if (stock) {
        db.php(`productStockMove(${id}, ${stock}, 'received', ['note' => 'Smoke 63']);`);
    }
    return id;
}

test.beforeAll(() => {
    const n = Number(db.val('SELECT COALESCE(MAX(ticket_number), 0) + 1 FROM tickets'));
    made.ticket = db.insert(`INSERT INTO tickets SET ticket_prefix = 'TCK-', ticket_number = ${n}, ticket_subject = 'Smoke 63 parts', ticket_details = 'x', ticket_priority = 'Low',
        ticket_status = 1, ticket_client_id = ${CLIENT}, ticket_created_by = 1`);
});

test.afterAll(() => {
    db.exec(`DELETE FROM order_items WHERE order_item_id IN (SELECT order_item_id FROM mit_order_item_links WHERE ticket_id = ${made.ticket}) OR order_item_name LIKE 'Smoke 63%'`);
    for (const id of made.pos) {
        db.exec(`DELETE FROM logs WHERE log_type = 'Purchase Order' AND log_entity_id = ${id}; DELETE FROM purchase_orders WHERE po_id = ${id}`);
    }
    for (const id of made.assets) {
        db.exec(`DELETE FROM ticket_assets WHERE asset_id = ${id}; DELETE FROM asset_interfaces WHERE interface_asset_id = ${id}; DELETE FROM asset_history WHERE asset_history_asset_id = ${id};
            DELETE FROM assets WHERE asset_id = ${id}`);
    }
    for (const id of made.invoices) {
        db.exec(`DELETE FROM invoice_items WHERE item_invoice_id = ${id}; DELETE FROM history WHERE history_invoice_id = ${id}; DELETE FROM invoices WHERE invoice_id = ${id}`);
    }
    db.exec(`DELETE FROM ticket_parts WHERE ticket_part_ticket_id = ${made.ticket}; DELETE FROM ticket_replies WHERE ticket_reply_ticket_id = ${made.ticket};
        DELETE FROM ticket_history WHERE ticket_history_ticket_id = ${made.ticket}; DELETE FROM tickets WHERE ticket_id = ${made.ticket}`);
    for (const id of made.products) {
        db.exec(`DELETE FROM product_stock WHERE stock_product_id = ${id}; DELETE FROM products WHERE product_id = ${id}`);
    }
});

test('Technician: part from stock in ITFlow\'s window (shelf taken when billed), a to-order part on To Order and off it when removed', async ({ browser }) => {
    test.skip(!fs.existsSync(techState), 'no technician login');
    const context = await browser.newContext({ storageState: techState });
    const page = await context.newPage();
    const errors = watch(page);
    const ssd = product('Smoke 63 SSD', 5);
    await visit(page, `agent/ticket.php?ticket_id=${made.ticket}`, errors);
    // ITFlow's Technician role has Sales edit - taken down to Sales view while the window opens, so our cost must stay out of it
    const sales = `user_role_id = 2 AND module_id = (SELECT module_id FROM modules WHERE module_name = 'module_sales')`;
    const salesBefore = db.val(`SELECT user_role_permission_level FROM user_role_permissions WHERE ${sales}`);
    let modal;
    try {
        db.exec(`UPDATE user_role_permissions SET user_role_permission_level = 1 WHERE ${sales}`);
        modal = await openModal(page, `modals/ticket/ticket_part.php?ticket_id=${made.ticket}`, 'lg');
        await expect(modal.locator('[data-mit-part-source]'), 'our Comes from in ITFlow\'s window').toHaveCount(1);
        await expect(modal.locator('[data-mit-part-cost]'), 'a Technician without Sales edit is not asked for our cost').toHaveCount(0);
    } finally {
        if (salesBefore !== null && salesBefore !== undefined && salesBefore !== '') {
            db.exec(`UPDATE user_role_permissions SET user_role_permission_level = ${Number(salesBefore)} WHERE ${sales}`);
        }
    }
    await fillForm(modal, { product_id: String(ssd), name: 'Smoke 63 SSD', quantity: '2' });
    await submit(modal, 'ticket_part_save');
    const part = db.one(`SELECT p.ticket_part_id, x.source, x.unit_cost FROM ticket_parts p LEFT JOIN mit_ticket_part_extras x ON x.ticket_part_id = p.ticket_part_id
        WHERE p.ticket_part_ticket_id = ${made.ticket} AND p.ticket_part_name = 'Smoke 63 SSD'`);
    expect(part, 'the part saved').toBeTruthy();
    expect([part.source, Number(part.unit_cost)], "from stock, the product's cost kept as ours").toEqual(['stock', 70]);
    expect(onHand(ssd), 'nothing off the shelf until it is billed (ITFlow\'s)').toBe(5);

    // A part to order, then removed with ITFlow's Remove: its item comes off To Order
    modal = await openModal(page, `modals/ticket/ticket_part.php?ticket_id=${made.ticket}`, 'lg');
    if (Number(salesBefore) >= 2) {
        await expect(modal.locator('[data-mit-part-cost]'), 'with Sales edit back, our cost is asked for').toHaveCount(1);
    }
    await fillForm(modal, { product_id: '0', name: 'Smoke 63 dock', quantity: '1' });
    await modal.locator('label[for="mitPartSourceOrder"]').click();
    await submit(modal, 'ticket_part_save');
    const order = db.one(`SELECT p.ticket_part_id, x.order_item_id FROM ticket_parts p JOIN mit_ticket_part_extras x ON x.ticket_part_id = p.ticket_part_id
        WHERE p.ticket_part_ticket_id = ${made.ticket} AND p.ticket_part_name = 'Smoke 63 dock'`);
    expect(db.val(`SELECT order_item_status FROM order_items WHERE order_item_id = ${order.order_item_id}`), 'on To Order').toBe('waiting');
    const token = await csrf(page);
    await db.pageGet(page, `post.php?ticket_part_delete=${order.ticket_part_id}&csrf_token=${encodeURIComponent(token)}`);
    expect(db.val(`SELECT COUNT(*) FROM ticket_parts WHERE ticket_part_id = ${order.ticket_part_id}`), 'removed').toBe('0');
    expect(db.val(`SELECT order_item_status FROM order_items WHERE order_item_id = ${order.order_item_id}`), 'removed part: item cancelled').toBe('cancelled');
    await expectClean(page, errors);
    await context.close();
});

test('invoice line to procurement: capped, received with the asset window, stock back exactly once', async ({ page }) => {
    const errors = watch(page);
    const nas = product('Smoke 63 NAS', 5);
    const invoiceId = Number(db.php(`$id = billingInvoiceCreate(${CLIENT}, date('Y-m-d'), 0, 'Smoke 63', 'Smoke');
        billingItemSave('invoice', $id, ['name' => 'Smoke 63 NAS', 'qty' => '2', 'price' => '120', 'tax_id' => 0, 'product_id' => ${nas}], 0, $e); billingRecalc('invoice', $id); echo $id;`).trim());
    made.invoices.push(invoiceId);
    expect(onHand(nas), 'the invoice line took 2').toBe(3);
    const lineId = db.val(`SELECT item_id FROM invoice_items WHERE item_invoice_id = ${invoiceId}`);
    await visit(page, `agent/invoice.php?invoice_id=${invoiceId}`, errors);
    await expect(page.locator('a[data-modal-url*="mit_procurement/from_invoice.php"]'), "the invoice's menu has Send to procurement").not.toHaveCount(0);
    let modal = await openModal(page, `modals/mit_procurement/from_invoice.php?invoice_id=${invoiceId}`, 'lg');
    await fillForm(modal, { [`lines[${lineId}][send]`]: true, [`lines[${lineId}][qty]`]: '5', [`lines[${lineId}][cost]`]: '80', [`lines[${lineId}][vendor_id]`]: String(VENDOR) });
    await submit(modal, 'mit_proc_from_invoice');
    const item = db.one(`SELECT o.order_item_id AS item_id, order_item_quantity AS quantity, order_item_cost AS unit_cost, order_item_product_id AS product_id, order_item_status AS status
        FROM order_items o JOIN mit_order_item_links links ON links.order_item_id = o.order_item_id WHERE links.invoice_id = ${invoiceId}`);
    expect([Number(item.quantity), Number(item.unit_cost), Number(item.product_id), item.status], 'capped at the line (2)').toEqual([2, 80, nas, 'waiting']);
    const token = await csrf(page);
    await db.pagePost(page, 'post.php', { csrf_token: token, mit_proc_from_invoice: '1', invoice_id: String(invoiceId), [`lines[${lineId}][send]`]: '1', [`lines[${lineId}][qty]`]: '1', [`lines[${lineId}][cost]`]: '80' });
    expect(Number(db.val(`SELECT COUNT(*) FROM mit_order_item_links WHERE invoice_id = ${invoiceId}`)), 'nothing left to send').toBe(1);

    // ITFlow's PO, ordered, received on ITFlow's Receiving with our asset window
    const r = await db.pagePost(page, 'post.php', { csrf_token: token, po_create: '1', vendor: String(VENDOR), 'order_item_ids[]': [item.item_id] });
    const po = Number(new URL(r.url).searchParams.get('po_id'));
    expect(po, 'PO made').toBeGreaterThan(0);
    made.pos.push(po);
    db.exec(`UPDATE purchase_orders SET po_status = 'ordered', po_order_date = CURDATE() WHERE po_id = ${po}`);
    await visit(page, `agent/receiving.php?po_id=${po}`, errors);
    const row = page.locator('form[data-receiving] tr[data-receiving-line]', { hasText: 'Smoke 63 NAS' });
    await row.locator('input[name$="[qty]"]').fill('2');
    await row.locator('textarea[name$="[serials]"]').fill('NAS-1\nNAS-2');
    await row.locator('select[name$="[asset_type]"]').selectOption({ index: 1 });
    const form = page.locator('form[data-receiving]');
    await expect(form.locator('[data-mit-review]'), 'our "Fill in each asset\'s details", ticked').toBeChecked();
    await submit(form, 'po_receive');
    expect(page.url(), 'back on Receiving with the assets to review').toMatch(/receiving\.php\?.*mit_review_assets=\d+(,\d+)*/);
    const assets = db.rows(`SELECT asset_id, asset_serial FROM assets WHERE asset_purchase_reference = (SELECT CONCAT(po_prefix, po_number) FROM purchase_orders WHERE po_id = ${po})`);
    made.assets.push(...assets.map((a) => a.asset_id));
    expect(assets.map((a) => a.asset_serial).sort(), 'two assets with serials').toEqual(['NAS-1', 'NAS-2']);
    await expect(page.locator('.modal.show form'), "ITFlow's asset window opens for the first one").toHaveCount(1, { timeout: 10000 });
    await expect(page.locator('.modal.show')).toContainText('Smoke 63 NAS');
    await expect(page.locator('.modal.show [data-mit-review-step]'), 'says which of the new assets').toContainText('1 of 2');
    expect(Number(db.val(`SELECT asset_invoice_id FROM assets WHERE asset_id = ${assets[0].asset_id}`)), 'asset tied to the invoice it was sold on').toBe(invoiceId);

    expect(onHand(nas), 'received for the invoice: the 2 it took go back').toBe(5);
    await visit(page, `agent/invoice.php?invoice_id=${invoiceId}`, errors);
    await expect(page.locator('.alert:has(i.fa-truck-loading)'), 'the invoice says how much of what was ordered came in').toContainText('2 of 2 received');
    expect(Number(db.val(`SELECT item_product_id FROM invoice_items WHERE item_id = ${lineId}`)), 'line no longer moves stock').toBe(0);
    // Removing the line, then cancelling the invoice: nothing comes back a second time
    await visit(page, `agent/invoice.php?invoice_id=${invoiceId}`, errors);
    const t2 = await csrf(page);
    await db.pageGet(page, `post.php?billing_item_delete=${lineId}&type=invoice&doc_id=${invoiceId}&csrf_token=${encodeURIComponent(t2)}`);
    expect(Number(db.val(`SELECT COUNT(*) FROM invoice_items WHERE item_id = ${lineId}`)), 'line removed').toBe(0);
    expect(onHand(nas), 'line removed: stock not returned again').toBe(5);
    await db.pageGet(page, `post.php?cancel_invoice=${invoiceId}&csrf_token=${encodeURIComponent(t2)}`);
    expect(onHand(nas), 'invoice cancelled: stock not returned again').toBe(5);
});

test('deleting a ticket takes its unbilled parts and leaves the shelf as it was (nothing was taken)', async ({ page }) => {
    const errors = watch(page);
    const ram = product('Smoke 63 RAM', 4);
    const n = Number(db.val('SELECT COALESCE(MAX(ticket_number), 0) + 1 FROM tickets'));
    const ticket = db.insert(`INSERT INTO tickets SET ticket_prefix = 'TCK-', ticket_number = ${n}, ticket_subject = 'Smoke 63 delete', ticket_details = 'x', ticket_priority = 'Low',
        ticket_status = 1, ticket_client_id = ${CLIENT}, ticket_created_by = 1`);
    await visit(page, `agent/ticket.php?ticket_id=${ticket}`, errors);
    const token = await csrf(page);
    await db.pagePost(page, 'post.php', { csrf_token: token, ticket_part_save: '1', ticket_id: String(ticket), product_id: String(ram), name: 'Smoke 63 RAM',
        quantity: '3', price: '50', mit_part_present: '1', mit_part_source: 'stock' });
    expect(Number(db.val(`SELECT COUNT(*) FROM ticket_parts WHERE ticket_part_ticket_id = ${ticket}`)), 'the part added').toBe(1);
    expect(onHand(ram), 'not billed: still 4 on the shelf').toBe(4);
    await db.pageGet(page, `post.php?delete_ticket=${ticket}&csrf_token=${encodeURIComponent(token)}`);
    const gone = db.val(`SELECT COUNT(*) FROM tickets WHERE ticket_id = ${ticket}`) === '0';
    if (!gone) {
        db.exec(`DELETE FROM ticket_parts WHERE ticket_part_ticket_id = ${ticket}; DELETE FROM ticket_history WHERE ticket_history_ticket_id = ${ticket}; DELETE FROM tickets WHERE ticket_id = ${ticket}`);
    }
    expect(gone, 'ticket deleted').toBe(true);
    expect(onHand(ram), 'nothing put back that was never taken').toBe(4);
});


test('the Purchasing menu (ITFlow\'s), and a project page shows what is ordered for it', async ({ page }) => {
    const errors = watch(page);
    const project = db.insert(`INSERT INTO projects SET project_name = 'Smoke 63 project', project_client_id = ${CLIENT}, project_due = DATE_ADD(CURDATE(), INTERVAL 30 DAY)`);
    const item = db.insert(`INSERT INTO order_items SET order_item_source = 'manual', order_item_client_id = ${CLIENT}, order_item_name = 'Smoke 63 project switch',
        order_item_quantity = 2, order_item_cost = 150, order_item_vendor_id = ${VENDOR}, order_item_status = 'waiting', order_item_created_by = 1`);
    db.exec(`INSERT INTO mit_order_item_links SET order_item_id = ${item}, source = 'manual', project_id = ${project}`);
    try {
        await visit(page, `agent/project.php?project_id=${project}`, errors);
        await expect(page.locator('.app-sidebar a[href="/agent/to_order.php"]'), 'side menu: Purchasing').toHaveCount(1);
        for (const file of ['mit_procurement.php', 'mit_purchase_orders.php', 'mit_receiving.php']) {
            await expect(page.locator(`.app-sidebar a[href="/agent/${file}"]`), `our old ${file} is gone from the menu`).toHaveCount(0);
        }
        const card = page.locator('.card:has(.card-title i.fa-file-signature)');
        await expect(card, "the project's Purchase orders card").toHaveCount(1);
        await expect(card).toContainText('300.00');
        await expectClean(page, errors);
    } finally {
        db.exec(`DELETE FROM order_items WHERE order_item_id = ${item}; DELETE FROM projects WHERE project_id = ${project}`);
    }
});

test('deleting a client (in ITFlow or through the API) takes its tickets\' parts and leaves the shelf as it was', async ({ page }) => {
    const errors = watch(page);
    const keys = [];
    try {
        for (const via of ['page', 'api']) {
            const cpu = product(`Smoke 63 CPU ${via}`, 5);
            const client = db.insert(`INSERT INTO clients SET client_name = 'Smoke 63 client ${via} ${Date.now()}', client_currency_code = 'USD'`);
            const n = Number(db.val('SELECT COALESCE(MAX(ticket_number), 0) + 1 FROM tickets'));
            const ticket = db.insert(`INSERT INTO tickets SET ticket_prefix = 'TCK-', ticket_number = ${n}, ticket_subject = 'Smoke 63 client delete', ticket_details = 'x',
                ticket_priority = 'Low', ticket_status = 1, ticket_client_id = ${client}, ticket_created_by = 1`);
            await visit(page, `agent/ticket.php?ticket_id=${ticket}`, errors);
            const token = await csrf(page);
            await db.pagePost(page, 'post.php', { csrf_token: token, ticket_part_save: '1', ticket_id: String(ticket), product_id: String(cpu), name: `Smoke 63 CPU ${via}`,
                quantity: '2', price: '300', mit_part_present: '1', mit_part_source: 'stock' });
            expect(Number(db.val(`SELECT COUNT(*) FROM ticket_parts WHERE ticket_part_ticket_id = ${ticket}`)), 'the part added').toBe(1);
            expect(onHand(cpu), 'not billed: nothing taken from the shelf').toBe(5);
            db.exec(`UPDATE clients SET client_archived_at = NOW() WHERE client_id = ${client}`);
            if (via === 'page') {
                await db.pageGet(page, `post.php?delete_client=${client}&csrf_token=${encodeURIComponent(token)}`);
            } else {
                const secret = require('crypto').randomBytes(16).toString('hex');
                keys.push(db.insert(`INSERT INTO api_keys SET api_key_name = 'Smoke 63', api_key_secret = '${secret}', api_key_decrypt_hash = '',
                    api_key_expire = DATE_ADD(CURDATE(), INTERVAL 1 DAY), api_key_user_id = 1`));
                await page.evaluate(async ({ secret, client }) => {
                    await fetch('/api/v1/clients/delete.php', { method: 'POST', headers: { 'X-API-Key': secret, 'Content-Type': 'application/json' }, body: JSON.stringify({ client_id: client }) });
                }, { secret, client });
            }
            const gone = db.val(`SELECT COUNT(*) FROM clients WHERE client_id = ${client}`) === '0';
            if (!gone) {
                db.exec(`DELETE FROM ticket_parts WHERE ticket_part_ticket_id = ${ticket}; DELETE FROM tickets WHERE ticket_id = ${ticket}; DELETE FROM clients WHERE client_id = ${client}`);
            }
            expect(gone, `client deleted (${via})`).toBe(true);
            expect(Number(db.val(`SELECT COUNT(*) FROM ticket_parts WHERE ticket_part_ticket_id = ${ticket}`)), `its parts went with it (${via})`).toBe(0);
            expect(onHand(cpu), `nothing put back that was never taken (${via})`).toBe(5);
        }
    } finally {
        for (const id of keys) {
            db.exec(`DELETE FROM api_keys WHERE api_key_id = ${id}`);
        }
    }
});
