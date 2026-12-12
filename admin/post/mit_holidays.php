<?php

/*
 * Mountaineer IT - change a closure day (Admin > SLAs, functions/mit_holidays.php).
 */

defined('FROM_POST_HANDLER') || die("Direct file access is not allowed");

if (isset($_POST['mit_holiday_save'])) {

    validateCSRFToken();

    [$ok, $message] = mitHolidaySave(intval($_POST['holiday_id'] ?? 0), $_POST['holiday_date'] ?? '', $_POST['holiday_name'] ?? '');

    flashAlert(escapeHtml($message), $ok ? 'success' : 'error');

    redirect();

}
