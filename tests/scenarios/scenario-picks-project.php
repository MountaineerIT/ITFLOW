<?php
/*
 * Details box pickers (functions/mit_ticket_picks.php) on a project ticket (functions/mit_projects.php): picking an SLA there
 * must not claim it was set while the project keeps the ticket without one - nor may Dispatch's Schedule dialog. Category and board picks still work on it.
 */
require __DIR__ . '/bootstrap.php';
$stamp = date('His');
if (!mitProjectTicketsApart()) {
    echo "  skip - project tickets not kept apart\n";
    exit(0);   // before anything is made (exit() inside try skips finally)
}
[$client_id, $contact_id] = scenarioMakeClient("ZZ Picks $stamp");
mysqli_query($mysqli, "INSERT INTO projects SET project_prefix = 'PRJ-', project_number = 77$stamp, project_name = 'ZZ picks project', project_client_id = $client_id");
$project = mysqli_insert_id($mysqli);
$GLOBALS['session_user_id'] = 1;
$GLOBALS['session_name'] = 'Test Admin';
$_SESSION['user_id'] = 1;
try {
    $t = scenarioMakeTicket($client_id, $contact_id, ['ticket_project_id' => $project]);
    applyTicketSla($t);
    $sla = intval(scenarioValue("SELECT sla_id FROM slas WHERE sla_archived_at IS NULL LIMIT 1"));
    // lookupUserPermission / hasClientAccess read the session: an admin
    [$code, $out] = mitTicketPickSet('mit_sla', (string) $sla, [$t]);
    $now = intval(scenarioValue("SELECT ticket_sla_id FROM tickets WHERE ticket_id = $t"));
    $history = (string) scenarioValue("SELECT ticket_history_description FROM ticket_history WHERE ticket_history_ticket_id = $t ORDER BY ticket_history_id DESC LIMIT 1");
    echo "  (code $code, message: " . ($out['message'] ?? $out['error'] ?? '') . ", ticket_sla_id now $now, history: $history)\n";
    scenarioCheck('SLA picked on a project ticket: refused, nothing set', [$code !== 200, $now, strpos($history, 'changed SLA') === false], [true, 0, true]);

    // Dispatch's Schedule dialog (mitDispatchSaveDetails) pinning an SLA: refused the same way, nothing written
    $history_count = intval(scenarioValue("SELECT COUNT(*) FROM ticket_history WHERE ticket_history_ticket_id = $t"));
    [$ok, $message] = mitDispatchSaveDetails($t, ['detail_client_id' => $client_id, 'detail_sla' => (string) $sla]);
    scenarioCheck('Dispatch: an SLA on a project ticket is refused', [$ok, (bool) preg_match('/project/i', $message)], [false, true]);
    scenarioCheck('Dispatch: nothing written', [intval(scenarioValue("SELECT ticket_sla_id FROM tickets WHERE ticket_id = $t")), intval(scenarioValue("SELECT COUNT(*) FROM ticket_history WHERE ticket_history_ticket_id = $t"))], [0, $history_count]);
    // ITFlow 26.12.8's Edit Ticket > Planning hands applyTicketSla a picked plan - a project ticket still gets none (the user's choice, 26.12.8.1)
    applyTicketSla($t, $sla);
    scenarioCheck('Edit Ticket\'s picked SLA on a project ticket: none set', intval(scenarioValue("SELECT ticket_sla_id FROM tickets WHERE ticket_id = $t")), 0);
    // control - taken out of the project, a picked plan sticks
    mysqli_query($mysqli, "UPDATE tickets SET ticket_project_id = 0 WHERE ticket_id = $t");
    applyTicketSla($t, $sla);
    scenarioCheck('control - off the project, the picked SLA is set', intval(scenarioValue("SELECT ticket_sla_id FROM tickets WHERE ticket_id = $t")), $sla);
} finally {
    scenarioCleanup();
    mysqli_query($mysqli, "DELETE FROM projects WHERE project_id = $project");
}
exit($GLOBALS['mit_scenario_failed'] ? 1 : 0);
