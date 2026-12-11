<?php

/*
 * Mountaineer IT - fix a ticket note's times from the timesheet day panel (26.12.9.1 - ours from 26.10.114, kept on ITFlow's timesheets at the
 * user's request). On ITFlow's day panel (agent/js/timesheet.js entriesHtml) a ticket entry's times are a link for someone who may change them;
 * our script (agent/js/mit_ts_entries.js) opens a small form there - Start / End, and "After the one before" (start = the previous entry's end,
 * same length) - posted to agent/mit_ts_entries_ajax.php -> mitTsEntrySet: the note's start, end and time worked change, on the person's clock,
 * kept on the company's (ITFlow's ticket_reply_work_start / _end). Rules: the note's ticket in reach with Support edit, the day not on a handed-in
 * or closed timesheet (ITFlow's timesheetDayLock + timesheetReplyTimeLock), the timesheet one the agent may change (timesheetWhyLocked), not a day
 * still to come, and the entry stays on its day. The person is told when someone else did it (timesheetNotifyChanged). Hooks, one line each:
 * functions/timesheets.php timesheetViewDays (mitTsEntryExtras on each entry), agent/js/timesheet.js (entriesHtml's times through
 * window.mitTsEntryWhen, and window.mitTsDayApply to redraw a day), agent/timesheet.php (our script).
 */

/** Added to a day panel entry: reply_id, and whether the signed-in agent may change its times here. */
function mitTsEntryExtras(array $row, $user_id, $date, $visible) {
    static $cache = [];
    $key = intval($user_id) . "|$date";
    if (!isset($cache[$key])) {
        $cache[$key] = mitTsEntryDayProblem($user_id, $date) === '';
    }
    $editable = $cache[$key] && $visible && lookupUserPermission('module_support') >= 2;
    return ['reply_id' => intval($row['reply_id']), 'editable' => $editable];
}

/** Why the times of this person's entries on this day can't be changed by the signed-in agent, or ''. */
function mitTsEntryDayProblem($user_id, $date) {
    if (!moduleOn('timesheets') || !timesheetSettings()['ticket_time'] || !calendarIsDate($date)) {
        return 'Ticket time is not on timesheets.';
    }
    if ($date > timesheetToday($user_id)) {
        return 'That day is still to come.';
    }
    if (($why = timesheetWhyLocked(timesheetSheet($user_id, timesheetPeriodFor($date)))) !== '') {
        return $why;
    }
    $why = timesheetDayLock($user_id, $date);
    return $why === '' ? '' : date('M j', strtotime($date)) . " $why.";
}

/** "08:05" or "8:05" -> "08:05", else null. */
function mitTsEntryClock($value) {
    if (!preg_match('/^(\d{1,2}):(\d{2})$/', trim((string) $value), $m) || intval($m[1]) > 23 || intval($m[2]) > 59) {
        return null;
    }
    return sprintf('%02d:%02d', $m[1], $m[2]);
}

/** Set a note's start and end (the person's clock, on $date - an end before the start runs past midnight). '' or why not. */
function mitTsEntrySet($ticket_reply_id, $user_id, $date, $start, $end) {
    global $mysqli, $session_user_id;
    $ticket_reply_id = intval($ticket_reply_id);
    $user_id = intval($user_id);
    if (($why = mitTsEntryDayProblem($user_id, $date)) !== '') {
        return $why;
    }
    if (lookupUserPermission('module_support') < 2) {
        return 'Changing a note\'s time takes Support edit access.';
    }
    $reply = mysqli_fetch_assoc(mysqli_query($mysqli, "SELECT ticket_reply_by, ticket_reply_type, ticket_reply_created_at, ticket_reply_time_worked, ticket_reply_archived_at,
        ticket_reply_work_start, ticket_reply_work_end, ticket_id, ticket_prefix, ticket_number, ticket_client_id
        FROM ticket_replies JOIN tickets ON ticket_id = ticket_reply_ticket_id WHERE ticket_reply_id = $ticket_reply_id"));
    if (!$reply || intval($reply['ticket_reply_by']) !== $user_id || $reply['ticket_reply_archived_at'] !== null || $reply['ticket_reply_type'] === 'Client'
        || ticketTimeSeconds($reply['ticket_reply_time_worked']) <= 0) {
        return 'That ticket entry is not on this timesheet any more - reload the page.';
    }
    if (intval($reply['ticket_client_id']) && !hasClientAccess($reply['ticket_client_id'])) {
        return 'That ticket is for a client you cannot see.';
    }
    $anchor = $reply['ticket_reply_work_start'] ?: $reply['ticket_reply_created_at'];
    if (timesheetLocalDate($user_id, $anchor) !== $date) {
        return 'That ticket entry is not on this day any more - reload the page.';
    }
    [$start, $end] = [mitTsEntryClock($start), mitTsEntryClock($end)];
    if ($start === null || $end === null || $start === $end) {
        return 'Type a start and an end.';
    }
    $from = "$date $start:00";
    $to = ($end > $start ? $date : date('Y-m-d', strtotime("$date +1 day"))) . " $end:00";
    $length = strtotime($to) - strtotime($from);
    // On the person's clock - the zone in force when the note's work was done - kept on the company's
    $zone = function_exists('mitTsZoneOf') ? mitTsZoneOf($user_id, $anchor) : timezoneOwn($user_id);
    $store = $zone !== '' ? [timezoneConvert($from, $zone, timezoneCompany()), timezoneConvert($to, $zone, timezoneCompany())] : [$from, $to];
    $old = $reply['ticket_reply_work_start'] ? [substr($reply['ticket_reply_work_start'], 0, 16), substr((string) $reply['ticket_reply_work_end'], 0, 16)] : null;
    if ($old && $old[0] === substr($store[0], 0, 16) && $old[1] === substr($store[1], 0, 16)) {
        return '';
    }
    $seconds = ticketTimeSeconds($reply['ticket_reply_time_worked']);
    $time_worked = abs($length - $seconds) < 60 ? $reply['ticket_reply_time_worked'] : sprintf('%02d:%02d:%02d', intdiv($length, 3600), intdiv($length % 3600, 60), $length % 60);
    if (($why = timesheetReplyTimeLock($ticket_reply_id, $time_worked, $store[0])) !== '') {
        return $why;
    }
    mysqli_query($mysqli, "UPDATE ticket_replies SET ticket_reply_time_worked = '" . escapeSql($time_worked) . "', ticket_reply_work_start = '" . escapeSql($store[0]) . "',
        ticket_reply_work_end = '" . escapeSql($store[1]) . "' WHERE ticket_reply_id = $ticket_reply_id");
    timesheetForget();

    $period = timesheetPeriodFor($date);
    $sheet = timesheetSheet($user_id, $period);
    $was = '';
    if ($old) {
        $was_local = $zone !== '' ? [timezoneConvert($reply['ticket_reply_work_start'], timezoneCompany(), $zone), timezoneConvert($reply['ticket_reply_work_end'], timezoneCompany(), $zone)] : [$reply['ticket_reply_work_start'], $reply['ticket_reply_work_end']];
        $was = ' (was ' . substr($was_local[0], 11, 5) . ' - ' . substr($was_local[1], 11, 5) . ')';
    }
    logAudit('Ticket', 'Reply', escapeSql(timesheetWho() . ' set the time of a note on ticket ' . ticketReference($reply) . " to $start - $end on $date from the timesheet$was"),
        intval($reply['ticket_client_id']), $ticket_reply_id);
    if (function_exists('timesheetCaChangedAfterSigning') && timesheetCaOn($user_id, $period['end'])) {
        timesheetCaChangedAfterSigning($sheet, $period);
    }
    if ($user_id !== intval($session_user_id) && intval($session_user_id)) {
        timesheetNotifyChanged($user_id, $period, intval($sheet['timesheet_id'] ?? 0));
    }
    return '';
}
