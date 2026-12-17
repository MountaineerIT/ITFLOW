<?php

/*
 * API - Ticket parts - Update (Mountaineer IT - ITFlow's ticketPartSave, then ours)
 * POST /api/v1/mit_ticket_parts/update.php
 *
 * Changes a part not billed yet, on an open ticket (ITFlow's parts). A field left out keeps what it has. A part already on a purchase
 * order stays one. Needs Support edit and access to the ticket's client.
 *
 * Parameters (POST, JSON body): part_id (required), then as create.php.
 */

require_once '../validate_api_key.php';

require_once '../require_post_method.php';

$part = mitApiPartRow($_POST['part_id'] ?? 0);
$ticket = mitApiPartsTicket($part['ticket_part_ticket_id']);
[$part_id, $message] = mitApiPartSave($ticket, $_POST, intval($part['ticket_part_id']));
mitApiDone($message, mitApiPart(ticketPartRow($part_id)));
