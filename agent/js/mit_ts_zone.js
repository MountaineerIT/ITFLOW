/*
 * Mountaineer IT - the timesheet's time zone check (functions/mit_ts_employment.php mitTsZoneNotice): when this computer's clock is on another
 * zone than the person's account, say so - their timesheet's "today" goes by the account's zone, so days still to come there can't take times yet -
 * and offer to use this computer's zone (agent/mit_ts_zone_ajax.php, ITFlow's timezoneSave).
 */
(function () {
    'use strict';
    const box = document.querySelector('[data-mit-ts-zone-check]');
    if (!box) {
        return;
    }
    let here = '';
    try {
        here = Intl.DateTimeFormat().resolvedOptions().timeZone || '';
    } catch (e) {
        return;
    }
    const zone = box.dataset.zone;
    const clock = function (z) {
        return new Intl.DateTimeFormat('en-CA', { timeZone: z, year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit', hourCycle: 'h23' }).format(new Date());
    };
    const day = function (z) {
        return new Intl.DateTimeFormat(undefined, { timeZone: z, weekday: 'long', month: 'short', day: 'numeric' }).format(new Date());
    };
    try {
        if (!here || here === zone || clock(here) === clock(zone)) {
            return;
        }
    } catch (e) {
        return;
    }
    const name = here.replace(/_/g, ' ');
    box.querySelector('[data-mit-ts-zone-text]').textContent = 'This computer is on ' + name + ' time (' + day(here) + '), but your timesheet goes by '
        + box.dataset.zoneName + ' (' + day(zone) + ') - a day that hasn\'t come there yet can\'t take your times.';
    const button = box.querySelector('[data-mit-ts-zone-use]');
    button.textContent = 'Use ' + name;
    button.addEventListener('click', function () {
        button.disabled = true;
        const body = new URLSearchParams({ csrf_token: box.dataset.csrf, timezone: here });
        fetch('/agent/mit_ts_zone_ajax.php', { method: 'POST', body: body, credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (j) {
                if (j && j.ok) {
                    window.location.reload();
                } else {
                    button.disabled = false;
                    box.querySelector('[data-mit-ts-zone-text]').textContent = (j && j.error) || 'Could not change it - set it in Preferences.';
                }
            })
            .catch(function () { button.disabled = false; });
    });
    box.hidden = false;
})();
