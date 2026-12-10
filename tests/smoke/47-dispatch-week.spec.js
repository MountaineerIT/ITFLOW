// Dispatch's Week view with a magnifier (agent/js/mit_dispatch_week.js, through one line in ITFlow's renderWeek in agent/js/dispatch.js): the week
// looks as ITFlow draws it (chips per agent per day); while a ticket is dragged the day under the pointer is outlined, and resting on it opens the
// magnifier beside it - a time grid of that day where a line and the time follow the pointer. A queue ticket dropped in the magnifier at 2:30pm
// opens ITFlow's Schedule window for that agent at that time and books it there; a booking dropped on another agent's day itself keeps its time
// (ITFlow's rule); dropped on the queue it comes off the schedule.
const { test, expect } = require('@playwright/test');
const { watch, expectClean } = require('./helpers');
const { sql, one, deleteTickets, makeTicket } = require('./t2db');
const { dispatchState } = require('./dispatch');

test.describe.configure({ mode: 'serial' });

const tag = `ZZwk${Date.now() % 1000000}`;
const techEmail = process.env.ITFLOW_TECH_EMAIL || 'tech@test.test';
const techId = Number(one(`SELECT user_id FROM users WHERE user_email = '${techEmail}'`));
const made = { tickets: [], restore: null };

const pad = (n) => String(n).padStart(2, '0');
const ymdOf = (d) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
// A Wednesday a couple of weeks away - inside one week whatever the first day of the week is
const wed = new Date();
wed.setDate(wed.getDate() + 14 + ((3 - wed.getDay() + 7) % 7));
const day = ymdOf(wed);
const thu = new Date(wed.getTime());
thu.setDate(thu.getDate() + 1);
const day2 = ymdOf(thu);

test.beforeAll(() => {
    made.restore = dispatchState(1);
    // The week view, every agent, weekends on
    const state = JSON.parse(one('SELECT user_config_calendar_state FROM user_settings WHERE user_id = 1') || '{}');
    state.dispatch = { view: 'week', hidden: [], weekends: true };
    sql(`UPDATE user_settings SET user_config_calendar_state = '${JSON.stringify(state).replace(/'/g, "\\'")}' WHERE user_id = 1`);
});

test.afterAll(() => {
    deleteTickets(made.tickets);
    if (made.restore) {
        made.restore();
    }
});

async function openWeek(page) {
    await page.goto(`agent/dispatch.php?date=${day}`);
    await expect(page.locator('[data-mit-week]'), 'the week drawn by our code').toHaveCount(1, { timeout: 10000 });
    await expect(page.locator('[data-mit-week].itflow-dispatch-week'), 'in ITFlow\'s own look').toHaveCount(1);
    await page.waitForLoadState('networkidle');
}
const stripOf = (page, agent, date) => page.locator(`[data-mit-week-strip][data-agent="${agent}"][data-date="${date}"]`);

test('Week view: a queue ticket dropped in the magnifier at 2:30pm is booked for that agent at that time', async ({ page }) => {
    const errors = watch(page);
    const ticket = makeTicket({ subject: `${tag} queue`, client: 1, assigned: 0, contact: 3 });
    made.tickets.push(ticket);
    await openWeek(page);
    await page.locator('[data-dispatch-filter="q"]').fill(tag);
    await page.locator('[data-dispatch-filter="q"]').dispatchEvent('input');
    await page.locator('[data-dispatch-tab="unassigned"]').click();
    const card = page.locator(`.itflow-dispatch-item[data-ticket="${ticket}"]`);
    await expect(card).toHaveCount(1, { timeout: 10000 });
    await page.waitForTimeout(500);

    const strip = stripOf(page, techId, day);
    await strip.scrollIntoViewIfNeeded();
    const from = await card.boundingBox();
    await page.mouse.move(from.x + 20, from.y + 10);
    await page.mouse.down();
    await page.mouse.move(from.x + 40, from.y + 30, { steps: 5 });
    const s = await strip.boundingBox();
    await page.mouse.move(s.x + s.width / 2, s.y + s.height / 2, { steps: 15 });
    await expect(strip, 'the day under the pointer is outlined').toHaveClass(/mit-wk-over/);
    const mag = page.locator('[data-mit-week-mag]');
    await expect(mag, 'resting on the day opens the magnifier').toBeVisible();
    await expect(mag.locator('.mit-wk-mag-head')).toContainText(wed.toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric' }));
    // 2:30pm in the magnifier - the row's place from its own scale
    const at = await page.evaluate(() => {
        const grid = document.querySelector('[data-mit-week-mag] .mit-wk-mag-grid');
        const rows = [...grid.querySelectorAll('.mit-wk-mag-row')];
        const two = rows.find((r) => /^2:00pm$/.test(r.textContent.trim()));
        const r = two.getBoundingClientRect();
        const g = grid.getBoundingClientRect();
        const ppm = (rows[1].getBoundingClientRect().top - rows[0].getBoundingClientRect().top) / 30;
        return { x: g.left + g.width * 0.6, y: r.top + 30 * ppm + 2 };
    });
    await page.mouse.move(at.x, at.y, { steps: 10 });
    await expect(mag.locator('.mit-wk-mark span')).toHaveText('Wed 2:30pm');
    await page.mouse.up();
    await expect(mag, 'the magnifier closes on the drop').toBeHidden();

    const modal = page.locator('#dispatchScheduleModal');
    await expect(modal, 'ITFlow\'s Schedule window').toBeVisible();
    expect(await modal.locator('[name=agent_id]').inputValue(), 'the agent dropped on').toBe(String(techId));
    expect(await modal.locator('[name=start]').inputValue(), 'the time picked in the magnifier').toBe(`${day}T14:30`);
    await expect(modal.locator('#mitDTitle')).toBeVisible({ timeout: 10000 });
    await modal.locator('[data-mit-notify] input[type=checkbox][data-who]').evaluateAll((ticks) => ticks.forEach((t) => { t.checked = false; }));
    await modal.locator('button[type=submit]').click();
    await expect(modal).toBeHidden({ timeout: 15000 });
    expect(sql(`SELECT ticket_assigned_to, ticket_schedule FROM tickets WHERE ticket_id = ${ticket}`)[0], 'booked there')
        .toEqual({ ticket_assigned_to: String(techId), ticket_schedule: `${day} 14:30:00` });
    await expect(stripOf(page, techId, day).locator(`.itflow-dispatch-chip[data-ticket="${ticket}"]`), 'drawn on the agent\'s day').toHaveCount(1, { timeout: 10000 });
    await expectClean(page, errors);
});

test('Week view: a booking dropped on another agent\'s day keeps its time; dropped on the queue it comes off', async ({ page }) => {
    const errors = watch(page);
    const ticket = made.tickets[0];
    await openWeek(page);
    const chip = stripOf(page, techId, day).locator(`.itflow-dispatch-chip.is-movable[data-ticket="${ticket}"]`);
    await expect(chip).toHaveCount(1);
    const target = stripOf(page, 1, day2);
    await target.scrollIntoViewIfNeeded();
    const b = await chip.boundingBox();
    const t = await target.boundingBox();
    await page.mouse.move(b.x + b.width / 2, b.y + b.height / 2);
    await page.mouse.down();
    await page.mouse.move(b.x + 15, b.y + 25, { steps: 5 });
    await page.mouse.move(t.x + t.width / 2, t.y + t.height / 2, { steps: 8 });
    await page.mouse.up(); // straight away - before the magnifier opens
    const modal = page.locator('#dispatchScheduleModal');
    await expect(modal).toBeVisible();
    expect(await modal.locator('[name=agent_id]').inputValue(), 'the new agent').toBe('1');
    expect(await modal.locator('[name=start]').inputValue(), 'the new day, the same time').toBe(`${day2}T14:30`);
    await expect(modal.locator('#mitDTitle')).toBeVisible({ timeout: 10000 });
    await modal.locator('[data-mit-notify] input[type=checkbox][data-who]').evaluateAll((ticks) => ticks.forEach((t) => { t.checked = false; }));
    await modal.locator('button[type=submit]').click();
    await expect(modal).toBeHidden({ timeout: 15000 });
    expect(sql(`SELECT ticket_assigned_to, ticket_schedule FROM tickets WHERE ticket_id = ${ticket}`)[0], 'moved')
        .toEqual({ ticket_assigned_to: '1', ticket_schedule: `${day2} 14:30:00` });

    // Back onto the queue: off the schedule
    const moved = stripOf(page, 1, day2).locator(`.itflow-dispatch-chip[data-ticket="${ticket}"]`);
    await expect(moved).toHaveCount(1, { timeout: 10000 });
    const m = await moved.boundingBox();
    const q = await page.locator('[data-dispatch-queue]').boundingBox();
    await page.mouse.move(m.x + m.width / 2, m.y + m.height / 2);
    await page.mouse.down();
    await page.mouse.move(m.x + 10, m.y + 20, { steps: 5 });
    await page.mouse.move(q.x + q.width / 2, q.y + Math.min(60, q.height / 2), { steps: 15 });
    await page.mouse.up();
    const confirm = page.locator('.modal.show [data-dispatch-confirm-ok]');
    await expect(confirm, 'asked before taking it off').toBeVisible();
    await confirm.click();
    await expect.poll(() => one(`SELECT ticket_schedule FROM tickets WHERE ticket_id = ${ticket}`), { timeout: 10000 }).toBeNull();
    await expectClean(page, errors);
});
