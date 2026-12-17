<?php
/*
 * Procurement end to end on real rows - ITFlow 26.12's Purchasing (functions/purchase_orders.php) with our extras on it
 * (functions/mit_procurement*.php), the parts the stock scenario does not cover:
 *  - approval: over the limit / a line with no cost needs approving (ITFlow's); "their own" = made OR shaped it (our hook in
 *    poMayApprove - a non-admin Full approver who added a line may not approve it while another can); the approve window's
 *    total must still be the PO's (our hook in poDecide); our switches po_app / po_email for the approvers' notices (poTell);
 *  - receiving a ticket part (ITFlow's parts since 26.12.12, ours: to order): partial then the rest, serials, one asset per unit
 *    (ITFlow's), the assets linked to the ticket, the part pointed at its asset, internal notes, what was done kept in
 *    mit_po_receipt_extras; a ticket part never goes on the shelf (a tracked product); our own stock does (ITFlow's);
 *  - cancel -> items waiting again (ITFlow's);
 *  - the order item follows the part, an ordered part can't be removed, billing with tax onto a new draft (ITFlow's), not billed
 *    twice, a cancelled or removed order item shows as not ordered;
 *  - invoice line order status and the project card's numbers.
 */
require __DIR__ . '/bootstrap.php';
$client_id = scenarioClient();
$vendor = intval(mysqli_fetch_row(mysqli_query($mysqli, "SELECT vendor_id FROM vendors WHERE vendor_client_id = 0 AND vendor_archived_at IS NULL ORDER BY vendor_id LIMIT 1"))[0] ?? 0);
$admin_id = $session_user_id;
$made = ['products' => [], 'items' => [], 'pos' => [], 'tickets' => [], 'invoices' => [], 'assets' => [], 'taxes' => [], 'projects' => []];
$q1 = function ($sql) use ($mysqli) {
    $row = mysqli_fetch_row(mysqli_query($mysqli, $sql));
    return $row ? $row[0] : null;
};
$saved_settings = mysqli_fetch_assoc(mysqli_query($mysqli, "SELECT config_po_approval_over FROM settings WHERE company_id = 1"));
$saved_notify = [mitSetting('notify_po_app'), mitSetting('notify_po_email')];
// Before poSettings() first reads them (it keeps them for the request)
mysqli_query($mysqli, "UPDATE settings SET config_po_approval_over = 500 WHERE company_id = 1");
$product = function ($name, $stock, $track = 1) use ($mysqli, &$made) {
    mysqli_query($mysqli, "INSERT INTO products SET product_name = '" . escapeSql($name) . "', product_price = 100, product_track_stock = $track, product_type = 'product', product_cost = 60,
        product_currency_code = 'USD', product_tax_id = 0, product_category_id = 0");
    $id = $made['products'][] = mysqli_insert_id($mysqli);
    if ($stock) {
        productStockMove($id, $stock, 'received', ['note' => 'scenario']);
    }
    return $id;
};
$item = function (array $fields) use (&$made) {
    return $made['items'][] = mitProcAddItem($fields + ['vendor_id' => 0, 'project_id' => 0, 'product_id' => 0]);
};
$po = function (array $item_ids) use ($vendor, &$made) {
    $id = poCreate($vendor, $item_ids, $error);
    if (!$id) {
        echo "       poCreate: $error\n";
    }
    $made['pos'][] = $id;
    return $id;
};
// Send for approval when it needs it, else straight to ordered - as the PO page offers
$order = function ($po_id) {
    $row = poRow($po_id);
    if (poNeedsApproval($row)) {
        poSendForApproval($row, $error);
        poDecide(poRow($po_id), true, '', $error);
    }
    poMarkOrdered(poRow($po_id), date('Y-m-d'), '', $error);
    return poRow($po_id)['po_status'];
};
$line_of = function ($po_id, $n = 0) {
    return intval(poItems($po_id)[$n]['po_item_id'] ?? 0);
};
$as = function ($user_id, $role_id, $admin) {
    $GLOBALS['session_user_id'] = $user_id;
    $GLOBALS['session_user_role'] = $role_id;
    $GLOBALS['session_is_admin'] = $admin;
    $GLOBALS['session_name'] = $admin ? 'Scenario admin' : 'Scenario buyer';
    $GLOBALS['client_access_array'] = $GLOBALS['client_access_array'] ?? [];
    $GLOBALS['client_deny_array'] = $GLOBALS['client_deny_array'] ?? [];
};
try {
    scenarioCheck('Purchasing is on and ready', mitProcOn(), true);
    scenarioCheck('the scenario admin has Full Purchasing (poLevel keeps it for the run)', poLevel(), 3);

    // 1. Approval rules (ITFlow's)
    $a = $po([$item(['name' => 'ZZ scen cable', 'quantity' => 2, 'unit_cost' => 100, 'client_id' => $client_id])]);
    scenarioCheck('200 under 500: no approval needed', poNeedsApproval(poRow($a)), false);
    $b = $po([$item(['name' => 'ZZ scen free thing', 'quantity' => 1, 'unit_cost' => null, 'client_id' => $client_id])]);
    scenarioCheck('a line with no cost: needs approval', poNeedsApproval(poRow($b)), true);
    $c = $po([$item(['name' => 'ZZ scen server', 'quantity' => 6, 'unit_cost' => 100, 'client_id' => $client_id])]);
    scenarioCheck('600 over 500: needs approval', poNeedsApproval(poRow($c)), true);
    scenarioCheck('PO total from lines', (float) poRow($c)['po_total'], 600.0);
    scenarioCheck('the item went on the PO as ordered', $q1("SELECT order_item_status FROM order_items WHERE order_item_id = " . intval(poItems($c)[0]['po_item_order_item_id'])), 'ordered');

    // 2. Self-approval: shaping counts (our hook), the total seen (our hook), our notification switches
    $full_role = intval($q1("SELECT user_role_id FROM user_role_permissions urp JOIN modules m ON m.module_id = urp.module_id JOIN user_roles r ON r.role_id = urp.user_role_id
        WHERE m.module_name = 'module_procurement' AND urp.user_role_permission_level = 3 AND r.role_is_admin = 0 LIMIT 1"))
        // None on this install: any non-admin role - poLevel() keeps the Full level it read first in this run, so the buyer acts as Full
        ?: intval($q1("SELECT role_id FROM user_roles WHERE role_is_admin = 0 ORDER BY role_id LIMIT 1"));
    // Any other agent, acting with that role for the session (poApprovers still finds the admin as another approver)
    $buyer = $full_role ? intval($q1("SELECT user_id FROM users WHERE user_type = 1 AND user_id != $admin_id ORDER BY user_id LIMIT 1")) : 0;
    if ($buyer) {
        // The admin made it; the buyer added a line - their own now
        $d = $po([$item(['name' => 'ZZ scen own PO', 'quantity' => 7, 'unit_cost' => 100, 'client_id' => $client_id])]);
        $as($buyer, $full_role, false);
        poLineSave(poRow($d), ['name' => 'ZZ scen extra line', 'quantity' => '1', 'cost' => '50', 'client' => $client_id], 0, $error);
        mitSetSetting('notify_po_app', '0');
        mitSetSetting('notify_po_email', '0');
        $mail_before = intval($q1("SELECT COALESCE(MAX(email_id), 0) FROM email_queue"));
        poSendForApproval(poRow($d), $error);
        scenarioCheck('po_app off: no bell for the approvers', intval($q1("SELECT COUNT(*) FROM notifications WHERE notification_type = 'Purchase Order' AND notification_entity_id = $d")), 0);
        scenarioCheck('po_email off: no email', intval($q1("SELECT COUNT(*) FROM email_queue WHERE email_id > $mail_before AND email_subject LIKE '%" . escapeSql(poNumber(poRow($d))) . "%'")), 0);
        mitSetSetting('notify_po_app', '1');
        mitSetSetting('notify_po_email', '1');
        scenarioCheck('the buyer shaped it', in_array($buyer, mitPoShapers(poRow($d)), true), true);
        scenarioCheck('non-admin buyer may not approve a PO they shaped', poMayApprove(poRow($d)), false);
        $as($admin_id, 0, true);
        scenarioCheck('another (the admin) may', poMayApprove(poRow($d)), true);
        $_POST['mit_seen_total'] = '1.00';
        scenarioCheck('approve with an old total: refused', poDecide(poRow($d), true, '', $error), false);
        scenarioCheck('... saying why', strpos($error, 'changed since you opened it') !== false, true);
        $_POST['mit_seen_total'] = (string) poRow($d)['po_total'];
        scenarioCheck('approve with the total shown: done', poDecide(poRow($d), true, '', $error), true);
        unset($_POST['mit_seen_total']);
        scenarioCheck('approved', poRow($d)['po_status'], 'approved');
        // With the switches on, the approvers get the bell again
        $as($buyer, $full_role, false);
        $d2 = $po([$item(['name' => 'ZZ scen bell PO', 'quantity' => 8, 'unit_cost' => 100, 'client_id' => $client_id])]);
        poSendForApproval(poRow($d2), $error);
        scenarioCheck('po_app on: the admin is told', intval($q1("SELECT COUNT(*) FROM notifications WHERE notification_type = 'Purchase Order' AND notification_entity_id = $d2 AND notification_user_id = $admin_id")), 1);
        $as($admin_id, 0, true);
        mysqli_query($mysqli, "DELETE FROM notifications WHERE notification_type = 'Purchase Order' AND notification_entity_id IN ($d, $d2)");
    } else {
        echo "  skip self-approval (no non-admin Full Procurement role, or no second agent)\n";
    }
    $as($admin_id, 0, true);

    // 3. Receiving for a ticket part (ITFlow's part, ours: to order): assets per unit, serials, ticket link, internal note, extras kept
    $ticket_number = intval($q1("SELECT COALESCE(MAX(ticket_number), 0) + 1 FROM tickets"));
    mysqli_query($mysqli, "INSERT INTO tickets SET ticket_prefix = 'TCK-', ticket_number = $ticket_number, ticket_subject = 'ZZ scenario procurement', ticket_details = 'x',
        ticket_priority = 'Low', ticket_status = 1, ticket_client_id = $client_id, ticket_created_by = $admin_id");
    $tid = $made['tickets'][] = mysqli_insert_id($mysqli);
    $ps = $product('ZZ scen laptop', 0);
    $part_id = scenarioMakePart($tid, ['name' => 'ZZ scen laptop', 'product_id' => $ps, 'quantity' => '3', 'price' => '900'], 'order', '700');
    $proc_item = intval(mitPartExtra($part_id)['order_item_id']);
    $made['items'][] = $proc_item;
    scenarioCheck('its item waits on To Order', mitPartExtra($part_id)['order_status'], 'waiting');
    scenarioCheck('... linked to the ticket', $q1("SELECT CONCAT(source, '/', ticket_id) FROM mit_order_item_links WHERE order_item_id = $proc_item"), "ticket/$tid");
    $error = '';
    ticketPartSave($tid, ['name' => 'ZZ scen laptop', 'product_id' => $ps, 'quantity' => '2', 'price' => '900'], $part_id, $error);
    mitPartAfterSave($part_id, ['mit_part_present' => 1, 'mit_part_source' => 'order', 'mit_part_cost' => '700']);
    scenarioCheck('item follows the part (qty 2)', (float) $q1("SELECT order_item_quantity FROM order_items WHERE order_item_id = $proc_item"), 2.0);
    $f = $po([$proc_item]);
    poSendForApproval(poRow($f), $error); // 1400 - pending
    poDecide(poRow($f), true, '', $error);
    poMarkOrdered(poRow($f), date('Y-m-d'), 'V-1', $error);
    $error = '';
    scenarioCheck('part on a PO: can\'t be removed', [ticketPartDelete($part_id, $error), strpos($error, 'ordered') !== false], [false, true]);
    $line = $line_of($f);
    poReceive([$line => ['qty' => 1, 'serials' => 'SN-A', 'asset_type' => 'Laptop']]);
    scenarioCheck('partial: PO partial', poRow($f)['po_status'], 'partial');
    poReceive([$line => ['qty' => 5, 'serials' => "SN-B", 'asset_type' => 'Laptop']]);
    scenarioCheck('rest: capped at what was left (2 in)', (float) $q1("SELECT po_item_received FROM po_items WHERE po_item_id = $line"), 2.0);
    scenarioCheck('PO received', poRow($f)['po_status'], 'received');
    scenarioCheck('item received', $q1("SELECT order_item_status FROM order_items WHERE order_item_id = $proc_item"), 'received');
    scenarioCheck('a ticket part never goes on the shelf (a product that tracks stock)', productOnHand($ps), 0.0);
    $assets = mysqli_fetch_all(mysqli_query($mysqli, "SELECT asset_id, asset_name, asset_serial, asset_purchase_reference, asset_vendor_id, asset_client_id FROM assets
        WHERE asset_purchase_reference = '" . escapeSql(poNumber(poRow($f))) . "' ORDER BY asset_id"), MYSQLI_ASSOC);
    $made['assets'] = array_merge($made['assets'], array_column($assets, 'asset_id'));
    scenarioCheck('one asset per unit received (2)', count($assets), 2);
    scenarioCheck('serials on the assets', array_column($assets, 'asset_serial'), ['SN-A', 'SN-B']);
    scenarioCheck('assets are the client\'s, from the vendor', array_unique(array_map('intval', array_column($assets, 'asset_client_id'))) === [$client_id] && intval($assets[0]['asset_vendor_id'] ?? 0) === $vendor, true);
    scenarioCheck('assets linked to the ticket', intval($q1("SELECT COUNT(*) FROM ticket_assets WHERE ticket_id = $tid")), 2);
    scenarioCheck('part points at its asset', intval(ticketPartRow($part_id)['ticket_part_asset_id']), intval($assets[0]['asset_id'] ?? -1));
    scenarioCheck('internal notes on the ticket (2 receipts)', intval($q1("SELECT COUNT(*) FROM ticket_replies WHERE ticket_reply_ticket_id = $tid AND ticket_reply LIKE 'Received %'")), 2);
    scenarioCheck('each receipt keeps its note (mit_po_receipt_extras)', intval($q1("SELECT COUNT(*) FROM mit_po_receipt_extras x JOIN po_receipts r ON r.po_receipt_id = x.po_receipt_id WHERE r.po_receipt_po_id = $f AND x.note_reply_id > 0")), 2);
    scenarioCheck('the PO page shows where the line came from', strpos(mitPoItemFor(poItems($f)[0]), 'ticket.php?ticket_id=' . $tid) !== false, true);
    scenarioCheck('the Parts tab says Received', strpos(mitPartOrderBadge(ticketPartRow($part_id)), 'data-mit-part-badge="received"') !== false, true);
    $error = '';
    scenarioCheck('a part that arrived can come off', ticketPartDelete($part_id, $error), true);

    // 4. Stock for our own items at the PO's cost (ITFlow's)
    $pid = $product('ZZ scen shelf mouse', 0);
    $g = $po([$item(['name' => 'ZZ scen shelf mouse', 'quantity' => 4, 'unit_cost' => 12.5, 'client_id' => 0, 'product_id' => $pid])]);
    $order($g);
    poReceive([$line_of($g) => ['qty' => 4]]);
    scenarioCheck('own stock: 4 on the shelf', productOnHand($pid), 4.0);
    scenarioCheck('... at the PO cost', (float) $q1("SELECT stock_unit_cost FROM product_stock WHERE stock_product_id = $pid AND stock_type = 'received' ORDER BY stock_id DESC LIMIT 1"), 12.5);

    // 5. Cancel: items back on To Order
    $h_item = $item(['name' => 'ZZ scen cancel me', 'quantity' => 1, 'unit_cost' => 10, 'client_id' => $client_id]);
    $h = $po([$h_item]);
    poCancel(poRow($h), $error);
    scenarioCheck('cancelled PO: its item waits again', $q1("SELECT order_item_status FROM order_items WHERE order_item_id = $h_item"), 'waiting');

    // 6. Billing parts with tax onto a new draft (ITFlow's ticketPartsBillInvoice) - an order cancelled or taken off To Order is not billed
    mysqli_query($mysqli, "INSERT INTO taxes SET tax_name = 'ZZ scen tax', tax_percent = 8.25");
    $tax = $made['taxes'][] = mysqli_insert_id($mysqli);
    taxForget();
    $p1 = scenarioMakePart($tid, ['name' => 'ZZ scen ram', 'quantity' => '2', 'price' => '45.50'], 'other');
    $p2 = scenarioMakePart($tid, ['name' => 'ZZ scen fan', 'quantity' => '1', 'price' => '19.99'], 'other');
    $unbilled_before = count(ticketPartsUnbilled($client_id, [$p1, $p2], true));
    $error = '';
    $billed = ticketPartsBillInvoice($client_id, [$p1 => '', $p2 => '21.00'], ['by' => 'Scenario', 'tax_id' => $tax, 'include_open' => true, 'date' => date('Y-m-d')], $error);
    $inv = intval($billed['invoice_id'] ?? 0);
    if ($inv) {
        $made['invoices'][] = $inv;
    }
    scenarioCheck("parts billed ($error)", $inv > 0, true);
    $lines = mysqli_fetch_all(mysqli_query($mysqli, "SELECT item_name, item_quantity, item_price, item_subtotal, item_tax, item_total, item_product_id FROM invoice_items WHERE item_invoice_id = $inv ORDER BY item_order"), MYSQLI_ASSOC);
    scenarioCheck('two lines', count($lines), 2);
    scenarioCheck('ram: 2 x 45.50, tax 8.25% = 7.51', [(float) ($lines[0]['item_subtotal'] ?? 0), (float) ($lines[0]['item_tax'] ?? 0), (float) ($lines[0]['item_total'] ?? 0)], [91.0, 7.51, 98.51]);
    scenarioCheck('fan at the price typed (21.00)', (float) ($lines[1]['item_price'] ?? 0), 21.0);
    scenarioCheck('invoice is a Draft for the ticket\'s client', $q1("SELECT CONCAT(invoice_status, '/', invoice_client_id) FROM invoices WHERE invoice_id = $inv"), "Draft/$client_id");
    scenarioCheck('both were to bill, now neither is', [$unbilled_before, count(ticketPartsUnbilled($client_id, [$p1, $p2], true))], [2, 0]);
    $error = '';
    scenarioCheck('a billed part is not billed again', ticketPartsBillInvoice($client_id, [$p1 => ''], ['by' => 'Scenario', 'include_open' => true], $error), null);
    $p3 = scenarioMakePart($tid, ['name' => 'ZZ scen dock', 'quantity' => '1', 'price' => '150'], 'order');
    $made['items'][] = intval(mitPartExtra($p3)['order_item_id']);
    mysqli_query($mysqli, "UPDATE order_items SET order_item_status = 'cancelled' WHERE order_item_id = " . intval(mitPartExtra($p3)['order_item_id']));
    scenarioCheck('a cancelled order shows as such', strpos(mitPartOrderBadge(ticketPartRow($p3)), 'data-mit-part-badge="cancelled"') !== false, true);
    $p4 = scenarioMakePart($tid, ['name' => 'ZZ scen hub', 'quantity' => '1', 'price' => '40'], 'order');
    orderItemsRemove([intval(mitPartExtra($p4)['order_item_id'])]);
    scenarioCheck('taken off To Order (ITFlow deletes the item): shows as not ordered', mitPartExtra($p4)['order_status'] ?? 'cancelled', 'cancelled');

    // 8. Invoice line order status: line sent to procurement, half received
    $line_inv = mysqli_fetch_row(mysqli_query($mysqli, "SELECT item_id FROM invoice_items WHERE item_invoice_id = " . intval($inv) . " ORDER BY item_order LIMIT 1"))[0];
    $line_inv2 = mysqli_fetch_row(mysqli_query($mysqli, "SELECT item_id FROM invoice_items WHERE item_invoice_id = " . intval($inv) . " ORDER BY item_order DESC LIMIT 1"))[0];
    $i_item = $item(['source' => 'invoice', 'invoice_id' => $inv, 'invoice_item_id' => $line_inv, 'name' => 'ZZ scen ram', 'quantity' => 2, 'unit_cost' => 30, 'client_id' => $client_id]);
    $item(['source' => 'invoice', 'invoice_id' => $inv, 'invoice_item_id' => $line_inv2, 'name' => 'ZZ scen fan', 'quantity' => 1, 'unit_cost' => 9, 'client_id' => $client_id]);
    $k = $po([$i_item]);
    $order($k);
    poReceive([$line_of($k) => ['qty' => 1]]);
    $status = mitProcInvoiceStatus($inv)[intval($line_inv)] ?? [];
    scenarioCheck('line status: 1 of 2 received', [(float) ($status['qty'] ?? 0), (float) ($status['received'] ?? 0)], [2.0, 1.0]);
    scenarioCheck('line status badge: 1 of 2 received', strpos(mitProcInvoiceLineStatus($inv, $line_inv), '1 of 2 received') !== false, true);
    scenarioCheck('... links to ITFlow\'s PO page', strpos(mitProcInvoiceLineStatus($inv, $line_inv), 'purchase_order.php?po_id=' . $k) !== false, true);
    scenarioCheck('other line: waiting to order', strpos(mitProcInvoiceLineStatus($inv, $line_inv2), 'Waiting to order') !== false, true);
    scenarioCheck('invoice summary: 1 of 3 received', strpos(mitProcInvoiceSummary($inv), '1 of 3 received') !== false, true);

    // 9. Project card: cost of POs + waiting items, received of ordered
    mysqli_query($mysqli, "INSERT INTO projects SET project_prefix = 'PRJ-', project_number = 9999, project_name = 'ZZ scen project', project_description = '', project_due = CURDATE(), project_client_id = $client_id");
    $prj = $made['projects'][] = mysqli_insert_id($mysqli);
    $item(['name' => 'ZZ scen proj waiting', 'quantity' => 2, 'unit_cost' => 25, 'client_id' => $client_id, 'project_id' => $prj]);
    $m = $po([$item(['name' => 'ZZ scen proj ordered', 'quantity' => 3, 'unit_cost' => 100, 'client_id' => $client_id, 'project_id' => $prj])]);
    $order($m);
    poReceive([$line_of($m) => ['qty' => 1]]);
    $card = preg_replace('/\s+/', ' ', strip_tags(str_replace('</div>', ' </div>', mitProcProjectCard($prj))));
    scenarioCheck('project card: hardware cost 350', strpos($card, 'Hardware cost $350.00') !== false, true);
    scenarioCheck('project card: received 1 of 3, 1 still to order', strpos($card, 'Received 1 of 3') !== false && strpos($card, 'Still to order 1 item') !== false, true);
    if (strpos($card, 'Hardware cost $350.00') === false) {
        echo "       card: $card\n";
    }
} finally {
    $as($admin_id, 0, true);
    unset($_POST['mit_seen_total']);
    mysqli_query($mysqli, "UPDATE settings SET config_po_approval_over = " . ($saved_settings['config_po_approval_over'] === null ? "NULL" : floatval($saved_settings['config_po_approval_over'])) . " WHERE company_id = 1");
    foreach (['notify_po_app' => $saved_notify[0], 'notify_po_email' => $saved_notify[1]] as $name => $value) {
        if ($value === null) {
            mysqli_query($mysqli, "DELETE FROM mit_settings WHERE setting_name = '$name'");
        } else {
            mitSetSetting($name, $value);
        }
    }
    foreach (array_filter($made['pos']) as $id) {
        mysqli_query($mysqli, "DELETE FROM notifications WHERE notification_type = 'Purchase Order' AND notification_entity_id = " . intval($id));
        mysqli_query($mysqli, "DELETE FROM logs WHERE log_type = 'Purchase Order' AND log_entity_id = " . intval($id));
        mysqli_query($mysqli, "DELETE FROM purchase_orders WHERE po_id = " . intval($id)); // lines, receipts, tracking go with it
    }
    foreach (array_filter($made['items']) as $id) {
        mysqli_query($mysqli, "DELETE FROM order_items WHERE order_item_id = " . intval($id));
    }
    mysqli_query($mysqli, "DELETE FROM order_items WHERE order_item_name LIKE 'ZZ scen%'");
    foreach ($made['assets'] as $id) {
        mysqli_query($mysqli, "DELETE FROM ticket_assets WHERE asset_id = " . intval($id));
        mysqli_query($mysqli, "DELETE FROM asset_interfaces WHERE interface_asset_id = " . intval($id));
        mysqli_query($mysqli, "DELETE FROM asset_history WHERE asset_history_asset_id = " . intval($id));
        mysqli_query($mysqli, "DELETE FROM assets WHERE asset_id = " . intval($id));
    }
    foreach ($made['invoices'] as $id) {
        mysqli_query($mysqli, "DELETE FROM invoice_items WHERE item_invoice_id = " . intval($id));
        mysqli_query($mysqli, "DELETE FROM history WHERE history_invoice_id = " . intval($id));
        mysqli_query($mysqli, "DELETE FROM invoices WHERE invoice_id = " . intval($id));
    }
    foreach ($made['tickets'] as $id) {
        mysqli_query($mysqli, "DELETE FROM ticket_replies WHERE ticket_reply_ticket_id = " . intval($id));
        mysqli_query($mysqli, "DELETE FROM ticket_history WHERE ticket_history_ticket_id = " . intval($id));
        mysqli_query($mysqli, "DELETE FROM tickets WHERE ticket_id = " . intval($id));
    }
    foreach ($made['products'] as $id) {
        mysqli_query($mysqli, "DELETE FROM product_stock WHERE stock_product_id = " . intval($id));
        mysqli_query($mysqli, "DELETE FROM products WHERE product_id = " . intval($id));
    }
    foreach ($made['taxes'] as $id) {
        mysqli_query($mysqli, "DELETE FROM taxes WHERE tax_id = " . intval($id));
    }
    foreach ($made['projects'] as $id) {
        mysqli_query($mysqli, "DELETE FROM projects WHERE project_id = " . intval($id));
    }
}
exit($GLOBALS['mit_scenario_failed'] ? 1 : 0);
