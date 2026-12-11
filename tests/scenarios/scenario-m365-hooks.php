<?php
/*
 * Our Microsoft 365 hook inside ITFlow's own functions: httpFormPost signs ITFlow's mail token requests with our app's certificate
 * (functions/request.php - the Microsoft stand-in refuses the placeholder secret). Needs the stand-in and our app. (Outlook busy times and
 * booking emails without the .ics are ITFlow's Calendar Sync since 26.12.9 - ours went; scenario-calendar-sync-cert covers our part of it.)
 */
require __DIR__ . '/bootstrap.php';

$app = function_exists('mitM365App') ? mitM365App() : null;
if (!$app || strpos(MIT_M365_LOGIN, '127.0.0.1') === false) {
    echo "  skip - no Microsoft 365 app on the stand-in here\n";
    exit(0);
}

// 1. ITFlow's own token request with our app's id and the placeholder secret: signed with the certificate on the way out
$tenant = (string) mitSetting('m365_tenant_id', '');
$token = httpFormPost(MIT_M365_LOGIN . '/' . rawurlencode($tenant) . '/oauth2/v2.0/token', [
    'client_id' => $app['client_id'], 'client_secret' => MIT_M365_CERT_SECRET, 'grant_type' => 'client_credentials', 'scope' => 'https://graph.microsoft.com/.default',
]);
scenarioCheck('httpFormPost: the certificate signs the token request (' . substr((string) ($token['body'] ?? $token['error'] ?? ''), 0, 120) . ')', $token['ok'], true);

scenarioCleanup();
exit($GLOBALS['mit_scenario_failed'] ? 1 : 0);
