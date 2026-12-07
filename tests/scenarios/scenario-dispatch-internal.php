<?php
/*
 * ITFlow 26.12.8's Internal tickets (no client, tickets.ticket_internal = 1) in Dispatch's Schedule window: giving one a client
 * there (mitDispatchSaveDetails) clears ticket_internal the way ITFlow's own Move to Another Client does (ticketInternalSql), and the
 * history names it "Internal"; the window's details say whether a ticket with no client is internal.
 */
require __DIR__ . '/bootstrap.php';
if (!function_exists('internalTicketsReady') || !internalTicketsReady()) {
    echo "  skip - ITFlow's Internal tickets are not here\n";
    exit(0);
}
$stamp = date('His');
[$client_id, $contact_id] = scenarioMakeClient("ZZ Dispatch internal $stamp");
$GLOBALS['session_user_id'] = 1;
$GLOBALS['session_name'] = 'Test Admin';
$_SESSION['user_id'] = 1;
try {
    $t = scenarioMakeTicket(0, 0, ['ticket_internal' => 1]);
    $details = mitDispatchDetails($t);
    scenarioCheck('the window says it is internal', $details['ticket']['internal'] ?? null, true);
    $plain = scenarioMakeTicket(0, 0, ['ticket_internal' => 0]);
    scenarioCheck('... and that one from an unknown sender is not', mitDispatchDetails($plain)['ticket']['internal'] ?? null, false);

    [$ok, $message] = mitDispatchSaveDetails($t, ['detail_client_id' => $client_id]);
    scenarioCheck('saved', [$ok, $message], [true, $message]);
    scenarioCheck('the client set and the ticket no longer internal',
        [intval(scenarioValue("SELECT ticket_client_id FROM tickets WHERE ticket_id = $t")), scenarioValue("SELECT ticket_internal FROM tickets WHERE ticket_id = $t")],
        [$client_id, '0']);
    $history = (string) scenarioValue("SELECT ticket_history_description FROM ticket_history WHERE ticket_history_ticket_id = $t ORDER BY ticket_history_id DESC LIMIT 1");
    scenarioCheck('the history says it came from Internal', strpos($history, 'from Internal to') !== false, true);
} finally {
    scenarioCleanup();
}
