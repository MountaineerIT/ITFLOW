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
 *   ledger nets out. Only what the ledger shows taken for the ticket goes back (our "Used on ticket <ref>" / "Returned from ticket <ref>"
 *   moves, as our old code put back at most that): a part added while its product kept no stock count took nothing. A billed part keeps
 *   what it took in ITFlow's ticket_part_stock_taken (its invoice line carries no product): if its line is deleted later and it is billed
 *   again, mitPartBillProductId bills it without the product (not taken twice), and removing it puts that back (ITFlow's ticketPartDelete).
 *   A part "billed" on an invoice line that no longer exists is to bill again.
 * One part that won't copy never stops the rest (26.12.12.2 - a part with no name stopped production's first run there, leaving every later part
 * behind): an empty name takes its product's name (else "Part" / "Purchase"), and a failed one is logged and holds the cursor so the next run
 * tries it again. Our old table stays one release, unread. Safe to run twice: a part copied is never copied again, even once removed in ITFlow
 * (mit_settings ticket_parts_moved_through - the last old part id copied).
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
        // How far a run got (old part ids are copied in order) - a part copied and later removed in ITFlow is not copied again
        $m077_through = intval(mysqli_fetch_row(mysqli_query($mysqli, "SELECT setting_value FROM mit_settings WHERE setting_name = 'ticket_parts_moved_through'"))[0] ?? 0);
        $m077_result = mysqli_query($mysqli, "SELECT p.*, t.ticket_prefix, t.ticket_number" . ($m077_orders ? ", o.order_item_status" : ", NULL AS order_item_status") . "
            FROM mit_ticket_parts p JOIN tickets t ON t.ticket_id = p.ticket_id" . ($m077_orders ? " LEFT JOIN order_items o ON o.order_item_id = p.proc_item_id" : '') . "
            WHERE p.part_id > $m077_through AND NOT EXISTS (SELECT 1 FROM mit_ticket_part_extras x WHERE x.old_part_id = p.part_id) ORDER BY p.part_id");
        $m077_copied = 0;
        $m077_returned = 0;
        $m077_failed = [];
        $m077_blocked = false; // a part that would not copy holds the cursor, so the next run tries it again
        // What the ledger shows our old parts took for a ticket and product, not put back yet - shared out over that ticket's parts in order
        $m077_taken = [];
        $m077_ledger = function ($reference, $product_id) use ($mysqli, &$m077_taken) {
            $key = $reference . '|' . intval($product_id);
            if (!isset($m077_taken[$key])) {
                $notes = [];
                foreach (["Used on ticket $reference", "Returned from ticket $reference", "Returned from ticket $reference (part changed)", "Returned from ticket $reference (ticket deleted)"] as $note) {
                    $notes[] = "'" . mysqli_real_escape_string($mysqli, $note) . "'";
                }
                $net = -(float) (mysqli_fetch_row(mysqli_query($mysqli, "SELECT COALESCE(SUM(stock_qty), 0) FROM product_stock WHERE stock_product_id = " . intval($product_id) . " AND stock_note IN (" . implode(',', $notes) . ")"))[0] ?? 0);
                $m077_taken[$key] = max(0, round($net, 2));
            }
            return $key;
        };
        while ($m077_result && $m077_p = mysqli_fetch_assoc($m077_result)) {
            $m077_source = in_array($m077_p['source'], ['stock', 'order', 'other'], true) ? $m077_p['source'] : 'stock';
            $m077_billed = intval($m077_p['invoice_id']) > 0 && intval($m077_p['invoice_item_id']) > 0
                && mysqli_num_rows(mysqli_query($mysqli, "SELECT 1 FROM invoice_items WHERE item_id = " . intval($m077_p['invoice_item_id']) . " AND item_invoice_id = " . intval($m077_p['invoice_id'])));
            if (!$m077_billed) {
                $m077_p['invoice_id'] = $m077_p['invoice_item_id'] = 0;
            }
            // From stock: what it took (the ledger's share for this part)
            $m077_took = 0.0;
            if ($m077_source === 'stock' && intval($m077_p['product_id']) > 0 && $m077_table('product_stock')) {
                $m077_key = $m077_ledger($m077_p['ticket_prefix'] . $m077_p['ticket_number'], $m077_p['product_id']);
                $m077_took = round(min((float) $m077_p['quantity'], $m077_taken[$m077_key]), 2);
                $m077_taken[$m077_key] = round($m077_taken[$m077_key] - $m077_took, 2);
            }
            $m077_cancelled = $m077_source === 'order' && intval($m077_p['proc_item_id']) > 0 && ($m077_p['order_item_status'] === null || $m077_p['order_item_status'] === 'cancelled');
            $m077_e = function ($v) use ($mysqli) {
                return $v === null || $v === '' ? 'NULL' : "'" . mysqli_real_escape_string($mysqli, (string) $v) . "'";
            };
            // ITFlow's name and created time can't be empty (an old part with no name stopped the first runs here - every part after it stayed behind)
            $m077_name = trim((string) $m077_p['name']);
            if ($m077_name === '' && intval($m077_p['product_id']) > 0) {
                $m077_name = trim((string) (mysqli_fetch_row(mysqli_query($mysqli, "SELECT product_name FROM products WHERE product_id = " . intval($m077_p['product_id'])))[0] ?? ''));
            }
            $m077_name = $m077_name !== '' ? $m077_name : ($m077_source === 'other' ? 'Purchase' : 'Part');
            if (empty($m077_p['created_at']) || strpos((string) $m077_p['created_at'], '0000') === 0) {
                $m077_p['created_at'] = date('Y-m-d H:i:s');
            }
            try {
            mysqli_query($mysqli, "INSERT INTO ticket_parts SET ticket_part_ticket_id = " . intval($m077_p['ticket_id']) . ", ticket_part_product_id = " . intval($m077_p['product_id']) . ",
                ticket_part_name = " . $m077_e(mb_substr($m077_name, 0, 200)) . ", ticket_part_description = " . $m077_e($m077_p['description']) . ",
                ticket_part_quantity = " . round((float) $m077_p['quantity'], 2) . ", ticket_part_price = " . round((float) $m077_p['unit_price'], 2) . ",
                ticket_part_asset_id = " . intval($m077_p['asset_id']) . ", ticket_part_billable = " . ($m077_cancelled && !$m077_billed ? 0 : 1) . ",
                ticket_part_invoice_id = " . intval($m077_p['invoice_id']) . ", ticket_part_invoice_item_id = " . intval($m077_p['invoice_item_id']) . ",
                ticket_part_stock_taken = " . ($m077_billed ? $m077_took : 0) . ",
                ticket_part_created_by = " . intval($m077_p['created_by']) . ", ticket_part_created_at = " . $m077_e($m077_p['created_at']));
            $m077_new = intval(mysqli_insert_id($mysqli));
            } catch (Throwable $m077_ex) {
                $m077_new = 0;
                $m077_failed[] = intval($m077_p['part_id']) . ' (' . $m077_ex->getMessage() . ')';
            }
            if (!$m077_new) {
                $m077_blocked = true;
                continue;
            }
            mysqli_query($mysqli, "INSERT INTO mit_ticket_part_extras SET ticket_part_id = $m077_new, source = '$m077_source', order_item_id = " . intval($m077_p['proc_item_id']) . ",
                unit_cost = " . ($m077_p['unit_cost'] === null ? 'NULL' : round((float) $m077_p['unit_cost'], 2)) . ", old_part_id = " . intval($m077_p['part_id']));
            $m077_copied++;
            if (!$m077_blocked) {
                mysqli_query($mysqli, "INSERT INTO mit_settings SET setting_name = 'ticket_parts_moved_through', setting_value = '" . intval($m077_p['part_id']) . "'
                    ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
            }
            // A purchase paid back on payroll points at its part: the new one (negative until the run ends, so ids can't cross)
            if ($m077_table('mit_reimbursements')) {
                mysqli_query($mysqli, "UPDATE mit_reimbursements SET part_id = -$m077_new WHERE part_id = " . intval($m077_p['part_id']));
            }
            // Taken from the shelf when added - back now, as ITFlow takes it when it is billed
            if (!$m077_billed && $m077_took > 0 && function_exists('productStockMove')) {
                productStockMove(intval($m077_p['product_id']), $m077_took, 'returned',
                    ['note' => 'Ticket ' . $m077_p['ticket_prefix'] . $m077_p['ticket_number'] . ' - moved to ITFlow\'s parts, taken when billed']);
                $m077_returned++;
            }
        }
        if ($m077_table('mit_reimbursements')) {
            mysqli_query($mysqli, "UPDATE mit_reimbursements SET part_id = -part_id WHERE part_id < 0");
        }
        if ($m077_failed) {
            // Not stopped by them - the rest are copied; these are tried again on the next run (the consistency check lists them meanwhile)
            mysqli_query($mysqli, "INSERT INTO logs SET log_type = 'App', log_action = 'Error', log_description = '" . mysqli_real_escape_string($mysqli, 'Database update M077 could not copy old ticket part(s) ' . mb_substr(implode(', ', $m077_failed), 0, 900)) . "', log_ip = '', log_user_agent = '', log_user_id = 0");
        }
        if ($m077_copied) {
            mysqli_query($mysqli, "INSERT INTO logs SET log_type = 'Settings', log_action = 'Edit', log_description = 'Database update M077 moved $m077_copied ticket part(s) to ITFlow\\'s parts ($m077_returned put back on the shelf until billed)', log_ip = '', log_user_agent = '', log_user_id = 0");
        }
    }
}

unset($m077_failed, $m077_blocked, $m077_name, $m077_ex, $m077_through, $m077_taken, $m077_ledger, $m077_took, $m077_key, $m077_table, $m077_orders, $m077_result, $m077_copied, $m077_returned, $m077_p, $m077_source, $m077_billed, $m077_cancelled, $m077_e, $m077_new);
