<?php
/*
 * ITFlow 26.12.10's "pay what is past due" when autopay is turned on (autopayPastDue, functions/billing_pay.php) leaves QuickBooks alone
 * (26.12.10.1 - the user's Dec 3 choice: clients pay through QuickBooks while it is connected): with QuickBooks connected nothing past due
 * is offered or charged; without it, ITFlow's offer is there. Each side runs in a process of its own (ITFlow and ours keep the Stripe row and
 * the connection for the request). A Stripe row with dummy keys and the connection settings are put in for the run and taken out again.
 */
require __DIR__ . '/bootstrap.php';
if (in_array('--child', $argv, true)) {
    $row = billingRow('recurring', intval(end($argv)), false);
    $selection = $row ? autopayPastDue($row) : null;
    echo $selection ? count($selection['numbers']) : 0;
    exit(0);
}
if (!function_exists('autopayPastDue') || !function_exists('mitQboAutopayBlocked')) {
    echo "  skip - not here\n";
    exit(0);
}
$q1 = function ($sql) {
    $row = mysqli_fetch_row(mysqli_query($GLOBALS['mysqli'], $sql));
    return $row ? $row[0] : null;
};
$saved = [mitSetting('qbo_realm_id', null), mitSetting('qbo_refresh_token', null)];
$provider = 0;
$recurring = 0;
$invoice = 0;
try {
    if (!$q1("SELECT payment_provider_id FROM payment_providers WHERE payment_provider_name = 'Stripe' AND payment_provider_active = 1")) {
        mysqli_query($mysqli, "INSERT INTO payment_providers SET payment_provider_name = 'Stripe', payment_provider_active = 1,
            payment_provider_public_key = 'pk_test_zzscenario', payment_provider_private_key = 'sk_test_zzscenario', payment_provider_threshold = 0, payment_provider_account = 0");
        $provider = mysqli_insert_id($mysqli);
    }
    [$client_id] = scenarioMakeClient('ZZ scenario QuickBooks past due ' . date('His'));
    $rn = intval($q1("SELECT COALESCE(MAX(recurring_invoice_number), 0) + 1 FROM recurring_invoices"));
    mysqli_query($mysqli, "INSERT INTO recurring_invoices SET recurring_invoice_prefix = 'REC-', recurring_invoice_number = $rn, recurring_invoice_scope = 'ZZ scenario past due',
        recurring_invoice_frequency = 'month', recurring_invoice_next_date = CURDATE() + INTERVAL 1 MONTH, recurring_invoice_anchor_day = 1, recurring_invoice_status = 1,
        recurring_invoice_discount_amount = 0, recurring_invoice_amount = 100, recurring_invoice_currency_code = 'USD', recurring_invoice_category_id = 0,
        recurring_invoice_quote_id = 0, recurring_invoice_client_id = $client_id");
    $recurring = mysqli_insert_id($mysqli);
    $n = intval($q1("SELECT COALESCE(MAX(invoice_number), 0) + 1 FROM invoices"));
    mysqli_query($mysqli, "INSERT INTO invoices SET invoice_prefix = 'ZZ-', invoice_number = $n, invoice_status = 'Sent', invoice_date = CURDATE() - INTERVAL 40 DAY,
        invoice_due = CURDATE() - INTERVAL 10 DAY, invoice_amount = 100, invoice_currency_code = 'USD', invoice_category_id = 0, invoice_client_id = $client_id,
        invoice_recurring_invoice_id = $recurring, invoice_url_key = '" . bin2hex(random_bytes(8)) . "'");
    $invoice = mysqli_insert_id($mysqli);
    $child = function () use ($recurring) {
        return intval(shell_exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__FILE__) . ' ' . escapeshellarg($GLOBALS['root'] ?? '/var/www/itflow') . " --child $recurring 2>/dev/null"));
    };

    mitDeleteSetting('qbo_realm_id');
    mitDeleteSetting('qbo_refresh_token');
    scenarioCheck('QuickBooks not connected: ITFlow offers to pay the past-due invoice', $child(), 1);

    mitSetSetting('qbo_realm_id', 'zz-scenario-realm');
    mitSetSetting('qbo_refresh_token', 'zz-scenario-token');
    scenarioCheck('QuickBooks connected: nothing past due is offered or charged', $child(), 0);
} finally {
    $saved[0] === null ? mitDeleteSetting('qbo_realm_id') : mitSetSetting('qbo_realm_id', $saved[0]);
    $saved[1] === null ? mitDeleteSetting('qbo_refresh_token') : mitSetSetting('qbo_refresh_token', $saved[1]);
    if ($invoice) {
        mysqli_query($mysqli, "DELETE FROM invoices WHERE invoice_id = $invoice");
    }
    if ($recurring) {
        mysqli_query($mysqli, "DELETE FROM recurring_invoices WHERE recurring_invoice_id = $recurring");
    }
    if ($provider) {
        mysqli_query($mysqli, "DELETE FROM payment_providers WHERE payment_provider_id = $provider");
    }
    scenarioCleanup();
}
exit($GLOBALS['mit_scenario_failed'] ? 1 : 0);
