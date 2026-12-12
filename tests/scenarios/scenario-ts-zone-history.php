<?php
/*
 * A person's time zone history on ITFlow's timesheets (functions/mit_ts_zones.php, 26.12.9): ITFlow dates ticket time with the zone a person
 * has now; ours, hooked into its timesheetLocalDate and timesheetReplyRows, with the zone in force when the work was done. Someone moved from
 * the company's zone to Tokyo on Nov 20: work on the evening of Nov 19 (company time) stays on Nov 19, work on the evening of Nov 21 is the
 * Tokyo day (Nov 22). Changing the zone in Preferences (ITFlow's timezoneSave) records the change, counting from after their last submitted
 * timesheet, so its days stay as they were handed in.
 */
require __DIR__ . '/bootstrap.php';
if (!function_exists('mitTsZoneChangesReady') || !mitTsZoneChangesReady() || !function_exists('timesheetLocalDate') || !timezoneUsersReady()) {
    echo "  skip - timesheets / time zones not here\n";
    exit(0);
}
if (date_default_timezone_get() === 'Asia/Tokyo') {
    echo "  skip - the company is in Tokyo\n";
    exit(0);
}
mysqli_query($mysqli, "INSERT INTO users SET user_name = 'ZZ Zone Traveller', user_email = 'zz-zone@example.invalid', user_password = 'x', user_type = 1, user_status = 1, user_role_id = 2");
$U = mysqli_insert_id($mysqli);
try {
    // In Tokyo now (ITFlow's setting); the record says since Nov 20, noon company time
    mysqli_query($mysqli, "INSERT INTO user_settings SET user_id = $U, user_config_timezone = 'Asia/Tokyo' ON DUPLICATE KEY UPDATE user_config_timezone = 'Asia/Tokyo'");
    mysqli_query($mysqli, "INSERT INTO mit_ts_zone_changes SET user_id = $U, time_zone = NULL, effective_at = '1970-01-01 00:00:00', changed_by = 0, changed_by_name = 'Scenario'");
    mysqli_query($mysqli, "INSERT INTO mit_ts_zone_changes SET user_id = $U, time_zone = 'Asia/Tokyo', effective_at = '2026-11-20 12:00:00', changed_by = 0, changed_by_name = 'Scenario'");
    mitTsZoneChanges($U, true);
    timesheetForget();

    scenarioCheck('before the move: the evening of Nov 19 stays on Nov 19', timesheetLocalDate($U, '2026-11-19 20:00:00'), '2026-11-19');
    scenarioCheck('after the move: the evening of Nov 21 is the Tokyo day', timesheetLocalDate($U, '2026-11-21 20:00:00'),
        (new DateTime('2026-11-21 20:00:00'))->setTimezone(new DateTimeZone('Asia/Tokyo'))->format('Y-m-d'));
    scenarioCheck("the zone a note's times are read in is the one in force then", [mitTsZoneOf($U, '2026-11-19 20:00:00'), mitTsZoneOf($U, '2026-11-21 20:00:00')], ['', 'Asia/Tokyo']);

    // Changing it in Preferences: recorded, counting from the day after their submitted timesheet
    $end = date('Y-m-d', strtotime('+3 days'));
    mysqli_query($mysqli, "INSERT INTO timesheets SET timesheet_user_id = $U, timesheet_period_start = '" . date('Y-m-d', strtotime('-10 days')) . "', timesheet_period_end = '$end',
        timesheet_status = 'submitted'");
    $before = intval(scenarioValue("SELECT COUNT(*) FROM mit_ts_zone_changes WHERE user_id = $U"));
    timezoneSave($U, ['timezone' => 'Europe/Paris']);
    scenarioCheck("ITFlow's timezoneSave records the change", intval(scenarioValue("SELECT COUNT(*) FROM mit_ts_zone_changes WHERE user_id = $U")), $before + 1);
    $effective = (string) scenarioValue("SELECT effective_at FROM mit_ts_zone_changes WHERE user_id = $U ORDER BY change_id DESC LIMIT 1");
    $want = (new DateTime(date('Y-m-d', strtotime("$end +1 day")) . ' 00:00:00', new DateTimeZone('Asia/Tokyo')))->setTimezone(new DateTimeZone(date_default_timezone_get()))->format('Y-m-d H:i:s');
    scenarioCheck('... counting from after the submitted timesheet (midnight in the old zone)', $effective, $want);
    scenarioCheck('... and ITFlow keeps the new zone too', (string) scenarioValue("SELECT user_config_timezone FROM user_settings WHERE user_id = $U"), 'Europe/Paris');
    timezoneSave($U, ['timezone' => 'Europe/Paris']);
    scenarioCheck('saving the same zone again records nothing', intval(scenarioValue("SELECT COUNT(*) FROM mit_ts_zone_changes WHERE user_id = $U")), $before + 1);

    // Speed (26.12.9.1): a timesheet asks this for every ticket note - it took 7-14 s a page with production-sized data before the zone
    // list and the worked-out changes were kept for the request. With 60 changes on record, 20,000 lookups took about 3 s then, under 0.1 s now.
    for ($i = 0; $i < 60; $i++) {
        mysqli_query($mysqli, "INSERT INTO mit_ts_zone_changes SET user_id = $U, time_zone = '" . ($i % 2 ? 'Asia/Tokyo' : 'Europe/Paris') . "',
            effective_at = '" . date('Y-m-d H:i:s', strtotime('2020-01-01') + $i * 86400) . "', changed_by = 0, changed_at = NOW()");
    }
    mitTsZoneChanges($U, true);
    $t = microtime(true);
    for ($i = 0; $i < 20000; $i++) {
        mitTsZoneLocalDate($U, date('Y-m-d H:i:s', strtotime('2026-01-01') + $i * 1800));
    }
    scenarioCheck('20,000 zone lookups (60 changes on record) take under half a second', microtime(true) - $t < 0.5, true);
} finally {
    mysqli_query($mysqli, "DELETE FROM mit_ts_zone_changes WHERE user_id = $U");
    mysqli_query($mysqli, "DELETE FROM timesheets WHERE timesheet_user_id = $U");
    mysqli_query($mysqli, "DELETE FROM user_settings WHERE user_id = $U");
    mysqli_query($mysqli, "DELETE FROM logs WHERE log_entity_id = $U AND log_type = 'Timesheet'");
    mysqli_query($mysqli, "DELETE FROM users WHERE user_id = $U");
    scenarioCleanup();
}
exit($GLOBALS['mit_scenario_failed'] ? 1 : 0);
