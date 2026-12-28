<?php
/*
 * An old backup of ours updated past ITFlow 26.12.14 (4.9.0 - offices become locations of your own company's client record, the offices table
 * goes): offices kept in mit_offices (before 26.12) still get there, with their agents, waiting invites and purchase orders
 * (mitBeforeItflow490 in functions/mit_db_upgrade.php, M068). Works in a throw-away database with this install's tables, empty - the install's
 * own data is never touched. Needs the database's root by socket (as the test server has).
 */
require __DIR__ . '/bootstrap.php';
require_once 'admin/database_updates/../../functions/mit_db_upgrade.php';
$install = $mysqli;
$from = (string) mysqli_fetch_row(mysqli_query($install, "SELECT DATABASE()"))[0];
$scratch = 'itflow_zz_offices_' . getmypid();
try {
    $mysqli = $GLOBALS['mysqli'] = mysqli_connect('localhost', 'root');
    mysqli_query($mysqli, "CREATE DATABASE `$scratch` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");
} catch (Throwable $e) {
    echo "  skip - no root access to the database here\n";
    exit(0);
}
$q1 = function ($sql) {
    $row = mysqli_fetch_row(mysqli_query($GLOBALS['mysqli'], $sql));
    return $row ? $row[0] : null;
};
if (!defined('FROM_DB_UPDATER')) { define('FROM_DB_UPDATER', true); }
if (!defined('ITFLOW_MIT_DB_UPDATES')) { define('ITFLOW_MIT_DB_UPDATES', true); }
if (!function_exists('mitColumnExists')) {
    function mitColumnExists($mysqli, $table, $column) {
        return mysqli_num_rows(mysqli_query($mysqli, "SHOW COLUMNS FROM `$table` LIKE '" . mysqli_real_escape_string($mysqli, $column) . "'")) > 0;
    }
}
$run = function ($file) {
    $mysqli = $GLOBALS['mysqli'];
    include $file;
};
try {
    mysqli_select_db($mysqli, $scratch);
    foreach (['settings', 'companies', 'clients', 'locations', 'users', 'user_invites', 'purchase_orders', 'po_items', 'po_receipts', 'order_items', 'tickets',
        'recurring_tickets', 'mit_offices', 'mit_user_offices', 'mit_invite_extras', 'mit_purchase_orders', 'mit_database_updates', 'mit_settings', 'product_stock', 'expenses'] as $table) {
        if (mysqli_num_rows(mysqli_query($install, "SHOW TABLES LIKE '$table'"))) {
            mysqli_query($mysqli, "CREATE TABLE `$table` LIKE `$from`.`$table`");
        }
    }
    mysqli_query($mysqli, "CREATE TABLE IF NOT EXISTS mit_invite_extras (invite_id int(11) NOT NULL PRIMARY KEY, extras text)");
    mysqli_query($mysqli, "CREATE TABLE offices LIKE mit_offices");
    mysqli_query($mysqli, "SET SESSION sql_mode = ''"); // only the columns the story needs
    mysqli_query($mysqli, "INSERT INTO settings SET company_id = 1, config_internal_client_id = 7");
    mysqli_query($mysqli, "INSERT INTO companies SET company_id = 1, company_name = 'ZZ Company', company_currency = 'USD'");
    mysqli_query($mysqli, "INSERT INTO clients SET client_id = 7, client_name = 'ZZ Company'");
    mysqli_query($mysqli, "INSERT INTO locations SET location_id = 50, location_name = 'Somewhere else', location_client_id = 9"); // so ids can't match by luck
    mysqli_query($mysqli, "INSERT INTO mit_offices (office_id, office_name, office_address, office_email) VALUES (1, 'North', '1 North St', 'n@example.invalid'), (2, 'South', '2 South St', '')");
    mysqli_query($mysqli, "INSERT INTO users SET user_id = 1, user_name = 'A', user_email = 'a@example.invalid', user_office_id = 0");
    mysqli_query($mysqli, "INSERT INTO mit_user_offices SET user_id = 1, office_id = 2");
    mysqli_query($mysqli, "INSERT INTO user_invites SET invite_id = 3, invite_office_id = 0");
    mysqli_query($mysqli, "INSERT INTO mit_invite_extras SET invite_id = 3, extras = '{\"mit_office_id\":1}'");
    mysqli_query($mysqli, "INSERT INTO mit_purchase_orders (po_id, po_prefix, po_number, status, ship_to, ship_to_address) VALUES
        (1, 'PO-', 1, 'ordered', 'office:2', 'South'), (2, 'PO-', 2, 'ordered', 'office', 'Main'), (3, 'PO-', 3, 'ordered', 'other', 'Typed'), (4, 'PO-', 4, 'ordered', 'office:99', 'Gone')");

    mitBeforeItflowUpdate('4.9.0');
    $run("$root/admin/database_updates/4.9.0.php");
    $run("$root/admin/database_updates/mountaineerit/M068.php");

    $north = (int) $q1("SELECT location_id FROM locations WHERE location_name = 'North' AND location_client_id = 7");
    $south = (int) $q1("SELECT location_id FROM locations WHERE location_name = 'South' AND location_client_id = 7");
    scenarioCheck('both offices are locations of the own record', [$north > 50, $south > 50], [true, true]);
    scenarioCheck("the office's email is in the location's notes", $q1("SELECT location_notes FROM locations WHERE location_id = $north"), 'Email: n@example.invalid');
    scenarioCheck('the agent is in their office', (int) $q1("SELECT user_office_id FROM users WHERE user_id = 1"), $south);
    scenarioCheck('the waiting invite too', (int) $q1("SELECT invite_office_id FROM user_invites WHERE invite_id = 3"), $north);
    scenarioCheck('the purchase order ships to that office', (int) $q1("SELECT po_ship_to_office_id FROM purchase_orders WHERE po_id = 1"), $south);
    scenarioCheck('... the main office stays 0', $q1("SELECT po_ship_to_office_id FROM purchase_orders WHERE po_id = 2"), '0');
    scenarioCheck('... a typed address, or an office that is gone, is the address', [$q1("SELECT po_ship_to_office_id FROM purchase_orders WHERE po_id = 3"),
        $q1("SELECT po_ship_to_office_id FROM purchase_orders WHERE po_id = 4")], [null, null]);

    // A database where M067 has run: ITFlow's offices are the ones that count (production)
    mysqli_query($mysqli, "CREATE TABLE offices LIKE mit_offices");
    mysqli_query($mysqli, "INSERT INTO mit_database_updates SET mit_update_name = 'M067'");
    mitBeforeItflowUpdate('4.9.0');
    scenarioCheck('once M067 has run, nothing is copied back', (int) $q1("SELECT COUNT(*) FROM offices"), 0);
} finally {
    mysqli_query($mysqli, "DROP DATABASE IF EXISTS `$scratch`");
    $mysqli = $GLOBALS['mysqli'] = $install;
}
exit($GLOBALS['mit_scenario_failed'] ? 1 : 0);
