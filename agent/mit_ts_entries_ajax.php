<?php

/*
 * Mountaineer IT - a ticket note's times changed from the timesheet day panel (functions/mit_ts_entries.php, agent/js/mit_ts_entries.js).
 *   POST csrf_token user_id start (the period) date reply_id from to
 * Answers as ITFlow's timesheet_save_day does (agent/ajax.php): ok, message, the day again, the summary, leave and California boxes.
 */

require_once "../config.php";
require_once "../functions.php";
require_once "../includes/check_login.php";

header('Content-Type: application/json');
header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !function_exists('mitTsEntrySet')) {
    http_response_code(400);
    exit(json_encode(['error' => 'Nothing to do.']));
}
validateCSRFToken();

$user_id = intval($_POST['user_id'] ?? 0);
$period = timesheetPeriodFromRequest($_POST['start'] ?? '');
$date = (string) ($_POST['date'] ?? '');
if (!moduleOn('timesheets') || !timesheetMaySee($user_id) || !(timesheetUsers([$user_id])[$user_id] ?? null)) {
    exit(json_encode(['error' => "That timesheet isn't yours."]));
}
if (!in_array($date, timesheetDates($period), true)) {
    exit(json_encode(['error' => "That day isn't in this pay period."]));
}
$lock = timesheetLock($user_id, $period['start'], 10);
if ($lock === '') {
    exit(json_encode(['error' => 'The timesheet is being submitted or approved right now - try again in a moment.']));
}
$why = mitTsEntrySet(intval($_POST['reply_id'] ?? 0), $user_id, $date, $_POST['from'] ?? '', $_POST['to'] ?? '');
timesheetUnlock($lock);
timesheetForget();
$ca = timesheetCaOn($user_id, $period['end']);
echo json_encode([
    'ok' => $why === '', 'message' => $why,
    'day' => timesheetViewDays($user_id, $period, [$date])[$date] ?? null,
    'summary' => timesheetViewSummary($user_id, $period),
    'leave' => leaveTimesheetBox($user_id),
    'problems' => $ca ? timesheetCaProblems($user_id, $period) : [],
    'changes' => $ca ? timesheetCaChangesBox($user_id, $period, $user_id === intval($session_user_id)) : '',
]);
