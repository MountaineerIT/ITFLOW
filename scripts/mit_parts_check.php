<?php
/*
 * Mountaineer IT - where our old ticket parts went (read only - safe on production).
 *
 * 26.12.12.1's M077 copied every part of ours (mit_ticket_parts, kept unread) into ITFlow's ticket_parts, with our extras in
 * mit_ticket_part_extras (old_part_id = the old row). This lists, for every old part (or one ticket's), what it is now and whether the
 * ticket page shows it - ITFlow's Parts tab shows a ticket's parts only with the Accounting module on and on a ticket with a client.
 *
 *   sudo -u www-data php scripts/mit_parts_check.php              summary, then every part not shown and why
 *   sudo -u www-data php scripts/mit_parts_check.php TCK-1234     every old part of that ticket, shown or not
 *   ... --all                                                     every old part
 *
 * Changes nothing. The answer says only part names, ticket numbers and counts.
 */

if (php_sapi_name() !== 'cli') {
    die("This script must be run from the command line.\n");
}
chdir(__DIR__ . '/..');
require_once 'config.php';
require_once 'functions.php';
require_once 'includes/load_global_settings.php';

$args = array_slice($argv, 1);
$all = in_array('--all', $args, true);
$ticket_ref = '';
foreach ($args as $arg) {
    if ($arg !== '--all') {
        $ticket_ref = $arg;
    }
}

$has = function ($table) use ($mysqli) {
    $r = mysqli_query($mysqli, "SHOW TABLES LIKE '" . mysqli_real_escape_string($mysqli, $table) . "'");
    return $r && mysqli_num_rows($r) > 0;
};
if (!$has('mit_ticket_parts')) {
    echo "No old parts table (mit_ticket_parts) here - nothing to look at.\n";
    exit(0);
}
$extras = $has('mit_ticket_part_extras') && $has('ticket_parts');
$accounting = !empty($config_module_enable_accounting);
$through = intval(mysqli_fetch_row(mysqli_query($mysqli, "SELECT setting_value FROM mit_settings WHERE setting_name = 'ticket_parts_moved_through'"))[0] ?? 0);
$m077 = mysqli_fetch_row(mysqli_query($mysqli, "SELECT 1 FROM mit_database_updates WHERE mit_update_name LIKE 'M077%' LIMIT 1")) ? 'ran' : 'not run';

echo "Database " . (defined('CURRENT_DATABASE_VERSION') ? CURRENT_DATABASE_VERSION : '?') . ", M077 $m077, copied through old part $through, Accounting module " . ($accounting ? 'on' : 'OFF') . ".\n";
if (!$accounting) {
    echo "  ITFlow shows the Parts tab only with the Accounting module on (Admin > Settings > Modules) - every part is hidden while it is off.\n";
}

$where = $ticket_ref !== '' ? " WHERE CONCAT(t.ticket_prefix, t.ticket_number) = '" . mysqli_real_escape_string($mysqli, $ticket_ref) . "' OR t.ticket_number = '" . mysqli_real_escape_string($mysqli, preg_replace('/\D/', '', $ticket_ref)) . "'" : '';
$sql = "SELECT p.part_id, p.ticket_id, p.name, p.quantity, p.source, p.invoice_id, p.created_at,
        t.ticket_id AS t_id, CONCAT(t.ticket_prefix, t.ticket_number) AS ref, t.ticket_client_id, t.ticket_archived_at"
    . ($extras ? ", x.ticket_part_id AS new_id, tp.ticket_part_ticket_id AS new_ticket, tp.ticket_part_billable AS billable, tp.ticket_part_invoice_id AS new_invoice,
        CONCAT(t2.ticket_prefix, t2.ticket_number) AS new_ref, t2.ticket_client_id AS new_client" : ", NULL AS new_id, NULL AS new_ticket, NULL AS billable, NULL AS new_invoice, NULL AS new_ref, NULL AS new_client") . "
    FROM mit_ticket_parts p LEFT JOIN tickets t ON t.ticket_id = p.ticket_id"
    . ($extras ? " LEFT JOIN mit_ticket_part_extras x ON x.old_part_id = p.part_id LEFT JOIN ticket_parts tp ON tp.ticket_part_id = x.ticket_part_id
        LEFT JOIN tickets t2 ON t2.ticket_id = tp.ticket_part_ticket_id" : '')
    . $where . " ORDER BY p.part_id";
$result = mysqli_query($mysqli, $sql);

$counts = ['shown' => 0, 'no_client' => 0, 'not_copied' => 0, 'removed_after' => 0, 'ticket_gone' => 0];
$lines = [];
while ($row = mysqli_fetch_assoc($result)) {
    $label = "old part {$row['part_id']} \"" . mb_substr($row['name'], 0, 60) . "\" x" . rtrim(rtrim($row['quantity'], '0'), '.') . " ({$row['source']}" . (intval($row['invoice_id']) ? ', billed' : '') . ")";
    if ($row['t_id'] === null) {
        $state = 'ticket_gone';
        $why = "its ticket no longer exists";
    } elseif ($row['new_id'] === null) {
        $state = intval($row['part_id']) <= $through ? 'removed_after' : 'not_copied';
        $why = $state === 'removed_after'
            ? "on {$row['ref']} - copied by M077, then removed in ITFlow since (or skipped when copying failed)"
            : "on {$row['ref']} - NOT copied into ITFlow's parts";
    } elseif (intval($row['new_client']) === 0) {
        $state = 'no_client';
        $why = "now part {$row['new_id']} on {$row['new_ref']} - that ticket has no client, so ITFlow shows no Parts tab";
    } else {
        $state = 'shown';
        $why = "now part {$row['new_id']} on {$row['new_ref']}" . (intval($row['new_invoice']) ? ' (billed)' : (intval($row['billable']) ? ' (to bill)' : ' (not billable)'))
            . ($row['new_ref'] !== $row['ref'] ? " - moved from {$row['ref']}" : '');
    }
    $counts[$state]++;
    if ($all || $ticket_ref !== '' || $state !== 'shown') {
        $lines[] = "  $label: $why";
    }
}

echo "Old parts: " . array_sum($counts) . " - shown on their ticket {$counts['shown']}, on a ticket with no client {$counts['no_client']}, not copied {$counts['not_copied']}, "
    . "copied then removed / skipped {$counts['removed_after']}, ticket deleted {$counts['ticket_gone']}.\n";
if ($extras) {
    $new_only = intval(mysqli_fetch_row(mysqli_query($mysqli, "SELECT COUNT(*) FROM ticket_parts tp WHERE NOT EXISTS (SELECT 1 FROM mit_ticket_part_extras x WHERE x.ticket_part_id = tp.ticket_part_id AND x.old_part_id IS NOT NULL)"))[0] ?? 0);
    echo "Parts added since the update: $new_only.\n";
}
if ($lines) {
    echo "\n" . implode("\n", $lines) . "\n";
}
