<?php

/*
 * Mountaineer IT - "Kept as a draft" on recurring invoices (26.12.10.1, the user's choice). ITFlow 26.12.10 emails every invoice a recurring
 * invoice makes while outgoing mail is set up - its database update 4.6.9 drops recurring_invoice_auto_send / _email_notify, the two switches
 * that kept one as a draft. Ours keeps that choice per recurring invoice:
 *  - mit_recurring_invoice_drafts (database update M074; a row = kept as a draft). Just before ITFlow's 4.6.9 runs, mitBeforeItflowUpdate
 *    (functions/mit_db_upgrade.php) copies every recurring invoice that was set to a draft (auto_send 0, or "Don't email the invoices") into it;
 *  - the Edit window's "Each invoice" choice (mitRecurringDraftField - one line in agent/modals/billing/billing_form.php), saved by
 *    mitRecurringDraftSave (one line each in agent/post/recurring_invoice.php add / edit);
 *  - recurringInvoiceGenerate (functions/billing.php) holds the email when mitRecurringKeptDraft - part of its $mit_hold line;
 *  - the recurring invoice page's Sending line and Invoice Now say so (mitRecurringDraftWhy - one line in agent/recurring_invoice.php).
 * While QuickBooks is connected every invoice is held anyway (mitQboHandlesInvoiceMail - QuickBooks sends them once approved).
 */

/** Has database update M074 (or the copy before ITFlow's 4.6.9) made the table? Once a request. */
function mitRecurringDraftsReady() {
    global $mysqli;
    static $ready = null;
    if ($ready === null) {
        try {
            $ready = mysqli_num_rows(mysqli_query($mysqli, "SHOW TABLES LIKE 'mit_recurring_invoice_drafts'")) === 1;
        } catch (Throwable $e) {
            $ready = false;
        }
    }
    return $ready;
}

/** The table, made when it isn't there (M074, and the copy before ITFlow's 4.6.9). */
function mitRecurringDraftsTable() {
    global $mysqli;
    mysqli_query($mysqli, "CREATE TABLE IF NOT EXISTS `mit_recurring_invoice_drafts` (
        `recurring_invoice_id` int(11) NOT NULL,
        `set_by` int(11) DEFAULT NULL,
        `set_at` datetime NOT NULL DEFAULT current_timestamp(),
        PRIMARY KEY (`recurring_invoice_id`),
        CONSTRAINT `mit_recurring_invoice_drafts_ri` FOREIGN KEY (`recurring_invoice_id`) REFERENCES `recurring_invoices` (`recurring_invoice_id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
}

/** Is this recurring invoice set to keep the invoices it makes as drafts? */
function mitRecurringKeptDraft($recurring_invoice_id) {
    global $mysqli;
    if (!mitRecurringDraftsReady()) {
        return false;
    }
    return mysqli_num_rows(mysqli_query($mysqli, "SELECT 1 FROM mit_recurring_invoice_drafts WHERE recurring_invoice_id = " . intval($recurring_invoice_id))) === 1;
}

/** Why the invoices it makes are kept as drafts, or '' when they are emailed (the page's Sending line). */
function mitRecurringDraftWhy($recurring_invoice_id) {
    if (mitRecurringKeptDraft($recurring_invoice_id)) {
        return 'Set to keep each invoice as a draft to check (Edit)';
    }
    if (function_exists('mitQboHandlesInvoiceMail') && mitQboHandlesInvoiceMail()) {
        return 'QuickBooks is connected - invoices are approved and sent from QuickBooks';
    }
    return '';
}

/** "Each invoice" in the recurring invoice's New / Edit window. */
function mitRecurringDraftField($recurring_invoice_id) {
    if (!mitRecurringDraftsReady()) {
        return '';
    }
    $kept = $recurring_invoice_id && mitRecurringKeptDraft($recurring_invoice_id);
    $qbo = function_exists('mitQboHandlesInvoiceMail') && mitQboHandlesInvoiceMail();
    return '<div class="col-sm-6" data-mit-recurring-draft>'
        . '<input type="hidden" name="mit_keep_draft_present" value="1">'
        . '<label class="form-label">Each invoice</label>'
        . '<div class="input-group"><span class="input-group-text"><i class="fas fa-fw fa-paper-plane"></i></span>'
        . '<select class="form-select" name="mit_keep_draft">'
        . '<option value="0"' . ($kept ? '' : ' selected') . '>Emailed to the client as it is made</option>'
        . '<option value="1"' . ($kept ? ' selected' : '') . '>Kept as a draft to check</option>'
        . '</select></div>'
        . ($qbo ? '<div class="form-text">QuickBooks is connected, so every invoice is kept for approval and sent from QuickBooks either way.</div>' : '')
        . '</div>';
}

/** Saves the choice when the window posted it. Returns the change for the history line, or ''. */
function mitRecurringDraftSave($recurring_invoice_id, array $post) {
    global $mysqli;
    $recurring_invoice_id = intval($recurring_invoice_id);
    if (!$recurring_invoice_id || empty($post['mit_keep_draft_present']) || !mitRecurringDraftsReady()) {
        return '';
    }
    $want = !empty($post['mit_keep_draft']);
    if ($want === mitRecurringKeptDraft($recurring_invoice_id)) {
        return '';
    }
    if ($want) {
        mysqli_query($mysqli, "INSERT IGNORE INTO mit_recurring_invoice_drafts SET recurring_invoice_id = $recurring_invoice_id, set_by = " . intval($GLOBALS['session_user_id'] ?? 0));
    } else {
        mysqli_query($mysqli, "DELETE FROM mit_recurring_invoice_drafts WHERE recurring_invoice_id = $recurring_invoice_id");
    }
    $line = $want ? 'Each invoice kept as a draft to check' : 'Each invoice emailed as it is made';
    mysqli_query($mysqli, "INSERT INTO history SET history_status = 'Active', history_description = '" . escapeSql($line) . "', history_recurring_invoice_id = $recurring_invoice_id");
    return $line;
}
