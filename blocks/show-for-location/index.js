( function ( blocks, element, blockEditor, components, i18n ) {
	var el = element.createElement;
	var __ = i18n.__;
	var InnerBlocks = blockEditor.InnerBlocks;

	blocks.registerBlockType( 'honeill-city/show-for-location', {
		edit: function ( props ) {
			var a = props.attributes;
			var set = function ( key ) {
				return function ( value ) {
					var next = {};
					next[ key ] = value;
					props.setAttributes( next );
				};
			};
			var where = [ a.countries, a.regions, a.cities ].filter( Boolean ).join( ' · ' );
			// More than two characters is a name, not a code, and matches nobody.
			var names = a.countries.split( ',' ).map( function ( country ) {
				return country.trim();
			} ).filter( function ( country ) {
				return country && ! /^[a-z]{1,2}$/i.test( country );
			} );
			var wrong = names.length
				? i18n.sprintf(
					/* translators: %s: what was typed under Countries, with commas between them. */
					__( 'This matches nobody: %s. Under Countries, use two-letter codes such as GB, IE or FR.', 'honeill-visitor-city-detection' ),
					names.join( ', ' )
				)
				: '';
			var summary = wrong || ( where
				? ( a.mode === 'hide' ? __( 'Hidden from visitors in: ', 'honeill-visitor-city-detection' ) : __( 'Only shown to visitors in: ', 'honeill-visitor-city-detection' ) ) + where
				: __( 'Choose where in the block settings. Until then, everyone sees this.', 'honeill-visitor-city-detection' ) );

			return el(
				'div',
				blockEditor.useBlockProps( { className: 'honeill-city-show-editor' } ),
				el(
					blockEditor.InspectorControls,
					null,
					el(
						components.PanelBody,
						{ title: __( 'Location', 'honeill-visitor-city-detection' ) },
						el( components.SelectControl, {
							label: __( 'Visitors who match', 'honeill-visitor-city-detection' ),
							value: a.mode,
							options: [
								{ label: __( 'See this content', 'honeill-visitor-city-detection' ), value: 'show' },
								{ label: __( "Don't see this content", 'honeill-visitor-city-detection' ), value: 'hide' },
							],
							onChange: set( 'mode' ),
							__nextHasNoMarginBottom: true,
						} ),
						el( components.TextControl, {
							label: __( 'Countries', 'honeill-visitor-city-detection' ),
							help: wrong || __( 'Two-letter codes, comma separated, e.g. GB, IE (UK works too)', 'honeill-visitor-city-detection' ),
							value: a.countries,
							onChange: set( 'countries' ),
							__nextHasNoMarginBottom: true,
						} ),
						el( components.TextControl, {
							label: __( 'Regions', 'honeill-visitor-city-detection' ),
							help: __( 'Names or codes, e.g. Scotland or SCT', 'honeill-visitor-city-detection' ),
							value: a.regions,
							onChange: set( 'regions' ),
							__nextHasNoMarginBottom: true,
						} ),
						el( components.TextControl, {
							label: __( 'Cities', 'honeill-visitor-city-detection' ),
							help: __( 'e.g. Newcastle upon Tyne, Sunderland', 'honeill-visitor-city-detection' ),
							value: a.cities,
							onChange: set( 'cities' ),
							__nextHasNoMarginBottom: true,
						} ),
						el( components.TextControl, {
							label: __( 'Label for analytics (optional)', 'honeill-visitor-city-detection' ),
							value: a.label,
							onChange: set( 'label' ),
							__nextHasNoMarginBottom: true,
						} )
					)
				),
				el( 'p', { className: 'honeill-city-show-editor__summary' }, summary ),
				el( InnerBlocks )
			);
		},
		save: function () {
			return el( InnerBlocks.Content );
		},
	} );
} )( window.wp.blocks, window.wp.element, window.wp.blockEditor, window.wp.components, window.wp.i18n );
