<?php
/*
 * Mountaineer IT - what 3CX's CRM template sends (functions/mit_phone_3cx.php): ?action=lookup as a call rings or is
 * dialled (answered with who the number is, JSON) and ?action=call when it ends (call journaling - kept as an ITFlow
 * call). The key in the address is the phone system's, as for ITFlow's own addresses here (phone_system.php); only a
 * 3CX system's key works here.
 */
require_once __DIR__ . '/phone_system.php';

if (!function_exists('mitPhone3cxIs') || !mitPhone3cxIs($phone_system)) {
    $phone_reply(404, 'Not found');
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $phone_reply(405, 'POST only');
}
$mit_3cx_in = mitPhone3cxInput((string) file_get_contents('php://input', false, null, 0, 65536), $_POST);
$mit_3cx_json = function (int $status, array $out) {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($out ?: new stdClass());
    exit;
};

$mit_3cx_action = (string) ($_GET['action'] ?? '');
if ($mit_3cx_action === 'lookup') {
    $mit_3cx_json(200, mitPhone3cxLookup($phone_system, $mit_3cx_in));
}
if ($mit_3cx_action === 'call') {
    $mit_3cx_result = mitPhone3cxCall($phone_system, $mit_3cx_in);
    $mit_3cx_json($mit_3cx_result['status'], ['ok' => $mit_3cx_result['status'] === 200, 'saved' => $mit_3cx_result['saved'], 'why' => $mit_3cx_result['why']]);
}
$phone_reply(400, 'Unknown action');
