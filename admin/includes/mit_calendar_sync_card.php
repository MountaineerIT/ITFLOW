<?php
/*
 * Mountaineer IT - ITFlow's Calendar Sync (Admin > Integrations > Calendar Sync) set up for you, at the top of its page (one require in
 * admin/settings_calendar_sync.php): our calendar-only Microsoft 365 app with the certificate (functions/mit_m365.php - made by purpose
 * 'calendar', brought up to date by 'calendar_update', both through admin/post/mit_m365.php's device-code sign-in, then
 * mitM365CalendarSyncAdopt fills Calendar Sync's tenant / client id / the certificate marker). Before 26.12.12.2 this lived only on the
 * Microsoft 365 card of Settings > Mail, so this page showed ITFlow's empty fields with no way to set it up (the user's report, Dec 18).
 * States (`data-mit-calendar-sync-setup`): ours, update, make, other (an app typed in here - left alone), no-app.
 */

if (!function_exists('mitM365App') || !function_exists('mitM365CalendarApp')) {
    return;
}
$mit_cs_main = mitM365App();
$mit_cs_cal = mitM365CalendarApp();
if ($mit_cs_cal) {
    mitM365CalendarSyncAdopt();
}
$mit_cs_ours = $mit_cs_cal && mitM365CalendarSyncOurs();
$mit_cs_typed = trim((string) (mysqli_fetch_row(mysqli_query($mysqli, "SELECT config_calendar_sync_microsoft_client_id FROM settings WHERE company_id = 1"))[0] ?? ''));
if ($mit_cs_ours) {
    $mit_cs_state = 'ours';
} elseif ($mit_cs_typed !== '' && (!$mit_cs_cal || $mit_cs_typed !== $mit_cs_cal['client_id'])) {
    $mit_cs_state = 'other';
} elseif ($mit_cs_cal && $mit_cs_cal['permissions_version'] < MIT_M365_CAL_PERMISSIONS_VERSION) {
    $mit_cs_state = 'update';
} elseif (!$mit_cs_cal && $mit_cs_main && ($mit_cs_main['setup'] ?? '') === 'automatic') {
    $mit_cs_state = 'make';
} else {
    $mit_cs_state = 'no-app';
}
$mit_cs_cert_ok = $mit_cs_main && mitM365KeyPem() !== '';
$mit_cs_csrf = $_SESSION['csrf_token'];
?>

<div class="card card-dark mb-3" id="mitCalendarSyncSetup" data-mit-calendar-sync-setup="<?= $mit_cs_state ?>">
    <div class="card-header py-3 d-flex align-items-center">
        <h3 class="card-title mb-0"><i class="fab fa-fw fa-microsoft me-2"></i>Microsoft 365 calendars - set up for you</h3>
        <?php if ($mit_cs_state === 'ours') { ?>
            <span class="badge rounded-pill <?= $mit_cs_cert_ok ? 'text-bg-success' : 'text-bg-warning' ?> ms-auto"><?= $mit_cs_cert_ok ? 'Ready' : 'Certificate missing' ?></span>
        <?php } ?>
    </div>
    <div class="card-body">
        <?php if ($mit_cs_state === 'ours') { ?>
            Calendar Sync uses ITFlow's calendar-only app <code><?= escapeHtml($mit_cs_cal['client_id']) ?></code> in your Microsoft 365. It can only reach calendars
            (never mail), and signs in with ITFlow's Microsoft 365 certificate - there is no client secret to make or renew, so the secret box below stays empty.
            Each person connects their own calendar under <strong>Account &gt; Calendar</strong>.
            <?php if (!$mit_cs_cert_ok) { ?>
                <div class="text-danger mt-2"><i class="fas fa-fw fa-exclamation-triangle me-1"></i>ITFlow's Microsoft 365 certificate isn't readable on this server, so calendars
                    can't sync - fix the app in <a href="settings_mail.php?tab=oauth">Settings &gt; Mail</a>.</div>
            <?php } ?>

        <?php } elseif ($mit_cs_state === 'other') { ?>
            <i class="fas fa-fw fa-info-circle me-1"></i>Calendar Sync uses an app typed in below (<code><?= escapeHtml($mit_cs_typed) ?></code>), with its own client secret.
            <?php if ($mit_cs_main) { ?>
                To use ITFlow's own calendar-only app with the certificate instead (no secret to renew), empty the <strong>Application (client) ID</strong>, Save,
                and set it up here.
            <?php } ?>

        <?php } elseif ($mit_cs_state === 'no-app') { ?>
            <i class="fas fa-fw fa-info-circle me-1"></i>ITFlow can make the Microsoft app for calendars itself once its Microsoft 365 app is set up in
            <a href="settings_mail.php?tab=oauth">Settings &gt; Mail</a> (it uses that app's certificate). Or register one by hand and type it in below.

        <?php } else { ?>
            <p class="mb-2">
                <?php if ($mit_cs_state === 'update') { ?>
                    ITFlow's calendar-only app <code><?= escapeHtml($mit_cs_cal['client_id']) ?></code> needs one update for Calendar Sync - its sign-in address and the
                    sign-in permissions. Once updated, Calendar Sync uses it with ITFlow's certificate, and each person connects their calendar under Account &gt; Calendar.
                <?php } else { ?>
                    Let your techs connect their Outlook calendars. ITFlow makes a calendar-only app in your Microsoft 365 (Calendars and User.Read - it can't reach mail),
                    approves it for your organization and fills in Calendar Sync below. It signs in with ITFlow's certificate - no client secret to make or renew.
                <?php } ?>
            </p>
            <button type="button" class="btn btn-primary" data-mit-calendar-sync-start data-purpose="<?= $mit_cs_state === 'update' ? 'calendar_update' : 'calendar' ?>" <?= $mit_cs_cert_ok ? '' : 'disabled' ?>>
                <i class="fab fa-microsoft me-2"></i><?= $mit_cs_state === 'update' ? 'Update the app' : 'Set up automatically' ?></button>
            <?php if (!$mit_cs_cert_ok) { ?>
                <div class="text-danger small mt-2">ITFlow's Microsoft 365 certificate isn't readable on this server - fix the app in <a href="settings_mail.php?tab=oauth">Settings &gt; Mail</a> first.</div>
            <?php } ?>

            <div class="border rounded p-3 mt-3" data-mit-calendar-sync-flow hidden>
                <div class="js-step-code" hidden>
                    <div class="mb-2">1. Go to <a class="js-verify fw-semibold" href="https://microsoft.com/devicelogin" target="_blank" rel="noopener">microsoft.com/devicelogin</a> and enter this code:</div>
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
                const card = document.getElementById('mitCalendarSyncSetup');
                const start = card && card.querySelector('[data-mit-calendar-sync-start]');
                const flow = card && card.querySelector('[data-mit-calendar-sync-flow]');
                if (!start || !flow) {
                    return;
                }
                const csrf = <?= json_encode($mit_cs_csrf) ?>;
                const purpose = start.getAttribute('data-purpose');
                const step = flow.querySelector('.js-step-code');
                const errorBox = flow.querySelector('.js-error');
                const statusText = flow.querySelector('.js-status');
                function post(action) {
                    const body = new URLSearchParams({csrf_token: csrf, purpose: purpose});
                    body.set(action, '1');
                    return fetch('post.php', {method: 'POST', credentials: 'same-origin', body: body}).then(function (res) { return res.json(); });
                }
                function fail(message, blocked) {
                    step.hidden = true;
                    errorBox.hidden = false;
                    errorBox.textContent = message + (blocked ? ' Your organization blocks this kind of sign-in - register the app by hand and type it in below instead.' : '');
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
                                    window.location.href = 'settings_calendar_sync.php';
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
