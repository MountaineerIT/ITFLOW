<?php

/*
 * Mountaineer IT - database update M074
 * Included by admin/database_updates_mountaineerit.php - do not access directly
 *
 * "Kept as a draft" on recurring invoices (26.12.10.1, functions/mit_recurring_drafts.php): ITFlow 26.12.10's 4.6.9 drops
 * recurring_invoices.recurring_invoice_auto_send / _email_notify and emails every invoice a recurring invoice makes. Ours keeps the
 * choice in mit_recurring_invoice_drafts (a row = kept as a draft; FK recurring_invoices ON DELETE CASCADE, so ITFlow's deletes carry on).
 * The rows were copied just before 4.6.9 ran (mitBeforeItflow469 in functions/mit_db_upgrade.php, which also made the table); this
 * makes the table where that never ran (a new install, a restore of a backup already past 4.6.9), and copies again from the old
 * columns when they are still there. Safe to run twice.
 */

defined('ITFLOW_MIT_DB_UPDATES') || die("Direct file access is not allowed");

if (!function_exists('mitBeforeItflow469')) {
    require_once __DIR__ . '/../../../functions/mit_db_upgrade.php';
}
mysqli_query($mysqli, "CREATE TABLE IF NOT EXISTS `mit_recurring_invoice_drafts` (
    `recurring_invoice_id` int(11) NOT NULL,
    `set_by` int(11) DEFAULT NULL,
    `set_at` datetime NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`recurring_invoice_id`),
    CONSTRAINT `mit_recurring_invoice_drafts_ri` FOREIGN KEY (`recurring_invoice_id`) REFERENCES `recurring_invoices` (`recurring_invoice_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
mitBeforeItflow469();
