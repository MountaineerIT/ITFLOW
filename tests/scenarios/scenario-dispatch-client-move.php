<?php
/*
 * A ticket moved to another client from Dispatch's Schedule window (mitDispatchSaveDetails) leaves nothing of the old client's behind, as
 * ITFlow's own Move to Another Client does: its CCs come off (our agents' stay), the links emailed to it stop working, its replies become
 * internal notes under the writer's name. Moved to your own company's client record it stops being billable (ITFlow 26.12.14).
 */
require __DIR__ . '/bootstrap.php';
$stamp = date('His');
$own_before = intval(scenarioValue("SELECT config_internal_client_id FROM settings WHERE company_id = 1"));
try {
    [$old, $old_contact] = scenarioMakeClient("ZZ move old $stamp");
    [$new, $new_contact] = scenarioMakeClient("ZZ move new $stamp");
    $t = scenarioMakeTicket($old, $old_contact, ['ticket_billable' => 1, 'ticket_url_key' => "zzkey$stamp"]);
    $agent = escapeSql((string) scenarioValue("SELECT user_email FROM users WHERE user_id = $session_user_id"));
    foreach (["old-cc-$stamp@example.invalid", $agent] as $email) {
        mysqli_query($mysqli, "INSERT INTO ticket_ccs SET ticket_cc_name = '', ticket_cc_email = '$email', ticket_cc_ticket_id = $t");
    }
    mysqli_query($mysqli, "INSERT INTO ticket_replies SET ticket_reply = 'from the old client', ticket_reply_type = 'Client', ticket_reply_time_worked = '00:00:00', ticket_reply_by = $old_contact, ticket_reply_ticket_id = $t");
    mysqli_query($mysqli, "INSERT INTO ticket_replies SET ticket_reply = 'to the old client', ticket_reply_type = 'Public', ticket_reply_time_worked = '00:00:00', ticket_reply_by = $session_user_id, ticket_reply_ticket_id = $t");

    [$ok] = mitDispatchSaveDetails($t, ['detail_client_id' => $new]);
    scenarioCheck('moved', [$ok, intval(scenarioValue("SELECT ticket_client_id FROM tickets WHERE ticket_id = $t"))], [true, $new]);
    scenarioCheck("the old client's CC is off, our agent's stays", array_column(mysqli_fetch_all(mysqli_query($mysqli, "SELECT ticket_cc_email FROM ticket_ccs WHERE ticket_cc_ticket_id = $t")), 0), [$agent]);
    scenarioCheck('the link emailed to the old client no longer works', scenarioValue("SELECT ticket_url_key FROM tickets WHERE ticket_id = $t") !== "zzkey$stamp", true);
    scenarioCheck('nothing of the old conversation shows to the new client', intval(scenarioValue("SELECT COUNT(*) FROM ticket_replies WHERE ticket_reply_ticket_id = $t AND ticket_reply_type != 'Internal'")), 0);
    scenarioCheck("the old client's reply keeps who wrote it", scenarioValue("SELECT ticket_reply_from_name FROM ticket_replies WHERE ticket_reply_ticket_id = $t AND ticket_reply = 'from the old client'"), 'Zed Contact');
    scenarioCheck('still billable at another client', scenarioValue("SELECT ticket_billable FROM tickets WHERE ticket_id = $t"), '1');

    [$own] = scenarioMakeClient("ZZ move own $stamp");
    mysqli_query($mysqli, "UPDATE settings SET config_internal_client_id = $own WHERE company_id = 1");
    $config_internal_client_id = $GLOBALS['config_internal_client_id'] = $own;
    mitDispatchSaveDetails($t, ['detail_client_id' => $own]);
    scenarioCheck("on your own company's record it is not billable", [intval(scenarioValue("SELECT ticket_client_id FROM tickets WHERE ticket_id = $t")), scenarioValue("SELECT ticket_billable FROM tickets WHERE ticket_id = $t")], [$own, '0']);
} finally {
    mysqli_query($mysqli, "UPDATE settings SET config_internal_client_id = $own_before WHERE company_id = 1");
    scenarioCleanup();
}
exit($GLOBALS['mit_scenario_failed'] ? 1 : 0);
