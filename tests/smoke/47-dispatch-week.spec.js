// Dispatch's Week view by time (agent/js/mit_dispatch_week.js, through one line in ITFlow's renderWeek in agent/js/dispatch.js): each agent's day
// is a time strip; while a ticket is dragged a line and its time follow the pointer, and resting on a day opens the magnifier beside it. A queue
// ticket dropped in the magnifier at 2:30pm opens ITFlow's Schedule window for that agent at that time and books it there; a booking dragged
// along another agent's strip is moved to that agent and the time under the pointer; dropped on the queue it comes off the schedule.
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
    await expect(page.locator('[data-mit-week]'), 'the week drawn as time strips').toHaveCount(1, { timeout: 10000 });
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
    await expect(strip.locator('[data-mit-week-mark]'), 'a line and the time follow the pointer over the strip').toHaveCount(1);
    await expect(strip.locator('[data-mit-week-mark] span')).toContainText(/^Wed \d+:\d\d(am|pm)$/);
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
    await expect(stripOf(page, techId, day).locator('.mit-wk-block'), 'drawn on the agent\'s strip').toHaveCount(1, { timeout: 10000 });
    await expectClean(page, errors);
});

test('Week view: a booking dragged along another agent\'s strip moves to that agent and time; dropped on the queue it comes off', async ({ page }) => {
    const errors = watch(page);
    const ticket = made.tickets[0];
    await openWeek(page);
    const block = stripOf(page, techId, day).locator('.mit-wk-block.is-movable');
    await expect(block).toHaveCount(1);
    // Onto the admin's Thursday, at the strip's own 10:00 - worked out from the window the strips show
    const target = await page.evaluate(({ agent, date }) => {
        const strip = document.querySelector(`[data-mit-week-strip][data-agent="${agent}"][data-date="${date}"]`);
        strip.scrollIntoView({ block: 'nearest', inline: 'nearest' });
        const ruler = strip.closest('table').querySelector('thead .mit-wk-ruler');
        const labels = [...ruler.querySelectorAll('span')].map((s) => ({ text: s.textContent.trim(), left: parseFloat(s.style.left) }));
        const r = strip.getBoundingClientRect();
        return { r: { x: r.x, y: r.y, w: r.width, h: r.height }, labels };
    }, { agent: 1, date: day2 });
    // Two ruler labels give the scale: minutes per percent
    const toMin = (t) => { const m = /^(\d+)([ap])$/i.exec(t); let h = Number(m[1]) % 12; if (m[2].toLowerCase() === 'p') { h += 12; } return h * 60; };
    const [l1, l2] = target.labels;
    const perPct = (toMin(l2.text) - toMin(l1.text)) / (l2.left - l1.left);
    const pct = l1.left + (600 - toMin(l1.text)) / perPct;
    const b = await block.boundingBox();
    await page.mouse.move(b.x + b.width / 2, b.y + b.height / 2);
    await page.mouse.down();
    await page.mouse.move(b.x + 15, b.y + 25, { steps: 5 });
    await page.mouse.move(target.r.x + target.r.w * pct / 100 + 1, target.r.y + target.r.h / 2, { steps: 8 });
    await expect(stripOf(page, 1, day2).locator('[data-mit-week-mark] span')).toHaveText(/^Thu (10:00am|9:45am|10:15am)$/);
    const shown = await stripOf(page, 1, day2).locator('[data-mit-week-mark] span').innerText();
    await page.mouse.up();
    const modal = page.locator('#dispatchScheduleModal');
    await expect(modal).toBeVisible();
    expect(await modal.locator('[name=agent_id]').inputValue(), 'the new agent').toBe('1');
    const toHm = (t) => { const m = /(\d+):(\d\d)(am|pm)/.exec(t); let h = Number(m[1]) % 12; if (m[3] === 'pm') { h += 12; } return `${pad(h)}:${m[2]}`; };
    expect(await modal.locator('[name=start]').inputValue(), 'the time shown while dragging').toBe(`${day2}T${toHm(shown)}`);
    await expect(modal.locator('#mitDTitle')).toBeVisible({ timeout: 10000 });
    await modal.locator('[data-mit-notify] input[type=checkbox][data-who]').evaluateAll((ticks) => ticks.forEach((t) => { t.checked = false; }));
    await modal.locator('button[type=submit]').click();
    await expect(modal).toBeHidden({ timeout: 15000 });
    expect(sql(`SELECT ticket_assigned_to, ticket_schedule FROM tickets WHERE ticket_id = ${ticket}`)[0], 'moved')
        .toEqual({ ticket_assigned_to: '1', ticket_schedule: `${day2} ${toHm(shown)}:00` });

    // Back onto the queue: off the schedule
    const moved = stripOf(page, 1, day2).locator(`.mit-wk-block[data-ticket="${ticket}"]`);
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
