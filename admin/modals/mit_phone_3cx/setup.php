<?php

/*
 * Mountaineer IT - a 3CX system's Setup window (functions/mit_phone_3cx.php), shown by one line in ITFlow's
 * admin/modals/phone/phone_system_setup.php in place of its FusionPBX steps: download the CRM template (this system's
 * address and key in it) and upload it in 3CX, then each agent's desk line, and the lines for desk phones.
 * Expects that file's $row, $phone_system_id, $name and $heard.
 */

defined('FROM_POST_HANDLER') || isset($row) || die('Direct file access is not allowed');

$mit_domain = mitPhone3cxDomain($row);
$mit_template = mitPhone3cxTemplate($row);
$mit_hook_url = phoneUrl($row, 'hook');
$mit_account = 'line=$active_user&domain=$active_host';
$mit_yealink = [];
foreach ([
    'setup_completed' => 'e=setup&mac=$mac&ip=$ip&model=$model&fw=$firmware',
    'registered' => "e=registered&mac=\$mac&ip=\$ip&model=\$model&fw=\$firmware&$mit_account",
    'incoming_call' => "e=ringing&mac=\$mac&$mit_account&number=\$remote&name=\$display_remote&call=\$call_id",
    'outgoing_call' => "e=outgoing&mac=\$mac&$mit_account&number=\$remote&name=\$display_remote&call=\$call_id",
    'call_established' => "e=answered&mac=\$mac&$mit_account&number=\$remote&call=\$call_id",
    'call_terminated' => "e=ended&mac=\$mac&$mit_account&number=\$remote&call=\$call_id",
] as $mit_event => $mit_query) {
    $mit_yealink[] = "action_url.$mit_event = $mit_hook_url&$mit_query";
}
$mit_on = [];
foreach (array_keys(MIT_PHONE_3CX_FEATURES) as $mit_feature) {
    $mit_on[$mit_feature] = mitPhone3cxOn($row, $mit_feature);
}
$mit_copy = function (string $id, string $text) {
    return '<div class="position-relative">'
        . '<pre class="itflow-phone-snippet small mb-0" id="' . $id . '" style="max-height: 12rem; overflow: auto">' . escapeHtml($text) . '</pre>'
        . '<button type="button" class="btn btn-sm btn-light border position-absolute top-0 end-0 m-1 clipboardjs" data-clipboard-target="#' . $id . '" title="Copy"><i class="far fa-fw fa-copy"></i></button>'
        . '</div>';
};

ob_start();

?>
<div class="modal-header bg-dark">
    <h5 class="modal-title"><i class="fas fa-fw fa-plug me-2"></i>Set up <strong><?= escapeHtml($name) ?></strong></h5>
    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
</div>

<div class="modal-body" data-mit-phone-3cx-setup>

    <p class="small mb-2">ITFlow doesn't connect to 3CX. Instead 3CX is given a CRM template that has it ask ITFlow who is calling as a call comes in, and tell ITFlow about each call when it ends - to addresses with this system's key in them. Keep the template to yourself - if it gets out, New Key in its Domains page's menu changes the key (then upload the template again).</p>
    <div class="small mb-3" data-phone-heard="<?= $heard ? 'yes' : 'never' ?>">
        <?php if ($heard) { ?>
            <i class="fas fa-fw fa-check-circle text-success me-1"></i>Heard from <span title="<?= formatDateTime($heard) ?>"><?= escapeHtml(timeAgo($heard)) ?></span>.
        <?php } else { ?>
            <i class="fas fa-fw fa-hourglass-half text-secondary me-1"></i>Not heard from yet - this says when it is.
        <?php } ?>
    </div>

    <h6 class="fw-semibold"><i class="fas fa-fw fa-file-code text-secondary me-1"></i>1. The CRM template</h6>
    <p class="small mb-2">Download it, then in 3CX's admin console go to <strong>Integrations &gt; CRM</strong>, add a template from the file and pick it. Leave <strong>Enable Call Journaling</strong> ticked - without it 3CX never says a call ended.</p>
    <a class="btn btn-sm btn-primary mb-2" data-mit-phone-3cx-download href="post.php?mit_3cx_template=<?= $phone_system_id ?>&csrf_token=<?= escapeHtml($_SESSION['csrf_token']) ?>"><i class="fas fa-download me-2"></i>Download template</a>
    <details class="small mb-3"><summary>See the template</summary><?= $mit_copy('mit3cxTemplate', $mit_template) ?></details>

    <h6 class="fw-semibold"><i class="fas fa-fw fa-user-tag text-secondary me-1"></i>2. Each agent's extension</h6>
    <p class="small mb-3">So calls and pop-ups go to the right agent, each agent picks their line under <strong>Account &gt; Preferences &gt; My desk phone</strong> - their extension on <code><?= escapeHtml($mit_domain) ?></code> (it is listed there once a call on it has come in). <?= $mit_domain === '3cx' ? 'Give this system its address (Edit) - its host name, yourcompany.3cx.us, is the domain.' : 'The domain is this system\'s address.' ?></p>

    <h6 class="fw-semibold"><i class="fas fa-fw fa-toggle-on text-secondary me-1"></i>3. What it does</h6>
    <ul class="small mb-3 list-unstyled" data-mit-phone-3cx-features>
        <?php foreach (MIT_PHONE_3CX_FEATURES as $mit_feature => [$mit_label, $mit_help]) { ?>
            <li class="mb-1" data-mit-phone-3cx-feature="<?= $mit_feature ?>" data-on="<?= $mit_on[$mit_feature] ? '1' : '0' ?>"><i class="fas fa-fw <?= $mit_on[$mit_feature] ? 'fa-check text-success' : 'fa-times text-secondary' ?> me-1"></i><strong><?= escapeHtml($mit_label) ?></strong> - <?= escapeHtml($mit_help) ?></li>
        <?php } ?>
    </ul>
    <p class="small text-body-secondary mb-3">Turned on and off in this system's Edit window. For the 3CX app to open ITFlow as a call comes in, turn on opening the contact in the 3CX app's CRM settings.</p>

    <?php [$mit_live_state, $mit_live_text] = mitPhone3cxLiveState($row); ?>
    <h6 class="fw-semibold"><i class="fas fa-fw fa-bell text-secondary me-1"></i>Pop while ringing (3CX Enterprise)</h6>
    <p class="small mb-2">With 3CX's Call Control API, ITFlow watches your agents' extensions every 2 seconds and pops a call up for its agent as it rings. In 3CX's admin console go to <strong>Integrations &gt; API</strong>, add one with <strong>Call Control Access</strong> ticked and your agents' extensions added, then put its client ID and key in this system's Edit window. This server must be able to reach <?= phoneWebUrl($row) !== '' ? '<code>' . escapeHtml(phoneWebUrl($row)) . '</code>' : 'its address' ?>.</p>
    <div class="small mb-2" data-mit-phone-3cx-live="<?= $mit_live_state ?>">
        <i class="fas fa-fw <?= $mit_live_state === 'working' ? 'fa-check-circle text-success' : ($mit_live_state === 'failing' ? 'fa-exclamation-triangle text-danger' : 'fa-info-circle text-secondary') ?> me-1"></i><?= escapeHtml($mit_live_text) ?>
    </div>
    <?php if (mitPhone3cxApiKey($row)) { ?>
        <a class="btn btn-sm btn-outline-secondary mb-3" data-mit-phone-3cx-test href="post.php?mit_3cx_test=<?= $phone_system_id ?>&csrf_token=<?= escapeHtml($_SESSION['csrf_token']) ?>"><i class="fas fa-plug me-2"></i>Test the API key</a>
    <?php } else { ?>
        <div class="mb-3"></div>
    <?php } ?>

    <h6 class="fw-semibold"><i class="fas fa-fw fa-phone text-secondary me-1"></i>Desk phones <?= $mit_on['phones'] ? '' : '<span class="badge text-bg-secondary ms-1">Off</span>' ?></h6>
    <p class="small mb-2">Yealink phones can tell ITFlow about themselves and their calls - each becomes a Phone asset, and a call on an agent's phone pops up for them as it rings. 3CX writes the phones' settings, so add these lines to a copy of 3CX's Yealink phone template (or to one phone's <strong>Features &gt; Action URL</strong>):</p>
    <?= $mit_copy('mit3cxYealink', implode("\n", $mit_yealink)) ?>

</div>
<div class="modal-footer">
    <a class="btn btn-outline-secondary me-auto" href="phone_domains.php?phone_system_id=<?= $phone_system_id ?>"><i class="fas fa-globe me-2"></i>Domains</a>
    <button type="button" class="btn btn-light" data-bs-dismiss="modal"><i class="fas fa-times me-2"></i>Close</button>
</div>
<?php
require_once __DIR__ . '/../../../includes/modal_footer.php';
