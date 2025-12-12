( function( wp ) {
    const { registerBlockType } = wp.blocks;
    const { TextControl } = wp.components;
    const { __ } = wp.i18n;

    registerBlockType( 'gtg/local-time', {
        title: __( 'Local Time', 'global-time-ghost' ),
        icon: 'clock',
        category: 'widgets',
        keywords: [ 'time', 'timezone', 'utc' ],

        attributes: {
            date:   { type: 'string', default: '' },
            format: { type: 'string', default: '' },
            badge:  { type: 'string', default: 'yes' }
        },

        edit: ( props ) => {
            const { attributes, setAttributes } = props;
            return wp.element.createElement( 'div', { className: 'gtg-block-editor' },
                wp.element.createElement( TextControl, {
                    label: __( 'UTC Date & Time (e.g. 2025-12-25 15:00:00)', 'global-time-ghost' ),
                    value: attributes.date,
                    onChange: ( val ) => setAttributes( { date: val } )
                } ),
                wp.element.createElement( TextControl, {
                    label: __( 'PHP date format (optional)', 'global-time-ghost' ),
                    value: attributes.format,
                    placeholder: get_option ? get_option('date_format') + ' ' + get_option('time_format') : '',
                    onChange: ( val ) => setAttributes( { format: val } )
                } )
            );
        },

        save: () => null // Dynamic block – rendered by PHP
    } );
} )( window.wp );