<?php
/*
 * Mountaineer IT - watching 3CX's calls live (functions/mit_phone_3cx.php "Pop while ringing"), in the background: started by the 3CX Live
 * Calls cron job (mitPhone3cxWatchInBackground) every minute unless one is running. Reads each 3CX system's Call Control API every
 * MIT_PHONE_3CX_POLL_SECONDS for MIT_PHONE_3CX_WATCH_SECONDS, one watcher at a time (the 'phone3cx_watch' lock), then stops - the next minute's
 * run starts another. Can also be run by hand: php scripts/mit_3cx_watch_worker.php [seconds]
 */
if (php_sapi_name() !== 'cli') {
    die("Run this from the command line.\n");
}
chdir(__DIR__ . '/..');
require_once 'config.php';
require_once 'includes/inc_set_timezone.php';
require_once 'functions.php';
require_once 'includes/load_global_settings.php'; // config_internal_client_id for the pop-ups' client

if (!mitDbReady() || !function_exists('mitPhone3cxWatchRun')) {
    exit(0);
}
$seconds = isset($argv[1]) ? max(1, min(3600, intval($argv[1]))) : MIT_PHONE_3CX_WATCH_SECONDS;
echo mitPhone3cxWatchRun($seconds) . "\n";
