<?php
/*
 * Mountaineer IT - 3CX Live Calls (functions/mit_phone_3cx.php "Pop while ringing"): every minute, starts a background watcher
 * (scripts/mit_3cx_watch_worker.php) that reads each 3CX phone system's Call Control API every 2 seconds and pops calls up for their agents as
 * they ring - unless one is running already. Does nothing while no 3CX system has an API key and Pop while ringing on.
 */

// Set working directory to the directory this cron script lives at.
chdir(dirname(__FILE__));

// Ensure we're running from command line
if (php_sapi_name() !== 'cli') {
    die("This script must be run from the command line.\n");
}

// Prevent overlapping runs of this script
$cron_lock_script = __FILE__;
require_once "includes/cron_lock.php";

require_once "../config.php";
require_once "../includes/inc_set_timezone.php";
require_once "../functions.php";
require_once "../includes/load_global_settings.php";

$row = mysqli_fetch_assoc(mysqli_query($mysqli, "SELECT config_enable_cron FROM settings WHERE company_id = 1"));
if (intval($row['config_enable_cron']) === 0) {
    cronJobStop("Cron: is not enabled -- Quitting..");
}

// Mountaineer IT: our tables are not there yet (just installed or restored, database updates still to run) - wait, don't fail
if (!mitDbReady()) {
    cronJobStop('Waiting for the Mountaineer IT database updates (after an install or a restore)');
}

echo mitPhone3cxWatchInBackground() . "\n";
