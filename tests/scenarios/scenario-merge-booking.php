<?php
/*
 * A booked ticket merged into another through ITFlow's Merge window (ticketMergeInto - single and bulk) is no longer booked: its schedule
 * is cancelled the way Dispatch's merge always did (ticketCancelSchedule - the tech's invite withdrawn), and only once when Dispatch's own
 * merge cancelled it first.
 */
require __DIR__ . '/bootstrap.php';
$stamp = date('His');
[$client_id, $contact_id] = scenarioMakeClient("ZZ Merge booking $stamp");
$GLOBALS['session_user_id'] = 1;
$GLOBALS['session_name'] = 'Test Admin';
$_SESSION['user_id'] = 1;
try {
    $when = date('Y-m-d 10:00:00', strtotime('+3 days'));
    $child = scenarioMakeTicket($client_id, $contact_id, ['ticket_assigned_to' => 1, 'ticket_schedule' => $when]);
    $parent = scenarioMakeTicket($client_id, $contact_id);
    $mails = function () use ($child) {
        return intval(scenarioValue("SELECT COUNT(*) FROM ticket_history WHERE ticket_history_ticket_id = $child AND ticket_history_description LIKE '%cancel%'"));
    };
    $before = $mails();
    ticketMergeInto(ticketRow($child), ticketRow($parent), 'ZZ merged', false);
    scenarioCheck('the merged ticket is no longer booked', scenarioValue("SELECT ticket_schedule FROM tickets WHERE ticket_id = $child"), null);
    scenarioCheck('its booking was cancelled once (history)', $mails() - $before, 1);
} finally {
    scenarioCleanup();
}
