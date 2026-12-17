<?php

/*
 * API - Ticket parts - Create (Mountaineer IT - ITFlow's ticketPartSave, then ours: source, cost)
 * POST /api/v1/mit_ticket_parts/create.php
 *
 * Adds a part to an open ticket (ITFlow's parts). From stock, it comes off the shelf when billed; to order, it goes on Purchasing > To Order. Needs Support edit and access to the ticket's client.
 *
 * Parameters (POST, JSON body):
 *   ticket_id    required - The ticket
 *   name         required - What it is (up to 200 characters)
 *   quantity     required - How many (more than 0)
 *   source       optional - stock (default) | order | other (already on hand - no stock taken, nothing ordered)
 *   product_id   optional - The product it is (stock is taken from it)
 *   unit_price   optional - What the client is charged for one (only kept when the key's user has Sales edit; else the product's)
 *   unit_cost    optional - What one costs us (only kept when the key's user may see costs; never read back)
 *   description  optional
 *   asset_id     optional - The client's asset it is for
 *   client_id    optional - The ticket's client (needed when the key's user is limited to certain clients)
 */

require_once '../validate_api_key.php';

require_once '../require_post_method.php';

$ticket = mitApiPartsTicket($_POST['ticket_id'] ?? 0);
[$part_id, $message] = mitApiPartSave($ticket, $_POST);
mitApiDone($message, mitApiPart(ticketPartRow($part_id)));
