( function ( blocks, element, blockEditor, components, serverSideRender ) {
	'use strict';

	var el = element.createElement;
	var InspectorControls = blockEditor.InspectorControls;
	var PanelBody = components.PanelBody;
	var TextControl = components.TextControl;
	var ToggleControl = components.ToggleControl;
	var SelectControl = components.SelectControl;
	var ServerSideRender = serverSideRender;

	blocks.registerBlockType( 'taza/makani-lookup', {
		title: 'Dubai Makani Lookup',
		description: 'Decode 10-digit Dubai Makani numbers to WGS 84 and MGRS 40R coordinates completely offline.',
		icon: 'location-alt',
		category: 'widgets',
		attributes: {
			number: { type: 'string', default: '' },
			show_form: { type: 'string', default: 'yes' },
			show_credit: { type: 'string', default: 'no' },
		},
		edit: function ( props ) {
			var attrs = props.attributes;
			return el(
				element.Fragment,
				null,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: 'Makani Settings', initialOpen: true },
						el( TextControl, {
							label: 'Default Makani Number',
							value: attrs.number,
							placeholder: '26132 87899',
							onChange: function ( val ) {
								props.setAttributes( { number: val } );
							},
						} ),
						el( ToggleControl, {
							label: 'Show Interactive Lookup Form',
							checked: attrs.show_form === 'yes',
							onChange: function ( checked ) {
								props.setAttributes( { show_form: checked ? 'yes' : 'no' } );
							},
						} ),
						el( ToggleControl, {
							label: 'Show Optional Open-Data Attribution Link',
							checked: attrs.show_credit === 'yes',
							onChange: function ( checked ) {
								props.setAttributes( { show_credit: checked ? 'yes' : 'no' } );
							},
						} )
					)
				),
				el( ServerSideRender, {
					block: 'taza/makani-lookup',
					attributes: attrs,
				} )
			);
		},
		save: function () {
			return null;
		},
	} );

	blocks.registerBlockType( 'taza/dubai-rent-cheques', {
		title: 'Dubai Rent Cheques Calculator',
		description: 'Calculate Dubai upfront move-in cash (first cheque, Ejari, DEWA, deposits, brokerage VAT) offline.',
		icon: 'calculator',
		category: 'widgets',
		attributes: {
			rent: { type: 'number', default: 100000 },
			cheques: { type: 'number', default: 4 },
			furnished: { type: 'string', default: 'no' },
			property_type: { type: 'string', default: 'flat' },
			broker: { type: 'string', default: 'yes' },
			ejari: { type: 'string', default: 'online' },
			show_credit: { type: 'string', default: 'no' },
		},
		edit: function ( props ) {
			var attrs = props.attributes;
			return el(
				element.Fragment,
				null,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: 'Default Calculator Inputs', initialOpen: true },
						el( TextControl, {
							label: 'Default Annual Rent (AED)',
							type: 'number',
							value: String( attrs.rent ),
							onChange: function ( val ) {
								props.setAttributes( { rent: parseInt( val, 10 ) || 100000 } );
							},
						} ),
						el( SelectControl, {
							label: 'Default Number of Cheques',
							value: String( attrs.cheques ),
							options: [
								{ label: '1 cheque', value: '1' },
								{ label: '2 cheques', value: '2' },
								{ label: '4 cheques', value: '4' },
								{ label: '6 cheques', value: '6' },
								{ label: '12 cheques', value: '12' },
							],
							onChange: function ( val ) {
								props.setAttributes( { cheques: parseInt( val, 10 ) || 4 } );
							},
						} ),
						el( ToggleControl, {
							label: 'Show Optional Open-Data Attribution Link',
							checked: attrs.show_credit === 'yes',
							onChange: function ( checked ) {
								props.setAttributes( { show_credit: checked ? 'yes' : 'no' } );
							},
						} )
					)
				),
				el( ServerSideRender, {
					block: 'taza/dubai-rent-cheques',
					attributes: attrs,
				} )
			);
		},
		save: function () {
			return null;
		},
	} );
} )(
	window.wp.blocks,
	window.wp.element,
	window.wp.blockEditor,
	window.wp.components,
	window.wp.serverSideRender
);
