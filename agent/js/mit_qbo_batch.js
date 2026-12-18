/*
 * Mountaineer IT - sending a QuickBooks batch from its page (agent/mit_qbo_batch.php) a step at a time: each request sends the
 * invoices that fit in about 20 seconds (agent/post/mit_qbo.php mit_qbo_batch_send_step), so no request runs into a proxy's time
 * limit, and the page shows how far it has got. A step the browser lost (a dropped connection) still finishes on the server; the
 * next one goes on after the last invoice it knows of, and an invoice already in QuickBooks is never made twice (mitQboSendEntry
 * looks for it first). When it is done the page reloads onto the result. Without this script the button sends what fits in 40 s.
 */
(function () {
    'use strict';

    document.addEventListener('submit', function (e) {
        var form = e.target.closest('form[data-mit-qbo-send]');
        if (!form || !window.fetch || !window.FormData) {
            return;
        }
        e.preventDefault();
        send(form);
    });

    function send(form) {
        var total = parseInt(form.getAttribute('data-mit-qbo-send'), 10) || 0;
        var batch = form.querySelector('[name="batch_id"]').value;
        var csrf = form.querySelector('[name="csrf_token"]').value;
        var state = { after: 0, sent: 0, failed: [], tries: 0, sending: true };

        var box = document.createElement('div');
        box.className = 'w-100 mt-2';
        box.setAttribute('data-mit-qbo-send-progress', '');
        box.innerHTML = '<div class="progress" style="height: 1.25rem;" role="progressbar" aria-label="Sending to QuickBooks">'
            + '<div class="progress-bar progress-bar-striped progress-bar-animated bg-success" style="width: 0%"></div></div>'
            + '<div class="small mt-1" data-mit-qbo-send-text></div>';
        form.hidden = true;
        form.parentNode.appendChild(box);
        var bar = box.querySelector('.progress-bar');
        var text = box.querySelector('[data-mit-qbo-send-text]');

        window.addEventListener('beforeunload', function (ev) {
            if (state.sending) {
                ev.preventDefault();
                ev.returnValue = '';
            }
        });

        function show(note) {
            var done = state.sent + state.failed.length;
            var pct = total ? Math.min(100, Math.round(done * 100 / total)) : 0;
            bar.style.width = pct + '%';
            text.textContent = 'Sending to QuickBooks - ' + done + ' of ' + total + ' done'
                + (state.failed.length ? ' (' + state.failed.length + ' failed)' : '') + (note ? '. ' + note : '') + ' Keep this page open.';
        }

        function stop(message) {
            state.sending = false;
            bar.classList.remove('progress-bar-animated');
            bar.classList.replace('bg-success', 'bg-danger');
            text.textContent = message + ' ' + state.sent + ' sent so far - reload the page to see where it got to, then press Send again for the rest.';
            text.className = 'small mt-1 text-danger';
        }

        function step() {
            var data = new FormData();
            data.append('csrf_token', csrf);
            data.append('batch_id', batch);
            data.append('after', String(state.after));
            data.append('sent_before', String(state.sent));
            data.append('failed_before', String(state.failed.length));
            data.append('mit_qbo_batch_send_step', '1');
            fetch('post.php', { method: 'POST', body: data, credentials: 'same-origin' })
                .then(function (response) {
                    return response.text().then(function (body) {
                        var json = null;
                        try { json = JSON.parse(body); } catch (err) { json = null; }
                        return { status: response.status, json: json };
                    });
                })
                .then(function (answer) {
                    var json = answer.json;
                    if (json && json.busy) {
                        // A step the browser lost is still running on the server - wait for it
                        return again('Waiting for the last step to finish...', 5000, 36);
                    }
                    if (!json || answer.status !== 200 || json.error) {
                        if (json && json.error) {
                            return stop('QuickBooks: ' + json.error + '.');
                        }
                        return again('The connection dropped - trying again...', 4000, 5);
                    }
                    state.tries = 0;
                    state.sent += json.sent || 0;
                    state.failed = state.failed.concat(json.failed || []);
                    state.after = json.last || state.after;
                    if (json.done) {
                        state.sending = false;
                        bar.style.width = '100%';
                        text.textContent = 'Done - ' + state.sent + ' sent' + (state.failed.length ? ', ' + state.failed.length + ' failed' : '') + '.';
                        window.location.reload();
                        return;
                    }
                    show('');
                    step();
                })
                .catch(function () {
                    again('The connection dropped - trying again...', 4000, 5);
                });
        }

        function again(note, wait, most) {
            state.tries++;
            if (state.tries > most) {
                return stop('Sending stopped - no answer from the server.');
            }
            show(note);
            setTimeout(step, wait);
        }

        show('');
        step();
    }
})();
