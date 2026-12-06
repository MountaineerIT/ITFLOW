<?php
/*
 * Mountaineer IT - "Sign in with Microsoft" set up automatically, at the top of Admin > Identity Providers
 * (functions/mit_m365_signin.php; the admin's sign-in and the handlers are admin/post/mit_m365.php, purpose 'signin').
 */

if (!function_exists('mitM365SignInApp')) {
    return;
}
$mit_si_main = mitM365App();
$mit_si_app = mitM365SignInApp();
$mit_si_provider = $mit_si_app ? mitM365SignInProvider() : null;
$mit_si_csrf = $_SESSION['csrf_token'];
$mit_si_cert_ok = $mit_si_main && mitM365KeyPem() !== '';
?>

<div class="card card-dark mb-3" id="mitM365SignIn" data-mit-m365-signin="<?= $mit_si_app ? 'ready' : ($mit_si_main ? 'offer' : 'no-app') ?>">
    <div class="card-header py-3 d-flex align-items-center">
        <h3 class="card-title mb-0"><i class="fab fa-fw fa-microsoft me-2"></i>Sign in with Microsoft - set up for you</h3>
        <?php if ($mit_si_app) { ?>
            <span class="badge rounded-pill <?= $mit_si_provider && intval($mit_si_provider['identity_provider_enabled']) === 1 && $mit_si_cert_ok ? 'text-bg-success' : 'text-bg-warning' ?> ms-auto">
                <?= $mit_si_provider && intval($mit_si_provider['identity_provider_enabled']) === 1 && $mit_si_cert_ok ? 'Ready' : 'Off' ?>
            </span>
        <?php } ?>
    </div>
    <div class="card-body">

        <?php if ($mit_si_app) { ?>
            <div class="d-flex flex-wrap gap-3 align-items-start">
                <div class="flex-grow-1" style="min-width: 16rem;">
                    ITFlow's sign-in app <strong><?= escapeHtml(MIT_M365_SIGNIN_APP_NAME) ?></strong> in your Microsoft 365<?= $mit_si_app['created_at'] !== '' ? ', set up ' . escapeHtml(date('M j, Y', strtotime($mit_si_app['created_at']))) : '' ?><?= $mit_si_app['created_by'] !== '' ? ' by ' . escapeHtml($mit_si_app['created_by']) : '' ?>.
                    It only reads who signed in, and uses ITFlow's Microsoft 365 certificate - there is no secret to run out, and the certificate is replaced automatically.
                    <?php if ($mit_si_provider) { ?>
                        <div class="mt-2" data-mit-m365-signin-provider>
                            Identity provider <strong><?= escapeHtml($mit_si_provider['identity_provider_name']) ?></strong>:
                            <?= intval($mit_si_provider['identity_provider_enabled']) === 1 ? 'on' : 'off' ?>,
                            signs in <?= escapeHtml(implode(' and ', array_filter([intval($mit_si_provider['identity_provider_agents']) === 1 ? 'agents' : '', intval($mit_si_provider['identity_provider_contacts']) === 1 ? 'client contacts' : '']))) ?: 'nobody' ?>
                            <?= $mit_si_provider['identity_provider_domains'] !== '' ? 'on ' . escapeHtml($mit_si_provider['identity_provider_domains']) : 'of your organization' ?>,
                            <?= intval($mit_si_provider['identity_provider_required']) === 1 ? '<strong>required</strong>' : 'not required - passwords still work' ?>.
                            Change it with <strong>Edit</strong> in the list below.
                        </div>
                        <?php if (intval($mit_si_provider['identity_provider_required']) !== 1) { ?>
                            <div class="small text-body-secondary mt-2"><i class="fas fa-fw fa-lightbulb me-1"></i>Recommended next: sign out, sign in once with the
                                <strong>Sign in with Microsoft</strong> button, then Edit it and turn on <strong>Required</strong> - your techs then sign in with Microsoft
                                (and its MFA) only. Agents with an administrator role keep their password, to get back in if Microsoft is down.</div>
                        <?php } ?>
                    <?php } else { ?>
                        <div class="text-warning-emphasis mt-2"><i class="fas fa-fw fa-exclamation-triangle me-1"></i>No identity provider uses it any more (it was deleted or given another app) - Remove this and set it up again.</div>
                    <?php } ?>
                    <?php if (!$mit_si_cert_ok) { ?>
                        <div class="text-danger mt-2"><i class="fas fa-fw fa-exclamation-triangle me-1"></i>ITFlow's Microsoft 365 app or its certificate isn't readable on this server,
                            so signing in with Microsoft fails - fix it in <a href="settings_mail.php?tab=oauth">Settings &gt; Mail</a>. Passwords still work.</div>
                    <?php } ?>
                    <div class="small text-body-secondary mt-2">Application (client) ID <code><?= escapeHtml($mit_si_app['client_id']) ?></code></div>
                </div>
                <a href="post.php?mit_m365_signin_remove=1&csrf_token=<?= $mit_si_csrf ?>" class="btn btn-sm btn-outline-danger confirm-link" data-mit-m365-signin-remove
                    data-confirm-title="Stop signing in with Microsoft?" data-confirm-button="Remove"
                    data-confirm-text="Its identity provider is turned off and no longer required, so everyone signs in with their ITFlow password again. The app stays in your Microsoft 365 until you delete it in the Entra admin center.">Remove</a>
            </div>

        <?php } elseif (!$mit_si_main) { ?>
            <div class="text-body-secondary">
                <i class="fas fa-fw fa-info-circle me-1"></i>ITFlow can make the Microsoft app for "Sign in with Microsoft" itself once its Microsoft 365 app is set up in
                <a href="settings_mail.php?tab=oauth">Settings &gt; Mail</a> (it uses that app's certificate). Or add a Microsoft 365 provider by hand with <strong>New Identity Provider</strong>.
            </div>

        <?php } else { ?>
            <p class="mb-2">
                Let your techs sign in with their Microsoft 365 account - and its MFA. ITFlow makes a sign-in-only app in your Microsoft 365
                (it can only read who signed in), approves it for your organization and adds the <strong>Microsoft 365</strong> identity provider here:
                on, for agents, your organization's email domains, passwords still working until you make it required.
                <?php if (identityProvidersReady() && mysqli_num_rows(mysqli_query($mysqli, "SELECT 1 FROM identity_providers WHERE identity_provider_kind = 'microsoft' LIMIT 1"))) { ?>
                    <span data-mit-m365-signin-takes-over>The Microsoft 365 provider already in the list below is switched to the new app and keeps its settings.</span>
                <?php } ?>
            </p>
            <button type="button" class="btn btn-primary" data-mit-m365-signin-start <?= $mit_si_cert_ok ? '' : 'disabled' ?>><i class="fab fa-microsoft me-2"></i>Set up automatically</button>
            <?php if (!$mit_si_cert_ok) { ?>
                <div class="text-danger small mt-2">ITFlow's Microsoft 365 certificate isn't readable on this server - fix the app in <a href="settings_mail.php?tab=oauth">Settings &gt; Mail</a> first.</div>
            <?php } ?>

            <div class="border rounded p-3 mt-3" data-mit-m365-signin-flow hidden>
                <div class="js-step-code" hidden>
                    <div class="mb-2">
                        1. Go to <a class="js-verify fw-semibold" href="https://microsoft.com/devicelogin" target="_blank" rel="noopener">microsoft.com/devicelogin</a> and enter this code:
                    </div>
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <code class="fs-3 fw-bold js-code"></code>
                        <button type="button" class="btn btn-sm btn-outline-secondary js-copy"><i class="far fa-copy me-1"></i>Copy</button>
                    </div>
                    <div class="mb-2">2. Sign in as a <strong>Global Administrator</strong> and accept the permissions ("Microsoft Graph Command Line Tools").</div>
                    <div class="text-body-secondary"><span class="spinner-border spinner-border-sm me-2"></span><span class="js-status">Waiting for you to sign in...</span></div>
                </div>
                <div class="text-danger js-error" hidden></div>
            </div>

            <script>
            (function () {
                const card = document.getElementById('mitM365SignIn');
                const start = card && card.querySelector('[data-mit-m365-signin-start]');
                const flow = card && card.querySelector('[data-mit-m365-signin-flow]');
                if (!start || !flow) {
                    return;
                }
                const csrf = <?= json_encode($mit_si_csrf) ?>;
                const step = flow.querySelector('.js-step-code');
                const errorBox = flow.querySelector('.js-error');
                const statusText = flow.querySelector('.js-status');
                function post(action) {
                    const body = new URLSearchParams({csrf_token: csrf, purpose: 'signin'});
                    body.set(action, '1');
                    return fetch('post.php', {method: 'POST', credentials: 'same-origin', body: body}).then(function (res) { return res.json(); });
                }
                function fail(message, blocked) {
                    step.hidden = true;
                    errorBox.hidden = false;
                    errorBox.textContent = message + (blocked ? ' Your organization blocks this kind of sign-in - add a Microsoft 365 provider by hand with New Identity Provider instead.' : '');
                    start.disabled = false;
                }
                start.addEventListener('click', function () {
                    start.disabled = true;
                    flow.hidden = false;
                    errorBox.hidden = true;
                    post('mit_m365_start').then(function (json) {
                        if (!json.user_code) {
                            fail(json.error || 'Could not start the Microsoft sign-in.');
                            return;
                        }
                        step.hidden = false;
                        flow.querySelector('.js-code').textContent = json.user_code;
                        flow.querySelector('.js-verify').href = json.verification_uri;
                        flow.querySelector('.js-copy').onclick = function () {
                            navigator.clipboard && navigator.clipboard.writeText(json.user_code);
                        };
                        let interval = json.interval * 1000;
                        let misses = 0;
                        const deadline = Date.now() + (json.expires_in || 900) * 1000;
                        const poll = function () {
                            if (Date.now() > deadline) {
                                fail('The sign-in code has expired - start again.');
                                return;
                            }
                            post('mit_m365_poll').then(function (result) {
                                misses = 0;
                                if (result.pending) {
                                    if (result.slow_down) {
                                        interval += 5000;
                                    }
                                    setTimeout(poll, interval);
                                } else if (result.ok) {
                                    statusText.textContent = 'Done - reloading...';
                                    window.location.href = 'identity_providers.php';
                                } else {
                                    fail(result.error || 'That did not work.', result.blocked);
                                }
                            }).catch(function () {
                                if (++misses >= 3) {
                                    fail('The server stopped answering - reload the page and try again.');
                                } else {
                                    setTimeout(poll, interval);
                                }
                            });
                        };
                        setTimeout(function () {
                            statusText.textContent = 'Waiting for you to sign in... (once you have, this takes up to a minute)';
                            poll();
                        }, json.interval * 1000);
                    }).catch(function () {
                        fail('Could not reach the server - check the connection and try again.');
                    });
                });
            })();
            </script>
        <?php } ?>
    </div>
</div>
