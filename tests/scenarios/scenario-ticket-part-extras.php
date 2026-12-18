<?php
/*
 * Parts on tickets are ITFlow's since 26.12.12 (functions/ticket_parts.php - stock comes off the shelf when a part is billed). Ours on top
 * (functions/mit_ticket_parts.php): where a part comes from (stock / to order / on hand), the order item a part to order is bought on, our
 * cost. Checks: a part to order goes on Purchasing's list and comes off it when changed back or removed; one already ordered can't be removed;
 * a part to order / on hand is billed without its product (it never was on the shelf), one from stock with it (ITFlow takes the stock); a part
 * on hand left off the bill takes nothing off the shelf. Then M077: our old parts (mit_ticket_parts) are copied into ITFlow's - stock taken for
 * one not billed yet goes back, a cancelled order is not billable, a payroll purchase follows its part, a second run copies nothing twice.
 */
require __DIR__ . '/bootstrap.php';
if (!function_exists('ticketPartSave') || !ticketPartsReady() || !function_exists('mitPartExtrasReady') || !mitPartExtrasReady()) {
    echo "  FAIL ITFlow's ticket parts or our extras (M077) are not here\n";
    exit(1);
}
$stamp = date('His');
[$client_id, $contact_id] = scenarioMakeClient("ZZ Part extras $stamp");
$GLOBALS['session_user_id'] = 1;
$GLOBALS['session_name'] = 'Scenario admin';
$GLOBALS['session_is_admin'] = true;
$_SESSION['user_id'] = 1;
$products = [];
$invoices = [];
$product = function ($name) use ($mysqli, &$products) {
    mysqli_query($mysqli, "INSERT INTO products SET product_name = '" . escapeSql($name) . "', product_price = 100, product_cost = 60, product_track_stock = 1,
        product_type = 'product', product_tax_id = 0, product_currency_code = 'USD', product_category_id = 0, product_created_at = NOW()");
    $id = intval(mysqli_insert_id($mysqli));
    $products[] = $id;
    productStockMove($id, 10, 'adjusted', ['note' => 'ZZ scenario shelf']);
    return $id;
};
$save = function ($ticket_id, array $in, $source, $cost = '', $part_id = 0) {
    $error = '';
    $id = ticketPartSave($ticket_id, $in, $part_id, $error);
    if ($id) {
        mitPartAfterSave($id, ['mit_part_present' => 1, 'mit_part_source' => $source, 'mit_part_cost' => $cost]);
    }
    return [$id, $error];
};
$order_status = function ($part_id) {
    $x = mitPartExtra($part_id);
    return intval($x['order_item_id']) ? (string) scenarioValue("SELECT order_item_status FROM order_items WHERE order_item_id = " . intval($x['order_item_id'])) : null;
};
$line_product = function ($part_id) {
    return intval(scenarioValue("SELECT item_product_id FROM invoice_items JOIN ticket_parts ON ticket_part_invoice_item_id = item_id WHERE ticket_part_id = " . intval($part_id)));
};
try {
    $ticket = scenarioMakeTicket($client_id, $contact_id);
    $p = $product("ZZ part router $stamp");

    // To order -> on Purchasing's list, with our cost
    [$order, $error] = $save($ticket, ['product_id' => $p, 'quantity' => 2], 'order', '55');
    scenarioCheck('a part to order is saved', [$order > 0, $error], [true, '']);
    $x = mitPartExtra($order);
    scenarioCheck('... is on the list to order, at our cost', [$x['source'], $order_status($order), (float) scenarioValue("SELECT order_item_cost FROM order_items WHERE order_item_id = " . intval($x['order_item_id']))], ['order', 'waiting', 55.0]);
    scenarioCheck('... linked to its ticket', intval(scenarioValue("SELECT ticket_id FROM mit_order_item_links WHERE order_item_id = " . intval($x['order_item_id']))), $ticket);
    scenarioCheck('... the Parts tab says To order', strpos(mitPartOrderBadge(ticketPartRow($order)), 'data-mit-part-badge="waiting"') !== false, true);
    scenarioCheck('our cost is kept', mitPartUnitCost(ticketPartRow($order)), 55.0);
    $first_item = intval($x['order_item_id']);
    // Changed back to stock while waiting -> off the list
    $save($ticket, ['product_id' => $p, 'quantity' => 2], 'stock', '', $order);
    scenarioCheck('changed to stock while waiting: off the list', [mitPartExtra($order)['source'], (string) scenarioValue("SELECT order_item_status FROM order_items WHERE order_item_id = $first_item")], ['stock', 'cancelled']);
    // ... and to order again -> a new item
    $save($ticket, ['product_id' => $p, 'quantity' => 2], 'order', '', $order);
    scenarioCheck('to order again: a new item on the list', [$order_status($order), intval(mitPartExtra($order)['order_item_id']) !== $first_item], ['waiting', true]);
    // Ordered -> can't be removed
    mysqli_query($mysqli, "UPDATE order_items SET order_item_status = 'ordered' WHERE order_item_id = " . intval(mitPartExtra($order)['order_item_id']));
    $error = '';
    scenarioCheck('an ordered part can\'t be removed', [ticketPartDelete($order, $error), strpos($error, 'ordered') !== false], [false, true]);
    $save($ticket, ['product_id' => $p, 'quantity' => 2], 'stock', '', $order);
    scenarioCheck('... nor changed to stock - it stays to order', [mitPartExtra($order)['source'], $order_status($order)], ['order', 'ordered']);
    // ... and its quantity follows the PO line (mitPartEditProblem in ITFlow's ticketPartSave)
    $error = '';
    scenarioCheck('an ordered part\'s quantity can\'t change', [ticketPartSave($ticket, ['product_id' => $p, 'quantity' => 5], $order, $error), strpos($error, 'purchase order') !== false, (float) ticketPartRow($order)['ticket_part_quantity']], [0, true, 2.0]);
    $error = '';
    scenarioCheck('... its description still can', ticketPartSave($ticket, ['product_id' => $p, 'quantity' => 2, 'description' => 'ZZ for the front desk'], $order, $error) === $order, true);
    // A waiting one removed -> off the list
    [$waiting] = $save($ticket, ['name' => 'ZZ cable to order', 'quantity' => 1, 'price' => '5'], 'order');
    $waiting_item = intval(mitPartExtra($waiting)['order_item_id']);
    $error = '';
    scenarioCheck('a part still waiting can be removed', ticketPartDelete($waiting, $error), true);
    scenarioCheck('... and comes off the list', (string) scenarioValue("SELECT order_item_status FROM order_items WHERE order_item_id = $waiting_item"), 'cancelled');

    // Billing: from stock takes the shelf, to order / on hand do not
    [$stock] = $save($ticket, ['product_id' => $p, 'quantity' => 1], 'stock');
    [$on_hand] = $save($ticket, ['product_id' => $p, 'quantity' => 1], 'other');
    scenarioCheck('on hand: the Parts tab says so', strpos(mitPartOrderBadge(ticketPartRow($on_hand)), 'data-mit-part-badge="other"') !== false, true);
    $shelf = (float) productOnHand($p);
    $error = '';
    $invoice_id = intval(ticketPartsBillInvoice($client_id, [$stock => '', $order => '', $on_hand => ''], ['by' => 'Scenario admin', 'include_open' => true], $error)['invoice_id'] ?? 0);
    $invoices[] = intval($invoice_id);
    scenarioCheck('the three parts are billed', [$invoice_id > 0, $error], [true, '']);
    scenarioCheck('from stock: its line carries the product', $line_product($stock), $p);
    scenarioCheck('to order / on hand: their lines carry none', [$line_product($order), $line_product($on_hand)], [0, 0]);
    scenarioCheck('only the stock part came off the shelf', round($shelf - (float) productOnHand($p), 2), 1.0);

    // Left off the bill: on hand takes nothing, from stock does (ITFlow's write-off)
    [$off_hand] = $save($ticket, ['product_id' => $p, 'quantity' => 1], 'other');
    [$off_stock] = $save($ticket, ['product_id' => $p, 'quantity' => 1], 'stock');
    $shelf = (float) productOnHand($p);
    ticketPartWriteOff($client_id, [$off_hand], 'Scenario admin');
    scenarioCheck('an on-hand part left off the bill takes nothing off the shelf', round($shelf - (float) productOnHand($p), 2), 0.0);
    ticketPartWriteOff($client_id, [$off_stock], 'Scenario admin');
    scenarioCheck('control - a stock part left off the bill does', round($shelf - (float) productOnHand($p), 2), 1.0);

    // M077: our old parts into ITFlow's
    $old_ticket = scenarioMakeTicket($client_id, $contact_id);
    $q = $product("ZZ part old switch $stamp");
    $old = function (array $set) use ($mysqli, $old_ticket, $client_id) {
        $sql = [];
        foreach ($set + ['ticket_id' => $old_ticket, 'client_id' => $client_id, 'name' => 'ZZ old part', 'quantity' => 1, 'unit_price' => 20, 'created_by' => 1] as $k => $v) {
            $sql[] = "$k = " . ($v === null ? 'NULL' : "'" . escapeSql((string) $v) . "'");
        }
        mysqli_query($mysqli, "INSERT INTO mit_ticket_parts SET " . implode(', ', $sql) . ", created_at = NOW()");
        return intval(mysqli_insert_id($mysqli));
    };
    $old_ref = ticketReference(ticketRow($old_ticket));
    // A part with no name (a purchase or an API part) - stopped production's first run here, leaving every later part behind (26.12.12.2)
    $old_noname = $old(['name' => '', 'source' => 'other']);
    // Our old way: a part from stock took the shelf when added - "Used on ticket <ref>" (and "Returned from ticket <ref> (part changed)")
    $old_stock = $old(['product_id' => $q, 'quantity' => 3, 'source' => 'stock', 'unit_cost' => 40]);
    productStockMove($q, -4, 'sold', ['note' => "Used on ticket $old_ref"]);
    productStockMove($q, 1, 'returned', ['note' => "Returned from ticket $old_ref (part changed)"]);
    // Billed on a real invoice line (no product on it - our old billing), and one "billed" on a line that is gone
    $old_invoice = billingInvoiceCreate($client_id, date('Y-m-d'), 0, '', 'Scenario admin');
    $invoices[] = intval($old_invoice);
    $old_item = billingItemSave('invoice', $old_invoice, ['name' => 'ZZ old billed', 'qty' => 2, 'price' => 20, 'tax_id' => 0, 'product_id' => 0], 0, $line_error);
    $old_billed = $old(['product_id' => $q, 'quantity' => 2, 'source' => 'stock', 'invoice_id' => $old_invoice, 'invoice_item_id' => $old_item]);
    productStockMove($q, -2, 'sold', ['note' => "Used on ticket $old_ref"]);
    $old_gone = $old(['name' => 'ZZ old line gone', 'source' => 'other', 'invoice_id' => 999999, 'invoice_item_id' => 999999]);
    // Added while its product kept no stock count: took nothing (the product counts stock now)
    $r = $product("ZZ part old untracked $stamp");
    $old_untracked = $old(['product_id' => $r, 'quantity' => 2, 'source' => 'stock']);
    // Orders: waiting, ordered, received
    $order_rows = [];
    foreach (['waiting', 'ordered', 'received'] as $status) {
        mysqli_query($mysqli, "INSERT INTO order_items SET order_item_name = 'ZZ old $status', order_item_quantity = 1, order_item_status = '$status', order_item_source = 'manual', order_item_client_id = $client_id");
        $order_rows[$status] = [intval(mysqli_insert_id($mysqli)), 0];
        $order_rows[$status][1] = $old(['name' => "ZZ old $status", 'product_id' => $q, 'source' => 'order', 'proc_item_id' => $order_rows[$status][0], 'unit_cost' => 33]);
    }
    mysqli_query($mysqli, "INSERT INTO order_items SET order_item_name = 'ZZ old cancelled', order_item_quantity = 1, order_item_status = 'cancelled', order_item_source = 'manual'");
    $cancelled_item = intval(mysqli_insert_id($mysqli));
    $old_cancelled = $old(['name' => 'ZZ old cancelled', 'source' => 'order', 'proc_item_id' => $cancelled_item]);
    $old_other = $old(['name' => 'ZZ old purchase', 'source' => 'other', 'unit_cost' => 12.5]);
    $reimb = 0;
    if (scenarioValue("SHOW TABLES LIKE 'mit_reimbursements'")) {
        mysqli_query($mysqli, "INSERT INTO mit_reimbursements SET user_id = 1, kind = 'purchase', entry_date = CURDATE(), amount = 12.5, description = 'ZZ old purchase', part_id = $old_other, ticket_id = $old_ticket");
        $reimb = intval(mysqli_insert_id($mysqli));
    }
    $shelf = (float) productOnHand($q);
    $run = function () use ($mysqli) {
        if (!defined('ITFLOW_MIT_DB_UPDATES')) {
            define('ITFLOW_MIT_DB_UPDATES', true);
        }
        include dirname(__DIR__, 2) . '/admin/database_updates/mountaineerit/M077.php';
    };
    $run();
    $new = function ($old_id) {
        return intval(scenarioValue("SELECT ticket_part_id FROM mit_ticket_part_extras WHERE old_part_id = " . intval($old_id)));
    };
    scenarioCheck('M077: every old part copied', [$new($old_stock) > 0, $new($old_billed) > 0, $new($old_cancelled) > 0, $new($old_other) > 0], [true, true, true, true]);
    scenarioCheck('a part with no name is copied as "Purchase" and the parts after it too', [$new($old_noname) > 0 ? ticketPartRow($new($old_noname))['ticket_part_name'] : 'not copied', $new($old_other) > 0], ['Purchase', true]);
    $row = ticketPartRow($new($old_stock));
    scenarioCheck('... keeping ticket, product, quantity, price', [intval($row['ticket_part_ticket_id']), intval($row['ticket_part_product_id']), (float) $row['ticket_part_quantity'], (float) $row['ticket_part_price']], [$old_ticket, $q, 3.0, 20.0]);
    scenarioCheck('... and our cost and where it came from', [mitPartExtra($new($old_stock))['source'], mitPartUnitCost($row), mitPartExtra($new($old_other))['source']], ['stock', 40.0, 'other']);
    scenarioCheck('the stock an unbilled part took goes back (taken again when billed)', round((float) productOnHand($q) - $shelf, 2), 3.0);
    scenarioCheck('a part that took nothing (no stock count then) puts nothing back', (float) productOnHand($r), 10.0);
    $billed_row = ticketPartRow($new($old_billed));
    scenarioCheck('a billed one keeps its invoice and line, and what it took', [intval($billed_row['ticket_part_invoice_id']), intval($billed_row['ticket_part_invoice_item_id']), (float) $billed_row['ticket_part_stock_taken']], [intval($old_invoice), intval($old_item), 2.0]);
    scenarioCheck('one "billed" on a line that is gone is to bill again', [intval(ticketPartRow($new($old_gone))['ticket_part_invoice_id']), ticketPartState(ticketPartRow($new($old_gone)))], [0, 'to_bill']);
    foreach ($order_rows as $status => [$item, $old_id]) {
        $x = mitPartExtra($new($old_id));
        scenarioCheck("order $status: to order on its item, billable, our cost", [$x['source'], intval($x['order_item_id']), $x['order_status'], intval(ticketPartRow($new($old_id))['ticket_part_billable']), mitPartUnitCost(ticketPartRow($new($old_id)))], ['order', $item, $status, 1, 33.0]);
    }
    // The billed part's line deleted, then billed again: its stock was taken when it was added - not taken again; removing it puts it back
    $on_shelf = (float) productOnHand($q);
    billingItemDelete('invoice', $old_invoice, $old_item);
    scenarioCheck('its line deleted: the part is to bill, nothing moved', [intval(ticketPartRow($new($old_billed))['ticket_part_invoice_id']), (float) productOnHand($q)], [0, $on_shelf]);
    mysqli_query($mysqli, "UPDATE tickets SET ticket_status = " . TICKET_STATUS_RESOLVED . " WHERE ticket_id = $old_ticket");
    $error = '';
    $again = ticketPartsBillInvoice($client_id, [$new($old_billed) => ''], ['by' => 'Scenario admin', 'invoice_id' => $old_invoice], $error);
    scenarioCheck('billed again: not taken off the shelf twice', [intval($again['parts'] ?? 0), $error, (float) productOnHand($q)], [1, '', $on_shelf]);
    billingItemDelete('invoice', $old_invoice, intval(ticketPartRow($new($old_billed))['ticket_part_invoice_item_id']));
    ticketPartDelete($new($old_billed), $error);
    scenarioCheck('removed: what it took goes back', round((float) productOnHand($q) - $on_shelf, 2), 2.0);
    // The order parts: received ones billed without their product (they never were on the shelf)
    $on_shelf = (float) productOnHand($q);
    $error = '';
    $order_bill = ticketPartsBillInvoice($client_id, [$new($order_rows['received'][1]) => ''], ['by' => 'Scenario admin', 'invoice_id' => $old_invoice], $error);
    scenarioCheck('a received order part billed without its product, nothing off the shelf', [intval($order_bill['parts'] ?? 0), $line_product($new($order_rows['received'][1])), (float) productOnHand($q)], [1, 0, $on_shelf]);
    scenarioCheck('a cancelled order not billed is not billable', intval(ticketPartRow($new($old_cancelled))['ticket_part_billable']), 0);
    if ($reimb) {
        scenarioCheck('a payroll purchase follows its part', intval(scenarioValue("SELECT part_id FROM mit_reimbursements WHERE reimb_id = $reimb")), $new($old_other));
    }
    $count = intval(scenarioValue("SELECT COUNT(*) FROM ticket_parts WHERE ticket_part_ticket_id = $old_ticket"));
    $shelf_now = (float) productOnHand($q);
    $run();
    scenarioCheck('a second run copies nothing twice, puts back nothing twice', [intval(scenarioValue("SELECT COUNT(*) FROM ticket_parts WHERE ticket_part_ticket_id = $old_ticket")), (float) productOnHand($q)], [$count, $shelf_now]);
    if ($reimb) {
        mysqli_query($mysqli, "DELETE FROM mit_reimbursements WHERE reimb_id = $reimb");
    }
    mysqli_query($mysqli, "DELETE FROM mit_ticket_parts WHERE ticket_id = $old_ticket");
    mysqli_query($mysqli, "DELETE FROM order_items WHERE order_item_id = $cancelled_item");
    foreach ($order_rows as [$item]) {
        mysqli_query($mysqli, "DELETE FROM order_items WHERE order_item_id = $item");
    }
} finally {
    foreach (array_filter($invoices) as $invoice_id) {
        mysqli_query($mysqli, "DELETE FROM invoice_items WHERE item_invoice_id = $invoice_id");
        mysqli_query($mysqli, "DELETE FROM history WHERE history_invoice_id = $invoice_id");
        mysqli_query($mysqli, "DELETE FROM invoices WHERE invoice_id = $invoice_id");
    }
    $tickets = implode(',', array_map('intval', $GLOBALS['scenario_tickets'] ?? [])) ?: '0';
    mysqli_query($mysqli, "DELETE o, l FROM order_items o JOIN mit_order_item_links l ON l.order_item_id = o.order_item_id WHERE l.ticket_id IN ($tickets)");
    if ($products) {
        $in = implode(',', $products);
        mysqli_query($mysqli, "DELETE FROM product_stock WHERE stock_product_id IN ($in)");
        mysqli_query($mysqli, "DELETE FROM products WHERE product_id IN ($in)");
    }
    scenarioCleanup();
}
exit($GLOBALS['mit_scenario_failed'] ? 1 : 0);
