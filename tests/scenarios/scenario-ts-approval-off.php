<?php
/*
 * Timesheet approval switched off (ITFlow's Admin > Settings > Timesheets, config_timesheet_approval): our hourly job (cron/mit_timesheets.php,
 * mitReimbRecordEnded) pays a settled period's mileage with payroll once; then an own-vehicle trip logged afterwards in ITFlow's Trips on a
 * day of that settled period - is it locked, or paid by a later run? (Leave earned without approval is ITFlow's own since 26.12.9.)
 * Puts the approval setting back as it was.
 */
require __DIR__ . '/bootstrap.php';
$was = intval(scenarioValue("SELECT config_timesheet_approval FROM settings WHERE company_id = 1"));
mysqli_query($mysqli, "UPDATE settings SET config_timesheet_approval = 0 WHERE company_id = 1");
timesheetSettings(true);
// Put back on every way out - also the skips below: exit() inside try does not run finally
$restore = function () use ($mysqli, $was) {
    mysqli_query($mysqli, "UPDATE settings SET config_timesheet_approval = $was WHERE company_id = 1");
};
register_shutdown_function($restore);
try {
    if (timesheetSettings()['approval'] || !mitReimbViaPayroll() || !moduleOn('timesheets')) {
        echo "  skip - approval could not be switched off here, timesheets are off, or pay back is not payroll\n";
        exit(0);
    }
    // Every skip before the test user is made (exit() inside try skips finally - the user was left behind)
    // The newest settled period - early in a period that is the one before last (mitReimbRecordEnded looks 4 back); it skipped there before
    $last = timesheetPeriodShift(timesheetPeriodFor(), -1);
    $wait = timesheetSettings()['lock_days'] ?: 7;
    for ($i = 0; $i < 2 && date('Y-m-d') <= date('Y-m-d', strtotime($last['end'] . " +$wait days")); $i++) {
        $last = timesheetPeriodShift($last, -1);
    }
    if (date('Y-m-d') <= date('Y-m-d', strtotime($last['end'] . " +$wait days"))) {
        echo "  skip - the last period has not settled yet\n";
        exit(0);
    }
    // mitReimbRecordEnded pays everyone's settled periods: everyone else's are marked done first (and the marks taken off again), so the
    // install's own people are neither paid nor marked "paid through payroll" by this test
    $held_keys = [];
    $p = timesheetPeriodShift(timesheetPeriodFor(), -1);
    for ($i = 0; $i < 4; $i++, $p = timesheetPeriodShift($p, -1)) {
        foreach (array_keys(timesheetUsers(timesheetUsersWithActivity($p['start'], $p['end']))) as $other) { // as mitReimbRecordEnded picks them
            $key = 'ts_payroll_closed_' . intval($other) . '_' . $p['start'];
            if (mitSetting($key, '') === '') {
                mitSetSetting($key, 'scenario');
                $held_keys[] = $key;
            }
        }
    }
    mysqli_query($mysqli, "INSERT INTO users SET user_name = 'ZZ No Approval', user_email = 'zz-noappr@example.invalid', user_password = 'x', user_type = 1, user_status = 1, user_role_id = 2");
    $U = mysqli_insert_id($mysqli);
    mysqli_query($mysqli, "INSERT INTO timesheet_people SET timesheet_person_user_id = $U, timesheet_person_schedule = '0,0,0,0,0,0,0', timesheet_person_pay_type = 'hourly',
        timesheet_person_hire_date = '2026-01-01', timesheet_person_keeps = 1");
    $client = scenarioClient();
    $trip = function ($date, $miles) use ($mysqli, $U, $client) {
        mysqli_query($mysqli, "INSERT INTO trips SET trip_date = '$date', trip_purpose = 'ZZ', trip_source = 'A', trip_destination = 'B', trip_miles = $miles, round_trip = 0,
            trip_user_id = $U, trip_client_id = $client, trip_own_vehicle = 1");
        return mysqli_insert_id($mysqli);
    };
    $t1 = $trip($last['start'], 20);
    $log = mitReimbRecordEnded();
    $paid = intval(mysqli_fetch_row(mysqli_query($mysqli, "SELECT COUNT(*) FROM trips t JOIN expenses e ON e.expense_id = t.trip_expense_id WHERE t.trip_id = $t1 AND e.expense_reimbursement_id > 0"))[0]);
    scenarioCheck('settled period: its trip paid with payroll by the hourly job', $paid, 1);
    $reference = (string) scenarioValue("SELECT reimbursement_reference FROM reimbursements WHERE reimbursement_user_id = $U LIMIT 1");
    scenarioCheck('... with the payroll reference of no timesheet (sheet 0)', strpos($reference, 'Payroll - timesheet 0 ') === 0, true);
    mitReimbRecordEnded();
    scenarioCheck('... once - a second run pays nothing more', intval(scenarioValue("SELECT COUNT(*) FROM reimbursements WHERE reimbursement_user_id = $U")), 1);

    // A trip logged afterwards in ITFlow's Trips on a day of that settled (closed) period
    $locked = mitReimbTripWhyLocked(0, ['date' => $last['start'], 'driver' => $U, 'own_vehicle' => 1]);
    $t2 = $trip(date('Y-m-d', strtotime($last['start'] . ' +1 day')), 30);
    mitReimbRecordEnded();
    $paid2 = intval(mysqli_fetch_row(mysqli_query($mysqli, "SELECT COUNT(*) FROM trips t JOIN expenses e ON e.expense_id = t.trip_expense_id WHERE t.trip_id = $t2 AND e.expense_reimbursement_id > 0"))[0]);
    $later = mitReimbTotals([$U], timesheetPeriodFor()['start'], timesheetPeriodFor()['end'])[$U]['total'];
    echo "  info: ITFlow Trips lock on that day: " . json_encode($locked) . "; paid by a later run: $paid2; in the current period's payroll: $later\n";
    scenarioCheck('a late trip in a settled period is either refused in Trips or paid later', $locked !== '' || $paid2 === 1 || $later > 0, true);
} finally {
    if (!empty($U)) {
        $GLOBALS['mit_reimb_undoing'] = true;
        mysqli_query($mysqli, "DELETE FROM expenses WHERE expense_id IN (SELECT reimbursement_expense_id FROM reimbursements WHERE reimbursement_user_id = $U)");
        mysqli_query($mysqli, "DELETE FROM mit_settings WHERE setting_name IN (SELECT CONCAT('ts_payroll_made_', reimbursement_id) FROM reimbursements WHERE reimbursement_user_id = $U)");
        mysqli_query($mysqli, "DELETE FROM reimbursements WHERE reimbursement_user_id = $U");
        mysqli_query($mysqli, "DELETE FROM expenses WHERE expense_paid_by = $U");
        mysqli_query($mysqli, "DELETE FROM trips WHERE trip_user_id = $U");
        foreach (['timesheet_entries' => 'timesheet_entry_user_id', 'timesheets' => 'timesheet_user_id', 'leave_ledger' => 'leave_ledger_user_id', 'timesheet_people' => 'timesheet_person_user_id'] as $table => $column) {
            mysqli_query($mysqli, "DELETE FROM $table WHERE $column = $U");
        }
        mysqli_query($mysqli, "DELETE FROM mit_settings WHERE setting_name LIKE 'ts_payroll_closed_{$U}_%'");
        mysqli_query($mysqli, "DELETE FROM users WHERE user_id = $U");
    }
    foreach ($held_keys ?? [] as $key) {
        mitDeleteSetting($key);
    }
    $restore();
}
exit($GLOBALS['mit_scenario_failed'] ? 1 : 0);
