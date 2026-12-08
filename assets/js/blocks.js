/**
 * bitevio blocks in the editor: settings in the sidebar, a live preview drawn by the server.
 * Plain JavaScript using WordPress's own editor libraries (no build step).
 */
( function ( wp ) {
	'use strict';
	var el = wp.element.createElement;
	var useState = wp.element.useState;
	var useEffect = wp.element.useEffect;
	var __ = wp.i18n.__;
	var be = wp.blockEditor;
	var c = wp.components;
	var ServerSideRender = wp.serverSideRender;

	/** Categories and dishes of the connected restaurant (loaded once per editor). */
	var indexPromise = null;
	function useMenuIndex() {
		var state = useState( null );
		var setIndex = state[ 1 ];
		useEffect( function () {
			if ( ! indexPromise ) {
				indexPromise = wp.apiFetch( { path: '/webfymt/v1/menu-index' } ).catch( function () {
					return { connected: false, categories: [] };
				} );
			}
			indexPromise.then( setIndex );
		}, [ setIndex ] );
		return state[ 0 ];
	}

	function toggleIn( list, value ) {
		return list.indexOf( value ) >= 0 ? list.filter( function ( v ) { return v !== value; } ) : list.concat( [ value ] );
	}

	function notConnected( index ) {
		if ( index && ! index.connected ) {
			return el( c.Notice, { status: 'warning', isDismissible: false },
				__( 'Connect your restaurant first: bitevio Ordering in the admin menu.', 'bitevio-online-ordering' ) );
		}
		return null;
	}

	/** The server's preview, not clickable inside the editor. */
	function preview( name, attributes ) {
		return el( c.Disabled, null, el( ServerSideRender, { block: name, attributes: attributes } ) );
	}

	/**
	 * RUN PLUGIN W1: the Style panel every block has (empty = as set in bitevio Ordering > Design).
	 * The colours are the same safe colours as the Design page, so text stays readable.
	 */
	function lookPanel( props, withPhotos ) {
		var a = props.attributes;
		var set = props.setAttributes;
		var asSet = __( 'As set in bitevio Ordering', 'bitevio-online-ordering' );
		var rows = [
			el( c.SelectControl, {
				key: 'color', label: __( 'Colour', 'bitevio-online-ordering' ), value: a.color || '', __nextHasNoMarginBottom: true,
				options: [
					{ label: asSet, value: '' },
					{ label: __( 'Tomato red', 'bitevio-online-ordering' ), value: 'tomato' },
					{ label: __( 'Ocean blue', 'bitevio-online-ordering' ), value: 'ocean' },
					{ label: __( 'Forest green', 'bitevio-online-ordering' ), value: 'forest' },
					{ label: __( 'Teal', 'bitevio-online-ordering' ), value: 'teal' },
					{ label: __( 'Plum', 'bitevio-online-ordering' ), value: 'plum' },
					{ label: __( 'Charcoal', 'bitevio-online-ordering' ), value: 'charcoal' },
				],
				onChange: function ( v ) { set( { color: v } ); },
			} ),
			el( 'div', { key: 'ink', style: { marginTop: '16px' } },
				el( 'p', { className: 'components-base-control__label', style: { marginBottom: '8px', fontWeight: 500 } }, __( 'Text colour', 'bitevio-online-ordering' ) ),
				el( c.ColorPalette, {
					value: a.text_color || undefined, disableCustomColors: false, clearable: true,
					colors: [ { name: __( 'Dark brown', 'bitevio-online-ordering' ), color: '#1b1412' }, { name: __( 'Black', 'bitevio-online-ordering' ), color: '#000000' }, { name: __( 'Dark grey', 'bitevio-online-ordering' ), color: '#2b3a36' } ],
					onChange: function ( v ) { set( { text_color: v || '' } ); },
				} )
			),
			el( c.RangeControl, {
				key: 'radius', label: __( 'Roundness of corners', 'bitevio-online-ordering' ), min: 0, max: 24, allowReset: true,
				value: '' === a.radius || undefined === a.radius ? undefined : Number( a.radius ),
				onChange: function ( v ) { set( { radius: undefined === v || null === v ? '' : String( v ) } ); }, __nextHasNoMarginBottom: true,
			} ),
			el( c.SelectControl, {
				key: 'font', label: __( 'Font', 'bitevio-online-ordering' ), value: a.font || '', __nextHasNoMarginBottom: true,
				options: [
					{ label: asSet, value: '' },
					{ label: __( 'The theme\'s font', 'bitevio-online-ordering' ), value: 'theme' },
					{ label: __( 'bitevio font (Poppins)', 'bitevio-online-ordering' ), value: 'webfymt' },
				],
				onChange: function ( v ) { set( { font: v } ); },
			} ),
		];
		if ( withPhotos ) {
			rows.push( el( c.SelectControl, {
				key: 'photo', label: __( 'Photo size', 'bitevio-online-ordering' ), value: a.photo_size || '', __nextHasNoMarginBottom: true,
				options: [
					{ label: asSet, value: '' },
					{ label: __( 'Small', 'bitevio-online-ordering' ), value: 'small' },
					{ label: __( 'Medium', 'bitevio-online-ordering' ), value: 'medium' },
					{ label: __( 'Large', 'bitevio-online-ordering' ), value: 'large' },
					{ label: __( 'No photos', 'bitevio-online-ordering' ), value: 'none' },
				],
				onChange: function ( v ) { set( { photo_size: v } ); },
			} ) );
		}
		return [ el( c.PanelBody, { key: 'style', title: __( 'Style', 'bitevio-online-ordering' ), initialOpen: false }, rows ), designPanel( props ) ];
	}

	/**
	 * RUN MARKET W2/W3 (2.7.0): the Design panel of every block: columns, gap, colours, border, shadow, font, photo shape,
	 * what to show and what a click does. Empty = the defaults on the plugin's Look page.
	 */
	function designPanel( props ) {
		var a = props.attributes;
		var set = function ( k ) { return function ( v ) { var o = {}; o[ k ] = undefined === v || null === v ? '' : String( v ); props.setAttributes( o ); }; };
		var asSet = __( 'As set in bitevio Ordering', 'bitevio-online-ordering' );
		var nums = function ( max ) { var o = [ { label: asSet, value: '' } ]; for ( var i = 1; i <= max; i++ ) { o.push( { label: String( i ), value: String( i ) } ); } return o; };
		var select = function ( k, label, options ) {
			return el( c.SelectControl, { key: k, label: label, value: a[ k ] || '', options: [ { label: asSet, value: '' } ].concat( options ), onChange: set( k ), __nextHasNoMarginBottom: true } );
		};
		var range = function ( k, label, min, max ) {
			return el( c.RangeControl, { key: k, label: label, min: min, max: max, allowReset: true, value: '' === a[ k ] || undefined === a[ k ] ? undefined : Number( a[ k ] ), onChange: set( k ), __nextHasNoMarginBottom: true } );
		};
		var color = function ( k, label ) {
			return el( 'div', { key: k, style: { marginTop: '12px' } },
				el( 'p', { className: 'components-base-control__label', style: { marginBottom: '8px', fontWeight: 500 } }, label ),
				el( c.ColorPalette, { value: a[ k ] || undefined, clearable: true, onChange: set( k ) } ) );
		};
		var show = [ { label: __( 'Show', 'bitevio-online-ordering' ), value: 'yes' }, { label: __( 'Hide', 'bitevio-online-ordering' ), value: 'no' } ];
		return el( c.PanelBody, { key: 'design', title: __( 'Design', 'bitevio-online-ordering' ), initialOpen: false }, [
			el( c.SelectControl, { key: 'cols_desktop', label: __( 'Columns on a computer', 'bitevio-online-ordering' ), value: a.cols_desktop || '', options: nums( 6 ), onChange: set( 'cols_desktop' ), __nextHasNoMarginBottom: true } ),
			el( c.SelectControl, { key: 'cols_tablet', label: __( 'Columns on a tablet', 'bitevio-online-ordering' ), value: a.cols_tablet || '', options: nums( 4 ), onChange: set( 'cols_tablet' ), __nextHasNoMarginBottom: true } ),
			el( c.SelectControl, { key: 'cols_phone', label: __( 'Columns on a phone', 'bitevio-online-ordering' ), value: a.cols_phone || '', options: nums( 2 ), onChange: set( 'cols_phone' ), __nextHasNoMarginBottom: true } ),
			range( 'gap', __( 'Space between cards', 'bitevio-online-ordering' ), 0, 48 ),
			color( 'card_bg', __( 'Card background', 'bitevio-online-ordering' ) ),
			color( 'ink', __( 'Text colour', 'bitevio-online-ordering' ) ),
			color( 'price_color', __( 'Price colour', 'bitevio-online-ordering' ) ),
			color( 'button_color', __( 'Button colour', 'bitevio-online-ordering' ) ),
			color( 'button_text_color', __( 'Button text colour', 'bitevio-online-ordering' ) ),
			el( c.TextControl, { key: 'button_label', label: __( 'Button text', 'bitevio-online-ordering' ), placeholder: __( 'Order', 'bitevio-online-ordering' ), value: a.button_label || '', onChange: set( 'button_label' ), __nextHasNoMarginBottom: true } ),
			range( 'border_width', __( 'Border width', 'bitevio-online-ordering' ), 0, 8 ),
			select( 'border_style', __( 'Border style', 'bitevio-online-ordering' ), [ { label: __( 'None', 'bitevio-online-ordering' ), value: 'none' }, { label: __( 'Solid', 'bitevio-online-ordering' ), value: 'solid' }, { label: __( 'Dashed', 'bitevio-online-ordering' ), value: 'dashed' }, { label: __( 'Dotted', 'bitevio-online-ordering' ), value: 'dotted' } ] ),
			color( 'border_color', __( 'Border colour', 'bitevio-online-ordering' ) ),
			select( 'shadow', __( 'Shadow', 'bitevio-online-ordering' ), [ { label: __( 'On', 'bitevio-online-ordering' ), value: 'yes' }, { label: __( 'Off', 'bitevio-online-ordering' ), value: 'no' } ] ),
			select( 'font_family', __( 'Font', 'bitevio-online-ordering' ), [ { label: __( 'Theme default', 'bitevio-online-ordering' ), value: 'theme' }, { label: __( 'bitevio font (Poppins)', 'bitevio-online-ordering' ), value: 'webfymt' }, { label: __( 'Phone and computer font', 'bitevio-online-ordering' ), value: 'system' }, { label: __( 'Serif', 'bitevio-online-ordering' ), value: 'serif' } ] ),
			range( 'font_size', __( 'Text size', 'bitevio-online-ordering' ), 11, 28 ),
			select( 'font_weight', __( 'Text weight', 'bitevio-online-ordering' ), [ { label: __( 'Normal', 'bitevio-online-ordering' ), value: '400' }, { label: '500', value: '500' }, { label: '600', value: '600' }, { label: __( 'Bold', 'bitevio-online-ordering' ), value: '700' }, { label: '800', value: '800' } ] ),
			select( 'image_shape', __( 'Photo shape', 'bitevio-online-ordering' ), [ { label: __( 'Square', 'bitevio-online-ordering' ), value: 'square' }, { label: '4:3', value: '43' }, { label: __( 'Round', 'bitevio-online-ordering' ), value: 'round' } ] ),
			select( 'show_photo', __( 'Photo', 'bitevio-online-ordering' ), show ),
			select( 'show_description', __( 'Description', 'bitevio-online-ordering' ), show ),
			select( 'show_price', __( 'Price', 'bitevio-online-ordering' ), show ),
			select( 'show_button', __( 'Button', 'bitevio-online-ordering' ), show ),
			select( 'show_allergens', __( 'Allergens', 'bitevio-online-ordering' ), show ),
			select( 'click', __( 'On click', 'bitevio-online-ordering' ), [
				{ label: __( 'Open this dish in the main menu', 'bitevio-online-ordering' ), value: 'menu' },
				{ label: __( 'Open the order popup with this dish', 'bitevio-online-ordering' ), value: 'popup' },
				{ label: __( 'Open the bitevio ordering page', 'bitevio-online-ordering' ), value: 'page' },
			] ),
		] );
	}

	/** Categories as tick boxes (none ticked = all). */
	function categoryPanel( props, index, open ) {
		var a = props.attributes;
		var cats = ( index && index.categories ) || [];
		return el( c.PanelBody, { key: 'cats', title: __( 'Categories', 'bitevio-online-ordering' ), initialOpen: open },
			el( 'p', { className: 'components-base-control__help' }, __( 'None ticked = all categories.', 'bitevio-online-ordering' ) ),
			cats.map( function ( cat ) {
				return el( c.CheckboxControl, {
					key: cat.id, label: cat.name, checked: a.categories.indexOf( cat.id ) >= 0,
					onChange: function () { props.setAttributes( { categories: toggleIn( a.categories, cat.id ) } ); }, __nextHasNoMarginBottom: true,
				} );
			} )
		);
	}

	/* RUN MENU V8: "Full width" (automatic = on for the menu page the plugin made). */
	function fullWidth( props ) {
		var v = props.attributes.fullWidth;
		return el( c.SelectControl, {
			key: 'full', label: __( 'Full width', 'bitevio-online-ordering' ), __nextHasNoMarginBottom: true,
			help: __( 'Edge to edge across the whole screen. In Elementor, use a full-width section.', 'bitevio-online-ordering' ),
			value: v === true ? 'on' : v === false ? 'off' : '',
			options: [
				{ label: __( 'Automatic (on for your menu page)', 'bitevio-online-ordering' ), value: '' },
				{ label: __( 'On', 'bitevio-online-ordering' ), value: 'on' },
				{ label: __( 'Off', 'bitevio-online-ordering' ), value: 'off' },
			],
			onChange: function ( x ) { props.setAttributes( { fullWidth: x === 'on' ? true : x === 'off' ? false : undefined } ); },
		} );
	}

	function useMenuPanels( props, withDishes ) {
		var a = props.attributes;
		var set = props.setAttributes;
		var index = useMenuIndex();
		var cats = ( index && index.categories ) || [];
		var children = [
			el( c.SelectControl, {
				key: 'layout',
				label: __( 'Layout', 'bitevio-online-ordering' ),
				value: a.layout,
				options: [
					{ label: __( 'As set in bitevio Ordering > Menu display', 'bitevio-online-ordering' ), value: 'default' },
					{ label: __( 'Grid', 'bitevio-online-ordering' ), value: 'grid' },
					{ label: __( 'List', 'bitevio-online-ordering' ), value: 'list' },
				],
				onChange: function ( v ) { set( { layout: v } ); },
				__nextHasNoMarginBottom: true,
			} ),
		];
		if ( a.layout === 'grid' ) {
			children.push( el( c.RangeControl, {
				key: 'columns', label: __( 'Columns on wide screens', 'bitevio-online-ordering' ), min: 1, max: 4, value: a.columns,
				onChange: function ( v ) { set( { columns: v || 3 } ); }, __nextHasNoMarginBottom: true,
			} ) );
		}
		children.push(
			el( c.ToggleControl, { key: 'photos', label: __( 'Show photos', 'bitevio-online-ordering' ), checked: a.photos, onChange: function ( v ) { set( { photos: v } ); }, __nextHasNoMarginBottom: true } ),
			el( c.ToggleControl, { key: 'desc', label: __( 'Show descriptions', 'bitevio-online-ordering' ), checked: a.descriptions, onChange: function ( v ) { set( { descriptions: v } ); }, __nextHasNoMarginBottom: true } ),
			el( c.ToggleControl, { key: 'heads', label: __( 'Show category names', 'bitevio-online-ordering' ), checked: a.headings, onChange: function ( v ) { set( { headings: v } ); }, __nextHasNoMarginBottom: true } )
		);
		if ( ! withDishes ) {
			// RUN MENU T4: categories as tabs (new) or the one long list of plugin 2.5.
			children.unshift( el( c.SelectControl, {
				key: 'catlayout', label: __( 'Category layout', 'bitevio-online-ordering' ), value: a.categoryLayout || 'tabs', __nextHasNoMarginBottom: true,
				options: [
					{ label: __( 'Tabs: the dishes change in place (new)', 'bitevio-online-ordering' ), value: 'tabs' },
					{ label: __( 'One long list (old)', 'bitevio-online-ordering' ), value: 'list' },
				],
				onChange: function ( v ) { set( { categoryLayout: v } ); },
			} ) );
			children.push( fullWidth( props ) );
		}
		if ( withDishes ) {
			children.unshift( el( c.ToggleControl, { key: 'popular', label: __( 'Most popular dishes (photo cards)', 'bitevio-online-ordering' ), help: __( 'Shows the dishes chosen in bitevio > Menu on your site, or the ones marked Popular.', 'bitevio-online-ordering' ), checked: !! a.popular, onChange: function ( v ) { set( { popular: v } ); }, __nextHasNoMarginBottom: true } ) );
		}
		var panels = [ el( c.PanelBody, { key: 'look', title: __( 'Layout', 'bitevio-online-ordering' ) }, children ) ];
		panels.push( el( c.PanelBody, { key: 'cats', title: __( 'Categories', 'bitevio-online-ordering' ), initialOpen: ! withDishes },
			el( 'p', { className: 'components-base-control__help' }, __( 'None ticked = all categories.', 'bitevio-online-ordering' ) ),
			cats.map( function ( cat ) {
				return el( c.CheckboxControl, {
					key: cat.id, label: cat.name, checked: a.categories.indexOf( cat.id ) >= 0,
					onChange: function () { set( { categories: toggleIn( a.categories, cat.id ) } ); }, __nextHasNoMarginBottom: true,
				} );
			} )
		) );
		if ( withDishes ) {
			panels.push( el( c.PanelBody, { key: 'dishes', title: __( 'Dishes', 'bitevio-online-ordering' ) },
				el( 'p', { className: 'components-base-control__help' }, __( 'None ticked = every dish in the chosen categories.', 'bitevio-online-ordering' ) ),
				cats.map( function ( cat ) {
					return el( 'fieldset', { key: cat.id, style: { marginBottom: '12px' } },
						el( 'legend', { style: { fontWeight: 600, marginBottom: '6px' } }, cat.name ),
						cat.dishes.map( function ( d ) {
							return el( c.CheckboxControl, {
								key: d.id, label: d.name, checked: a.dishes.indexOf( d.id ) >= 0,
								onChange: function () { set( { dishes: toggleIn( a.dishes, d.id ) } ); }, __nextHasNoMarginBottom: true,
							} );
						} )
					);
				} )
			) );
		}
		panels.push( lookPanel( props, true ) );
		return { panels: panels, index: index };
	}

	function menuEdit( name, withDishes ) {
		return function MenuEdit( props ) {
			var p = useMenuPanels( props, withDishes );
			return el( 'div', be.useBlockProps(),
				el( be.InspectorControls, null, p.panels ),
				notConnected( p.index ),
				preview( name, props.attributes )
			);
		};
	}

	wp.blocks.registerBlockType( 'webfymt/menu', { edit: menuEdit( 'webfymt/menu', false ), save: function () { return null; } } );
	wp.blocks.registerBlockType( 'webfymt/dishes', { edit: menuEdit( 'webfymt/dishes', true ), save: function () { return null; } } );

	wp.blocks.registerBlockType( 'webfymt/order-button', {
		edit: function ButtonEdit( props ) {
			var a = props.attributes;
			var set = props.setAttributes;
			var index = useMenuIndex();
			var dishes = [ { label: __( 'Whole menu', 'bitevio-online-ordering' ), value: '' } ];
			( ( index && index.categories ) || [] ).forEach( function ( cat ) {
				cat.dishes.forEach( function ( d ) { dishes.push( { label: cat.name + ' › ' + d.name, value: d.id } ); } );
			} );
			return el( 'div', be.useBlockProps(),
				el( be.InspectorControls, null,
					el( c.PanelBody, { title: __( 'Button', 'bitevio-online-ordering' ) },
						el( c.TextControl, { label: __( 'Text', 'bitevio-online-ordering' ), placeholder: __( 'Order online', 'bitevio-online-ordering' ), value: a.text, onChange: function ( v ) { set( { text: v } ); }, __nextHasNoMarginBottom: true } ),
						el( c.SelectControl, { label: __( 'Opens at', 'bitevio-online-ordering' ), value: a.dish, options: dishes, onChange: function ( v ) { set( { dish: v } ); }, __nextHasNoMarginBottom: true } ),
						el( c.SelectControl, {
							label: __( 'Alignment', 'bitevio-online-ordering' ), value: a.align, __nextHasNoMarginBottom: true,
							options: [
								{ label: __( 'Left', 'bitevio-online-ordering' ), value: 'left' },
								{ label: __( 'Centre', 'bitevio-online-ordering' ), value: 'center' },
								{ label: __( 'Right', 'bitevio-online-ordering' ), value: 'right' },
								{ label: __( 'Full width', 'bitevio-online-ordering' ), value: 'full' },
							],
							onChange: function ( v ) { set( { align: v } ); },
						} )
					),
					lookPanel( props, false )
				),
				notConnected( index ),
				preview( 'webfymt/order-button', a )
			);
		},
		save: function () { return null; },
	} );

	wp.blocks.registerBlockType( 'webfymt/hours', {
		edit: function HoursEdit( props ) {
			return el( 'div', be.useBlockProps(),
				el( be.InspectorControls, null,
					el( c.PanelBody, { title: __( 'Opening hours', 'bitevio-online-ordering' ) },
						el( c.ToggleControl, { label: __( 'Show the title', 'bitevio-online-ordering' ), checked: props.attributes.title, onChange: function ( v ) { props.setAttributes( { title: v } ); }, __nextHasNoMarginBottom: true } ),
						el( c.ToggleControl, { label: __( 'Only the open/closed badge', 'bitevio-online-ordering' ), checked: !! props.attributes.badge, onChange: function ( v ) { props.setAttributes( { badge: v } ); }, __nextHasNoMarginBottom: true } ),
						fullWidth( props )
					),
					lookPanel( props, false )
				),
				notConnected( useMenuIndex() ),
				preview( 'webfymt/hours', props.attributes )
			);
		},
		save: function () { return null; },
	} );

	wp.blocks.registerBlockType( 'webfymt/links', {
		edit: function LinksEdit( props ) {
			var a = props.attributes;
			var toggle = function ( key, label ) {
				return el( c.ToggleControl, { label: label, checked: a[ key ], onChange: function ( v ) { var o = {}; o[ key ] = v; props.setAttributes( o ); }, __nextHasNoMarginBottom: true } );
			};
			return el( 'div', be.useBlockProps(),
				el( be.InspectorControls, null,
					el( c.PanelBody, { title: __( 'Guest links', 'bitevio-online-ordering' ) },
						toggle( 'locations', __( 'Choose your restaurant', 'bitevio-online-ordering' ) ),
						toggle( 'reserve', __( 'Book a table', 'bitevio-online-ordering' ) ),
						toggle( 'gift', __( 'Gift cards', 'bitevio-online-ordering' ) ),
						toggle( 'allergens', __( 'Allergens and nutrition', 'bitevio-online-ordering' ) ),
						el( c.SelectControl, { label: __( 'Alignment', 'bitevio-online-ordering' ), value: a.align, options: [
							{ label: __( 'Left', 'bitevio-online-ordering' ), value: 'left' },
							{ label: __( 'Centre', 'bitevio-online-ordering' ), value: 'center' },
							{ label: __( 'Right', 'bitevio-online-ordering' ), value: 'right' },
						], onChange: function ( v ) { props.setAttributes( { align: v } ); }, __nextHasNoMarginBottom: true } )
					),
					lookPanel( props, false )
				),
				notConnected( useMenuIndex() ),
				preview( 'webfymt/links', a )
			);
		},
		save: function () { return null; },
	} );

	/* RUN PLUGIN W1: menu in tabs, one dish, offer banner, stamp card. */
	function toggle( props, key, label ) {
		return el( c.ToggleControl, { key: key, label: label, checked: !! props.attributes[ key ], onChange: function ( v ) { var o = {}; o[ key ] = v; props.setAttributes( o ); }, __nextHasNoMarginBottom: true } );
	}

	wp.blocks.registerBlockType( 'webfymt/category-tabs', {
		edit: function TabsEdit( props ) {
			var a = props.attributes;
			var set = props.setAttributes;
			var index = useMenuIndex();
			var look = [
				el( c.SelectControl, {
					key: 'layout', label: __( 'Layout', 'bitevio-online-ordering' ), value: a.layout, __nextHasNoMarginBottom: true,
					options: [
						{ label: __( 'As set in bitevio Ordering > Menu display', 'bitevio-online-ordering' ), value: 'default' },
						{ label: __( 'Grid', 'bitevio-online-ordering' ), value: 'grid' },
						{ label: __( 'List', 'bitevio-online-ordering' ), value: 'list' },
					],
					onChange: function ( v ) { set( { layout: v } ); },
				} ),
			];
			if ( a.layout === 'grid' ) {
				look.push( el( c.RangeControl, { key: 'columns', label: __( 'Columns on wide screens', 'bitevio-online-ordering' ), min: 1, max: 4, value: a.columns, onChange: function ( v ) { set( { columns: v || 3 } ); }, __nextHasNoMarginBottom: true } ) );
			}
			look.push( toggle( props, 'photos', __( 'Show photos', 'bitevio-online-ordering' ) ), toggle( props, 'descriptions', __( 'Show descriptions', 'bitevio-online-ordering' ) ), fullWidth( props ) );
			return el( 'div', be.useBlockProps(),
				el( be.InspectorControls, null,
					el( c.PanelBody, { title: __( 'Layout', 'bitevio-online-ordering' ) }, look ),
					categoryPanel( props, index, true ),
					lookPanel( props, true )
				),
				notConnected( index ),
				preview( 'webfymt/category-tabs', a )
			);
		},
		save: function () { return null; },
	} );

	wp.blocks.registerBlockType( 'webfymt/dish', {
		edit: function DishEdit( props ) {
			var a = props.attributes;
			var set = props.setAttributes;
			var index = useMenuIndex();
			var dishes = [ { label: __( 'Choose a dish', 'bitevio-online-ordering' ), value: '' } ];
			( ( index && index.categories ) || [] ).forEach( function ( cat ) {
				cat.dishes.forEach( function ( d ) { dishes.push( { label: cat.name + ' › ' + d.name, value: d.id } ); } );
			} );
			return el( 'div', be.useBlockProps(),
				el( be.InspectorControls, null,
					el( c.PanelBody, { title: __( 'Dish', 'bitevio-online-ordering' ) },
						el( c.SelectControl, { label: __( 'Dish', 'bitevio-online-ordering' ), value: a.dish, options: dishes, onChange: function ( v ) { set( { dish: v } ); }, __nextHasNoMarginBottom: true } ),
						el( c.TextControl, { label: __( 'Button text', 'bitevio-online-ordering' ), placeholder: __( 'Add to order', 'bitevio-online-ordering' ), value: a.text, onChange: function ( v ) { set( { text: v } ); }, __nextHasNoMarginBottom: true } ),
						el( c.SelectControl, {
							label: __( 'Layout', 'bitevio-online-ordering' ), value: a.layout, __nextHasNoMarginBottom: true,
							options: [
								{ label: __( 'Photo beside the text', 'bitevio-online-ordering' ), value: 'side' },
								{ label: __( 'Photo above the text', 'bitevio-online-ordering' ), value: 'stack' },
							],
							onChange: function ( v ) { set( { layout: v } ); },
						} ),
						toggle( props, 'photos', __( 'Show photos', 'bitevio-online-ordering' ) ),
						toggle( props, 'descriptions', __( 'Show descriptions', 'bitevio-online-ordering' ) )
					),
					lookPanel( props, false )
				),
				notConnected( index ),
				preview( 'webfymt/dish', a )
			);
		},
		save: function () { return null; },
	} );

	wp.blocks.registerBlockType( 'webfymt/offer', {
		edit: function OfferEdit( props ) {
			var a = props.attributes;
			return el( 'div', be.useBlockProps(),
				el( be.InspectorControls, null,
					el( c.PanelBody, { title: __( 'Offer banner', 'bitevio-online-ordering' ) },
						el( 'p', { className: 'components-base-control__help' }, __( 'Shows an offer that is on right now (made in your bitevio dashboard under Offers). With no offer on, visitors see nothing.', 'bitevio-online-ordering' ) ),
						el( c.SelectControl, {
							label: __( 'Which offer', 'bitevio-online-ordering' ), value: a.offer, __nextHasNoMarginBottom: true,
							options: [
								{ label: __( 'The first one that is on', 'bitevio-online-ordering' ), value: '' },
								{ label: __( 'The second one', 'bitevio-online-ordering' ), value: '2' },
								{ label: __( 'The third one', 'bitevio-online-ordering' ), value: '3' },
							],
							onChange: function ( v ) { props.setAttributes( { offer: v } ); },
						} ),
						toggle( props, 'button', __( 'Show the order button', 'bitevio-online-ordering' ) ),
						el( c.TextControl, { label: __( 'Button text', 'bitevio-online-ordering' ), placeholder: __( 'Order now', 'bitevio-online-ordering' ), value: a.text, onChange: function ( v ) { props.setAttributes( { text: v } ); }, __nextHasNoMarginBottom: true } )
					),
					lookPanel( props, false )
				),
				notConnected( useMenuIndex() ),
				preview( 'webfymt/offer', a )
			);
		},
		save: function () { return null; },
	} );

	wp.blocks.registerBlockType( 'webfymt/stamp-card', {
		edit: function StampEdit( props ) {
			return el( 'div', be.useBlockProps(),
				el( be.InspectorControls, null,
					el( c.PanelBody, { title: __( 'Stamp card', 'bitevio-online-ordering' ) },
						el( 'p', { className: 'components-base-control__help' }, __( 'Shows your stamp card when it is switched on in your bitevio dashboard. Guest star ratings are never shown here: guests were told only you see them.', 'bitevio-online-ordering' ) ),
						toggle( props, 'title', __( 'Show the title', 'bitevio-online-ordering' ) ),
						toggle( props, 'button', __( 'Show the order button', 'bitevio-online-ordering' ) )
					),
					lookPanel( props, false )
				),
				notConnected( useMenuIndex() ),
				preview( 'webfymt/stamp-card', props.attributes )
			);
		},
		save: function () { return null; },
	} );

	/**
	 * RUN MARKET W1 (2.7.0): the ten new blocks. Each has its own few settings, then Style and Design.
	 */
	function newBlock( name, title, help, fields ) {
		wp.blocks.registerBlockType( 'webfymt/' + name, {
			edit: function NewEdit( props ) {
				var a = props.attributes;
				var index = useMenuIndex();
				var set = function ( k ) { return function ( v ) { var o = {}; o[ k ] = v; props.setAttributes( o ); }; };
				var rows = [ el( 'p', { key: 'help', className: 'components-base-control__help' }, help ) ];
				if ( fields.indexOf( 'categories' ) >= 0 ) {
					rows.push( el( c.ToggleControl, { key: 'popular', label: __( 'Popular', 'bitevio-online-ordering' ), help: __( 'The dishes labelled Popular or Featured.', 'bitevio-online-ordering' ), checked: !! a.popular, onChange: set( 'popular' ), __nextHasNoMarginBottom: true } ) );
					if ( ! a.popular ) {
						rows.push( el( 'p', { key: 'cats-help', className: 'components-base-control__help' }, __( 'None ticked = all categories.', 'bitevio-online-ordering' ) ) );
						( ( index && index.categories ) || [] ).forEach( function ( cat ) {
							rows.push( el( c.CheckboxControl, { key: 'c' + cat.id, label: cat.name, checked: ( a.categories || [] ).indexOf( cat.id ) >= 0, onChange: function () { props.setAttributes( { categories: toggleIn( a.categories || [], cat.id ) } ); }, __nextHasNoMarginBottom: true } ) );
						} );
					}
				}
				if ( fields.indexOf( 'layout' ) >= 0 ) {
					rows.push( el( c.SelectControl, { key: 'layout', label: __( 'Layout', 'bitevio-online-ordering' ), value: a.layout, options: [ { label: __( 'Grid', 'bitevio-online-ordering' ), value: 'grid' }, { label: __( 'List', 'bitevio-online-ordering' ), value: 'list' } ], onChange: set( 'layout' ), __nextHasNoMarginBottom: true } ) );
				}
				if ( fields.indexOf( 'count' ) >= 0 ) {
					rows.push( el( c.RangeControl, { key: 'count', label: __( 'How many dishes', 'bitevio-online-ordering' ), min: 1, max: 48, value: Number( a.count ) || 8, onChange: function ( v ) { props.setAttributes( { count: String( v || 8 ) } ); }, __nextHasNoMarginBottom: true } ) );
				}
				if ( fields.indexOf( 'title' ) >= 0 ) {
					rows.push( el( c.TextControl, { key: 'title', label: __( 'Heading', 'bitevio-online-ordering' ), placeholder: __( 'Deal of the day', 'bitevio-online-ordering' ), value: a.title, onChange: set( 'title' ), __nextHasNoMarginBottom: true } ) );
				}
				if ( fields.indexOf( 'style' ) >= 0 ) {
					rows.push( el( c.SelectControl, { key: 'style', label: __( 'Look', 'bitevio-online-ordering' ), value: a.style, options: [ { label: __( 'Tiles', 'bitevio-online-ordering' ), value: 'tiles' }, { label: __( 'Chips', 'bitevio-online-ordering' ), value: 'chips' } ], onChange: set( 'style' ), __nextHasNoMarginBottom: true } ) );
				}
				if ( fields.indexOf( 'placeholder' ) >= 0 ) {
					rows.push( el( c.TextControl, { key: 'placeholder', label: __( 'Text in the search box', 'bitevio-online-ordering' ), placeholder: __( 'Search the menu', 'bitevio-online-ordering' ), value: a.placeholder, onChange: set( 'placeholder' ), __nextHasNoMarginBottom: true } ) );
				}
				if ( fields.indexOf( 'position' ) >= 0 ) {
					rows.push( el( c.SelectControl, { key: 'position', label: __( 'Side', 'bitevio-online-ordering' ), value: a.position, options: [ { label: __( 'Right (left on right-to-left sites)', 'bitevio-online-ordering' ), value: 'end' }, { label: __( 'Left (right on right-to-left sites)', 'bitevio-online-ordering' ), value: 'start' } ], onChange: set( 'position' ), __nextHasNoMarginBottom: true } ) );
					rows.push( el( c.SelectControl, { key: 'empty', label: __( 'While the basket is empty', 'bitevio-online-ordering' ), value: a.empty, options: [ { label: __( 'Hide', 'bitevio-online-ordering' ), value: 'hide' }, { label: __( 'Show', 'bitevio-online-ordering' ), value: 'show' } ], onChange: set( 'empty' ), __nextHasNoMarginBottom: true } ) );
				}
				if ( fields.indexOf( 'align' ) >= 0 ) {
					rows.push( el( c.SelectControl, { key: 'align', label: __( 'Alignment', 'bitevio-online-ordering' ), value: a.align, options: [ { label: __( 'Start', 'bitevio-online-ordering' ), value: 'start' }, { label: __( 'Centre', 'bitevio-online-ordering' ), value: 'center' }, { label: __( 'End', 'bitevio-online-ordering' ), value: 'end' } ], onChange: set( 'align' ), __nextHasNoMarginBottom: true } ) );
				}
				return el( 'div', be.useBlockProps(),
					el( be.InspectorControls, null, el( c.PanelBody, { title: title }, rows ), lookPanel( props, fields.indexOf( 'photos' ) >= 0 ) ),
					notConnected( index ),
					preview( 'webfymt/' + name, a )
				);
			},
			save: function () { return null; },
		} );
	}
	newBlock( 'category-products', __( 'Category products', 'bitevio-online-ordering' ), __( 'Pick one or more categories, or Popular, and show their dishes.', 'bitevio-online-ordering' ), [ 'categories', 'layout', 'count', 'photos' ] );
	newBlock( 'dish-slider', __( 'Dish slider', 'bitevio-online-ordering' ), __( 'Dishes that slide sideways, with arrows.', 'bitevio-online-ordering' ), [ 'categories', 'count', 'photos' ] );
	newBlock( 'featured-dishes', __( 'Featured dishes', 'bitevio-online-ordering' ), __( 'The dishes you marked as Featured in bitevio.', 'bitevio-online-ordering' ), [ 'layout', 'count', 'photos' ] );
	newBlock( 'deal-of-the-day', __( 'Deal of the day', 'bitevio-online-ordering' ), __( 'Your deal of the day with a countdown. Hidden when no deal runs.', 'bitevio-online-ordering' ), [ 'title' ] );
	newBlock( 'category-list', __( 'Category list', 'bitevio-online-ordering' ), __( 'A click filters the Category products on the same page, or opens the menu at that category.', 'bitevio-online-ordering' ), [ 'style' ] );
	newBlock( 'dish-search', __( 'Dish search', 'bitevio-online-ordering' ), __( 'A search box for your menu.', 'bitevio-online-ordering' ), [ 'placeholder', 'photos' ] );
	newBlock( 'open-badge', __( 'Open now badge', 'bitevio-online-ordering' ), __( 'Open or closed, always up to date.', 'bitevio-online-ordering' ), [] );
	newBlock( 'floating-cart', __( 'Floating cart', 'bitevio-online-ordering' ), __( 'The guest\'s basket, following them down the page.', 'bitevio-online-ordering' ), [ 'position' ] );
	newBlock( 'reviews', __( 'Reviews', 'bitevio-online-ordering' ), __( 'Real ratings only, shown when guests agreed and from 5 ratings on.', 'bitevio-online-ordering' ), [] );
	newBlock( 'app-buttons', __( 'App download buttons', 'bitevio-online-ordering' ), __( 'Shown when you typed your store links on the Look page of this plugin.', 'bitevio-online-ordering' ), [ 'align' ] );

	wp.blocks.registerBlockType( 'webfymt/banner', {
		edit: function BannerEdit( props ) {
			return el( 'div', be.useBlockProps(),
				el( be.InspectorControls, null,
					el( c.PanelBody, { title: __( 'Banner', 'bitevio-online-ordering' ) },
						el( c.ToggleControl, { label: __( 'Show the order button', 'bitevio-online-ordering' ), checked: props.attributes.button, onChange: function ( v ) { props.setAttributes( { button: v } ); }, __nextHasNoMarginBottom: true } ),
						fullWidth( props )
					),
					lookPanel( props, false )
				),
				notConnected( useMenuIndex() ),
				preview( 'webfymt/banner', props.attributes )
			);
		},
		save: function () { return null; },
	} );
}( window.wp ) );
