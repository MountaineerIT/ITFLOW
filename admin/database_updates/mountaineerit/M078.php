<?php

/*
 * Mountaineer IT - database update M078 (26.12.12.1)
 * Included by admin/database_updates_mountaineerit.php - do not access directly
 *
 * ITFlow 26.12.12 (database 4.7.9) has its own logos: the wide one, one for a dark background (companies.company_logo_dark) and square
 * ones. The user chose ITFlow's (26.12.12.1), so our second logo "for ITFlow's screens" (mit_settings brand_app_logo - drawn for the dark
 * side menu and sign-in page) becomes ITFlow's dark logo, where it has none yet; the file stays in uploads/settings/. Our switches
 * (brand_logo_only, brand_logo_plain) are left unused - ITFlow's side menu shows the logo alone and puts a light logo on a tile itself.
 * Safe to run twice.
 */

defined('ITFLOW_MIT_DB_UPDATES') || die("Direct file access is not allowed");

if (mitColumnExists($mysqli, 'companies', 'company_logo_dark')
    && mysqli_num_rows(mysqli_query($mysqli, "SHOW TABLES LIKE 'mit_settings'")) === 1) {
    $m078_file = basename((string) (mysqli_fetch_row(mysqli_query($mysqli, "SELECT setting_value FROM mit_settings WHERE setting_name = 'brand_app_logo'"))[0] ?? ''));
    $m078_dark = (string) (mysqli_fetch_row(mysqli_query($mysqli, "SELECT company_logo_dark FROM companies WHERE company_id = 1"))[0] ?? '');
    if ($m078_file !== '' && $m078_dark === '' && is_file(dirname(__DIR__, 3) . "/uploads/settings/$m078_file")) {
        mysqli_query($mysqli, "UPDATE companies SET company_logo_dark = '" . mysqli_real_escape_string($mysqli, $m078_file) . "' WHERE company_id = 1");
        mysqli_query($mysqli, "INSERT INTO logs SET log_type = 'Settings', log_action = 'Edit', log_description = 'Database update M078 made the logo for ITFlow\\'s screens ITFlow\\'s own dark-background logo', log_ip = '', log_user_agent = '', log_user_id = 0");
    }
}

unset($m078_file, $m078_dark);
