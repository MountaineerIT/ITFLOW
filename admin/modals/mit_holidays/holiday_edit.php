<?php

/*
 * Mountaineer IT - change a closure day's date or name (Admin > SLAs, functions/mit_holidays.php).
 */

require_once '../../includes/modal_header.php';

$holiday = mitHoliday(intval($_GET['id'] ?? 0));
if (!$holiday) {
    exit(json_encode(['error' => 'That closure day no longer exists.']));
}

ob_start();
?>

<div class="modal-header bg-dark">
    <h5 class="modal-title"><i class="fas fa-fw fa-calendar-times me-2"></i>Closure Day</h5>
    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<form action="post.php" method="post" autocomplete="off" data-mit-holiday-form>
    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
    <input type="hidden" name="holiday_id" value="<?= intval($holiday['holiday_id']) ?>">

    <div class="modal-body">
        <div class="mb-3">
            <label class="form-label">Date <strong class="text-danger">*</strong></label>
            <div class="input-group">
                <span class="input-group-text"><i class="fas fa-fw fa-calendar-day"></i></span>
                <input type="date" class="form-control" name="holiday_date" value="<?= escapeHtml($holiday['holiday_date']) ?>" required>
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label">Name <strong class="text-danger">*</strong></label>
            <div class="input-group">
                <span class="input-group-text"><i class="fas fa-fw fa-tag"></i></span>
                <input type="text" class="form-control" name="holiday_name" maxlength="200" value="<?= escapeHtml($holiday['holiday_name']) ?>" required>
            </div>
        </div>

        <div class="small text-secondary"><i class="fas fa-fw fa-stopwatch me-1"></i>Moving it works the targets out again on every ticket with an SLA that isn't closed yet.
            Hours filled in for it on open timesheets move with it; submitted and approved ones are left as they are.</div>
    </div>
    <div class="modal-footer">
        <button type="submit" name="mit_holiday_save" class="btn btn-primary fw-bold"><i class="fas fa-check me-2"></i>Save</button>
        <button type="button" class="btn btn-light" data-bs-dismiss="modal"><i class="fas fa-times me-2"></i>Cancel</button>
    </div>
</form>

<?php
require_once '../../../includes/modal_footer.php';
