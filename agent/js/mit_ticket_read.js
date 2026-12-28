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
    // A reply sent from the live page (agent/js/ticket_live.js) shuts the box; it opens again for the next one, as the page loaded
    // again used to.
    // It takes the cursor only while nobody has started anything else: ITFlow puts the cursor in the editor once the box has slid open, and
    // moving into the editor's frame shuts any open menu - a quick click on the ticket's menu shut again at once (26.12.14.1).
    let busy = false;
    ['pointerdown', 'keydown'].forEach(function (type) {
        document.addEventListener(type, function (e) {
            busy = busy || e.isTrusted;
        }, true);
    });
    let opening = false;
    document.addEventListener('shown.bs.collapse', function (e) {
        if (!opening || !e.target || e.target.id !== 'replyComposer') {
            return;
        }
        opening = false;
        if (busy) {
            e.stopImmediatePropagation(); // before ITFlow's own, which measures the editor again (kept) and moves the cursor into it
            const editor = window.tinymce ? window.tinymce.get('ticket_reply') : null;
            if (editor) {
                editor.execCommand('mceAutoResize', false, null, { skip_focus: true });
            }
        }
    }, true);
    function openReply() {
        const replyType = document.getElementById(cfg.internal ? 'public_reply_type_opt0' : 'public_reply_type_opt1');
        if (replyType && !replyType.disabled && document.contains(replyType) && !document.querySelector('input[name="public_reply_type"]:checked')) {
            opening = true;
            replyType.click();
        }
    }
    window.addEventListener('load', function () {
        openReply();
        const form = document.getElementById('ticketReplyForm');
        if (form) {
            form.addEventListener('ticket:reply-sent', function () {
                // ITFlow's own handler shuts it (a Bootstrap collapse) - opened once that is done, or a show mid-way is ignored
                const composer = document.getElementById('replyComposer');
                let done = false;
                const open = function () {
                    if (!done) {
                        done = true;
                        busy = false; // pressing Send was not starting something else
                        openReply();
                    }
                };
                if (composer) {
                    composer.addEventListener('hidden.bs.collapse', open, { once: true });
                }
                setTimeout(open, composer && composer.classList.contains('show') || composer && composer.classList.contains('collapsing') ? 1000 : 50);
            });
        }
    });
    // ITFlow's live page (agent/js/ticket_live.js) draws the request again after anything done on the ticket - the tick goes on
    // again then, read or not as the fresh page says (an edited request comes back unread).
    document.addEventListener('ticket:refreshed', function (e) {
        const fresh = e.detail && e.detail.fresh;
        let next = null;
        if (fresh) {
            fresh.querySelectorAll('script:not([src])').forEach(function (script) {
                const m = /window\.mitTicketRead = (\{.*?\});/.exec(script.textContent);
                if (m) {
                    try { next = JSON.parse(m[1]); } catch (err) {}
                }
            });
        }
        attach(next || cfg);
    });
    attach(cfg);

    function attach(cfg) {
    const msg = document.querySelector('.ticket-msg-request');
    const head = msg && msg.querySelector('.ticket-msg-head');
    if (!msg || !head || !cfg.ticketId || head.querySelector('[data-mit-ticket-read]')) {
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
    }
})();
