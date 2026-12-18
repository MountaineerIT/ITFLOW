<?php
/*
 * Sending a big QuickBooks batch in steps (Dec 17, 26.12.12.1 - the user's report: pressing Send on about 25 invoices timed out;
 * each invoice is two or three calls to QuickBooks of about a second, all in one request, past the proxy's limit):
 *  - mitQboBatchSend($batch, $after, $budget) stops starting new invoices once $budget seconds have passed, and says how many are
 *    left and the last entry it did; stepping on from there sends every invoice exactly once (the stand-in answers slowly here);
 *  - an invoice that fails is not tried again in the same run (the run still ends), and is tried again on the next run;
 *  - a step sent again with an old cursor (a step the browser lost) makes no second QuickBooks invoice;
 *  - while another request holds the batch it refuses ("already being sent").
 * Leaves QuickBooks as it found it (disconnected if it was) and resets the stand-in.
 */
require __DIR__ . '/bootstrap.php';
const MOCK = 'http://127.0.0.1/qbo-mock/index.php';
$mock = function ($path) {
    return json_decode((string) @file_get_contents(MOCK . $path), true);
};
if (!defined('MIT_QBO_API_BASE') || !$mock('/_state')) {
    echo "  skip - no QuickBooks stand-in on this install\n";
    exit(0);
}
$client_id = scenarioClient();
$was = ['refresh' => mitSetting('qbo_refresh_token', ''), 'fallback' => mitSetting('qbo_fallback_item', ''), 'tax_style' => mitSetting('qbo_tax_style', 'us'),
    'account' => mitSetting('qbo_payment_account', '')];
$made = ['invoices' => [], 'batches' => []];
try {
    $mock('/_reset');
    if (mitSetting('qbo_client_id', '') === '' || mitDecryptSecret((string) mitSetting('qbo_client_secret', '')) !== 'qbo-secret') {
        mitSetSetting('qbo_client_id', 'qbo-client');
        mitSetSetting('qbo_client_secret', mitEncryptSecret('qbo-secret'));
    }
    mitSetSetting('qbo_env', 'sandbox');
    scenarioCheck('connected to the stand-in', mitQboConnect('code-scenario', '9130355'), 'Sandbox Company_US_1');
    mitSetSetting('qbo_payment_account', intval(scenarioValue("SELECT account_id FROM accounts ORDER BY account_id LIMIT 1")));
    mitSetSetting('qbo_tax_style', 'us');
    mitSetSetting('qbo_fallback_item', '2');

    for ($i = 1; $i <= 25; $i++) {
        $id = billingInvoiceCreate($client_id, date('Y-m-d'), 0, "ZZ scenario steps $i", 'Scenario');
        $made['invoices'][] = $id;
        $error = '';
        billingItemSave('invoice', $id, ['name' => 'Services', 'description' => '', 'qty' => '1', 'price' => (string) (100 + $i), 'tax_id' => 0], 0, $error);
        mysqli_query($mysqli, "UPDATE invoices SET invoice_currency_code = 'USD' WHERE invoice_id = $id");
        billingRecalc('invoice', $id);
    }
    [$approved] = mitInvoiceApprove($made['invoices']);
    scenarioCheck('25 approved', $approved, 25);
    $batch = $made['batches'][] = mitQboBatchCreate('ZZ scenario steps', false);
    [$added] = mitQboBatchAdd($batch, $made['invoices']);
    scenarioCheck('25 in the batch', $added, 25);

    // One invoice changed after it was batched: it fails, once a run
    $broken = $made['invoices'][4];
    mysqli_query($mysqli, "UPDATE invoice_items SET item_price = 999 WHERE item_invoice_id = $broken");
    billingRecalc('invoice', $broken);

    // The other request holding the batch: refused
    global $dbhost, $dbusername, $dbpassword, $database;
    $other = mysqli_connect($dbhost, $dbusername, $dbpassword, $database);
    mysqli_query($other, "SELECT GET_LOCK('mit_qbo_batch_$batch', 1)");
    try {
        mitQboBatchSend($batch, 0, 2);
        scenarioCheck('busy batch refused', 'sent', 'refused');
    } catch (Throwable $e) {
        scenarioCheck('busy batch refused', stripos($e->getMessage(), 'already being sent') !== false, true);
    }
    mysqli_query($other, "SELECT RELEASE_LOCK('mit_qbo_batch_$batch')");
    mysqli_close($other);

    // A slow QuickBooks: 300 ms a call (2 calls an invoice, no email) - a 2 s step does a few, not all
    $mock('/_slow?ms=300');
    $started = microtime(true);
    [$sent, $failed, $left, $last] = mitQboBatchSend($batch, 0, 2);
    $took = microtime(true) - $started;
    scenarioCheck('the first step stopped part way', $left > 0 && $sent + count($failed) < 25, true);
    scenarioCheck('and kept to its time (one invoice over at most)', $took < 2 + 3, true);
    scenarioCheck('it says where it got to', $last > 0, true);

    $all_sent = $sent;
    $all_failed = count($failed);
    $steps = 1;
    $cursor_before = 0;
    while ($left > 0 && $steps < 40) {
        $cursor_before = $last;
        [$sent, $failed, $left, $last] = mitQboBatchSend($batch, $last, 2);
        $all_sent += $sent;
        $all_failed += count($failed);
        $steps++;
    }
    scenarioCheck('the run ends', $left, 0);
    scenarioCheck('in more than one step', $steps > 1, true);
    scenarioCheck('24 sent, the changed one failed once', [$all_sent, $all_failed], [24, 1]);
    $state = $mock('/_state');
    $docs = array_map(function ($row) { return $row['DocNumber'] ?? ''; }, $state['invoices']);
    scenarioCheck('24 invoices in QuickBooks, none twice', [count($docs), count(array_unique($docs))], [24, 24]);

    // A lost step sent again with an old cursor: nothing made twice (the sent ones are no longer waiting; the failed one fails again)
    [$sent, $failed] = mitQboBatchSend($batch, $cursor_before, 30);
    scenarioCheck('an old cursor sends nothing new', $sent, 0);
    $state = $mock('/_state');
    scenarioCheck('still 24 in QuickBooks', count($state['invoices']), 24);

    // The next run tries the failed one again (it is still changed - fails with the reason)
    [$sent, $failed, $left] = mitQboBatchSend($batch, 0, 30);
    scenarioCheck('the next run tries the failed one again', [$sent, count($failed), $left], [0, 1, 0]);
    scenarioCheck('with its reason', strpos((string) reset($failed), 'changed after it was batched') !== false, true);
} catch (Throwable $e) {
    scenarioCheck('no exception (' . $e->getMessage() . ')', false, true);
} finally {
    $mock('/_slow?ms=0');
    foreach ($made['batches'] as $id) {
        mysqli_query($mysqli, "DELETE FROM mit_qbo_batch_invoices WHERE batch_id = " . intval($id));
        mysqli_query($mysqli, "DELETE FROM mit_qbo_batches WHERE batch_id = " . intval($id));
    }
    foreach ($made['invoices'] as $id) {
        mysqli_query($mysqli, "DELETE FROM mit_invoice_approvals WHERE invoice_id = " . intval($id));
        mysqli_query($mysqli, "DELETE FROM invoice_items WHERE item_invoice_id = " . intval($id));
        mysqli_query($mysqli, "DELETE FROM history WHERE history_invoice_id = " . intval($id));
        mysqli_query($mysqli, "DELETE FROM invoices WHERE invoice_id = " . intval($id));
    }
    if ($was['refresh'] === '') {
        mitQboDisconnect();
    }
    mitSetSetting('qbo_fallback_item', $was['fallback']);
    mitSetSetting('qbo_tax_style', $was['tax_style']);
    mitSetSetting('qbo_payment_account', $was['account']);
    $mock('/_reset');
}
exit($GLOBALS['mit_scenario_failed'] ? 1 : 0);
