/*
 * Mountaineer IT: emails and pasted text in dark mode.
 *
 * Mail from Outlook and the like carries its own text colour (style="color: black", <font color="#000000">), which ITFlow
 * keeps - on a dark card that text is black on near-black (ticket descriptions, replies, documents). In dark mode this
 * gives such text the page's own colour (links the link colour) when it would be hard to read where it sits; text on a
 * background the email set itself (a white signature block, a highlighted line) is left alone, as it reads fine there.
 * Put back when the page goes light again. Inside div.prettyContent only, and not where ITFlow draws it light on purpose
 * (data-bs-theme="light", e.g. the file preview).
 */
(function () {
    'use strict';

    var MARK = 'mitDarkColor';      // data-mit-dark-color = the inline colour it had (may be '')
    var MIN_CONTRAST = 3;

    function parse(c) {
        var m = /rgba?\(\s*([\d.]+)[ ,]+([\d.]+)[ ,]+([\d.]+)(?:\s*[,\/]\s*([\d.]+%?))?\s*\)/.exec(c || '');
        if (!m) {
            return null;
        }
        var a = m[4] === undefined ? 1 : (m[4].slice(-1) === '%' ? parseFloat(m[4]) / 100 : parseFloat(m[4]));
        return [+m[1], +m[2], +m[3], a];
    }

    function luminance(rgb) {
        var v = rgb.slice(0, 3).map(function (x) {
            x /= 255;
            return x <= 0.03928 ? x / 12.92 : Math.pow((x + 0.055) / 1.055, 2.4);
        });
        return 0.2126 * v[0] + 0.7152 * v[1] + 0.0722 * v[2];
    }

    function contrast(a, b) {
        var l1 = luminance(a), l2 = luminance(b);
        return (Math.max(l1, l2) + 0.05) / (Math.min(l1, l2) + 0.05);
    }

    // The background behind el, and whether the content set it (inside box) or the page did
    function backgroundOf(el, box) {
        for (var n = el; n && n.nodeType === 1; n = n.parentElement) {
            var bg = parse(getComputedStyle(n).backgroundColor);
            if (bg && bg[3] > 0.5) {
                return {color: bg, own: box.contains(n) && n !== box};
            }
        }
        return {color: [255, 255, 255, 1], own: false};
    }

    function darkFor(box) {
        var holder = box.closest('[data-bs-theme]');
        return !!holder && holder.getAttribute('data-bs-theme') === 'dark';
    }

    function restore(box) {
        box.querySelectorAll('[data-mit-dark-color]').forEach(function (el) {
            el.style.removeProperty('color');
            if (el.dataset[MARK]) {
                el.style.setProperty('color', el.dataset[MARK]);
            }
            delete el.dataset[MARK];
        });
    }

    function fix(box) {
        restore(box);
        if (!darkFor(box)) {
            return;
        }
        // Only elements that bring a colour of their own - the rest inherit from them or from the card
        box.querySelectorAll('[style*="color"], font[color]').forEach(function (el) {
            if (el.closest('[data-bs-theme="light"]') && !box.closest('[data-bs-theme="light"]')) {
                return;
            }
            if (!el.textContent.trim()) {
                return;
            }
            var fg = parse(getComputedStyle(el).color);
            if (!fg) {
                return;
            }
            var bg = backgroundOf(el, box);
            if (bg.own || contrast(fg, bg.color) >= MIN_CONTRAST) {
                return;
            }
            el.dataset[MARK] = el.style.getPropertyValue('color') || '';
            el.style.setProperty('color', el.closest('a') ? 'var(--bs-link-color)' : 'var(--bs-body-color)', 'important');
        });
    }

    function run(root) {
        (root || document).querySelectorAll('div.prettyContent').forEach(fix);
    }

    window.mitDarkContent = run;

    function start() {
        run();
        // The theme switched without a reload
        new MutationObserver(function () {
            run();
        }).observe(document.documentElement, {attributes: true, attributeFilter: ['data-bs-theme']});
        // Content loaded later - quick looks and other windows
        document.addEventListener('shown.bs.modal', function (e) {
            run(e.target);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
})();
