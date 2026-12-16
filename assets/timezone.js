/* Global Time Ghost — zero-dependency local timezone converter (~2 KB) */
(function () {
    'use strict';

    var tz;
    try {
        tz = Intl.DateTimeFormat().resolvedOptions().timeZone;
    } catch (e) {
        tz = '';
    }
    if (!tz) {
        return;
    }

    function formatUtcForElement(unixSec, phpFmt, timeZone) {
        var date = new Date(unixSec * 1000);
        if (isNaN(date.getTime())) {
            return null;
        }

        // Handle common PHP date format tokens cleanly via Intl.DateTimeFormat.
        var fmt = (phpFmt || '').trim();
        try {
            var isTimeOnly = fmt && !/[YydjFmMnDl]/.test(fmt.replace(/\\./g, ''));
            var hasSeconds = /s/.test(fmt.replace(/\\./g, ''));
            var is24h = /[GH]/.test(fmt.replace(/\\./g, ''));
            var hasTz = /[TeO]/.test(fmt.replace(/\\./g, '')) || !fmt;

            var opts = { timeZone: timeZone };
            if (!isTimeOnly) {
                opts.year = 'numeric';
                opts.month = /M/.test(fmt.replace(/\\./g, '')) ? 'short' : 'long';
                opts.day = 'numeric';
            }
            if (/[gGhHi]/.test(fmt.replace(/\\./g, '')) || !fmt) {
                opts.hour = 'numeric';
                opts.minute = '2-digit';
                if (hasSeconds) {
                    opts.second = '2-digit';
                }
                opts.hour12 = !is24h;
            }
            if (hasTz) {
                opts.timeZoneName = 'short';
            }
            return new Intl.DateTimeFormat(undefined, opts).format(date);
        } catch (err) {
            return null;
        }
    }

    function localizeAll() {
        var nodes = document.querySelectorAll('.gtg-time[data-utc]');
        for (var i = 0; i < nodes.length; i++) {
            var el = nodes[i];
            var utc = parseInt(el.getAttribute('data-utc'), 10);
            if (!utc) {
                continue;
            }
            var formatted = formatUtcForElement(utc, el.getAttribute('data-format') || '', tz);
            if (formatted) {
                el.textContent = formatted;
                el.setAttribute('data-tz', tz);
                el.setAttribute('title', tz);
            }
        }
    }

    function syncTimezoneCookieAndStats() {
        var encoded = encodeURIComponent(tz);
        var cookiePresent = document.cookie.indexOf('gtg_user_tz=' + encoded) !== -1;

        if (!cookiePresent) {
            var secure = window.location.protocol === 'https:' ? '; Secure' : '';
            document.cookie = 'gtg_user_tz=' + encoded + '; path=/; max-age=31536000; SameSite=Lax' + secure;
        }

        // Report anonymous conversion once per browser session when gtgAjax is available.
        var cfg = window.gtgAjax;
        if (!cfg || !cfg.url || !cfg.nonce) {
            return;
        }
        try {
            if (window.sessionStorage && window.sessionStorage.getItem('gtg_synced_tz') === tz) {
                return;
            }
        } catch (e) {
            // sessionStorage may be blocked in private browsing; continue gracefully.
        }

        var fd = new FormData();
        fd.append('action', 'gtg_set_timezone');
        fd.append('nonce', cfg.nonce);
        fd.append('timezone', tz);

        fetch(cfg.url, {
            method: 'POST',
            credentials: 'same-origin',
            body: fd
        }).then(function () {
            try {
                if (window.sessionStorage) {
                    window.sessionStorage.setItem('gtg_synced_tz', tz);
                }
            } catch (e) {}
        }).catch(function () {});
    }

    function boot() {
        localizeAll();
        syncTimezoneCookieAndStats();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
