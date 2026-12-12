<?php
/*
 * Mountaineer IT - test stand-in for 3CX's Call Control API (functions/mit_phone_3cx.php "Pop while ringing"). A 3CX phone system whose
 * address is http://127.0.0.1/3cx-mock/index.php talks to it:
 *   POST /connect/token (client_id cc-client, client_secret cc-secret, grant_type client_credentials) -> {access_token, expires_in}; else 401.
 *   GET /callcontrol (Authorization: Bearer <token>) -> the watched extensions as 3CX lists them: [{dn, type, devices, participants:
 *     [{id, status, party_caller_name, party_dn, party_caller_id, party_dn_type, callid, legid, dn}]}]; a wrong / old token 401.
 *   Control (JSON): /_reset, /_state, /_dns?list=101,102 (the watched extensions),
 *     /_call?dn=101&callid=7&status=Ringing|Dialing|Connected&number=+13045550100&name=Jane (adds or changes a call),
 *     /_hangup?dn=101&callid=7 (the call goes), /_expire (the token handed out stops working - the client must sign in again).
 * Tests: tests/scenarios/scenario-phone-3cx-live.php, smoke 38-phone-3cx.
 */
require __DIR__ . '/guard.php';

const CC_CLIENT = 'cc-client';
const CC_SECRET = 'cc-secret';
$fresh = ['dns' => ['101', '102'], 'calls' => [], 'token' => '', 'tokens_given' => 0, 'reads' => 0];
$state = mockLoad('3cx', $fresh);
$path = mockPath();

if ($path === '/_reset') {
    mockSave('3cx', $fresh);
    mockJson(['ok' => true]);
}
if ($path === '/_state') {
    mockJson($state);
}
if ($path === '/_dns') {
    $state['dns'] = array_values(array_filter(array_map('trim', explode(',', (string) ($_GET['list'] ?? '')))));
    mockSave('3cx', $state);
    mockJson(['ok' => true, 'dns' => $state['dns']]);
}
if ($path === '/_call') {
    $key = ($_GET['dn'] ?? '') . '|' . ($_GET['callid'] ?? '');
    $call = $state['calls'][$key] ?? ['dn' => (string) ($_GET['dn'] ?? ''), 'callid' => intval($_GET['callid'] ?? 0), 'id' => count($state['calls']) + 1];
    $call['status'] = (string) ($_GET['status'] ?? 'Ringing');
    if (isset($_GET['number'])) {
        $call['number'] = (string) $_GET['number'];
    }
    if (isset($_GET['name'])) {
        $call['name'] = (string) $_GET['name'];
    }
    $state['calls'][$key] = $call;
    mockSave('3cx', $state);
    mockJson(['ok' => true, 'call' => $call]);
}
if ($path === '/_hangup') {
    unset($state['calls'][($_GET['dn'] ?? '') . '|' . ($_GET['callid'] ?? '')]);
    mockSave('3cx', $state);
    mockJson(['ok' => true]);
}
if ($path === '/_expire') {
    $state['token'] = 'expired-' . bin2hex(random_bytes(4));
    mockSave('3cx', $state);
    mockJson(['ok' => true]);
}

if ($path === '/connect/token') {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || ($_POST['client_id'] ?? '') !== CC_CLIENT || ($_POST['client_secret'] ?? '') !== CC_SECRET
        || ($_POST['grant_type'] ?? '') !== 'client_credentials') {
        mockJson(['error' => 'invalid_client'], 401);
    }
    $state['token'] = 'cc-' . bin2hex(random_bytes(8));
    $state['tokens_given']++;
    mockSave('3cx', $state);
    mockJson(['access_token' => $state['token'], 'token_type' => 'Bearer', 'expires_in' => 3600]);
}

if ($path === '/callcontrol') {
    $auth = (string) ($_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
    if ($auth === '' && function_exists('getallheaders')) {
        foreach (getallheaders() as $name => $value) {
            if (strtolower($name) === 'authorization') {
                $auth = (string) $value;
            }
        }
    }
    if ($state['token'] === '' || $auth !== 'Bearer ' . $state['token'] || str_starts_with($state['token'], 'expired-')) {
        mockJson(['error' => 'unauthorized'], 401);
    }
    $state['reads']++;
    mockSave('3cx', $state);
    $out = [];
    foreach ($state['dns'] as $dn) {
        $participants = [];
        foreach ($state['calls'] as $call) {
            if ($call['dn'] !== $dn) {
                continue;
            }
            $participants[] = ['id' => $call['id'], 'status' => $call['status'], 'party_caller_name' => $call['name'] ?? '', 'party_dn' => '10000',
                'party_caller_id' => $call['number'] ?? '', 'party_dn_type' => 'Wexternalline', 'device_id' => 'dev-' . $dn, 'direct_control' => false,
                'callid' => $call['callid'], 'legid' => 1, 'dn' => $dn];
        }
        $out[] = ['dn' => $dn, 'type' => 'Wextension', 'devices' => [['dn' => $dn, 'device_id' => 'dev-' . $dn, 'user_agent' => 'Yealink T54W']], 'participants' => $participants];
    }
    mockJson($out);
}

mockJson(['error' => 'not found', 'path' => $path], 404);
