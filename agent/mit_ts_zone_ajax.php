<?php

/*
 * Mountaineer IT - "Use <zone>" on the timesheet's time zone check (functions/mit_ts_employment.php mitTsZoneNotice, agent/js/mit_ts_zone.js):
 * the signed-in agent's own time zone, through ITFlow's timezoneSave (which keeps our timesheet zone history).
 *   POST csrf_token timezone
 */

require_once "../config.php";
require_once "../functions.php";
require_once "../includes/check_login.php";

header('Content-Type: application/json');
header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !function_exists('timezoneSave')) {
    http_response_code(400);
    exit(json_encode(['error' => 'Nothing to do.']));
}
validateCSRFToken();

$zone = (string) ($_POST['timezone'] ?? '');
if (!in_array($zone, timezone_identifiers_list(), true)) {
    exit(json_encode(['error' => "That time zone isn't one ITFlow knows - set it in Preferences."]));
}
timezoneSave($session_user_id, ['timezone' => $zone]);
logAudit('User', 'Edit', "$session_name set their own time zone to " . escapeSql($zone) . ' from their timesheet', 0, $session_user_id);
echo json_encode(['ok' => true]);
