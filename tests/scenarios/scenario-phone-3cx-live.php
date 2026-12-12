<?php
/*
 * 3CX "Pop while ringing" (26.12.10.2 - functions/mit_phone_3cx.php, the user's office has 3CX Enterprise): ITFlow signs in to 3CX's Call Control API
 * (client credentials), reads the watched extensions' calls (GET /callcontrol) and turns each change into ITFlow's own pop-up events - ringing,
 * answered, ended / missed, dialled out - for the agent whose desk line the extension is, so js/phone_pop.js shows the call while it rings. Against the
 * 3CX stand-in (tests/mocks/3cx): the API key is kept encrypted, a turned-down key and an unreachable 3CX say why, an expired token signs in again,
 * the after-the-call pop stands down while live watching works, the switch turns it off, one watcher at a time. Removes everything it made.
 */
require __DIR__ . '/bootstrap.php';
if (!function_exists('mitPhone3cxWatchOnce') || !phoneTablesReady()) {
    echo "  skip - not here\n";
    exit(0);
}
$mock = 'http://127.0.0.1/3cx-mock/index.php';
$ctl = function ($path) use ($mock) {
    $ch = curl_init($mock . $path);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_PROXY => '', CURLOPT_NOPROXY => '*', CURLOPT_TIMEOUT => 10]);
    $out = json_decode((string) curl_exec($ch), true);
    curl_close($ch);
    return is_array($out) ? $out : [];
};
if (($ctl('/_reset')['ok'] ?? false) !== true) {
    echo "  skip - the 3CX stand-in isn't installed (php tests/mocks/install.php)\n";
    exit(0);
}

$key = randomString(40);
mysqli_query($mysqli, "INSERT INTO phone_systems SET phone_system_kind = 'mit3cx', phone_system_name = 'ZZ 3CX live', phone_system_web_url = '$mock', phone_system_key = '$key', phone_system_active = 1");
$system_id = mysqli_insert_id($mysqli);
$system = phoneSystemRow($system_id);
[$client_id, $contact_id] = scenarioMakeClient('ZZ 3CX Live Caller ' . rand(100, 999));
$digits = '304556' . rand(1000, 9999);
mysqli_query($mysqli, "UPDATE contacts SET contact_name = 'Rina Ringer', contact_phone = '$digits', contact_phone_country_code = '1' WHERE contact_id = $contact_id");
$number = phoneNumber("+1$digits");
$user = intval(scenarioValue("SELECT user_id FROM users WHERE user_email = 'tech@test.test'")) ?: intval($session_user_id);
$line_before = scenarioValue("SELECT user_config_phone_line FROM user_settings WHERE user_id = $user");
mysqli_query($mysqli, "UPDATE user_settings SET user_config_phone_line = '101@" . mitPhone3cxDomain($system) . "' WHERE user_id = $user");
$events = function () use ($system_id, $user) {
    return scenarioColumn("SELECT phone_event_kind FROM phone_events WHERE phone_event_system_id = $system_id AND phone_event_user_id = $user ORDER BY phone_event_id");
};
$pop = function () use ($user) {
    $calls = phonePopCalls($user);
    return [$calls[0]['state'] ?? '', $calls[0]['contact']['name'] ?? '', $calls[0]['direction'] ?? ''];
};
$all = ['mit_3cx_present' => '1', 'mit_3cx' => array_fill_keys(array_keys(MIT_PHONE_3CX_FEATURES), '1')];

try {
    scenarioCheck('no API key: not watched, the Setup window says what to add', [mitPhone3cxLiveOn($system), mitPhone3cxLiveState($system)[0]], [false, 'no_key']);
    mitPhone3cxEditSave($system, $all + ['mit_3cx_api_client' => 'cc-client', 'mit_3cx_api_secret' => 'wrong-secret']);
    [$ok, $text] = mitPhone3cxApiTest($system);
    scenarioCheck('a wrong key: the test says 3CX turned it down', [$ok, str_contains($text, 'turned the API key down')], [false, true]);
    $lines = mitPhone3cxEditSave($system, $all + ['mit_3cx_api_client' => 'cc-client', 'mit_3cx_api_secret' => 'cc-secret']);
    scenarioCheck('saving a new key says so - never the key itself', [in_array('API key changed', $lines, true), str_contains(implode(' ', $lines), 'cc-secret')], [true, false]);
    $stored = (string) mitSetting("phone3cx_{$system_id}_api_secret", '');
    scenarioCheck('the key is kept encrypted', [str_starts_with($stored, 'v2:') || str_starts_with($stored, 'v1:'), str_contains($stored, 'cc-secret')], [true, false]);
    scenarioCheck('with a key: watched', [mitPhone3cxLiveOn($system), in_array($system_id, array_map('intval', array_column(mitPhone3cxLiveSystems(), 'phone_system_id')), true)], [true, true]);
    [$ok, $text] = mitPhone3cxApiTest($system);
    scenarioCheck('the test signs in and names the watched extensions', [$ok, $text], [true, 'Signed in - watching 2 extensions: 101, 102.']);

    // ----- An inbound call: rings, answered, ends
    scenarioCheck('nothing on the extensions: no events', mitPhone3cxWatchOnce($system), 0);
    $ctl("/_call?dn=101&callid=7&status=Ringing&number=%2B1$digits&name=Rina");
    mitPhone3cxWatchOnce($system);
    scenarioCheck('a call ringing on the agent\'s extension: a ringing event', $events(), ['ringing']);
    scenarioCheck('... ITFlow\'s pop-up shows it ringing, the caller matched to the contact', $pop(), ['ringing', 'Rina Ringer', 'inbound']);
    mitPhone3cxWatchOnce($system);
    scenarioCheck('... read again with nothing changed: no new event', count($events()), 1);
    $ctl('/_call?dn=101&callid=7&status=Connected');
    mitPhone3cxWatchOnce($system);
    scenarioCheck('answered: an answered event', $events(), ['ringing', 'answered']);
    scenarioCheck('... the pop-up shows it answered', $pop()[0], 'answered');
    $ctl('/_hangup?dn=101&callid=7');
    mitPhone3cxWatchOnce($system);
    scenarioCheck('hung up: an ended event', $events(), ['ringing', 'answered', 'ended']);
    scenarioCheck('... the pop-up shows it ended', $pop()[0], 'ended');
    scenarioCheck('... all on 3CX\'s call id', scenarioColumn("SELECT DISTINCT phone_event_call FROM phone_events WHERE phone_event_system_id = $system_id"), ['3cxcc-7']);

    // ----- Rang and nobody answered; dialled out; another agent's extension
    mysqli_query($mysqli, "DELETE FROM phone_events WHERE phone_event_system_id = $system_id");
    $ctl("/_call?dn=101&callid=8&status=Ringing&number=%2B1$digits");
    mitPhone3cxWatchOnce($system);
    $ctl('/_hangup?dn=101&callid=8');
    mitPhone3cxWatchOnce($system);
    scenarioCheck('rang and stopped: ringing then missed', $events(), ['ringing', 'missed']);
    mysqli_query($mysqli, "DELETE FROM phone_events WHERE phone_event_system_id = $system_id");
    $ctl("/_call?dn=101&callid=9&status=Dialing&number=%2B1$digits");
    mitPhone3cxWatchOnce($system);
    scenarioCheck('dialled out: an outgoing event, the pop-up says outbound', [$events(), $pop()[2]], [['outgoing'], 'outbound']);
    $ctl('/_call?dn=101&callid=9&status=Connected');
    mitPhone3cxWatchOnce($system);
    $ctl('/_hangup?dn=101&callid=9');
    mitPhone3cxWatchOnce($system);
    scenarioCheck('... answered and ended', $events(), ['outgoing', 'answered', 'ended']);
    mysqli_query($mysqli, "DELETE FROM phone_events WHERE phone_event_system_id = $system_id");
    $ctl("/_call?dn=102&callid=10&status=Ringing&number=%2B1$digits");
    mitPhone3cxWatchOnce($system);
    scenarioCheck('a call on an extension nobody has as their desk line: no events', intval(scenarioValue("SELECT COUNT(*) FROM phone_events WHERE phone_event_system_id = $system_id")), 0);
    $ctl('/_hangup?dn=102&callid=10');
    mitPhone3cxWatchOnce($system);
    $ctl("/_call?dn=101&callid=11&status=Connected&number=%2B1$digits");
    mitPhone3cxWatchOnce($system);
    scenarioCheck('a call first seen already answered: ringing then answered', $events(), ['ringing', 'answered']);
    $ctl('/_hangup?dn=101&callid=11');
    mitPhone3cxWatchOnce($system);
    mysqli_query($mysqli, "DELETE FROM phone_events WHERE phone_event_system_id = $system_id");

    // ----- The token
    $given = intval($ctl('/_state')['tokens_given'] ?? 0);
    mitPhone3cxWatchOnce($system);
    scenarioCheck('the token is kept between reads', intval($ctl('/_state')['tokens_given'] ?? 0), $given);
    $ctl('/_expire');
    scenarioCheck('a token 3CX no longer takes: signed in again, still read', [mitPhone3cxWatchOnce($system), intval($ctl('/_state')['tokens_given'] ?? 0)], [0, $given + 1]);

    // ----- Working live: the after-the-call pop stands down; one watcher at a time
    scenarioCheck('watching: the Setup window says so', mitPhone3cxLiveState($system)[0], 'working');
    scenarioCheck('watching: the call journal\'s after-the-call pop stands down (no double pop)', array_key_exists('popped', mitPhone3cxCall($system,
        ['number' => $digits, 'type' => 'Inbound', 'agent' => '101', 'talk_seconds' => '20', 'start_utc' => gmdate('Y-m-d\TH:i:s\Z', time() - 60), 'end_utc' => gmdate('Y-m-d\TH:i:s\Z', time() - 30)])), false);
    $ctl("/_call?dn=101&callid=12&status=Ringing&number=%2B1$digits");
    $line = mitPhone3cxWatchRun(1);
    scenarioCheck('the watcher reads and pops', [str_contains($line, 'pop-up event'), $events()], [true, ['ringing']]);
    // Another process's watcher holds the lock (a lock is per database connection - this one's own would be taken again)
    $other = mysqli_connect($dbhost, $dbusername, $dbpassword, $database);
    mysqli_query($other, "SELECT GET_LOCK('mit_phone3cx_watch', 0)");
    scenarioCheck('a second watcher doesn\'t start while one runs', mitPhone3cxWatchRun(1), 'Another watcher is running');
    mysqli_query($other, "SELECT RELEASE_LOCK('mit_phone3cx_watch')");
    mysqli_close($other);
    $ctl('/_hangup?dn=101&callid=12');

    // ----- Switched off, unreachable
    mitPhone3cxEditSave($system, ['mit_3cx_present' => '1', 'mit_3cx' => array_fill_keys(array_diff(array_keys(MIT_PHONE_3CX_FEATURES), ['live_pop']), '1'), 'mit_3cx_api_client' => 'cc-client']);
    scenarioCheck('Pop while ringing off: not watched (the key stays)', [mitPhone3cxLiveOn($system), mitPhone3cxApiKey($system) !== null, mitPhone3cxLiveState($system)[0]], [false, true, 'off']);
    mitPhone3cxEditSave($system, $all + ['mit_3cx_api_client' => 'cc-client']);
    mysqli_query($mysqli, "UPDATE phone_systems SET phone_system_web_url = 'http://127.0.0.1:9/nothing' WHERE phone_system_id = $system_id");
    mitSetSetting("phone3cx_{$system_id}_token", '');
    mitSetSetting("phone3cx_{$system_id}_live_at", '0');
    mitPhone3cxWatchRun(1);
    $system = phoneSystemRow($system_id);
    scenarioCheck('3CX unreachable: the watcher keeps why, the Setup window shows it', [mitPhone3cxLiveState($system)[0], str_contains(mitPhone3cxLiveState($system)[1], 'could not be reached')], ['failing', true]);
    $lines = mitPhone3cxEditSave($system, $all + ['mit_3cx_api_client' => 'cc-client', 'mit_3cx_api_forget' => '1']);
    scenarioCheck('Forget the API key: gone, not watched', [in_array('API key forgotten', $lines, true), mitPhone3cxApiKey($system), mitPhone3cxLiveOn($system)], [true, null, false]);
} finally {
    mysqli_query($mysqli, "DELETE FROM phone_events WHERE phone_event_system_id = $system_id");
    mysqli_query($mysqli, "DELETE FROM phone_calls WHERE phone_call_system_id = $system_id");
    mysqli_query($mysqli, "DELETE FROM phone_domains WHERE phone_domain_system_id = $system_id");
    mysqli_query($mysqli, "DELETE FROM phone_systems WHERE phone_system_id = $system_id");
    mysqli_query($mysqli, "DELETE FROM mit_settings WHERE setting_name LIKE 'phone3cx\\_{$system_id}\\_%'");
    mysqli_query($mysqli, "UPDATE user_settings SET user_config_phone_line = " . ($line_before === null ? 'NULL' : "'" . escapeSql($line_before) . "'") . " WHERE user_id = $user");
    $ctl('/_reset');
    scenarioCleanup();
}
exit($GLOBALS['mit_scenario_failed'] ? 1 : 0);
