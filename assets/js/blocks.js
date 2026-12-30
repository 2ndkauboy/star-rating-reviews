/**
 * Editor registration for the Star Rating Reviews blocks.
 *
 * No build step: this plain script relies on the WordPress-provided globals and on the block
 * metadata (title, attributes, etc.) already registered server-side via block.json, which the
 * block editor makes available automatically once register_block_type() has run in PHP.
 */
( function ( blocks, element, blockEditor, components, serverSideRender, i18n ) {
	'use strict';

	var el = element.createElement;
	var Fragment = element.Fragment;
	var __ = i18n.__;
	var InspectorControls = blockEditor.InspectorControls;
	var PanelBody = components.PanelBody;
	var RangeControl = components.RangeControl;
	var TextControl = components.TextControl;

	blocks.registerBlockType( 'srr/recent-reviews', {
		edit: function ( props ) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;

			return el(
				Fragment,
				{},
				el(
					InspectorControls,
					{},
					el(
						PanelBody,
						{ title: __( 'Settings', 'star-rating-reviews' ) },
						el( RangeControl, {
							label: __( 'Number of reviews', 'star-rating-reviews' ),
							value: attributes.number,
							onChange: function ( value ) {
								setAttributes( { number: value } );
							},
							min: 1,
							max: 20,
						} )
					)
				),
				el( serverSideRender, {
					block: 'srr/recent-reviews',
					attributes: attributes,
				} )
			);
		},
		save: function () {
			return null;
		},
	} );

	blocks.registerBlockType( 'srr/rating-summary', {
		edit: function ( props ) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;

			return el(
				Fragment,
				{},
				el(
					InspectorControls,
					{},
					el(
						PanelBody,
						{ title: __( 'Settings', 'star-rating-reviews' ) },
						el( TextControl, {
							label: __( 'Post ID (0 = entire site)', 'star-rating-reviews' ),
							help: __( 'Leave at 0 to summarize every review on the site, or enter the ID of a specific page/post to only summarize reviews attached to it.', 'star-rating-reviews' ),
							type: 'number',
							value: attributes.postId,
							onChange: function ( value ) {
								setAttributes( { postId: parseInt( value, 10 ) || 0 } );
							},
						} )
					)
				),
				el( serverSideRender, {
					block: 'srr/rating-summary',
					attributes: attributes,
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
	window.wp.serverSideRender,
	window.wp.i18n
);
