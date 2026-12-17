<?php

/*
 * API - Ticket parts - Read (Mountaineer IT - ITFlow's parts on tickets since 26.12.12, with ours: source, order status)
 * GET /api/v1/mit_ticket_parts/read.php
 *
 * Parts used on tickets - from stock or to order - with where each one is: waiting to order, on a purchase order, received, billed
 * (invoice). Our cost of a part never goes out through the API. Needs Support view; only clients the key can reach.
 *
 * Parameters (GET):
 *   ticket_id  optional - Only this ticket's parts
 *   client_id  optional - Only this client's
 *   unbilled   optional - 1 = only parts not billed yet (what To Bill lists)
 */

require_once '../validate_api_key.php';

require_once '../require_get_method.php';

mitApiPartsRequire();

$where = ['1 = 1'];
if (isset($_GET['ticket_id'])) {
    $where[] = 'ticket_part_ticket_id = ' . intval(mitApiTicket($_GET['ticket_id'])['ticket_id']);
}
if (isset($_GET['client_id'])) {
    $where[] = 'ticket_client_id = ' . intval($_GET['client_id']);
}
if (!empty($_GET['unbilled'])) {
    $where[] = 'ticket_part_invoice_id = 0 AND ticket_part_billable = 1';
}
$rows = [];
foreach (ticketPartsSelect(implode(' AND ', $where) . apiClientScopeSql('ticket_client_id'), 'ticket_part_ticket_id, ticket_part_id') as $part) {
    $rows[] = mitApiPart($part);
}
mitApiList($rows);
