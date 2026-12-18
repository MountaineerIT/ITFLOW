<?php

/*
 * Mountaineer IT - Employment on a user's account (Dec 15, 26.12.10.4 - the user's request: after 26.12.9 the pay type
 * was only in Admin > Timesheets > People, not on the user's account as before).
 *
 * ITFlow 26.12.9 took in our timesheets; a person's pay type (hourly / salaried / contractor) and whether they keep a
 * timesheet live in ITFlow's timesheet_people (functions/timesheets.php). These put both back on Admin > Users > New /
 * Edit and, for an admin's own account (Admin > Users won't edit yourself), on Account > Preferences. They write the same
 * row as ITFlow's People window - nothing of our own is stored, except an invite's choice until it is accepted
 * (mit_settings invite_employment_<invite id>). A contractor is never under the California rules, so choosing it clears
 * timesheet_person_california_from, as ITFlow's own window does; the other details stay ITFlow's window's.
 */

/** Is ITFlow's timesheets table there? */
function mitTsEmploymentReady() {
    global $mysqli;
    static $ready = null;
    if ($ready === null) {
        try {
            $ready = function_exists('timesheetPerson') && defined('TIMESHEET_PAY_TYPES')
                && mysqli_num_rows(mysqli_query($mysqli, "SHOW TABLES LIKE 'timesheet_people'")) === 1;
        } catch (Throwable $e) {
            $ready = false;
        }
    }
    return $ready;
}

/** Is ITFlow's Timesheets module switched on (Admin > Settings > Modules)? */
function mitTsModuleOn() {
    return function_exists('moduleOn') && moduleOn('timesheets');
}

/** The Employment field and "Keeps a timesheet" switch. $user_id 0 = a new user (hourly, keeps one). */
function mitTsEmploymentField($user_id, $col = 'col-12') {
    if (!mitTsEmploymentReady()) {
        return '';
    }
    $person = $user_id ? timesheetPerson($user_id) : ['pay_type' => 'hourly', 'keeps' => true];
    $id = 'mitTsKeeps' . intval($user_id) . mt_rand(100, 999);
    $html = '<div class="' . $col . '" data-mit-ts-employment><input type="hidden" name="mit_ts_employment_present" value="1">'
        . '<label class="form-label">Employment</label><div class="input-group">'
        . '<span class="input-group-text"><i class="fas fa-fw fa-id-badge"></i></span><select class="form-select" name="mit_pay_type" data-mit-pay-type>';
    foreach (TIMESHEET_PAY_TYPES as $key => $label) {
        $html .= '<option value="' . $key . '"' . ($key === $person['pay_type'] ? ' selected' : '') . '>' . escapeHtml($label) . '</option>';
    }
    $html .= '</select></div>'
        . '<div class="form-check form-switch mt-2"><input type="hidden" name="mit_ts_keeps" value="0">'
        . '<input class="form-check-input" type="checkbox" role="switch" name="mit_ts_keeps" value="1" id="' . $id . '" data-mit-ts-keeps' . ($person['keeps'] ? ' checked' : '') . '>'
        . '<label class="form-check-label" for="' . $id . '">Keeps a timesheet</label></div>'
        . ($user_id ? '<div class="form-text" data-mit-ts-ca="' . ($person['california_from'] !== '' ? 'on' : 'off') . '">California rules: '
            . ($person['california_from'] !== '' ? 'on from ' . escapeHtml(date('M j, Y', strtotime($person['california_from']))) : 'off') . '</div>' : '')
        . '<div class="form-text">Timesheets: hourly people are on the California rules, salaried and contractors get no overtime; contractors are never under the California rules. '
        . 'Normal week, approver, hire date and California rules: <a href="/admin/timesheet_people.php" target="_blank" rel="noopener">Timesheets &gt; People</a>.</div>';
    if (!mitTsModuleOn()) {
        $html .= '<div class="form-text text-danger" data-mit-ts-module-off><i class="fas fa-fw fa-exclamation-triangle me-1"></i>Timesheets are switched off, so nobody sees them - '
            . 'turn them on in <a href="/admin/settings_module.php" class="text-danger fw-bold">Settings &gt; Modules</a>.</div>';
    }
    return $html . '</div>';
}

/** The posted choice: ['pay_type' => ..., 'keeps' => 0|1], or null when the form had no Employment field. */
function mitTsEmploymentFrom(array $post) {
    if (empty($post['mit_ts_employment_present']) || !mitTsEmploymentReady()) {
        return null;
    }
    $pay_type = (string) ($post['mit_pay_type'] ?? 'hourly');
    return [
        'pay_type' => isset(TIMESHEET_PAY_TYPES[$pay_type]) ? $pay_type : 'hourly',
        'keeps' => empty($post['mit_ts_keeps']) ? 0 : 1,
    ];
}

/** Save it to ITFlow's timesheet_people. Returns words for the audit line ('' when nothing changed). */
function mitTsEmploymentSet($user_id, array $choice) {
    global $mysqli;
    $user_id = intval($user_id);
    if (!$user_id || !mitTsEmploymentReady()) {
        return '';
    }
    $had_row = isset(timesheetPeople()[$user_id]);
    $before = timesheetPerson($user_id);
    $pay_type = isset(TIMESHEET_PAY_TYPES[$choice['pay_type'] ?? '']) ? $choice['pay_type'] : 'hourly';
    $keeps = intval($choice['keeps'] ?? 1) ? 1 : 0;
    $set = "timesheet_person_pay_type = '$pay_type', timesheet_person_keeps = $keeps";
    $ca_from = '';
    // A contractor is never on the California rules; someone changed to salaried comes off them too (our build's rule - salaried is off unless
    // switched on, which Timesheets > People still does; ITFlow's timesheetCaOn looks only at contractors)
    $ca_off = $pay_type === 'contractor' || ($pay_type === 'salary' && $had_row && $before['pay_type'] !== 'salary');
    if ($ca_off) {
        $set .= ', timesheet_person_california_from = NULL';
    } elseif ($pay_type === 'hourly' && $before['california_from'] === '' && (!$had_row || $before['pay_type'] !== 'hourly')) {
        // Hourly people are on the California rules, as in our build - from the start of the pay period they are in now
        $ca_from = mitTsCaDefaultFrom();
        $set .= ", timesheet_person_california_from = '$ca_from'";
    }
    mysqli_query($mysqli, "INSERT INTO timesheet_people SET timesheet_person_user_id = $user_id, $set ON DUPLICATE KEY UPDATE $set");
    timesheetPeople(true);
    $said = [];
    if ($before['pay_type'] !== $pay_type) {
        $said[] = 'employment ' . TIMESHEET_PAY_TYPE_SHORT[$pay_type];
    }
    if ($before['keeps'] !== (bool) $keeps) {
        $said[] = $keeps ? 'keeps a timesheet' : 'keeps no timesheet';
    }
    if ($ca_from !== '') {
        $said[] = "California rules from $ca_from";
    } elseif ($ca_off && $before['california_from'] !== '') {
        $said[] = 'California rules off';
    }
    return implode(', ', $said);
}

/** The day California rules start for someone put on them now: the first day of the pay period they are in (ITFlow's window used today). */
function mitTsCaDefaultFrom($user_id = 0) {
    $start = function_exists('timesheetPeriodFor') ? (string) (timesheetPeriodFor($user_id ? timesheetToday($user_id) : null)['start'] ?? '') : '';
    return preg_match('/^\d{4}-\d{2}-\d{2}$/', $start) ? $start : date('Y-m-d');
}

/** Admin > Users > New / Edit and Account > Preferences: save what the form posted. */
function mitTsEmploymentSave($user_id, array $post) {
    $choice = mitTsEmploymentFrom($post);
    return $choice === null ? '' : mitTsEmploymentSet($user_id, $choice);
}

/** An invite: keep the choice until they accept it. */
function mitTsEmploymentInviteSave($invite_id, array $post) {
    $choice = mitTsEmploymentFrom($post);
    if ($choice !== null && intval($invite_id) && function_exists('mitSetSetting')) {
        mitSetSetting('invite_employment_' . intval($invite_id), json_encode($choice));
    }
}

/** An invite accepted (ITFlow's userInviteAccept): the choice made with it goes on the new login. */
function mitTsEmploymentInviteApply($invite_id, $user_id) {
    if (!function_exists('mitSetting')) {
        return;
    }
    $key = 'invite_employment_' . intval($invite_id);
    $choice = json_decode((string) mitSetting($key, ''), true);
    if (is_array($choice)) {
        mitTsEmploymentSet($user_id, $choice);
        mitDeleteSetting($key);
    }
}

/*
 * Time zone on the user's account and a check on the timesheet (Dec 15, 26.12.10.4 - the user's report: a tech could not put in Monday's time on
 * Monday, but could on Tuesday). A person's "today" on their timesheet is on their own time zone (ITFlow's user_settings.user_config_timezone,
 * timezoneOf); with none set it is the company's, so for someone working ahead of it (Japan) their day is still to come there for most of it and
 * the work-time boxes of a day still to come are shut. Admins set anyone's zone in Admin > Users > Edit (ITFlow's own field and timezoneSave, which
 * keeps our zone history - mit_ts_zones.php); the person's own timesheet says when their computer's clock is on another zone, with a button to use it.
 */

/** Admin > Users > Edit: ITFlow's time zone field for that person (not for a new user - they set their own). */
function mitTsZoneUserField($user_id, $col = 'col-12') {
    if (!intval($user_id) || !function_exists('timezoneField')) {
        return '';
    }
    $html = timezoneField($user_id, $col);
    if ($html === '') {
        return '';
    }
    return str_replace(['<label class="form-label">My time zone</label>', 'When you work away from the company. The calendar, bookings and your booking emails are on your clock.'],
        ['<input type="hidden" name="mit_ts_zone_present" value="1"><label class="form-label">Time zone</label>',
            'Where they work, when it isn\'t the company\'s - their timesheet\'s days, the calendar and their booking emails go by it.'], $html);
}

/** Save it (only when the form had it). Returns words for the audit line. */
function mitTsZoneUserSave($user_id, array $post) {
    if (empty($post['mit_ts_zone_present']) || !isset($post['timezone']) || !intval($user_id) || !function_exists('timezoneSave')) {
        return '';
    }
    $before = timezoneOwn($user_id);
    timezoneSave($user_id, ['timezone' => (string) $post['timezone']]);
    $zone = (string) $post['timezone'];
    $after = in_array($zone, timezone_identifiers_list(), true) && $zone !== timezoneCompany() ? $zone : '';
    return $before === $after ? '' : 'time zone ' . ($after === '' ? 'the company\'s' : $after);
}

/** The person's own timesheet: a notice (shown by agent/js/mit_ts_zone.js) when their computer's clock is on another zone. */
function mitTsZoneNotice($user_id) {
    if (intval($user_id) !== intval($GLOBALS['session_user_id'] ?? 0) || !function_exists('timezoneOf')) {
        return '';
    }
    $zone = timezoneOf($user_id);
    return '<div class="alert alert-warning py-2 small" data-mit-ts-zone-check data-zone="' . escapeHtml($zone) . '" data-zone-name="' . escapeHtml(timezoneName($zone)) . '"'
        . ' data-today="' . escapeHtml(timesheetToday($user_id)) . '" data-csrf="' . escapeHtml($_SESSION['csrf_token'] ?? '') . '" hidden>'
        . '<i class="fas fa-fw fa-globe me-2"></i><span data-mit-ts-zone-text></span> '
        . '<button type="button" class="btn btn-sm btn-warning ms-2" data-mit-ts-zone-use></button> '
        . '<a href="/agent/user/user_preferences.php" class="alert-link ms-2">Preferences</a></div>'
        . '<script src="' . staticFileUrl('/agent/js/mit_ts_zone.js') . '"></script>';
}
