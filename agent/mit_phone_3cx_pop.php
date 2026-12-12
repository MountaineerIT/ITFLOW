<?php

/*
 * Mountaineer IT - who is calling, for the link the 3CX app opens as a call comes in (functions/mit_phone_3cx.php,
 * "Pop in the 3CX app"): the contact and their client, their open tickets and New Ticket - the same card ITFlow's own
 * pop-up draws (phonePopCall()), on a page of its own. ?number= the caller's number. Names and tickets only for clients
 * the agent can reach.
 */

require_once "includes/inc_all.php";

enforceUserPermission('module_support');

$mit_number = phoneNumber($_GET['number'] ?? '');
$mit_call = null;
if ($mit_number !== '' && !phoneIsExtension($mit_number) && phoneTablesReady()) {
    $mit_who = phoneWho($mit_number, 0);
    $mit_call = phonePopCall(intval($session_user_id), [
        'key' => '',
        'first' => ['phone_event_number' => $mit_number, 'phone_event_kind' => 'ringing', 'phone_event_line' => '', 'age' => 0],
        'last' => ['phone_event_kind' => 'ringing', 'age' => 0],
        'answered' => null,
        'name' => '',
        'contact_id' => intval($mit_who['contact_id']),
        'client_id' => intval($mit_who['client_id']),
    ], 'ringing', 0);
}

?>
<div class="card card-dark" data-mit-phone-3cx-pop="<?= $mit_call ? ($mit_call['contact'] ? 'contact' : ($mit_call['client'] ? 'client' : 'unknown')) : 'none' ?>">
    <div class="card-header py-2">
        <h3 class="card-title mt-2"><i class="fas fa-fw fa-phone-volume me-2"></i><?= $mit_call ? 'Call from ' . escapeHtml($mit_call['number_text']) : 'Call' ?></h3>
    </div>
    <div class="card-body">
        <?php if (!$mit_call) { ?>
            <p class="mb-0 text-body-secondary">No phone number came with this link.</p>
        <?php } else { ?>
            <?php if ($mit_call['contact']) { ?>
                <div class="h4 mb-0"><a href="<?= escapeHtml($mit_call['contact']['url']) ?>" data-mit-pop-contact><?= escapeHtml($mit_call['contact']['name']) ?></a></div>
                <?php if ($mit_call['contact']['title'] !== '') { ?><div class="text-body-secondary"><?= escapeHtml($mit_call['contact']['title']) ?></div><?php } ?>
            <?php } ?>
            <?php if ($mit_call['client']) { ?>
                <div class="<?= $mit_call['contact'] ? 'mt-1' : 'h4 mb-0' ?>"><i class="fas fa-fw fa-building text-secondary me-1"></i><a href="<?= escapeHtml($mit_call['client']['url']) ?>" data-mit-pop-client><?= escapeHtml($mit_call['client']['name']) ?></a></div>
            <?php } elseif (!$mit_call['contact']) { ?>
                <div class="text-body-secondary" data-mit-pop-unknown>Nobody in ITFlow has this number.</div>
            <?php } ?>

            <?php if ($mit_call['tickets']) { ?>
                <h6 class="mt-4 mb-2">Open tickets</h6>
                <ul class="list-unstyled mb-0" data-mit-pop-tickets>
                    <?php foreach ($mit_call['tickets'] as $mit_ticket) { ?>
                        <li class="mb-1"><a href="<?= escapeHtml($mit_ticket['url']) ?>"><strong><?= escapeHtml($mit_ticket['ref']) ?></strong> <?= escapeHtml($mit_ticket['subject']) ?></a></li>
                    <?php } ?>
                </ul>
            <?php } elseif ($mit_call['client']) { ?>
                <p class="mt-4 mb-0 text-body-secondary">No open tickets.</p>
            <?php } ?>

            <?php if ($mit_call['new_ticket'] !== '') { ?>
                <button type="button" class="btn btn-primary mt-4 ajax-modal" data-mit-pop-new-ticket data-modal-url="<?= escapeHtml(preg_replace('#^/agent/#', '', $mit_call['new_ticket'])) ?>"<?= strpos($mit_call['new_ticket'], 'ticket_add.php') !== false ? ' data-modal-size="lg"' : '' ?>><i class="fas fa-plus me-2"></i>New Ticket</button>
            <?php } ?>
        <?php } ?>
    </div>
</div>
<?php
require_once "../includes/footer.php";
