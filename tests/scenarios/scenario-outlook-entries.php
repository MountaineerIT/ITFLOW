<?php
/*
 * ITFlow calendar entries in a tech's Outlook (functions/mit_outlook.php mitOutlookEntries / mitOutlookSyncEntries, M072 - the user's
 * report Dec 9: an entry on ITFlow's calendar never reached Outlook). Against the Microsoft stand-in: an entry assigned to the linked
 * person is added (subject, UTC times, the ITFlow category), a move PATCHes it, an edit in Outlook is put back, an all-day entry is an
 * all-day event, an entry they made with nobody on it goes too, one made by them but assigned to someone else does not, a weekly entry
 * comes as one event per date, taken off them / archived = removed; ITFlow's emailed invitation for an entry they have a copy of is
 * taken out and not counted as busy time; disconnecting forgets the copies.
 */
require __DIR__ . '/bootstrap.php';

$user = intval(mysqli_fetch_row(mysqli_query($mysqli, "SELECT user_id FROM mit_outlook_links WHERE refresh_token IS NOT NULL AND refresh_token <> '' ORDER BY user_id LIMIT 1"))[0] ?? 0);
if (!$user || !defined('MIT_M365_GRAPH') || strpos(MIT_M365_GRAPH, '127.0.0.1') === false) {
    echo "  skip - no Outlook link on a stand-in\n";
    exit(0);
}
scenarioCheck('database update M072 ran', mitOutlookEntriesReady(), true);
$graph = function ($method, $path, $body = null) {
    $ch = curl_init(MIT_M365_GRAPH . $path);
    curl_setopt_array($ch, [CURLOPT_CUSTOMREQUEST => $method, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10,
        CURLOPT_HTTPHEADER => ['Authorization: Bearer USERTOKEN', 'Content-Type: application/json']]);
    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
    }
    $text = curl_exec($ch);
    return [curl_getinfo($ch, CURLINFO_HTTP_CODE), json_decode((string) $text, true)];
};
$sync = function () use ($user) {
    try {
        return mitOutlookSync($user, true);
    } catch (Throwable $e) {
        return 'ERROR ' . $e->getMessage();
    }
};
$copies = function ($event_id) use ($mysqli, $user) {
    $out = [];
    $r = mysqli_query($mysqli, "SELECT entry_key, outlook_id FROM mit_outlook_entries WHERE user_id = $user AND event_id = " . intval($event_id) . " ORDER BY occurs_at");
    while ($row = mysqli_fetch_assoc($r)) {
        $out[$row['entry_key']] = $row['outlook_id'];
    }
    return $out;
};
$first = function (array $a) {
    return reset($a);
};
$utc = function ($local) {
    return gmdate('Y-m-d\TH:i:s', strtotime($local));
};
$other = intval(mysqli_fetch_row(mysqli_query($mysqli, "SELECT user_id FROM users WHERE user_type = 1 AND user_status = 1 AND user_archived_at IS NULL AND user_id <> $user ORDER BY user_id LIMIT 1"))[0] ?? 0);
$calendar = intval(mysqli_fetch_row(mysqli_query($mysqli, "SELECT calendar_id FROM calendars WHERE calendar_archived_at IS NULL ORDER BY calendar_id LIMIT 1"))[0] ?? 0);
$tag = 'ZZoe' . date('His');
$events = [];
$entry = function ($title, $start, $end, array $agents, array $set = []) use (&$events, $mysqli, $calendar, $user) {
    $title_sql = escapeSql($title);
    $extra = '';
    foreach ($set as $k => $v) {
        $extra .= ", $k = " . ($v === null ? 'NULL' : "'" . escapeSql((string) $v) . "'");
    }
    mysqli_query($mysqli, "INSERT INTO calendar_events SET event_title = '$title_sql', event_start = '$start', event_end = '$end', event_calendar_id = $calendar,
        event_created_by = $user, event_location = 'Board room'$extra");
    $id = mysqli_insert_id($mysqli);
    foreach ($agents as $a) {
        mysqli_query($mysqli, "INSERT INTO calendar_event_attendees SET attendee_event_id = $id, attendee_user_id = " . intval($a) . ", attendee_name = 'Agent', attendee_email = ''");
    }
    return $events[] = $id;
};
$day = date('Y-m-d', strtotime('+3 days'));
$day2 = date('Y-m-d', strtotime('+4 days'));

try {
    scenarioCheck('a first sync runs clean', strpos($sync(), 'ERROR') === 0 ? 'error' : 'ok', 'ok');

    // 1. An entry assigned to the linked person
    $e1 = $entry("$tag meeting", "$day 14:00:00", "$day 15:30:00", [$user], ['event_description' => '<p>Bring the network diagram.</p>']);
    $sync();
    $c1 = $copies($e1);
    scenarioCheck('assigned entry: one copy in Outlook', count($c1), 1);
    [$st, $ev] = $graph('GET', '/me/events/' . rawurlencode((string) reset($c1)));
    scenarioCheck('... its subject is the entry\'s title', $ev['subject'] ?? '', "$tag meeting");
    scenarioCheck('... start / end in UTC', [substr((string) ($ev['start']['dateTime'] ?? ''), 0, 19), substr((string) ($ev['end']['dateTime'] ?? ''), 0, 19)], [$utc("$day 14:00:00"), $utc("$day 15:30:00")]);
    scenarioCheck('... in the ITFlow category, busy, at its location', [$ev['categories'] ?? [], $ev['showAs'] ?? '', $ev['location']['displayName'] ?? ''], [[MIT_OUTLOOK_CATEGORY], 'busy', 'Board room']);
    scenarioCheck('... the description goes with it', strpos((string) ($ev['body']['content'] ?? ''), 'Bring the network diagram.') !== false, true);
    scenarioCheck('... not copied back as a busy time', intval(mysqli_fetch_row(mysqli_query($mysqli, "SELECT COUNT(*) FROM mit_outlook_busy WHERE user_id = $user AND subject = '" . escapeSql("$tag meeting") . "'"))[0]), 0);

    // 2. Moved in ITFlow: the same Outlook event changes
    mysqli_query($mysqli, "UPDATE calendar_events SET event_start = '$day 16:00:00', event_end = '$day 17:00:00' WHERE event_id = $e1");
    $sync();
    $c1b = $copies($e1);
    [$st, $ev] = $graph('GET', '/me/events/' . rawurlencode((string) reset($c1b)));
    scenarioCheck('moved: a new key for the new time, the old copy removed', [count($c1b), $graph('GET', '/me/events/' . rawurlencode((string) reset($c1)))[0]], [1, 404]);
    scenarioCheck('moved: Outlook has the new start', substr((string) ($ev['start']['dateTime'] ?? ''), 0, 19), $utc("$day 16:00:00"));

    // 3. Changed in Outlook: put back
    $graph('PATCH', '/me/events/' . rawurlencode((string) reset($c1b)), ['subject' => 'Changed in Outlook']);
    $sync();
    [$st, $ev] = $graph('GET', '/me/events/' . rawurlencode((string) $first($copies($e1))));
    scenarioCheck('changed in Outlook: put back', $ev['subject'] ?? '', "$tag meeting");

    // 4. All day
    $e2 = $entry("$tag all day", "$day 00:00:00", "$day2 00:00:00", [$user], ['event_all_day' => 1]);
    $sync();
    [$st, $ev] = $graph('GET', '/me/events/' . rawurlencode((string) $first($copies($e2))));
    scenarioCheck('all-day entry: an all-day event over its days', [!empty($ev['isAllDay']), substr((string) ($ev['start']['dateTime'] ?? ''), 0, 10), substr((string) ($ev['end']['dateTime'] ?? ''), 0, 10)],
        [true, $day, date('Y-m-d', strtotime("$day2 +1 day"))]);

    // 5. Made by them with nobody on it: goes; made by them for someone else: doesn't
    $e3 = $entry("$tag own note", "$day 08:00:00", "$day 08:30:00", []);
    $e4 = $other ? $entry("$tag for someone else", "$day 09:00:00", "$day 09:30:00", [$other]) : 0;
    $sync();
    scenarioCheck('made by them, nobody assigned: in their Outlook', count($copies($e3)), 1);
    if ($e4) {
        scenarioCheck('made by them, assigned to someone else: not in theirs', count($copies($e4)), 0);
    }

    // 6. A weekly entry: one event per date within the window
    $e5 = $entry("$tag weekly", "$day 10:00:00", "$day 10:30:00", [$user], ['event_repeat' => 'Week', 'event_repeat_interval' => 1]);
    $sync();
    $weeks = intdiv(MIT_OUTLOOK_ENTRY_AHEAD_DAYS - 3, 7) + 1;
    scenarioCheck('weekly entry: a separate Outlook event per week ahead', count($copies($e5)), $weeks);

    // 7. ITFlow's emailed invitation for an entry they have a copy of: taken out, not busy time
    [$st, $inv] = $graph('POST', '/me/events', ['subject' => "$tag invitation copy", 'iCalUId' => "itflow-event-$e1@itflow-beta.test", 'showAs' => 'busy',
        'start' => ['dateTime' => $utc("$day 16:00:00"), 'timeZone' => 'UTC'], 'end' => ['dateTime' => $utc("$day 17:00:00"), 'timeZone' => 'UTC']]);
    $sync();
    scenarioCheck('the emailed invitation beside our copy is removed', $graph('GET', '/me/events/' . rawurlencode((string) ($inv['id'] ?? 'x')))[0], 404);
    scenarioCheck('... and not counted as busy time', intval(mysqli_fetch_row(mysqli_query($mysqli, "SELECT COUNT(*) FROM mit_outlook_busy WHERE user_id = $user AND subject = '" . escapeSql("$tag invitation copy") . "'"))[0]), 0);

    // 8. Taken off them / archived: removed from Outlook
    $last = $first($copies($e1));
    // Handed to someone else (with nobody on it, an entry they made would stay theirs)
    mysqli_query($mysqli, "UPDATE calendar_event_attendees SET attendee_archived_at = NOW() WHERE attendee_event_id = $e1");
    mysqli_query($mysqli, "INSERT INTO calendar_event_attendees SET attendee_event_id = $e1, attendee_user_id = " . intval($other ?: 999999) . ", attendee_name = 'Agent', attendee_email = ''");
    mysqli_query($mysqli, "UPDATE calendar_events SET event_archived_at = NOW() WHERE event_id = $e2");
    $sync();
    scenarioCheck('handed to someone else: the copy removed', [count($copies($e1)), $graph('GET', '/me/events/' . rawurlencode((string) $last))[0]], [0, 404]);
    scenarioCheck('archived: the copy removed', count($copies($e2)), 0);

    scenarioCheck('the last sync runs clean', strpos($sync(), 'ERROR') === 0 ? 'error' : 'ok', 'ok');
} finally {
    foreach ($events as $id) {
        mysqli_query($mysqli, "DELETE FROM calendar_event_attendees WHERE attendee_event_id = $id");
        mysqli_query($mysqli, "DELETE FROM calendar_events WHERE event_id = $id");
    }
    try {
        mitOutlookSync($user, true);  // their copies go with them
    } catch (Throwable $e) {
    }
    mysqli_query($mysqli, "DELETE FROM mit_outlook_entries WHERE user_id = $user AND event_id IN (" . implode(',', $events ?: [0]) . ")");
}
