(function (wp) {
    'use strict';

    var registerBlockType = wp.blocks.registerBlockType;
    var el = wp.element.createElement;
    var TextControl = wp.components.TextControl;
    var SelectControl = wp.components.SelectControl;
    var useBlockProps = wp.blockEditor ? wp.blockEditor.useBlockProps : function () { return {}; };
    var __ = wp.i18n.__;

    function previewLocal(dateStr) {
        if (!dateStr) {
            return __('Enter a UTC date & time (e.g. 2026-12-25 15:00:00)', 'global-time-ghost');
        }
        var normalized = dateStr.trim().replace(' ', 'T');
        if (!/[zZ]|[+-]\d\d:?\d\d$/.test(normalized)) {
            normalized += 'Z';
        }
        var parsed = new Date(normalized);
        if (isNaN(parsed.getTime())) {
            return __('Invalid date format — use YYYY-MM-DD HH:MM:SS', 'global-time-ghost');
        }
        try {
            return new Intl.DateTimeFormat(undefined, {
                year: 'numeric',
                month: 'long',
                day: 'numeric',
                hour: 'numeric',
                minute: '2-digit',
                timeZoneName: 'short'
            }).format(parsed);
        } catch (e) {
            return parsed.toLocaleString();
        }
    }

    registerBlockType('gtg/local-time', {
        edit: function (props) {
            var attributes = props.attributes;
            var setAttributes = props.setAttributes;
            var blockProps = useBlockProps({
                className: 'gtg-block-editor',
                style: {
                    padding: '16px',
                    border: '1px solid #d8b4fe',
                    borderRadius: '8px',
                    background: '#faf5ff'
                }
            });

            var badgePreviewStyle = attributes.style === 'plain'
                ? { fontWeight: 500, color: '#111827' }
                : {
                    display: 'inline-block',
                    background: 'linear-gradient(135deg,#9333ea,#7e22ce)',
                    color: '#fff',
                    padding: '6px 14px',
                    borderRadius: '6px',
                    fontSize: '14px',
                    fontWeight: 600
                };

            return el('div', blockProps,
                el('div', { style: { marginBottom: '12px' } },
                    el('span', { style: badgePreviewStyle }, previewLocal(attributes.date))
                ),
                el(TextControl, {
                    label: __('UTC Date & Time', 'global-time-ghost'),
                    help: __('Example: 2026-12-25 15:00:00 (UTC)', 'global-time-ghost'),
                    value: attributes.date || '',
                    onChange: function (val) { setAttributes({ date: val }); }
                }),
                el(TextControl, {
                    label: __('PHP Date Format (optional)', 'global-time-ghost'),
                    placeholder: 'F j, Y \\a\\t g:i A (T)',
                    value: attributes.format || '',
                    onChange: function (val) { setAttributes({ format: val }); }
                }),
                el(SelectControl, {
                    label: __('Display Style', 'global-time-ghost'),
                    value: attributes.style || 'badge',
                    options: [
                        { label: __('Purple Badge', 'global-time-ghost'), value: 'badge' },
                        { label: __('Plain Text', 'global-time-ghost'), value: 'plain' }
                    ],
                    onChange: function (val) { setAttributes({ style: val }); }
                })
            );
        },

        save: function () {
            return null;
        }
    });
})(window.wp);
