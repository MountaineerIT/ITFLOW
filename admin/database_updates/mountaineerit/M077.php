<?php

/*
 * Mountaineer IT - database update M077 (26.12.12.1)
 * Included by admin/database_updates_mountaineerit.php - do not access directly
 *
 * ITFlow 26.12.12 (database 4.8.5) has its own parts on tickets (ticket_parts). The user chose ITFlow's, with ours as add-ons
 * (functions/mit_ticket_parts.php). This makes our add-on table and copies our parts (mit_ticket_parts) into ITFlow's:
 *   mit_ticket_part_extras - ticket_part_id PK FK ticket_parts CASCADE; source stock | order | other; order_item_id (Purchasing's
 *     order item a part to order is bought on); unit_cost (ours - Client Profitability); old_part_id (the mit_ticket_parts row it
 *     came from, so a second run copies nothing twice).
 *   Each part keeps its ticket, product, name (200 characters, as ITFlow's), description, quantity, price, asset and the invoice / line
 *   it was billed on. A part whose order was cancelled before it was billed is "not billable" (nothing to bill, removable).
 *   Stock: our parts from stock took the shelf when added; ITFlow's take it when billed. So for each such part not billed yet, what we
 *   took goes back on the shelf here (a "returned" move, "moved to ITFlow's parts") and ITFlow takes it again when it is billed - the
 *   ledger nets out. Billed parts are left as they are (their invoice lines carry no product, so nothing moves again).
 * Our old table stays one release, unread. Safe to run twice.
 */

defined('ITFLOW_MIT_DB_UPDATES') || die("Direct file access is not allowed");

$m077_table = function ($table) use ($mysqli) {
    $result = mysqli_query($mysqli, "SHOW TABLES LIKE '" . mysqli_real_escape_string($mysqli, $table) . "'");
    return $result && mysqli_num_rows($result) > 0;
};

if ($m077_table('ticket_parts')) {
    mysqli_query($mysqli, "CREATE TABLE IF NOT EXISTS `mit_ticket_part_extras` (
        `ticket_part_id` int(11) NOT NULL,
        `source` varchar(10) NOT NULL DEFAULT 'stock',
        `order_item_id` int(11) NOT NULL DEFAULT 0,
        `unit_cost` decimal(15,2) NULL DEFAULT NULL,
        `old_part_id` int(11) NULL DEFAULT NULL,
        PRIMARY KEY (`ticket_part_id`),
        UNIQUE KEY `mit_ticket_part_extras_old` (`old_part_id`),
        KEY `mit_ticket_part_extras_order` (`order_item_id`),
        CONSTRAINT `mit_ticket_part_extras_part` FOREIGN KEY (`ticket_part_id`) REFERENCES `ticket_parts` (`ticket_part_id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

    if ($m077_table('mit_ticket_parts')) {
        $m077_orders = $m077_table('order_items');
        $m077_result = mysqli_query($mysqli, "SELECT p.*, t.ticket_prefix, t.ticket_number" . ($m077_orders ? ", o.order_item_status" : ", NULL AS order_item_status") . "
            FROM mit_ticket_parts p JOIN tickets t ON t.ticket_id = p.ticket_id" . ($m077_orders ? " LEFT JOIN order_items o ON o.order_item_id = p.proc_item_id" : '') . "
            WHERE NOT EXISTS (SELECT 1 FROM mit_ticket_part_extras x WHERE x.old_part_id = p.part_id) ORDER BY p.part_id");
        $m077_copied = 0;
        $m077_returned = 0;
        while ($m077_result && $m077_p = mysqli_fetch_assoc($m077_result)) {
            $m077_source = in_array($m077_p['source'], ['stock', 'order', 'other'], true) ? $m077_p['source'] : 'stock';
            $m077_billed = intval($m077_p['invoice_id']) > 0;
            $m077_cancelled = $m077_source === 'order' && intval($m077_p['proc_item_id']) > 0 && ($m077_p['order_item_status'] === null || $m077_p['order_item_status'] === 'cancelled');
            $m077_e = function ($v) use ($mysqli) {
                return $v === null || $v === '' ? 'NULL' : "'" . mysqli_real_escape_string($mysqli, (string) $v) . "'";
            };
            mysqli_query($mysqli, "INSERT INTO ticket_parts SET ticket_part_ticket_id = " . intval($m077_p['ticket_id']) . ", ticket_part_product_id = " . intval($m077_p['product_id']) . ",
                ticket_part_name = " . $m077_e(mb_substr((string) $m077_p['name'], 0, 200)) . ", ticket_part_description = " . $m077_e($m077_p['description']) . ",
                ticket_part_quantity = " . round((float) $m077_p['quantity'], 2) . ", ticket_part_price = " . round((float) $m077_p['unit_price'], 2) . ",
                ticket_part_asset_id = " . intval($m077_p['asset_id']) . ", ticket_part_billable = " . ($m077_cancelled && !$m077_billed ? 0 : 1) . ",
                ticket_part_invoice_id = " . intval($m077_p['invoice_id']) . ", ticket_part_invoice_item_id = " . intval($m077_p['invoice_item_id']) . ",
                ticket_part_created_by = " . intval($m077_p['created_by']) . ", ticket_part_created_at = " . $m077_e($m077_p['created_at']));
            $m077_new = intval(mysqli_insert_id($mysqli));
            if (!$m077_new) {
                continue;
            }
            mysqli_query($mysqli, "INSERT INTO mit_ticket_part_extras SET ticket_part_id = $m077_new, source = '$m077_source', order_item_id = " . intval($m077_p['proc_item_id']) . ",
                unit_cost = " . ($m077_p['unit_cost'] === null ? 'NULL' : round((float) $m077_p['unit_cost'], 2)) . ", old_part_id = " . intval($m077_p['part_id']));
            $m077_copied++;
            // A purchase paid back on payroll points at its part: the new one (negative until the run ends, so ids can't cross)
            if ($m077_table('mit_reimbursements')) {
                mysqli_query($mysqli, "UPDATE mit_reimbursements SET part_id = -$m077_new WHERE part_id = " . intval($m077_p['part_id']));
            }
            // Taken from the shelf when added - back now, as ITFlow takes it when it is billed
            if ($m077_source === 'stock' && !$m077_billed && intval($m077_p['product_id']) > 0 && function_exists('productStockMove')
                && intval(getFieldById('products', intval($m077_p['product_id']), 'product_track_stock')) === 1) {
                productStockMove(intval($m077_p['product_id']), round((float) $m077_p['quantity'], 2), 'returned',
                    ['note' => 'Ticket ' . $m077_p['ticket_prefix'] . $m077_p['ticket_number'] . ' - moved to ITFlow\'s parts, taken when billed']);
                $m077_returned++;
            }
        }
        if ($m077_table('mit_reimbursements')) {
            mysqli_query($mysqli, "UPDATE mit_reimbursements SET part_id = -part_id WHERE part_id < 0");
        }
        if ($m077_copied) {
            mysqli_query($mysqli, "INSERT INTO logs SET log_type = 'Settings', log_action = 'Edit', log_description = 'Database update M077 moved $m077_copied ticket part(s) to ITFlow\\'s parts ($m077_returned put back on the shelf until billed)', log_ip = '', log_user_agent = '', log_user_id = 0");
        }
    }
}

unset($m077_table, $m077_orders, $m077_result, $m077_copied, $m077_returned, $m077_p, $m077_source, $m077_billed, $m077_cancelled, $m077_e, $m077_new);
