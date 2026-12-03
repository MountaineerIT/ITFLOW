<?php
/*
 * ITFlow's REST API keeps our QuickBooks rules (26.12.4.1 - the functional pass found every call let through): an invoice sent in a
 * QuickBooks batch can't be changed, have its lines changed, be emailed, paid, cancelled, marked sent or deleted through api/v1, and
 * a payment the sync keeps can't be changed or deleted there (mitQboApiCheck, one line in each endpoint). An invoice not in a batch
 * is still changed by the API. Real HTTP against the test install with an admin key. Leaves QuickBooks as it found it.
 */
require __DIR__ . '/bootstrap.php';
const MOCK = 'http://127.0.0.1/qbo-mock/index.php';
$mock = function ($path) {
    return json_decode((string) @file_get_contents(MOCK . $path), true);
};
if (!defined('MIT_QBO_API_BASE') || !$mock('/_state') || !function_exists('mitQboApiCheck')) {
    echo "  skip - no QuickBooks stand-in on this install\n";
    exit(0);
}
$q1 = function ($sql) use ($mysqli) {
    $row = mysqli_fetch_row(mysqli_query($mysqli, $sql));
    return $row ? $row[0] : null;
};
$api_host = (string) $GLOBALS['config_base_url'];
$call = function ($key, $path, array $body) use ($api_host) {
    $ch = curl_init("http://$api_host/api/v1/$path");
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_RESOLVE => ["$api_host:80:127.0.0.1"], CURLOPT_PROXY => '', CURLOPT_NOPROXY => '*',
        CURLOPT_HTTPHEADER => ["X-API-Key: $key", 'Content-Type: application/json'], CURLOPT_USERAGENT => 'scenario', CURLOPT_TIMEOUT => 30,
        CURLOPT_POST => true, CURLOPT_POSTFIELDS => json_encode($body)]);
    $text = (string) curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    return [$code, json_decode($text, true) ?? ['raw' => substr($text, 0, 200)]];
};
$was = ['refresh' => mitSetting('qbo_refresh_token', ''), 'fallback' => mitSetting('qbo_fallback_item', ''),
    'tax_style' => mitSetting('qbo_tax_style', 'us'), 'account' => mitSetting('qbo_payment_account', '')];
$invoices = [];
$batches = [];
$key_id = 0;
try {
    $mock('/_reset');
    if (mitSetting('qbo_client_id', '') === '' || mitDecryptSecret((string) mitSetting('qbo_client_secret', '')) !== 'qbo-secret') {
        mitSetSetting('qbo_client_id', 'qbo-client');
        mitSetSetting('qbo_client_secret', mitEncryptSecret('qbo-secret'));
    }
    mitSetSetting('qbo_env', 'sandbox');
    mitQboConnect('code-scenario', '9130355');
    $account = intval($q1("SELECT account_id FROM accounts ORDER BY account_id LIMIT 1"));
    mitSetSetting('qbo_payment_account', $account);
    mitSetSetting('qbo_tax_style', 'us');
    mitSetSetting('qbo_fallback_item', '2');
    [$client_id] = scenarioMakeClient('ZZ scenario QBO API ' . date('His'));
    $make = function () use ($mysqli, $client_id, &$invoices) {
        $id = $invoices[] = billingInvoiceCreate($client_id, date('Y-m-d'), 0, 'ZZ scenario QBO API', 'Scenario');
        $error = '';
        billingItemSave('invoice', $id, ['name' => 'ZZ widget', 'description' => '', 'qty' => 2, 'price' => 50, 'tax_id' => 0], 0, $error);
        mysqli_query($mysqli, "UPDATE invoices SET invoice_currency_code = 'USD' WHERE invoice_id = $id");
        billingRecalc('invoice', $id);
        return $id;
    };
    $id = $make();
    $free = $make();
    $item_id = intval($q1("SELECT item_id FROM invoice_items WHERE item_invoice_id = $id LIMIT 1"));
    mitInvoiceApprove([$id]);
    $batch = $batches[] = mitQboBatchCreate('ZZ scenario QBO API', false);
    mitQboBatchAdd($batch, [$id]);
    mitQboBatchSend($batch);
    scenarioCheck('the invoice is locked in QuickBooks', mitQboInvoiceLock($id) !== '', true);

    $admin_id = intval($q1("SELECT user_id FROM users JOIN user_roles ON role_id = user_role_id WHERE role_is_admin = 1 AND user_type = 1 AND user_status = 1 ORDER BY user_id LIMIT 1"));
    $key = 'zzqboapi' . bin2hex(random_bytes(12));
    mysqli_query($mysqli, "INSERT INTO api_keys SET api_key_name = 'ZZ scenario QBO API', api_key_secret = '$key', api_key_decrypt_hash = '',
        api_key_expire = DATE_ADD(NOW(), INTERVAL 1 DAY), api_key_user_id = $admin_id");
    $key_id = mysqli_insert_id($mysqli);

    $state = function () use ($q1, $id, $item_id) {
        return $q1("SELECT CONCAT(invoice_status, ' ', invoice_amount, ' ', invoice_scope) FROM invoices WHERE invoice_id = $id") . ' qty '
            . (float) $q1("SELECT item_quantity FROM invoice_items WHERE item_id = $item_id") . ' paid ' . (float) $q1("SELECT COALESCE(SUM(payment_amount), 0) FROM payments WHERE payment_invoice_id = $id")
            . ' emailed ' . intval($q1("SELECT COUNT(*) FROM history WHERE history_invoice_id = $id AND history_description LIKE '%emailed%'"));
    };
    $before = $state();
    foreach ([
        ['invoices/update.php', ['invoice_id' => $id, 'scope' => 'ZZ changed by API']],
        ['invoice_items/update.php', ['item_id' => $item_id, 'qty' => 5]],
        ['invoice_items/create.php', ['invoice_id' => $id, 'name' => 'ZZ extra', 'qty' => 1, 'price' => 10]],
        ['invoice_items/delete.php', ['item_id' => $item_id]],
        ['invoices/send.php', ['invoice_id' => $id]],
        ['payments/create.php', ['invoice_id' => $id, 'amount' => 10, 'account_id' => $account, 'date' => date('Y-m-d'), 'payment_method' => 'Check']],
        ['invoices/mark_sent.php', ['invoice_id' => $id, 'sent_method' => 'Hand Delivered']],
        ['invoices/cancel.php', ['invoice_id' => $id]],
        ['invoices/delete.php', ['invoice_id' => $id]],
    ] as [$path, $body]) {
        [$code, $json] = $call($key, $path, $body + ['client_id' => $client_id]);
        scenarioCheck("$path refused for an invoice in QuickBooks", $code === 400 && stripos((string) ($json['message'] ?? ''), 'QuickBooks') !== false, true);
    }
    scenarioCheck('the invoice is as it was', $state(), $before);

    // A payment the sync keeps: paid in QuickBooks, brought back by the sync - the API can't change or delete it
    $entry = mysqli_fetch_assoc(mysqli_query($mysqli, "SELECT * FROM mit_qbo_batch_invoices WHERE invoice_id = $id ORDER BY entry_id DESC LIMIT 1"));
    $mock('/_pay?id=' . urlencode((string) $entry['qbo_invoice_id']) . '&amount=40');
    mitQboPaymentSync();
    $payment_id = intval($q1("SELECT payment_id FROM payments WHERE payment_invoice_id = $id ORDER BY payment_id DESC LIMIT 1"));
    scenarioCheck('the sync brought the QuickBooks payment back', $payment_id > 0, true);
    foreach ([['payments/update.php', ['payment_id' => $payment_id, 'amount' => 1]], ['payments/delete.php', ['payment_id' => $payment_id]]] as [$path, $body]) {
        [$code, $json] = $call($key, $path, $body + ['client_id' => $client_id]);
        scenarioCheck("$path refused for a payment from QuickBooks", $code === 400 && stripos((string) ($json['message'] ?? ''), 'QuickBooks') !== false, true);
    }
    scenarioCheck('the payment is still 40.00', (float) $q1("SELECT payment_amount FROM payments WHERE payment_id = $payment_id"), 40.0);

    // ITFlow's autopay offer: none while QuickBooks Online is connected (the user's choice, 26.12.4.1)
    $recurring = ['recurring_payment_id' => 0, 'recurring_invoice_offer_autopay' => 1, 'recurring_invoice_status' => 1, 'recurring_invoice_amount' => 100];
    scenarioCheck('no autopay offer while QuickBooks is connected', stripos(autopayOfferBlocked($recurring), 'QuickBooks') !== false, true);

    // Not in a batch: the API changes it as before
    [$code] = $call($key, 'invoices/update.php', ['invoice_id' => $free, 'scope' => 'ZZ changed by API', 'client_id' => $client_id]);
    scenarioCheck('an invoice not in QuickBooks is still changed by the API', $code === 200 && $q1("SELECT invoice_scope FROM invoices WHERE invoice_id = $free") === 'ZZ changed by API', true);
} catch (Throwable $e) {
    scenarioCheck('ran without an error', $e->getMessage(), '');
} finally {
    if ($key_id) {
        mysqli_query($mysqli, "DELETE FROM api_keys WHERE api_key_id = $key_id");
    }
    foreach ($invoices as $inv) {
        $inv = intval($inv);
        foreach (["DELETE FROM mit_qbo_batch_invoices WHERE invoice_id = $inv", "DELETE FROM mit_invoice_approvals WHERE invoice_id = $inv",
            "DELETE FROM payments WHERE payment_invoice_id = $inv", "DELETE FROM invoice_items WHERE item_invoice_id = $inv",
            "DELETE FROM history WHERE history_invoice_id = $inv", "DELETE FROM invoices WHERE invoice_id = $inv"] as $sql) {
            mysqli_query($mysqli, $sql);
        }
    }
    foreach ($batches as $b) {
        mysqli_query($mysqli, "DELETE FROM mit_qbo_batches WHERE batch_id = " . intval($b));
    }
    if ($was['refresh'] === '') {
        mitQboDisconnect();
    }
    mitSetSetting('qbo_fallback_item', $was['fallback']);
    mitSetSetting('qbo_tax_style', $was['tax_style']);
    mitSetSetting('qbo_payment_account', $was['account']);
    $mock('/_reset');
    scenarioCleanup();
}
exit($GLOBALS['mit_scenario_failed'] ? 1 : 0);
