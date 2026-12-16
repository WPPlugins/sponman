/**
 * Sponsor Manager - editor part of the block "Sponsors".
 *
 * Plain JavaScript without a build step. The block is rendered on the server; this file only
 * provides the settings in the sidebar and the preview. Texts and choices come from PHP
 * (window.sponmanBlock, see src/Blocks/SponsorsBlock.php).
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
		var usesSavedDisplay = '' !== attributes.display;

		function set( name ) {
			return function ( value ) {
				var change = {};
				change[ name ] = value;
				props.setAttributes( change );
			};
		}

		function setNumber( name, min, max ) {
			return function ( value ) {
				var number = parseInt( value, 10 );
				var change = {};
				change[ name ] = isNaN( number ) ? min : Math.max( min, Math.min( max, number ) );
				props.setAttributes( change );
			};
		}

		// Adds or removes an id in one of the id list attributes (categoryIds, projectIds).
		function toggleId( name, id ) {
			return function ( checked ) {
				var ids = ( attributes[ name ] || [] ).filter( function ( current ) {
					return current !== id;
				} );
				var change = {};
				if ( checked ) {
					ids.push( id );
				}
				change[ name ] = ids;
				props.setAttributes( change );
			};
		}

		function checklist( name, items, label, help ) {
			return items.length > 0 && el(
				components.BaseControl,
				{ id: 'sponman-block-' + name, label: label, help: help, __nextHasNoMarginBottom: true },
				items.map( function ( item ) {
					return el( components.CheckboxControl, {
						key: item.id,
						label: item.label,
						checked: -1 !== ( attributes[ name ] || [] ).indexOf( item.id ),
						onChange: toggleId( name, item.id ),
						__nextHasNoMarginBottom: true,
					} );
				} )
			);
		}

		var displayOptions = [ { value: '', label: text.ownSettings } ].concat( config.displays );

		var displayPanel = el(
			components.PanelBody,
			{ title: text.panelDisplay, initialOpen: true },
			config.displays.length > 0 && el( components.SelectControl, {
				label: text.savedDisplay,
				help: text.savedDisplayHelp,
				value: attributes.display,
				options: displayOptions,
				onChange: set( 'display' ),
				__nextHasNoMarginBottom: true,
			} ),
			! usesSavedDisplay && el( components.SelectControl, {
				label: text.layout,
				value: attributes.layout,
				options: [
					{ value: 'grid', label: text.grid },
					{ value: 'list', label: text.list },
				],
				onChange: function ( value ) {
					// The list is meant to show the description; the grid usually is not.
					props.setAttributes( { layout: value, description: 'list' === value } );
				},
				__nextHasNoMarginBottom: true,
			} ),
			! usesSavedDisplay && 'grid' === attributes.layout && el( components.RangeControl, {
				label: text.columns,
				value: attributes.columns,
				min: 1,
				max: config.maxColumns,
				onChange: setNumber( 'columns', 1, config.maxColumns ),
				__nextHasNoMarginBottom: true,
			} )
		);

		var contentPanel = ! usesSavedDisplay && el(
			components.PanelBody,
			{ title: text.panelContent, initialOpen: true },
			checklist( 'categoryIds', config.categories, text.categories, text.categoriesHelp ),
			checklist( 'projectIds', config.projects || [], text.projects, text.projectsHelp ),
			el( components.ToggleControl, { label: text.group, checked: attributes.group, onChange: set( 'group' ), __nextHasNoMarginBottom: true } ),
			el( components.ToggleControl, { label: text.names, checked: attributes.names, onChange: set( 'names' ), __nextHasNoMarginBottom: true } ),
			el( components.ToggleControl, { label: text.description, checked: attributes.description, onChange: set( 'description' ), __nextHasNoMarginBottom: true } ),
			el( components.SelectControl, {
				label: text.orderby,
				value: attributes.orderby,
				options: [
					{ value: 'order', label: text.orderPosition },
					{ value: 'name', label: text.orderName },
				],
				onChange: set( 'orderby' ),
				__nextHasNoMarginBottom: true,
			} ),
			el( components.TextControl, {
				label: text.limit,
				help: text.limitHelp,
				type: 'number',
				min: 0,
				max: 500,
				value: String( attributes.limit ),
				onChange: setNumber( 'limit', 0, 500 ),
				__nextHasNoMarginBottom: true,
			} )
		);

		var linksPanel = ! usesSavedDisplay && el(
			components.PanelBody,
			{ title: text.panelLinks, initialOpen: false },
			el( components.ToggleControl, { label: text.link, checked: attributes.link, onChange: set( 'link' ), __nextHasNoMarginBottom: true } ),
			attributes.link && el( components.ToggleControl, { label: text.newTab, checked: attributes.newTab, onChange: set( 'newTab' ), __nextHasNoMarginBottom: true } ),
			attributes.link && el( components.ToggleControl, { label: text.sponsored, checked: attributes.sponsored, onChange: set( 'sponsored' ), __nextHasNoMarginBottom: true } )
		);

		return el(
			Fragment,
			null,
			el( InspectorControls, null, displayPanel, contentPanel, linksPanel ),
			el(
				'div',
				useBlockProps(),
				// Disabled keeps the sponsor links in the preview from being followed.
				el( components.Disabled, null, el( ServerSideRender, { block: config.block, attributes: attributes } ) )
			)
		);
	}

	wp.blocks.registerBlockType( config.block, {
		// Attributes and supports come from blocks/sponsors/block.json, registered on the server.
		title: config.title,
		description: config.summary,
		category: 'widgets',
		icon: 'groups',
		edit: edit,
		save: function () {
			// Rendered on the server.
			return null;
		},
	} );
}( window.wp, window.sponmanBlock ) );
