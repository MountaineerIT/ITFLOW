<?php
/*
 * Time on ITFlow 26.12.8's Internal tickets (our own work, no client) on timesheets - the user's choice (26.12.8.1): never billable, whatever the
 * billable rule says (mitTsBillableSql), and always counted - Internal notes included, even with "count internal notes" off (mitTsPublicNotesSql).
 * A client ticket's Internal note still follows that setting. The settings are set before anything reads them (mitTsSettings keeps them a request).
 */
require __DIR__ . '/bootstrap.php';
if (!function_exists('internalTicketsReady') || !internalTicketsReady() || !function_exists('mitTsDayTickets')) {
    echo "  skip - ITFlow's Internal tickets or our timesheets are not here\n";
    exit(0);
}
$saved = [];
foreach (['ts_billable', 'ts_ticket_internal', 'ts_ticket_time'] as $key) {
    $saved[$key] = scenarioValue("SELECT setting_value FROM mit_settings WHERE setting_name = '$key'");
}
$set = function ($key, $value) use ($mysqli) {
    mysqli_query($mysqli, "INSERT INTO mit_settings SET setting_name = '$key', setting_value = '" . escapeSql($value) . "' ON DUPLICATE KEY UPDATE setting_value = '" . escapeSql($value) . "'");
};
$set('ts_billable', 'all');
$set('ts_ticket_internal', '0');
$set('ts_ticket_time', '1');
$stamp = date('His');
[$client_id, $contact_id] = scenarioMakeClient("ZZ TS internal $stamp");
$day = date('Y-m-d', strtotime('-40 days'));
$reply = function ($ticket_id, $type, $minutes) use ($mysqli, $day) {
    mysqli_query($mysqli, "INSERT INTO ticket_replies SET ticket_reply = 'ZZ ts internal', ticket_reply_type = '$type', ticket_reply_time_worked = SEC_TO_TIME(" . ($minutes * 60) . "),
        ticket_reply_by = 1, ticket_reply_ticket_id = $ticket_id, ticket_reply_created_at = '$day 10:00:00'");
};
try {
    $internal = scenarioMakeTicket(0, 0, ['ticket_internal' => 1]);
    $client_ticket = scenarioMakeTicket($client_id, $contact_id, ['ticket_billable' => 1]);
    $reply($internal, 'Internal', 45);
    $reply($client_ticket, 'Internal', 30);
    $reply($client_ticket, 'Public', 20);
    $by = [];
    foreach (mitTsDayTickets(1, $day) as $row) {
        $by[intval($row['ticket_id'])] = [intval($row['minutes']), intval($row['ticket_billable'])];
    }
    scenarioCheck('the Internal ticket\'s internal note counts, not billable', $by[$internal] ?? null, [45, 0]);
    scenarioCheck('a client ticket: its internal note left out (setting off), its public note billable', $by[$client_ticket] ?? null, [20, 1]);
} finally {
    foreach ($saved as $key => $value) {
        if ($value === null) {
            mysqli_query($mysqli, "DELETE FROM mit_settings WHERE setting_name = '$key'");
        } else {
            $set($key, $value);
        }
    }
    scenarioCleanup();
}
