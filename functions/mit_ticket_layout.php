<?php

/*
 * Mountaineer IT - "Read" on a ticket's request, and the ticket page's script line for our extras.
 *
 * The customizable layout (26.10 - columns, box order, collapsed boxes, the company default in mit_settings ticket_layout and each agent's
 * in mit_user_preferences ticket.layout) moved ITFlow's own boxes in the browser; ITFlow 26.12.11 rebuilt the ticket page, and the user
 * chose (26.12.12.1) to retire it and keep only the Read tick (agent/js/mit_ticket_read.js). Saved layouts are left in place, unused.
 */

/** The ticket page's script line (one line in agent/ticket.php): the Read tick, the Linked box showing only its filled tabs
 * (agent/js/mit_ticket_linked.js), the ⋮ menu in groups with a search box (agent/js/mit_ticket_menu.js) and the NinjaOne buttons beside its assets. */
function mitTicketLayoutHtml() {
    global $session_user_id, $ticket_id, $ticket;
    $config = [
        'csrf' => $_SESSION['csrf_token'] ?? '',
        'ticketId' => intval($ticket_id ?? 0),
        'read' => mitTicketIsRead($session_user_id, intval($ticket_id ?? 0), (string) ($ticket['ticket_details'] ?? '')),
        // The reply box opens on Public note - Internal note on an Internal ticket (no client to see it)
        'internal' => !intval($ticket['ticket_client_id'] ?? 0) || !empty($ticket['ticket_internal']),
    ];
    return '<script>window.mitTicketRead = ' . json_encode($config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ';</script>'
        . '<script src="' . mitAsset('/agent/js/mit_ticket_read.js') . '"></script>'
        . '<script src="' . mitAsset('/agent/js/mit_ticket_linked.js') . '"></script>'
        . '<script src="' . mitAsset('/agent/js/mit_ticket_menu.js') . '"></script>'
        . '<style>.ticket-linked-tabs[data-mit-linked-shown] { display: flex; }'
        . '.ticket-linked-tabs[data-mit-linked-shown] > [data-linked-tab][hidden] { display: none; }'
        . '.ticket-linked-tabs[data-mit-linked-shown] > .ticket-linked-tab { flex: 0 1 auto; padding-inline: .65rem; font-size: .72rem; letter-spacing: 0; }'
        . '.ticket-linked-tabs[data-mit-linked-shown] > .ticket-linked-plus { margin-left: auto; flex: 0 0 2.6rem; }'
        . '.dropdown-menu[data-mit-menu] { min-width: 17rem; padding-top: .35rem; }'
        . '.mit-menu-search { padding: .1rem .6rem .4rem; }'
        . '.mit-menu-row { display: flex; gap: .15rem; padding: 0 .45rem .25rem; border-bottom: 1px solid var(--bs-border-color-translucent); margin-bottom: .15rem; }'
        . '.mit-menu-row > .mit-menu-icon { width: auto; flex: 1 1 0; display: flex; justify-content: center; padding: .4rem 0; border-radius: .375rem; font-size: 0; }'
        . '.mit-menu-row > .mit-menu-icon > i { font-size: 1rem; margin: 0 !important; }'
        . '.mit-menu-row > .mit-menu-icon > :not(i) { display: none; }'
        . '.mit-menu-filtering .mit-menu-row { display: block; border: 0; padding: 0; margin: 0; }'
        . '.mit-menu-filtering .mit-menu-row > .mit-menu-icon { display: block; font-size: inherit; padding: var(--bs-dropdown-item-padding-y) var(--bs-dropdown-item-padding-x); border-radius: 0; }'
        . '.mit-menu-filtering .mit-menu-row > .mit-menu-icon > i { font-size: inherit; margin-right: .5rem !important; }'
        . '.mit-menu-row > .mit-menu-icon[hidden], .dropdown-menu[data-mit-menu] [hidden] { display: none !important; }'
        . '.dropdown-header.mit-menu-head { font-size: .68rem; font-weight: 600; letter-spacing: .06em; text-transform: uppercase; text-align: left; padding: .45rem 1rem .15rem; }</style>'
        . (function_exists('mitNinjaPageScript') ? mitNinjaPageScript() : '');
}

/*
 * Pictures from other sites in a ticket's messages show straight away (the user's choice, Dec 17 - 26.12.12.1): ITFlow 26.12.12 holds
 * them back behind "Show Pictures" (ticketRemoteImagesHold in functions/ticket_pictures.php - so a sender's tracking pixel can't tell
 * when an agent read it, or from where); one guarded line there returns the HTML as it is, so the note never shows either.
 */
function mitRemoteImagesShown() {
    return true;
}

/** agent/ajax.php?mit_ticket_layout: Read / unread (scope read | unread). Answers in JSON and stops. */
function mitTicketLayoutAjax(array $post) {
    global $session_user_id;
    header('Content-Type: application/json');
    $scope = (string) ($post['scope'] ?? '');
    if (!in_array($scope, ['read', 'unread'], true) || !mitTicketReadSet(intval($session_user_id), intval($post['ticket_id'] ?? 0), $scope === 'read')) {
        http_response_code(in_array($scope, ['read', 'unread'], true) ? 403 : 400);
        echo json_encode(['error' => in_array($scope, ['read', 'unread'], true) ? 'That ticket could not be marked.' : 'Customize layout was retired - only Read is kept.']);
        exit;
    }
    echo json_encode(['ok' => true]);
    exit;
}

/*
 * ---------- "Read" on the description ----------
 * A tech ticks Read once they have read a ticket's description, and it then starts folded away for them on that
 * ticket. Kept per tech in mit_user_preferences ticket.read: {"t<ticket id>": a short hash of the description},
 * the newest MIT_TICKET_READ_KEEP - an edited description shows again, as unread.
 */

const MIT_TICKET_READ_KEEP = 500;

function mitTicketReadHash($details) {
    return substr(md5((string) $details), 0, 12);
}

function mitTicketReadMap($user_id) {
    $map = json_decode((string) mitUserPreference($user_id, 'ticket.read', ''), true);
    return is_array($map) ? $map : [];
}

function mitTicketIsRead($user_id, $ticket_id, $details) {
    if (!$ticket_id) {
        return false;
    }
    return (mitTicketReadMap($user_id)['t' . intval($ticket_id)] ?? '') === mitTicketReadHash($details);
}

/** Tick or untick Read for this agent - false when the ticket is not one they can see. */
function mitTicketReadSet($user_id, $ticket_id, $read) {
    global $mysqli;
    $ticket_id = intval($ticket_id);
    if (!$ticket_id || lookupUserPermission('module_support') < 1) {
        return false;
    }
    $row = mysqli_fetch_assoc(mysqli_query($mysqli, "SELECT ticket_details, ticket_client_id FROM tickets WHERE ticket_id = $ticket_id LIMIT 1"));
    if (!$row || (intval($row['ticket_client_id']) && !hasClientAccess(intval($row['ticket_client_id'])))) {
        return false;
    }
    $map = mitTicketReadMap($user_id);
    unset($map["t$ticket_id"]);
    if ($read) {
        $map["t$ticket_id"] = mitTicketReadHash($row['ticket_details']);
        $map = array_slice($map, -MIT_TICKET_READ_KEEP, null, true);
    }
    mitSetUserPreference($user_id, 'ticket.read', json_encode($map));
    return true;
}
