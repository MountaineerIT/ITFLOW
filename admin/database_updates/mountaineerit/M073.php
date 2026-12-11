<?php

/*
 * Mountaineer IT - database update M073
 * Included by admin/database_updates_mountaineerit.php - do not access directly
 *
 * ITFlow 26.12.9 (database 4.5.7 - 4.6.7) took in our timesheets (4.5.9), percentage discounts / minimum commits / unlimited
 * contract hours (4.5.8) and Outlook calendars (4.6.6, its Calendar Sync) - its own updates copied our data into its tables.
 * What is left for us:
 *  - our retired cron job's row (mit_outlook_sync - ITFlow's Calendar Sync job does it now) goes;
 *  - mit_settings module_timesheets (our old Timesheets switch) goes - ITFlow's config_module_enable_timesheets decides, and 4.5.9
 *    already set it from ours;
 *  - mit_settings timesheet_app / timesheet_email notice switches go (ITFlow sends its own timesheet notices).
 * Our old tables stay as they are for one release, unread (as after 26.12's M067 / M068). Safe to run twice; nothing of ITFlow's changes
 * but our own cron row.
 */

defined('ITFLOW_MIT_DB_UPDATES') || die("Direct file access is not allowed");

$m073_table = function ($table) use ($mysqli) {
    $result = mysqli_query($mysqli, "SHOW TABLES LIKE '" . mysqli_real_escape_string($mysqli, $table) . "'");
    return $result && mysqli_num_rows($result) > 0;
};

if ($m073_table('cron_jobs')) {
    mysqli_query($mysqli, "DELETE FROM cron_jobs WHERE cron_job_name = 'mit_outlook_sync'");
}
if ($m073_table('mit_settings')) {
    mysqli_query($mysqli, "DELETE FROM mit_settings WHERE setting_name IN ('module_timesheets', 'notify_timesheet_app', 'notify_timesheet_email')");
}

unset($m073_table);
