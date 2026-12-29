( function ( blocks, element, blockEditor, components, i18n ) {
	var el = element.createElement;
	var __ = i18n.__;

	blocks.registerBlockType( 'honeill-city/nearest-location', {
		edit: function ( props ) {
			return el(
				'div',
				blockEditor.useBlockProps(),
				el(
					blockEditor.InspectorControls,
					null,
					el(
						components.PanelBody,
						{ title: __( 'Locations', 'honeill-visitor-city-detection' ) },
						el( components.RangeControl, {
							label: __( 'How many to show (0 = all)', 'honeill-visitor-city-detection' ),
							value: props.attributes.count,
							min: 0,
							max: 20,
							onChange: function ( value ) {
								props.setAttributes( { count: value || 0 } );
							},
							__nextHasNoMarginBottom: true,
						} )
					)
				),
				el(
					components.Placeholder,
					{ icon: 'location-alt', label: __( 'Nearest location', 'honeill-visitor-city-detection' ) },
					__( 'Visitors see your Locations with the nearest first. Editors add and change them under Locations in the menu, administrators on the Locations tab under Settings → HONeill Visitor Country Detection.', 'honeill-visitor-city-detection' )
				)
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp.blocks, window.wp.element, window.wp.blockEditor, window.wp.components, window.wp.i18n );
