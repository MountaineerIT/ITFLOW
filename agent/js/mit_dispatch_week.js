/*
 * Mountaineer IT - Dispatch's Week view by time (the user's request, Dec 9: the week of lists couldn't say when; the user chose "both").
 * ITFlow's renderWeek() (agent/js/dispatch.js) hands the week to window.itflowDispatchWeek(ctx) - one guarded line there - and we draw:
 *  - a time strip per agent per day: the working hours left to right (widened to every booking of the week), bookings as blocks at their
 *    time and length in lanes when they overlap, hour lines, all-day items as a thin bar on top;
 *  - while a ticket or a booking is dragged (from the queue or the board): a line and the time ("Tue 10:30", 15-minute steps) follow the
 *    pointer over the strips, with a shaded block as long as the booking;
 *  - the magnifier: rest on someone's day for a moment while dragging and a larger copy of it opens beside it - a time grid like the Day
 *    view - to drop on an exact time; it stays while the pointer is on it and follows to the next day rested on.
 * Dropping books through ITFlow's own Schedule window (ctx.schedule) at that time and agent; a calendar entry moves through ctx.moveEvent;
 * a booking dropped on the queue is taken off (ctx.unbook), as before. No server changes.
 */
(function () {
    'use strict';

    const SNAP = 15;
    const MAG_DELAY = 300;

    let ctx = null;          // what ITFlow's renderWeek passed this time
    let windowStart = 480;   // minutes of the day the strips start / end at
    let windowEnd = 1020;
    let drag = null;         // {minutes, fromQueue, el} while something is dragged
    let pointer = {x: 0, y: 0};
    let mag = null;          // the magnifier element
    let magCell = null;      // the strip it shows
    let magTimer = null;
    let magPpm = 1;          // pixels per minute in the magnifier
    let styled = false;

    function pad(n) {
        return String(n).padStart(2, '0');
    }
    function minutesOf(text) {
        const m = /[ T](\d{2}):(\d{2})/.exec(String(text || ''));
        return m ? Number(m[1]) * 60 + Number(m[2]) : null;
    }
    function clock(minutes) {
        const h = Math.floor(minutes / 60) % 24;
        const m = minutes % 60;
        return (h % 12 || 12) + ':' + pad(m) + (h < 12 ? 'am' : 'pm');
    }
    function hourLabel(minutes) {
        const h = Math.floor(minutes / 60) % 24;
        return (h % 12 || 12) + (h < 12 ? 'a' : 'p');
    }
    function snap(minutes) {
        return Math.max(windowStart, Math.min(windowEnd - SNAP, Math.round(minutes / SNAP) * SNAP));
    }
    function within(rect, x, y) {
        return x >= rect.left && x <= rect.right && y >= rect.top && y <= rect.bottom;
    }

    function addStyle() {
        if (styled) {
            return;
        }
        styled = true;
        const style = document.createElement('style');
        style.textContent = ''
            + '.mit-wk { table-layout: fixed; min-width: 52rem; }'
            + '.mit-wk thead th { background: var(--bs-tertiary-bg); }'
            + '.mit-wk .mit-wk-agent { width: 10rem; vertical-align: middle; }'
            + '.mit-wk .mit-wk-day { padding: 0 !important; vertical-align: top; }'
            + '.mit-wk-ruler { position: relative; height: 1rem; margin: 0 .15rem; font-size: .65rem; font-weight: 400; color: var(--bs-secondary-color); }'
            + '.mit-wk-ruler span { position: absolute; transform: translateX(-50%); }'
            + '.mit-wk-strip { position: relative; height: 3.6rem; margin: 0; overflow: hidden;'
            + ' background-image: linear-gradient(to right, var(--bs-border-color-translucent) 1px, transparent 1px); }'
            + '.mit-wk-day.is-off .mit-wk-strip { background-color: var(--bs-tertiary-bg); }'
            + '.mit-wk-day.is-today .mit-wk-strip { background-color: rgba(var(--bs-primary-rgb), .05); }'
            + '.mit-wk-block { position: absolute; border-radius: .2rem; color: #fff; font-size: .65rem; line-height: 1.2; padding: 0 .2rem;'
            + ' overflow: hidden; white-space: nowrap; text-overflow: ellipsis; cursor: pointer; box-shadow: inset 0 0 0 1px rgba(0,0,0,.15); }'
            + '.mit-wk-block.is-movable { cursor: grab; }'
            + '.mit-wk-block.is-onsite { border-top: 3px solid #ff9f1a; }'
            + '.mit-wk-block[data-kind="helper"] { background-image: repeating-linear-gradient(135deg, rgba(255,255,255,.18) 0 4px, transparent 4px 8px); }'
            + '.mit-wk-block[data-kind="outlook_busy"], .mit-wk-block[data-kind="holiday"] { opacity: .75; }'
            + '.mit-wk-allday { position: absolute; left: 0; right: 0; top: 0; height: 4px; }'
            + '.mit-wk-mark { position: absolute; top: 0; bottom: 0; pointer-events: none; z-index: 3;'
            + ' background: rgba(var(--bs-primary-rgb), .22); border-left: 2px solid var(--bs-primary); }'
            + '.mit-wk-mark span { position: absolute; top: 1px; left: 2px; font-size: .65rem; font-weight: 600; padding: 0 .25rem; border-radius: .2rem;'
            + ' background: var(--bs-primary); color: #fff; white-space: nowrap; }'
            + '.mit-wk-mag { position: fixed; z-index: 1080; width: 17rem; background: var(--bs-body-bg); border: 1px solid var(--bs-border-color);'
            + ' border-radius: .5rem; box-shadow: 0 .75rem 2rem rgba(0,0,0,.25); overflow: hidden; }'
            + '.mit-wk-mag[hidden] { display: none; }'
            + '.mit-wk-mag-head { padding: .4rem .6rem; font-size: .8rem; font-weight: 600; background: var(--bs-tertiary-bg); border-bottom: 1px solid var(--bs-border-color); }'
            + '.mit-wk-mag-grid { position: relative; margin-left: 3rem; }'
            + '.mit-wk-mag-row { position: absolute; left: -3rem; right: 0; border-top: 1px solid var(--bs-border-color-translucent); font-size: .65rem; color: var(--bs-secondary-color); }'
            + '.mit-wk-mag-row span { position: absolute; left: .3rem; top: 1px; }'
            + '.mit-wk-mag .mit-wk-block { font-size: .7rem; white-space: normal; padding: .1rem .3rem; }'
            + '.mit-wk-mag .mit-wk-mark { top: auto; bottom: auto; left: 0; right: 0; border-left: 0; border-top: 2px solid var(--bs-primary); }'
            + '.mit-wk-mag .mit-wk-mark span { top: -1.1rem; left: auto; right: 2px; }'
            + '.mit-wk-legend { font-size: .75rem; }'
            // The card or block being dragged follows the pointer small and see-through, so the time beside it stays readable
            + '.sortable-fallback.itflow-dispatch-item, .sortable-fallback.mit-wk-block { opacity: .75 !important; max-width: 12rem; max-height: 2.4rem; overflow: hidden;'
            + ' font-size: .7rem; transform: translate(14px, 14px) !important; pointer-events: none; }';
        document.head.appendChild(style);
    }

    // The hours the strips show: the working day (8 - 5 when there is none, or it runs around the clock), widened to every timed item
    function workWindow(items, businessHours) {
        let start = 480;
        let end = 1020;
        if (businessHours && businessHours.startTime && businessHours.endTime && businessHours.startTime !== '00:00') {
            start = minutesOf('T' + businessHours.startTime);
            end = businessHours.endTime === '24:00' ? 1440 : minutesOf('T' + businessHours.endTime);
        }
        items.forEach(function (item) {
            if (item.allDay) {
                return;
            }
            const s = minutesOf(item.start);
            const e = minutesOf(item.end);
            if (s !== null) {
                start = Math.min(start, Math.floor(s / 60) * 60);
            }
            if (e !== null && String(item.end).substring(0, 10) === String(item.start).substring(0, 10)) {
                end = Math.max(end, Math.ceil(e / 60) * 60);
            }
        });
        return [Math.max(0, start), Math.min(1440, Math.max(end, start + 120))];
    }

    // Lanes for overlapping items: [item, lane, lanes]
    function lanes(list) {
        const ends = [];
        const placed = list.map(function (it) {
            let lane = ends.findIndex(function (end) {
                return end <= it.s;
            });
            if (lane === -1) {
                lane = ends.length;
                ends.push(it.e);
            } else {
                ends[lane] = it.e;
            }
            return {it: it, lane: lane};
        });
        return {placed: placed, count: Math.max(1, ends.length)};
    }

    function timed(items) {
        return items.filter(function (item) {
            return !item.allDay;
        }).map(function (item) {
            const s = minutesOf(item.start);
            let e = minutesOf(item.end);
            if (e === null || String(item.end).substring(0, 10) !== String(item.start).substring(0, 10)) {
                e = e === null ? s + 30 : 1440;
            }
            return {item: item, s: s, e: Math.max(e, s + 5)};
        }).sort(function (a, b) {
            return a.s - b.s;
        });
    }

    function blockAttrs(item) {
        const props = item.extendedProps || {};
        const minutes = item.allDay ? 0 : ctx.minutesBetween(item.start, item.end);
        return ' data-kind="' + ctx.esc(props.kind || '') + '" data-ticket="' + Number(props.ticket_id || 0) + '" data-event="' + Number(props.event_id || 0) + '"'
            + ' data-reference="' + ctx.esc(props.reference || '') + '" data-start="' + ctx.esc(String(item.start).substring(0, 16)) + '"'
            + ' data-all-day="' + (item.allDay ? 1 : 0) + '" data-minutes="' + minutes + '" data-onsite="' + (props.icon === 'fa-car' ? 1 : 0) + '"'
            + ' data-modal="' + ctx.esc(props.modal || '') + '" data-title="' + ctx.esc(item.title) + '"'
            + ' title="' + ctx.esc((item.allDay ? '' : clock(minutesOf(item.start)) + ' - ' + clock(minutesOf(item.end) || 0) + '  ') + item.title + (props.detail ? '\n' + props.detail : '')) + '"'
            + ' style="background-color: ' + ctx.esc(item.color || '#6c757d') + ';';
    }
    function blockClass(item) {
        const props = item.extendedProps || {};
        return 'mit-wk-block' + (item.editable ? ' is-movable' : '') + (props.icon === 'fa-car' ? ' is-onsite' : '');
    }

    // One agent's day as a strip
    function stripHtml(dayItems) {
        const span = windowEnd - windowStart;
        let html = '';
        dayItems.filter(function (item) { return item.allDay; }).forEach(function (item) {
            html += '<div class="' + blockClass(item) + ' mit-wk-allday"' + blockAttrs(item) + '"></div>';
        });
        const laid = lanes(timed(dayItems));
        const top = dayItems.some(function (item) { return item.allDay; }) ? 6 : 2;
        laid.placed.forEach(function (p) {
            const it = p.it;
            const s = Math.max(windowStart, Math.min(windowEnd, it.s));
            const e = Math.max(windowStart, Math.min(windowEnd, it.e));
            const left = (s - windowStart) / span * 100;
            const width = Math.max(1.5, (e - s) / span * 100);
            const props = it.item.extendedProps || {};
            // Narrow blocks: the ticket's number alone ("1043" for TCK-1043); the tooltip has the rest
            const label = props.reference ? String(props.reference).replace(/^[A-Za-z]+-/, '') : it.item.title;
            html += '<div class="' + blockClass(it.item) + '"' + blockAttrs(it.item)
                + ' left: ' + left.toFixed(2) + '%; width: ' + width.toFixed(2) + '%; top: calc(' + top + 'px + (100% - ' + (top + 2) + 'px) * ' + p.lane + ' / ' + laid.count + ');'
                + ' height: calc((100% - ' + (top + 2) + 'px) / ' + laid.count + ' - 1px);">' + ctx.esc(label) + '</div>';
        });
        return html;
    }

    function render(c) {
        ctx = c;
        addStyle();
        const board = ctx.board;
        board.innerHTML = '<div class="p-3 text-body-secondary small">Loading...</div>';
        ctx.loadItems().then(function (items) {
            const win = workWindow(items, ctx.businessHours);
            windowStart = win[0];
            windowEnd = win[1];
            const hours = (windowEnd - windowStart) / 60;
            const step = hours > 10 ? 3 : (hours > 6 ? 2 : 1);
            const now = ctx.ymd(ctx.today());
            let ruler = '';
            for (let m = Math.ceil(windowStart / 60) * 60; m < windowEnd; m += step * 60) {
                if (m > windowStart) {
                    ruler += '<span style="left: ' + ((m - windowStart) / (windowEnd - windowStart) * 100).toFixed(2) + '%">' + hourLabel(m) + '</span>';
                }
            }
            let html = '<div class="small text-body-secondary px-2 py-1 mit-wk-legend" data-mit-week-hint>' + (ctx.canEdit
                ? '<i class="fas fa-fw fa-search-plus me-1"></i>Drag a ticket over someone\'s day to pick a time - rest on a day for a moment to magnify it.'
                : 'Each day runs ' + clock(windowStart) + ' to ' + clock(windowEnd) + '.') + '</div>'
                + '<div class="table-responsive itflow-dispatch-week-wrap"><table class="table table-bordered table-sm mb-0 mit-wk" data-mit-week><thead><tr><th class="mit-wk-agent">Agent</th>';
            ctx.days.forEach(function (d) {
                html += '<th class="small text-center p-1' + (ctx.ymd(d) === now ? ' text-primary' : '') + '">'
                    + ctx.esc(d.toLocaleDateString('en-US', {weekday: 'short', month: 'short', day: 'numeric'})) + '<div class="mit-wk-ruler">' + ruler + '</div></th>';
            });
            html += '</tr></thead><tbody>';
            ctx.shownAgents().forEach(function (a) {
                let week = 0;
                items.forEach(function (item) {
                    if (Number(item.extendedProps.agent) === a.id && ['ticket', 'helper'].indexOf(item.extendedProps.kind) !== -1 && !item.allDay) {
                        week += ctx.minutesBetween(item.start, item.end);
                    }
                });
                const cells = ctx.days.map(function (d) {
                    const day = ctx.ymd(d);
                    const dayItems = items.filter(function (item) {
                        return Number(item.extendedProps.agent) === a.id && String(item.start).substring(0, 10) === day;
                    });
                    const off = ctx.businessHours && ctx.businessHours.daysOfWeek && ctx.businessHours.daysOfWeek.indexOf(d.getDay()) === -1;
                    return '<td class="mit-wk-day' + (off ? ' is-off' : '') + (day === now ? ' is-today' : '') + '"><div class="mit-wk-strip itflow-dispatch-cell-list" data-mit-week-strip'
                        + ' data-agent="' + a.id + '" data-agent-name="' + ctx.esc(a.name) + '" data-date="' + day + '" style="background-size: calc(100% / ' + hours + ') 100%">'
                        + stripHtml(dayItems) + '</div></td>';
                }).join('');
                html += '<tr><th class="small mit-wk-agent">' + ctx.dot(a.color) + ctx.esc(a.name)
                    + '<div class="fw-normal text-body-secondary">' + (week ? ctx.esc(ctx.lengthText(week)) + ' booked' : '') + '</div></th>' + cells + '</tr>';
            });
            board.innerHTML = html + '</tbody></table></div>';
            board.lastItems = items;

            board.querySelectorAll('[data-mit-week] .mit-wk-block').forEach(function (block) {
                block.addEventListener('click', function () {
                    if (block.dataset.modal) {
                        ctx.openModal(block.dataset.modal);
                    }
                });
            });
            if (!ctx.canEdit || typeof Sortable === 'undefined') {
                return;
            }
            board.querySelectorAll('[data-mit-week-strip]').forEach(function (strip) {
                ctx.sortables.push(Sortable.create(strip, {
                    group: {name: 'dispatch', pull: true, put: false},
                    draggable: '.mit-wk-block.is-movable',
                    sort: false,
                    forceFallback: true,
                    fallbackOnBody: true,
                    fallbackTolerance: 4,
                    onStart: function (evt) {
                        startDrag(evt.item, false);
                    },
                    onEnd: function (evt) {
                        finish(evt.item, false, Number(strip.dataset.agent));
                    }
                }));
            });
            // The queue gives to the board and takes bookings back off it
            ctx.sortables.push(Sortable.create(ctx.queueEl, {
                group: {name: 'dispatch', pull: 'clone', put: true},
                draggable: '.itflow-dispatch-item.is-movable',
                sort: false,
                forceFallback: true,
                fallbackOnBody: true,
                fallbackTolerance: 4,
                onStart: function (evt) {
                    startDrag(evt.item, true);
                },
                onEnd: function (evt) {
                    finish(evt.item, true, 0);
                },
                onAdd: function (evt) {
                    const el = evt.item;
                    el.remove();
                    if (el.dataset.kind === 'ticket') {
                        ctx.unbook({id: Number(el.dataset.ticket), reference: el.dataset.reference});
                    } else {
                        ctx.refreshBoard();
                    }
                }
            }));
        }).catch(function (error) {
            board.innerHTML = '<div class="p-3 text-danger small">' + ctx.esc(error.message) + '</div>';
        });
        return true;
    }

    // ---------- dragging ----------

    function startDrag(el, fromQueue) {
        let minutes = Number(el.dataset.minutes) || 0;
        if (fromQueue) {
            const ticket = ctx.ticketFromQueue(el);
            minutes = (ticket && ticket.minutes) || ctx.defaultMinutes;
        }
        drag = {el: el, fromQueue: fromQueue, minutes: minutes || ctx.defaultMinutes, allDay: el.dataset.allDay === '1'};
        ctx.queueEl.classList.toggle('is-drop-target', !fromQueue);
    }

    function strips() {
        return ctx && ctx.board ? Array.prototype.slice.call(ctx.board.querySelectorAll('[data-mit-week-strip]')) : [];
    }
    function stripAt(x, y) {
        return strips().find(function (strip) {
            return within(strip.getBoundingClientRect(), x, y);
        }) || null;
    }
    function inMag(x, y) {
        return mag && !mag.hidden && within(mag.getBoundingClientRect(), x, y);
    }

    // Where a drop here would book: {agent, date, minutes} or null
    function targetAt(x, y) {
        if (inMag(x, y)) {
            const grid = mag.querySelector('.mit-wk-mag-grid').getBoundingClientRect();
            return {strip: magCell, minutes: snap(windowStart + (y - grid.top) / magPpm), mag: true};
        }
        const strip = stripAt(x, y);
        if (!strip) {
            return null;
        }
        const rect = strip.getBoundingClientRect();
        return {strip: strip, minutes: snap(windowStart + (x - rect.left) / rect.width * (windowEnd - windowStart)), mag: false};
    }

    function clearMarks() {
        document.querySelectorAll('.mit-wk-mark').forEach(function (m) {
            m.remove();
        });
    }
    function mark(target) {
        clearMarks();
        if (!target || !drag) {
            return;
        }
        const length = drag.allDay ? 0 : Math.min(drag.minutes, windowEnd - target.minutes);
        const label = new Date(target.strip.dataset.date + 'T00:00').toLocaleDateString('en-US', {weekday: 'short'}) + ' ' + (drag.allDay ? 'all day' : clock(target.minutes));
        const strip = target.strip;
        const span = windowEnd - windowStart;
        const m = document.createElement('div');
        m.className = 'mit-wk-mark';
        m.dataset.mitWeekMark = '';
        m.style.left = ((target.minutes - windowStart) / span * 100) + '%';
        m.style.width = Math.max(.4, length / span * 100) + '%';
        m.innerHTML = '<span>' + label + '</span>';
        strip.appendChild(m);
        if (mag && !mag.hidden && magCell === strip) {
            const g = document.createElement('div');
            g.className = 'mit-wk-mark';
            g.style.top = ((target.minutes - windowStart) * magPpm) + 'px';
            g.style.height = Math.max(2, length * magPpm) + 'px';
            g.innerHTML = '<span>' + label + '</span>';
            mag.querySelector('.mit-wk-mag-grid').appendChild(g);
        }
    }

    // ---------- the magnifier ----------

    function openMag(strip) {
        if (!mag) {
            mag = document.createElement('div');
            mag.className = 'mit-wk-mag';
            mag.dataset.mitWeekMag = '';
            mag.hidden = true;
            document.body.appendChild(mag);
        }
        magCell = strip;
        const items = (ctx.board.lastItems || []).filter(function (item) {
            return Number(item.extendedProps.agent) === Number(strip.dataset.agent) && String(item.start).substring(0, 10) === strip.dataset.date;
        });
        const span = windowEnd - windowStart;
        const height = Math.max(240, Math.min(560, window.innerHeight - 140));
        magPpm = height / span;
        let grid = '';
        for (let m = Math.ceil(windowStart / 30) * 30; m < windowEnd; m += 30) {
            grid += '<div class="mit-wk-mag-row" style="top: ' + ((m - windowStart) * magPpm) + 'px">' + (m % 60 === 0 ? '<span>' + clock(m) + '</span>' : '') + '</div>';
        }
        const laid = lanes(timed(items));
        laid.placed.forEach(function (p) {
            const it = p.it;
            const s = Math.max(windowStart, Math.min(windowEnd, it.s));
            const e = Math.max(windowStart, Math.min(windowEnd, it.e));
            const props = it.item.extendedProps || {};
            grid += '<div class="' + blockClass(it.item) + '" data-mit-week-mag-block' + blockAttrs(it.item)
                + ' top: ' + ((s - windowStart) * magPpm) + 'px; height: ' + Math.max(12, (e - s) * magPpm - 1) + 'px;'
                + ' left: calc(' + p.lane + ' * 100% / ' + laid.count + '); width: calc(100% / ' + laid.count + ' - 2px);">'
                + ctx.esc(clock(it.s) + ' ' + (props.reference ? props.reference + ' - ' : '') + it.item.title) + '</div>';
        });
        const allDay = items.filter(function (item) { return item.allDay; }).map(function (item) {
            return ctx.esc(item.title);
        }).join(', ');
        const day = new Date(strip.dataset.date + 'T00:00').toLocaleDateString('en-US', {weekday: 'short', month: 'short', day: 'numeric'});
        mag.innerHTML = '<div class="mit-wk-mag-head">' + ctx.esc(strip.dataset.agentName) + ' - ' + ctx.esc(day)
            + (allDay ? '<div class="fw-normal small text-body-secondary text-truncate">All day: ' + allDay + '</div>' : '') + '</div>'
            + '<div class="mit-wk-mag-grid" style="height: ' + height + 'px">' + grid + '</div>';
        mag.hidden = false;
        // Beside the day, touching it, so the pointer goes straight in
        const rect = strip.getBoundingClientRect();
        const w = mag.offsetWidth;
        const h = mag.offsetHeight;
        let left = rect.right + 2;
        if (left + w > window.innerWidth - 8) {
            left = rect.left - w - 2;
        }
        let top = rect.top + rect.height / 2 - h / 2;
        top = Math.max(8, Math.min(window.innerHeight - h - 8, top));
        mag.style.left = Math.max(8, left) + 'px';
        mag.style.top = top + 'px';
    }
    function closeMag() {
        clearTimeout(magTimer);
        magTimer = null;
        magCell = null;
        if (mag) {
            mag.hidden = true;
        }
    }

    function onMove(e) {
        const p = e.touches && e.touches[0] ? e.touches[0] : e;
        if (typeof p.clientX !== 'number') {
            return;
        }
        pointer = {x: p.clientX, y: p.clientY};
        if (!drag) {
            return;
        }
        const target = targetAt(pointer.x, pointer.y);
        mark(target);
        if (target && !target.mag) {
            if (target.strip !== magCell) {
                clearTimeout(magTimer);
                const strip = target.strip;
                magTimer = setTimeout(function () {
                    if (drag && stripAt(pointer.x, pointer.y) === strip) {
                        openMag(strip);
                        mark(targetAt(pointer.x, pointer.y));
                    }
                }, MAG_DELAY);
            }
        } else if (!target) {
            clearTimeout(magTimer);
        }
    }
    ['pointermove', 'mousemove', 'touchmove', 'dragover'].forEach(function (type) {
        document.addEventListener(type, onMove, {capture: true, passive: true});
    });

    // The drop: book at the time under the pointer
    function finish(el, fromQueue, fromAgent) {
        const target = drag ? targetAt(pointer.x, pointer.y) : null;
        const was = drag;
        drag = null;
        clearMarks();
        closeMag();
        ctx.queueEl.classList.remove('is-drop-target');
        if (!was) {
            return;
        }
        const queueRect = ctx.queueEl.getBoundingClientRect();
        if (!fromQueue && within(queueRect, pointer.x, pointer.y)) {
            return; // the queue's onAdd takes it off the schedule
        }
        if (!target) {
            if (!fromQueue) {
                ctx.refreshBoard();
            }
            return;
        }
        const agentId = Number(target.strip.dataset.agent);
        const start = ctx.parseYmd(target.strip.dataset.date);
        start.setHours(Math.floor(target.minutes / 60), target.minutes % 60, 0, 0);
        if (fromQueue) {
            ctx.schedule(ctx.ticketFromQueue(el), start, agentId);
            return;
        }
        if (el.dataset.kind === 'event') {
            if (was.allDay) {
                const day = ctx.parseYmd(target.strip.dataset.date);
                ctx.moveEvent({event_id: Number(el.dataset.event)}, day, null, true, fromAgent, agentId);
            } else {
                const length = Number(el.dataset.minutes) * 60000;
                ctx.moveEvent({event_id: Number(el.dataset.event)}, start, length ? new Date(start.getTime() + length) : null, false, fromAgent, agentId);
            }
            return;
        }
        ctx.schedule({id: Number(el.dataset.ticket), reference: el.dataset.reference, subject: el.dataset.title, onsite: Number(el.dataset.onsite), agent: fromAgent},
            start, agentId, Number(el.dataset.minutes) || ctx.defaultMinutes);
    }

    window.itflowDispatchWeek = render;
})();
