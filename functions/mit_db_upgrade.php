<?php

/*
 * Mountaineer IT - steps around ITFlow's own database updates. A file of its own, required by admin/database_updates.php itself
 * (as well as from mit_common.php): scripts/update_cli.php loads functions.php, then pulls the new files, then runs the updates -
 * so a function added to mit_common.php in the same pull would not be loaded yet. A new file is.
 */

if (!function_exists('mitBeforeItflowUpdate')) {

/**
 * Just before ITFlow's database update $version runs (one line in admin/database_updates.php, and mitRestoreItflowUpdates).
 * 2.9.4 adds products.product_cost and product_vendor_id - the names our M007 / M010 gave the same things, so its ALTER would
 * stop with "Duplicate column". Ours are renamed aside (mit_old_*) first; M040 copies them into ITFlow's and drops them.
 * Only when ITFlow's step has not run yet (no product_track_stock, added by the same ALTER).
 */
function mitBeforeItflowUpdate($version) {
    global $mysqli;
    if ((string) $version === '4.6.9') {
        mitBeforeItflow469();
        return;
    }
    if ((string) $version === '4.9.0') {
        mitBeforeItflow490();
        return;
    }
    if ((string) $version !== '2.9.4') {
        return;
    }
    $has = function ($column) use ($mysqli) {
        $result = mysqli_query($mysqli, "SHOW COLUMNS FROM `products` LIKE '$column'");
        return $result && mysqli_num_rows($result) > 0;
    };
    if ($has('product_track_stock')) {
        return;
    }
    if ($has('product_cost') && !$has('mit_old_product_cost')) {
        mysqli_query($mysqli, "ALTER TABLE `products` CHANGE `product_cost` `mit_old_product_cost` decimal(15,2) NULL DEFAULT NULL");
    }
    if ($has('product_vendor_id') && !$has('mit_old_product_vendor_id')) {
        mysqli_query($mysqli, "ALTER TABLE `products` CHANGE `product_vendor_id` `mit_old_product_vendor_id` int(11) NULL DEFAULT NULL");
    }
}

/**
 * Before ITFlow's 4.6.9 (26.12.10), which drops recurring_invoices.recurring_invoice_auto_send / _email_notify: every recurring invoice set to
 * leave a draft (auto_send 0, or "Don't email the invoices") goes into mit_recurring_invoice_drafts first, so our "Kept as a draft"
 * (functions/mit_recurring_drafts.php) carries on. The table is made here as M074 makes it - ITFlow's updates run before ours.
 */
function mitBeforeItflow469() {
    global $mysqli;
    $has = function ($column) use ($mysqli) {
        $result = mysqli_query($mysqli, "SHOW COLUMNS FROM `recurring_invoices` LIKE '$column'");
        return $result && mysqli_num_rows($result) > 0;
    };
    if (!$has('recurring_invoice_auto_send')) {
        return;
    }
    mysqli_query($mysqli, "CREATE TABLE IF NOT EXISTS `mit_recurring_invoice_drafts` (
        `recurring_invoice_id` int(11) NOT NULL,
        `set_by` int(11) DEFAULT NULL,
        `set_at` datetime NOT NULL DEFAULT current_timestamp(),
        PRIMARY KEY (`recurring_invoice_id`),
        CONSTRAINT `mit_recurring_invoice_drafts_ri` FOREIGN KEY (`recurring_invoice_id`) REFERENCES `recurring_invoices` (`recurring_invoice_id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
    $notify = $has('recurring_invoice_email_notify') ? ' OR recurring_invoice_email_notify = 0' : '';
    mysqli_query($mysqli, "INSERT IGNORE INTO mit_recurring_invoice_drafts (recurring_invoice_id, set_by, set_at)
        SELECT recurring_invoice_id, NULL, NOW() FROM recurring_invoices WHERE recurring_invoice_auto_send = 0$notify");
}

/**
 * Before ITFlow's 4.9.0 (26.12.14), which turns the offices table into locations of your own company's client record and drops it: a database
 * from before 26.12 (an old backup restored) still has its offices in mit_offices - M067 copied them into ITFlow's table, but ours run after
 * ITFlow's updates, when it is gone. So they are put in first, with the agents and waiting invites in them. Once M067 has run they are
 * ITFlow's already and nothing is done. Purchase orders' ship-to: M068 finds the location by the office's name and address.
 */
function mitBeforeItflow490() {
    global $mysqli;
    $table = function ($name) use ($mysqli) {
        $result = mysqli_query($mysqli, "SHOW TABLES LIKE '$name'");
        return $result && mysqli_num_rows($result) > 0;
    };
    if (!$table('mit_offices') || !$table('offices') || !$table('mit_database_updates')
        || mysqli_num_rows(mysqli_query($mysqli, "SELECT 1 FROM mit_database_updates WHERE mit_update_name = 'M067'"))) {
        return;
    }
    $columns = 'office_id, office_name, office_address, office_city, office_state, office_zip, office_country,
        office_phone_country_code, office_phone, office_email, office_created_at, office_updated_at, office_archived_at';
    mysqli_query($mysqli, "INSERT IGNORE INTO offices ($columns) SELECT $columns FROM mit_offices");
    if ($table('mit_user_offices')) {
        mysqli_query($mysqli, "UPDATE users JOIN mit_user_offices o ON o.user_id = users.user_id SET users.user_office_id = o.office_id WHERE users.user_office_id = 0");
    }
    if ($table('mit_invite_extras')) {
        $sql = mysqli_query($mysqli, "SELECT invite_id, extras FROM mit_invite_extras");
        while ($row = mysqli_fetch_assoc($sql)) {
            $office = intval((json_decode((string) $row['extras'], true) ?: [])['mit_office_id'] ?? 0);
            if ($office) {
                mysqli_query($mysqli, "UPDATE user_invites SET invite_office_id = $office WHERE invite_id = " . intval($row['invite_id']) . " AND invite_office_id = 0");
            }
        }
    }
}

}
