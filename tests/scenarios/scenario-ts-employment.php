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
    scenarioCheck('... words for the audit line', $said, 'employment Salaried, California rules off');
    scenarioCheck('... California rules off - changed to salaried (our rule; switched on again in Timesheets > People)', scenarioValue("SELECT timesheet_person_california_from FROM timesheet_people WHERE timesheet_person_user_id = $user"), null);
    // Switched on by hand for a salaried person: a later save that keeps them salaried leaves it
    mysqli_query($mysqli, "UPDATE timesheet_people SET timesheet_person_california_from = '2026-01-01' WHERE timesheet_person_user_id = $user");
    timesheetPeople(true);
    mitTsEmploymentSave($user, ['mit_ts_employment_present' => '1', 'mit_pay_type' => 'salary', 'mit_ts_keeps' => '1']);
    scenarioCheck('... switched on by hand, still salaried: kept', scenarioValue("SELECT timesheet_person_california_from FROM timesheet_people WHERE timesheet_person_user_id = $user"), '2026-01-01');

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

    // A new hourly person goes on the California rules, as in our build (from the start of their pay period)
    mysqli_query($mysqli, "DELETE FROM timesheet_people WHERE timesheet_person_user_id = $user");
    timesheetPeople(true);
    $said = mitTsEmploymentSave($user, ['mit_ts_employment_present' => '1', 'mit_pay_type' => 'hourly', 'mit_ts_keeps' => '1']);
    scenarioCheck('hourly with no details yet: California rules on', timesheetPerson($user)['california_from'], mitTsCaDefaultFrom());
    scenarioCheck('... from the start of the pay period, not today', mitTsCaDefaultFrom(), timesheetPeriodFor()['start']);
    scenarioCheck('... said in the audit line', strpos($said, 'California rules from') !== false, true);
    mitTsEmploymentSave($user, ['mit_ts_employment_present' => '1', 'mit_pay_type' => 'salary', 'mit_ts_keeps' => '1']);
    scenarioCheck('hourly to salaried: the rules come off (our rule - switched on again in Timesheets > People)', timesheetPerson($user)['california_from'], '');
    mitTsEmploymentSave($user, ['mit_ts_employment_present' => '1', 'mit_pay_type' => 'contractor', 'mit_ts_keeps' => '1']);
    mitTsEmploymentSave($user, ['mit_ts_employment_present' => '1', 'mit_pay_type' => 'hourly', 'mit_ts_keeps' => '1']);
    scenarioCheck('contractor, then hourly again: the rules come back on', timesheetPerson($user)['california_from'], mitTsCaDefaultFrom());

    // M076: California rules as our build had them
    if (!defined('ITFLOW_MIT_DB_UPDATES')) {
        define('ITFLOW_MIT_DB_UPDATES', true);
    }
    if (!function_exists('mitColumnExists')) {
        function mitColumnExists($mysqli, $table, $column) {
            return mysqli_num_rows(mysqli_query($mysqli, "SHOW COLUMNS FROM `$table` LIKE '$column'")) > 0;
        }
    }
    // Our California start as production has it (M018 set it to the day it ran - a new install's today), well before the "late" date below
    $ca_start_was = mitSetting('ts_ca_start');
    mitSetSetting('ts_ca_start', '2026-01-01');
    $ca_start = '2026-01-01';
    $made_users = [];
    $mk = function ($label, $mit_row, $itflow_row) use ($mysqli, &$made_users) {
        $email = 'ztsemp-' . $label . '-' . mt_rand(1000, 9999) . '@example.test';
        mysqli_query($mysqli, "INSERT INTO users SET user_name = 'ZZ ts emp $label', user_email = '$email', user_password = 'x', user_auth_method = 'local', user_type = 1, user_status = 1, user_role_id = 1");
        $id = mysqli_insert_id($mysqli);
        $made_users[] = $id;
        if ($mit_row !== null) {
            mysqli_query($mysqli, "INSERT INTO mit_timesheet_people SET user_id = $id, $mit_row");
        }
        if ($itflow_row !== null) {
            mysqli_query($mysqli, "INSERT INTO timesheet_people SET timesheet_person_user_id = $id, $itflow_row");
        }
        return $id;
    };
    $no_row = $mk('norow', null, null);                                                       // hourly by default in our build: on
    $late = $mk('late', "pay_type = 'hourly'", "timesheet_person_pay_type = 'hourly', timesheet_person_california_from = '2026-12-15'"); // switched on in ITFlow's window "today"
    $set_on = $mk('seton', "pay_type = 'salary', ca_rules = 1", "timesheet_person_pay_type = 'salary'"); // salaried, set On: on
    $off = $mk('off', "pay_type = 'hourly', ca_rules = 0", "timesheet_person_pay_type = 'hourly'");     // set off: stays off
    $salary = $mk('salary', "pay_type = 'salary'", "timesheet_person_pay_type = 'salary'");          // salaried, not set: stays off
    $contractor = $mk('contractor', null, "timesheet_person_pay_type = 'contractor'");                // a contractor now: stays off
    $earlier = $mk('earlier', null, "timesheet_person_pay_type = 'hourly', timesheet_person_california_from = '1999-06-01'"); // earlier already: kept
    // M076 works on every person of the install, not only the ones made here: everyone else is put back as they were after it (it left the
    // test install's admin and others on California rules from 2026-01-01)
    $others_were = [];
    $result = mysqli_query($mysqli, "SELECT timesheet_person_user_id, timesheet_person_california_from FROM timesheet_people");
    while ($r = mysqli_fetch_row($result)) {
        $others_were[intval($r[0])] = $r[1];
    }
    include dirname(__DIR__, 2) . '/admin/database_updates/mountaineerit/M076.php';
    $ca = function ($id) {
        return scenarioValue("SELECT timesheet_person_california_from FROM timesheet_people WHERE timesheet_person_user_id = $id");
    };
    scenarioCheck('M076: an hourly person with no row gets the rules from the old start', $ca($no_row), $ca_start);
    scenarioCheck('... and a row (hourly, keeps a timesheet)', scenarioValue("SELECT CONCAT(timesheet_person_pay_type, timesheet_person_keeps) FROM timesheet_people WHERE timesheet_person_user_id = $no_row"), 'hourly1');
    scenarioCheck('... one switched on "today" in ITFlow\'s window goes back to the old start', $ca($late), $ca_start);
    scenarioCheck('... salaried but set On: on', $ca($set_on), $ca_start);
    scenarioCheck('... set off: left off', $ca($off), null);
    scenarioCheck('... salaried, not set: left off', $ca($salary), null);
    scenarioCheck('... a contractor: left off', $ca($contractor), null);
    scenarioCheck('... an earlier date: kept', $ca($earlier), '1999-06-01');
    include dirname(__DIR__, 2) . '/admin/database_updates/mountaineerit/M076.php';
    scenarioCheck('... safe to run twice', $ca($late), $ca_start);
    timesheetPeople(true);
    scenarioCheck('... the timesheet sees the rules on a day before the late date', timesheetCaOn($late, '2026-12-14'), true);

    // M075: switched off while timesheets are kept -> on again
    mysqli_query($mysqli, "UPDATE settings SET config_module_enable_timesheets = 0 WHERE company_id = 1");
    $has_rows = intval(scenarioValue("SELECT (SELECT COUNT(*) FROM timesheets) + (SELECT COUNT(*) FROM timesheet_entries)"));
    $made = 0;
    if (!$has_rows) {
        mysqli_query($mysqli, "INSERT INTO timesheets SET timesheet_user_id = $user, timesheet_period_start = '2099-01-01', timesheet_period_end = '2099-01-15', timesheet_status = 'open'");
        $made = mysqli_insert_id($mysqli);
    }
    include dirname(__DIR__, 2) . '/admin/database_updates/mountaineerit/M075.php';
    scenarioCheck('M075: Timesheets switched back on', scenarioValue("SELECT config_module_enable_timesheets FROM settings WHERE company_id = 1"), '1');
    include dirname(__DIR__, 2) . '/admin/database_updates/mountaineerit/M075.php';
    scenarioCheck('... safe to run twice', scenarioValue("SELECT config_module_enable_timesheets FROM settings WHERE company_id = 1"), '1');
    if ($made) {
        mysqli_query($mysqli, "DELETE FROM timesheets WHERE timesheet_id = $made");
    }
} finally {
    if (isset($others_were)) {
        $result = mysqli_query($mysqli, "SELECT timesheet_person_user_id FROM timesheet_people");
        while ($r = mysqli_fetch_row($result)) {
            $id = intval($r[0]);
            if (in_array($id, $made_users ?? [], true)) {
                continue;
            }
            if (!array_key_exists($id, $others_were)) {
                mysqli_query($mysqli, "DELETE FROM timesheet_people WHERE timesheet_person_user_id = $id");
            } else {
                mysqli_query($mysqli, "UPDATE timesheet_people SET timesheet_person_california_from = " . ($others_were[$id] === null ? 'NULL' : "'" . escapeSql($others_were[$id]) . "'") . " WHERE timesheet_person_user_id = $id");
            }
        }
    }
    if (isset($ca_start_was)) {
        $ca_start_was === null ? mitDeleteSetting('ts_ca_start') : mitSetSetting('ts_ca_start', $ca_start_was);
    }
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
    mysqli_query($mysqli, "DELETE FROM logs WHERE log_description LIKE 'Database update M075%' OR log_description LIKE 'Database update M076%'");
    foreach ($made_users ?? [] as $id) {
        mysqli_query($mysqli, "DELETE FROM timesheet_people WHERE timesheet_person_user_id = $id");
        mysqli_query($mysqli, "DELETE FROM mit_timesheet_people WHERE user_id = $id");
        mysqli_query($mysqli, "DELETE FROM user_settings WHERE user_id = $id");
        mysqli_query($mysqli, "DELETE FROM users WHERE user_id = $id");
    }
}
scenarioCleanup();
