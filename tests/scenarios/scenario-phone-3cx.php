<?php
/*
 * 3CX as one of ITFlow's phone systems (26.12.10.2 - functions/mit_phone_3cx.php): what 3CX's CRM template sends - a lookup as a call
 * rings, the call journal when it ends - goes through ITFlow's own code: the caller named from contacts, the call kept once (phone_calls,
 * matched to the contact, the agent by their desk line), ITFlow's pop-up events for that agent; every feature switch on and off; the
 * template itself; the desk-phone switch on ITFlow's hook address; and the real address (key, kind, POST). Removes everything it made.
 */
require __DIR__ . '/bootstrap.php';
if (!function_exists('mitPhone3cxLookup') || !phoneTablesReady()) {
    echo "  skip - not here\n";
    exit(0);
}

scenarioCheck("ITFlow's list of phone systems has 3CX", isset(phoneSystemKinds()[MIT_PHONE_3CX_KIND]), true);

$key = randomString(40);
$fusion_key = randomString(40);
mysqli_query($mysqli, "INSERT INTO phone_systems SET phone_system_kind = 'mit3cx', phone_system_name = 'ZZ 3CX', phone_system_web_url = 'https://zz-office.3cx.us', phone_system_key = '$key', phone_system_active = 1");
$system_id = mysqli_insert_id($mysqli);
mysqli_query($mysqli, "INSERT INTO phone_systems SET phone_system_kind = 'fusionpbx', phone_system_name = 'ZZ FusionPBX', phone_system_key = '$fusion_key', phone_system_active = 1");
$fusion_id = mysqli_insert_id($mysqli);
$system = phoneSystemRow($system_id);
[$client_id, $contact_id] = scenarioMakeClient('ZZ 3CX Caller Co ' . rand(100, 999));
$digits = '304555' . rand(1000, 9999);
mysqli_query($mysqli, "UPDATE contacts SET contact_name = 'Marla Whitfield', contact_phone = '$digits', contact_phone_country_code = '1' WHERE contact_id = $contact_id");
$known = phoneNumber("+1$digits");
$unknown = phoneNumber('+1304' . rand(100, 999) . '0' . rand(100, 999));
$user = intval(scenarioValue("SELECT user_id FROM users WHERE user_email = 'tech@test.test'")) ?: intval($session_user_id);
$line_before = scenarioValue("SELECT user_config_phone_line FROM user_settings WHERE user_id = $user");
mysqli_query($mysqli, "UPDATE user_settings SET user_config_phone_line = '771@zz-office.3cx.us' WHERE user_id = $user");
$set = function ($feature, $on) use ($system_id) {
    mitSetSetting("phone3cx_{$system_id}_$feature", $on ? '1' : '0');
};
$calls = function () use ($system_id) {
    return intval(scenarioValue("SELECT COUNT(*) FROM phone_calls WHERE phone_call_system_id = $system_id"));
};
$utc = function ($seconds_ago) {
    return gmdate('Y-m-d\TH:i:s\Z', time() - $seconds_ago);
};

try {
    scenarioCheck('the domain is the address\'s host', mitPhone3cxDomain($system), 'zz-office.3cx.us');
    scenarioCheck('defaults: everything on but desk phones', array_map(function ($f) use ($system) { return mitPhone3cxOn($system, $f); }, array_keys(MIT_PHONE_3CX_FEATURES)), [true, true, true, true, true, false]);

    // ----- Lookup
    $hit = mitPhone3cxLookup($system, ['number' => "+1$digits", 'direction' => 'Inbound']);
    scenarioCheck('lookup: a contact\'s number names them and their client', [$hit['contact']['first_name'] ?? '', $hit['contact']['last_name'] ?? '', $hit['contact']['company'] ?? ''],
        ['Marla', 'Whitfield', scenarioValue("SELECT client_name FROM clients WHERE client_id = $client_id")]);
    scenarioCheck('... with the contact as its id and the email', [$hit['contact']['id'] ?? '', $hit['contact']['email'] ?? ''], ["c$contact_id", "zz-contact-$client_id@example.invalid"]);
    scenarioCheck('... and the link the 3CX app opens', str_contains($hit['contact']['url'] ?? '', '/agent/mit_phone_3cx_pop.php?number=' . $known), true);
    $miss = mitPhone3cxLookup($system, ['number' => $unknown]);
    scenarioCheck('lookup: an unknown number is "matched" as itself, so 3CX still journals the call', [$miss['contact']['id'] ?? '', $miss['contact']['first_name'] ?? ''], ["n$unknown", phoneNumberText($unknown)]);
    scenarioCheck('lookup: a variable 3CX left unfilled is nothing', mitPhone3cxInput('{"number":"[Number]","x":"[CallDirection]"}', []), ['number' => '', 'x' => '']);
    $set('names', false);
    $off = mitPhone3cxLookup($system, ['number' => "+1$digits"]);
    scenarioCheck('Caller names off: the contact\'s name isn\'t given, only the number', [$off['contact']['first_name'] ?? '', $off['contact']['company'] ?? ''], [phoneNumberText($known), '']);
    $set('app_pop', false);
    scenarioCheck('Pop in the 3CX app off: no link', mitPhone3cxLookup($system, ['number' => "+1$digits"])['contact']['url'] ?? 'none', '');
    $set('calls', false);
    scenarioCheck('names, app pop and call records all off: nobody matched', mitPhone3cxLookup($system, ['number' => "+1$digits"]), []);
    $set('names', true);
    scenarioCheck('... names on again: the contact, no "matching" of unknown numbers', [mitPhone3cxLookup($system, ['number' => "+1$digits"])['contact']['first_name'] ?? '', mitPhone3cxLookup($system, ['number' => $unknown])], ['Marla', []]);
    $set('calls', true);
    $set('app_pop', true);

    // ----- Call journal
    $answered = ['number' => $digits, 'type' => 'Inbound', 'agent' => '771', 'duration' => '00:02:05', 'talk_seconds' => '125', 'start_utc' => $utc(200), 'end_utc' => $utc(30), 'contact' => "c$contact_id"];
    $r = mitPhone3cxCall($system, $answered);
    scenarioCheck('an answered call is kept', [$r['saved'], $calls()], [true, 1]);
    $row = mysqli_fetch_assoc(mysqli_query($mysqli, "SELECT * FROM phone_calls WHERE phone_call_system_id = $system_id"));
    scenarioCheck('... inbound, the number, the extension, answered', [$row['phone_call_direction'], $row['phone_call_number'], $row['phone_call_extension'], $row['phone_call_status']], ['inbound', $known, '771', 'answered']);
    scenarioCheck('... with the contact, their client and the agent whose desk line it is', [intval($row['phone_call_contact_id']), intval($row['phone_call_client_id']), intval($row['phone_call_user_id'])], [$contact_id, $client_id, $user]);
    scenarioCheck('... 170 s long, 125 s of talking, answered 45 s in', [intval($row['phone_call_seconds']), intval($row['phone_call_talk_seconds']), strtotime($row['phone_call_answered_at']) - strtotime($row['phone_call_started_at'])], [170, 125, 45]);
    scenarioCheck('... started when 3CX said, on the company clock', $row['phone_call_started_at'], date('Y-m-d H:i:s', time() - 200));
    mitPhone3cxCall($system, $answered);
    scenarioCheck('the same journal sent again: still one call', $calls(), 1);
    scenarioCheck("ITFlow's pop-up for the agent: ringing, answered, ended", scenarioColumn("SELECT phone_event_kind FROM phone_events WHERE phone_event_system_id = $system_id AND phone_event_user_id = $user ORDER BY phone_event_id"), ['ringing', 'answered', 'ended']);
    scenarioCheck('... not twice for the same journal', intval(scenarioValue("SELECT COUNT(*) FROM phone_events WHERE phone_event_system_id = $system_id")), 3);
    scenarioCheck('... the pop finds the call\'s record (Add to Ticket)', (function () use ($user) {
        $pop = phonePopCalls($user)[0] ?? [];
        return [$pop['state'] ?? '', isset($pop['record']['id'])];
    })(), ['ended', true]);

    $type = function ($type, $talk, $number) use ($system, $system_id, $utc) {
        mitPhone3cxCall($system, ['number' => $number, 'type' => $type, 'agent' => '771', 'duration' => gmdate('H:i:s', $talk), 'talk_seconds' => (string) $talk, 'start_utc' => $utc(600), 'end_utc' => $utc(540)]);
        return mysqli_fetch_row(mysqli_query($mysqli = $GLOBALS['mysqli'], "SELECT phone_call_direction, phone_call_status, phone_call_talk_seconds, phone_call_extension FROM phone_calls
            WHERE phone_call_system_id = $system_id ORDER BY phone_call_id DESC LIMIT 1"));
    };
    scenarioCheck('Missed: inbound, missed, no talk', $type('Missed', 0, $unknown), ['inbound', 'missed', '0', '771']);
    scenarioCheck('Outbound: outbound, answered', $type('Outbound', 42, $unknown), ['outbound', 'answered', '42', '771']);
    scenarioCheck('Notanswered: outbound, no answer', $type('Notanswered', 0, $unknown), ['outbound', 'no_answer', '0', '771']);
    scenarioCheck('talk time from "00:01:05" when no seconds came', mitPhone3cxSeconds(['duration' => '00:01:05']), 65);
    scenarioCheck('... and from "2:03"', mitPhone3cxSeconds(['duration' => '2:03']), 123);
    scenarioCheck('not a call type: turned down', mitPhone3cxCall($system, ['number' => $digits, 'type' => 'Chat'])['status'], 400);

    $set('calls', false);
    $before = $calls();
    $r = mitPhone3cxCall($system, ['number' => $digits, 'type' => 'Inbound', 'agent' => '771', 'talk_seconds' => '30', 'start_utc' => $utc(100), 'end_utc' => $utc(50)]);
    scenarioCheck('Call records off: nothing kept', [$r['saved'], $calls()], [false, $before]);
    scenarioCheck('... the ITFlow pop still comes', intval($r['popped'] ?? 0), 1);
    $set('calls', true);
    $set('itflow_pop', false);
    $events = intval(scenarioValue("SELECT COUNT(*) FROM phone_events WHERE phone_event_system_id = $system_id"));
    mitPhone3cxCall($system, ['number' => $digits, 'type' => 'Inbound', 'agent' => '771', 'talk_seconds' => '30', 'start_utc' => $utc(1000), 'end_utc' => $utc(900)]);
    scenarioCheck('Pop in ITFlow off: no pop-up events', intval(scenarioValue("SELECT COUNT(*) FROM phone_events WHERE phone_event_system_id = $system_id")), $events);
    $set('itflow_pop', true);

    // ----- Desk phones and the Edit window
    scenarioCheck('desk phones off: ITFlow\'s hook address turns this system\'s phones away', [mitPhone3cxRefusesHook($system), mitPhone3cxRefusesHook(phoneSystemRow($fusion_id))], [true, false]);
    $lines = mitPhone3cxEditSave($system, ['mit_3cx_present' => '1', 'mit_3cx' => ['calls' => '1', 'names' => '1', 'app_pop' => '1', 'live_pop' => '1', 'itflow_pop' => '1', 'phones' => '1']]);
    scenarioCheck('Edit: turning desk phones on is saved and said', [$lines, mitPhone3cxRefusesHook($system)], [['desk phones on'], false]);
    scenarioCheck('Edit: nothing ticked turns everything off', count(mitPhone3cxEditSave($system, ['mit_3cx_present' => '1'])), 6);
    scenarioCheck('Edit: a FusionPBX system has no switches', [mitPhone3cxEditFields(phoneSystemRow($fusion_id)), mitPhone3cxEditSave(phoneSystemRow($fusion_id), ['mit_3cx_present' => '1'])], ['', []]);
    foreach (array_keys(MIT_PHONE_3CX_FEATURES) as $f) {
        mitDeleteSetting("phone3cx_{$system_id}_$f");
    }
    if (function_exists('mitSettingsForget')) {
        mitSettingsForget();
    }

    // ----- The template
    $xml = mitPhone3cxTemplate($system);
    libxml_use_internal_errors(true);
    $doc = simplexml_load_string($xml);
    scenarioCheck('the template is well-formed XML', $doc !== false && $doc->getName() === 'Crm', true);
    scenarioCheck('... with a lookup and a ReportCall scenario', $doc ? array_map('strval', array_map(function ($s) { return $s['Id']; }, $doc->xpath('//Scenario'))) : [], ['', 'ReportCall']);
    scenarioCheck('... "Enable Call Journaling" declared and on', $doc ? (string) $doc->xpath('//Parameter[@Name="ReportCallEnabled"]')[0]['Default'] : '', 'True');
    scenarioCheck('... both addresses carry this system\'s key', $doc ? array_map(function ($r) use ($key) { return str_contains((string) $r['Url'], "key=$key"); }, $doc->xpath('//Request')) : [], [true, true]);

    // ----- The real address
    $host = (string) $GLOBALS['config_base_url'];
    $post = function ($k, $action, array $body, $method = 'POST') use ($host) {
        $ch = curl_init("http://$host/api/phone/mit_3cx.php?key=" . rawurlencode($k) . "&action=$action");
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_RESOLVE => ["$host:80:127.0.0.1"], CURLOPT_PROXY => '', CURLOPT_NOPROXY => '*', CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_SSL_VERIFYPEER => false, CURLOPT_SSL_VERIFYHOST => false, CURLOPT_HTTPHEADER => ['Content-Type: application/json'], CURLOPT_TIMEOUT => 30, CURLOPT_CUSTOMREQUEST => $method]);
        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
        }
        $text = (string) curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        return [$code, json_decode($text, true)];
    };
    [$code, $json] = $post($key, 'lookup', ['number' => "+1$digits"]);
    scenarioCheck('the address: a lookup answers JSON with the contact', [$code, $json['contact']['first_name'] ?? ''], [200, 'Marla']);
    [$code, $json] = $post($key, 'call', ['number' => $unknown, 'type' => 'Missed', 'agent' => '771', 'start_utc' => $utc(3000), 'end_utc' => $utc(2990)]);
    scenarioCheck('the address: a call journal is kept', [$code, $json['saved'] ?? null], [200, true]);
    scenarioCheck('the address: a FusionPBX system\'s key isn\'t taken here', $post($fusion_key, 'lookup', ['number' => $digits])[0], 404);
    scenarioCheck('the address: a wrong key isn\'t taken', $post(randomString(40), 'lookup', ['number' => $digits])[0], 404);
    scenarioCheck('the address: GET is turned away', $post($key, 'lookup', [], 'GET')[0], 405);
    $ch = curl_init("http://$host/api/phone/hook.php?key=" . rawurlencode($key) . '&e=setup&mac=805ec0aabbcc&model=T54W');
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_RESOLVE => ["$host:80:127.0.0.1"], CURLOPT_PROXY => '', CURLOPT_NOPROXY => '*', CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_SSL_VERIFYPEER => false, CURLOPT_SSL_VERIFYHOST => false, CURLOPT_TIMEOUT => 30]);
    $text = (string) curl_exec($ch);
    curl_close($ch);
    scenarioCheck("ITFlow's hook address: a desk phone of this system (desk phones off) is not kept", [str_contains($text, 'desk phones are off'), intval(scenarioValue("SELECT COUNT(*) FROM phone_devices WHERE phone_device_system_id = $system_id"))], [true, 0]);
    mysqli_query($mysqli, "UPDATE phone_systems SET phone_system_active = 0 WHERE phone_system_id = $system_id");
    scenarioCheck('the address: the system turned off answers 503', $post($key, 'lookup', ['number' => $digits])[0], 503);
} finally {
    mysqli_query($mysqli, "DELETE FROM assets WHERE asset_id IN (SELECT phone_device_asset_id FROM phone_devices WHERE phone_device_system_id IN ($system_id, $fusion_id))");
    mysqli_query($mysqli, "DELETE FROM phone_devices WHERE phone_device_system_id IN ($system_id, $fusion_id)");
    mysqli_query($mysqli, "DELETE FROM phone_events WHERE phone_event_system_id IN ($system_id, $fusion_id)");
    mysqli_query($mysqli, "DELETE FROM phone_calls WHERE phone_call_system_id IN ($system_id, $fusion_id)");
    mysqli_query($mysqli, "DELETE FROM phone_domains WHERE phone_domain_system_id IN ($system_id, $fusion_id)");
    mysqli_query($mysqli, "DELETE FROM phone_systems WHERE phone_system_id IN ($system_id, $fusion_id)");
    mysqli_query($mysqli, "DELETE FROM mit_settings WHERE setting_name LIKE 'phone3cx\\_{$system_id}\\_%'");
    mysqli_query($mysqli, "UPDATE user_settings SET user_config_phone_line = " . ($line_before === null ? 'NULL' : "'" . escapeSql($line_before) . "'") . " WHERE user_id = $user");
    scenarioCleanup();
}
exit($GLOBALS['mit_scenario_failed'] ? 1 : 0);
