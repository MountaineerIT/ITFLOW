<?php

/*
 * Mountaineer IT - database update M075 (26.12.10.4)
 * Included by admin/database_updates_mountaineerit.php - do not access directly
 *
 * After ITFlow 26.12.9 took in our timesheets, the techs' timesheets could be gone from the menu: ITFlow's own switch
 * (settings.config_module_enable_timesheets, Admin > Settings > Modules) is added off, and 4.5.9 only switches it on from
 * our old switch when it finds our tables. Where it is off but the company was keeping timesheets (rows in ITFlow's
 * timesheets / timesheet_entries, or in our old mit_timesheets / mit_time_entries), it is switched on - once (tracked by
 * name like every update of ours); switched off by hand afterwards, it stays off. Nothing else changes. Safe to run twice.
 */

defined('ITFLOW_MIT_DB_UPDATES') || die("Direct file access is not allowed");

$m075_rows = function ($table) use ($mysqli) {
    $has = mysqli_query($mysqli, "SHOW TABLES LIKE '" . mysqli_real_escape_string($mysqli, $table) . "'");
    if (!$has || !mysqli_num_rows($has)) {
        return false;
    }
    return mysqli_num_rows(mysqli_query($mysqli, "SELECT 1 FROM `$table` LIMIT 1")) > 0;
};

if (mitColumnExists($mysqli, 'settings', 'config_module_enable_timesheets')) {
    $m075_off = intval(mysqli_fetch_row(mysqli_query($mysqli, "SELECT config_module_enable_timesheets FROM settings WHERE company_id = 1"))[0] ?? 1) === 0;
    if ($m075_off && ($m075_rows('timesheets') || $m075_rows('timesheet_entries') || $m075_rows('mit_timesheets') || $m075_rows('mit_time_entries'))) {
        mysqli_query($mysqli, "UPDATE settings SET config_module_enable_timesheets = 1 WHERE company_id = 1");
        mysqli_query($mysqli, "INSERT INTO logs SET log_type = 'Settings', log_action = 'Edit', log_description = 'Database update M075 switched Timesheets back on (Admin > Settings > Modules) - timesheets were in use', log_ip = '', log_user_agent = '', log_user_id = 0");
    }
}

unset($m075_rows, $m075_off);
