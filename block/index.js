( function ( blocks, blockEditor, components, element, i18n ) {
	var el = element.createElement;
	var __ = i18n.__;

	blocks.registerBlockType( 'auto-poster-ai-reviews/reviews', {
		edit: function ( props ) {
			return el(
				'div',
				blockEditor.useBlockProps(),
				el(
					components.Placeholder,
					{
						icon: 'star-filled',
						label: __( 'Auto Poster AI Reviews', 'auto-poster-ai-reviews' ),
						instructions: __( 'Paste the widget ID from Widgets in Auto Poster AI. The reviews show on the published page.', 'auto-poster-ai-reviews' ),
					},
					el( components.TextControl, {
						label: __( 'Widget ID', 'auto-poster-ai-reviews' ),
						placeholder: 'wgt_...',
						value: props.attributes.widgetId,
						onChange: function ( value ) {
							props.setAttributes( { widgetId: value.replace( /[^A-Za-z0-9_-]/g, '' ) } );
						},
						__nextHasNoMarginBottom: true,
					} )
				)
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp.blocks, window.wp.blockEditor, window.wp.components, window.wp.element, window.wp.i18n );
