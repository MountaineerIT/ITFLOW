<?php

/*
 * Mountaineer IT - which QuickBooks account a discount posts to, per invoice / quote / recurring invoice (26.12.9.1 - the user wanted it kept when
 * ITFlow 26.12.9 took over percentage discounts, which had this as their "Discount product"; required from functions.php).
 *
 * The discount itself is ITFlow's (Discount box - an amount or a percentage, functions/billing_rules.php). Under it, while QuickBooks Online is
 * connected, "Posted in QuickBooks as" picks a product (a "Nonprofit discount" product in its own category, say): QuickBooks gets the invoice's
 * discount line on that product's category's income / expense account (Admin > Integrations > QuickBooks Online > Income accounts), else the
 * "Discounts go to" account as before. Stored in mit_billing_discounts.product_id (database update M064; doc_type invoice | quote | recurring;
 * its percent column is no longer read - ITFlow keeps the percentage). An invoice made from a recurring invoice or a quote uses theirs when it
 * has none of its own (invoice_recurring_invoice_id, invoice_quote_id, recurring_invoice_quote_id), so ITFlow's copying needs no hook; Copy
 * Invoice, Copy Quote and Make Recurring carry it (mitDiscountAccountCopy - one line each).
 * Hooks, one line each: agent/modals/billing/billing_form.php (mitDiscountAccountField under the Discount box), agent/post/invoice.php /
 * quote.php / recurring_invoice.php add and edit (mitDiscountAccountSave), the three copies, and mitQboDiscountLine (functions/mit_qbo_accounts.php).
 */

const MIT_DISCOUNT_ACCOUNT_TYPES = ['invoice', 'quote', 'recurring'];

/** Has database update M064 made the table? */
function mitDiscountAccountReady() {
    global $mysqli;
    static $ready = null;
    if ($ready === null) {
        try {
            $ready = mysqli_num_rows(mysqli_query($mysqli, "SHOW TABLES LIKE 'mit_billing_discounts'")) === 1;
        } catch (Throwable $e) {
            $ready = false;
        }
    }
    return $ready;
}

/** The product picked on this very document, or 0. */
function mitDiscountAccountProduct($type, $doc_id) {
    global $mysqli;
    if (!mitDiscountAccountReady() || !in_array($type, MIT_DISCOUNT_ACCOUNT_TYPES, true) || !intval($doc_id)) {
        return 0;
    }
    $row = mysqli_fetch_row(mysqli_query($mysqli, "SELECT product_id FROM mit_billing_discounts WHERE doc_type = '$type' AND doc_id = " . intval($doc_id)));
    return intval($row[0] ?? 0);
}

/** The product an invoice's discount posts as: its own, else its recurring invoice's, else that one's quote's, else its own quote's. 0 = none. */
function mitDiscountAccountInvoiceProduct($invoice_id) {
    global $mysqli;
    if (($product = mitDiscountAccountProduct('invoice', $invoice_id))) {
        return $product;
    }
    $row = mysqli_fetch_assoc(mysqli_query($mysqli, "SELECT invoice_recurring_invoice_id, invoice_quote_id, recurring_invoice_quote_id FROM invoices
        LEFT JOIN recurring_invoices ON recurring_invoice_id = invoice_recurring_invoice_id WHERE invoice_id = " . intval($invoice_id)));
    if (!$row) {
        return 0;
    }
    return mitDiscountAccountProduct('recurring', $row['invoice_recurring_invoice_id'])
        ?: mitDiscountAccountProduct('quote', $row['recurring_invoice_quote_id'] ?? 0)
        ?: mitDiscountAccountProduct('quote', $row['invoice_quote_id']);
}

/** The QuickBooks account an invoice's discount line goes to by its product's category - '' for "Discounts go to". */
function mitDiscountQboAccount($invoice_id) {
    global $mysqli;
    $product = mitDiscountAccountInvoiceProduct($invoice_id);
    if (!$product || !function_exists('mitQboCategoryAccounts')) {
        return '';
    }
    $category = intval(mysqli_fetch_row(mysqli_query($mysqli, "SELECT product_category_id FROM products WHERE product_id = $product"))[0] ?? 0);
    return (string) (mitQboCategoryAccounts()[$category]['qbo_account_id'] ?? '');
}

/** "Posted in QuickBooks as" under ITFlow's Discount box - while QuickBooks is connected. */
function mitDiscountAccountField($type, $doc_id) {
    global $mysqli;
    if (!mitDiscountAccountReady() || !in_array($type, MIT_DISCOUNT_ACCOUNT_TYPES, true) || !function_exists('mitQboConnected') || !mitQboConnected()) {
        return '';
    }
    $product_id = mitDiscountAccountProduct($type, $doc_id);
    $options = '<option value="0">- Just a discount (Discounts go to) -</option>';
    // Products with a negative price first - the usual discount products
    $result = mysqli_query($mysqli, "SELECT product_id, product_name FROM products WHERE product_archived_at IS NULL OR product_id = $product_id ORDER BY product_price < 0 DESC, product_name");
    while ($row = mysqli_fetch_assoc($result)) {
        $options .= '<option value="' . intval($row['product_id']) . '"' . (intval($row['product_id']) === $product_id ? ' selected' : '') . '>' . escapeHtml($row['product_name']) . '</option>';
    }
    return '<div class="mt-2" data-mit-discount-account><input type="hidden" name="mit_discount_account_present" value="1">'
        . '<label class="form-label small mb-1">Posted in QuickBooks as</label>'
        . '<select class="form-select form-select-sm" name="mit_discount_product">' . $options . '</select>'
        . '<div class="form-text">The discount goes to this product\'s category account (QuickBooks Online > Income accounts); "Just a discount" uses "Discounts go to".'
        . ($type !== 'invoice' ? ' Invoices made from this ' . ($type === 'quote' ? 'quote' : 'recurring invoice') . ' follow it.' : '') . '</div></div>';
}

/** Save the picker (one line in each add / edit handler) - only when the form posted it. */
function mitDiscountAccountSave($type, $doc_id, array $post) {
    global $mysqli, $session_user_id;
    if (!isset($post['mit_discount_account_present']) || !mitDiscountAccountReady() || !in_array($type, MIT_DISCOUNT_ACCOUNT_TYPES, true) || !intval($doc_id)) {
        return;
    }
    $doc_id = intval($doc_id);
    $product = intval($post['mit_discount_product'] ?? 0);
    if ($product && !mysqli_num_rows(mysqli_query($mysqli, "SELECT 1 FROM products WHERE product_id = $product"))) {
        $product = 0;
    }
    if (!$product) {
        mysqli_query($mysqli, "DELETE FROM mit_billing_discounts WHERE doc_type = '$type' AND doc_id = $doc_id");
        return;
    }
    mysqli_query($mysqli, "INSERT INTO mit_billing_discounts SET doc_type = '$type', doc_id = $doc_id, percent = 0, product_id = $product, updated_by = " . intval($session_user_id ?? 0) . "
        ON DUPLICATE KEY UPDATE product_id = $product, updated_by = VALUES(updated_by)");
}

/** Copy Invoice / Copy Quote / Make Recurring (one line each): the new document posts its discount as the one it was made from. */
function mitDiscountAccountCopy($from_type, $from_id, $to_type, $to_id) {
    global $mysqli;
    $product = $from_type === 'invoice' ? mitDiscountAccountInvoiceProduct($from_id) : mitDiscountAccountProduct($from_type, $from_id);
    if (!$product || !in_array($to_type, MIT_DISCOUNT_ACCOUNT_TYPES, true) || !intval($to_id)) {
        return;
    }
    mysqli_query($mysqli, "INSERT INTO mit_billing_discounts SET doc_type = '$to_type', doc_id = " . intval($to_id) . ", percent = 0, product_id = $product
        ON DUPLICATE KEY UPDATE product_id = $product");
}
