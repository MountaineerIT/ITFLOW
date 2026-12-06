<?php

/*
 * Mountaineer IT - "Sign in with Microsoft" set up in one go (Dec 2026, the user's request: like the mail app).
 *
 * ITFlow 26.12.4's Identity Providers (functions/identity_provider.php) sign agents in with a Microsoft Entra app
 * someone registers by hand - client ID, a client secret that runs out, tenant. Here an admin signs in once with a
 * code (the same device-code sign-in as the mail app, functions/mit_m365.php) and ITFlow:
 *  - makes a sign-in-only app in the tenant (MIT_M365_SIGNIN_APP_NAME: single tenant, the redirect addresses of
 *    login_provider.php and client/login_microsoft.php, Microsoft Graph openid / profile / email / User.Read -
 *    nothing else), approved for the whole organization so nobody is asked to consent;
 *  - signs it in with the mail app's certificate, not a secret: the provider's secret is the certificate marker
 *    (MIT_M365_CERT_SECRET, sealed as ITFlow keeps secrets) and mitMicrosoftTokenFields - one line in ITFlow's
 *    identityProviderIdentity - swaps it for a signed client assertion; mitM365RenewCertificate adds the new
 *    certificate to this app too, so nothing runs out;
 *  - adds (or takes over) the Microsoft 365 identity provider: on, agents only, the tenant's verified domains,
 *    not required - Admin > Identity Providers' own window decides the rest (required after one good sign-in).
 * Settings: mit_settings m365_signin_client_id / _object_id / _cert_key_id / _created_at / _created_by.
 * Moving to stock ITFlow: the marker is no secret there - type a client secret into the provider (DEPLOYMENT.md).
 */

const MIT_M365_SIGNIN_APP_NAME = 'Mountaineer IT ITFlow sign-in';
const MIT_M365_SIGNIN_SCOPES = ['openid', 'profile', 'email', 'User.Read'];

/** The sign-in app, or null: client_id, object_id, created_at, created_by. */
function mitM365SignInApp() {
    $client_id = (string) mitSetting('m365_signin_client_id', '');
    if ($client_id === '') {
        return null;
    }
    return ['client_id' => $client_id, 'object_id' => (string) mitSetting('m365_signin_object_id', ''),
        'created_at' => (string) mitSetting('m365_signin_created_at', ''), 'created_by' => (string) mitSetting('m365_signin_created_by', '')];
}

/** The identity provider that signs in with our sign-in app, or null. */
function mitM365SignInProvider() {
    global $mysqli;
    $app = mitM365SignInApp();
    if (!$app || !function_exists('identityProvidersReady') || !identityProvidersReady()) {
        return null;
    }
    $client_id = mysqli_real_escape_string($mysqli, $app['client_id']);
    return mysqli_fetch_assoc(mysqli_query($mysqli, "SELECT * FROM identity_providers WHERE identity_provider_kind = 'microsoft'
        AND identity_provider_client_id = '$client_id' ORDER BY identity_provider_id LIMIT 1")) ?: null;
}

/** Where Microsoft may send people back: ITFlow's sign-in page, and the portal's older address that some providers keep. */
function mitM365SignInRedirectUris() {
    $uris = [];
    foreach (['/login_provider.php', '/client/login_microsoft.php'] as $path) {
        $uris[] = identityProviderRedirectUri(['identity_provider_redirect_path' => $path]);
    }
    return $uris;
}

/** The tenant's verified email domains, its own *.onmicrosoft.com ones left out - [] when Microsoft won't say. */
function mitM365SignInDomains($token) {
    $response = mitGraph('GET', '/organization?$select=verifiedDomains', $token);
    $domains = [];
    foreach ($response['json']['value'][0]['verifiedDomains'] ?? [] as $domain) {
        $name = strtolower(trim((string) ($domain['name'] ?? '')));
        if ($name !== '' && !preg_match('/\.onmicrosoft\.(com|us|de)$/', $name) && identityProviderDomainValid($name)) {
            $domains[] = $name;
        }
    }
    return array_values(array_unique($domains));
}

/**
 * Make the sign-in app with an admin's setup token and point an identity provider at it. Needs the mail app (its
 * certificate). Returns ['app' => ..., 'provider_id' => id, 'created' => a new provider, 'name' => its name] or throws.
 */
function mitM365ProvisionSignIn($token, $created_by) {
    $main = mitM365App();
    if (!$main) {
        throw new RuntimeException('Set up ITFlow\'s Microsoft 365 app first (Admin > Settings > Mail) - the sign-in app uses its certificate.');
    }
    if (mitM365SignInApp()) {
        throw new RuntimeException('Microsoft sign-in is already set up - Remove it first to set it up again.');
    }
    if (!identityProvidersReady()) {
        throw new RuntimeException('Identity Providers arrive with a database update - run it first.');
    }
    $tenant_id = mitM365TokenTenant($token);
    if ($tenant_id === '' || $tenant_id !== $main['tenant_id']) {
        throw new RuntimeException('That sign-in belongs to a different Microsoft 365 organization than ITFlow\'s app.');
    }
    $der = mitM365CertDerBase64();
    if ($der === '') {
        throw new RuntimeException('ITFlow can\'t read its Microsoft 365 certificate - fix the app in Admin > Settings > Mail first.');
    }
    if (identityProviderSecretSeal(MIT_M365_CERT_SECRET) === '') {
        throw new RuntimeException('ITFlow keeps sign-in secrets encrypted with its own key and couldn\'t make one - config.php needs to be writable by the web server once.');
    }

    $graph = mitM365ResourceScopes($token, MIT_M365_GRAPH_APP_ID);
    $entries = [];
    foreach (MIT_M365_SIGNIN_SCOPES as $scope) {
        if (empty($graph['scopes'][$scope])) {
            throw new RuntimeException("Microsoft did not list the $scope permission in this organization.");
        }
        $entries[] = ['id' => $graph['scopes'][$scope], 'type' => 'Scope'];
    }
    $domains = mitM365SignInDomains($token);

    $created = mitGraph('POST', '/applications', $token, [
        'displayName' => MIT_M365_SIGNIN_APP_NAME,
        'signInAudience' => 'AzureADMyOrg',
        'notes' => 'Created by ITFlow (Mountaineer IT) for "Sign in with Microsoft" - reads only who signed in. Signs in with the same certificate as the email app.',
        'web' => ['redirectUris' => mitM365SignInRedirectUris()],
        'requiredResourceAccess' => [['resourceAppId' => MIT_M365_GRAPH_APP_ID, 'resourceAccess' => $entries]],
        'keyCredentials' => [['type' => 'AsymmetricX509Cert', 'usage' => 'Verify', 'key' => $der, 'displayName' => 'ITFlow certificate ' . date('Y-m-d')]],
    ]);
    if ($created['status'] !== 201 || empty($created['json']['appId'])) {
        throw new RuntimeException(mitM365Error($created, 'Creating the sign-in app'));
    }
    $client_id = $created['json']['appId'];
    $object_id = $created['json']['id'];
    $key_id = (string) ($created['json']['keyCredentials'][0]['keyId'] ?? '');
    try {
        $sp = null;
        for ($attempt = 0; $attempt < 5 && !$sp; $attempt++) {
            if ($attempt) {
                sleep(3);
            }
            $response = mitGraph('POST', '/servicePrincipals', $token, ['appId' => $client_id]);
            if ($response['status'] === 201) {
                $sp = $response['json']['id'];
            }
        }
        if (!$sp) {
            throw new RuntimeException(mitM365Error($response, 'Creating the sign-in app\'s service principal'));
        }
        mitM365GrantScopes($token, $sp, $graph['id'], MIT_M365_SIGNIN_SCOPES);
    } catch (Throwable $e) {
        mitGraph('DELETE', '/applications/' . rawurlencode($object_id), $token);
        throw $e;
    }

    mitSetSetting('m365_signin_client_id', $client_id);
    mitSetSetting('m365_signin_object_id', $object_id);
    mitSetSetting('m365_signin_cert_key_id', $key_id);
    mitSetSetting('m365_signin_created_at', date('Y-m-d H:i:s'));
    mitSetSetting('m365_signin_created_by', (string) $created_by);

    $provider = mitM365SignInProviderSave($tenant_id, $client_id, $domains);
    return ['app' => mitM365SignInApp()] + $provider;
}

/**
 * Point an identity provider at the sign-in app: the Microsoft 365 provider already here (made by hand - it keeps its
 * name, who it signs in, domains and required), else a new one - on, agents only, the tenant's domains, not required.
 */
function mitM365SignInProviderSave($tenant_id, $client_id, array $domains) {
    global $mysqli;
    $existing = mysqli_fetch_assoc(mysqli_query($mysqli, "SELECT * FROM identity_providers WHERE identity_provider_kind = 'microsoft'
        ORDER BY identity_provider_agents DESC, identity_provider_enabled DESC, identity_provider_id ASC LIMIT 1"));
    $own = [
        'identity_provider_client_id' => $client_id,
        'identity_provider_client_secret' => identityProviderSecretSeal(MIT_M365_CERT_SECRET),
        'identity_provider_tenant' => strtolower($tenant_id),
    ];
    if ($existing) {
        $id = intval($existing['identity_provider_id']);
        identityProviderWrite($own, $id);
        return ['provider_id' => $id, 'created' => false, 'name' => (string) $existing['identity_provider_name']];
    }
    $id = identityProviderWrite([
        'identity_provider_kind' => 'microsoft',
        'identity_provider_name' => 'Microsoft 365',
        'identity_provider_enabled' => 1,
        'identity_provider_agents' => 1,
        'identity_provider_contacts' => 0,
        'identity_provider_domains' => implode(', ', $domains),
        'identity_provider_required' => 0,
    ] + $own);
    return ['provider_id' => $id, 'created' => true, 'name' => 'Microsoft 365'];
}

/**
 * Stop using the sign-in app here: its provider is turned off and not required (so passwords work again), and the
 * app's details forgotten. The registration stays in the tenant until deleted there. Returns the provider's name or ''.
 */
function mitM365SignInForget() {
    global $mysqli;
    $provider = mitM365SignInProvider();
    if ($provider) {
        mysqli_query($mysqli, "UPDATE identity_providers SET identity_provider_enabled = 0, identity_provider_required = 0
            WHERE identity_provider_id = " . intval($provider['identity_provider_id']));
    }
    mitDeleteSettings('m365_signin_');
    return $provider ? (string) $provider['identity_provider_name'] : '';
}
