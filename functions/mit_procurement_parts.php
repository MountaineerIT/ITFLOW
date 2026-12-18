<?php

/*
 * Mountaineer IT - procurement part 2 (database update M010): the ways items get onto ITFlow's To Order list
 * (order_items + our mit_order_item_links - M068). Required from functions/mit_procurement.php.
 *
 * - Quote -> invoice: the convert window ticks the lines to order (agent/modals/quote/quote_to_invoice.php
 *   hook mitProcQuoteConvertFields, agent/post/quote.php hook mitProcAfterQuoteConvert).
 * - An invoice: "Send to procurement" in its menu (agent/modals/mit_procurement/from_invoice.php).
 * - A ticket: ITFlow's parts since 26.12.12 - a part "to order" is put on To Order by our add-on (functions/mit_ticket_parts.php).
 * - Products have a preferred vendor (products.product_vendor_id - ITFlow's).
 */

/*
 * ---------- products: who we buy them from ----------
 */

function mitProductVendorReady() {
    global $mysqli;
    static $ready = null;
    if ($ready === null) {
        $ready = mitProcReady() && mysqli_num_rows(mysqli_query($mysqli, "SHOW COLUMNS FROM products LIKE 'product_vendor_id'")) === 1;
    }
    return $ready;
}

/** Our vendors (not a client's), vendor_id => name. */
function mitProcVendors() {
    global $mysqli;
    static $vendors = null;
    if ($vendors === null) {
        $vendors = [];
        $result = mysqli_query($mysqli, "SELECT vendor_id, vendor_name FROM vendors WHERE vendor_client_id = 0 AND vendor_archived_at IS NULL ORDER BY vendor_name");
        while ($row = mysqli_fetch_assoc($result)) {
            $vendors[intval($row['vendor_id'])] = $row['vendor_name'];
        }
    }
    return $vendors;
}

/** Vendors to order from as rows (vendor_id, vendor_name), for the pages' selects. */
function mitProcVendorRows() {
    $rows = [];
    foreach (mitProcVendors() as $vendor_id => $vendor_name) {
        $rows[] = ['vendor_id' => $vendor_id, 'vendor_name' => $vendor_name];
    }
    return $rows;
}

function mitProcVendorOptions($selected) {
    $html = '<option value="0">- Later -</option>';
    foreach (mitProcVendors() as $vendor_id => $name) {
        $html .= '<option value="' . $vendor_id . '"' . ($vendor_id === intval($selected) ? ' selected' : '') . '>' . escapeHtml($name) . '</option>';
    }
    return $html;
}

/**
 * The product modals' "Order from" field. Not used since ITFlow 26.11, whose product form has its own Vendor
 * (products.product_vendor_id - the same column, which purchase orders read); kept for a checkout without it.
 */
function mitProductVendorField($product_id) {
    global $mysqli;
    // Procurement's own field: only for roles with Procurement Edit
    if (!mitProductVendorReady() || mitProcLevel() < 2 || mitProductItflowFields()) {
        return '';
    }
    $current = intval($product_id) ? intval(mysqli_fetch_row(mysqli_query($mysqli, "SELECT product_vendor_id FROM products WHERE product_id = " . intval($product_id)))[0] ?? 0) : 0;
    return '<div class="mb-3"><label class="form-label">Order from <span class="text-muted small">(for purchase orders)</span></label>'
        . '<select class="form-select select2" name="product_vendor_id">' . mitProcVendorOptions($current) . '</select></div>';
}

/** Does ITFlow's product form have its own cost / vendor / stock tracking (26.11 - products.product_track_stock)? */
function mitProductItflowFields() {
    global $mysqli;
    static $yes = null;
    if ($yes === null) {
        $yes = mysqli_num_rows(mysqli_query($mysqli, "SHOW COLUMNS FROM products LIKE 'product_track_stock'")) === 1;
    }
    return $yes;
}

/** Save it (before ITFlow 26.11 only - its form now saves the vendor). 0 = none, as ITFlow keeps it. */
function mitProductVendorSave($product_id, array $post) {
    global $mysqli;
    if (!mitProductVendorReady() || !isset($post['product_vendor_id']) || mitProcLevel() < 2 || mitProductItflowFields()) {
        return;
    }
    $vendor_id = intval($post['product_vendor_id']);
    mysqli_query($mysqli, "UPDATE products SET product_vendor_id = " . ($vendor_id && isset(mitProcVendors()[$vendor_id]) ? $vendor_id : 0) . " WHERE product_id = " . intval($product_id));
}

/** product_id => [type, vendor_id, cost] for a list of products. */
function mitProductsInfo(array $product_ids) {
    global $mysqli;
    $product_ids = array_values(array_filter(array_map('intval', $product_ids)));
    $info = [];
    if ($product_ids) {
        $vendor = mitProductVendorReady() ? 'product_vendor_id' : 'NULL';
        $cost = mitQuoteColumnsReady() ? 'NULLIF(product_cost, 0)' : 'NULL'; // ITFlow keeps 0 for no cost
        $result = mysqli_query($mysqli, "SELECT product_id, product_type, product_tax_id, product_price, $vendor AS vendor_id, $cost AS cost FROM products WHERE product_id IN (" . implode(',', $product_ids) . ")");
        while ($row = mysqli_fetch_assoc($result)) {
            $info[intval($row['product_id'])] = $row;
        }
    }
    return $info;
}

/*
 * ---------- quote -> invoice ----------
 */

/** The convert window's project picker and "Send to procurement" ticks. */
function mitProcQuoteConvertFields($quote_id, $client_id) {
    global $mysqli;
    if (mitProcLevel() < 2) {
        return '';
    }
    $quote_id = intval($quote_id);
    // One-time lines only - ITFlow 26.11 puts lines billed each month / quarter / year on a recurring invoice, which nothing is ordered from
    $once = function_exists('mitColumnReady') && mitColumnReady('quote_items', 'item_frequency') ? " AND (item_frequency IS NULL OR item_frequency = '')" : '';
    $lines = mysqli_fetch_all(mysqli_query($mysqli, "SELECT item_id, item_name, item_quantity, item_product_id FROM quote_items WHERE item_quote_id = $quote_id$once ORDER BY item_order, item_id"), MYSQLI_ASSOC);
    if (!$lines) {
        return '';
    }
    $products = mitProductsInfo(array_column($lines, 'item_product_id'));
    $html = '<div class="mb-3">' . mitProcProjectField('mit_proc_project_id', $client_id, 0, 'Project <span class="text-muted small">(for the items to order - optional)</span>') . '</div>'
        . '<div class="border rounded overflow-hidden"><div class="px-3 py-2 bg-body-tertiary border-bottom"><strong><i class="fas fa-cart-plus me-2"></i>Send to procurement</strong>'
        . '<div class="small text-muted">Ticked lines wait under Purchasing > To Order until they are on a PO. A ticked product that keeps a stock count is ordered for this job instead of'
        . ' taken from the shelf (its invoice line keeps the price, without the link to the product). Ticked to start: what the shelf doesn\'t have enough of.</div></div>'
        . '<table class="table table-sm table-borderless mb-0 align-middle"><thead class="small text-muted"><tr><th style="width: 36px"></th><th>Item</th><th class="text-center">Qty</th><th class="text-center">On the shelf</th><th class="text-end">Our cost</th><th style="width: 190px">Order from</th></tr></thead><tbody>';
    foreach ($lines as $line) {
        $item_id = intval($line['item_id']);
        $product = $products[intval($line['item_product_id'])] ?? null;
        $extra = function_exists('mitQuoteItemExtra') ? mitQuoteItemExtra($quote_id, $item_id) : null;
        $cost = $extra['item_cost'] ?? null;
        $is_service = $product && $product['product_type'] === 'service';
        // Hardware is ticked; services, and typed lines without our cost, are not - nor a stock-tracked product the shelf has enough of
        // (ticking one orders it instead of taking it from stock - mitProcQuoteConvertGroups)
        $tracked = $product && function_exists('mitProductTracksStock') && mitProductTracksStock(intval($line['item_product_id']));
        $on_hand = $tracked && function_exists('productOnHand') ? productOnHand(intval($line['item_product_id'])) : null;
        $ticked = $product ? !$is_service && ($on_hand === null || $on_hand < floatval($line['item_quantity'])) : $cost !== null;
        $html .= '<tr class="border-top"><td class="ps-3"><input class="form-check-input" type="checkbox" name="mit_proc_lines[' . $item_id . '][send]" value="1"' . ($ticked ? ' checked' : '') . ' aria-label="Send ' . escapeHtml($line['item_name']) . '"></td>'
            . '<td>' . escapeHtml($line['item_name']) . ($is_service ? ' <span class="badge text-bg-light border">Service</span>' : '') . '</td>'
            . '<td class="text-center">' . mitQty($line['item_quantity']) . '</td>'
            . '<td class="text-center" data-mit-proc-on-hand>' . ($on_hand === null ? '<span class="text-muted">-</span>' : mitQty($on_hand)) . '</td>'
            . '<td class="text-end">' . ($cost === null ? '<span class="text-muted">-</span>' : mitMoney($cost)) . '</td>'
            . '<td class="pe-3"><select class="form-select form-select-sm" name="mit_proc_lines[' . $item_id . '][vendor_id]" aria-label="Order from">' . mitProcVendorOptions($product['vendor_id'] ?? 0) . '</select></td></tr>';
    }
    return $html . '</tbody></table></div>';
}

/** Open projects the agent can see, oldest number last: [{id, label, client}] - client 0 = our own projects. */
function mitProcOpenProjects() {
    global $mysqli;
    $projects = [];
    $result = mysqli_query($mysqli, "SELECT project_id, project_prefix, project_number, project_name, project_client_id FROM projects
        WHERE project_archived_at IS NULL AND project_completed_at IS NULL" . clientScopeSql('project_client_id') . " ORDER BY project_number DESC");
    while ($row = mysqli_fetch_assoc($result)) {
        $projects[] = ['id' => intval($row['project_id']), 'client' => intval($row['project_client_id']),
            'label' => $row['project_prefix'] . $row['project_number'] . ' ' . $row['project_name']];
    }
    return $projects;
}

/** A client's open projects as <option>s, then our own (internal) ones - since ITFlow 26.12.8 an internal project takes any client's work. */
function mitProcProjectOptions($client_id, $selected) {
    $html = '<option value="0">- None -</option>';
    $projects = mitProcOpenProjects();
    usort($projects, function ($a, $b) { return ($b['client'] <=> $a['client']); }); // the client's first, internal after
    foreach ($projects as $project) {
        if ($project['client'] === intval($client_id) || $project['client'] === 0) {
            $html .= '<option value="' . $project['id'] . '"' . ($project['id'] === intval($selected) ? ' selected' : '') . '>' . escapeHtml($project['label']) . '</option>';
        }
    }
    return $html;
}

/*
 * The Project field: label, picker of the client's open projects, and - when there are none - why
 * the list is empty, rather than a list with only "None" in it.
 */
function mitProcProjectField($name, $client_id, $selected, $label = 'Project') {
    $options = mitProcProjectOptions($client_id, $selected);
    $empty = substr_count($options, '<option') === 1;
    return '<label class="form-label">' . $label . '</label>'
        . '<select class="form-select select2" name="' . escapeHtml($name) . '" data-mit-project>' . $options . '</select>'
        . '<div class="form-text" data-mit-project-hint' . ($empty ? '' : ' hidden') . '>'
        . ($client_id ? 'This client has no open projects' : 'There are no open projects without a client')
        . ' - completed and archived projects are not listed.</div>';
}

/**
 * After ITFlow 26.11's quoteConvert made the invoice (agent/post/quote.php add_quote_to_invoice): each quote line ticked to order
 * (mitProcQuoteConvertFields) goes to procurement with the invoice line it became - matched in order by name and quantity, as
 * quoteConvert copies the one-time lines (billingCopyLines).
 */
function mitProcAfterQuoteConvert($quote_id, $invoice_id, $client_id, array $post) {
    global $mysqli;
    if (empty($post['mit_proc_lines']) || mitProcLevel() < 2) {
        return;
    }
    $invoice_items = mysqli_fetch_all(mysqli_query($mysqli, "SELECT item_id, item_name, item_quantity FROM invoice_items WHERE item_invoice_id = " . intval($invoice_id) . " ORDER BY item_id"), MYSQLI_ASSOC);
    $used = [];
    // Every one-time line takes its invoice line in order, ticked or not - so two lines with the same name and quantity each get their own
    foreach (billingItems('quote', $quote_id) as $line) {
        if ((string) ($line['item_frequency'] ?? '') !== '') {
            continue; // billed each month / quarter / year: on a recurring invoice (its first period comes after the one-time lines)
        }
        foreach ($invoice_items as $k => $invoice_item) {
            if (!isset($used[$k]) && $invoice_item['item_name'] === $line['item_name'] && (float) $invoice_item['item_quantity'] === (float) $line['item_quantity']) {
                $used[$k] = true;
                if (!empty($post['mit_proc_lines'][intval($line['item_id'])]['send'])) {
                    mitProcFromQuoteLine(intval($line['item_id']), intval($invoice_item['item_id']), intval($invoice_id), intval($client_id), $post);
                }
                break;
            }
        }
    }
}

/**
 * Hook at the start of ITFlow's quoteConvert (functions/billing.php): one-time lines ticked "Send to procurement" in the convert
 * window go on the invoice without their product when it tracks stock - they are ordered for the client, so ITFlow neither
 * asks for them to be on the shelf (productStockShortfall refused the whole conversion when they were not) nor takes them off
 * it. The procurement item keeps the product (from the quote line). Reads the window's ticks from the request.
 */
function mitProcQuoteConvertGroups(array $groups) {
    $ticked = $_POST['mit_proc_lines'] ?? null;
    if (!is_array($ticked) || empty($groups['']['items']) || !mitProcReady() || mitProcLevel() < 2) {
        return $groups;
    }
    foreach ($groups['']['items'] as $k => $item) {
        if (!empty($ticked[intval($item['item_id'] ?? 0)]['send']) && intval($item['item_product_id'] ?? 0) && mitProductTracksStock(intval($item['item_product_id']))) {
            $groups['']['items'][$k]['item_product_id'] = 0;
        }
    }
    return $groups;
}

/** Hook in add_quote_to_invoice, after each invoice line: a ticked line goes on the list to order. */
function mitProcFromQuoteLine($quote_item_id, $invoice_item_id, $invoice_id, $client_id, array $post) {
    global $mysqli;
    $line_post = $post['mit_proc_lines'][$quote_item_id] ?? null;
    if (!$line_post || empty($line_post['send']) || mitProcLevel() < 2) {
        return;
    }
    $quote_item = mysqli_fetch_assoc(mysqli_query($mysqli, "SELECT item_quote_id, item_name, item_description, item_quantity, item_product_id FROM quote_items WHERE item_id = " . intval($quote_item_id)));
    if (!$quote_item) {
        return;
    }
    $extra = function_exists('mitQuoteItemExtra') ? mitQuoteItemExtra($quote_item['item_quote_id'], $quote_item_id) : null;
    $project_id = intval($post['mit_proc_project_id'] ?? 0);
    if ($project_id && intval(getFieldById('projects', $project_id, 'project_client_id')) !== intval($client_id)) {
        $project_id = 0;
    }
    $vendor_id = intval($line_post['vendor_id'] ?? 0);
    mitProcAddItem([
        'source' => 'quote', 'invoice_id' => $invoice_id, 'invoice_item_id' => $invoice_item_id, 'client_id' => $client_id, 'project_id' => $project_id,
        'product_id' => intval($quote_item['item_product_id']), 'vendor_id' => isset(mitProcVendors()[$vendor_id]) ? $vendor_id : 0,
        'name' => $quote_item['item_name'], 'description' => $quote_item['item_description'], 'quantity' => $quote_item['item_quantity'],
        'unit_cost' => $extra['item_cost'] ?? null,
    ]);
}

/*
 * ---------- an invoice -> procurement ----------
 */

/** How much of each of an invoice's lines is already on the list or ordered, invoice_item_id => qty. */
function mitProcInvoiceQueued($invoice_id) {
    global $mysqli;
    $queued = [];
    if (!mitProcReady()) {
        return $queued;
    }
    $result = mysqli_query($mysqli, "SELECT links.invoice_item_id, SUM(order_item_quantity) AS qty FROM mit_order_item_links links
        JOIN order_items ON order_items.order_item_id = links.order_item_id
        WHERE links.invoice_id = " . intval($invoice_id) . " AND order_item_status <> 'cancelled' GROUP BY links.invoice_item_id");
    while ($row = mysqli_fetch_assoc($result)) {
        $queued[intval($row['invoice_item_id'])] = (float) $row['qty'];
    }
    return $queued;
}

/**
 * An invoice's lines (rows with item_id, item_product_id) with their product filled back in where receiving took it
 * off the line (mitProcAfterReceive) - from the items already sent for that line - so the rest of the line still
 * orders as that product and its stock still goes back when it arrives.
 */
function mitProcInvoiceLineProducts(array $lines) {
    global $mysqli;
    $missing = [];
    foreach ($lines as $line) {
        if (!intval($line['item_product_id'])) {
            $missing[] = intval($line['item_id']);
        }
    }
    if ($missing && mitProcReady()) {
        $found = [];
        $result = mysqli_query($mysqli, "SELECT links.invoice_item_id, MAX(order_item_product_id) AS product_id FROM mit_order_item_links links
            JOIN order_items ON order_items.order_item_id = links.order_item_id
            WHERE links.source IN ('invoice', 'quote') AND order_item_product_id > 0 AND links.invoice_item_id IN (" . implode(',', $missing) . ") GROUP BY links.invoice_item_id");
        while ($row = mysqli_fetch_assoc($result)) {
            $found[intval($row['invoice_item_id'])] = intval($row['product_id']);
        }
        foreach ($lines as $key => $line) {
            if (!intval($line['item_product_id']) && isset($found[intval($line['item_id'])])) {
                $lines[$key]['item_product_id'] = $found[intval($line['item_id'])];
            }
        }
    }
    return $lines;
}

/** The invoice page's "Send to procurement" menu item (agent/invoice.php ⋮ menu). */
function mitProcInvoiceMenuItem($invoice_id) {
    if (mitProcLevel() < 2) {
        return '';
    }
    return '<a class="dropdown-item ajax-modal" href="#" data-modal-size="lg" data-modal-url="modals/mit_procurement/from_invoice.php?invoice_id=' . intval($invoice_id) . '">'
        . '<i class="fa fa-fw fa-cart-plus text-secondary me-2"></i>Send to procurement</a>';
}

/*
 * ---------- ticket parts: ITFlow's since 26.12.12 - our add-ons are in functions/mit_ticket_parts.php ----------
 */

/** Products' stock on the shelf, product_id => qty, in one query. */
function mitProductStocks(array $product_ids) {
    global $mysqli;
    $product_ids = array_filter(array_map('intval', $product_ids));
    $stocks = [];
    if ($product_ids) {
        $result = mysqli_query($mysqli, "SELECT stock_product_id, SUM(stock_qty) AS qty FROM product_stock WHERE stock_product_id IN (" . implode(',', $product_ids) . ") GROUP BY stock_product_id");
        while ($row = mysqli_fetch_assoc($result)) {
            $stocks[intval($row['stock_product_id'])] = (float) $row['qty'];
        }
    }
    return $stocks;
}

/** A product's stock on the shelf. */
function mitProductStock($product_id) {
    global $mysqli;
    return (float) mysqli_fetch_row(mysqli_query($mysqli, "SELECT COALESCE(SUM(stock_qty), 0) FROM product_stock WHERE stock_product_id = " . intval($product_id)))[0];
}





/*
 * ---------- tidying up after ITFlow deletes things (cron/mit_procurement_tidy.php) ----------
 */


/**
 * ITFlow deletes clients and invoice lines without knowing about our rows, so once a day:
 *   - items still waiting to order for a ticket or client that is gone, or an invoice cancelled / deleted (or its line):
 *     cancelled (one already on a PO stays, as the order is real); PO lines still to come for a deleted client lose it;
 * Safe to run any number of times. Returns lines for the log.
 */
function mitProcTidy() {
    global $mysqli;
    $log = [];
    if (!mitProcReady()) {
        return $log;
    }
    $gone = "Its ticket or client was deleted";
    mysqli_query($mysqli, "UPDATE order_items o JOIN mit_order_item_links links ON links.order_item_id = o.order_item_id
        SET o.order_item_status = 'cancelled', o.order_item_note = LEFT(CONCAT_WS(' - ', NULLIF(o.order_item_note, ''), '$gone'), 255)
        WHERE o.order_item_status = 'waiting' AND links.ticket_id > 0 AND NOT EXISTS (SELECT 1 FROM tickets WHERE tickets.ticket_id = links.ticket_id)");
    $n = max(0, mysqli_affected_rows($mysqli));
    mysqli_query($mysqli, "UPDATE order_items o SET o.order_item_status = 'cancelled', o.order_item_note = LEFT(CONCAT_WS(' - ', NULLIF(o.order_item_note, ''), '$gone'), 255)
        WHERE o.order_item_status = 'waiting' AND o.order_item_client_id > 0 AND NOT EXISTS (SELECT 1 FROM clients WHERE clients.client_id = o.order_item_client_id)");
    $n += max(0, mysqli_affected_rows($mysqli));
    if ($n > 0) {
        $log[] = "Cancelled $n item(s) to order for deleted tickets or clients";
    }
    // Items ordered for an invoice line: not when the invoice was cancelled or deleted, or the line taken off it
    mysqli_query($mysqli, "UPDATE order_items o JOIN mit_order_item_links links ON links.order_item_id = o.order_item_id
        SET o.order_item_status = 'cancelled', o.order_item_note = LEFT(CONCAT_WS(' - ', NULLIF(o.order_item_note, ''), 'Its invoice was cancelled or deleted, or the line taken off'), 255)
        WHERE o.order_item_status = 'waiting' AND links.source IN ('invoice', 'quote') AND links.invoice_id > 0
            AND (NOT EXISTS (SELECT 1 FROM invoice_items ii WHERE ii.item_id = links.invoice_item_id)
                OR EXISTS (SELECT 1 FROM invoices i WHERE i.invoice_id = links.invoice_id AND i.invoice_status = 'Cancelled'))");
    if (($n = mysqli_affected_rows($mysqli)) > 0) {
        $log[] = "Cancelled $n item(s) to order for cancelled or deleted invoices";
    }
    // PO lines still to arrive for a client that is gone: they arrive as our own (no client), not as a deleted client's assets
    mysqli_query($mysqli, "UPDATE po_items l SET l.po_item_client_id = 0
        WHERE l.po_item_client_id > 0 AND l.po_item_received < l.po_item_quantity AND NOT EXISTS (SELECT 1 FROM clients WHERE clients.client_id = l.po_item_client_id)");
    if (($n = mysqli_affected_rows($mysqli)) > 0) {
        $log[] = "$n PO line(s) for deleted clients will arrive as our own stock";
    }
    // Links to an invoice / line that was deleted (after the cancel above has used them): cleared, so nothing points at a missing
    // invoice - the consistency check's Leftovers warning. Also our pre-26.12 table, kept one release (M068 copied its links over).
    $cleared = 0;
    foreach (['mit_order_item_links', 'mit_procurement_items'] as $table) {
        if (!mysqli_num_rows(mysqli_query($mysqli, "SHOW TABLES LIKE '$table'"))) {
            continue;
        }
        mysqli_query($mysqli, "UPDATE `$table` x SET x.invoice_item_id = 0
            WHERE x.invoice_item_id > 0 AND NOT EXISTS (SELECT 1 FROM invoice_items ii WHERE ii.item_id = x.invoice_item_id)");
        $cleared += max(0, mysqli_affected_rows($mysqli));
        mysqli_query($mysqli, "UPDATE `$table` x SET x.invoice_id = 0, x.invoice_item_id = 0
            WHERE x.invoice_id > 0 AND NOT EXISTS (SELECT 1 FROM invoices i WHERE i.invoice_id = x.invoice_id)");
        $cleared += max(0, mysqli_affected_rows($mysqli));
    }
    if ($cleared > 0) {
        $log[] = "Cleared $cleared link(s) to deleted invoices or invoice lines";
    }
    // Links to a ticket that was deleted (its parts went with it - ITFlow's ticket_parts; a waiting item was cancelled above): cleared the
    // same way. The link keeps source 'ticket', so what is still to arrive is not put on the shelf (mitProcReceiveNoShelf).
    mysqli_query($mysqli, "UPDATE mit_order_item_links x SET x.ticket_id = 0
        WHERE x.ticket_id > 0 AND NOT EXISTS (SELECT 1 FROM tickets t WHERE t.ticket_id = x.ticket_id)");
    if (($n = mysqli_affected_rows($mysqli)) > 0) {
        $log[] = "Cleared $n link(s) to deleted tickets";
    }
    return $log;
}




