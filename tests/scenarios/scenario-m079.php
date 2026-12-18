<?php
/*
 * M079 puts right what the first version of M077 did on installs that ran it (beta): stock it put back for an old part that never took any
 * (the product kept no stock count when the part was added) is taken off again, and a migrated billed part gets what it took recorded in
 * ITFlow's ticket_part_stock_taken - so deleting its line and billing it again can't take the stock a second time. What the old ledger shows
 * truly taken stays put back. A second run changes nothing; on an install the fixed M077 ran, it finds nothing to do.
 */
require __DIR__ . '/bootstrap.php';
if (!function_exists('mitPartExtrasReady') || !mitPartExtrasReady()) {
    echo "  FAIL our parts add-ons (M077) are not here\n";
    exit(1);
}
$stamp = date('His');
[$client_id, $contact_id] = scenarioMakeClient("ZZ M079 $stamp");
$GLOBALS['session_user_id'] = 1;
$GLOBALS['session_name'] = 'Scenario admin';
$products = [];
$product = function ($name) use ($mysqli, &$products) {
    mysqli_query($mysqli, "INSERT INTO products SET product_name = '" . escapeSql($name) . "', product_price = 100, product_cost = 60, product_track_stock = 1,
        product_type = 'product', product_tax_id = 0, product_currency_code = 'USD', product_category_id = 0, product_created_at = NOW()");
    $id = intval(mysqli_insert_id($mysqli));
    $products[] = $id;
    productStockMove($id, 10, 'adjusted', ['note' => 'ZZ scenario shelf']);
    return $id;
};
// A migrated part as the first M077 left it: ITFlow's row + our extras with an old_part_id
$migrated = function ($ticket_id, $product_id, $qty, $invoice_id = 0) use ($mysqli) {
    mysqli_query($mysqli, "INSERT INTO ticket_parts SET ticket_part_ticket_id = $ticket_id, ticket_part_product_id = $product_id, ticket_part_name = 'ZZ M079 part',
        ticket_part_quantity = $qty, ticket_part_price = 50, ticket_part_invoice_id = $invoice_id, ticket_part_invoice_item_id = " . ($invoice_id ? 1 : 0) . ", ticket_part_created_by = 1");
    $id = intval(mysqli_insert_id($mysqli));
    mysqli_query($mysqli, "INSERT INTO mit_ticket_part_extras SET ticket_part_id = $id, source = 'stock', old_part_id = " . (900000000 + $id));
    return $id;
};
$run = function () use ($mysqli) {
    if (!defined('ITFLOW_MIT_DB_UPDATES')) {
        define('ITFLOW_MIT_DB_UPDATES', true);
    }
    if (!function_exists('mitColumnExists')) {
        function mitColumnExists($mysqli, $table, $column) {
            return mysqli_num_rows(mysqli_query($mysqli, "SHOW COLUMNS FROM `$table` LIKE '$column'")) > 0;
        }
    }
    include dirname(__DIR__, 2) . '/admin/database_updates/mountaineerit/M079.php';
};
$ref = function ($ticket_id) {
    $t = ticketRow($ticket_id);
    return $t['ticket_prefix'] . $t['ticket_number'];
};
try {
    // 1. A part added while its product kept no stock count: nothing taken, but the first M077 put 3 back
    $t1 = scenarioMakeTicket($client_id, $contact_id);
    $p1 = $product("ZZ M079 never taken $stamp");
    $migrated($t1, $p1, 3);
    productStockMove($p1, 3, 'returned', ['note' => 'Ticket ' . $ref($t1) . " - moved to ITFlow's parts, taken when billed"]);
    // 2. A part that did take 2 (our old "Used on ticket" move): its 2 back is right and stays
    $t2 = scenarioMakeTicket($client_id, $contact_id);
    $p2 = $product("ZZ M079 taken $stamp");
    productStockMove($p2, -2, 'sold', ['note' => 'Used on ticket ' . $ref($t2)]);
    $migrated($t2, $p2, 2);
    productStockMove($p2, 2, 'returned', ['note' => 'Ticket ' . $ref($t2) . " - moved to ITFlow's parts, taken when billed"]);
    // 3. A billed part that took 4 - the first M077 left its stock_taken at 0
    $t3 = scenarioMakeTicket($client_id, $contact_id);
    $p3 = $product("ZZ M079 billed $stamp");
    productStockMove($p3, -4, 'sold', ['note' => 'Used on ticket ' . $ref($t3)]);
    $billed = $migrated($t3, $p3, 4, 999999);
    $shelf = [productOnHand($p1), productOnHand($p2), productOnHand($p3)];

    $run();
    scenarioCheck('stock put back that was never taken comes off again (13 -> 10)', round(productOnHand($p1), 2), round($shelf[0] - 3, 2));
    scenarioCheck('... with a note saying why', intval(scenarioValue("SELECT COUNT(*) FROM product_stock WHERE stock_product_id = $p1 AND stock_note LIKE '%M079: put back in M077 but never taken'")), 1);
    scenarioCheck('stock that was taken stays put back', round(productOnHand($p2), 2), round($shelf[1], 2));
    scenarioCheck('a billed part records what it took', (float) scenarioValue("SELECT ticket_part_stock_taken FROM ticket_parts WHERE ticket_part_id = $billed"), 4.0);
    scenarioCheck('... the billed part\'s shelf is left alone', round(productOnHand($p3), 2), round($shelf[2], 2));

    $run();
    scenarioCheck('a second run changes nothing', [round(productOnHand($p1), 2), round(productOnHand($p2), 2), (float) scenarioValue("SELECT ticket_part_stock_taken FROM ticket_parts WHERE ticket_part_id = $billed")],
        [round($shelf[0] - 3, 2), round($shelf[1], 2), 4.0]);
} finally {
    $tickets = implode(',', array_map('intval', $GLOBALS['scenario_tickets'] ?? [])) ?: '0';
    mysqli_query($mysqli, "DELETE FROM ticket_parts WHERE ticket_part_ticket_id IN ($tickets)");
    if ($products) {
        $in = implode(',', $products);
        mysqli_query($mysqli, "DELETE FROM product_stock WHERE stock_product_id IN ($in)");
        mysqli_query($mysqli, "DELETE FROM products WHERE product_id IN ($in)");
    }
    mysqli_query($mysqli, "DELETE FROM logs WHERE log_description LIKE 'Database update M079%' AND log_created_at > NOW() - INTERVAL 1 HOUR");
    scenarioCleanup();
}
exit($GLOBALS['mit_scenario_failed'] ? 1 : 0);
