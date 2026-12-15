<?php
/*
 * Employment on a user's account (26.12.10.4 - after 26.12.9 the pay type was only in Admin > Timesheets > People and the techs' timesheets could
 * be switched off): the field shows the person's pay type and "keeps a timesheet" from ITFlow's timesheet_people, saving writes that row (a contractor
 * loses the California rules), an invite's choice goes on the login made when it is accepted, and M075 switches ITFlow's Timesheets module back on
 * when it is off while timesheets are kept. Puts everything back.
 */
require __DIR__ . '/bootstrap.php';
if (!function_exists('mitTsEmploymentField') || !mitTsEmploymentReady()) {
    echo "  skip - not here\n";
    exit(0);
}
$user = intval(scenarioValue("SELECT user_id FROM users WHERE user_email = 'tech@test.test'"));
$row = mysqli_fetch_assoc(mysqli_query($mysqli, "SELECT * FROM timesheet_people WHERE timesheet_person_user_id = $user"));
$module = intval(scenarioValue("SELECT config_module_enable_timesheets FROM settings WHERE company_id = 1"));
$invite_key = 'invite_employment_999999';
try {
    mysqli_query($mysqli, "INSERT INTO timesheet_people SET timesheet_person_user_id = $user, timesheet_person_pay_type = 'hourly', timesheet_person_keeps = 1,
        timesheet_person_california_from = '2026-01-01' ON DUPLICATE KEY UPDATE timesheet_person_pay_type = 'hourly', timesheet_person_keeps = 1, timesheet_person_california_from = '2026-01-01'");
    timesheetPeople(true);

    $html = mitTsEmploymentField($user);
    scenarioCheck('the field shows the pay type', strpos($html, '<option value="hourly" selected') !== false, true);
    scenarioCheck('... and "Keeps a timesheet" ticked', (bool) preg_match('/data-mit-ts-keeps checked/', $html), true);
    scenarioCheck('a new user starts hourly, keeping one', strpos(mitTsEmploymentField(0), '<option value="hourly" selected') !== false, true);

    $said = mitTsEmploymentSave($user, ['mit_ts_employment_present' => '1', 'mit_pay_type' => 'salary', 'mit_ts_keeps' => '1']);
    scenarioCheck('saved salaried: ITFlow\'s row says so', scenarioValue("SELECT timesheet_person_pay_type FROM timesheet_people WHERE timesheet_person_user_id = $user"), 'salary');
    scenarioCheck('... timesheetPerson reads it', timesheetPerson($user)['pay_type'], 'salary');
    scenarioCheck('... words for the audit line', $said, 'employment Salaried');
    scenarioCheck('... California rules kept (only a contractor loses them)', scenarioValue("SELECT timesheet_person_california_from FROM timesheet_people WHERE timesheet_person_user_id = $user"), '2026-01-01');

    mitTsEmploymentSave($user, ['mit_ts_employment_present' => '1', 'mit_pay_type' => 'contractor', 'mit_ts_keeps' => '0']);
    scenarioCheck('contractor: California rules off', scenarioValue("SELECT timesheet_person_california_from FROM timesheet_people WHERE timesheet_person_user_id = $user"), null);
    scenarioCheck('... keeps no timesheet', timesheetPerson($user)['keeps'], false);
    scenarioCheck('a form without the field changes nothing', mitTsEmploymentSave($user, ['mit_pay_type' => 'hourly']), '');
    scenarioCheck('... still a contractor', timesheetPerson($user)['pay_type'], 'contractor');
    scenarioCheck('an unknown pay type saves as hourly', (mitTsEmploymentSave($user, ['mit_ts_employment_present' => '1', 'mit_pay_type' => 'boss', 'mit_ts_keeps' => '1']) !== '') && timesheetPerson($user)['pay_type'] === 'hourly', true);

    mitTsEmploymentInviteSave(999999, ['mit_ts_employment_present' => '1', 'mit_pay_type' => 'salary', 'mit_ts_keeps' => '1']);
    scenarioCheck('an invite keeps the choice', json_decode((string) mitSetting($invite_key, ''), true)['pay_type'] ?? '', 'salary');
    mitTsEmploymentInviteApply(999999, $user);
    scenarioCheck('... accepted: the login takes it', timesheetPerson($user)['pay_type'], 'salary');
    scenarioCheck('... and the kept choice is gone', scenarioValue("SELECT COUNT(*) FROM mit_settings WHERE setting_name = '$invite_key'"), '0');

    // M075: switched off while timesheets are kept -> on again
    mysqli_query($mysqli, "UPDATE settings SET config_module_enable_timesheets = 0 WHERE company_id = 1");
    $has_rows = intval(scenarioValue("SELECT (SELECT COUNT(*) FROM timesheets) + (SELECT COUNT(*) FROM timesheet_entries)"));
    $made = 0;
    if (!$has_rows) {
        mysqli_query($mysqli, "INSERT INTO timesheets SET timesheet_user_id = $user, timesheet_period_start = '2099-01-01', timesheet_period_end = '2099-01-15', timesheet_status = 'open'");
        $made = mysqli_insert_id($mysqli);
    }
    define('ITFLOW_MIT_DB_UPDATES', true);
    if (!function_exists('mitColumnExists')) {
        function mitColumnExists($mysqli, $table, $column) {
            return mysqli_num_rows(mysqli_query($mysqli, "SHOW COLUMNS FROM `$table` LIKE '$column'")) > 0;
        }
    }
    include dirname(__DIR__, 2) . '/admin/database_updates/mountaineerit/M075.php';
    scenarioCheck('M075: Timesheets switched back on', scenarioValue("SELECT config_module_enable_timesheets FROM settings WHERE company_id = 1"), '1');
    include dirname(__DIR__, 2) . '/admin/database_updates/mountaineerit/M075.php';
    scenarioCheck('... safe to run twice', scenarioValue("SELECT config_module_enable_timesheets FROM settings WHERE company_id = 1"), '1');
    if ($made) {
        mysqli_query($mysqli, "DELETE FROM timesheets WHERE timesheet_id = $made");
    }
} finally {
    mysqli_query($mysqli, "DELETE FROM timesheet_people WHERE timesheet_person_user_id = $user");
    if ($row) {
        $set = [];
        foreach ($row as $k => $v) {
            $set[] = "`$k` = " . ($v === null ? 'NULL' : "'" . mysqli_real_escape_string($mysqli, $v) . "'");
        }
        mysqli_query($mysqli, "INSERT INTO timesheet_people SET " . implode(', ', $set));
    }
    mysqli_query($mysqli, "UPDATE settings SET config_module_enable_timesheets = $module WHERE company_id = 1");
    mysqli_query($mysqli, "DELETE FROM mit_settings WHERE setting_name = '$invite_key'");
    mysqli_query($mysqli, "DELETE FROM logs WHERE log_description LIKE 'Database update M075%'");
}
scenarioCleanup();
