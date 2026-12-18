<?php

/*
 * Mountaineer IT - database update M079 (26.12.12.1)
 * Included by admin/database_updates_mountaineerit.php - do not access directly
 *
 * Puts right what the FIRST version of M077 did on installs that ran it (beta, before the Dec 17 functional pass fixed M077):
 *  1. Stock put back that was never taken. That M077 put back the whole quantity of every unbilled old part from stock ("Ticket <ref> -
 *     moved to ITFlow's parts, taken when billed"), even when the ledger showed nothing taken for it (a part added while its product kept no
 *     stock count). For each ticket and product, what it put back beyond what our old moves show taken ("Used on ticket <ref>" less "Returned
 *     from ticket <ref>...") is taken off again - an 'adjusted' move "Ticket <ref> - M079: put back in M077 but never taken".
 *  2. Billed parts that don't say what they took. A migrated part billed before the move keeps what it took in ITFlow's
 *     ticket_part_stock_taken (its invoice line carries no product), so a deleted line + billing again can't take the stock twice - the fixed
 *     M077 sets it; the first one didn't. Set here from the same ledger share, only where it is still 0.
 * On an install that ran the fixed M077 both find nothing to do. Safe to run twice: a correction move is never made twice for a ticket and
 * product, and stock_taken is only set where it is 0.
 */

defined('ITFLOW_MIT_DB_UPDATES') || die("Direct file access is not allowed");

$m079_table = function ($table) use ($mysqli) {
    return mysqli_num_rows(mysqli_query($mysqli, "SHOW TABLES LIKE '" . mysqli_real_escape_string($mysqli, $table) . "'")) === 1;
};

if ($m079_table('ticket_parts') && $m079_table('mit_ticket_part_extras') && $m079_table('product_stock')
    && mitColumnExists($mysqli, 'ticket_parts', 'ticket_part_stock_taken')) {
    $m079_q = function ($text) use ($mysqli) {
        return "'" . mysqli_real_escape_string($mysqli, $text) . "'";
    };
    // What our old parts took for a ticket and product, by the old ledger notes (as M077 counts it)
    $m079_taken = function ($reference, $product_id) use ($mysqli, $m079_q) {
        $notes = [];
        foreach (["Used on ticket $reference", "Returned from ticket $reference", "Returned from ticket $reference (part changed)", "Returned from ticket $reference (ticket deleted)"] as $note) {
            $notes[] = $m079_q($note);
        }
        $net = -(float) (mysqli_fetch_row(mysqli_query($mysqli, "SELECT COALESCE(SUM(stock_qty), 0) FROM product_stock WHERE stock_product_id = " . intval($product_id) . "
            AND stock_note IN (" . implode(',', $notes) . ")"))[0] ?? 0);
        return max(0.0, round($net, 2));
    };

    // 1. Returns beyond what was taken
    $m079_fixed = 0;
    $m079_result = mysqli_query($mysqli, "SELECT stock_product_id, stock_note, SUM(stock_qty) AS back FROM product_stock
        WHERE stock_type = 'returned' AND stock_note LIKE 'Ticket % - moved to ITFlow\\'s parts, taken when billed' GROUP BY stock_product_id, stock_note");
    while ($m079_result && $m079_r = mysqli_fetch_assoc($m079_result)) {
        if (!preg_match('/^Ticket (.+) - moved to ITFlow\'s parts, taken when billed$/', (string) $m079_r['stock_note'], $m079_m)) {
            continue;
        }
        $m079_ref = $m079_m[1];
        $m079_note = "Ticket $m079_ref - M079: put back in M077 but never taken";
        if (mysqli_num_rows(mysqli_query($mysqli, "SELECT 1 FROM product_stock WHERE stock_product_id = " . intval($m079_r['stock_product_id']) . " AND stock_note = " . $m079_q($m079_note)))) {
            continue; // done already
        }
        $m079_over = round((float) $m079_r['back'] - $m079_taken($m079_ref, $m079_r['stock_product_id']), 2);
        if ($m079_over > 0 && function_exists('productStockMove')) {
            productStockMove(intval($m079_r['stock_product_id']), -$m079_over, 'adjusted', ['note' => $m079_note]);
            $m079_fixed++;
        }
    }

    // 2. Billed migrated stock parts: what they took, shared out over the ticket's parts of that product in order
    $m079_set = 0;
    $m079_left = [];
    $m079_result = mysqli_query($mysqli, "SELECT p.ticket_part_id, p.ticket_part_product_id, p.ticket_part_quantity, p.ticket_part_invoice_id, p.ticket_part_stock_taken,
            t.ticket_prefix, t.ticket_number
        FROM ticket_parts p JOIN mit_ticket_part_extras x ON x.ticket_part_id = p.ticket_part_id JOIN tickets t ON t.ticket_id = p.ticket_part_ticket_id
        WHERE x.old_part_id IS NOT NULL AND x.source = 'stock' AND p.ticket_part_product_id > 0
        ORDER BY x.old_part_id");
    while ($m079_result && $m079_p = mysqli_fetch_assoc($m079_result)) {
        $m079_ref = $m079_p['ticket_prefix'] . $m079_p['ticket_number'];
        $m079_key = $m079_ref . '|' . intval($m079_p['ticket_part_product_id']);
        if (!isset($m079_left[$m079_key])) {
            $m079_left[$m079_key] = $m079_taken($m079_ref, $m079_p['ticket_part_product_id']);
        }
        $m079_share = round(min((float) $m079_p['ticket_part_quantity'], $m079_left[$m079_key]), 2);
        $m079_left[$m079_key] = round($m079_left[$m079_key] - $m079_share, 2);
        // Only billed ones keep what they took; an unbilled one had its share put back by M077 (ITFlow takes it when billed)
        if (intval($m079_p['ticket_part_invoice_id']) > 0 && (float) $m079_p['ticket_part_stock_taken'] == 0.0 && $m079_share > 0) {
            mysqli_query($mysqli, "UPDATE ticket_parts SET ticket_part_stock_taken = $m079_share WHERE ticket_part_id = " . intval($m079_p['ticket_part_id']) . " AND ticket_part_stock_taken = 0");
            $m079_set++;
        }
    }

    if ($m079_fixed || $m079_set) {
        mysqli_query($mysqli, "INSERT INTO logs SET log_type = 'Settings', log_action = 'Edit', log_description = " . $m079_q("Database update M079 took off stock M077 put back but was never taken ($m079_fixed ticket / product) and recorded what $m079_set billed part(s) took") . ", log_ip = '', log_user_agent = '', log_user_id = 0");
    }
}

unset($m079_table, $m079_q, $m079_taken, $m079_fixed, $m079_result, $m079_r, $m079_m, $m079_ref, $m079_note, $m079_over, $m079_set, $m079_left, $m079_p, $m079_key, $m079_share);
