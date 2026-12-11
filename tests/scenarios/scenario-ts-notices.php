<?php
/*
 * Timesheet notice switches on ITFlow's timesheets (26.12.9.1 - the user wanted them kept): "Timesheet notices" on Admin > Settings > Timesheets
 * (mit_settings notify_timesheet_app / notify_timesheet_email - no row = on) switch the bell notice and the email of ITFlow's timesheetNotify,
 * which sends every timesheet notice (sent back, approved, waiting for approval, changed by someone else, reminders). Puts the switches back.
 */
require __DIR__ . '/bootstrap.php';
if (!function_exists('timesheetNotify') || !function_exists('mitNotifyOn')) {
    echo "  skip - ITFlow's timesheets not here\n";
    exit(0);
}
$saved = [mitSetting('notify_timesheet_app', null), mitSetting('notify_timesheet_email', null)];
$user = intval(scenarioValue("SELECT user_id FROM users WHERE user_email = 'tech@test.test'")) ?: 1;
$text = 'ZZ timesheet notice ' . date('His') . rand(10, 99);
$bells = function ($suffix) use ($text, $user) {
    return intval(scenarioValue("SELECT COUNT(*) FROM notifications WHERE notification_user_id = $user AND notification = '" . escapeSql("$text $suffix") . "'"));
};
$mails = function ($suffix) use ($text) {
    return intval(scenarioValue("SELECT COUNT(*) FROM email_queue WHERE email_subject = '" . escapeSql("$text $suffix") . "'"));
};
try {
    mitDeleteSetting('notify_timesheet_app');
    mitDeleteSetting('notify_timesheet_email');
    timesheetNotify($user, "$text on", '/agent/timesheet.php', 0, true);
    scenarioCheck('both switches on (no setting): the bell notice is sent', $bells('on'), 1);
    scenarioCheck('... and the email', $mails('on'), 1);

    mitSetSetting('notify_timesheet_app', '0');
    timesheetNotify($user, "$text no bell", '/agent/timesheet.php', 0, true);
    scenarioCheck('bell switched off: no bell notice', $bells('no bell'), 0);
    scenarioCheck('... the email still goes', $mails('no bell'), 1);

    mitSetSetting('notify_timesheet_app', '1');
    mitSetSetting('notify_timesheet_email', '0');
    timesheetNotify($user, "$text no email", '/agent/timesheet.php', 0, true);
    scenarioCheck('email switched off: the bell notice goes', $bells('no email'), 1);
    scenarioCheck('... no email', $mails('no email'), 0);

    // Saved from ITFlow's settings form as the other notice switches are
    $lines = mitNotificationsSave(['mit_notify_present' => 'timesheets', 'mit_notify' => ['timesheet_app' => '1', 'timesheet_email' => '1']]);
    scenarioCheck("saved with ITFlow's Settings > Timesheets form (mitNotificationsSave)", [mitNotifyOn('timesheet_app'), mitNotifyOn('timesheet_email')], [true, true]);
    scenarioCheck('... and the change is named for its save message', count($lines) > 0, true);
} finally {
    mysqli_query($mysqli, "DELETE FROM notifications WHERE notification LIKE '" . escapeSql($text) . "%'");
    mysqli_query($mysqli, "DELETE FROM email_queue WHERE email_subject LIKE '" . escapeSql($text) . "%'");
    $saved[0] === null ? mitDeleteSetting('notify_timesheet_app') : mitSetSetting('notify_timesheet_app', $saved[0]);
    $saved[1] === null ? mitDeleteSetting('notify_timesheet_email') : mitSetSetting('notify_timesheet_email', $saved[1]);
    scenarioCleanup();
}
exit($GLOBALS['mit_scenario_failed'] ? 1 : 0);
