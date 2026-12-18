<?php

/*
 * Mountaineer IT - our features through ITFlow's REST API (Nov 23, 26.12.1.1 - the user's request). Endpoints in api/v1/mit_*:
 * service boards (mit_boards read / move), timesheets and payroll (mit_timesheets, mit_payroll, mit_charge_codes, mit_leave,
 * mit_reimbursements - read only), ticket parts (mit_ticket_parts read / create / update / remove - on ITFlow's parts since 26.12.12) and the usage counts (mit_usage). Plus
 * our fields on ITFlow's own reads (mitApiExtras - one line in api/v1/read_output.php): a ticket's service board; an invoice's,
 * quote's or recurring invoice's percentage discount and minimum-commit lines; an invoice's QuickBooks state; a contract's
 * unlimited hours.
 *
 * Rules: each endpoint runs as the key's user (api/v1/enforce_api_rbac.php - module + client limits) and goes through the same
 * functions the pages use, so the same checks, history and audit lines apply. What things cost us never goes out
 * (mitApiHideCost, MIT_API_HIDDEN - parts' unit_cost too), and nothing here reaches the AI helper, the password vault or any
 * integration secret.
 */

/** Stop with an error: HTTP $code and {"success": "False", "message": ...}. */
function mitApiFail($code, $message) {
    global $return_arr;
    $texts = [400 => 'Bad Request', 403 => 'Forbidden', 404 => 'Not Found', 409 => 'Conflict', 503 => 'Service Unavailable'];
    header("HTTP/1.1 $code " . ($texts[$code] ?? 'Error'));
    $return_arr['success'] = "False";
    $return_arr['message'] = $message;
    echo json_encode($return_arr);
    exit();
}

/**
 * Answer a read with a list: ITFlow's shape ({"success", "count", "data"}), a page of it by the request's limit / offset. An
 * empty page answers success "True", count 0, data [] (ITFlow's reads say "False" there - ours say it plainly).
 */
function mitApiList(array $rows, $page = true) {
    global $return_arr, $limit, $offset;
    $rows = array_values($rows);
    $total = count($rows);
    if ($page) {
        $rows = array_slice($rows, max(0, intval($offset)), max(1, intval($limit ?: 50)));
    }
    $return_arr['success'] = "True";
    $return_arr['count'] = count($rows);
    $return_arr['total'] = $total;
    $return_arr['data'] = mitApiHideCost($rows);
    echo json_encode($return_arr);
    exit();
}

/** Answer a write that worked: {"success": "True", "message", "data": [$data]}. */
function mitApiDone($message, array $data = []) {
    global $return_arr;
    $return_arr['success'] = "True";
    $return_arr['message'] = $message;
    $return_arr['count'] = 1;
    $return_arr['data'] = [mitApiHideCost([$data])[0]];
    echo json_encode($return_arr);
    exit();
}

/** Minutes as hours, two places. */
function mitApiHours($minutes) {
    return round(floatval($minutes) / 60, 2);
}

/** A date parameter (YYYY-MM-DD), or $default when absent; a bad one stops the request. */
function mitApiDate($name, $default) {
    $value = trim((string) ($_GET[$name] ?? $_POST[$name] ?? ''));
    if ($value === '') {
        return $default;
    }
    $d = DateTime::createFromFormat('!Y-m-d', $value);
    if (!$d || $d->format('Y-m-d') !== $value) {
        mitApiFail(400, "$name must be a date written YYYY-MM-DD.");
    }
    return $value;
}

/** A ticket the key's user can reach (Support is checked by the enforcer; this adds the client limits), or a 404. */
function mitApiTicket($ticket_id) {
    global $mysqli;
    $ticket_id = intval($ticket_id);
    $ticket = $ticket_id ? mysqli_fetch_assoc(mysqli_query($mysqli, "SELECT * FROM tickets WHERE ticket_id = $ticket_id")) : null;
    if (!$ticket || !apiUserCanAccessClient(intval($ticket['ticket_client_id']))) {
        mitApiFail(404, 'No ticket with that ticket_id (for a client this key can reach).');
    }
    return $ticket;
}

/*
 * ---------- our fields on ITFlow's own reads ----------
 */

/**
 * api/v1/read_output.php's hook: add our fields to the rows of an ITFlow read ($resource = the endpoint's folder, from the
 * enforcer). Each field is named mit_* so it can't collide with one of ITFlow's.
 */
function mitApiExtras(array $rows, $resource) {
    $ids = function ($key) use ($rows) {
        return array_values(array_filter(array_map(function ($r) use ($key) {
            return intval($r[$key] ?? 0);
        }, $rows)));
    };
    try {
        switch ((string) $resource) {
            case 'tickets':
                if (function_exists('mitBoardsReady') && mitBoardsReady() && mitBoards()) {
                    $of = mitApiBoardsOf($ids('ticket_id'));
                    foreach ($rows as &$row) {
                        $board = $of[intval($row['ticket_id'] ?? 0)] ?? null;
                        $row['mit_board_id'] = $board ? intval($board['board_id']) : null;
                        $row['mit_board_name'] = $board['board_name'] ?? null;
                    }
                    unset($row);
                }
                break;
            case 'invoices':
                $rows = mitApiBillingExtras($rows, 'invoice', 'invoice_id');
                if (function_exists('mitQboReady') && mitQboReady() && mitQboConnected()) {
                    $states = mitQboInvoiceStates($ids('invoice_id'));
                    foreach ($rows as &$row) {
                        $s = $states[intval($row['invoice_id'] ?? 0)] ?? null;
                        $row['mit_quickbooks'] = $s ? ['approval' => $s['approval'], 'batch_entry' => $s['entry'], 'entered_by_hand' => (bool) $s['manual']] : null;
                    }
                    unset($row);
                }
                break;
            case 'quotes':
                $rows = mitApiBillingExtras($rows, 'quote', 'quote_id');
                break;
            case 'recurring_invoices':
                $rows = mitApiBillingExtras($rows, 'recurring', 'recurring_invoice_id');
                break;
            case 'contracts':
                // ITFlow's own contract_unlimited_hours since 26.12.9 - kept under our older name for callers that read it
                foreach ($rows as &$row) {
                    if (is_array($row) && array_key_exists('contract_monthly_hours', $row)) {
                        $row['mit_unlimited_hours'] = !empty($row['contract_unlimited_hours']);
                    }
                }
                unset($row);
                break;
        }
    } catch (Throwable $e) {
        error_log('mitApiExtras: ' . $e->getMessage()); // never break ITFlow's read
    }
    return $rows;
}

/**
 * Percentage discount and minimum-commit lines on billing reads - ITFlow's own since 26.12.9 (<doc>_discount_percent, item_minimum),
 * kept under our older names (mit_discount_percent, mit_minimum_lines) for callers that read them. ITFlow has no discount product.
 */
function mitApiBillingExtras(array $rows, $type, $id_key) {
    global $mysqli;
    $prefix = ['invoice' => 'invoice', 'quote' => 'quote', 'recurring' => 'recurring_invoice'][$type];
    $items = ['invoice' => ['invoice_items', 'item_invoice_id'], 'quote' => ['quote_items', 'item_quote_id'], 'recurring' => ['recurring_invoice_items', 'item_recurring_invoice_id']][$type];
    $minimums = [];
    $ids = array_filter(array_map(function ($row) use ($id_key) { return is_array($row) ? intval($row[$id_key] ?? 0) : 0; }, $rows));
    if ($ids) {
        $sql = @mysqli_query($mysqli, "SELECT item_id, {$items[1]} AS doc_id, item_minimum FROM {$items[0]} WHERE {$items[1]} IN (" . implode(',', $ids) . ") AND item_minimum IS NOT NULL ORDER BY item_order, item_id");
        while ($sql && ($r = mysqli_fetch_assoc($sql))) {
            $minimums[intval($r['doc_id'])][] = ['item_id' => intval($r['item_id']), 'minimum' => floatval($r['item_minimum'])];
        }
    }
    foreach ($rows as &$row) {
        $id = is_array($row) ? intval($row[$id_key] ?? 0) : 0;
        if (!$id) {
            continue;
        }
        $percent = $row["{$prefix}_discount_percent"] ?? null;
        $row['mit_discount_percent'] = $percent === null || $percent === '' ? null : floatval($percent);
        $row['mit_discount_product_id'] = null;
        $row['mit_minimum_lines'] = $minimums[$id] ?? [];
    }
    unset($row);
    return $rows;
}

/*
 * ---------- service boards ----------
 */

/** Each ticket's board row: ticket_id => board (no row of ours = the default board). Archived boards count as the default. */
function mitApiBoardsOf(array $ticket_ids) {
    global $mysqli;
    $ticket_ids = array_values(array_filter(array_map('intval', $ticket_ids)));
    $boards = mitBoards();
    $default = mitBoardDefaultId();
    $out = [];
    if (!$ticket_ids || !$boards) {
        return $out;
    }
    $of = array_fill_keys($ticket_ids, $default);
    $result = mysqli_query($mysqli, "SELECT ticket_id, board_id FROM mit_ticket_boards WHERE ticket_id IN (" . implode(',', $ticket_ids) . ")");
    while ($row = mysqli_fetch_row($result)) {
        $of[intval($row[0])] = isset($boards[intval($row[1])]) ? intval($row[1]) : $default;
    }
    foreach ($of as $ticket_id => $board_id) {
        if (isset($boards[$board_id])) {
            $out[$ticket_id] = $boards[$board_id];
        }
    }
    return $out;
}

/** A board as the API shows it: no styling, its members and open tickets (only those the key's clients allow). */
function mitApiBoard(array $board, array $open) {
    $members = [];
    foreach (mitBoardMembers($board['board_id']) as $user_id => $m) {
        $members[] = ['user_id' => $user_id, 'user_name' => $m['user_name'], 'notify' => (bool) $m['notify']];
    }
    return [
        'board_id' => intval($board['board_id']),
        'board_name' => $board['board_name'],
        'board_description' => $board['board_description'] ?? null,
        'board_is_default' => (bool) intval($board['board_is_default']),
        'board_auto_assign' => (bool) intval($board['board_assign'] ?? 0),
        'open_tickets' => intval($open[intval($board['board_id'])] ?? 0),
        'members' => $members,
    ];
}

/** Open tickets per board, among the clients the key's user can reach: board_id => count. */
function mitApiBoardOpenCounts() {
    global $mysqli;
    $counts = [];
    $result = mysqli_query($mysqli, "SELECT " . mitBoardSql('tickets') . " AS board_id, COUNT(*) FROM tickets
        WHERE ticket_closed_at IS NULL AND ticket_resolved_at IS NULL AND ticket_archived_at IS NULL" . clientScopeSql('tickets.ticket_client_id') . " GROUP BY 1");
    while ($row = mysqli_fetch_row($result)) {
        $counts[intval($row[0])] = intval($row[1]);
    }
    return $counts;
}

/*
 * ---------- timesheets ----------
 */

/** Stop unless timesheets are on and set up. */
function mitApiTsRequire() {
    if (!function_exists('moduleOn') || !moduleOn('timesheets')) {
        mitApiFail(503, 'Timesheets are switched off here (Admin > Settings > Modules), or need the database update.');
    }
}

/**
 * The people the key's user may see timesheets of - their own, their reports, or everyone with Timesheets View (as
 * ITFlow's timesheetVisibleUsers) - with anyone who has hours in the dates. A user_id parameter narrows it (refused if not visible).
 */
function mitApiTsPeople($from, $to) {
    global $session_user_id;
    $users = timesheetUsers(timesheetUsersWithActivity($from, $to));
    if (timesheetLevel() < 1) {
        $users = array_intersect_key($users, array_flip(array_merge(timesheetMyReports(), [intval($session_user_id)])));
    }
    $one = intval($_GET['user_id'] ?? 0);
    if ($one) {
        if (!timesheetMaySee($one)) {
            mitApiFail(403, "The key's user may not see that person's timesheets (needs Timesheets view, or to be their approver).");
        }
        $users = array_intersect_key(timesheetUsers([$one]), [$one => true]);
    }
    return $users;
}

/** The dates asked for: from / to, or the pay period holding `period` (any date in it), else the last finished period. */
function mitApiTsRange() {
    if (isset($_GET['period']) && $_GET['period'] !== '') {
        $p = timesheetPeriodFor(mitApiDate('period', date('Y-m-d')));
        return [$p['start'], $p['end']];
    }
    $last = timesheetPeriodShift(timesheetPeriodFor(), -1);
    $from = mitApiDate('from', $last['start']);
    $to = mitApiDate('to', isset($_GET['from']) ? $from : $last['end']);
    if ($to < $from) {
        mitApiFail(400, 'to is before from.');
    }
    if ((strtotime($to) - strtotime($from)) / 86400 > 400) {
        mitApiFail(400, 'Ask for at most 400 days at a time.');
    }
    return [$from, $to];
}

/** One person's totals (ITFlow's timesheetTotals, minutes) as hours for the API. */
function mitApiTsHours(array $t, array $codes) {
    $by_code = [];
    foreach ($t['codes'] as $code_id => $minutes) {
        if ($minutes) {
            $by_code[] = ['code_id' => intval($code_id), 'code_name' => $codes[$code_id]['charge_code_name'] ?? "Code $code_id", 'hours' => mitApiHours($minutes)];
        }
    }
    return [
        'billable_ticket_hours' => mitApiHours($t['billable']),
        'other_ticket_hours' => mitApiHours($t['other']),
        'code_hours' => $by_code,
        'unaccounted_hours' => mitApiHours($t['auto_lost']),
        'not_on_a_code_hours' => mitApiHours($t['unallocated']),
        'not_clocked_hours' => mitApiHours($t['not_clocked']),
        'paid_break_hours' => mitApiHours($t['break_paid']),
        'worked_hours' => mitApiHours($t['worked']),
        'leave_hours' => mitApiHours($t['leave']),
        'unpaid_hours' => mitApiHours($t['unpaid']),
        'paid_hours' => mitApiHours($t['paid']),
        'regular_hours' => mitApiHours($t['regular']),
        'overtime_hours' => mitApiHours($t['overtime']),
        'double_time_hours' => mitApiHours($t['double']),
        'meal_premium_hours' => mitApiHours($t['meal_premium']),
        'rest_premium_hours' => mitApiHours($t['rest_premium']),
        'total_hours' => mitApiHours($t['total']),
        'billable_percent' => $t['accounted'] ? round($t['billable'] / $t['accounted'] * 100, 1) : null,
        'california_rules' => (bool) $t['ca'],
    ];
}

/** A person's identity for payroll rows. */
function mitApiTsPerson($user_id, array $user) {
    $p = timesheetPerson($user_id);
    return ['user_id' => intval($user_id), 'user_name' => $user['user_name'], 'user_email' => $user['user_email'],
        'employee_id' => $p['employee_id'] !== '' ? $p['employee_id'] : null, 'pay_type' => $p['pay_type']];
}

/*
 * ---------- ticket parts ----------
 */

/** Stop unless ticket parts can be used: ITFlow's parts (26.12.12) and our add-ons' table (M077). */
function mitApiPartsRequire() {
    if (!function_exists('mitPartExtrasReady') || !mitPartExtrasReady()) {
        mitApiFail(503, 'Ticket parts need ITFlow 26.12.12\'s database update and ours (M077).');
    }
}

/** The ticket a part write acts on: reachable, and not closed. */
function mitApiPartsTicket($ticket_id) {
    mitApiPartsRequire();
    $ticket = mitApiTicket($ticket_id);
    if (!empty($ticket['ticket_closed_at'])) {
        mitApiFail(409, 'The ticket is closed.');
    }
    return $ticket;
}

/** A part by id (its ticket's client reachable), or a 404. */
function mitApiPartRow($part_id) {
    mitApiPartsRequire();
    $part = ticketPartRow(intval($part_id));
    if (!$part || !apiUserCanAccessClient(intval($part['ticket_client_id']))) {
        mitApiFail(404, 'No part with that part_id (on a ticket of a client this key can reach).');
    }
    return $part;
}

/** Saves a part from the API's fields (ITFlow's ticketPartSave, then our source / cost). [part_id, message] or a 400. */
function mitApiPartSave(array $ticket, array $in, $part_id = 0) {
    $old = $part_id ? ticketPartRow($part_id) : null;
    $fields = [
        'product_id' => intval($in['product_id'] ?? ($old['ticket_part_product_id'] ?? 0)),
        'name' => (string) ($in['name'] ?? ($old['ticket_part_name'] ?? '')),
        'description' => (string) ($in['description'] ?? ($old['ticket_part_description'] ?? '')),
        'quantity' => (string) ($in['quantity'] ?? ($old['ticket_part_quantity'] ?? '')),
        'price' => isset($in['unit_price']) ? (string) $in['unit_price'] : ($old && $old['ticket_part_price'] !== null ? (string) $old['ticket_part_price'] : ''),
        'asset_id' => intval($in['asset_id'] ?? ($old['ticket_part_asset_id'] ?? 0)),
    ];
    $saved = ticketPartSave(intval($ticket['ticket_id']), $fields, intval($part_id), $error);
    if (!$saved) {
        mitApiFail(400, $error);
    }
    $x = mitPartExtra($saved);
    $note = mitPartAfterSave($saved, ['mit_part_present' => 1, 'mit_part_source' => (string) ($in['source'] ?? $x['source'])]
        + (isset($in['unit_cost']) ? ['mit_part_cost' => (string) $in['unit_cost']] : []));
    return [$saved, ($part_id ? 'Part saved' : 'Part added') . $note . '.'];
}

/** A part as the API shows it (ITFlow's row + ours) - never our cost. */
function mitApiPart(array $p) {
    $x = mitPartExtra($p['ticket_part_id']);
    $status = $x['source'] === 'other' ? 'on hand' : 'from stock';
    if ($x['source'] === 'order') {
        $status = ['waiting' => 'waiting to order', 'ordered' => 'ordered', 'cancelled' => 'not ordered'][(string) $x['order_status']] ?? (string) $x['order_status'];
    }
    return [
        'part_id' => intval($p['ticket_part_id']), 'ticket_id' => intval($p['ticket_part_ticket_id']), 'client_id' => intval($p['ticket_client_id'] ?? 0),
        'name' => $p['ticket_part_name'], 'description' => $p['ticket_part_description'], 'quantity' => (float) $p['ticket_part_quantity'],
        'unit_price' => $p['ticket_part_price'] === null ? null : (float) $p['ticket_part_price'],
        'product_id' => intval($p['ticket_part_product_id']) ?: null, 'asset_id' => intval($p['ticket_part_asset_id']) ?: null, 'source' => $x['source'],
        'status' => $status, 'billable' => intval($p['ticket_part_billable']) === 1, 'order_item_id' => intval($x['order_item_id']) ?: null,
        'po_id' => intval($x['po_id'] ?? 0) ?: null, 'po_number' => $x['po_number'] ?? null,
        'invoice_id' => intval($p['ticket_part_invoice_id']) ?: null, 'invoice_number' => intval($p['ticket_part_invoice_id']) ? $p['invoice_prefix'] . $p['invoice_number'] : null,
        'created_by' => intval($p['ticket_part_created_by']) ?: null, 'created_at' => $p['ticket_part_created_at'],
    ];
}
