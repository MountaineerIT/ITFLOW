<?php
/*
 * ITFlow's Calendar Sync (26.12.9 - functions/calendar_sync*.php) on our calendar-only Microsoft 365 app: once the app has Calendar Sync's
 * sign-in address (MIT_M365_CAL_PERMISSIONS_VERSION 3), mitM365CalendarSyncAdopt fills Calendar Sync's app settings - tenant, our calendar
 * app's client id, the certificate marker as its secret (sealed as ITFlow seals it). ITFlow's own token request then reaches Microsoft as a
 * signed client assertion through our line in calendarSyncMicrosoftTokenCall (mitMicrosoftTokenFields) - the stand-in refuses the marker
 * as a secret, so a sign-in only works with the line there. An app an admin typed in on Calendar Sync's page is left alone. Needs the
 * Microsoft stand-in and ITFlow's Microsoft 365 app on it; puts Calendar Sync's settings and our calendar app's back as they were.
 */
require __DIR__ . '/bootstrap.php';

$main = function_exists('mitM365App') ? mitM365App() : null;
if (!$main || strpos(MIT_M365_LOGIN, '127.0.0.1') === false || !function_exists('mitM365CalendarSyncAdopt') || !function_exists('calendarSyncMicrosoftTokenCall')) {
    echo "  skip - no Microsoft 365 app on the stand-in here\n";
    exit(0);
}

$settings = function () use ($mysqli) {
    return mysqli_fetch_assoc(mysqli_query($mysqli, "SELECT config_calendar_sync_microsoft_tenant AS tenant, config_calendar_sync_microsoft_client_id AS client_id,
        config_calendar_sync_microsoft_client_secret AS secret FROM settings WHERE company_id = 1"));
};
$admin_token = function () {
    $start = mitM365DeviceCodeStart();
    $poll = mitM365DeviceCodePoll($start['device_code'] ?? '');
    return (string) ($poll['token'] ?? '');
};
$mock_app = function ($client_id) {
    $state = json_decode((string) @file_get_contents('/srv/mockms/state.json'), true) ?: [];
    foreach ($state['apps'] ?? [] as $app) {
        if ($app['appId'] === $client_id) {
            return $app;
        }
    }
    return null;
};
// A code from Microsoft's sign-in page for the calendar app, to Calendar Sync's return address
$code_for = function ($client_id, $tenant) {
    $page = mitHttp('GET', MIT_M365_LOGIN . '/' . rawurlencode($tenant) . '/oauth2/v2.0/authorize?' . http_build_query([
        'client_id' => $client_id, 'redirect_uri' => calendarSyncReturnUrl(), 'response_type' => 'code',
        'scope' => CALENDAR_SYNC_MICROSOFT_SCOPES, 'login_hint' => 'admin@mountaineerit.test', 'state' => 'x']));
    preg_match('/data-code="([^"]+)"/', (string) ($page['body'] ?? ''), $m);
    return $m[1] ?? '';
};

$before = $settings();
$kept = [];
foreach (['m365_cal_client_id', 'm365_cal_object_id', 'm365_cal_permissions_version'] as $name) {
    $kept[$name] = mitSetting($name, null);
}
$made_app = '';
try {
    // 1. The calendar app with Calendar Sync's address - made, or brought up to version 3
    mysqli_query($mysqli, "UPDATE settings SET config_calendar_sync_microsoft_tenant = '', config_calendar_sync_microsoft_client_id = '',
        config_calendar_sync_microsoft_client_secret = NULL WHERE company_id = 1");
    if (!mitM365CalendarApp()) {
        $calendar = mitM365ProvisionCalendar($admin_token());
        $made_app = $calendar['object_id'];
    } else {
        mitSetSetting('m365_cal_permissions_version', 2);
        scenarioCheck('a version 2 calendar app is not used for Calendar Sync', mitM365CalendarSyncAdopt(), false);
        scenarioCheck('... Calendar Sync still has no app', trim((string) $settings()['client_id']), '');
        $calendar = mitM365UpdateCalendarPermissions($admin_token());
    }
    scenarioCheck('the calendar app is at version 3', intval(mitM365CalendarApp()['permissions_version']), MIT_M365_CAL_PERMISSIONS_VERSION);
    $registered = $mock_app($calendar['client_id']);
    scenarioCheck("Calendar Sync's return address is registered on the app", in_array(calendarSyncReturnUrl(), $registered['web']['redirectUris'] ?? [], true), true);

    // 2. Calendar Sync uses it: tenant, client id, the marker sealed
    $now = $settings();
    scenarioCheck('Calendar Sync has the calendar app', [$now['tenant'], $now['client_id']], [$main['tenant_id'], $calendar['client_id']]);
    scenarioCheck('its secret is the certificate marker, sealed', [calendarSyncSecret($now['secret']), $now['secret'] !== MIT_M365_CERT_SECRET], [MIT_M365_CERT_SECRET, true]);
    scenarioCheck('mitM365CalendarSyncOurs says so', mitM365CalendarSyncOurs(), true);

    // 3. ITFlow's own token request signs in (the stand-in only takes the certificate's assertion)
    $response = calendarSyncMicrosoftTokenCall(['grant_type' => 'authorization_code', 'code' => $code_for($calendar['client_id'], $main['tenant_id']),
        'redirect_uri' => calendarSyncReturnUrl()]);
    scenarioCheck("ITFlow's Calendar Sync token request gets a token", !empty($response['json']['access_token']), true);
    scenarioCheck('... and a refresh token to keep', !empty($response['json']['refresh_token']), true);
    // Without our line the marker goes as a secret - refused
    $raw = calendarSyncHttp('POST', CALENDAR_SYNC_MICROSOFT_LOGIN . '/' . rawurlencode($main['tenant_id']) . '/oauth2/v2.0/token', ['Accept: application/json'],
        ['grant_type' => 'authorization_code', 'code' => $code_for($calendar['client_id'], $main['tenant_id']), 'redirect_uri' => calendarSyncReturnUrl(),
        'client_id' => $calendar['client_id'], 'client_secret' => MIT_M365_CERT_SECRET, 'scope' => CALENDAR_SYNC_MICROSOFT_SCOPES]);
    scenarioCheck('the marker sent as a secret is refused', empty($raw['json']['access_token']), true);

    // 4. An app typed in on Calendar Sync's page is left alone
    mysqli_query($mysqli, "UPDATE settings SET config_calendar_sync_microsoft_client_id = 'hand-made-app', config_calendar_sync_microsoft_client_secret = '"
        . mysqli_real_escape_string($mysqli, calendarSyncSeal('a-secret')) . "' WHERE company_id = 1");
    scenarioCheck("an admin's own app is not taken over", [mitM365CalendarSyncAdopt(), $settings()['client_id']], [false, 'hand-made-app']);
    scenarioCheck('... and it is not ours', mitM365CalendarSyncOurs(), false);
} finally {
    if ($made_app !== '') {
        mitHttp('DELETE', MIT_M365_GRAPH . '/applications/' . rawurlencode($made_app), ['Authorization: Bearer ' . $admin_token()]);
    }
    foreach ($kept as $name => $value) {
        $value === null ? mitDeleteSetting($name) : mitSetSetting($name, $value);
    }
    mysqli_query($mysqli, "UPDATE settings SET config_calendar_sync_microsoft_tenant = '" . mysqli_real_escape_string($mysqli, (string) $before['tenant']) . "',
        config_calendar_sync_microsoft_client_id = '" . mysqli_real_escape_string($mysqli, (string) $before['client_id']) . "',
        config_calendar_sync_microsoft_client_secret = " . ($before['secret'] === null ? 'NULL' : "'" . mysqli_real_escape_string($mysqli, $before['secret']) . "'") . " WHERE company_id = 1");
}
scenarioCleanup();
exit($GLOBALS['mit_scenario_failed'] ? 1 : 0);
