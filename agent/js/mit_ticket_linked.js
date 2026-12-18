/*
 * Mountaineer IT - the ticket page's Linked box (ITFlow's, agent/ticket.php #ticketLinked) shows only the tabs with something in
 * them (the user's choice, 26.12.12.1 - eight labelled tabs crowded the side column). Every kind is still linked from the + menu;
 * a kind picked there opens its tab once the page has drawn the box again. Nothing linked at all: the + and one line saying so.
 * An empty tab is one without ITFlow's .ticket-linked-tab-count. Run again after ITFlow's live redraw (ticket:refreshed).
 */
(function () {
    'use strict';

    var picked = '';

    function tidy() {
        var card = document.getElementById('ticketLinked');
        if (!card) {
            return;
        }
        var strip = card.querySelector('.ticket-linked-tabs');
        var tabs = Array.prototype.slice.call(card.querySelectorAll('.ticket-linked-tabs > [data-linked-tab]'));
        var shown = [];
        tabs.forEach(function (tab) {
            var filled = !!tab.querySelector('.ticket-linked-tab-count');
            tab.hidden = !filled;
            tab.toggleAttribute('data-mit-linked-empty', !filled);
            if (filled) {
                shown.push(tab);
            }
        });
        if (strip) {
            strip.style.setProperty('--linked-tabs', String(Math.max(shown.length, 1)));
            strip.setAttribute('data-mit-linked-shown', String(shown.length));
        }

        var body = card.querySelector('.ticket-linked-body');
        var note = card.querySelector('[data-mit-linked-none]');
        if (!shown.length) {
            // Nothing linked - no empty tab's pane, just a line pointing at the +
            card.querySelectorAll('[data-linked-pane]').forEach(function (pane) { pane.hidden = true; });
            if (body && !note) {
                note = document.createElement('div');
                note.className = 'small text-body-secondary';
                note.setAttribute('data-mit-linked-none', '');
                note.textContent = card.querySelector('.ticket-linked-plus')
                    ? 'Nothing linked yet - use + to link assets, people, documents, files, articles or tickets.'
                    : 'Nothing linked.';
                body.appendChild(note);
            }
            return;
        }
        if (note) {
            note.remove();
        }

        // Open the kind just linked from the + menu, else keep ITFlow's choice unless it fell on a hidden tab
        var want = null;
        if (picked) {
            want = shown.filter(function (tab) { return tab.dataset.linkedTab === picked; })[0] || null;
            picked = '';
        }
        var active = card.querySelector('.ticket-linked-tabs > [data-linked-tab].active');
        if (!want && (!active || active.hidden)) {
            want = shown[0];
        }
        if (want && want !== active) {
            shown.forEach(function (tab) {
                tab.classList.toggle('active', tab === want);
                tab.setAttribute('aria-selected', tab === want ? 'true' : 'false');
            });
            if (active && active !== want) {
                active.classList.remove('active');
                active.setAttribute('aria-selected', 'false');
            }
            card.querySelectorAll('[data-linked-pane]').forEach(function (pane) {
                pane.hidden = pane.dataset.linkedPane !== want.dataset.linkedTab;
            });
        }
    }

    // A kind picked from the + menu (Services land on the Assets tab)
    document.addEventListener('click', function (e) {
        var item = e.target.closest('#ticketLinked .ticket-linked-plus [data-link-picker]');
        if (item) {
            picked = item.dataset.linkTo === 'service' ? 'asset' : (item.dataset.linkTo || '');
        }
    }, true);

    // After ITFlow's own handlers (they put the tab back that was open before the redraw)
    document.addEventListener('ticket:refreshed', function () { setTimeout(tidy, 0); });
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { setTimeout(tidy, 0); });
    } else {
        setTimeout(tidy, 0);
    }
})();
