<?php
/**
 * Blocks and shortcodes: menu, selected dishes, order button, opening hours, banner, guest links,
 * and (RUN PLUGIN W1) category tabs, one dish, offer banner and stamp card. Every one also takes
 * the Style choices (WebFymt_Render::LOOK_KEYS: colour, text colour, roundness, font, photo size).
 *
 * @package WebFymt_Online_Ordering
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registers the blocks (server-rendered) and their matching shortcodes.
 */
class WebFymt_Blocks {

	/**
	 * Block name => render method.
	 */
	const BLOCKS = array(
		'menu'         => 'menu',
		'dishes'       => 'dishes',
		'order-button' => 'button',
		'hours'        => 'hours',
		'banner'       => 'banner',
		'links'        => 'links',
		// RUN PLUGIN W1.
		'category-tabs' => 'tabs',
		'dish'          => 'single_dish',
		'offer'         => 'offer',
		'stamp-card'    => 'stamp_card',
	);

	/**
	 * Shortcode name (after webfymt_ or bitevio_) => method of this class. Both names work.
	 */
	const SHORTCODES = array(
		'menu'          => 'shortcode_menu',
		'dishes'        => 'shortcode_dishes',
		'order_button'  => 'shortcode_button',
		'hours'         => 'shortcode_hours',
		'banner'        => 'shortcode_banner',
		'links'         => 'shortcode_links',
		'category_tabs' => 'shortcode_tabs',
		'dish'          => 'shortcode_dish',
		'offer'         => 'shortcode_offer',
		'stamp_card'    => 'shortcode_stamp_card',
	);

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'rest' ) );
	}

	/**
	 * Registers blocks and shortcodes.
	 */
	public static function register() {
		wp_register_script(
			'webfymt-blocks-editor',
			WEBFYMT_URL . 'assets/js/blocks.js',
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n', 'wp-server-side-render', 'wp-api-fetch' ),
			WEBFYMT_VERSION,
			true
		);
		// RUN PLUGIN W1 / RUN WEBSITE LANGUAGES: the editor texts in every language ship in the plugin (languages/*-webfymt-blocks-editor.json).
		wp_set_script_translations( 'webfymt-blocks-editor', 'bitevio-online-ordering', WEBFYMT_DIR . 'languages' );
		wp_register_style( 'webfymt-editor', WEBFYMT_URL . 'assets/css/webfymt.css', array(), WEBFYMT_VERSION );

		foreach ( self::BLOCKS as $name => $method ) {
			register_block_type(
				WEBFYMT_DIR . 'blocks/' . $name,
				array(
					'render_callback' => function ( $attributes ) use ( $method ) {
						$attributes = is_array( $attributes ) ? $attributes : array();
						$html       = WebFymt_Render::with_look(
							$attributes,
							function () use ( $method, $attributes ) {
								return WebFymt_Render::$method( $attributes );
							}
						);
						// RUN MARKET W2/W3: the widget's style controls and click behaviour (one wrapper, CSS variables).
						$html = WebFymt_Design::wrap( $attributes, $html );
						// The standard block wrapper: alignment (wide/full) and the theme's block spacing.
						return '' === $html ? '' : '<div ' . get_block_wrapper_attributes() . '>' . $html . '</div>';
					},
				)
			);
		}

		// RUN MARKET W1 (2.7.0): the ten new widgets, each a block and a shortcode (and an Elementor widget).
		foreach ( WebFymt_Widgets::ALL as $name => $how ) {
			$method = $how[0];
			register_block_type(
				WEBFYMT_DIR . 'blocks/' . $name,
				array(
					'render_callback' => function ( $attributes ) use ( $method ) {
						$attributes = is_array( $attributes ) ? $attributes : array();
						$html       = WebFymt_Design::wrap(
							$attributes,
							WebFymt_Render::with_look(
								$attributes,
								function () use ( $method, $attributes ) {
									return WebFymt_Widgets::$method( $attributes );
								}
							)
						);
						return '' === $html ? '' : '<div ' . get_block_wrapper_attributes() . '>' . $html . '</div>';
					},
				)
			);
			$shortcode = function ( $atts ) use ( $method ) {
				$atts = shortcode_atts( array_merge( WebFymt_Widgets::OPTIONS[ $method ], WebFymt_Render::LOOK_KEYS, WebFymt_Design::KEYS ), $atts );
				return WebFymt_Design::wrap(
					$atts,
					WebFymt_Render::with_look(
						$atts,
						function () use ( $method, $atts ) {
							return WebFymt_Widgets::$method( $atts );
						}
					)
				);
			};
			add_shortcode( 'webfymt_' . $how[1], $shortcode );
			add_shortcode( 'bitevio_' . $how[1], $shortcode );
		}

		// [webfymt_…] and (RUN BRAND N3) the same with the new name [bitevio_…]: both keep working.
		foreach ( self::SHORTCODES as $name => $method ) {
			add_shortcode( 'webfymt_' . $name, array( __CLASS__, $method ) );
			add_shortcode( 'bitevio_' . $name, array( __CLASS__, $method ) );
		}
	}

	/**
	 * Shortcode options with the Style choices added, drawn with that look.
	 *
	 * @param array        $defaults Options and their defaults.
	 * @param array|string $atts     What the shortcode says.
	 * @param string       $tag      Shortcode name (for the shortcode_atts filter).
	 * @param callable     $draw     Gets the options, returns HTML.
	 * @return string
	 */
	private static function styled( $defaults, $atts, $tag, $draw ) {
		$atts = shortcode_atts( array_merge( $defaults, WebFymt_Render::LOOK_KEYS, WebFymt_Design::KEYS ), $atts, $tag );
		// RUN MARKET W2/W3: the style controls and click behaviour work on the old shortcodes too.
		return WebFymt_Design::wrap(
			$atts,
			WebFymt_Render::with_look(
				$atts,
				function () use ( $draw, $atts ) {
					return call_user_func( $draw, $atts );
				}
			)
		);
	}

	/**
	 * [webfymt_menu layout="grid|list" columns="3" photos="yes" descriptions="yes" categories="Pizza,Pasta"]
	 * Without layout and columns, the Menu display tab decides. RUN MENU: category_layout="tabs" (new
	 * default) or "list" (one long list, as in plugin 2.5); full="yes|no" (empty: on for the menu page).
	 *
	 * @param array|string $atts Shortcode options.
	 * @return string
	 */
	public static function shortcode_menu( $atts ) {
		return self::styled(
			array(
				'layout'          => '',
				'columns'         => '',
				'photos'          => 'yes',
				'descriptions'    => 'yes',
				'headings'        => 'yes',
				'categories'      => '',
				'category_layout' => '',
				'full'            => '',
			),
			$atts,
			'webfymt_menu',
			array( 'WebFymt_Render', 'menu' )
		);
	}

	/**
	 * [webfymt_dishes category="Pizza"], [webfymt_dishes dishes="ID1,ID2"] or [webfymt_dishes popular="yes" count="6"]
	 *
	 * @param array|string $atts Shortcode options.
	 * @return string
	 */
	public static function shortcode_dishes( $atts ) {
		return self::styled(
			array(
				'category'     => '',
				'dishes'       => '',
				'layout'       => '',
				'columns'      => '',
				'photos'       => 'yes',
				'descriptions' => 'yes',
				'headings'     => 'no',
				'popular'      => 'no',
				'count'        => '6',
			),
			$atts,
			'webfymt_dishes',
			function ( $a ) {
				$a['categories'] = $a['category'];
				return WebFymt_Render::dishes( $a );
			}
		);
	}

	/**
	 * [webfymt_order_button text="Order online" dish="ID" align="left|center|right|full"]
	 *
	 * @param array|string $atts Shortcode options.
	 * @return string
	 */
	public static function shortcode_button( $atts ) {
		return self::styled(
			array(
				'text'  => '',
				'dish'  => '',
				'align' => 'left',
			),
			$atts,
			'webfymt_order_button',
			array( 'WebFymt_Render', 'button' )
		);
	}

	/**
	 * [webfymt_hours title="yes" badge="no"] (badge="yes": only the open/closed badge)
	 *
	 * @param array|string $atts Shortcode options.
	 * @return string
	 */
	public static function shortcode_hours( $atts ) {
		return self::styled(
			array(
				'title' => 'yes',
				'badge' => 'no',
				'full'  => '',
			),
			$atts,
			'webfymt_hours',
			array( 'WebFymt_Render', 'hours' )
		);
	}

	/**
	 * [webfymt_banner button="yes"]
	 *
	 * @param array|string $atts Shortcode options.
	 * @return string
	 */
	public static function shortcode_banner( $atts ) {
		return self::styled(
			array(
				'button' => 'yes',
				'full'   => '',
			),
			$atts,
			'webfymt_banner',
			array( 'WebFymt_Render', 'banner' )
		);
	}

	/**
	 * [webfymt_links locations="yes" reserve="yes" gift="yes" allergens="yes" align="left"]
	 * Only the pages the restaurant has switched on are shown.
	 *
	 * @param array|string $atts Shortcode options.
	 * @return string
	 */
	public static function shortcode_links( $atts ) {
		return self::styled( array( 'locations' => 'yes', 'reserve' => 'yes', 'gift' => 'yes', 'allergens' => 'yes', 'align' => 'left' ), $atts, 'webfymt_links', array( 'WebFymt_Render', 'links' ) );
	}

	/**
	 * [bitevio_category_tabs categories="Pizza,Pasta" layout="list|grid" columns="3" photos="yes" descriptions="yes"]
	 *
	 * @param array|string $atts Shortcode options.
	 * @return string
	 */
	public static function shortcode_tabs( $atts ) {
		return self::styled(
			array(
				'categories'   => '',
				'layout'       => '',
				'columns'      => '',
				'photos'       => 'yes',
				'descriptions' => 'yes',
				'full'         => '',
			),
			$atts,
			'webfymt_category_tabs',
			array( 'WebFymt_Render', 'tabs' )
		);
	}

	/**
	 * [bitevio_dish dish="ID or name" text="Add to order" layout="side|stack" photos="yes" descriptions="yes"]
	 *
	 * @param array|string $atts Shortcode options.
	 * @return string
	 */
	public static function shortcode_dish( $atts ) {
		return self::styled(
			array(
				'dish'         => '',
				'text'         => '',
				'layout'       => 'side',
				'photos'       => 'yes',
				'descriptions' => 'yes',
			),
			$atts,
			'webfymt_dish',
			array( 'WebFymt_Render', 'single_dish' )
		);
	}

	/**
	 * [bitevio_offer offer="1" button="yes" text="Order now"] (offer: 1-3 or the offer's name)
	 *
	 * @param array|string $atts Shortcode options.
	 * @return string
	 */
	public static function shortcode_offer( $atts ) {
		return self::styled(
			array(
				'offer'  => '',
				'button' => 'yes',
				'text'   => '',
			),
			$atts,
			'webfymt_offer',
			array( 'WebFymt_Render', 'offer' )
		);
	}

	/**
	 * [bitevio_stamp_card title="yes" button="yes"]
	 *
	 * @param array|string $atts Shortcode options.
	 * @return string
	 */
	public static function shortcode_stamp_card( $atts ) {
		return self::styled(
			array(
				'title'  => 'yes',
				'button' => 'yes',
			),
			$atts,
			'webfymt_stamp_card',
			array( 'WebFymt_Render', 'stamp_card' )
		);
	}

	/**
	 * Editor-only list of categories and dishes, for the block settings.
	 */
	public static function rest() {
		register_rest_route(
			'webfymt/v1',
			'/menu-index',
			array(
				'methods'             => 'GET',
				'permission_callback' => function () {
					return current_user_can( 'edit_posts' );
				},
				'callback'            => function () {
					$menu = WebFymt_Api::menu();
					if ( ! $menu ) {
						return array(
							'connected'  => false,
							'categories' => array(),
						);
					}
					$cats = array();
					foreach ( $menu['categories'] as $c ) {
						$dishes = array();
						foreach ( $c['dishes'] as $d ) {
							$dishes[] = array(
								'id'   => $d['id'],
								'name' => $d['name'],
							);
						}
						$cats[] = array(
							'id'     => $c['id'],
							'name'   => $c['name'],
							'dishes' => $dishes,
						);
					}
					return array(
						'connected'  => true,
						'restaurant' => $menu['restaurant']['name'],
						'categories' => $cats,
					);
				},
			)
		);
	}
}
