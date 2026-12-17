/*
 * Mountaineer IT - "Read" on a ticket's request (functions/mit_ticket_layout.php mitTicketLayoutHtml). ITFlow 26.12.11 shows the request
 * as the conversation's first message (.ticket-msg-request); a Read tick in its header folds the message away for this agent on this
 * ticket until the request is edited (agent/ajax.php?mit_ticket_layout, scope read / unread). Customize layout - which moved ITFlow's old
 * boxes - was retired with ITFlow's rebuilt page (the user's choice, 26.12.12.1); its "open the reply box on Public note" is kept here.
 */
(function () {
    'use strict';
    const cfg = window.mitTicketRead || {};
    // The reply box opens ready to type, on Public note (Internal note on an Internal ticket) - ITFlow starts it shut with nothing
    // picked. Kept from the retired layout script (the user's choice, 26.10). Clicking the choice lets ITFlow's own script open the box.
    // (ITFlow's own page script, further down, sets up the box - so after the page has loaded.)
    window.addEventListener('load', function () {
        const replyType = document.getElementById(cfg.internal ? 'public_reply_type_opt0' : 'public_reply_type_opt1');
        if (replyType && !replyType.disabled && !document.querySelector('input[name="public_reply_type"]:checked')) {
            replyType.click();
        }
    });
    const msg = document.querySelector('.ticket-msg-request');
    const head = msg && msg.querySelector('.ticket-msg-head');
    if (!msg || !head || !cfg.ticketId) {
        return;
    }
    const parts = msg.querySelectorAll('.ticket-msg-body, .ticket-msg-files');
    const wrap = document.createElement('div');
    wrap.className = 'form-check form-check-inline small ms-2 mb-0 d-print-none';
    wrap.dataset.mitTicketRead = '';
    wrap.title = 'Read it? Tick to keep the request folded away for you on this ticket - it opens again if the request is changed';
    wrap.innerHTML = '<input class="form-check-input" type="checkbox" id="mitTicketRead"><label class="form-check-label" for="mitTicketRead">Read</label>';
    const when = head.querySelector('.ticket-msg-when');
    head.insertBefore(wrap, when ? when.nextSibling : null);
    const tick = wrap.querySelector('input');
    const fold = function (on) {
        msg.dataset.mitRead = on ? '1' : '';
        parts.forEach(function (el) { el.hidden = on; });
    };
    tick.checked = !!cfg.read;
    fold(!!cfg.read);
    tick.addEventListener('change', function () {
        const read = tick.checked;
        fold(read);
        const body = new URLSearchParams({ mit_ticket_layout: 1, csrf_token: cfg.csrf || '', scope: read ? 'read' : 'unread', ticket_id: cfg.ticketId });
        fetch('/agent/ajax.php', { method: 'POST', body: body, credentials: 'same-origin' }).then(function (r) {
            if (!r.ok) {
                throw new Error('not saved');
            }
        }).catch(function () {
            tick.checked = !read;
            fold(!read);
            alert('Read could not be saved - please try again.');
        });
    });
})();
