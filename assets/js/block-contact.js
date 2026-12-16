/**
 * Sponsor Manager - editor part of the block "Sponsor contact".
 *
 * Plain JavaScript without a build step. The block is rendered on the server; this file only
 * provides the settings in the sidebar and the preview. Texts come from PHP
 * (window.sponmanContactBlock, see src/Blocks/ContactBlock.php).
 */
( function ( wp, config ) {
	'use strict';

	if ( ! wp || ! wp.blocks || ! config ) {
		return;
	}

	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var components = wp.components;
	var ServerSideRender = wp.serverSideRender;
	var text = config.text;

	function edit( props ) {
		var attributes = props.attributes;

		function set( name ) {
			return function ( value ) {
				var change = {};
				change[ name ] = value;
				props.setAttributes( change );
			};
		}

		function toggle( name ) {
			return el( components.ToggleControl, {
				key: name,
				label: text[ name ],
				checked: attributes[ name ],
				onChange: set( name ),
				__nextHasNoMarginBottom: true,
			} );
		}

		var contentPanel = el(
			components.PanelBody,
			{ title: text.panelContent, initialOpen: true },
			toggle( 'showTitle' ),
			attributes.showTitle && el( components.TextControl, {
				label: text.title,
				value: attributes.title,
				placeholder: config.defaultTitle,
				onChange: set( 'title' ),
				__nextHasNoMarginBottom: true,
			} ),
			attributes.showTitle && el( components.SelectControl, {
				label: text.heading,
				value: attributes.heading,
				options: [
					{ value: 'h2', label: 'H2' },
					{ value: 'h3', label: 'H3' },
					{ value: 'h4', label: 'H4' },
				],
				onChange: set( 'heading' ),
				__nextHasNoMarginBottom: true,
			} ),
			el( components.TextareaControl, {
				label: text.intro,
				value: attributes.text,
				onChange: set( 'text' ),
				__nextHasNoMarginBottom: true,
			} )
		);

		var partsPanel = el(
			components.PanelBody,
			{ title: text.panelParts, initialOpen: true },
			el(
				'p',
				{ className: 'description' },
				text.partsHelp,
				config.settingsUrl && ' ',
				config.settingsUrl && el( 'a', { href: config.settingsUrl, target: '_blank', rel: 'noopener noreferrer' }, text.openSettings )
			),
			[ 'showLogo', 'showName', 'showAddress', 'showEmail', 'showPhone', 'showWebsite' ].map( toggle )
		);

		var buttonPanel = el(
			components.PanelBody,
			{ title: text.panelButton, initialOpen: false },
			toggle( 'showButton' ),
			attributes.showButton && el( components.TextControl, {
				label: text.buttonText,
				value: attributes.buttonText,
				placeholder: config.defaultTitle,
				onChange: set( 'buttonText' ),
				__nextHasNoMarginBottom: true,
			} ),
			attributes.showButton && el( components.SelectControl, {
				label: text.buttonPage,
				value: String( attributes.buttonPage || 0 ),
				options: [ { value: '0', label: text.buttonPageOwn } ].concat(
					( config.pages || [] ).map( function ( page ) {
						return { value: String( page.value ), label: page.label };
					} )
				),
				onChange: function ( value ) {
					props.setAttributes( { buttonPage: parseInt( value, 10 ) || 0 } );
				},
				__nextHasNoMarginBottom: true,
			} ),
			attributes.showButton && ! attributes.buttonPage && el( components.TextControl, {
				label: text.buttonUrl,
				help: text.buttonUrlHelp,
				value: attributes.buttonUrl,
				onChange: set( 'buttonUrl' ),
				__nextHasNoMarginBottom: true,
			} )
		);

		return el(
			Fragment,
			null,
			el( InspectorControls, null, contentPanel, partsPanel, buttonPanel ),
			el(
				'div',
				useBlockProps(),
				// Disabled keeps the links in the preview from being followed.
				el( components.Disabled, null, el( ServerSideRender, { block: config.block, attributes: attributes } ) )
			)
		);
	}

	wp.blocks.registerBlockType( config.block, {
		// Attributes and supports come from blocks/contact/block.json, registered on the server.
		title: config.title,
		description: config.summary,
		category: 'widgets',
		icon: 'email',
		edit: edit,
		save: function () {
			// Rendered on the server.
			return null;
		},
	} );
}( window.wp, window.sponmanContactBlock ) );
