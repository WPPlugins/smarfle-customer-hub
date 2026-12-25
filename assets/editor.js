/* Block editor: the Smarfle customer hub block, drawn by the server (the same renderer as on the page). */
( function ( wp ) {
	'use strict';
	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var be = wp.blockEditor;
	var c = wp.components;
	var SSR = wp.serverSideRender;
	var D = 'smarfle-customer-hub';

	wp.blocks.registerBlockType( 'smarfle/customer-hub', {
		edit: function ( props ) {
			var a = props.attributes;
			var set = props.setAttributes;
			var toggle = function ( key, label ) {
				return el( c.ToggleControl, {
					key: key,
					label: label,
					checked: a[ key ],
					onChange: function ( v ) {
						var o = {};
						o[ key ] = v;
						set( o );
					},
				} );
			};
			return el(
				'div',
				be.useBlockProps(),
				el(
					be.InspectorControls,
					null,
					el(
						c.PanelBody,
						{ title: __( 'Customer hub', D ) },
						el( c.TextControl, { label: __( 'Heading (optional)', D ), value: a.heading, onChange: function ( v ) { set( { heading: v } ); } } ),
						toggle( 'showPay', __( 'Pay your invoice', D ) ),
						toggle( 'showLogin', __( 'Customer login', D ) ),
						toggle( 'showPlans', __( 'Join our maintenance plan (when you have plans)', D ) ),
						toggle( 'showRefer', __( 'Refer a friend (when your referral program is on)', D ) )
					)
				),
				el( SSR, { block: 'smarfle/customer-hub', attributes: a } )
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp );
