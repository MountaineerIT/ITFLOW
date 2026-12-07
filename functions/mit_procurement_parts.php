<?php

/*
 * Mountaineer IT - procurement part 2 (database update M010): the ways items get onto ITFlow's To Order list
 * (order_items + our mit_order_item_links - M068), and parts on tickets. Required from functions/mit_procurement.php.
 *
 * - Quote -> invoice: the convert window ticks the lines to order (agent/modals/quote/quote_to_invoice.php
 *   hook mitProcQuoteConvertFields, agent/post/quote.php hook mitProcAfterQuoteConvert).
 * - An invoice: "Send to procurement" in its menu (agent/modals/mit_procurement/from_invoice.php).
 * - A ticket: the Parts box (mitTicketPartsCard in agent/ticket.php) - each part is from stock (taken
 *   off the product's stock), to order (on To Order, its PO status shown) or on hand; "Bill parts"
 *   puts them on a new or existing draft invoice for the ticket's client.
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
 * ---------- ticket parts ----------
 */

const MIT_PART_SOURCES = ['stock' => 'From stock', 'order' => 'To order', 'other' => 'On hand'];

/** A ticket's parts, with where each one is: its procurement item, PO and invoice. */
function mitTicketParts($ticket_id) {
    return mitTicketPartsWhere("parts.ticket_id = " . intval($ticket_id));
}

/**
 * Parts on tickets not billed yet, any ticket the agent can see (Billing > Unbilled Parts), oldest first, with
 * their ticket and client. $client_id narrows it to one client.
 */
function mitUnbilledParts($client_id = 0) {
    // The ticket's client now (a ticket can be moved to another client after its parts were added)
    return mitTicketPartsWhere("(parts.invoice_id = 0 OR invoices.invoice_id IS NULL) AND " . MIT_PART_BILLABLE_SQL . (intval($client_id) ? " AND " . MIT_PART_CLIENT_SQL . " = " . intval($client_id) : '')
        . clientScopeSql(MIT_PART_CLIENT_SQL), 'parts.created_at, parts.part_id');
}

/**
 * A part's client: its ticket's client now. Parts go with their ticket (foreign key, ON DELETE CASCADE), so the ticket
 * is always there; parts.client_id (the client when it was added) is only a fallback for a database without that key.
 */
const MIT_PART_CLIENT_SQL = "COALESCE(tickets.ticket_client_id, parts.client_id)";

/**
 * Where a "to order" part's item is on ITFlow's To Order list: its order_items status, or 'cancelled' when the item is gone
 * (ITFlow's "take off To Order" deletes the row). proc = its order item (order_items).
 */
const MIT_PART_PROC_STATUS_SQL = "IF(parts.proc_item_id > 0 AND proc.order_item_id IS NULL, 'cancelled', proc.order_item_status)";

/** A part that can be billed: not a "to order" part whose order was cancelled or taken off To Order (nothing was bought). */
const MIT_PART_BILLABLE_SQL = "NOT (parts.source = 'order' AND " . MIT_PART_PROC_STATUS_SQL . " <=> 'cancelled')";

/** The same for a row of mitTicketParts(): not billed yet, and not an order that was cancelled. */
function mitTicketPartBillable(array $part) {
    return !intval($part['invoice_id']) && !($part['source'] === 'order' && $part['proc_status'] === 'cancelled');
}

/** How many parts are not billed yet (side menu badge) - $client_id: one client's. */
function mitUnbilledPartsCount($client_id = 0) {
    global $mysqli;
    if (!mitProcReady() || !mitTicketPartsReady()) {
        return 0;
    }
    return intval(mysqli_fetch_row(mysqli_query($mysqli, "SELECT COUNT(*) FROM mit_ticket_parts parts
        LEFT JOIN tickets ON tickets.ticket_id = parts.ticket_id
        LEFT JOIN invoices ON invoices.invoice_id = parts.invoice_id AND parts.invoice_id > 0
        LEFT JOIN order_items proc ON proc.order_item_id = parts.proc_item_id AND parts.proc_item_id > 0
        WHERE (parts.invoice_id = 0 OR invoices.invoice_id IS NULL) AND " . MIT_PART_BILLABLE_SQL . (intval($client_id) ? " AND " . MIT_PART_CLIENT_SQL . " = " . intval($client_id) : " AND " . MIT_PART_CLIENT_SQL . " > 0") // a part with no client (ITFlow's Internal tickets) is never billed
        . clientScopeSql(MIT_PART_CLIENT_SQL)))[0] ?? 0);
}

/** Parts matching a WHERE (on parts / invoices), with where each one is and its ticket and client. */
function mitTicketPartsWhere($where, $order = 'parts.part_id') {
    global $mysqli;
    if (!mitProcReady() || !mitTicketPartsReady()) {
        return [];
    }
    $result = mysqli_query($mysqli, "SELECT parts.part_id, parts.ticket_id, " . MIT_PART_CLIENT_SQL . " AS client_id, parts.product_id, parts.asset_id, parts.name, parts.description, parts.quantity, parts.unit_cost, parts.unit_price, parts.tax_id, parts.source, parts.proc_item_id, parts.invoice_id, parts.invoice_item_id, parts.billed_at, parts.created_by, parts.created_at, " . MIT_PART_PROC_STATUS_SQL . " AS proc_status, po.po_id, po.po_prefix, po.po_number, po.po_status AS po_status, l.po_item_received AS received_qty, l.po_item_quantity AS po_qty,
            invoice_prefix, invoice_number, invoice_status, asset_name,
            ticket_prefix, ticket_number, ticket_subject, ticket_closed_at, ticket_resolved_at, client_name
        FROM mit_ticket_parts parts
        LEFT JOIN tickets ON tickets.ticket_id = parts.ticket_id
        LEFT JOIN clients ON clients.client_id = " . MIT_PART_CLIENT_SQL . "
        LEFT JOIN order_items proc ON proc.order_item_id = parts.proc_item_id AND parts.proc_item_id > 0
        LEFT JOIN po_items l ON l.po_item_order_item_id = proc.order_item_id AND proc.order_item_id > 0
            AND l.po_item_po_id IN (SELECT po_id FROM purchase_orders WHERE po_status <> 'cancelled')
        LEFT JOIN purchase_orders po ON po.po_id = l.po_item_po_id
        LEFT JOIN invoices ON invoices.invoice_id = parts.invoice_id AND parts.invoice_id > 0
        LEFT JOIN assets ON assets.asset_id = parts.asset_id AND parts.asset_id > 0
        WHERE $where
        ORDER BY $order");
    $parts = [];
    while ($row = mysqli_fetch_assoc($result)) {
        // Billed on an invoice that has since been deleted: it can be billed again
        if (intval($row['invoice_id']) && $row['invoice_number'] === null) {
            mysqli_query($mysqli, "UPDATE mit_ticket_parts SET invoice_id = 0, invoice_item_id = 0, billed_at = NULL WHERE part_id = " . intval($row['part_id']));
            $row['invoice_id'] = 0;
        }
        $parts[intval($row['part_id'])] = $row;
    }
    return $parts;
}

function mitTicketPartsReady() {
    global $mysqli;
    static $ready = null;
    if ($ready === null) {
        $ready = mysqli_num_rows(mysqli_query($mysqli, "SHOW TABLES LIKE 'mit_ticket_parts'")) === 1;
    }
    return $ready;
}

/** Where a part is, as a badge (escaped HTML). */
function mitTicketPartStatus(array $part) {
    if ($part['source'] !== 'order') {
        return '<span class="badge rounded-pill text-bg-light border">' . MIT_PART_SOURCES[$part['source']] . '</span>';
    }
    if ($part['proc_status'] === 'cancelled') {
        return '<span class="badge rounded-pill text-bg-secondary" title="Its order was cancelled - it is not billed. Take it off, or change it to order it again.">Not ordered</span>';
    }
    if (!$part['po_id']) {
        return '<span class="badge rounded-pill text-bg-warning">Waiting to order</span>';
    }
    $po_link = mitProcLevel() >= 1
        ? '<a href="' . mitPoUrl($part['po_id']) . '" class="small">' . escapeHtml($part['po_prefix'] . $part['po_number']) . '</a>'
        : '<span class="small text-muted">' . escapeHtml($part['po_prefix'] . $part['po_number']) . '</span>';
    if ($part['proc_status'] === 'received') {
        return '<span class="badge rounded-pill text-bg-success">Received</span> ' . $po_link;
    }
    if ((float) $part['received_qty'] > 0) {
        return '<span class="badge rounded-pill text-bg-warning">' . mitQty($part['received_qty']) . ' of ' . mitQty($part['po_qty']) . ' in</span> ' . $po_link;
    }
    $label = in_array($part['po_status'], ['ordered', 'partial'], true) ? 'Ordered' : 'On a PO';
    return '<span class="badge rounded-pill text-bg-primary">' . $label . '</span> ' . $po_link;
}

/** The ticket page's Parts box (agent/ticket.php, side column, above Linked). */
function mitTicketPartsCard(array $ticket, $can_edit) {
    // For everyone on the ticket (a tech adds parts and asks for them to be ordered); the rest of Procurement - POs,
    // receiving - stays with the role's Procurement permission, so PO numbers are only links for those who have it
    if (!mitProcOn() || !mitTicketPartsReady()) {
        return '';
    }
    $ticket_id = intval($ticket['ticket_id']);
    $parts = mitTicketParts($ticket_id);
    // The Bill parts window works on the ticket, so it takes Support edit as well as Sales edit
    $can_bill = lookupUserPermission('module_sales') >= 2 && lookupUserPermission('module_support') >= 2 && intval($ticket['ticket_client_id']);
    if (!$parts && !$can_edit) {
        return '';
    }
    $unbilled = array_filter($parts, 'mitTicketPartBillable');
    $html = '<div class="card mb-3"><div class="card-header px-3 py-2"><h5 class="card-title mt-1"><i class="fas fa-fw fa-microchip me-2"></i>Parts'
        . ($parts ? ' <span class="badge text-bg-light border ms-1">' . count($parts) . '</span>' : '') . '</h5><div class="card-tools">';
    if ($can_edit) {
        $html .= '<button type="button" class="btn btn-tool ajax-modal" title="Add a part" data-modal-url="modals/mit_procurement/part.php?ticket_id=' . $ticket_id . '"><i class="fas fa-plus"></i></button>';
    }
    $html .= '</div></div><div class="card-body p-0">';
    if (!$parts) {
        $html .= '<div class="px-3 py-3 small text-muted">No parts yet. Add one from stock, or one to order.</div>';
    }
    $html .= '<div class="list-group list-group-flush">';
    foreach ($parts as $part_id => $part) {
        $billed = intval($part['invoice_id']);
        $html .= '<div class="list-group-item px-3 py-2"><div class="d-flex align-items-start gap-2"><div class="flex-grow-1" style="min-width:0">'
            . '<div class="fw-semibold text-truncate" title="' . escapeHtml($part['name']) . '">' . mitQty($part['quantity']) . ' × ' . escapeHtml($part['name']) . '</div>'
            . '<div class="small d-flex flex-wrap gap-1 align-items-center mt-1">' . mitTicketPartStatus($part)
            . ($billed ? ' <a href="invoice.php?invoice_id=' . $billed . '" class="badge rounded-pill text-bg-success text-decoration-none">Billed ' . escapeHtml($part['invoice_prefix'] . $part['invoice_number']) . '</a>' : '')
            . '</div>' . ($part['asset_name'] ? '<div class="small text-muted mt-1"><i class="fas fa-desktop me-1"></i>' . escapeHtml($part['asset_name']) . '</div>' : '')
            . '</div><div class="text-end small text-nowrap">' . mitMoney($part['quantity'] * $part['unit_price']) . '</div>';
        if ($can_edit && !$billed) {
            $html .= '<button type="button" class="btn btn-sm btn-light ajax-modal" title="Change" data-modal-url="modals/mit_procurement/part.php?ticket_id=' . $ticket_id . '&part_id=' . $part_id . '"><i class="fas fa-pen"></i></button>';
        }
        $html .= '</div></div>';
    }
    $html .= '</div>';
    if ($unbilled && $can_bill) {
        $total = array_sum(array_map(function ($part) {
            return $part['quantity'] * $part['unit_price'];
        }, $unbilled));
        $html .= '<div class="px-3 py-2 border-top d-flex align-items-center"><span class="small text-muted">' . count($unbilled) . ' not billed · ' . mitMoney($total) . '</span>'
            . '<button type="button" class="btn btn-sm btn-outline-success ms-auto ajax-modal" data-modal-url="modals/mit_procurement/parts_bill.php?ticket_id=' . $ticket_id . '"><i class="fas fa-file-invoice-dollar me-1"></i>Bill parts</button></div>';
    }
    return $html . '</div></div>';
}

/** Take (or put back, with a negative $qty) a tangible product from stock. */
function mitProductStockTake($product_id, $qty, $note) {
    // Only products ITFlow keeps a stock count for; used on a ticket = sold (it is billed with the ticket's parts), back = returned
    mitStockMove($product_id, 0 - (float) $qty, (float) $qty > 0 ? 'sold' : 'returned', $note);
}

/**
 * How many of a product the ledger shows taken for a ticket's parts and not yet put back (our "Used on ticket <ref>" /
 * "Returned from ticket <ref>" moves). A part added while the product kept no stock count took nothing, so nothing goes back.
 */
function mitTicketPartStockTaken($reference, $product_id) {
    global $mysqli;
    $notes = array_map(function ($note) {
        return "'" . escapeSql($note) . "'";
    }, ["Used on ticket $reference", "Returned from ticket $reference", "Returned from ticket $reference (part changed)", "Returned from ticket $reference (ticket deleted)"]);
    $net = 0 - (float) mysqli_fetch_row(mysqli_query($mysqli, "SELECT COALESCE(SUM(stock_qty), 0) FROM product_stock
        WHERE stock_product_id = " . intval($product_id) . " AND stock_note IN (" . implode(',', $notes) . ")"))[0];
    return max(0, round($net, 2));
}

/** Put back what a part took from stock - at most what the ledger shows taken for the ticket. */
function mitTicketPartStockReturn($reference, $product_id, $qty, $note) {
    $back = min((float) $qty, mitTicketPartStockTaken($reference, $product_id));
    if ($back > 0) {
        mitProductStockTake($product_id, -$back, $note);
    }
}

/** May the signed-in agent see what we pay (costs on ticket parts)? Procurement or Sales access. */
function mitPartsSeeCost() {
    return mitProcLevel() >= 1 || lookupUserPermission('module_sales') >= 1;
}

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

/**
 * Add a part to a ticket, or change one not billed yet. Returns [ok, message, part_id]. A part from stock
 * comes off the product's stock; a part to order goes on the procurement list.
 */
function mitTicketPartSave(array $ticket, array $post, $part_id = 0) {
    global $mysqli, $session_user_id;
    $ticket_id = intval($ticket['ticket_id']);
    $client_id = intval($ticket['ticket_client_id']);
    $reference = ticketReference($ticket);
    // 200 characters at most: a billed part becomes an invoice line, and invoice_items.item_name is varchar(200)
    $name = mb_substr(trim((string) ($post['name'] ?? '')), 0, 200);
    $qty = round((float) str_replace(',', '', (string) ($post['quantity'] ?? '0')), 2);
    if ($name === '' || $qty <= 0) {
        return [false, 'A part needs a name and a quantity.'];
    }
    $price = round((float) str_replace([',', '$'], '', (string) ($post['unit_price'] ?? '0')), 2);
    if ($price < 0) {
        return [false, 'A price cannot be below zero.'];
    }
    $source = isset(MIT_PART_SOURCES[$post['source'] ?? '']) ? $post['source'] : 'stock';
    $product_id = intval($post['product_id'] ?? 0);
    // Only agents who see costs set one - a cost posted by anyone else is ignored
    if (isset($post['unit_cost']) && mitPartsSeeCost()) {
        $cost_raw = trim(str_replace([',', '$'], '', (string) $post['unit_cost']));
        $cost = $cost_raw === '' || !is_numeric($cost_raw) || (float) $cost_raw < 0 ? null : round((float) $cost_raw, 2);
    } else {
        // No cost field (the agent cannot see costs - mitPartsSeeCost): the part keeps its cost, or takes the product's
        $old_cost = $part_id ? (mitTicketParts($ticket['ticket_id'])[intval($part_id)]['unit_cost'] ?? null) : null;
        $cost = $old_cost !== null ? (float) $old_cost : (mitProductsInfo([$product_id])[$product_id]['cost'] ?? null);
    }
    $tax_id = intval($post['tax_id'] ?? 0);
    $asset_id = intval($post['asset_id'] ?? 0);
    if ($asset_id && intval(getFieldById('assets', $asset_id, 'asset_client_id')) !== $client_id) {
        $asset_id = 0;
    }
    $vendor_id = intval($post['vendor_id'] ?? 0);
    $description = trim((string) ($post['description'] ?? ''));
    $fields = "name = '" . escapeSql($name) . "', description = " . ($description === '' ? 'NULL' : "'" . escapeSql($description) . "'") . ",
        quantity = $qty, unit_cost = " . ($cost === null ? 'NULL' : $cost) . ", unit_price = $price, tax_id = $tax_id, asset_id = $asset_id";

    if ($part_id) {
        $old = mitTicketParts($ticket_id)[intval($part_id)] ?? null;
        if (!$old || intval($old['invoice_id'])) {
            return [false, 'That part is billed, or no longer on the ticket.'];
        }
        if ($old['source'] === 'order' && !in_array($old['proc_status'], [null, 'waiting', 'cancelled'], true) && ($source !== 'order' || (float) $qty !== (float) $old['quantity'])) {
            return [false, 'That part is already on a purchase order - change it there.'];
        }
        // What it was and what it is now can differ in source - undo the old one's effect first (the same product from stock:
        // only the difference in quantity moves, so a price change writes nothing to the stock record)
        $same_stock = $old['source'] === 'stock' && $source === 'stock' && intval($old['product_id']) === $product_id;
        if ($old['source'] === 'stock' && !$same_stock) {
            mitTicketPartStockReturn($reference, $old['product_id'], $old['quantity'], "Returned from ticket $reference (part changed)");
        }
        if ($old['source'] === 'order' && $old['proc_status'] === 'waiting' && $source !== 'order') {
            mysqli_query($mysqli, "UPDATE order_items SET order_item_status = 'cancelled' WHERE order_item_id = " . intval($old['proc_item_id']) . " AND order_item_status = 'waiting'");
        }
        mysqli_query($mysqli, "UPDATE mit_ticket_parts SET $fields, source = '$source', product_id = $product_id WHERE part_id = " . intval($part_id));
    } else {
        mysqli_query($mysqli, "INSERT INTO mit_ticket_parts SET ticket_id = $ticket_id, client_id = $client_id, product_id = $product_id, source = '$source', $fields, created_by = " . intval($session_user_id));
        $part_id = mysqli_insert_id($mysqli);
        $old = null;
    }

    $warning = '';
    $take = !empty($same_stock) ? round($qty - (float) $old['quantity'], 2) : $qty;
    if ($source === 'stock' && mitProductTracksStock($product_id) && $take != 0) {
        $left = mitProductStock($product_id) - $take;
        mitProductStockTake($product_id, $take, $take < 0 ? "Returned from ticket $reference (part changed)" : "Used on ticket $reference");
        if ($left < 0) {
            $warning = ' Stock for this product is now ' . mitQty($left) . ' - check the shelf count.';
        }
    }
    if ($source === 'order') {
        $proc_status = $old['proc_status'] ?? null;
        if ($old && $old['source'] === 'order' && $proc_status === 'waiting') {
            mysqli_query($mysqli, "UPDATE order_items SET order_item_name = '" . escapeSql($name) . "', order_item_description = " . ($description === '' ? 'NULL' : "'" . escapeSql($description) . "'") . ", order_item_quantity = $qty, order_item_cost = " . ($cost === null ? 'NULL' : $cost) . ",
                order_item_product_id = $product_id, order_item_vendor_id = " . (isset(mitProcVendors()[$vendor_id]) ? $vendor_id : 0) . " WHERE order_item_id = " . intval($old['proc_item_id']) . " AND order_item_status = 'waiting'");
        } elseif (!$old || $old['source'] !== 'order' || $proc_status === 'cancelled') {
            $proc_item_id = mitProcAddItem(['source' => 'ticket', 'ticket_id' => $ticket_id, 'client_id' => $client_id, 'project_id' => intval($ticket['ticket_project_id'] ?? 0),
                'product_id' => $product_id, 'vendor_id' => isset(mitProcVendors()[$vendor_id]) ? $vendor_id : 0, 'name' => $name, 'description' => $description,
                'quantity' => $qty, 'unit_cost' => $cost, 'note' => "Part for ticket $reference"]);
            mysqli_query($mysqli, "UPDATE mit_ticket_parts SET proc_item_id = $proc_item_id WHERE part_id = " . intval($part_id));
        }
    }
    $what = mitQty($qty) . " × $name (" . strtolower(MIT_PART_SOURCES[$source]) . ')';
    mysqli_query($mysqli, "INSERT INTO ticket_replies SET ticket_reply = '" . escapeSql(($old ? 'Part changed: ' : 'Part added: ') . $what) . "', ticket_reply_type = 'Internal', ticket_reply_time_worked = '00:00:00',
        ticket_reply_by = " . intval($session_user_id) . ", ticket_reply_ticket_id = $ticket_id");
    logTicketHistory($ticket_id, escapeSql(mitProcWho() . ($old ? ' changed part ' : ' added part ') . $what));
    logAudit('Ticket', 'Edit', escapeSql(mitProcWho() . ($old ? ' changed part ' : ' added part ') . "$what on ticket $reference"), $client_id, $ticket_id);
    return [true, ($old ? 'Part saved' : 'Part added') . ($source === 'order' ? ' - it is on the list to order' : '') . '.' . $warning, intval($part_id)];
}

/** Take a part off a ticket (not billed): stock goes back, a part still waiting to order comes off the list. */
function mitTicketPartRemove(array $ticket, $part_id) {
    global $mysqli, $session_user_id;
    $part = mitTicketParts($ticket['ticket_id'])[intval($part_id)] ?? null;
    if (!$part || intval($part['invoice_id'])) {
        return [false, 'That part is billed, or no longer on the ticket.'];
    }
    // A part that has arrived can come off too (warranty, not billed) - what arrived stays where receiving put it
    if ($part['source'] === 'order' && !in_array($part['proc_status'], [null, 'waiting', 'cancelled', 'received'], true)) {
        return [false, 'That part is on a purchase order - take it off the PO first.'];
    }
    if ($part['source'] === 'stock') {
        mitTicketPartStockReturn(ticketReference($ticket), $part['product_id'], $part['quantity'], 'Returned from ticket ' . ticketReference($ticket));
    }
    if ($part['source'] === 'order' && $part['proc_status'] === 'waiting') {
        mysqli_query($mysqli, "UPDATE order_items SET order_item_status = 'cancelled' WHERE order_item_id = " . intval($part['proc_item_id']) . " AND order_item_status = 'waiting'");
    }
    mysqli_query($mysqli, "DELETE FROM mit_ticket_parts WHERE part_id = " . intval($part_id));
    mysqli_query($mysqli, "INSERT INTO ticket_replies SET ticket_reply = '" . escapeSql('Part removed: ' . mitQty($part['quantity']) . ' × ' . $part['name']) . "', ticket_reply_type = 'Internal',
        ticket_reply_time_worked = '00:00:00', ticket_reply_by = " . intval($session_user_id) . ", ticket_reply_ticket_id = " . intval($ticket['ticket_id']));
    logAudit('Ticket', 'Edit', escapeSql(mitProcWho() . ' removed part ' . mitQty($part['quantity']) . ' × ' . $part['name'] . ' from ticket ' . ticketReference($ticket)), intval($ticket['ticket_client_id']), intval($ticket['ticket_id']));
    return [true, 'Part removed'];
}

/**
 * Bill parts: onto a new draft invoice ($invoice_id 0) or one of the client's drafts. $prices =
 * [part_id => price] (the window's edits). Returns [invoice_id, message] (invoice_id 0 on failure).
 */
function mitTicketPartsBill(array $ticket, array $part_ids, array $prices, $invoice_id, $date, $category_id) {
    $client_id = intval($ticket['ticket_client_id']);
    if (!$client_id) {
        return [0, 'Move the ticket to a client before billing it.'];
    }
    $parts = array_filter(mitTicketParts(intval($ticket['ticket_id'])), function ($part) use ($part_ids) {
        return in_array(intval($part['part_id']), array_map('intval', $part_ids), true) && mitTicketPartBillable($part);
    });
    $billed = mitPartsBill($client_id, $parts, $prices, $invoice_id, ['date' => $date, 'category_id' => $category_id,
        'scope' => 'Parts for ticket ' . ticketReference($ticket), 'by' => mitProcWho() . ' from the parts on ticket ' . ticketReference($ticket)]);
    if (!$billed['invoice_id']) {
        return [0, $billed['error']];
    }
    return [$billed['invoice_id'], $billed['count'] . ' part' . ($billed['count'] === 1 ? '' : 's') . ' billed on ' . escapeHtml($billed['reference'])];
}

/**
 * Bill parts - rows of mitTicketPartsWhere(), billable, all the client's - onto $invoice_id (one of the client's drafts) or a
 * new draft. $opts: date, category_id, scope (a new draft's), by (its history line), tax_id (one rate for every line - null or
 * TAX_USUAL for each part's own), with_ticket (the ticket's reference in each line's description - To Bill, where they share
 * an invoice with other tickets). $prices = [part_id => price] (typed edits; the part's price otherwise). Every line is worked
 * out and checked before anything is written; each ticket gets an internal note. Returns ['invoice_id' (0 on failure),
 * 'reference', 'count', 'amount' (before tax), 'new', 'error'].
 */
function mitPartsBill($client_id, array $parts, array $prices, $invoice_id, array $opts = []) {
    global $mysqli, $config_invoice_prefix, $config_default_net_terms, $session_company_currency, $session_user_id;
    $client_id = intval($client_id);
    $fail = function ($error) {
        return ['invoice_id' => 0, 'reference' => '', 'count' => 0, 'amount' => 0.0, 'new' => false, 'error' => $error];
    };
    $parts = array_filter($parts, function ($part) use ($client_id) {
        return intval($part['client_id']) === $client_id && mitTicketPartBillable($part);
    });
    if (!$client_id || !$parts) {
        return $fail('Tick the parts to bill.');
    }
    $invoice_id = intval($invoice_id);
    if ($invoice_id) {
        $invoice = mysqli_fetch_assoc(mysqli_query($mysqli, "SELECT invoice_prefix, invoice_number FROM invoices WHERE invoice_id = $invoice_id AND invoice_client_id = $client_id AND invoice_status = 'Draft'"));
        if (!$invoice) {
            return $fail("That invoice isn't one of this client's drafts.");
        }
        if (function_exists('mitQboInvoiceLock') && ($why = mitQboInvoiceLock($invoice_id)) !== '') {
            return $fail($why);
        }
    }
    // One rate for every line, when one was picked
    $tax_choice = $opts['tax_id'] ?? null;
    $one_tax = $tax_choice === null || (defined('TAX_USUAL') && intval($tax_choice) === TAX_USUAL) ? null : max(0, intval($tax_choice));
    if ($one_tax && !mysqli_num_rows(mysqli_query($mysqli, "SELECT tax_id FROM taxes WHERE tax_id = $one_tax"))) {
        return $fail('That tax no longer exists.');
    }
    // Every line worked out and checked before anything is written, so a refusal never leaves a half-made invoice
    $lines = [];
    $amount = 0.0;
    foreach ($parts as $part_id => $part) {
        $posted = str_replace([',', '$'], '', trim((string) ($prices[$part_id] ?? '')));
        $price = $posted !== '' && is_numeric($posted) ? round((float) $posted, 2) : (float) $part['unit_price'];
        $qty = (float) $part['quantity'];
        $tax_id = $one_tax ?? intval($part['tax_id']);
        if (function_exists('billingLineTax')) {
            [$subtotal, $tax] = billingLineTax($qty, $price, $tax_id); // ITFlow 26.11's tax engine
        } else {
            $subtotal = round($price * $qty, 2);
            $tax_percent = $tax_id ? (float) (mysqli_fetch_row(mysqli_query($mysqli, "SELECT tax_percent FROM taxes WHERE tax_id = $tax_id"))[0] ?? 0) : 0;
            $tax = round($subtotal * $tax_percent / 100, 2);
        }
        // invoice_items money columns are decimal(15,2)
        if ($price < 0 || abs($subtotal + $tax) >= 1e12) {
            return $fail('Check the price of ' . $part['name'] . ' - it is below zero or too large.');
        }
        $description = (string) $part['description'];
        if (!empty($opts['with_ticket']) && $part['ticket_number'] !== null) {
            $description = trim('Ticket ' . ticketReference($part) . "\n" . $description);
        }
        $lines[$part_id] = ['part' => $part, 'price' => $price, 'qty' => $qty, 'subtotal' => $subtotal, 'tax' => $tax, 'tax_id' => $tax_id, 'description' => $description];
        $amount += $subtotal;
    }

    $new = !$invoice_id;
    mysqli_begin_transaction($mysqli);
    try {
        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($opts['date'] ?? '')) ? (string) $opts['date'] : date('Y-m-d');
        $scope = (string) ($opts['scope'] ?? '') !== '' ? (string) $opts['scope'] : 'Parts';
        if (!$invoice_id && function_exists('billingInvoiceCreate')) {
            // ITFlow's own new draft (its numbering, the contract's net terms, its history line)
            $invoice_id = billingInvoiceCreate($client_id, $date, intval($opts['category_id'] ?? 0), $scope, (string) ($opts['by'] ?? mitProcWho()));
            $invoice = mysqli_fetch_assoc(mysqli_query($mysqli, "SELECT invoice_prefix, invoice_number FROM invoices WHERE invoice_id = " . intval($invoice_id)));
        }
        if (!$invoice_id) {
            $net_terms = function_exists('contractNetTerms') ? intval(contractNetTerms($client_id, $date)) : intval($config_default_net_terms); // ITFlow 3.5.0: terms come from the client's contract, else the default
            // The same numbering ITFlow uses (agent/post/ticket.php add_invoice_from_ticket)
            mysqli_query($mysqli, "UPDATE settings SET config_invoice_next_number = LAST_INSERT_ID(config_invoice_next_number), config_invoice_next_number = config_invoice_next_number + 1 WHERE company_id = 1");
            $number = mysqli_insert_id($mysqli);
            mysqli_query($mysqli, "INSERT INTO invoices SET invoice_prefix = '" . escapeSql($config_invoice_prefix) . "', invoice_number = $number, invoice_scope = '" . escapeSql($scope) . "',
                invoice_date = '$date', invoice_due = DATE_ADD('$date', INTERVAL $net_terms day), invoice_currency_code = '" . escapeSql($session_company_currency) . "',
                invoice_category_id = " . intval($opts['category_id'] ?? 0) . ", invoice_status = 'Draft', invoice_url_key = '" . randomString(32) . "', invoice_client_id = $client_id");
            $invoice_id = mysqli_insert_id($mysqli);
            $invoice = ['invoice_prefix' => $config_invoice_prefix, 'invoice_number' => $number];
            mysqli_query($mysqli, "INSERT INTO history SET history_status = 'Draft', history_description = '" . escapeSql('Invoice created ' . (string) ($opts['by'] ?? 'from parts')) . "', history_invoice_id = $invoice_id");
        }
        $order = intval(mysqli_fetch_row(mysqli_query($mysqli, "SELECT COALESCE(MAX(item_order), 0) FROM invoice_items WHERE item_invoice_id = $invoice_id"))[0]);
        foreach ($lines as $part_id => $line) {
            $part = $line['part'];
            // No item_product_id: stock was already taken when the part was used. The name is at most 200 (item_name's size).
            mysqli_query($mysqli, "INSERT INTO invoice_items SET item_name = '" . escapeSql(mb_substr($part['name'], 0, 200)) . "', item_description = '" . escapeSql($line['description']) . "',
                item_quantity = {$line['qty']}, item_price = {$line['price']}, item_subtotal = {$line['subtotal']}, item_tax = {$line['tax']}, item_total = " . ($line['subtotal'] + $line['tax']) . ", item_order = " . (++$order) . ",
                item_tax_id = " . intval($line['tax_id']) . ", item_invoice_id = $invoice_id");
            mysqli_query($mysqli, "UPDATE mit_ticket_parts SET invoice_id = $invoice_id, invoice_item_id = " . mysqli_insert_id($mysqli) . ", unit_price = {$line['price']}, billed_at = NOW() WHERE part_id = " . intval($part_id));
        }
        // The invoice's amount: ITFlow's own sums (taxes with the discount, the total), else its lines less its discount
        if (function_exists('billingRecalc')) {
            billingRecalc('invoice', $invoice_id);
        } else mysqli_query($mysqli, "UPDATE invoices SET invoice_amount = (SELECT COALESCE(SUM(item_total), 0) FROM invoice_items WHERE item_invoice_id = $invoice_id) - invoice_discount_amount WHERE invoice_id = $invoice_id");
        mysqli_commit($mysqli);
    } catch (Throwable $e) {
        mysqli_rollback($mysqli);
        error_log('mitPartsBill: ' . $e->getMessage());
        return $fail('The parts could not be billed - nothing was changed.');
    }
    $reference = $invoice['invoice_prefix'] . $invoice['invoice_number'];
    // A note on each ticket they came from
    $by_ticket = [];
    foreach ($lines as $line) {
        $by_ticket[intval($line['part']['ticket_id'])][] = $line['part'];
    }
    foreach ($by_ticket as $ticket_id => $ticket_parts) {
        if (!$ticket_id) {
            continue;
        }
        $n = count($ticket_parts);
        mysqli_query($mysqli, "INSERT INTO ticket_replies SET ticket_reply = '" . mitSqlHtml('Billed ' . $n . ' part' . ($n === 1 ? '' : 's') . ' on <a href="invoice.php?invoice_id=' . $invoice_id . '">' . escapeHtml($reference) . '</a>.') . "',
            ticket_reply_type = 'Internal', ticket_reply_time_worked = '00:00:00', ticket_reply_by = " . intval($session_user_id) . ", ticket_reply_ticket_id = $ticket_id");
        logAudit('Invoice', 'Edit', escapeSql(mitProcWho() . ' billed ' . $n . ' part(s) from ticket ' . ticketReference($ticket_parts[0]) . " on $reference"), $client_id, $invoice_id);
    }
    return ['invoice_id' => intval($invoice_id), 'reference' => $reference, 'count' => count($lines), 'amount' => round($amount, 2), 'new' => $new, 'error' => ''];
}

/*
 * ---------- tidying up after ITFlow deletes things (cron/mit_procurement_tidy.php) ----------
 */

/**
 * Hook before ITFlow deletes a ticket (functions/ticket.php ticketDeleteForGood, and the client
 * delete in agent/post/client.php): parts taken from stock and not yet billed go back on the shelf.
 * The part rows themselves go with the ticket (ON DELETE CASCADE).
 */
function mitTicketPartsDeleting($ticket_id) {
    global $mysqli;
    $ticket_id = intval($ticket_id);
    if (!$ticket_id || !mitTicketPartsReady()) {
        return;
    }
    $ticket = mysqli_fetch_assoc(mysqli_query($mysqli, "SELECT ticket_prefix, ticket_number FROM tickets WHERE ticket_id = $ticket_id"));
    if (!$ticket) {
        return;
    }
    $reference = ticketReference($ticket);
    $result = mysqli_query($mysqli, "SELECT product_id, quantity FROM mit_ticket_parts
        WHERE ticket_id = $ticket_id AND source = 'stock' AND invoice_id = 0 AND product_id > 0");
    while ($part = mysqli_fetch_assoc($result)) {
        // Notes say "Returned from ticket <ref>" so the ledger still nets out per ticket
        mitTicketPartStockReturn($reference, $part['product_id'], $part['quantity'], "Returned from ticket $reference (ticket deleted)");
    }
}

/**
 * ITFlow deletes clients and invoice lines without knowing about our rows, so once a day:
 *   - items still waiting to order for a ticket or client that is gone, or an invoice cancelled / deleted (or its line):
 *     cancelled (one already on a PO stays, as the order is real); PO lines still to come for a deleted client lose it;
 *   - parts billed on an invoice line that is gone: free to bill again.
 * Safe to run any number of times. Returns lines for the log.
 */
function mitProcTidy() {
    global $mysqli;
    $log = [];
    if (!mitProcReady() || !mitTicketPartsReady()) {
        return $log;
    }
    // A deleted ticket's parts go with it (foreign key, ON DELETE CASCADE) after mitTicketPartsDeleting
    // has put their stock back - so only the items to order and invoice links are left to tidy here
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
    mysqli_query($mysqli, "UPDATE mit_ticket_parts parts SET invoice_id = 0, invoice_item_id = 0, billed_at = NULL
        WHERE invoice_item_id > 0 AND NOT EXISTS (SELECT 1 FROM invoice_items WHERE invoice_items.item_id = parts.invoice_item_id)");
    if (($n = mysqli_affected_rows($mysqli)) > 0) {
        $log[] = "Freed $n part(s) whose invoice line was deleted";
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
    return $log;
}


/**
 * ITFlow's billingItemDelete (one guarded line): ticket parts billed on a deleted invoice line can be billed again at once
 * (To Bill, the ticket's Bill parts) - before, the daily tidy (mitProcTidy) freed them. Stock is not touched: billed parts
 * lines carry no item_product_id, so ITFlow returns nothing for them either.
 */
function mitTicketPartsLineGone($item_id) {
    global $mysqli;
    $item_id = intval($item_id);
    if ($item_id <= 0) {
        return;
    }
    try {
        mysqli_query($mysqli, "UPDATE mit_ticket_parts SET invoice_id = 0, invoice_item_id = 0, billed_at = NULL WHERE invoice_item_id = $item_id");
    } catch (Throwable $e) {
        // database update pending
    }
}

/**
 * An invoice line billed from ticket parts (mit_ticket_parts.invoice_item_id) keeps the parts' quantity: its stock was taken (or
 * ordered) by the part, and the line carries no product (ITFlow would not move stock for it), so a quantity changed on the invoice -
 * in ITFlow 26.11.8's page or the Edit Line window - would bill units nobody took. '' = fine, else why (change the part on the ticket).
 * Price, name, description and tax stay free to change.
 */
function mitPartLineQtyProblem($type, $item_id, $new_qty) {
    global $mysqli;
    $item_id = intval($item_id);
    if ($type !== 'invoice' || !$item_id || !mitTicketPartsReady()) {
        return '';
    }
    $row = mysqli_fetch_row(mysqli_query($mysqli, "SELECT SUM(quantity), COUNT(*) FROM mit_ticket_parts WHERE invoice_item_id = $item_id"));
    if (!$row || intval($row[1]) === 0) {
        return '';
    }
    $new_qty = round((float) str_replace(',', '', (string) $new_qty), 2);
    if (abs($new_qty - round((float) $row[0], 2)) < 0.005) {
        return '';
    }
    return 'This line was billed from parts on a ticket (' . rtrim(rtrim(number_format((float) $row[0], 2, '.', ''), '0'), '.') . ' of them), so it keeps their quantity. To bill another number, delete this line (the parts go back to To Bill), change the part on the ticket, then bill it again.';
}

