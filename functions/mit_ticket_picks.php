<?php

/*
 * Mountaineer IT - the ticket page's Board in the Details box changes in place, with ITFlow's own quick picker (js/quick_pick.js,
 * agent/ajax.php quick_pick_options / quick_pick_set) instead of opening a window - like Status, Priority and Assigned to.
 * Required from functions/mit_boards.php.
 *   mit_board     moves the ticket to another board (functions/mit_boards.php mitBoardMove - members told, round-robin)
 * SLA and Category were ours too (mit_sla / mit_category) until ITFlow 26.12.11 gave them in-place pickers of its own (ticketQuickSet) -
 * retired in 26.12.12.1, the user's choice. Same rights as the other pickers: Support edit and the ticket's client; an open, unresolved
 * ticket. Escalating (with a reason) stays in the ⋮ menu. A move that round-robin assigned reloads the page (`reload`).
 */

const MIT_TICKET_PICK_FIELDS = ['mit_board'];

/** The picker button - the same markup as ITFlow's quickPick() 'detail' style. */
function mitTicketPickButton($field, $ticket_id, $current, $inner, $title) {
    return '<button type="button" class="itflow-quick-pick itflow-quick-pick-detail ticket-prop-edit" data-quick-pick="' . escapeHtml($field) . '"'
        . ' data-quick-id="' . intval($ticket_id) . '" data-quick-current="' . escapeHtml((string) $current) . '" data-quick-style="detail"'
        . ' data-csrf="' . escapeHtml($_SESSION['csrf_token'] ?? '') . '" title="' . escapeHtml($title) . '" aria-haspopup="listbox" aria-expanded="false">'
        . '<span class="itflow-quick-pick-value">' . $inner . '</span><i class="fas fa-chevron-down ticket-prop-edit-icon" aria-hidden="true"></i></button>';
}

/** How the board reads in the Details box. */
function mitTicketPickHtml($field, $ticket_id) {
    return mitBoardBadge(mitBoardOf(intval($ticket_id)));
}

/** agent/ajax.php quick_pick_options (Support edit already checked): the choices, or null when the field is not ours. */
function mitTicketPickOptions($field) {
    if (!in_array($field, MIT_TICKET_PICK_FIELDS, true)) {
        return null;
    }
    $options = [];
    foreach (mitBoards() as $id => $board) {
        $options[] = ['value' => (string) $id, 'label' => $board['board_name'], 'color' => $board['board_color'],
            'description' => (string) $board['board_description']];
    }
    return $options;
}

/**
 * agent/ajax.php quick_pick_set: change it on each ticket - [http code, response] - or null when the field is not ours.
 * The response is what js/quick_pick.js redraws from (records id => current + html), plus `reload` when more of the page
 * changed.
 */
function mitTicketPickSet($field, $value, array $ticket_ids) {
    global $mysqli;
    if (!in_array($field, MIT_TICKET_PICK_FIELDS, true)) {
        return null;
    }
    $rows = [];
    foreach ($ticket_ids as $ticket_id) {
        $row = mysqli_fetch_assoc(mysqli_query($mysqli, "SELECT ticket_id, ticket_client_id, ticket_assigned_to, ticket_resolved_at, ticket_closed_at FROM tickets WHERE ticket_id = " . intval($ticket_id)));
        if (!$row || lookupUserPermission('module_support') < 2 || (intval($row['ticket_client_id']) && !hasClientAccess($row['ticket_client_id']))
            || !empty($row['ticket_closed_at']) || !empty($row['ticket_resolved_at'])) {
            return [403, ['error' => 'You cannot change that on these tickets.']];
        }
        $rows[intval($row['ticket_id'])] = $row;
    }
    if (!$rows) {
        return [403, ['error' => 'You cannot change that on these tickets.']];
    }

    $value = intval($value);
    $message = '';
    $reload = false;
    $records = [];
    foreach ($rows as $ticket_id => $row) {
        [$ok, $message] = mitBoardMove($ticket_id, $value);
        if (!$ok) {
            return [422, ['error' => strip_tags($message)]];
        }
        // Round-robin may have given it to someone - the Assigned to line shows that
        $now = intval(mysqli_fetch_row(mysqli_query($mysqli, "SELECT ticket_assigned_to FROM tickets WHERE ticket_id = $ticket_id"))[0] ?? 0);
        $reload = $reload || $now !== intval($row['ticket_assigned_to']);
        $html = mitTicketPickHtml($field, $ticket_id);
        $records[$ticket_id] = ['current' => (string) mitBoardOf($ticket_id), 'html' => ['list' => $html, 'detail' => $html]];
    }
    return [200, ['records' => $records, 'message' => count($rows) === 1 ? strip_tags($message) : 'Updated ' . count($rows) . ' tickets', 'reload' => $reload]];
}
