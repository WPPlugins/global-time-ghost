jQuery(document).ready(function($) {
    // Run only once per visitor
    if ( !navigator.cookieEnabled || document.cookie.indexOf('gtg_timezone=') !== -1 ) return;

    var tz = Intl.DateTimeFormat().resolvedOptions().timeZone || 'UTC';

    $.post(gtg_ajax.ajax_url, {
        action: 'gtg_set_timezone',
        nonce:  gtg_ajax.nonce,
        tz:     tz
    });
});