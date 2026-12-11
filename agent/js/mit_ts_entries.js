/*
 * Mountaineer IT - fix a ticket note's times from the timesheet day panel (functions/mit_ts_entries.php). ITFlow's day panel
 * (agent/js/timesheet.js entriesHtml) draws each entry's times through window.mitTsEntryWhen; an entry the agent may change
 * gets a link that opens a small form under it - Start / End, and "After the one before" (start = the previous entry's end,
 * same length). Saved to agent/mit_ts_entries_ajax.php, then ITFlow's panel redraws the day (window.mitTsDayApply).
 */
(function () {
    'use strict';

    const dataEl = document.getElementById('timesheetData');
    if (!dataEl) {
        return;
    }
    const D = JSON.parse(dataEl.textContent);

    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    }
    function toMinutes(t) {
        const m = /^(\d{1,2}):(\d{2})$/.exec(t || '');
        return m ? Number(m[1]) * 60 + Number(m[2]) : null;
    }
    function toClock(n) {
        n = ((n % 1440) + 1440) % 1440;
        return String(Math.floor(n / 60)).padStart(2, '0') + ':' + String(n % 60).padStart(2, '0');
    }

    window.mitTsEntryWhen = function (e, when, date) {
        const attrs = ' data-mit-when data-date="' + esc(date) + '" data-start="' + esc(e.start || '') + '" data-end="' + esc(e.end || '') + '" data-minutes="' + Number(e.minutes || 0) + '"';
        if (!e.editable || !e.reply_id) {
            return '<span' + attrs + '>' + when + '</span>';
        }
        return '<a href="#" class="link-body-emphasis" title="Change the times"' + attrs + ' data-mit-entry-edit>' + when + ' <i class="fas fa-pen fa-xs text-body-tertiary"></i></a>';
    };

    function closeForms() {
        document.querySelectorAll('[data-mit-entry-form]').forEach((el) => el.remove());
    }

    function openForm(link) {
        closeForms();
        const li = link.closest('[data-mit-entry]');
        const prev = li.previousElementSibling && li.previousElementSibling.querySelector('[data-mit-when]');
        const prevEnd = prev && prev.dataset.end ? prev.dataset.end : '';
        const form = document.createElement('li');
        form.dataset.mitEntryForm = li.dataset.mitEntry;
        form.className = 'py-2 border-bottom';
        form.innerHTML = '<div class="d-flex flex-wrap gap-2 align-items-end">'
            + '<div><label class="form-label small mb-1">Start</label><input type="time" step="60" class="form-control form-control-sm" data-mit-entry-from value="' + esc(link.dataset.start) + '"></div>'
            + '<div><label class="form-label small mb-1">End</label><input type="time" step="60" class="form-control form-control-sm" data-mit-entry-to value="' + esc(link.dataset.end) + '"></div>'
            + '<button type="button" class="btn btn-sm btn-primary" data-mit-entry-save>Save</button>'
            + '<button type="button" class="btn btn-sm btn-light" data-mit-entry-cancel>Cancel</button>'
            + '</div>'
            + (prevEnd ? '<button type="button" class="btn btn-sm btn-link px-0" data-mit-entry-after>After the one before <span class="text-body-secondary">(from ' + esc(prevEnd) + ')</span></button>' : '')
            + '<div class="small text-danger mt-1" data-mit-entry-error></div>';
        li.after(form);
        const from = form.querySelector('[data-mit-entry-from]');
        const to = form.querySelector('[data-mit-entry-to]');
        from.focus();
        form.addEventListener('click', function (ev) {
            if (ev.target.closest('[data-mit-entry-cancel]')) {
                form.remove();
            } else if (ev.target.closest('[data-mit-entry-after]')) {
                // Start where the one before ended, the same length as this note
                const start = toMinutes(prevEnd);
                const length = Number(link.dataset.minutes) || Math.max(0, (toMinutes(link.dataset.end) - toMinutes(link.dataset.start) + 1440) % 1440);
                from.value = toClock(start);
                to.value = toClock(start + length);
            } else if (ev.target.closest('[data-mit-entry-save]')) {
                save(link, form, from.value, to.value);
            }
        });
        form.addEventListener('keydown', function (ev) {
            if (ev.key === 'Enter') {
                ev.preventDefault();
                save(link, form, from.value, to.value);
            } else if (ev.key === 'Escape') {
                ev.stopPropagation();
                form.remove();
            }
        });
    }

    function save(link, form, from, to) {
        const error = form.querySelector('[data-mit-entry-error]');
        if (!from || !to) {
            error.textContent = 'Type a start and an end.';
            return;
        }
        const date = link.dataset.date;
        const body = new URLSearchParams();
        body.append('csrf_token', D.csrf);
        body.append('user_id', D.user_id);
        body.append('start', D.start);
        body.append('date', date);
        body.append('reply_id', form.dataset.mitEntryForm);
        body.append('from', from);
        body.append('to', to);
        form.querySelectorAll('button').forEach((b) => { b.disabled = true; });
        itflowPost('mit_ts_entries_ajax.php', body, function (text) {
            let r;
            try {
                r = JSON.parse(text);
            } catch (e) {
                r = { error: 'Could not save - reload the page' };
            }
            if (r.error || !r.ok) {
                error.textContent = r.error || r.message;
                form.querySelectorAll('button').forEach((b) => { b.disabled = false; });
                return;
            }
            if (window.mitTsDayApply) {
                window.mitTsDayApply(date, r);
            } else {
                location.reload();
            }
        }, function () {
            error.textContent = 'Could not save - check your connection.';
            form.querySelectorAll('button').forEach((b) => { b.disabled = false; });
        });
    }

    document.addEventListener('click', function (ev) {
        const link = ev.target.closest('[data-mit-entry-edit]');
        if (link) {
            ev.preventDefault();
            openForm(link);
        }
    });
})();
