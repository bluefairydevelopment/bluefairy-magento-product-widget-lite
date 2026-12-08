( function ( blocks, element, blockEditor, components, i18n, serverSideRender ) {
	var el = element.createElement;
	var __ = i18n.__;
	var ServerSideRender = serverSideRender && ( serverSideRender.default || serverSideRender );

	function stores() {
		return ( window.bfmpwlStores || [] );
	}

	blocks.registerBlockType( 'bfmpwl/product-widget', {
		edit: function ( props ) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var availableStores = stores();
			var isConfigured = !! ( attributes.storeId && attributes.sku );

			return el(
				element.Fragment,
				{},
				el(
					blockEditor.InspectorControls,
					{},
					el(
						components.PanelBody,
						{ title: __( 'Magento product', 'bluefairy-magento-product-widget-lite' ) },
						el( components.SelectControl, {
							label: __( 'Store', 'bluefairy-magento-product-widget-lite' ),
							value: attributes.storeId,
							options: [ { label: __( '— Select a store —', 'bluefairy-magento-product-widget-lite' ), value: '' } ].concat(
								availableStores.map( function ( store ) {
									return { label: store.label, value: store.id };
								} )
							),
							help: availableStores.length === 0
								? __( 'No Magento stores are configured yet. Add one under Settings → Magento Product Widget.', 'bluefairy-magento-product-widget-lite' )
								: undefined,
							onChange: function ( value ) {
								setAttributes( { storeId: value } );
							},
						} ),
						el( components.TextControl, {
							label: __( 'SKU', 'bluefairy-magento-product-widget-lite' ),
							placeholder: __( 'e.g. WIDGET-1', 'bluefairy-magento-product-widget-lite' ),
							value: attributes.sku,
							onChange: function ( value ) {
								setAttributes( { sku: value } );
							},
						} )
					)
				),
				isConfigured && ServerSideRender
					? el( ServerSideRender, {
						block: 'bfmpwl/product-widget',
						attributes: attributes,
					} )
					: el(
						components.Placeholder,
						{
							icon: 'cart',
							label: __( 'Magento Product', 'bluefairy-magento-product-widget-lite' ),
						},
						isConfigured
							? __( 'Loading preview…', 'bluefairy-magento-product-widget-lite' )
							: __( 'Select a store and enter a SKU in the block settings.', 'bluefairy-magento-product-widget-lite' )
					)
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp.blocks, window.wp.element, window.wp.blockEditor, window.wp.components, window.wp.i18n, window.wp.serverSideRender );
