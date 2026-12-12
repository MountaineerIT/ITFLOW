<?php

/*
 * Mountaineer IT - a 3CX system's CRM template as a file (functions/mit_phone_3cx.php), from its Setup window.
 * The template holds the system's key, so it is admin only (this folder) and audit-logged.
 */

defined('FROM_POST_HANDLER') || die("Direct file access is not allowed");

if (isset($_GET['mit_3cx_template'])) {

    validateCSRFToken();

    $system = phoneSystemRow($_GET['mit_3cx_template']);
    if (!mitPhone3cxIs($system)) {
        flashAlert('That 3CX system no longer exists.', 'error');
        redirect('phone_systems.php');
    }
    logAudit("Phone System", "Download", "$session_name downloaded the 3CX template of " . escapeSql(phoneSystemName($system)), 0, intval($system['phone_system_id']));
    header('Content-Type: application/xml; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . mitPhone3cxTemplateFileName($system) . '"');
    header('Cache-Control: no-store');
    echo mitPhone3cxTemplate($system);
    exit;

}
