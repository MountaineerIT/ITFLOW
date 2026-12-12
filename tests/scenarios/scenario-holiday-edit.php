<?php
/*
 * Changing a closure day on Admin > SLAs (26.12.9.1 - ITFlow has add / remove only; the user kept our edit): mitHolidaySave changes the date / name,
 * refuses a date that is already a closure day, renames the hours filled in for it on open timesheets, moves them when the day moves, and leaves a
 * submitted timesheet's hours alone. Removes everything it made.
 */
require __DIR__ . '/bootstrap.php';
if (!function_exists('mitHolidaySave') || !function_exists('timesheetCodes')) {
    echo "  skip - not here\n";
    exit(0);
}
$code = intval(scenarioValue("SELECT charge_code_id FROM charge_codes WHERE charge_code_closure_fill = 1 AND charge_code_archived_at IS NULL LIMIT 1"));
$user = intval(scenarioValue("SELECT user_id FROM users WHERE user_email = 'tech@test.test'")) ?: 1;
// Far ahead, on days no timesheet is kept for yet: 2099
$d1 = '2099-03-10'; $d2 = '2099-03-11'; $d3 = '2099-03-12';
$name = 'ZZ closure ' . date('His') . rand(10, 99);
$entry = function ($date, $note) use ($code, $user) {
    global $mysqli;
    mysqli_query($mysqli, "INSERT INTO timesheet_entries SET timesheet_entry_user_id = $user, timesheet_entry_date = '$date', timesheet_entry_charge_code_id = $code,
        timesheet_entry_source = 'manual', timesheet_entry_minutes = 480, timesheet_entry_note = '" . escapeSql($note) . "'");
    return mysqli_insert_id($mysqli);
};
$ids = [];
try {
    mysqli_query($mysqli, "INSERT INTO business_holidays SET holiday_date = '$d1', holiday_name = '" . escapeSql($name) . "'");
    $id = mysqli_insert_id($mysqli);
    mysqli_query($mysqli, "INSERT INTO business_holidays SET holiday_date = '$d3', holiday_name = '" . escapeSql("$name other") . "'");
    $other = mysqli_insert_id($mysqli);
    $filled = $code ? $entry($d1, $name) : 0;

    [$ok, $msg] = mitHolidaySave($id, $d1, "$name renamed");
    scenarioCheck('renamed: saved', $ok, true);
    scenarioCheck('... the closure day has the new name', scenarioValue("SELECT holiday_name FROM business_holidays WHERE holiday_id = $id"), "$name renamed");
    if ($code) {
        scenarioCheck("... the hours filled in for it on an open timesheet take the new name", scenarioValue("SELECT timesheet_entry_note FROM timesheet_entries WHERE timesheet_entry_id = $filled"), "$name renamed");
    }

    [$ok] = mitHolidaySave($id, $d3, "$name renamed");
    scenarioCheck('moved onto another closure day: refused', $ok, false);
    scenarioCheck('... nothing changed', scenarioValue("SELECT holiday_date FROM business_holidays WHERE holiday_id = $id"), $d1);

    [$ok] = mitHolidaySave($id, '2099-02-30', "$name renamed");
    scenarioCheck('an impossible date: refused', $ok, false);
    [$ok] = mitHolidaySave($id, $d1, '  ');
    scenarioCheck('no name: refused', $ok, false);

    [$ok] = mitHolidaySave($id, $d2, "$name renamed");
    scenarioCheck('moved: saved', [$ok, scenarioValue("SELECT holiday_date FROM business_holidays WHERE holiday_id = $id")], [true, $d2]);
    scenarioCheck('... getBusinessHolidays knows the new day, not the old one', [isset(getBusinessHolidays(true)[$d2]), isset(getBusinessHolidays()[$d1])], [true, false]);
    if ($code) {
        scenarioCheck('... the hours filled in for the old day come off it', intval(scenarioValue("SELECT COUNT(*) FROM timesheet_entries WHERE timesheet_entry_id = $filled")), 0);

        // A submitted timesheet over the day keeps its hours
        $kept = $entry($d2, "$name renamed");
        mysqli_query($mysqli, "INSERT INTO timesheets SET timesheet_user_id = $user, timesheet_period_start = '2099-03-01', timesheet_period_end = '2099-03-15', timesheet_status = 'submitted'");
        $sheet = mysqli_insert_id($mysqli);
        if (function_exists('timesheetForget')) {
            timesheetForget();
        }
        mitHolidaySave($id, $d2, "$name third");
        scenarioCheck('renamed while the timesheet is submitted: its hours keep the old name', scenarioValue("SELECT timesheet_entry_note FROM timesheet_entries WHERE timesheet_entry_id = $kept"), "$name renamed");
        mysqli_query($mysqli, "DELETE FROM timesheets WHERE timesheet_id = " . intval($sheet));
    }
} finally {
    mysqli_query($mysqli, "DELETE FROM business_holidays WHERE holiday_name LIKE '" . escapeSql($name) . "%'");
    mysqli_query($mysqli, "DELETE FROM timesheet_entries WHERE timesheet_entry_note LIKE '" . escapeSql($name) . "%'");
    mysqli_query($mysqli, "DELETE FROM logs WHERE log_description LIKE '%" . escapeSql($name) . "%'");
    getBusinessHolidays(true);
    scenarioCleanup();
}
exit($GLOBALS['mit_scenario_failed'] ? 1 : 0);
