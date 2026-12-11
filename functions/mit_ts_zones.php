<?php

/*
 * Mountaineer IT - a person's time zone history on ITFlow's timesheets (26.12.9; required from functions.php).
 *
 * ITFlow's timesheets (functions/timesheets.php, 26.12.9 - built from ours) date ticket time with the person's zone as it is now
 * (timezoneOwn). Ours dated it with the zone in force when the work was done, and a change counted from after their last
 * submitted / approved period, so hours already handed in never move between days or periods. That is kept here:
 *  - mitTsSaveZone - one line in ITFlow's timezoneSave (functions/user_timezone.php): each change is recorded in mit_ts_zone_changes
 *    (database update M024, which also seeded the zones people had then) with the moment it counts from;
 *  - mitTsZoneLocalDate - one line at the start of ITFlow's timesheetLocalDate: the day a moment falls on in the zone in force then,
 *    never moved back onto a handed-in day by a later change;
 *  - mitTsZoneOf - one line in ITFlow's timesheetReplyRows: a note's start / end on the clock in force when it started.
 * With no recorded change a person's zone is ITFlow's (timezoneOwn), as before.
 */

/** Has database update M024 added the record of time zone changes? */
function mitTsZoneChangesReady() {
    global $mysqli;
    static $ready = null;
    if ($ready === null) {
        try {
            $ready = mysqli_num_rows(mysqli_query($mysqli, "SHOW TABLES LIKE 'mit_ts_zone_changes'")) === 1;
        } catch (Throwable $e) {
            $ready = false;
        }
    }
    return $ready;
}

/** Is this one of PHP's zone names? (The list is built once a request - it was built again for every ticket note, seconds on a timesheet.) */
function mitTsZoneKnown($zone) {
    static $known = null;
    if ($known === null) {
        $known = array_flip(timezone_identifiers_list());
    }
    return isset($known[(string) $zone]);
}

/**
 * A person's time zone changes, oldest first: [['at' => company time it counts from, 'zone' => zone or '' (the company's), 'from' => the
 * first date it counts on - the day the change came in where they were before]]. Worked out once a request. $forget drops what was read.
 */
function mitTsZoneChanges($user_id, $forget = false) {
    global $mysqli;
    static $cache = [];
    $user_id = intval($user_id);
    if ($forget) {
        unset($cache[$user_id]);
        return [];
    }
    if (!isset($cache[$user_id])) {
        $cache[$user_id] = [];
        if (mitTsZoneChangesReady()) {
            $result = mysqli_query($mysqli, "SELECT effective_at, time_zone FROM mit_ts_zone_changes WHERE user_id = $user_id ORDER BY effective_at, change_id");
            $before = '';
            while ($row = mysqli_fetch_assoc($result)) {
                $zone = mitTsZoneClean($row['time_zone']);
                $from = (new DateTime($row['effective_at']))->setTimezone(new DateTimeZone($before ?: date_default_timezone_get()))->format('Y-m-d');
                $cache[$user_id][] = ['at' => $row['effective_at'], 'zone' => $zone, 'from' => $from];
                $before = $zone;
            }
        }
    }
    return $cache[$user_id];
}

/** The company's zone, or '' for a zone that is the company's. */
function mitTsZoneClean($zone) {
    $zone = (string) $zone;
    return $zone !== '' && $zone !== date_default_timezone_get() && mitTsZoneKnown($zone) ? $zone : '';
}

/**
 * The zone in force for a person at a company-time moment: [zone or '' (the company's), first date it counts on there, or null].
 * With no recorded change it is their zone now (ITFlow's timezoneOwn).
 */
function mitTsZoneAt($user_id, $datetime) {
    $changes = mitTsZoneChanges($user_id);
    if (!$changes) {
        return [mitTsZoneClean(function_exists('timezoneOwn') ? timezoneOwn($user_id) : ''), null];
    }
    $found = ['', null];
    foreach ($changes as $change) {
        if ($change['at'] > $datetime) {
            break;
        }
        $found = [$change['zone'], $change['from']];
    }
    return $found;
}

/** ITFlow's timesheetReplyRows (one line): the zone a note's times are shown in - the one in force when its work started. */
function mitTsZoneOf($user_id, $datetime) {
    return mitTsZoneAt($user_id, (string) $datetime)[0];
}

/**
 * ITFlow's timesheetLocalDate (one line): the date a company-time moment was where the person was then. Never moved back onto a
 * day of a submitted or approved timesheet by a later change - such time counts from the day the change started counting.
 */
function mitTsZoneLocalDate($user_id, $datetime) {
    [$zone, $from] = mitTsZoneAt($user_id, (string) $datetime);
    $date = $zone ? (new DateTime((string) $datetime))->setTimezone(new DateTimeZone($zone))->format('Y-m-d') : substr((string) $datetime, 0, 10);
    if ($from !== null && $date < $from && function_exists('timesheetLockedDates')) {
        // Asked once a person and day a request (a timesheet asks it for every note)
        static $held = [];
        $key = intval($user_id) . "|$date";
        if (!isset($held[$key])) {
            $held[$key] = (bool) timesheetLockedDates($user_id, $date, $date, ['submitted', 'approved']);
        }
        if ($held[$key]) {
            return $from;
        }
    }
    return $date;
}

/**
 * ITFlow's timezoneSave (one line, after it saved the zone): record the change. It counts from now - or, when they have a submitted or
 * approved timesheet ending later, from the day after it - so hours handed in stay where they were. The moment it counts from, or null.
 */
function mitTsSaveZone($user_id, $zone) {
    global $mysqli, $session_user_id, $session_name;
    if (!mitTsZoneChangesReady()) {
        return null;
    }
    $user_id = intval($user_id);
    $zone = mitTsZoneClean($zone);
    $changes = mitTsZoneChanges($user_id);
    $old = $changes ? mitTsZoneClean(end($changes)['zone']) : '';
    if ($zone === $old) {
        return null;
    }
    $company = new DateTimeZone(date_default_timezone_get());
    $effective = date('Y-m-d H:i:s');
    try {
        $locked = mysqli_fetch_row(mysqli_query($mysqli, "SELECT MAX(timesheet_period_end) FROM timesheets WHERE timesheet_user_id = $user_id
            AND timesheet_status IN ('submitted', 'approved')"))[0] ?? null;
    } catch (Throwable $e) {
        $locked = null; // ITFlow's timesheets not there yet
    }
    if ($locked) {
        $after = (new DateTime(date('Y-m-d', strtotime("$locked +1 day")) . ' 00:00:00', new DateTimeZone($old ?: date_default_timezone_get())))->setTimezone($company)->format('Y-m-d H:i:s');
        $effective = max($effective, $after);
    }
    $who = function_exists('timesheetWho') ? timesheetWho() : stripslashes((string) ($session_name ?? ''));
    mysqli_query($mysqli, "INSERT INTO mit_ts_zone_changes SET user_id = $user_id, time_zone = " . ($zone === '' ? 'NULL' : "'" . escapeSql($zone) . "'") . ",
        effective_at = '$effective', changed_by = " . intval($session_user_id ?? 0) . ", changed_by_name = '" . escapeSql(mb_substr($who, 0, 200)) . "'");
    mitTsZoneChanges($user_id, true);
    if (function_exists('timesheetForget')) {
        timesheetForget();
    }
    logAudit('Timesheet', 'Edit', escapeSql($who . ' changed the timesheet time zone of user ' . $user_id . ' from ' . ($old ?: 'the company\'s')
        . ' to ' . ($zone ?: 'the company\'s') . ', counting from ' . $effective), 0, $user_id);
    return $effective;
}
