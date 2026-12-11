<?php
/*
 * A ticket note's times fixed from the timesheet day panel (26.12.9.1 - ours, kept on ITFlow's timesheets: functions/mit_ts_entries.php
 * mitTsEntrySet). Changes start / end / time worked on the person's clock; refuses a day still to come, another day, a bad time, and a day
 * on a submitted timesheet (then nothing changes). Removes what it made.
 */
require __DIR__ . '/bootstrap.php';
if (!function_exists('mitTsEntrySet') || !moduleOn('timesheets') || !timesheetSettings()['ticket_time']) {
    echo "  skip - not here\n";
    exit(0);
}
$user = intval($session_user_id);
$zone = function_exists('mitTsZoneOf') ? mitTsZoneOf($user, date('Y-m-d H:i:s')) : timezoneOwn($user);
$day = date('Y-m-d', strtotime(timesheetToday($user) . ' -1 day'));
$company = function ($local) use ($zone) {
    return $zone !== '' ? timezoneConvert($local, $zone, timezoneCompany()) : $local;
};
$sheet = 0;
$restore = null;
try {
    [$client_id, $contact_id] = scenarioMakeClient('ZZ entry times ' . date('His'));
    $ticket = scenarioMakeTicket($client_id, $contact_id);
    mysqli_query($mysqli, "INSERT INTO ticket_replies SET ticket_reply = 'ZZ timed', ticket_reply_type = 'Internal', ticket_reply_by = $user, ticket_reply_ticket_id = $ticket,
        ticket_reply_time_worked = '00:45:00', ticket_reply_work_start = '" . $company("$day 09:00:00") . "', ticket_reply_work_end = '" . $company("$day 09:45:00") . "'");
    $reply = mysqli_insert_id($mysqli);
    $stored = function () use ($reply) {
        return mysqli_fetch_row(mysqli_query($GLOBALS['mysqli'], "SELECT ticket_reply_work_start, ticket_reply_work_end, ticket_reply_time_worked FROM ticket_replies WHERE ticket_reply_id = $reply"));
    };
    $lock = timesheetLockedDates($user, $day, $day, ['submitted', 'approved']);
    if ($lock) {
        echo "  skip - $day is on a handed-in timesheet already\n";
        exit(0);
    }

    scenarioCheck('times changed: no problem', mitTsEntrySet($reply, $user, $day, '10:00', '11:30'), '');
    scenarioCheck('... start, end and time worked stored (company clock)', $stored(), [$company("$day 10:00:00"), $company("$day 11:30:00"), '01:30:00']);
    $entry = null;
    foreach (timesheetViewDays($user, timesheetPeriodFor($day), [$day])[$day]['entries'] as $e) {
        $entry = ($e['reply_id'] ?? 0) === $reply ? $e : $entry;
    }
    scenarioCheck('... the day panel lists it with the new times, changeable here', [$entry['start'] ?? null, $entry['end'] ?? null, $entry['editable'] ?? null], ['10:00', '11:30', true]);

    scenarioCheck('another day: refused', mitTsEntrySet($reply, $user, date('Y-m-d', strtotime("$day -1 day")), '10:00', '11:00') !== '', true);
    scenarioCheck('a day still to come: refused', mitTsEntrySet($reply, $user, date('Y-m-d', strtotime(timesheetToday($user) . ' +1 day')), '10:00', '11:00') !== '', true);
    scenarioCheck('a bad time: refused', mitTsEntrySet($reply, $user, $day, '25:00', '11:00') !== '', true);
    scenarioCheck('start = end: refused', mitTsEntrySet($reply, $user, $day, '10:00', '10:00') !== '', true);

    $period = timesheetPeriodFor($day);
    $existing = mysqli_fetch_row(mysqli_query($mysqli, "SELECT timesheet_id, timesheet_status FROM timesheets WHERE timesheet_user_id = $user AND timesheet_period_start = '{$period['start']}'"));
    if ($existing) {
        $restore = $existing;
        mysqli_query($mysqli, "UPDATE timesheets SET timesheet_status = 'submitted' WHERE timesheet_id = " . intval($existing[0]));
    } else {
        mysqli_query($mysqli, "INSERT INTO timesheets SET timesheet_user_id = $user, timesheet_period_start = '{$period['start']}', timesheet_period_end = '{$period['end']}', timesheet_status = 'submitted'");
        $sheet = mysqli_insert_id($mysqli);
    }
    timesheetForget();
    $before = $stored();
    scenarioCheck('day on a submitted timesheet: refused', mitTsEntrySet($reply, $user, $day, '12:00', '12:30') !== '', true);
    scenarioCheck('... nothing changed', $stored(), $before);
} finally {
    if ($sheet) {
        mysqli_query($mysqli, "DELETE FROM timesheets WHERE timesheet_id = $sheet");
    }
    if ($restore) {
        mysqli_query($mysqli, "UPDATE timesheets SET timesheet_status = '" . escapeSql($restore[1]) . "' WHERE timesheet_id = " . intval($restore[0]));
    }
    mysqli_query($mysqli, "DELETE FROM logs WHERE log_description LIKE '%from the timesheet%' AND log_created_at > NOW() - INTERVAL 10 MINUTE");
    scenarioCleanup();
}
exit($GLOBALS['mit_scenario_failed'] ? 1 : 0);
