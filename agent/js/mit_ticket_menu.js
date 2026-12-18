/*
 * Mountaineer IT - the ticket's ⋮ menu (ITFlow's, agent/ticket.php `.ticket-actions .dropdown`) in groups with headings and a
 * "Find an action" box (the user's choice, 26.12.12.1 - 22 entries in one list were hard to read). ITFlow's own items are moved,
 * never rebuilt, so their handlers keep working; an item is placed by its marker (data attribute, link, icon), and one we don't
 * know goes under "More" - a new ITFlow entry still shows. Print / Copy number / Copy link / Shortcuts are a row of icons at the
 * top. Typing filters (labels and their titles), Enter runs the first one left, Escape clears then closes. Run again after
 * ITFlow's live redraw (ticket:refreshed) - a menu already done is marked data-mit-menu.
 */
(function () {
    'use strict';

    var GROUPS = [
        { key: 'ticket', label: 'Ticket', test: ['.fa-user-plus', '[data-tag-picker]', '[data-due-set]'] },
        { key: 'add', label: 'Add', test: ['.fa-box-open', '.fa-route', '[data-mit-reimb-menu]'] },
        { key: 'ai', label: 'AI', test: ['.fa-magic', '.fa-sort-amount-down', '.fa-file-medical', '.fa-book-medical'] },
        { key: 'move', label: 'Move & copy', test: ['.fa-clone', '[data-link-picker][data-link-to="ticket"]', '.fa-people-carry', '[data-modal-url*="board_move.php"]', '.fa-copy', '.fa-cube'] },
        { key: 'billing', label: 'Billing', test: ['.fa-comment-dollar', '.fa-file-invoice-dollar'] },
        { key: 'other', label: 'More', test: [] }
    ];
    var ROW = ['[data-print-page]', '[data-copy-text]', '[data-bs-target="#ticketShortcuts"]'];
    var DANGER = '[href*="delete_ticket="]';

    function matches(item, tests) {
        return tests.some(function (sel) {
            return item.matches(sel) || !!item.querySelector(sel);
        });
    }

    function label(item) {
        return (item.textContent || '').replace(/\s+/g, ' ').trim();
    }

    function findMenu() {
        var print = document.querySelector('.ticket-actions .dropdown-menu [data-print-page]');
        return print ? print.closest('.dropdown-menu') : null;
    }

    function organize() {
        var menu = findMenu();
        if (!menu || menu.hasAttribute('data-mit-menu')) {
            return;
        }
        var items = Array.prototype.slice.call(menu.querySelectorAll(':scope > .dropdown-item'));
        if (items.length < 6) {
            return; // A short menu reads fine as ITFlow drew it
        }
        menu.setAttribute('data-mit-menu', '');

        var row = [];
        var danger = [];
        var buckets = {};
        GROUPS.forEach(function (g) { buckets[g.key] = []; });
        items.forEach(function (item) {
            if (matches(item, ROW)) {
                row.push(item);
            } else if (item.matches(DANGER)) {
                danger.push(item);
            } else {
                var group = GROUPS.filter(function (g) { return g.key !== 'other' && matches(item, g.test); })[0];
                buckets[group ? group.key : 'other'].push(item);
            }
        });

        // Empty the menu (ITFlow's dividers go), then lay it out again
        Array.prototype.slice.call(menu.children).forEach(function (child) { child.remove(); });

        var search = document.createElement('div');
        search.className = 'mit-menu-search';
        search.innerHTML = '<input type="search" class="form-control form-control-sm" placeholder="Find an action..." aria-label="Find an action" autocomplete="off" data-mit-menu-find>';
        menu.appendChild(search);

        if (row.length) {
            var bar = document.createElement('div');
            bar.className = 'mit-menu-row';
            bar.setAttribute('data-mit-menu-row', '');
            row.forEach(function (item) {
                var text = label(item).replace(/\s*\?$/, '');
                item.setAttribute('data-mit-menu-label', text);
                if (!item.title) {
                    item.title = text;
                }
                item.setAttribute('aria-label', text);
                item.classList.add('mit-menu-icon');
                bar.appendChild(item);
            });
            menu.appendChild(bar);
        }

        GROUPS.forEach(function (g) {
            if (!buckets[g.key].length) {
                return;
            }
            var head = document.createElement('h6');
            head.className = 'dropdown-header mit-menu-head';
            head.setAttribute('data-mit-menu-group', g.key);
            head.textContent = g.label;
            menu.appendChild(head);
            buckets[g.key].forEach(function (item) {
                item.setAttribute('data-mit-menu-in', g.key);
                menu.appendChild(item);
            });
        });

        if (danger.length) {
            var divider = document.createElement('div');
            divider.className = 'dropdown-divider';
            divider.setAttribute('data-mit-menu-divider', '');
            menu.appendChild(divider);
            danger.forEach(function (item) { menu.appendChild(item); });
        }

        var input = search.querySelector('input');
        input.addEventListener('input', function () { filter(menu, input.value); });
        input.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                var first = visibleItems(menu)[0];
                if (first) {
                    first.click();
                }
            }
        });
        // Clicks in the box must not close the menu
        search.addEventListener('click', function (e) { e.stopPropagation(); });

        var toggle = menu.parentElement ? menu.parentElement.querySelector('[data-bs-toggle="dropdown"]') : null;
        if (toggle) {
            toggle.addEventListener('shown.bs.dropdown', function () {
                if (!window.matchMedia || !window.matchMedia('(pointer: coarse)').matches) {
                    input.focus(); // Not on a phone - it would open the keyboard
                }
            });
            toggle.addEventListener('hidden.bs.dropdown', function () {
                input.value = '';
                filter(menu, '');
            });
        }
    }

    function visibleItems(menu) {
        return Array.prototype.slice.call(menu.querySelectorAll('.dropdown-item')).filter(function (item) { return !item.hidden; });
    }

    function filter(menu, query) {
        var words = query.toLowerCase().split(/\s+/).filter(Boolean);
        menu.classList.toggle('mit-menu-filtering', words.length > 0);
        menu.querySelectorAll('.dropdown-item').forEach(function (item) {
            var hay = ((item.getAttribute('data-mit-menu-label') || label(item)) + ' ' + (item.title || '')).toLowerCase();
            item.hidden = !words.every(function (w) { return hay.indexOf(w) !== -1; });
        });
        menu.querySelectorAll('[data-mit-menu-group]').forEach(function (head) {
            head.hidden = !menu.querySelector('[data-mit-menu-in="' + head.getAttribute('data-mit-menu-group') + '"]:not([hidden])');
        });
        var bar = menu.querySelector('[data-mit-menu-row]');
        if (bar) {
            bar.hidden = !bar.querySelector('.dropdown-item:not([hidden])');
        }
        var divider = menu.querySelector('[data-mit-menu-divider]');
        if (divider) {
            divider.hidden = words.length > 0;
        }
        var none = menu.querySelector('[data-mit-menu-none]');
        if (words.length && !visibleItems(menu).length) {
            if (!none) {
                none = document.createElement('div');
                none.className = 'px-3 py-1 small text-body-secondary';
                none.setAttribute('data-mit-menu-none', '');
                none.textContent = 'No action by that name.';
                menu.appendChild(none);
            }
        } else if (none) {
            none.remove();
        }
    }

    // Escape with something typed clears it and keeps the menu open - caught before Bootstrap's own handler (and ITFlow's) close it
    document.addEventListener('keydown', function (e) {
        var input = e.target && e.target.closest ? e.target.closest('[data-mit-menu-find]') : null;
        if (input && e.key === 'Escape' && input.value !== '') {
            e.preventDefault();
            e.stopImmediatePropagation();
            input.value = '';
            filter(input.closest('.dropdown-menu'), '');
        }
    }, true);

    document.addEventListener('ticket:refreshed', function () { setTimeout(organize, 0); });
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', organize);
    } else {
        organize();
    }
})();
