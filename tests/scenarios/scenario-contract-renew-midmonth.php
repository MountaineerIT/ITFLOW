<?php
/*
 * A month-to-month contract that renews on a day other than the 1st keeps its prepaid hours for the whole month (26.12.4.1 - the user's
 * unlimited contracts sent every ticket done after Dec 1 to To Bill). Term Nov 2 - Dec 1, renewing itself: on the night of Dec 1 ITFlow's
 * nightly job (contractsNightly) made December's block ending Dec 1 - its last term day - and the next night's renewal (to Jan 1) left it there.
 * contractHoursEnsureMonthly now stretches the month's block to the month's end (or the new last day) once the term runs on. Runs the real
 * nightly contract job on Dec 1 and Dec 2 (2026) and draws a ticket done on Dec 2.
 */
require __DIR__ . '/bootstrap.php';
if (!function_exists('contractHoursReady') || !contractHoursReady() || !function_exists('contractsNightly')) {
    echo "  skip - ITFlow's contracts / prepaid hours not here\n";
    exit(0);
}
[$client_id, $contact_id] = scenarioMakeClient('ZZ Midmonth renew Co ' . time());
$contract_id = 0;
try {
    [$f, $error] = contractFromInput(['name' => 'ZZ Month to month', 'type' => 'managed', 'term_months' => 1, 'auto_renew' => 1, 'notice_days' => 0,
        'client_id' => $client_id, 'status' => 'Active', 'start_date' => '2026-11-02', 'end_date' => '2026-12-01',
        'monthly_hours' => '', 'hours_alert' => '', 'mit_unlimited_present' => 1, 'mit_unlimited_hours' => 1], 'contract');
    scenarioCheck('contract saves', $error, '');
    $contract_id = contractCreate($f);
    // Its blocks are what the nightly job makes - none from saving it today
    mysqli_query($mysqli, "DELETE FROM contract_blocks WHERE contract_block_contract_id = $contract_id");

    contractsNightly('2026-11-15');
    contractsNightly('2026-12-01');
    $dec = mysqli_fetch_assoc(mysqli_query($mysqli, "SELECT contract_block_bought, contract_block_expires FROM contract_blocks WHERE contract_block_contract_id = $contract_id AND contract_block_month = '2026-12'"));
    scenarioCheck('Dec 1 (the term\'s last day): December\'s block is made, to the term\'s end', $dec ? $dec['contract_block_expires'] : null, '2026-12-01');

    contractsNightly('2026-12-02');
    scenarioCheck('Dec 2: the contract renewed itself to Jan 1', scenarioValue("SELECT contract_end_date FROM contracts WHERE contract_id = $contract_id"), '2027-01-01');
    scenarioCheck('... and December\'s block runs to the end of the month', scenarioValue("SELECT contract_block_expires FROM contract_blocks WHERE contract_block_contract_id = $contract_id AND contract_block_month = '2026-12'"), '2026-12-31');
    scenarioCheck('... still one block for December', intval(scenarioValue("SELECT COUNT(*) FROM contract_blocks WHERE contract_block_contract_id = $contract_id AND contract_block_month = '2026-12'")), 1);
    scenarioCheck('November\'s block is left as it was', scenarioValue("SELECT contract_block_expires FROM contract_blocks WHERE contract_block_contract_id = $contract_id AND contract_block_month = '2026-11'"), '2026-11-30');

    // A ticket done on Dec 2 is covered, not to bill
    $t = scenarioMakeTicket($client_id, $contact_id, ['ticket_subject' => 'ZZ done Dec 2', 'ticket_billable' => 1, 'ticket_status' => 4, 'ticket_resolved_at' => '2026-12-02 10:00:00']);
    mysqli_query($mysqli, "INSERT INTO ticket_replies SET ticket_reply = 'work', ticket_reply_type = 'Internal', ticket_reply_time_worked = '00:30:00', ticket_reply_by = 1, ticket_reply_ticket_id = $t");
    contractHoursDraw($client_id, [], 'Scenario');
    scenarioCheck('a ticket done on Dec 2 is drawn from December\'s hours, not to bill', [isset(billingUnbilledTickets($client_id)[$t]),
        round(floatval(scenarioValue("SELECT SUM(contract_block_use_hours) FROM contract_block_uses WHERE contract_block_use_ticket_id = $t")), 2)], [false, 0.5]);
} finally {
    if ($contract_id) {
        foreach (["DELETE contract_block_uses FROM contract_block_uses JOIN contract_blocks ON contract_block_id = contract_block_use_block_id WHERE contract_block_contract_id = $contract_id",
            "DELETE FROM contract_blocks WHERE contract_block_contract_id = $contract_id", "DELETE FROM contracts WHERE contract_id = $contract_id"] as $q) {
            mysqli_query($mysqli, $q);
        }
    }
    mysqli_query($mysqli, "DELETE FROM logs WHERE log_client_id = $client_id");
    scenarioCleanup();
}
exit($GLOBALS['mit_scenario_failed'] ? 1 : 0);
