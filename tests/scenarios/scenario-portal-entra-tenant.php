<?php
/*
 * The portal's Microsoft sign-in kept to each client's own Microsoft 365 organization (functions/mit_common.php
 * mitPortalEntraCheckAccounts - the user's choice, Dec 2, 26.12.4.1). Since ITFlow 26.12.3 portal contacts sign in with Microsoft
 * through ITFlow's identity providers (login_provider.php), which take any organization's work account whose sign-in name
 * matches a contact. Our hook in identityProviderIdentity() keeps the token's organization (tid); the first sign-in for a client
 * records it, a later one from another organization loses the portal account (an agent account is left), no organization read
 * = refused, and providers that are not Microsoft are left alone.
 */
require __DIR__ . '/bootstrap.php';
if (!function_exists('mitPortalEntraCheckAccounts') || !function_exists('identityProviderAccounts')) {
    echo "  skip - ITFlow's identity providers or our check not here\n";
    exit(0);
}
$token = function ($tid) {
    $b = function ($x) { return rtrim(strtr(base64_encode(json_encode($x)), '+/', '-_'), '='); };
    return $b(['alg' => 'none']) . '.' . $b(['tid' => $tid, 'upn' => 'x@example.invalid']) . '.sig';
};
[$client_id, $contact_id] = scenarioMakeClient('ZZ Entra tenant ' . date('His'));
mysqli_query($mysqli, "INSERT INTO users SET user_name = 'ZZ portal', user_email = 'zz-entra-$client_id@example.invalid', user_password = '', user_type = 2, user_status = 1, user_auth_method = 'azure'");
$user_id = intval(mysqli_insert_id($mysqli));
mysqli_query($mysqli, "UPDATE contacts SET contact_user_id = $user_id WHERE contact_id = $contact_id");
$ms = ['identity_provider_kind' => 'microsoft'];
$tenant_a = '11111111-2222-3333-4444-555555555555';
$tenant_b = '99999999-8888-7777-6666-555555555555';
try {
    mitDeleteSetting("portal_entra_tenant_$client_id");
    scenarioCheck('the token\'s organization is read', mitPortalEntraTenant($token($tenant_a)), $tenant_a);

    $GLOBALS['mit_entra_tenant'] = $tenant_a;
    scenarioCheck('first sign-in for the client: let in, its organization recorded',
        [mitPortalEntraCheckAccounts($ms, ['agent' => 0, 'client' => $user_id])['client'], mitSetting("portal_entra_tenant_$client_id")], [$user_id, $tenant_a]);
    scenarioCheck('same organization again: let in', mitPortalEntraCheckAccounts($ms, ['agent' => 0, 'client' => $user_id])['client'], $user_id);

    $GLOBALS['mit_entra_tenant'] = $tenant_b;
    scenarioCheck('another organization: the portal account is taken off', mitPortalEntraCheckAccounts($ms, ['agent' => 0, 'client' => $user_id])['client'], 0);
    scenarioCheck('... an agent account at the same address is left', mitPortalEntraCheckAccounts($ms, ['agent' => 7, 'client' => $user_id]), ['agent' => 7, 'client' => 0]);
    // Logged once, by ITFlow's failed sign-in line with our reason - not twice, and not as "wrong password" (26.12.4.1)
    scenarioCheck('... the reason is kept for ITFlow\'s failed sign-in line', strpos((string) ($GLOBALS['mit_entra_refused'] ?? ''), 'Microsoft 365 organization') !== false, true);
    scenarioCheck('... and nothing logged of our own', intval(scenarioValue("SELECT COUNT(*) FROM logs WHERE log_client_id = $client_id AND log_description LIKE 'Portal sign-in with Microsoft refused%'")), 0);

    $GLOBALS['mit_entra_tenant'] = '';
    scenarioCheck('no organization read: refused', mitPortalEntraCheckAccounts($ms, ['agent' => 0, 'client' => $user_id])['client'], 0);

    scenarioCheck('a Google provider is left alone', mitPortalEntraCheckAccounts(['identity_provider_kind' => 'google'], ['agent' => 0, 'client' => $user_id])['client'], $user_id);

    $src = file_get_contents(dirname(__DIR__, 2) . '/login_provider.php') . file_get_contents(dirname(__DIR__, 2) . '/functions/identity_provider.php');
    scenarioCheck('hooked into ITFlow\'s sign-in (login_provider.php, identityProviderIdentity)',
        [strpos($src, 'mitPortalEntraCheckAccounts($row, $accounts)') !== false, strpos($src, "\$GLOBALS['mit_entra_tenant'] = mitPortalEntraTenant(") !== false,
            strpos($src, "\$reason = \$GLOBALS['mit_entra_refused'];") !== false], [true, true, true]);
} finally {
    unset($GLOBALS['mit_entra_tenant'], $GLOBALS['mit_entra_refused']);
    mitDeleteSetting("portal_entra_tenant_$client_id");
    mysqli_query($mysqli, "DELETE FROM logs WHERE log_client_id = $client_id");
    mysqli_query($mysqli, "UPDATE contacts SET contact_user_id = 0 WHERE contact_id = $contact_id");
    mysqli_query($mysqli, "DELETE FROM users WHERE user_id = $user_id");
    scenarioCleanup();
}
exit($GLOBALS['mit_scenario_failed'] ? 1 : 0);
