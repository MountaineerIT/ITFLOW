<?php

/*
 * Mountaineer IT - 3CX as one of ITFlow's phone systems (functions/phone.php - Admin > Integrations > Phone Systems).
 *
 * 3CX can't send FreeSWITCH's call records or ask a caller ID address the way FusionPBX does. It has a
 * server-side CRM template instead: an XML file uploaded in 3CX's admin console (Integrations > CRM) that has 3CX
 * call a web address (1) as a call rings or is dialled - a contact lookup, with only the number - and (2) when the
 * call ends - call journaling (the reserved scenario "ReportCall"), with the number, the call type (Inbound /
 * Outbound / Missed / Notanswered), the extension ([Agent]), the talk time and the start / end times. 3CX only
 * journals a call whose lookup matched someone, so ITFlow always answers the lookup while call records are on (an
 * unknown number is "matched" as itself). mitPhone3cxTemplate() writes the template with this system's address
 * and key in it; both go to api/phone/mit_3cx.php, which hands them to ITFlow's own code: phoneCallerName() /
 * phoneWho() for the lookup, phoneCallSave() for the call (a call record built like FreeSWITCH's), phone_events
 * for ITFlow's pop-up (js/phone_pop.js) once the call ends. Desk phones report through ITFlow's api/phone/hook.php.
 *
 * Each feature can be turned off per system (mitPhone3cxOn): calls, names, app_pop (the link 3CX's app opens as a
 * call comes in - agent/mit_phone_3cx_pop.php), itflow_pop, phones. Kept in mit_settings phone3cx_<system id>_<feature>
 * ('1' / '0'; no row = MIT_PHONE_3CX_FEATURES' default). The switches live in ITFlow, so changing one never means
 * uploading the template again. No tables of our own. A ringing pop inside ITFlow would need 3CX's Call Control
 * API (8SC+ Enterprise licence, a websocket held open) - not built.
 */

const MIT_PHONE_3CX_KIND = 'mit3cx';
/** How long one background watcher runs (scripts/mit_3cx_watch_worker.php) - the cron job starts the next */
const MIT_PHONE_3CX_WATCH_SECONDS = 285;
/** How often the watcher asks 3CX what is ringing */
const MIT_PHONE_3CX_POLL_SECONDS = 2;
/** Live watching counts as working while it read 3CX this recently - the after-the-call pop then stands down */
const MIT_PHONE_3CX_LIVE_FRESH_SECONDS = 120;

/** The features of a 3CX system that can be turned off - [key => [label, help, on by default]] */
const MIT_PHONE_3CX_FEATURES = [
    'calls' => ['Call records', 'Each call is kept when it ends - on the Calls page and the contact, with Add to Ticket and the missed calls count.', true],
    'names' => ['Caller names', '3CX shows the contact and their client - "Jane Doe - Acme" - on its app and phones as a call comes in.', true],
    'app_pop' => ['Pop in the 3CX app', 'The 3CX app can open ITFlow as a call comes in - who it is, their open tickets and New Ticket.', true],
    'live_pop' => ['Pop while ringing', 'With 3CX\'s Call Control API (Enterprise): ITFlow watches the extensions every 2 seconds and pops a call up for its agent as it rings, with the talk time while it lasts. Needs the API key below.', true],
    'itflow_pop' => ['Pop in ITFlow after the call', 'The agent who took the call gets ITFlow\'s own pop-up when it ends, with Add to Ticket.', true],
    'phones' => ['Desk phones', 'Yealink / Polycom phones that report to ITFlow become Phone assets and pop calls up for their agent. 3CX rewrites phone settings, so it needs 3CX\'s phone template changed.', false],
];

/** ITFlow's kinds of phone system, plus 3CX - one line at the end of phoneSystemKinds() */
function mitPhoneSystemKinds(): array
{
    return [
        MIT_PHONE_3CX_KIND => [
            'name' => '3CX',
            'short' => '3CX',
            'icon' => 'fas fa-headset',
            'about' => '3CX - its calls, caller names and pop-ups, through a CRM template',
            'web_placeholder' => 'https://yourcompany.3cx.us',
        ],
    ];
}

/** Whether a phone_systems row is a 3CX one */
function mitPhone3cxIs(?array $system): bool
{
    return $system && (string) ($system['phone_system_kind'] ?? '') === MIT_PHONE_3CX_KIND;
}

/** Whether a feature of a 3CX system is on - the system itself being on is ITFlow's own switch */
function mitPhone3cxOn(array $system, string $feature): bool
{
    if (!isset(MIT_PHONE_3CX_FEATURES[$feature])) {
        return false;
    }
    $value = function_exists('mitSetting') ? mitSetting('phone3cx_' . intval($system['phone_system_id']) . "_$feature", null) : null;
    return $value === null || $value === '' ? MIT_PHONE_3CX_FEATURES[$feature][2] : (string) $value === '1';
}

/**
 * The domain a 3CX system's calls and extensions are on - its address's host (yourcompany.3cx.us, the SIP domain
 * its phones register to), else "3cx". Agents pick their desk line as extension@this in Preferences.
 */
function mitPhone3cxDomain(array $system): string
{
    $host = (string) parse_url((string) ($system['phone_system_web_url'] ?? ''), PHP_URL_HOST);
    return phoneDomainName($host) ?: '3cx';
}

/** A desk-phone event from api/phone/hook.php is turned away for a 3CX system with Desk phones off - one line there */
function mitPhone3cxRefusesHook(array $system): bool
{
    return mitPhone3cxIs($system) && !mitPhone3cxOn($system, 'phones');
}

/* ------------------------------------------------------------------ The template */

/** XML text, escaped */
function mitPhone3cxXml(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES | ENT_XML1, 'UTF-8');
}

/** The address 3CX calls for this system - its key in it */
function mitPhone3cxUrl(array $system, string $action): string
{
    return phoneUrl($system, 'mit_3cx', 'action=' . $action);
}

/**
 * The CRM template for this system - uploaded in 3CX's admin console. Lookup: POST JSON {number, direction} to
 * ?action=lookup, answered {"contact": {id, first_name, last_name, company, email, url}} or {} for nobody. Call
 * journaling: POST JSON with the call to ?action=call. Times go in UTC. "Enable Call Journaling" has to be declared
 * and ticked, or 3CX never calls ReportCall.
 */
function mitPhone3cxTemplate(array $system): string
{
    $lookup = mitPhone3cxXml(mitPhone3cxUrl($system, 'lookup'));
    $call = mitPhone3cxXml(mitPhone3cxUrl($system, 'call'));
    $name = mitPhone3cxXml('ITFlow - ' . phoneSystemName($system));
    $time = function (string $variable) {
        return '[[' . $variable . '].ToString(&quot;yyyy-MM-ddTHH:mm:ssZ&quot;)]';
    };
    return <<<XML
<?xml version="1.0"?>
<Crm xmlns:xsd="http://www.w3.org/2001/XMLSchema" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance" Country="US" Name="$name" Version="1" SupportsEmojis="true">
  <Number Prefix="AsIs" MaxLength="[MaxLength]" />
  <Connection MaxConcurrentRequests="8" />
  <Parameters>
    <Parameter Name="ReportCallEnabled" Type="Boolean" Editor="String" Title="Enable Call Journaling" Default="True" />
  </Parameters>
  <Authentication Type="No" />
  <Scenarios>
    <Scenario Id="" Type="REST">
      <Request SkipIf="" Url="$lookup" MessagePasses="0" RequestContentType="application/json" RequestEncoding="Json" RequestType="Post" ResponseType="Json">
        <PostValues>
          <Value Key="number" Passes="1" Type="String">[Number]</Value>
          <Value Key="direction" Passes="1" Type="String">[CallDirection]</Value>
        </PostValues>
      </Request>
      <Rules>
        <Rule Type="Any">contact.id</Rule>
      </Rules>
      <Variables>
        <Variable Name="ContactID" Path="contact.id"><Filter /></Variable>
        <Variable Name="FirstName" Path="contact.first_name"><Filter /></Variable>
        <Variable Name="LastName" Path="contact.last_name"><Filter /></Variable>
        <Variable Name="CompanyName" Path="contact.company"><Filter /></Variable>
        <Variable Name="Email" Path="contact.email"><Filter /></Variable>
        <Variable Name="ContactUrl" Path="contact.url"><Filter /></Variable>
      </Variables>
      <Outputs AllowEmpty="false">
        <Output Type="ContactID" Value="[ContactID]" />
        <Output Type="FirstName" Value="[FirstName]" />
        <Output Type="LastName" Value="[LastName]" />
        <Output Type="CompanyName" Value="[CompanyName]" />
        <Output Type="Email" Value="[Email]" />
        <Output Type="ContactUrl" Value="[ContactUrl]" />
        <Output Type="EntityId" Value="[ContactID]" />
        <Output Type="EntityType" Value="Contacts" />
      </Outputs>
    </Scenario>
    <Scenario Id="ReportCall" Type="REST">
      <Request SkipIf="[ReportCallEnabled]!=True" Url="$call" MessagePasses="0" RequestContentType="application/json" RequestEncoding="Json" RequestType="Post" ResponseType="Json">
        <PostValues>
          <Value Key="number" Passes="1" Type="String">[Number]</Value>
          <Value Key="type" Passes="1" Type="String">[CallType]</Value>
          <Value Key="agent" Passes="1" Type="String">[Agent]</Value>
          <Value Key="duration" Passes="1" Type="String">[Duration]</Value>
          <Value Key="talk_seconds" Passes="4" Type="String">[[[DurationTimespan].get_TotalSeconds()].ToString(&quot;F0&quot;)]</Value>
          <Value Key="start_utc" Passes="2" Type="String">{$time('CallStartTimeUTC')}</Value>
          <Value Key="end_utc" Passes="2" Type="String">{$time('CallEndTimeUTC')}</Value>
          <Value Key="contact" Passes="1" Type="String">[Contact::ContactID]</Value>
        </PostValues>
      </Request>
    </Scenario>
  </Scenarios>
</Crm>

XML;
}

/** The file name the template downloads as */
function mitPhone3cxTemplateFileName(array $system): string
{
    $slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower(phoneSystemName($system))), '-');
    return 'itflow-' . ($slug !== '' ? $slug : '3cx') . '.xml';
}

/* ------------------------------------------------------------------ What 3CX sends */

/** The JSON (or form) 3CX posted - its fields as text */
function mitPhone3cxInput(string $body, array $post): array
{
    $in = $body !== '' ? json_decode($body, true) : null;
    $in = is_array($in) ? $in : $post;
    $out = [];
    foreach ($in as $key => $value) {
        if (is_scalar($value)) {
            // A variable 3CX didn't fill stays as "[Name]" - that is nothing
            $value = trim((string) $value);
            $out[strtolower((string) $key)] = preg_match('/^\[[A-Za-z:]+\]$/', $value) ? '' : mb_substr($value, 0, 500);
        }
    }
    return $out;
}

/**
 * Who a number is, as the lookup answers - ['contact' => [...]] or [] for nobody. With Caller names off it
 * answers the number itself, and an unknown number is the number too - 3CX only journals calls whose lookup
 * matched someone, so the call is still kept. Nothing at all when calls, names and the app pop are all off.
 */
function mitPhone3cxLookup(array $system, array $in): array
{
    $calls = mitPhone3cxOn($system, 'calls');
    $names = mitPhone3cxOn($system, 'names');
    $pop = mitPhone3cxOn($system, 'app_pop');
    $number = phoneNumber($in['number'] ?? '');
    if ($number === '' || (!$calls && !$names && !$pop)) {
        return [];
    }
    $domain = phoneDomain($system, mitPhone3cxDomain($system));
    $domain_client_id = intval($domain['phone_domain_client_id'] ?? 0);
    $who = phoneIsExtension($number) ? ['contact_id' => 0, 'client_id' => 0, 'contact_name' => '', 'client_name' => ''] : phoneWho($number, $domain_client_id);
    $known = $names && ($who['contact_name'] !== '' || $who['client_name'] !== '');
    if (!$known && !$calls && !$pop) {
        return [];
    }

    $contact = ['id' => $known && $who['contact_id'] ? 'c' . $who['contact_id'] : ($known ? 'l' . $who['client_id'] : 'n' . $number),
        'first_name' => '', 'last_name' => '', 'company' => '', 'email' => '', 'url' => ''];
    if ($known && $who['contact_name'] !== '') {
        $parts = preg_split('/\s+/', trim($who['contact_name']), 2);
        $contact['first_name'] = $parts[0];
        $contact['last_name'] = $parts[1] ?? '';
        $contact['company'] = $who['client_name'];
        if ($who['contact_id']) {
            $row = mysqli_fetch_assoc(mysqli_query($GLOBALS['mysqli'], "SELECT contact_email FROM contacts WHERE contact_id = " . intval($who['contact_id'])));
            $contact['email'] = (string) ($row['contact_email'] ?? '');
        }
    } elseif ($known) {
        $contact['first_name'] = $who['client_name'];
        $contact['company'] = $who['client_name'];
    } else {
        $contact['first_name'] = phoneNumberText($number);
    }
    if ($pop) {
        global $config_base_url;
        $contact['url'] = 'https://' . rtrim((string) $config_base_url, '/') . '/agent/mit_phone_3cx_pop.php?number=' . rawurlencode($number);
    }
    foreach (['first_name', 'last_name', 'company'] as $field) {
        $contact[$field] = mb_substr(trim(preg_replace('/[\x00-\x1F\x7F]+/', ' ', $contact[$field])), 0, 60);
    }
    mysqli_query($GLOBALS['mysqli'], "UPDATE phone_systems SET phone_system_heard_at = NOW() WHERE phone_system_id = " . intval($system['phone_system_id']));
    return ['contact' => $contact];
}

/** A 3CX time ("2026-12-12T15:04:05Z", UTC) as a Unix time - 0 when it can't be read */
function mitPhone3cxTime(string $text): int
{
    $text = trim($text);
    if ($text === '') {
        return 0;
    }
    try {
        $when = new DateTime($text, new DateTimeZone('UTC'));
    } catch (Exception $e) {
        return 0;
    }
    return $when->getTimestamp();
}

/** Seconds from 3CX's talk time - "123", "00:02:03", "2:03", "00:02:03.4560000" */
function mitPhone3cxSeconds(array $in): int
{
    $seconds = trim((string) ($in['talk_seconds'] ?? ''));
    if ($seconds !== '' && preg_match('/^\d+([.,]\d+)?$/', $seconds)) {
        return (int) round((float) str_replace(',', '.', $seconds));
    }
    $duration = trim((string) ($in['duration'] ?? ''));
    if (preg_match('/^(?:(\d+)\.)?(\d{1,3}):(\d{2})(?::(\d{2}))?(?:[.,]\d+)?$/', $duration, $m)) {
        $days = intval($m[1] ?? 0);
        $total = isset($m[4]) && $m[4] !== '' ? intval($m[2]) * 3600 + intval($m[3]) * 60 + intval($m[4]) : intval($m[2]) * 60 + intval($m[3]);
        return $days * 86400 + $total;
    }
    return preg_match('/^\d+$/', $duration) ? intval($duration) : 0;
}

/**
 * A call 3CX journaled, as the call record ITFlow's phoneCallSave() takes (phoneCdrParse()'s shape). Inbound /
 * Missed = from the number to the extension, Outbound / Notanswered = from the extension to the number. The call
 * is kept once - its id is the system, number, extension, type and start, so a journal 3CX sends again puts it right.
 * Null when it isn't a call.
 */
function mitPhone3cxCdr(array $system, array $in): ?array
{
    $number = phoneNumber($in['number'] ?? '');
    $type = strtolower(trim((string) ($in['type'] ?? '')));
    if ($number === '' || !in_array($type, ['inbound', 'outbound', 'missed', 'notanswered'], true)) {
        return null;
    }
    $agent = phoneNumber($in['agent'] ?? '');
    $agent = phoneIsExtension($agent) ? $agent : '';
    $start = mitPhone3cxTime((string) ($in['start_utc'] ?? ''));
    $end = mitPhone3cxTime((string) ($in['end_utc'] ?? ''));
    $now = time();
    $talk = in_array($type, ['inbound', 'outbound'], true) ? max(0, mitPhone3cxSeconds($in)) : 0;
    if (!$end) {
        $end = $now;
    }
    if (!$start || $start > $end) {
        $start = max(0, $end - $talk);
    }
    // 3CX's total is the whole call; the talking is at its end
    $talk = min($talk, max(0, $end - $start)) ?: $talk;
    $inbound = in_array($type, ['inbound', 'missed'], true);
    $domain = mitPhone3cxDomain($system);

    return [
        'uuid' => '3cx-' . substr(hash('sha256', implode('|', [intval($system['phone_system_id']), $number, $agent, $type, gmdate('Y-m-d H:i:s', $start)])), 0, 40),
        'b_leg' => false,
        'domain' => $domain,
        'direction' => $inbound ? 'inbound' : 'outbound',
        'channel_direction' => $inbound ? 'inbound' : 'outbound',
        'caller_number' => $inbound ? $number : $agent,
        'caller_name' => '',
        'destination' => $inbound ? $agent : $number,
        'caller_destination' => '',
        'from_user' => $inbound ? '' : $agent,
        'answered_by' => $inbound ? $agent : '',
        'start' => $start,
        'answer' => $talk > 0 ? max($start, $end - $talk) : 0,
        'end' => $end,
        'duration' => max(0, $end - $start),
        'billsec' => $talk,
        'hangup_cause' => $talk > 0 ? 'NORMAL_CLEARING' : 'NO_ANSWER',
        'last_app' => '',
        'missed' => $type === 'missed',
        'voicemail' => false,
        'recording' => '',
    ];
}

/**
 * ITFlow's pop-up for the agent whose desk line took the call (Preferences > My desk phone, extension@the 3CX
 * domain) - the call's events as a desk phone would have sent them, at their times: ringing / dialled at the start,
 * answered, then ended or missed. phonePopCalls() shows it for a while after it ends, with Add to Ticket once the
 * call is kept. How many agents got it.
 */
function mitPhone3cxPop(array $system, array $cdr): int
{
    global $mysqli;
    $inbound = $cdr['direction'] === 'inbound';
    $line = $inbound ? $cdr['answered_by'] : $cdr['from_user'];
    $number = $inbound ? phoneNumber($cdr['caller_number']) : phoneNumber($cdr['destination']);
    $domain_name = mitPhone3cxDomain($system);
    if ($line === '' || $number === '' || phoneIsExtension($number)) {
        return 0;
    }
    $users = phoneUsersForLine($line, $domain_name);
    if (!$users) {
        return 0;
    }
    $domain = phoneDomain($system, $domain_name);
    $domain_client_id = intval($domain['phone_domain_client_id'] ?? 0);
    $who = phoneWho($number, $domain_client_id);
    $client_id = $domain_client_id && $domain_client_id !== intval($GLOBALS['config_internal_client_id'] ?? 0) ? $domain_client_id : ($who['client_id'] ?: $domain_client_id);
    $events = [[$inbound ? 'ringing' : 'outgoing', $cdr['start']]];
    if ($cdr['answer']) {
        $events[] = ['answered', $cdr['answer']];
    }
    $events[] = [$cdr['missed'] ? 'missed' : 'ended', $cdr['end']];
    $call = escapeSql($cdr['uuid']);
    $set = "phone_event_system_id = " . intval($system['phone_system_id']) . ", phone_event_domain_id = " . intval($domain['phone_domain_id'] ?? 0) . ",
        phone_event_line = '" . escapeSql($line) . "', phone_event_call = '$call', phone_event_number = '" . escapeSql($number) . "',
        phone_event_name = '', phone_event_contact_id = " . intval($who['contact_id']) . ", phone_event_client_id = $client_id";
    foreach ($users as $user_id) {
        // A journal sent again doesn't pop it twice
        $seen = mysqli_fetch_row(mysqli_query($mysqli, "SELECT 1 FROM phone_events WHERE phone_event_user_id = $user_id AND phone_event_call = '$call' LIMIT 1"));
        if ($seen) {
            continue;
        }
        foreach ($events as [$kind, $at]) {
            mysqli_query($mysqli, "INSERT INTO phone_events SET phone_event_user_id = $user_id, phone_event_kind = '$kind', phone_event_at = '" . date('Y-m-d H:i:s', $at) . "', $set");
        }
    }
    return count($users);
}

/** A call 3CX journaled - kept (Call records on) and popped up (ITFlow pop on). ['saved' => bool, 'why' => text] */
function mitPhone3cxCall(array $system, array $in): array
{
    $cdr = mitPhone3cxCdr($system, $in);
    if (!$cdr) {
        return ['saved' => false, 'why' => 'not a call', 'status' => 400];
    }
    $result = ['saved' => false, 'why' => 'call records are off', 'status' => 200];
    if (mitPhone3cxOn($system, 'calls')) {
        $result = phoneCallSave($system, $cdr) + ['status' => 200];
    } else {
        mysqli_query($GLOBALS['mysqli'], "UPDATE phone_systems SET phone_system_heard_at = NOW() WHERE phone_system_id = " . intval($system['phone_system_id']));
    }
    if (mitPhone3cxOn($system, 'itflow_pop') && !mitPhone3cxLiveFresh($system)) {
        $result['popped'] = mitPhone3cxPop($system, $cdr);
    }
    return $result;
}

/* ------------------------------------------------------------------ Live: 3CX's Call Control API */

/** A setting of one 3CX system - mit_settings phone3cx_<id>_<name> */
function mitPhone3cxSetting(array $system, string $name, $default = '')
{
    return function_exists('mitSetting') ? mitSetting('phone3cx_' . intval($system['phone_system_id']) . "_$name", $default) : $default;
}

function mitPhone3cxSetSetting(array $system, string $name, $value): void
{
    mitSetSetting('phone3cx_' . intval($system['phone_system_id']) . "_$name", (string) $value);
}

/** The API key made in 3CX (Integrations > API, Call Control Access) - ['client' => id, 'secret' => secret] or null */
function mitPhone3cxApiKey(array $system): ?array
{
    $client = trim((string) mitPhone3cxSetting($system, 'api_client'));
    $stored = (string) mitPhone3cxSetting($system, 'api_secret');
    $secret = $stored !== '' && function_exists('mitDecryptSecret') ? (string) mitDecryptSecret($stored) : '';
    return $client !== '' && $secret !== '' ? ['client' => $client, 'secret' => $secret] : null;
}

/** Whether ITFlow watches this system's calls live - on, Pop while ringing on, an API key and an address */
function mitPhone3cxLiveOn(array $system): bool
{
    return mitPhone3cxIs($system) && intval($system['phone_system_active'] ?? 0) === 1 && mitPhone3cxOn($system, 'live_pop')
        && phoneWebUrl($system) !== '' && mitPhone3cxApiKey($system) !== null;
}

/** Whether live watching read 3CX in the last MIT_PHONE_3CX_LIVE_FRESH_SECONDS - then it pops calls, not the call journal */
function mitPhone3cxLiveFresh(array $system): bool
{
    $at = intval(mitPhone3cxSetting($system, 'live_at', 0));
    return mitPhone3cxLiveOn($system) && $at > 0 && time() - $at <= MIT_PHONE_3CX_LIVE_FRESH_SECONDS;
}

/** A sign-in token for the API - kept (encrypted) until a minute before it runs out. Throws with why when 3CX says no */
function mitPhone3cxToken(array $system, bool $fresh = false): string
{
    $key = mitPhone3cxApiKey($system);
    if (!$key) {
        throw new Exception('No API key - add the one made in 3CX (Integrations > API) in this system\'s Edit window.');
    }
    if (!$fresh) {
        $kept = json_decode((string) mitDecryptSecret((string) mitPhone3cxSetting($system, 'token')), true);
        if (is_array($kept) && ($kept['token'] ?? '') !== '' && intval($kept['until'] ?? 0) > time() + 60 && ($kept['client'] ?? '') === $key['client']) {
            return (string) $kept['token'];
        }
    }
    $answer = mitHttp('POST', phoneWebUrl($system, '/connect/token'), ['Accept: application/json'],
        ['client_id' => $key['client'], 'client_secret' => $key['secret'], 'grant_type' => 'client_credentials'], 15);
    $token = (string) ($answer['json']['access_token'] ?? '');
    if ($answer['status'] !== 200 || $token === '') {
        throw new Exception($answer['status'] === 0
            ? '3CX could not be reached' . ($answer['error'] !== '' ? ' (' . $answer['error'] . ')' : '') . ' - can this server get to its address?'
            : "3CX turned the API key down (HTTP {$answer['status']}) - check the client ID and key, and that Call Control Access is ticked.");
    }
    mitPhone3cxSetSetting($system, 'token', mitEncryptSecret(json_encode(['token' => $token, 'client' => $key['client'],
        'until' => time() + max(120, intval($answer['json']['expires_in'] ?? 3600))])));
    return $token;
}

/** GET from the API - signed in again once when the token is turned down. The answer's JSON. Throws with why */
function mitPhone3cxApiGet(array $system, string $path): array
{
    foreach ([false, true] as $fresh) {
        $answer = mitHttp('GET', phoneWebUrl($system, $path), ['Authorization: Bearer ' . mitPhone3cxToken($system, $fresh), 'Accept: application/json'], null, 10);
        if ($answer['status'] === 401 && !$fresh) {
            continue;
        }
        if ($answer['status'] !== 200) {
            throw new Exception($answer['status'] === 0 ? '3CX could not be reached' . ($answer['error'] !== '' ? ' (' . $answer['error'] . ')' : '')
                : "3CX answered HTTP {$answer['status']} for $path" . ($answer['status'] === 403 ? ' - is Call Control Access ticked for the API key?' : ''));
        }
        if (!array_is_list($answer['json'])) {
            throw new Exception("3CX's answer for $path wasn't a list of extensions.");
        }
        return $answer['json'];
    }
    return [];
}

/**
 * The calls on the watched extensions now - [key "dn|callid" => [dn, callid, status ringing | dialing | connected, number, name]]. GET /callcontrol
 * lists each extension (dn) the API key watches with its participants: the other party (party_caller_id / _name) and how far the call is (status).
 */
function mitPhone3cxLiveCalls(array $system): array
{
    $calls = [];
    foreach (mitPhone3cxApiGet($system, '/callcontrol') as $dn_row) {
        $dn = phoneHookLine((string) ($dn_row['dn'] ?? ''));
        if ($dn === '' || !is_array($dn_row['participants'] ?? null)) {
            continue;
        }
        foreach ($dn_row['participants'] as $p) {
            $status = strtolower(trim((string) ($p['status'] ?? '')));
            $status = $status === 'connected' ? 'connected' : ($status === 'dialing' ? 'dialing' : ($status === 'ringing' ? 'ringing' : ''));
            $callid = (string) intval($p['callid'] ?? 0);
            if ($status === '' || $callid === '0') {
                continue;
            }
            $calls["$dn|$callid"] = ['dn' => $dn, 'callid' => $callid, 'status' => $status, 'number' => phoneNumber($p['party_caller_id'] ?? ''),
                'name' => mb_substr(trim(preg_replace('/[\x00-\x1F\x7F]+/', ' ', (string) ($p['party_caller_name'] ?? ''))), 0, 100)];
        }
    }
    return $calls;
}

/** One pop-up event for the agents whose desk line an extension is, now - as a desk phone would have sent it. How many agents */
function mitPhone3cxLiveEvent(array $system, array $call, string $kind): int
{
    global $mysqli;
    $number = $call['number'];
    if ($number === '' || phoneIsExtension($number)) {
        return 0;
    }
    $domain_name = mitPhone3cxDomain($system);
    $users = phoneUsersForLine($call['dn'], $domain_name);
    if (!$users) {
        return 0;
    }
    $domain = phoneDomain($system, $domain_name);
    $domain_client_id = intval($domain['phone_domain_client_id'] ?? 0);
    $who = phoneWho($number, $domain_client_id);
    $client_id = $domain_client_id && $domain_client_id !== intval($GLOBALS['config_internal_client_id'] ?? 0) ? $domain_client_id : ($who['client_id'] ?: $domain_client_id);
    $name = $call['name'] !== '' && phoneNumber($call['name']) !== $number ? $call['name'] : '';
    $set = "phone_event_system_id = " . intval($system['phone_system_id']) . ", phone_event_domain_id = " . intval($domain['phone_domain_id'] ?? 0) . ",
        phone_event_line = '" . escapeSql($call['dn']) . "', phone_event_kind = '" . escapeSql($kind) . "', phone_event_call = '" . escapeSql('3cxcc-' . $call['callid']) . "',
        phone_event_number = '" . escapeSql($number) . "', phone_event_name = '" . escapeSql($name) . "',
        phone_event_contact_id = " . intval($who['contact_id']) . ", phone_event_client_id = $client_id";
    foreach ($users as $user_id) {
        mysqli_query($mysqli, "INSERT INTO phone_events SET phone_event_user_id = $user_id, $set");
    }
    return count($users);
}

/**
 * One look at 3CX: what changed since the last look becomes pop-up events - a new call ringing (or dialled out), answered, ended (missed when it
 * only rang). The calls seen are kept in mit_settings (a watcher stops every few minutes; the next one carries on). How many events.
 */
function mitPhone3cxWatchOnce(array $system): int
{
    $now = mitPhone3cxLiveCalls($system);
    $before = json_decode((string) mitPhone3cxSetting($system, 'live', '[]'), true);
    $before = is_array($before) ? $before : [];
    $events = 0;
    foreach ($now as $key => $call) {
        $was = $before[$key] ?? null;
        if (!$was) {
            $events += mitPhone3cxLiveEvent($system, $call, $call['status'] === 'dialing' ? 'outgoing' : 'ringing');
            if ($call['status'] === 'connected') {
                $events += mitPhone3cxLiveEvent($system, $call, 'answered');
            }
            $now[$key]['answered'] = $call['status'] === 'connected';
            continue;
        }
        $now[$key]['answered'] = !empty($was['answered']) || $call['status'] === 'connected';
        if ($call['status'] === 'connected' && empty($was['answered'])) {
            $events += mitPhone3cxLiveEvent($system, $call, 'answered');
        }
        if ($now[$key]['number'] === '' && ($was['number'] ?? '') !== '') {
            $now[$key]['number'] = $was['number'];
        }
    }
    foreach (array_diff_key($before, $now) as $call) {
        $events += mitPhone3cxLiveEvent($system, $call, empty($call['answered']) && ($call['status'] ?? '') === 'ringing' ? 'missed' : 'ended');
    }
    if ($now !== $before) {
        mitPhone3cxSetSetting($system, 'live', json_encode($now));
    }
    mitPhone3cxSetSetting($system, 'live_at', time());
    if ((string) mitPhone3cxSetting($system, 'live_error') !== '') {
        mitPhone3cxSetSetting($system, 'live_error', '');
    }
    return $events;
}

/** The 3CX systems to watch now */
function mitPhone3cxLiveSystems(): array
{
    global $mysqli;
    if (!phoneTablesReady()) {
        return [];
    }
    $systems = [];
    $sql = mysqli_query($mysqli, "SELECT * FROM phone_systems WHERE phone_system_kind = '" . MIT_PHONE_3CX_KIND . "' AND phone_system_active = 1");
    while ($row = mysqli_fetch_assoc($sql)) {
        if (mitPhone3cxLiveOn($row)) {
            $systems[] = $row;
        }
    }
    return $systems;
}

/**
 * Watch for $seconds: every MIT_PHONE_3CX_POLL_SECONDS each live system is read (mitPhone3cxWatchOnce); a system that fails says why in
 * phone3cx_<id>_live_error and is tried again after 30 s. One watcher at a time (the 'phone3cx_watch' lock). A line saying what it did.
 */
function mitPhone3cxWatchRun(int $seconds): string
{
    if (!mitLock('phone3cx_watch', 0)) {
        return 'Another watcher is running';
    }
    $end = time() + max(1, $seconds);
    $events = 0;
    $reads = 0;
    $resting = [];
    $systems = [];
    $listed = 0;
    try {
        while (true) {
            if (time() - $listed >= 30) {
                mitSettingsCacheRef(true); // switches / keys changed in Admin since
                $systems = mitPhone3cxLiveSystems();
                $listed = time();
            }
            if (!$systems) {
                break;
            }
            foreach ($systems as $system) {
                $id = intval($system['phone_system_id']);
                if (($resting[$id] ?? 0) > time()) {
                    continue;
                }
                try {
                    $events += mitPhone3cxWatchOnce($system);
                    $reads++;
                } catch (Throwable $e) {
                    mitPhone3cxSetSetting($system, 'live_error', mb_substr($e->getMessage(), 0, 300));
                    $resting[$id] = time() + 30;
                }
            }
            if (time() + MIT_PHONE_3CX_POLL_SECONDS > $end) {
                break;
            }
            sleep(MIT_PHONE_3CX_POLL_SECONDS);
        }
    } finally {
        mitUnlock('phone3cx_watch');
    }
    return $systems || $reads ? "3CX: $reads look(s), $events pop-up event(s)" : '3CX: nothing to watch';
}

/**
 * From the 3CX Live Calls cron job (every minute): start a background watcher (scripts/mit_3cx_watch_worker.php, MIT_PHONE_3CX_WATCH_SECONDS)
 * unless one is running - ITFlow's cron runs its jobs one after another, so the watching can't happen in the job. Without exec it watches for
 * 50 s in the job. A line saying what happened.
 */
function mitPhone3cxWatchInBackground(): string
{
    if (!mitPhone3cxLiveSystems()) {
        return '3CX: nothing to watch';
    }
    if (!mitLock('phone3cx_watch', 0)) {
        return '3CX: watching (still running)';
    }
    mitUnlock('phone3cx_watch');
    $disabled = array_map('trim', explode(',', (string) ini_get('disable_functions')));
    $script = realpath(__DIR__ . '/../scripts/mit_3cx_watch_worker.php');
    if (!function_exists('exec') || in_array('exec', $disabled, true) || php_sapi_name() !== 'cli' || $script === false) {
        return mitPhone3cxWatchRun(50);
    }
    exec('nohup ' . escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($script) . ' > /dev/null 2>&1 &');
    return '3CX: watching started';
}

/** Test the API key from the Setup window - a sentence saying what 3CX answered. [ok, text] */
function mitPhone3cxApiTest(array $system): array
{
    try {
        mitPhone3cxToken($system, true);
        $dns = [];
        foreach (mitPhone3cxApiGet($system, '/callcontrol') as $row) {
            if (($row['dn'] ?? '') !== '') {
                $dns[] = (string) $row['dn'];
            }
        }
    } catch (Throwable $e) {
        return [false, $e->getMessage()];
    }
    if (!$dns) {
        return [true, 'Signed in, but the API key watches no extensions - add your agents\' extensions to it in 3CX (Integrations > API).'];
    }
    return [true, 'Signed in - watching ' . count($dns) . ' extension' . (count($dns) === 1 ? '' : 's') . ': ' . implode(', ', array_slice($dns, 0, 20)) . (count($dns) > 20 ? ' ...' : '') . '.'];
}

/** The live watching's state for the Setup window - [state on | off | no_key | working | waiting | failing, text] */
function mitPhone3cxLiveState(array $system): array
{
    if (!mitPhone3cxOn($system, 'live_pop')) {
        return ['off', 'Pop while ringing is off.'];
    }
    if (!mitPhone3cxApiKey($system)) {
        return ['no_key', 'Add the API key made in 3CX to this system (Edit) to pop calls up while they ring.'];
    }
    if (phoneWebUrl($system) === '') {
        return ['no_key', 'Give this system its address (Edit) - ITFlow reads the calls from there.'];
    }
    $error = (string) mitPhone3cxSetting($system, 'live_error');
    if ($error !== '') {
        return ['failing', $error];
    }
    if (mitPhone3cxLiveFresh($system)) {
        return ['working', 'Watching - last read ' . timeAgo(date('Y-m-d H:i:s', intval(mitPhone3cxSetting($system, 'live_at', 0)))) . '.'];
    }
    return ['waiting', 'Not read yet - the 3CX Live Calls cron job starts watching within a minute.'];
}

/* ------------------------------------------------------------------ Admin */

/** The switches in a 3CX system's Edit window - one line in admin/modals/phone/phone_system_edit.php. HTML ('' for other kinds) */
function mitPhone3cxEditFields(?array $system): string
{
    if (!mitPhone3cxIs($system)) {
        return '';
    }
    $html = '<div class="mb-3" data-mit-phone-3cx-switches><input type="hidden" name="mit_3cx_present" value="1"><div class="form-label fw-semibold">What it does</div>';
    foreach (MIT_PHONE_3CX_FEATURES as $key => [$label, $help]) {
        $id = 'mit3cx_' . $key;
        $html .= '<div class="form-check form-switch mb-1"><input type="checkbox" class="form-check-input" name="mit_3cx[' . $key . ']" value="1" id="' . $id . '"'
            . ' data-mit-phone-3cx-switch="' . $key . '"' . (mitPhone3cxOn($system, $key) ? ' checked' : '') . '>'
            . '<label class="form-check-label" for="' . $id . '">' . escapeHtml($label) . '</label>'
            . '<div class="form-text mt-0">' . escapeHtml($help) . '</div></div>';
    }
    $html .= '<div class="form-text">Turning one off here is enough - the template in 3CX stays as it is.</div></div>';
    // The Call Control API key for Pop while ringing (3CX Enterprise)
    $client = (string) mitPhone3cxSetting($system, 'api_client');
    $has_secret = (string) mitPhone3cxSetting($system, 'api_secret') !== '';
    $html .= '<div class="mb-3" data-mit-phone-3cx-api><div class="form-label fw-semibold">API key (for Pop while ringing)</div>'
        . '<div class="form-text mt-0 mb-2">In 3CX\'s admin console: Integrations &gt; API &gt; Add, tick Call Control Access and add your agents\' extensions. 3CX shows the key once.</div>'
        . '<div class="input-group mb-2"><span class="input-group-text"><i class="fas fa-fw fa-id-badge"></i></span>'
        . '<input type="text" class="form-control" name="mit_3cx_api_client" maxlength="100" spellcheck="false" autocomplete="off" placeholder="Client ID" value="' . escapeHtml($client) . '"></div>'
        . '<div class="input-group"><span class="input-group-text"><i class="fas fa-fw fa-key"></i></span>'
        . '<input type="password" class="form-control" name="mit_3cx_api_secret" maxlength="500" autocomplete="new-password" placeholder="' . ($has_secret ? 'Kept - type a new one to change it' : 'API key') . '"></div>'
        . ($has_secret ? '<div class="form-check mt-2"><input type="checkbox" class="form-check-input" name="mit_3cx_api_forget" value="1" id="mit3cxApiForget"><label class="form-check-label" for="mit3cxApiForget">Forget the API key</label></div>' : '')
        . '</div>';
    return $html;
}

/** Save those switches - one line in admin/post/phone.php save_phone_system. The lines that changed, for the audit log */
function mitPhone3cxEditSave(?array $system, array $post): array
{
    if (!mitPhone3cxIs($system) || empty($post['mit_3cx_present']) || !function_exists('mitSetSetting')) {
        return [];
    }
    $lines = [];
    $given = (array) ($post['mit_3cx'] ?? []);
    foreach (MIT_PHONE_3CX_FEATURES as $key => [$label]) {
        $on = !empty($given[$key]);
        if ($on !== mitPhone3cxOn($system, $key)) {
            mitSetSetting('phone3cx_' . intval($system['phone_system_id']) . "_$key", $on ? '1' : '0');
            $lines[] = strtolower($label) . ($on ? ' on' : ' off');
        }
    }
    // The API key - the secret encrypted, never written to the audit log
    $client = mb_substr(trim((string) ($post['mit_3cx_api_client'] ?? '')), 0, 100);
    $secret = trim((string) ($post['mit_3cx_api_secret'] ?? ''));
    $forget = !empty($post['mit_3cx_api_forget']);
    if ($client !== (string) mitPhone3cxSetting($system, 'api_client')) {
        mitPhone3cxSetSetting($system, 'api_client', $client);
        $lines[] = 'API client ID ' . ($client === '' ? 'removed' : 'set to ' . $client);
    }
    if ($forget || ($client === '' && (string) mitPhone3cxSetting($system, 'api_secret') !== '')) {
        mitPhone3cxSetSetting($system, 'api_secret', '');
        mitPhone3cxSetSetting($system, 'token', '');
        mitPhone3cxSetSetting($system, 'live', '');
        $lines[] = 'API key forgotten';
    } elseif ($secret !== '') {
        mitPhone3cxSetSetting($system, 'api_secret', mitEncryptSecret(mb_substr($secret, 0, 500)));
        mitPhone3cxSetSetting($system, 'token', '');
        mitPhone3cxSetSetting($system, 'live_error', '');
        $lines[] = 'API key changed';
    }
    return $lines;
}

/** A 3CX system's Setup window in place of ITFlow's FusionPBX one - one line in admin/modals/phone/phone_system_setup.php */
function mitPhone3cxSetupFile(array $system): string
{
    return mitPhone3cxIs($system) ? dirname(__DIR__) . '/admin/modals/mit_phone_3cx/setup.php' : '';
}
