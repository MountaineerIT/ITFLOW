<?php

/*
 * Mountaineer IT - database update M076 (26.12.10.4)
 * Included by admin/database_updates_mountaineerit.php - do not access directly
 *
 * California rules as our build had them (the user's report, Dec 15: a tech's Monday had no Work times, Tuesday did). In our build a person was
 * on California rules from mit_settings ts_ca_start when their People setting said so (mit_timesheet_people.ca_rules 1), or - with none, and with
 * no row at all - when they were hourly. ITFlow 26.12.9 (4.5.9) keeps one date, timesheet_people.timesheet_person_california_from, and copied only
 * people who had a row: hourly people with no row came over with the rules off. And its People window fills the date with today when the rules are
 * switched on, so turning them back on there left every earlier day without Work times.
 *
 * Here everyone who was on the rules under our build, and still is not a contractor (pay type hourly, or set On), gets them from the old start day
 * again (ts_ca_start, else 2000-01-01 as our build read it) where theirs is missing or later. People set off there (ca_rules 0), contractors,
 * salaried people not set On, archived logins and API / service accounts are left alone. Only on an install that came from our build (our old
 * tables are there). Safe to run twice.
 */

defined('ITFLOW_MIT_DB_UPDATES') || die("Direct file access is not allowed");

$m076_table = function ($table) use ($mysqli) {
    $result = mysqli_query($mysqli, "SHOW TABLES LIKE '" . mysqli_real_escape_string($mysqli, $table) . "'");
    return $result && mysqli_num_rows($result) > 0;
};

if ($m076_table('timesheet_people') && $m076_table('mit_timesheet_people') && $m076_table('mit_settings')
    && mitColumnExists($mysqli, 'timesheet_people', 'timesheet_person_california_from')) {
    $m076_start = (string) (mysqli_fetch_row(mysqli_query($mysqli, "SELECT setting_value FROM mit_settings WHERE setting_name = 'ts_ca_start'"))[0] ?? '');
    $m076_start = preg_match('/^\d{4}-\d{2}-\d{2}$/', $m076_start) ? $m076_start : '2000-01-01';
    $m076_ca = mitColumnExists($mysqli, 'mit_timesheet_people', 'ca_rules') ? 'm.ca_rules' : 'NULL';
    $m076_keeps = mitColumnExists($mysqli, 'mit_timesheet_people', 'keeps_timesheet') ? 'COALESCE(m.keeps_timesheet, 1)' : '1';
    $m076_service = mitColumnExists($mysqli, 'users', 'user_service_account') ? ' AND COALESCE(u.user_service_account, 0) = 0' : '';
    $m076_result = mysqli_query($mysqli, "SELECT u.user_id, u.user_name, COALESCE(t.timesheet_person_pay_type, m.pay_type, 'hourly') AS pay_type, $m076_keeps AS keeps,
            t.timesheet_person_user_id AS has_row, t.timesheet_person_california_from AS ca_from
        FROM users u LEFT JOIN mit_timesheet_people m ON m.user_id = u.user_id LEFT JOIN timesheet_people t ON t.timesheet_person_user_id = u.user_id
        WHERE u.user_type = 1 AND u.user_archived_at IS NULL$m076_service
          AND COALESCE(t.timesheet_person_pay_type, m.pay_type, 'hourly') <> 'contractor'
          AND ($m076_ca = 1 OR ($m076_ca IS NULL AND COALESCE(t.timesheet_person_pay_type, m.pay_type, 'hourly') = 'hourly'))
          AND (t.timesheet_person_california_from IS NULL OR t.timesheet_person_california_from > '$m076_start')");
    $m076_names = [];
    while ($m076_result && $m076_row = mysqli_fetch_assoc($m076_result)) {
        $m076_user = intval($m076_row['user_id']);
        if ($m076_row['has_row'] === null) {
            $m076_pay = in_array($m076_row['pay_type'], ['hourly', 'salary', 'contractor'], true) ? $m076_row['pay_type'] : 'hourly';
            mysqli_query($mysqli, "INSERT INTO timesheet_people SET timesheet_person_user_id = $m076_user, timesheet_person_pay_type = '$m076_pay',
                timesheet_person_keeps = " . (intval($m076_row['keeps']) ? 1 : 0) . ", timesheet_person_california_from = '$m076_start'");
        } else {
            mysqli_query($mysqli, "UPDATE timesheet_people SET timesheet_person_california_from = '$m076_start' WHERE timesheet_person_user_id = $m076_user");
        }
        $m076_names[] = $m076_row['user_name'] . ($m076_row['ca_from'] ? " (was from {$m076_row['ca_from']})" : ' (was off)');
    }
    if ($m076_names) {
        mysqli_query($mysqli, "INSERT INTO logs SET log_type = 'Settings', log_action = 'Edit', log_description = '"
            . mysqli_real_escape_string($mysqli, mb_substr("Database update M076 put California rules back from $m076_start, as before 26.12.9: " . implode(', ', $m076_names), 0, 990))
            . "', log_ip = '', log_user_agent = '', log_user_id = 0");
    }
}

unset($m076_table, $m076_start, $m076_ca, $m076_keeps, $m076_service, $m076_result, $m076_row, $m076_user, $m076_pay, $m076_names);
