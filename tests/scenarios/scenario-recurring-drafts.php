<?php
/*
 * "Kept as a draft" on recurring invoices (26.12.10.1, functions/mit_recurring_drafts.php - the user's choice). ITFlow 26.12.10 emails every invoice
 * a recurring invoice makes; a recurring invoice set to keep them as drafts makes a Draft and emails nobody, set back it emails again, and the
 * copy made just before ITFlow's 4.6.9 (mitBeforeItflow469) carries the old "Leave a draft" / "Don't email" settings over. Runs ITFlow's own
 * recurringInvoiceGenerate. Removes what it made.
 */
require __DIR__ . '/bootstrap.php';
if (!function_exists('mitRecurringDraftSave') || !mitRecurringDraftsReady()) {
    echo "  skip - not here\n";
    exit(0);
}
$q1 = function ($sql) {
    $row = mysqli_fetch_row(mysqli_query($GLOBALS['mysqli'], $sql));
    return $row ? $row[0] : null;
};
$smtp = (string) $q1("SELECT config_smtp_provider FROM settings WHERE company_id = 1");
$recurring = [];
$invoices = [];
$added_column = false;
try {
    if ($smtp === '') {
        mysqli_query($mysqli, "UPDATE settings SET config_smtp_provider = 'smtp' WHERE company_id = 1");
    }
    [$client_id] = scenarioMakeClient('ZZ scenario recurring drafts ' . date('His'));
    mysqli_query($mysqli, "UPDATE contacts SET contact_billing = 1 WHERE contact_client_id = $client_id");
    $make = function ($scope) use ($mysqli, $q1, $client_id, &$recurring) {
        $rn = intval($q1("SELECT COALESCE(MAX(recurring_invoice_number), 0) + 1 FROM recurring_invoices"));
        mysqli_query($mysqli, "INSERT INTO recurring_invoices SET recurring_invoice_prefix = 'REC-', recurring_invoice_number = $rn, recurring_invoice_scope = '" . escapeSql($scope) . "',
            recurring_invoice_frequency = 'month', recurring_invoice_next_date = CURDATE(), recurring_invoice_anchor_day = DAY(CURDATE()), recurring_invoice_status = 1,
            recurring_invoice_discount_amount = 0, recurring_invoice_amount = 0, recurring_invoice_currency_code = 'USD', recurring_invoice_category_id = 0,
            recurring_invoice_quote_id = 0, recurring_invoice_client_id = $client_id");
        $id = $recurring[] = mysqli_insert_id($mysqli);
        $error = '';
        billingItemSave('recurring', $id, ['name' => 'ZZ managed services', 'description' => '', 'qty' => '1', 'price' => '100', 'tax_id' => 0], 0, $error);
        return $id;
    };
    $mails = function ($invoice_id) use ($q1) {
        $number = $q1("SELECT CONCAT(invoice_prefix, invoice_number) FROM invoices WHERE invoice_id = " . intval($invoice_id));
        return intval($q1("SELECT COUNT(*) FROM email_queue WHERE email_subject LIKE '%" . escapeSql($number) . "%'"));
    };
    $qbo = function_exists('mitQboHandlesInvoiceMail') && mitQboHandlesInvoiceMail();

    // 1. Kept as a draft from the Edit window
    $kept = $make('ZZ scenario kept as a draft');
    mitRecurringDraftSave($kept, ['mit_keep_draft_present' => '1', 'mit_keep_draft' => '1']);
    scenarioCheck('the Edit window\'s choice is saved', mitRecurringKeptDraft($kept), true);
    scenarioCheck('... and the page says why it is a draft', mitRecurringDraftWhy($kept) !== '', true);
    $inv = $invoices[] = intval(recurringInvoiceGenerate($kept, 'Scenario'));
    scenarioCheck('ITFlow makes the invoice', $inv > 0, true);
    scenarioCheck('... as a Draft', $q1("SELECT invoice_status FROM invoices WHERE invoice_id = $inv"), 'Draft');
    scenarioCheck('... and emails nobody', $mails($inv), 0);

    // 2. Set back to emailed - ITFlow's own rule again (QuickBooks still holds it while connected)
    $emailed = $make('ZZ scenario emailed');
    mitRecurringDraftSave($emailed, ['mit_keep_draft_present' => '1', 'mit_keep_draft' => '1']);
    mitRecurringDraftSave($emailed, ['mit_keep_draft_present' => '1', 'mit_keep_draft' => '0']);
    scenarioCheck('set back to emailed', mitRecurringKeptDraft($emailed), false);
    scenarioCheck('a save without the field leaves the choice alone', [mitRecurringDraftSave($kept, []), mitRecurringKeptDraft($kept)], ['', true]);
    $inv2 = $invoices[] = intval(recurringInvoiceGenerate($emailed, 'Scenario'));
    if ($qbo) {
        scenarioCheck('QuickBooks connected: still a Draft, nobody emailed', [$q1("SELECT invoice_status FROM invoices WHERE invoice_id = $inv2"), $mails($inv2)], ['Draft', 0]);
    } else {
        scenarioCheck('emailed: ITFlow sends it', $mails($inv2) > 0, true);
        scenarioCheck('... and marks it Sent', $q1("SELECT invoice_status FROM invoices WHERE invoice_id = $inv2"), 'Sent');
    }

    // 3. The copy before ITFlow's 4.6.9: the old columns put back for a moment, one recurring invoice set to "Leave a draft"
    $old = $make('ZZ scenario old leave a draft');
    if (!mysqli_num_rows(mysqli_query($mysqli, "SHOW COLUMNS FROM recurring_invoices LIKE 'recurring_invoice_auto_send'"))) {
        mysqli_query($mysqli, "ALTER TABLE recurring_invoices ADD recurring_invoice_auto_send tinyint(1) NOT NULL DEFAULT 1, ADD recurring_invoice_email_notify tinyint(1) NOT NULL DEFAULT 1");
        $added_column = true;
    }
    mysqli_query($mysqli, "UPDATE recurring_invoices SET recurring_invoice_auto_send = 0 WHERE recurring_invoice_id = $old");
    mitBeforeItflowUpdate('4.6.9');
    scenarioCheck('before ITFlow\'s 4.6.9: a recurring invoice left as a draft is kept as one', mitRecurringKeptDraft($old), true);
    scenarioCheck('... one that was emailed is not', mitRecurringKeptDraft($emailed), false);
} finally {
    if ($added_column) {
        mysqli_query($mysqli, "ALTER TABLE recurring_invoices DROP COLUMN recurring_invoice_auto_send, DROP COLUMN recurring_invoice_email_notify");
    }
    $inv_ids = implode(',', array_map('intval', array_filter($invoices))) ?: '0';
    foreach (mysqli_fetch_all(mysqli_query($mysqli, "SELECT CONCAT(invoice_prefix, invoice_number) FROM invoices WHERE invoice_id IN ($inv_ids)")) as [$number]) {
        mysqli_query($mysqli, "DELETE FROM email_queue WHERE email_subject LIKE '%" . escapeSql($number) . "%'");
    }
    mysqli_query($mysqli, "DELETE FROM invoice_items WHERE item_invoice_id IN ($inv_ids)");
    mysqli_query($mysqli, "DELETE FROM history WHERE history_invoice_id IN ($inv_ids)");
    mysqli_query($mysqli, "DELETE FROM invoices WHERE invoice_id IN ($inv_ids)");
    $rec_ids = implode(',', array_map('intval', $recurring)) ?: '0';
    mysqli_query($mysqli, "DELETE FROM recurring_invoice_items WHERE item_recurring_invoice_id IN ($rec_ids)");
    mysqli_query($mysqli, "DELETE FROM history WHERE history_recurring_invoice_id IN ($rec_ids)");
    mysqli_query($mysqli, "DELETE FROM recurring_invoices WHERE recurring_invoice_id IN ($rec_ids)");
    if ($smtp === '') {
        mysqli_query($mysqli, "UPDATE settings SET config_smtp_provider = NULL WHERE company_id = 1");
    }
    scenarioCleanup();
}
exit($GLOBALS['mit_scenario_failed'] ? 1 : 0);
