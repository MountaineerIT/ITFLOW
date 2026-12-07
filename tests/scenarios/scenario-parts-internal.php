<?php
/*
 * A part on one of ITFlow 26.12.8's Internal tickets (no client) is never billed - the To Bill page leaves it out (mitToBillMerge), and
 * so does the count on the To Bill tab (mitUnbilledPartsCount); a part on a client's ticket still counts.
 */
require __DIR__ . '/bootstrap.php';
if (!function_exists('mitUnbilledPartsCount') || !mitProcReady() || !mitTicketPartsReady()) {
    echo "  skip - ticket parts are not here\n";
    exit(0);
}
$stamp = date('His');
[$client_id, $contact_id] = scenarioMakeClient("ZZ Parts internal $stamp");
$GLOBALS['session_user_id'] = 1;
$_SESSION['user_id'] = 1;
$parts = [];
$part = function ($ticket_id, $client) use ($mysqli, &$parts) {
    mysqli_query($mysqli, "INSERT INTO mit_ticket_parts SET ticket_id = $ticket_id, client_id = $client, product_id = 0, asset_id = 0, name = 'ZZ part',
        quantity = 1, unit_price = 20, tax_id = 0, source = 'stock', invoice_item_id = 0, created_by = 1, created_at = NOW()");
    $parts[] = mysqli_insert_id($mysqli);
};
try {
    $before = mitUnbilledPartsCount();
    $internal = scenarioMakeTicket(0, 0, function_exists('internalTicketsReady') && internalTicketsReady() ? ['ticket_internal' => 1] : []);
    $part($internal, 0);
    scenarioCheck('a part on an Internal ticket is not counted to bill', mitUnbilledPartsCount() - $before, 0);
    $client_ticket = scenarioMakeTicket($client_id, $contact_id);
    $part($client_ticket, $client_id);
    scenarioCheck('control - one on a client\'s ticket is', [mitUnbilledPartsCount() - $before, mitUnbilledPartsCount($client_id)], [1, 1]);
} finally {
    if ($parts) {
        mysqli_query($mysqli, "DELETE FROM mit_ticket_parts WHERE part_id IN (" . implode(',', $parts) . ")");
    }
    scenarioCleanup();
}
