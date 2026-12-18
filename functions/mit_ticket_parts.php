<?php

/*
 * Mountaineer IT - our add-ons to ITFlow's parts on tickets (26.12.12.1, the user's choice: ITFlow's parts, ours as add-ons).
 *
 * ITFlow 26.12.12 has its own parts (functions/ticket_parts.php, ticket_parts): from Products or typed in, priced with Sales access,
 * billed with the ticket's time (Invoice, Unbilled Time), a product that tracks stock coming off the shelf when the part is billed.
 * Our Parts box is gone; M077 copied its parts into ITFlow's table. What stays ours, in mit_ticket_part_extras (ticket_part_id PK FK
 * ticket_parts CASCADE):
 *   - where a part comes from (`source`): stock - ITFlow's own way, off the shelf when billed; order - bought for this ticket through
 *     Purchasing (an order item, `order_item_id`); other - on hand, never from the shelf. order / other parts are billed without their
 *     product (mitPartBillProductId - one line in ITFlow's ticketPartsBillInvoice) and are never written off the shelf (mitPartWritesOffStock -
 *     one line in ticketPartWriteOff): what was bought for the ticket never went on the shelf.
 *   - our cost (`unit_cost`) - the client profitability report's parts cost; set by someone with Sales edit, else the product's / the PO line's.
 * The part window gets "Comes from" and "Our cost" (mitPartOrderField - one line in agent/modals/ticket/ticket_part.php), saved after ITFlow's
 * ticketPartSave (mitPartAfterSave - one line in agent/post/ticket.php ticket_part_save); a part on a purchase order can't be removed (mitPartDeleteProblem -
 * one line at the start of ITFlow's ticketPartDelete, which also takes a part still waiting to order off the list); each part in the Parts tab says
 * where its order is (mitPartOrderBadge - one line in the tab's rows).
 */

const MIT_PART_SOURCES = ['stock' => 'From stock', 'order' => 'To order (Purchasing)', 'other' => 'On hand - not from stock'];

/** ITFlow's parts and our table (M077) are there. */
function mitPartExtrasReady() {
    global $mysqli;
    static $ready = null;
    if ($ready === null) {
        try {
            $ready = function_exists('ticketPartsReady') && ticketPartsReady()
                && mysqli_num_rows(mysqli_query($mysqli, "SHOW TABLES LIKE 'mit_ticket_part_extras'")) === 1;
        } catch (Throwable $e) {
            $ready = false;
        }
    }
    return $ready;
}

/** Our extras for these parts: ticket_part_id => [source, order_item_id, unit_cost, order_status, po_id, po_number]. A part with no row is from stock. */
function mitPartExtras(array $part_ids) {
    global $mysqli;
    $ids = array_filter(array_map('intval', $part_ids));
    $out = [];
    if (!$ids || !mitPartExtrasReady()) {
        return $out;
    }
    $po = mysqli_num_rows(mysqli_query($mysqli, "SHOW TABLES LIKE 'po_items'")) === 1;
    $result = mysqli_query($mysqli, "SELECT x.ticket_part_id, x.source, x.order_item_id, x.unit_cost, o.order_item_status AS order_status"
        . ($po ? ", (SELECT po.po_id FROM po_items l JOIN purchase_orders po ON po.po_id = l.po_item_po_id AND po.po_status <> 'cancelled' WHERE l.po_item_order_item_id = x.order_item_id LIMIT 1) AS po_id,
            (SELECT CONCAT(po.po_prefix, po.po_number) FROM po_items l JOIN purchase_orders po ON po.po_id = l.po_item_po_id AND po.po_status <> 'cancelled' WHERE l.po_item_order_item_id = x.order_item_id LIMIT 1) AS po_number" : ', NULL AS po_id, NULL AS po_number') . "
        FROM mit_ticket_part_extras x LEFT JOIN order_items o ON o.order_item_id = x.order_item_id
        WHERE x.ticket_part_id IN (" . implode(',', $ids) . ")");
    while ($row = mysqli_fetch_assoc($result)) {
        $out[intval($row['ticket_part_id'])] = $row;
    }
    return $out;
}

/** One part's extras, with the defaults. */
function mitPartExtra($part_id) {
    return (mitPartExtras([$part_id])[intval($part_id)] ?? []) + ['source' => 'stock', 'order_item_id' => 0, 'unit_cost' => null, 'order_status' => null, 'po_id' => null, 'po_number' => null];
}

/** May the signed-in agent see and set our cost? Sales edit, as ITFlow's prices. */
function mitPartsSeeCost() {
    return function_exists('ticketPartCanPrice') && ticketPartCanPrice(2);
}

/** "Comes from" and "Our cost" in ITFlow's part window (agent/modals/ticket/ticket_part.php). */
function mitPartOrderField($part) {
    if (!mitPartExtrasReady()) {
        return '';
    }
    $x = $part ? mitPartExtra($part['ticket_part_id']) : mitPartExtra(0);
    $locked = $x['source'] === 'order' && !in_array($x['order_status'], [null, 'waiting', 'cancelled'], true);
    $html = '<div class="col-12" data-mit-part-source><input type="hidden" name="mit_part_present" value="1"><label class="form-label">Comes from</label>';
    if ($locked) {
        $html .= '<div class="form-control-plaintext py-0"><i class="fas fa-fw fa-shopping-cart me-1"></i>Ordered' . ($x['po_number'] ? ' on ' . escapeHtml($x['po_number']) : '')
            . ' - change it there</div><input type="hidden" name="mit_part_source" value="order">';
        // The quantity and product follow the PO line (mitPartEditProblem refuses a change) - shown so in ITFlow's window
        $html .= '<script>(function (f) { if (!f) { return; } var q = f.querySelector("[data-part-qty]"); if (q) { q.readOnly = true; q.title = "Ordered - change it on the purchase order"; }'
            . ' var p = f.querySelector("[data-part-product]"); if (p) { p.disabled = true; var h = document.createElement("input"); h.type = "hidden"; h.name = p.name; h.value = p.value; p.after(h); } })(document.currentScript.closest("form"));</script>';
    } else {
        $html .= '<div class="btn-group w-100 flex-wrap" role="group">';
        foreach (MIT_PART_SOURCES as $key => $label) {
            $id = 'mitPartSource' . ucfirst($key);
            $html .= '<input type="radio" class="btn-check" name="mit_part_source" id="' . $id . '" value="' . $key . '"' . ($x['source'] === $key ? ' checked' : '') . '>'
                . '<label class="btn btn-outline-secondary" for="' . $id . '">' . escapeHtml($label) . '</label>';
        }
        $html .= '</div><div class="form-text">To order puts it on Purchasing\'s To Order list for this ticket; what is bought for it, and what was on hand, never comes off the shelf.</div>';
    }
    $html .= '</div>';
    if (mitPartsSeeCost()) {
        $cost = $x['unit_cost'] !== null ? number_format((float) $x['unit_cost'], 2, '.', '') : '';
        $html .= '<div class="col-md-6" data-mit-part-cost><label class="form-label">Our cost</label><div class="input-group"><span class="input-group-text"><i class="fas fa-fw fa-tag"></i></span>'
            . '<input type="text" class="form-control text-end" name="mit_part_cost" inputmode="decimal" value="' . escapeHtml($cost) . '" placeholder="The product\'s cost"></div>'
            . '<div class="form-text">Each - for Client Profitability. Not on the invoice.</div></div>';
    }
    return $html;
}

/** After ITFlow's ticketPartSave (agent/post/ticket.php): where it comes from, our cost, and the order item kept in step. '' or a note for the message. */
function mitPartAfterSave($part_id, array $post) {
    global $mysqli;
    $part_id = intval($part_id);
    if (!$part_id || empty($post['mit_part_present']) || !mitPartExtrasReady()) {
        return '';
    }
    $part = ticketPartRow($part_id);
    if (!$part) {
        return '';
    }
    $old = mitPartExtra($part_id);
    $source = isset(MIT_PART_SOURCES[$post['mit_part_source'] ?? '']) ? $post['mit_part_source'] : 'stock';
    $product_id = intval($part['ticket_part_product_id']);
    // Our cost: typed by someone who may, else what it had, else the product's
    $cost = $old['unit_cost'] !== null ? (float) $old['unit_cost'] : null;
    if (mitPartsSeeCost() && isset($post['mit_part_cost'])) {
        $typed = trim(str_replace([',', '$'], '', (string) $post['mit_part_cost']));
        $cost = $typed === '' || !is_numeric($typed) || (float) $typed < 0 ? null : round((float) $typed, 2);
    }
    if ($cost === null && $product_id) {
        $product_cost = (float) getFieldById('products', $product_id, 'product_cost');
        $cost = $product_cost > 0 ? $product_cost : null;
    }
    $ticket = ticketRow(intval($part['ticket_part_ticket_id']));
    $order_item_id = intval($old['order_item_id']);
    $note = '';
    $waiting = $order_item_id && $old['order_status'] === 'waiting';
    if ($source === 'order') {
        $name = (string) $part['ticket_part_name'];
        $description = trim((string) $part['ticket_part_description']);
        $qty = round((float) $part['ticket_part_quantity'], 2);
        if ($waiting) {
            mysqli_query($mysqli, "UPDATE order_items SET order_item_name = '" . escapeSql(mb_substr($name, 0, 255)) . "', order_item_description = " . ($description === '' ? 'NULL' : "'" . escapeSql($description) . "'") . ",
                order_item_quantity = $qty, order_item_cost = " . ($cost === null ? 'NULL' : $cost) . ", order_item_product_id = $product_id
                WHERE order_item_id = $order_item_id AND order_item_status = 'waiting'");
        } elseif (!$order_item_id || $old['order_status'] === 'cancelled' || $old['order_status'] === null) {
            $order_item_id = function_exists('mitProcAddItem') ? mitProcAddItem(['source' => 'ticket', 'ticket_id' => intval($part['ticket_part_ticket_id']),
                'client_id' => intval($ticket['ticket_client_id'] ?? 0), 'project_id' => intval($ticket['ticket_project_id'] ?? 0), 'product_id' => $product_id,
                'name' => $name, 'description' => $description, 'quantity' => $qty, 'unit_cost' => $cost, 'note' => 'Part for ticket ' . ticketReference($ticket)]) : 0;
            $note = $order_item_id ? ' - it is on the list to order' : '';
        }
    } elseif ($waiting) {
        // No longer to order: off the list while nothing was ordered
        mysqli_query($mysqli, "UPDATE order_items SET order_item_status = 'cancelled' WHERE order_item_id = $order_item_id AND order_item_status = 'waiting'");
        $order_item_id = 0;
    } elseif ($old['source'] === 'order' && !in_array($old['order_status'], [null, 'cancelled'], true)) {
        $source = 'order'; // already on a purchase order - it stays one
    }
    mysqli_query($mysqli, "INSERT INTO mit_ticket_part_extras SET ticket_part_id = $part_id, source = '$source', order_item_id = " . intval($order_item_id) . ", unit_cost = " . ($cost === null ? 'NULL' : $cost) . "
        ON DUPLICATE KEY UPDATE source = VALUES(source), order_item_id = VALUES(order_item_id), unit_cost = VALUES(unit_cost)");
    return $note;
}

/**
 * ITFlow's ticketPartsBillInvoice (one line): a part bought for the ticket or on hand is billed without its product, so no stock comes off
 * the shelf. So is one that already took its stock (ticket_part_stock_taken - a part of ours billed before M077 whose invoice line was
 * deleted: our old parts took the shelf when added, and that line carried no product to give it back).
 */
function mitPartBillProductId(array $part, $product_id) {
    if (!$product_id || !mitPartExtrasReady()) {
        return $product_id;
    }
    if ((float) ($part['ticket_part_stock_taken'] ?? 0) > 0) {
        return 0;
    }
    return mitPartExtra($part['ticket_part_id'])['source'] === 'stock' ? $product_id : 0;
}

/**
 * ITFlow's ticketPartSave (one line, after the quantity is read): '' to go on, or why not. A part to order that is on a purchase order (ordered
 * or received) keeps its quantity and product - the PO line holds them; change it there (or take it off the PO) first.
 */
function mitPartEditProblem(array $old, $quantity, $product_id) {
    if (!mitPartExtrasReady()) {
        return '';
    }
    $x = mitPartExtra($old['ticket_part_id']);
    if ($x['source'] !== 'order' || in_array($x['order_status'], [null, 'waiting', 'cancelled'], true)) {
        return '';
    }
    if (round((float) $quantity, 2) != round((float) $old['ticket_part_quantity'], 2) || intval($product_id) !== intval($old['ticket_part_product_id'])) {
        return 'It is ordered' . ($x['po_number'] ? ' on ' . $x['po_number'] : '') . ' - its quantity and product follow the purchase order. Change them there first.';
    }
    return '';
}

/** ITFlow's ticketPartWriteOff (one line): only a part from stock is written off the shelf - and not one that took its stock already (above). */
function mitPartWritesOffStock(array $part) {
    if (mitPartExtrasReady() && (float) ($part['ticket_part_stock_taken'] ?? 0) > 0) {
        return false;
    }
    return !mitPartExtrasReady() || mitPartExtra($part['ticket_part_id'])['source'] === 'stock';
}

/** ITFlow's ticketPartDelete (one line at its start): '' to go on, or why not. A part still waiting to order comes off the list. */
function mitPartDeleteProblem(array $part) {
    global $mysqli;
    if (!mitPartExtrasReady()) {
        return '';
    }
    $x = mitPartExtra($part['ticket_part_id']);
    if ($x['source'] !== 'order' || !intval($x['order_item_id'])) {
        return '';
    }
    // On its way (ordered / partly received) - it can't be taken off; one that has arrived can, as before
    if (in_array($x['order_status'], ['ordered', 'partial'], true)) {
        return 'It is ordered' . ($x['po_number'] ? ' on ' . $x['po_number'] : '') . ' - take it off the purchase order first.';
    }
    mysqli_query($mysqli, "UPDATE order_items SET order_item_status = 'cancelled', order_item_note = LEFT(CONCAT_WS(' - ', NULLIF(order_item_note, ''), 'Taken off its ticket'), 255)
        WHERE order_item_id = " . intval($x['order_item_id']) . " AND order_item_status = 'waiting'");
    return '';
}

/** Under a part in ITFlow's Parts tab: where its order is, and where it comes from when not the shelf. */
function mitPartOrderBadge(array $part) {
    if (!mitPartExtrasReady()) {
        return '';
    }
    $x = mitPartExtra($part['ticket_part_id']);
    if ($x['source'] === 'other') {
        return '<span class="badge rounded-pill text-bg-light border ms-1" data-mit-part-badge="other">On hand</span>';
    }
    if ($x['source'] !== 'order') {
        return '';
    }
    $states = ['waiting' => ['To order', 'text-bg-warning'], 'ordered' => ['Ordered', 'text-bg-info'], 'partial' => ['Partly received', 'text-bg-info'],
        'received' => ['Received', 'text-bg-success'], 'cancelled' => ['Order cancelled', 'text-bg-secondary']];
    [$label, $class] = $states[(string) $x['order_status']] ?? ['To order', 'text-bg-warning'];
    $po = $x['po_number'] ? ' ' . escapeHtml($x['po_number']) : '';
    $link = $x['po_id'] && function_exists('poLevel') && poLevel() >= 1;
    return $link
        ? '<a href="/agent/purchase_order.php?po_id=' . intval($x['po_id']) . '" class="badge rounded-pill ' . $class . ' ms-1 text-decoration-none" data-mit-part-badge="' . escapeHtml((string) $x['order_status']) . '">' . $label . $po . '</a>'
        : '<span class="badge rounded-pill ' . $class . ' ms-1" data-mit-part-badge="' . escapeHtml((string) $x['order_status']) . '">' . $label . $po . '</span>';
}

/** Our cost of a part: ours, else its product's. null = not known. */
function mitPartUnitCost(array $part) {
    $x = mitPartExtra($part['ticket_part_id']);
    if ($x['unit_cost'] !== null) {
        return (float) $x['unit_cost'];
    }
    $product_cost = intval($part['ticket_part_product_id']) ? (float) getFieldById('products', intval($part['ticket_part_product_id']), 'product_cost') : 0;
    return $product_cost > 0 ? $product_cost : null;
}
