<?php

/*
 * Mountaineer IT - switches for the emails and app notices that scheduling, service boards, purchase orders and timesheets send.
 * `mit_settings` notify_<key> ('0' = off; no row = on, so nothing changes until a box is unticked). Checked by `mitNotifyOn($key)`
 * inside our own senders, and the booking defaults by ITFlow's ticketMailSchedule (guarded lines in functions/ticket.php).
 * Where they are set (26.12.7.1 - ITFlow removed Admin > Settings > Notifications; the user's choice, by topic): the booking defaults
 * and board notices on Settings > Tickets after "Emails about a ticket" (`mitNotificationSections('tickets')` - one line in
 * admin/settings_ticket.php, saved with `mitNotificationsSave($_POST)` in admin/post/settings_ticket.php), purchase order notices on
 * Billing > Purchase Orders (`mitNotificationSections('purchase_order')`, admin/settings_purchase_order.php / its post handler), and
 * timesheet notices on Admin > Timesheets' Settings tab (`mitNotificationSwitchesHtml('timesheets')`, saved by mit_ts_settings_save).
 * Each form posts `mit_notify_present` = its group, so a save touches only that group's switches.
 */

/** The switches: key => [section, label, help, column app|tech, group - the page it is on]. */
function mitNotificationSwitches() {
    return [
        'board_app' => ['Service boards', 'Ticket landed on or was moved to a service board', 'The bell notice to the board\'s members who have notices on (Settings > Boards).', 'app', 'tickets'],
        'board_email' => ['Service boards', 'Ticket landed on or was moved to a service board', 'The email to those members.', 'tech', 'tickets'],
        'po_app' => ['Notices', 'Purchase order waiting for approval', 'The bell notice to the approvers.', 'app', 'purchase_order'],
        'po_email' => ['Notices', 'Purchase order waiting for approval', 'The email to the approvers.', 'tech', 'purchase_order'],
        'timesheet_app' => ['Notices', 'Timesheet notices (sent back, approved, changed by someone else, reminders)', 'The bell notice to the person. When reminders go out is set above.', 'app', 'timesheets'],
        'timesheet_email' => ['Notices', 'Timesheet notices (sent back, approved, changed by someone else, reminders)', 'The email to the person.', 'tech', 'timesheets'],
    ];
}

/** Is this notice switched on? (no setting = on) */
function mitNotifyOn($key) {
    return function_exists('mitSetting') ? (string) mitSetting("notify_$key", '1') !== '0' : true;
}

/** One notice's "In the bell" / "By email" switches, with its help. HTML. */
function mitNotificationFieldHtml($label, array $columns) {
    $help = implode(' ', array_map(function ($c) { return $c[1]; }, $columns));
    $first = reset($columns)[0];
    $html = '<div class="itflow-settings-field mb-3" data-setting="mit_notify_' . escapeHtml($first) . '"><div class="form-label">' . escapeHtml($label) . '</div><div class="d-flex flex-wrap gap-4">';
    foreach (['app' => 'In the bell', 'tech' => 'By email'] as $column => $what) {
        if (isset($columns[$column])) {
            $key = $columns[$column][0];
            $html .= '<div class="form-check form-switch mb-0"><input type="checkbox" class="form-check-input" role="switch" name="mit_notify[' . $key . ']" value="1" id="mitNotify_' . $key
                . '" data-mit-notify="' . $key . '"' . (mitNotifyOn($key) ? ' checked' : '') . '><label class="form-check-label" for="mitNotify_' . $key . '">' . $what . '</label></div>';
        }
    }
    return $html . '</div><div class="form-text">' . escapeHtml($help) . '</div></div>';
}

/** A group's switches by section: section => label => column => [key, help]. */
function mitNotificationRows($group) {
    $rows = [];
    foreach (mitNotificationSwitches() as $key => [$section, $label, $help, $column, $switch_group]) {
        if ($switch_group === $group) {
            $rows[$section][$label][$column] = [$key, $help];
        }
    }
    return $rows;
}

/**
 * Our switches as sections of one of ITFlow's settings pages, built like its own (settingsSectionStart): 'tickets' - who is emailed
 * when a ticket is booked, and the service board notices; 'purchase_order' - the approvers' notices.
 */
function mitNotificationSections($group) {
    if (!function_exists('settingsSectionStart')) {
        return '';
    }
    $about = [
        'Service boards' => 'What a board\'s members hear when a ticket lands on their board. Each member turns theirs on or off in Settings > Boards.',
        'Notices' => 'What approvers hear when a purchase order is waiting for them.',
    ];
    $html = '<input type="hidden" name="mit_notify_present" value="' . escapeHtml($group) . '">';
    if ($group === 'tickets') {
        $html .= settingsSectionStart('mit-scheduling', 'Ticket booked, moved or cancelled', 'Who is emailed, with a calendar invite. These are the defaults - the Schedule window and Dispatch show them as ticks to change for one booking. Everyone but the tech also needs "Email clients about their tickets" above. Techs whose Outlook calendar is synced get the booking there either way.')
            . '<div class="itflow-settings-field" data-setting="mit_schedule" data-mit-notify-section="Scheduling">' . mitScheduleDefaultsTable() . '</div>'
            . settingsSectionEnd();
    }
    foreach (mitNotificationRows($group) as $section => $labels) {
        $html .= settingsSectionStart('mit-' . $group . '-' . strtolower(preg_replace('/[^A-Za-z]+/', '-', $section)), $section, escapeHtml($about[$section] ?? ''))
            . '<div data-mit-notify-section="' . escapeHtml($section) . '">';
        foreach ($labels as $label => $columns) {
            $html .= mitNotificationFieldHtml($label, $columns);
        }
        $html .= '</div>' . settingsSectionEnd();
    }
    return $html;
}

/** A group's switches as plain fields, for a page of ours (Admin > Timesheets). HTML. */
function mitNotificationSwitchesHtml($group) {
    $html = '<input type="hidden" name="mit_notify_present" value="' . escapeHtml($group) . '">';
    foreach (mitNotificationRows($group) as $labels) {
        foreach ($labels as $label => $columns) {
            $html .= mitNotificationFieldHtml($label, $columns);
        }
    }
    return $html;
}

/** Save the switches of the group the form posted (mit_notify_present) - returns what changed, as lines for settingsSave / the audit log. */
function mitNotificationsSave(array $post) {
    $group = (string) ($post['mit_notify_present'] ?? '');
    if ($group === '' || $group === '1') {
        return [];
    }
    $changed = [];
    $on = (array) ($post['mit_notify'] ?? []);
    foreach (mitNotificationSwitches() as $key => $switch) {
        if ($switch[4] !== $group) {
            continue;
        }
        $value = empty($on[$key]) ? '0' : '1';
        if ((mitNotifyOn($key) ? '1' : '0') !== $value) {
            $changed[] = $switch[1] . ' (' . ($switch[3] === 'app' ? 'bell' : 'email') . ') ' . ($value === '1' ? 'on' : 'off');
        }
        mitSetSetting("notify_$key", $value);
    }
    if ($group !== 'tickets') {
        return $changed;
    }
    $schedule = (array) ($post['mit_schedule'] ?? []);
    foreach (['remote', 'onsite'] as $mode) {
        $now = mitScheduleDefaults($mode === 'onsite');
        foreach (MIT_SCHEDULE_WHO as $who => $label) {
            $value = empty($schedule[$mode][$who]) ? '0' : '1';
            if ((!empty($now[$who]) ? '1' : '0') !== $value) {
                $changed[] = ucfirst($mode) . " bookings: $label " . ($value === '1' ? 'emailed' : 'not emailed');
            }
            mitSetSetting("notify_schedule_{$mode}_$who", $value);
        }
        $extra = implode(', ', mitScheduleEmails((string) ($schedule[$mode]['extra'] ?? '')));
        $bad = array_filter(preg_split('/[\s,;]+/', (string) ($schedule[$mode]['extra'] ?? '')), function ($word) {
            return trim($word) !== '' && !filter_var(trim($word), FILTER_VALIDATE_EMAIL);
        });
        if ($bad) {
            $changed[] = ucfirst($mode) . ' bookings: left out ' . implode(', ', array_slice($bad, 0, 3)) . ' - not an email address';
        }
        if ($extra !== implode(', ', (array) ($now['extra'] ?? []))) {
            $changed[] = ucfirst($mode) . ' bookings: also email ' . ($extra !== '' ? $extra : 'nobody');
        }
        mitSetSetting("notify_schedule_{$mode}_extra", $extra);
    }
    return $changed;
}

/*
 * ---------- who is emailed when a ticket is scheduled ----------
 * Defaults per kind of visit (remote / onsite) on Settings > Tickets; the Schedule window and Dispatch's dialog show them as ticks to
 * change for one booking ($GLOBALS['mit_schedule_notify'], set by mitScheduleNotifyFromPost). Read in ITFlow's ticketMailSchedule through
 * mitScheduleNotify (tech, contact, watchers) and mitScheduleExtraRecipients (site contact, client's primary contact, extra addresses). Everyone
 * but the tech also needs ITFlow's "Email clients about their tickets". Cancellations follow the booking's kind.
 */

const MIT_SCHEDULE_WHO = ['tech' => 'Assigned tech', 'contact' => 'Ticket contact', 'watchers' => 'CCs', 'site' => "The site's contact",
    'primary' => "Client's primary contact"];
const MIT_SCHEDULE_DEFAULT_ON = ['tech', 'contact', 'watchers'];

/** Valid addresses from a typed list (commas, semicolons, spaces or lines), at most 10. */
function mitScheduleEmails($text) {
    $out = [];
    foreach (preg_split('/[\s,;]+/', (string) $text) as $email) {
        $email = strtolower(trim($email));
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) && !in_array($email, $out, true)) {
            $out[] = $email;
        }
    }
    return array_slice($out, 0, 10);
}

/** The company's defaults for remote (false) or onsite (true) visits: who => bool, plus 'extra' => [emails]. */
function mitScheduleDefaults($onsite) {
    $mode = $onsite ? 'onsite' : 'remote';
    $out = [];
    foreach (array_keys(MIT_SCHEDULE_WHO) as $who) {
        $out[$who] = (string) mitSetting("notify_schedule_{$mode}_$who", in_array($who, MIT_SCHEDULE_DEFAULT_ON, true) ? '1' : '0') !== '0';
    }
    $out['extra'] = mitScheduleEmails((string) mitSetting("notify_schedule_{$mode}_extra", ''));
    return $out;
}

/**
 * Who to email for this ticket's booking: the choice made for this booking (kept in mit_ticket_schedule_notify, M042, so a later move
 * or cancellation without ticks emails the same people), else the defaults for its kind of visit.
 */
function mitScheduleChoice($ticket_id) {
    global $mysqli;
    $ticket_id = intval($ticket_id);
    $kept = mitScheduleKeptReady();
    if (isset($GLOBALS['mit_schedule_notify']) && is_array($GLOBALS['mit_schedule_notify'])) {
        $choice = $GLOBALS['mit_schedule_notify'];
        if ($kept && $ticket_id) {
            $json = escapeSql(json_encode($choice));
            mysqli_query($mysqli, "INSERT INTO mit_ticket_schedule_notify SET ticket_id = $ticket_id, choice = '$json' ON DUPLICATE KEY UPDATE choice = '$json'");
        }
    } else {
        $stored = $kept && $ticket_id ? json_decode((string) (mysqli_fetch_row(mysqli_query($mysqli, "SELECT choice FROM mit_ticket_schedule_notify WHERE ticket_id = $ticket_id"))[0] ?? ''), true) : null;
        if (is_array($stored)) {
            $choice = $stored;
        } else {
            $onsite = intval(mysqli_fetch_row(mysqli_query($mysqli, "SELECT ticket_onsite FROM tickets WHERE ticket_id = $ticket_id"))[0] ?? 0);
            $choice = mitScheduleDefaults($onsite);
        }
    }
    // Admin > Mail previews show every email the booking can send, whatever is ticked
    if (function_exists('emailCapturing') && emailCapturing()) {
        foreach (array_keys(MIT_SCHEDULE_WHO) as $who) {
            $choice[$who] = true;
        }
    }
    // Dispatch's / the helper invite's "tech only"
    if (!empty($GLOBALS['mit_schedule_skip_contact'])) {
        foreach (array_keys(MIT_SCHEDULE_WHO) as $who) {
            $choice[$who] = $who === 'tech' ? ($choice['tech'] ?? true) : false;
        }
        $choice['extra'] = [];
    }
    return $choice;
}

/** Has database update M042 made the table that keeps a booking's choice? */
function mitScheduleKeptReady() {
    global $mysqli;
    static $ready = null;
    if ($ready === null) {
        try {
            $ready = mysqli_num_rows(mysqli_query($mysqli, "SHOW TABLES LIKE 'mit_ticket_schedule_notify'")) === 1;
        } catch (Throwable $e) {
            $ready = false;
        }
    }
    return $ready;
}

/** The email choice kept for a booked ticket (mit_ticket_schedule_notify), or null - none kept, or the ticket isn't booked. */
function mitScheduleKeptChoice($ticket_id) {
    global $mysqli;
    $ticket_id = intval($ticket_id);
    if (!$ticket_id || !mitScheduleKeptReady()) {
        return null;
    }
    $row = mysqli_fetch_row(mysqli_query($mysqli, "SELECT choice FROM mit_ticket_schedule_notify JOIN tickets ON tickets.ticket_id = mit_ticket_schedule_notify.ticket_id
        WHERE mit_ticket_schedule_notify.ticket_id = $ticket_id AND ticket_schedule IS NOT NULL"));
    $choice = $row ? json_decode((string) $row[0], true) : null;
    return is_array($choice) ? $choice : null;
}

/** Is $who (tech | contact | watchers | site | primary) emailed for this ticket's booking? $row: a ticket row (ticket_id). */
function mitScheduleNotify($row, $who) {
    $ticket_id = is_array($row) ? intval($row['ticket_id'] ?? 0) : intval($row);
    return !empty(mitScheduleChoice($ticket_id)[$who]);
}

/** Read the ticks posted with a booking (the Schedule window, Dispatch). */
function mitScheduleNotifyFromPost(array $post) {
    if (empty($post['mit_schedule_notify_present'])) {
        return;
    }
    $on = (array) ($post['mit_schedule_notify'] ?? []);
    $choice = [];
    foreach (array_keys(MIT_SCHEDULE_WHO) as $who) {
        $choice[$who] = !empty($on[$who]);
    }
    $choice['extra'] = mitScheduleEmails((string) ($post['mit_schedule_notify_extra'] ?? ''));
    $GLOBALS['mit_schedule_notify'] = $choice;
}

/** The ticket's site contact and the client's primary contact: who => [email, name] (only those with an address). */
function mitScheduleOtherContacts($ticket_id) {
    global $mysqli;
    $ticket_id = intval($ticket_id);
    $out = [];
    $site = mysqli_fetch_assoc(mysqli_query($mysqli, "SELECT c.contact_email, c.contact_name FROM tickets t
        JOIN locations l ON l.location_id = IF(t.ticket_location_id > 0, t.ticket_location_id, (SELECT contact_location_id FROM contacts WHERE contact_id = t.ticket_contact_id))
        JOIN contacts c ON c.contact_id = l.location_contact_id AND c.contact_archived_at IS NULL WHERE t.ticket_id = $ticket_id"));
    if ($site && filter_var($site['contact_email'], FILTER_VALIDATE_EMAIL)) {
        $out['site'] = [$site['contact_email'], $site['contact_name']];
    }
    $primary = mysqli_fetch_assoc(mysqli_query($mysqli, "SELECT c.contact_email, c.contact_name FROM tickets t
        JOIN contacts c ON c.contact_client_id = t.ticket_client_id AND c.contact_primary = 1 AND c.contact_archived_at IS NULL WHERE t.ticket_id = $ticket_id LIMIT 1"));
    if ($primary && filter_var($primary['contact_email'], FILTER_VALIDATE_EMAIL)) {
        $out['primary'] = [$primary['contact_email'], $primary['contact_name']];
    }
    return $out;
}

/**
 * The extra schedule emails (site contact, primary contact, typed addresses) - one guarded line in ITFlow's ticketMailSchedule queues
 * ITFlow's own booking email (with the calendar file) to them after the contact and watchers. Anyone those already reached is left
 * out ($contact_sent / $watchers_sent: whether ITFlow mailed the contact / the watchers). Returns emailQueue recipients.
 */
function mitScheduleExtraRecipients(array $row, $contact_sent, $watchers_sent) {
    global $mysqli;
    $ticket_id = intval($row['ticket_id']);
    $choice = mitScheduleChoice($ticket_id);
    $have = [];
    if ($contact_sent && !empty($row['contact_email'])) {
        $have[strtolower(trim((string) $row['contact_email']))] = true;
    }
    if ($watchers_sent) {
        $result = mysqli_query($mysqli, "SELECT ticket_cc_email FROM ticket_ccs WHERE ticket_cc_ticket_id = $ticket_id");
        while ($watcher = mysqli_fetch_row($result)) {
            $have[strtolower(trim((string) $watcher[0]))] = true;
        }
        // ITFlow's ticketMailSend also emails the client's primary / technical contacts who asked for every update
        if (function_exists('ticketColleagueRecipients')) {
            foreach (array_keys(ticketColleagueRecipients($ticket_id, 'update')) as $colleague) {
                $have[strtolower(trim((string) $colleague))] = true;
            }
        }
    }
    $people = [];
    foreach (mitScheduleOtherContacts($ticket_id) as $who => [$email, $name]) {
        if (!empty($choice[$who])) {
            $people[] = [$email, $name, $who === 'site' ? 'the contact at the site' : 'the primary contact'];
        }
    }
    foreach ((array) ($choice['extra'] ?? []) as $email) {
        $people[] = [$email, '', 'an address this booking is shared with'];
    }
    $company_name = (string) (billingCompany()['company_name'] ?? 'us');
    $out = [];
    foreach ($people as [$email, $name, $why]) {
        $key = strtolower(trim((string) $email));
        if ($key === '' || isset($have[$key]) || !filter_var($key, FILTER_VALIDATE_EMAIL)) {
            continue;
        }
        $have[$key] = true;
        // A typed address has no name: "Hello," to nobody in particular
        $out[] = ['email' => $email, 'name' => (string) $name, 'footnote' => "You get this as $why for $company_name's visit."] + ($name === '' ? ['greet' => ''] : []);
    }
    return $out;
}

/** Who is emailed for remote and onsite bookings - the defaults' table (Settings > Tickets). */
function mitScheduleDefaultsTable() {
    $defaults = ['remote' => mitScheduleDefaults(false), 'onsite' => mitScheduleDefaults(true)];
    $html = '<table class="table table-sm table-bordered mb-0 small" data-mit-schedule-defaults style="max-width: 40rem"><thead><tr><th>Who</th>'
        . '<th class="text-center"><i class="fas fa-headset me-1"></i>Remote</th><th class="text-center"><i class="fas fa-car me-1"></i>Onsite</th></tr></thead><tbody>';
    foreach (MIT_SCHEDULE_WHO as $who => $label) {
        $html .= '<tr><td>' . escapeHtml($label) . '</td>';
        foreach (['remote', 'onsite'] as $mode) {
            $html .= '<td class="text-center"><input type="checkbox" class="form-check-input" name="mit_schedule[' . $mode . '][' . $who . ']" value="1" data-mit-schedule="'
                . $mode . '-' . $who . '"' . ($defaults[$mode][$who] ? ' checked' : '') . '></td>';
        }
        $html .= '</tr>';
    }
    $html .= '<tr><td>Also email<div class="text-secondary">e.g. a front desk - commas between</div></td>';
    foreach (['remote', 'onsite'] as $mode) {
        $html .= '<td><input type="text" class="form-control form-control-sm" name="mit_schedule[' . $mode . '][extra]" maxlength="1000" data-mit-schedule="' . $mode
            . '-extra" value="' . escapeHtml(implode(', ', $defaults[$mode]['extra'])) . '" placeholder="none"></td>';
    }
    return $html . '</tr></tbody></table>';
}

/** The Schedule window: the ticks for this booking, switching to the onsite / remote defaults as the visit changes (agent/js/mit_schedule_notify.js). */
function mitScheduleNotifyField(array $row) {
    global $config_ticket_client_general_notifications;
    $ticket_id = intval($row['ticket_id']);
    $names = ['tech' => (string) ($row['user_name'] ?? ''), 'contact' => (string) ($row['contact_name'] ?? '')];
    foreach (mitScheduleOtherContacts($ticket_id) as $who => [$email, $name]) {
        $names[$who] = $name;
    }
    $watchers = count(ticketCcEmails(array_column(mysqli_fetch_all(mysqli_query($GLOBALS['mysqli'],
        "SELECT ticket_cc_email FROM ticket_ccs WHERE ticket_cc_ticket_id = $ticket_id"), MYSQLI_ASSOC), 'ticket_cc_email')));
    $defaults = ['0' => mitScheduleDefaults(false), '1' => mitScheduleDefaults(true)];
    $current = $defaults[intval($row['ticket_onsite']) ? '1' : '0'];
    // A booked ticket opens on the choice kept for it (as a calendar drag and Dispatch use it), not the company's defaults
    $kept = mitScheduleKeptChoice($ticket_id);
    if ($kept) {
        $current = $kept + $current;
        $current['extra'] = array_values(array_filter((array) ($current['extra'] ?? []), 'is_string'));
    }
    $html = '<div class="mb-3" data-mit-schedule-notify' . ($kept ? ' data-mit-kept="1"' : '') . ' data-defaults="' . escapeHtml(json_encode($defaults)) . '">'
        . '<input type="hidden" name="mit_schedule_notify_present" value="1"><label>Email</label><div class="d-flex flex-wrap gap-3 small">';
    foreach (MIT_SCHEDULE_WHO as $who => $label) {
        $detail = $who === 'watchers' ? ($watchers ? " ($watchers)" : ' (none)') : (($names[$who] ?? '') !== '' ? ' (' . $names[$who] . ')' : ' (none)');
        $html .= '<div class="form-check"><input class="form-check-input" type="checkbox" name="mit_schedule_notify[' . $who . ']" value="1" id="mitSchedNotify_' . $who
            . '" data-who="' . $who . '"' . ($current[$who] ? ' checked' : '') . '><label class="form-check-label" for="mitSchedNotify_' . $who . '">'
            . escapeHtml($label . $detail) . '</label></div>';
    }
    $html .= '</div><input type="text" class="form-control form-control-sm mt-2" name="mit_schedule_notify_extra" data-who="extra" maxlength="1000" placeholder="Also email (commas between)" value="'
        . escapeHtml(implode(', ', $current['extra'])) . '">';
    if (intval($config_ticket_client_general_notifications) !== 1) {
        $html .= '<div class="form-text">Emails to clients about their tickets are off (Settings > Tickets) - only the tech is emailed.</div>';
    }
    return $html . '</div><script src="' . mitAsset('/agent/js/mit_schedule_notify.js') . '"></script>';
}

