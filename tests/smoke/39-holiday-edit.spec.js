// Changing a closure day on Admin > SLAs (functions/mit_holidays.php - ITFlow has add / remove only): the pencil beside a day opens our window,
// a new name and date are saved, and the page says so. The timesheet side is in tests/scenarios/scenario-holiday-edit.php.
const { test, expect } = require('@playwright/test');
const { watch, expectClean, visit, submit, flash } = require('./helpers');
const db = require('./mitdb');

const NAME = 'Smoke 39 closure';

test('a closure day can be renamed and moved from Admin > SLAs', async ({ page }) => {
    const errors = watch(page);
    db.exec(`DELETE FROM business_holidays WHERE holiday_name LIKE ${db.q(NAME + '%')}`);
    const id = db.insert(`INSERT INTO business_holidays SET holiday_date = '2099-04-14', holiday_name = ${db.q(NAME)}`);
    try {
        await visit(page, `admin/sla.php?show=days&q=${encodeURIComponent(NAME)}`, errors);
        const pen = page.locator(`[data-mit-holiday-edit="${id}"]`);
        await expect(pen).toBeVisible();
        await pen.click();
        const modal = page.locator('.modal.show').last();
        await modal.locator('[data-mit-holiday-form]').waitFor();
        await modal.locator('input[name="holiday_name"]').fill(NAME + ' moved');
        await modal.locator('input[name="holiday_date"]').fill('2099-04-15');
        await submit(modal, 'mit_holiday_save');
        expect(await flash(page)).toContain('Closure day saved');
        expect(db.one(`SELECT holiday_date, holiday_name FROM business_holidays WHERE holiday_id = ${id}`))
            .toEqual({ holiday_date: '2099-04-15', holiday_name: NAME + ' moved' });
        await expectClean(page, errors);
    } finally {
        db.exec(`DELETE FROM business_holidays WHERE holiday_name LIKE ${db.q(NAME + '%')}`);
    }
});
