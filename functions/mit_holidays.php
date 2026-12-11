<?php

/*
 * Mountaineer IT - change a closure day on Admin > SLAs (ITFlow has add and remove only). A pencil beside each day's
 * Remove button (mitHolidayEditButton - one line in admin/sla.php) opens admin/modals/mit_holidays/holiday_edit.php;
 * admin/post/mit_holidays.php saves it through mitHolidaySave: the date and / or name changed, SLA targets worked out
 * again (ITFlow's restampOpenSlaTickets), and open timesheets put right - a moved day's filled-in hours come off the old
 * date and go on the new one (ITFlow's timesheetClosuresChanged), a renamed day's keep their hours with the new name.
 * Submitted and approved timesheets are left as they are. No tables of its own.
 */

function mitHoliday($holiday_id) {
    global $mysqli;
    return mysqli_fetch_assoc(mysqli_query($mysqli, "SELECT holiday_id, holiday_date, holiday_name FROM business_holidays WHERE holiday_id = " . intval($holiday_id))) ?: null;
}

/** The pencil beside a closure day's Remove button. */
function mitHolidayEditButton($day) {
    return '<button type="button" class="btn btn-sm btn-light ajax-modal me-1" title="Change" data-mit-holiday-edit="' . intval($day['holiday_id']) . '"'
        . ' data-modal-url="modals/mit_holidays/holiday_edit.php?id=' . intval($day['holiday_id']) . '"><i class="fas fa-fw fa-pen"></i></button>';
}

/** Change a closure day. Returns [ok, message]. */
function mitHolidaySave($holiday_id, $date, $name) {
    global $mysqli;
    $old = mitHoliday($holiday_id);
    if (!$old) {
        return [false, 'That closure day no longer exists.'];
    }
    $date = (string) $date;
    $parsed = DateTime::createFromFormat('Y-m-d', $date);
    if (!$parsed || $parsed->format('Y-m-d') !== $date) {
        return [false, 'Enter a valid date for the closure day.'];
    }
    $name = mb_substr(trim((string) $name), 0, 200);
    if ($name === '') {
        return [false, 'Enter a name for the closure day.'];
    }
    $holiday_id = intval($old['holiday_id']);
    $clash = mysqli_fetch_row(mysqli_query($mysqli, "SELECT holiday_name FROM business_holidays WHERE holiday_date = '" . escapeSql($date) . "' AND holiday_id <> $holiday_id"));
    if ($clash) {
        return [false, date('M j, Y', strtotime($date)) . ' is already a closure day (' . $clash[0] . ').'];
    }
    if ($date === $old['holiday_date'] && $name === $old['holiday_name']) {
        return [true, 'Nothing changed'];
    }
    mysqli_query($mysqli, "UPDATE business_holidays SET holiday_date = '" . escapeSql($date) . "', holiday_name = '" . escapeSql($name) . "' WHERE holiday_id = $holiday_id");

    getBusinessHolidays(true);
    $restamped = $date !== $old['holiday_date'] && function_exists('restampOpenSlaTickets') ? restampOpenSlaTickets() : 0;
    $note = '';
    if ($date !== $old['holiday_date']) {
        // Hours filled in for the old day come off it; the new day is filled in on open timesheets if it has gone by
        $note = function_exists('timesheetClosuresChanged') ? timesheetClosuresChanged($old['holiday_date'], $old['holiday_name']) : '';
        if (function_exists('timesheetClosuresChanged')) {
            $note .= timesheetClosuresChanged();
        }
    } else {
        $note = mitHolidayRename($date, $old['holiday_name'], $name);
    }
    logAudit('Settings', 'Edit', escapeSql(stripslashes($GLOBALS['session_name'] ?? '') . ' changed SLA closure day ' . formatDate($old['holiday_date']) . ' - ' . $old['holiday_name']
        . ' to ' . formatDate($date) . ' - ' . $name));
    return [true, 'Closure day saved' . ($restamped ? " - targets worked out again on $restamped open ticket" . ($restamped === 1 ? '' : 's') : '') . $note];
}

/** A renamed day: the hours filled in for it keep their place and take the new name (open timesheets only). */
function mitHolidayRename($date, $old_name, $new_name) {
    global $mysqli;
    if (!function_exists('moduleOn') || !moduleOn('timesheets') || !function_exists('timesheetCodes')) {
        return '';
    }
    $codes = array_keys(array_filter(timesheetCodes(true), function ($code) {
        return intval($code['charge_code_closure_fill']) === 1;
    }));
    if (!$codes) {
        return '';
    }
    $fixed = $kept = 0;
    $result = mysqli_query($mysqli, "SELECT timesheet_entry_id, timesheet_entry_user_id FROM timesheet_entries WHERE timesheet_entry_date = '" . escapeSql($date) . "'
        AND timesheet_entry_source = 'manual' AND timesheet_entry_charge_code_id IN (" . implode(',', $codes) . ")
        AND timesheet_entry_note = '" . escapeSql(mb_substr((string) $old_name, 0, 255)) . "'");
    while ($row = mysqli_fetch_row($result)) {
        if (timesheetLockedDates($row[1], $date, $date, ['submitted', 'approved'])) {
            $kept++;
            continue;
        }
        mysqli_query($mysqli, "UPDATE timesheet_entries SET timesheet_entry_note = '" . escapeSql(mb_substr($new_name, 0, 255)) . "' WHERE timesheet_entry_id = " . intval($row[0]));
        $fixed++;
    }
    if (function_exists('timesheetForget')) {
        timesheetForget();
    }
    $parts = array_filter([
        $fixed ? "$fixed timesheet day" . ($fixed === 1 ? '' : 's') . ' renamed' : '',
        $kept ? "$kept on submitted or approved timesheets left as " . ($kept === 1 ? 'it is' : 'they are') : '',
    ]);
    return $parts ? ' - ' . implode(', ', $parts) : '';
}
