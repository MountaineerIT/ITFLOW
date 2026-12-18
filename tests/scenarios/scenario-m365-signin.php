<?php
/*
 * "Sign in with Microsoft" set up automatically (functions/mit_m365_signin.php, 26.12.5.2): an admin's device-code sign-in makes a
 * sign-in-only app in the tenant (single tenant, ITFlow's sign-in addresses, Graph openid / profile / email / User.Read approved for the
 * organization, ITFlow's certificate - no secret) and the Microsoft 365 identity provider (on, agents, the verified domains, not
 * required, the certificate marker as its secret). The marker reaches Microsoft as a signed client assertion through our line in
 * ITFlow's identityProviderIdentity (mitMicrosoftTokenFields) - the stand-in refuses it as a secret. Renewing the certificate moves the
 * sign-in app to the new one too; Remove turns the provider off; a provider made by hand is taken over, keeping its settings. Needs the
 * Microsoft stand-in and ITFlow's Microsoft 365 app on it.
 */
require __DIR__ . '/bootstrap.php';

$main = function_exists('mitM365App') ? mitM365App() : null;
if (!$main || strpos(MIT_M365_LOGIN, '127.0.0.1') === false || !function_exists('mitM365ProvisionSignIn') || !identityProvidersReady()) {
    echo "  skip - no Microsoft 365 app on the stand-in here\n";
    exit(0);
}
if (mitM365SignInApp()) {
    echo "  skip - this install already has a sign-in app set up\n";
    exit(0);
}
$tenant = (string) $main['tenant_id'];
$token_url = MIT_M365_LOGIN . '/' . rawurlencode($tenant) . '/oauth2/v2.0/token';
$mock = function ($path) {
    return json_decode((string) @file_get_contents('http://127.0.0.1:8765' . $path), true);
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
            return ['app' => $app, 'state' => $state];
        }
    }
    return ['app' => null, 'state' => $state];
};
// Signing in as ITFlow's sign-in page does: a code from Microsoft's sign-in page, swapped server to server with the provider's secret
$sign_in = function (array $provider, $hooked = true) use ($token_url) {
    $redirect = identityProviderRedirectUri($provider);
    $page = mitHttp('GET', MIT_M365_LOGIN . '/' . rawurlencode($provider['identity_provider_tenant']) . '/oauth2/v2.0/authorize?' . http_build_query([
        'client_id' => $provider['identity_provider_client_id'], 'redirect_uri' => $redirect, 'response_type' => 'code',
        'scope' => 'openid profile email User.Read', 'login_hint' => 'admin@mountaineerit.test', 'state' => 'x']));
    preg_match('/data-code="([^"]+)"/', (string) ($page['body'] ?? ''), $m);
    $fields = ['grant_type' => 'authorization_code', 'code' => $m[1] ?? '', 'redirect_uri' => $redirect,
        'client_id' => (string) $provider['identity_provider_client_id'], 'client_secret' => identityProviderSecret($provider)];
    if ($hooked) {
        $fields = mitMicrosoftTokenFields($token_url, $fields);
    }
    $token = mitHttp('POST', $token_url, [], $fields);
    $access = (string) ($token['json']['access_token'] ?? '');
    if ($access === '') {
        return '';
    }
    $me = mitGraph('GET', '/me', $access);
    return (string) ($me['json']['userPrincipalName'] ?? '');
};

$before_ids = array_map('intval', scenarioColumn("SELECT identity_provider_id FROM identity_providers"));
$made_apps = [];
$hand_id = 0;
try {
    // 1. Set it up with no Microsoft provider here: one is added
    $existing_ms = scenarioColumn("SELECT identity_provider_id FROM identity_providers WHERE identity_provider_kind = 'microsoft'");
    $parked = [];
    foreach ($existing_ms as $id) {
        // Out of the way for the run (kind changed back at the end)
        mysqli_query($mysqli, "UPDATE identity_providers SET identity_provider_kind = 'zz_parked' WHERE identity_provider_id = " . intval($id));
        $parked[] = intval($id);
    }
    $result = mitM365ProvisionSignIn($admin_token(), 'Scenario');
    $app = mitM365SignInApp();
    $made_apps[] = $app['object_id'];
    $provider = identityProviderRow($result['provider_id']);
    scenarioCheck('a new identity provider was added', $result['created'], true);
    scenarioCheck('it is on, for agents only, not required', [intval($provider['identity_provider_enabled']), intval($provider['identity_provider_agents']),
        intval($provider['identity_provider_contacts']), intval($provider['identity_provider_required'])], [1, 1, 0, 0]);
    scenarioCheck('it lists the verified domains, not *.onmicrosoft.com', $provider['identity_provider_domains'], 'mountaineerit.test');
    scenarioCheck('it uses the new app in this tenant', [$provider['identity_provider_client_id'], $provider['identity_provider_tenant']], [$app['client_id'], strtolower($tenant)]);
    scenarioCheck('its secret is the certificate marker, sealed', [identityProviderSecret($provider), $provider['identity_provider_client_secret'] !== MIT_M365_CERT_SECRET], [MIT_M365_CERT_SECRET, true]);
    scenarioCheck('mitM365SignInProvider finds it', intval(mitM365SignInProvider()['identity_provider_id'] ?? 0), intval($result['provider_id']));

    // 2. The app in Microsoft: single tenant, ITFlow's sign-in addresses, four permissions approved for everyone, the certificate
    ['app' => $remote, 'state' => $state] = $mock_app($app['client_id']);
    scenarioCheck('the app is in the tenant', (bool) $remote, true);
    scenarioCheck('it sends people back to ITFlow\'s sign-in page', in_array(identityProviderRedirectUri(['identity_provider_redirect_path' => '/login_provider.php']), $remote['web']['redirectUris'] ?? [], true), true);
    scenarioCheck('it asks for four Graph permissions only', count($remote['requiredResourceAccess'][0]['resourceAccess'] ?? []) . ' on ' . count($remote['requiredResourceAccess'] ?? []), '4 on 1');
    scenarioCheck('it has a certificate and no secret', [count($remote['keyCredentials'] ?? []), count($remote['passwordCredentials'] ?? [])], [1, 0]);
    $sp_id = '';
    foreach ($state['servicePrincipals'] as $row) {
        $sp_id = $row['appId'] === $app['client_id'] ? $row['id'] : $sp_id;
    }
    $grant = array_values(array_filter($state['grants'], function ($g) use ($sp_id) { return $g['clientId'] === $sp_id && $g['consentType'] === 'AllPrincipals'; }));
    scenarioCheck('approved for the whole organization', $grant[0]['scope'] ?? '', 'openid profile email User.Read');

    // 3. A second setup is refused
    $again = '';
    try {
        mitM365ProvisionSignIn($admin_token(), 'Scenario');
    } catch (Throwable $e) {
        $again = $e->getMessage();
    }
    scenarioCheck('a second setup is refused', stripos($again, 'already set up') !== false, true);

    // 4. Signing in: the marker goes as a signed assertion (our line in identityProviderIdentity); as a plain secret Microsoft refuses it
    scenarioCheck('signing in works and says who it is', $sign_in($provider), 'admin@mountaineerit.test');
    scenarioCheck('without the certificate the marker is refused', $sign_in($provider, false), '');
    $source = (string) file_get_contents(__DIR__ . '/../../functions/identity_provider.php');
    scenarioCheck('identityProviderIdentity passes its fields through mitMicrosoftTokenFields', strpos($source, "\$fields = mitMicrosoftTokenFields(\$endpoints['token'], \$fields)") !== false, true);

    // 5. A new certificate goes on the sign-in app too, the old one comes off, and signing in still works
    $old_key = (string) mitSetting('m365_signin_cert_key_id', '');
    $old_main = ['id' => (string) mitSetting('m365_cert_key_id', ''), 'pem' => (string) mitSetting('m365_cert_pem', '')];
    mitM365RenewCertificate();
    // The stand-in is shared by the test install and its copies (made from it, so the same certificate): put the main app's old key back on
    // the stand-in, or every other install signing with it is refused from here on (renewal took it off - as it should on a real tenant)
    if ($old_main['id'] !== '' && $old_main['pem'] !== '') {
        $lock = fopen('/srv/mockms/state.json.lock', 'c');
        flock($lock, LOCK_EX);
        $shared = json_decode((string) file_get_contents('/srv/mockms/state.json'), true);
        $der = base64_encode((string) base64_decode(preg_replace('/-----[^-]+-----|\\s/', '', $old_main['pem'])));
        foreach ($shared['apps'] ?? [] as $i => $shared_app) {
            if (($shared_app['appId'] ?? '') === (string) ($main['client_id'] ?? '') && !in_array($der, array_column($shared_app['keyCredentials'] ?? [], 'key'), true)) {
                $shared['apps'][$i]['keyCredentials'][] = ['keyId' => $old_main['id'], 'key' => $der, 'displayName' => 'kept for other installs (scenario)'];
            }
        }
        file_put_contents('/srv/mockms/state.json.tmp', json_encode($shared));
        @chmod('/srv/mockms/state.json.tmp', 0666);
        rename('/srv/mockms/state.json.tmp', '/srv/mockms/state.json');
        flock($lock, LOCK_UN);
        ['app' => $main_remote] = $mock_app((string) $main['client_id']);
        scenarioCheck('the old certificate stays on the shared stand-in for the other test installs', in_array($der, array_column($main_remote['keyCredentials'] ?? [], 'key'), true), true);
    }
    ['app' => $remote] = $mock_app($app['client_id']);
    $new_key = (string) mitSetting('m365_signin_cert_key_id', '');
    scenarioCheck('renewal gave the sign-in app the new certificate', $new_key !== '' && $new_key !== $old_key, true);
    scenarioCheck('and took the old one off', array_column($remote['keyCredentials'] ?? [], 'keyId'), [$new_key]);
    scenarioCheck('signing in works after the renewal', $sign_in(identityProviderRow($result['provider_id'])), 'admin@mountaineerit.test');

    // 6. Remove: the provider is turned off and not required, the app forgotten here
    mysqli_query($mysqli, "UPDATE identity_providers SET identity_provider_required = 1 WHERE identity_provider_id = " . intval($result['provider_id']));
    $name = mitM365SignInForget();
    $after = identityProviderRow($result['provider_id']);
    scenarioCheck('Remove names the provider', $name, 'Microsoft 365');
    scenarioCheck('Remove turns it off and not required', [intval($after['identity_provider_enabled']), intval($after['identity_provider_required'])], [0, 0]);
    scenarioCheck('Remove forgets the app here', mitM365SignInApp(), null);
    mysqli_query($mysqli, "DELETE FROM identity_providers WHERE identity_provider_id = " . intval($result['provider_id']));

    // 7. A provider made by hand is taken over: it keeps its name, who it signs in, domains and required
    mysqli_query($mysqli, "INSERT INTO identity_providers SET identity_provider_kind = 'microsoft', identity_provider_name = 'ZZ Office login',
        identity_provider_enabled = 1, identity_provider_agents = 1, identity_provider_contacts = 1, identity_provider_domains = 'zz.example.com',
        identity_provider_client_id = '11111111-2222-3333-4444-555555555555', identity_provider_client_secret = '" . escapeSql(identityProviderSecretSeal('old-secret')) . "'");
    $hand_id = intval(mysqli_insert_id($mysqli));
    $taken = mitM365ProvisionSignIn($admin_token(), 'Scenario');
    $made_apps[] = mitM365SignInApp()['object_id'];
    $hand = identityProviderRow($hand_id);
    scenarioCheck('the hand-made provider is taken over, not a second one added', [$taken['created'], intval($taken['provider_id'])], [false, $hand_id]);
    scenarioCheck('it keeps its name, contacts and domains', [$hand['identity_provider_name'], intval($hand['identity_provider_contacts']), $hand['identity_provider_domains']],
        ['ZZ Office login', 1, 'zz.example.com']);
    scenarioCheck('it now signs in with the new app and the certificate', [$hand['identity_provider_client_id'], identityProviderSecret($hand)], [mitM365SignInApp()['client_id'], MIT_M365_CERT_SECRET]);
    mitM365SignInForget();
} catch (Throwable $e) {
    scenarioCheck('ran without an error', $e->getMessage(), '');
} finally {
    if (function_exists('mitM365SignInApp') && mitM365SignInApp()) {
        mitDeleteSettings('m365_signin_');
    }
    $token = $admin_token();
    foreach ($made_apps as $object_id) {
        if ($object_id !== '' && $token !== '') {
            mitGraph('DELETE', '/applications/' . rawurlencode($object_id), $token);
        }
    }
    $keep = $before_ids ? implode(',', $before_ids) : '0';
    mysqli_query($mysqli, "DELETE FROM identity_providers WHERE identity_provider_id NOT IN ($keep)");
    foreach ($parked ?? [] as $id) {
        mysqli_query($mysqli, "UPDATE identity_providers SET identity_provider_kind = 'microsoft' WHERE identity_provider_id = $id");
    }
    scenarioCleanup();
}
exit($GLOBALS['mit_scenario_failed'] ? 1 : 0);
