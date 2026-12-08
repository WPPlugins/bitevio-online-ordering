<?php
/**
 * The plugin's saved settings (one option) and the safe colour list.
 *
 * @package WebFymt_Online_Ordering
 */

defined( 'ABSPATH' ) || exit;

/**
 * Settings: connection (bitevio address + restaurant) and the dashboard's options. Each dashboard
 * tab saves only its own part; everything is cleaned here before it is stored.
 */
class WebFymt_Settings {

	const OPTION = 'webfymt_settings';

	/**
	 * The colours an owner can choose. Same safe list as the ordering page: white text on them
	 * always passes the 4.5:1 contrast rule.
	 */
	const COLORS = array(
		'tomato'   => array( '#d92d20', '#b42318', '#fdecea' ),
		'ocean'    => array( '#1f5fbf', '#184c99', '#e8f0fc' ),
		'forest'   => array( '#1e7a46', '#17613a', '#e6f4ec' ),
		'teal'     => array( '#0e7470', '#0b5c59', '#e2f3f2' ),
		'plum'     => array( '#7a3e9d', '#62307f', '#f2eaf7' ),
		'charcoal' => array( '#2b3a36', '#1c2724', '#eef2f0' ),
	);

	/**
	 * The groups of settings, and the settings each one owns.
	 */
	const TABS = array(
		'design'   => array( 'color', 'color_custom', 'font', 'radius', 'button_style', 'card_style', 'preset', 'scheme' ),
		'menu'     => array( 'layout', 'columns', 'photo_size', 'photo_shape', 'show_desc', 'show_allergens', 'show_prices', 'show_sold_out', 'cat_order', 'cat_hidden', 'featured' ),
		'hero'     => array( 'hero_kicker', 'hero_title', 'hero_text', 'phone' ),
		'floating' => array( 'floating', 'floating_text', 'position', 'fb_icon', 'fb_offset', 'fb_size', 'fb_pages', 'fb_page_ids', 'fb_devices', 'fb_hide_closed', 'fb_pulse' ),
		'popup'    => array( 'lang', 'popup_width', 'dish_clicks', 'start_mode', 'guest_note' ),
		'bar'      => array( 'bar_mode', 'bar_text' ),
		'seo'      => array( 'schema' ),
	);

	/**
	 * The plugin's pages that save settings (bitevio menu), and the groups each one's form holds.
	 * The old tab names still work (an old form or bookmark saves the same settings).
	 */
	const PAGES = array(
		'look'   => array( 'design' ),
		'menu'   => array( 'menu', 'hero' ),
		// RUN PLUGIN W2: the ordering window has its own page (Checkout); the button page only the button.
		'button'   => array( 'floating' ),
		'checkout' => array( 'popup' ),
		'bar'    => array( 'bar' ),
		'google' => array( 'seo' ),
	);

	/**
	 * Default values.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'origin'         => '',
			'slug'           => '',
			// Design.
			'color'          => '',
			// RUN PLUGIN W2: "custom" uses this colour (only one where white text stays readable).
			'color_custom'   => '',
			// Poppins (bundled with the plugin) gives the look of the design; "theme" uses the theme's fonts.
			'font'           => 'webfymt',
			'radius'         => 14,
			'button_style'   => 'filled',
			'card_style'     => 'border',
			'preset'         => 'classic',
			'scheme'         => 'light',
			// Menu display.
			'layout'         => 'list',
			'columns'        => 3,
			'photo_size'     => 'medium',
			'photo_shape'    => 'circle',
			'show_desc'      => true,
			'show_allergens' => true,
			'show_prices'    => true,
			'show_sold_out'  => true,
			'cat_order'      => array(),
			'cat_hidden'     => array(),
			'featured'       => array(),
			// Top of the menu page (hero): handwritten line, heading (*words* in red) and a short text.
			'hero_kicker'    => '',
			'hero_title'     => '',
			'hero_text'      => '',
			// RUN MENU P6: the phone on the "Questions?" card (empty = no phone shown).
			'phone'          => '',
			// Floating button.
			'floating'       => false,
			'position'       => 'bottom-right',
			'floating_text'  => '',
			'fb_icon'        => 'bag',
			'fb_offset'      => 20,
			'fb_size'        => 'm',
			'fb_pages'       => 'all',
			'fb_page_ids'    => '',
			'fb_devices'     => 'all',
			'fb_hide_closed' => false,
			'fb_pulse'       => false,
			// Ordering popup.
			'lang'           => 'auto',
			'popup_width'    => 'normal',
			'dish_clicks'    => true,
			// RUN PLUGIN W2: what the ordering window starts with ('' = as bitevio decides) and the note box.
			'start_mode'     => '',
			'guest_note'     => true,
			// Announcement bar.
			'bar_mode'       => 'off',
			'bar_text'       => '',
			// SEO.
			'schema'         => true,
			// Pages created by the plugin, and the page that shows popular dishes (step 3 of the setup).
			'menu_page'      => 0,
			'order_page'     => 0,
			'home_page'      => 0,
			// Private key from a connection code (lets the Home page show orders and money). Never exported.
			'site_key'       => '',
			// First-run setup: connect, look, site or done ('' = decided from the connection).
			'setup'          => '',
		);
	}

	/**
	 * The language for the menu, the order button and the ordering page: the one chosen in the
	 * settings, or with "auto" the site's own language when the restaurant offers it in bitevio
	 * (otherwise English). The list of languages comes from bitevio, never from this plugin.
	 *
	 * @return string A language code such as en, de, es or pt-BR.
	 */
	public static function language() {
		$s = self::get();
		if ( 'auto' !== $s['lang'] && self::is_language( $s['lang'] ) ) {
			return $s['lang'];
		}
		$site    = self::site_language();
		$offered = self::offered_languages();
		if ( ! $offered || in_array( $site, $offered, true ) ) {
			return $site;
		}
		return in_array( 'en', $offered, true ) ? 'en' : $site;
	}

	/**
	 * The site's own language as a bitevio language code: "de_DE_formal" -> "de", "pt_BR" -> "pt-BR".
	 *
	 * @return string
	 */
	public static function site_language() {
		$parts = explode( '_', (string) determine_locale() );
		$base  = strtolower( $parts[0] );
		if ( 'pt' === $base ) {
			return ( isset( $parts[1] ) && 'BR' === $parts[1] ) ? 'pt-BR' : 'pt-PT';
		}
		return self::is_language( $base ) ? $base : 'en';
	}

	/**
	 * Is this a language code (en, de, es, pt-BR, sr-Latn)?
	 *
	 * @param mixed $value Value.
	 * @return bool
	 */
	public static function is_language( $value ) {
		return is_string( $value ) && 1 === preg_match( '/^[a-z]{2,3}(-[A-Za-z]{2,4})?$/', $value );
	}

	/**
	 * The languages the restaurant offers, as bitevio said last time (code => own name), or an empty list.
	 *
	 * @return array
	 */
	public static function offered_names() {
		$menu  = get_option( WebFymt_API::BACKUP );
		$codes = ( is_array( $menu ) && isset( $menu['languages'] ) && is_array( $menu['languages'] ) ) ? $menu['languages'] : array();
		$names = ( is_array( $menu ) && isset( $menu['languageNames'] ) && is_array( $menu['languageNames'] ) ) ? $menu['languageNames'] : array();
		$out   = array();
		foreach ( $codes as $code ) {
			if ( self::is_language( $code ) ) {
				$out[ $code ] = isset( $names[ $code ] ) && is_string( $names[ $code ] ) ? $names[ $code ] : $code;
			}
		}
		return $out;
	}

	/**
	 * The codes of the languages the restaurant offers (see offered_names).
	 *
	 * @return array
	 */
	public static function offered_languages() {
		return array_keys( self::offered_names() );
	}

	/**
	 * All settings, with defaults for anything missing.
	 *
	 * @return array
	 */
	public static function get() {
		$saved = get_option( self::OPTION, array() );
		return wp_parse_args( is_array( $saved ) ? $saved : array(), self::defaults() );
	}

	/**
	 * Is the site connected to a restaurant?
	 *
	 * @return bool
	 */
	public static function connected() {
		$s = self::get();
		return '' !== $s['origin'] && '' !== $s['slug'];
	}

	/**
	 * Picks one of the allowed values, else the default.
	 *
	 * @param mixed  $value   Raw value.
	 * @param array  $allowed Allowed values.
	 * @param string $default Default.
	 * @return string
	 */
	private static function one_of( $value, $allowed, $default ) {
		$value = is_string( $value ) ? $value : '';
		return in_array( $value, $allowed, true ) ? $value : $default;
	}

	/**
	 * A list of menu ids (categories or dishes): letters, digits and dashes only, at most 200.
	 *
	 * @param mixed $value Array or comma-separated text.
	 * @return string[]
	 */
	private static function id_list( $value ) {
		if ( is_string( $value ) ) {
			$value = explode( ',', $value );
		}
		$out = array();
		foreach ( (array) $value as $v ) {
			$v = preg_replace( '/[^A-Za-z0-9-]/', '', (string) $v );
			if ( '' !== $v && ! in_array( $v, $out, true ) ) {
				$out[] = substr( $v, 0, 64 );
			}
		}
		return array_slice( $out, 0, 200 );
	}

	/**
	 * Cleans one tab's values (or, without a tab, a whole settings array, e.g. when importing).
	 * The connection is never changed here except by a whole array that passes the checks.
	 *
	 * @param mixed $input Raw form values.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$input = is_array( $input ) ? $input : array();
		$out   = self::get();
		$tab   = isset( $input['_tab'] ) && ( isset( self::TABS[ $input['_tab'] ] ) || isset( self::PAGES[ $input['_tab'] ] ) ) ? $input['_tab'] : 'all';
		$tabs  = 'all' === $tab ? array_keys( self::TABS ) : ( self::PAGES[ $tab ] ?? array( $tab ) );
		$d     = self::defaults();
		// In a whole array a missing tick box keeps its saved value; in a tab form it means "off".
		$flag = function ( $key ) use ( $input, $out, $tab ) {
			return 'all' === $tab && ! array_key_exists( $key, $input ) ? (bool) $out[ $key ] : ! empty( $input[ $key ] );
		};
		$has  = function ( $key ) use ( $input, $tab ) {
			return 'all' !== $tab || array_key_exists( $key, $input );
		};

		if ( 'all' === $tab && isset( $input['origin'], $input['slug'] ) ) {
			$origin = (string) $input['origin'];
			$slug   = (string) $input['slug'];
			$ok     = ( '' === $origin && '' === $slug )
				|| ( preg_match( '#^https?://[A-Za-z0-9.-]+(:\d+)?$#', $origin ) && preg_match( '/^[a-z0-9-]{1,80}$/', $slug ) );
			if ( $ok ) {
				$out['origin'] = $origin;
				$out['slug']   = $slug;
			}
		}

		foreach ( $tabs as $t ) {
			if ( 'design' === $t ) {
				if ( $has( 'color_custom' ) ) {
					$hex                 = sanitize_hex_color( (string) ( $input['color_custom'] ?? '' ) );
					$out['color_custom'] = $hex ? strtolower( $hex ) : '';
				}
				if ( $has( 'color' ) ) {
					$color        = isset( $input['color'] ) ? sanitize_key( $input['color'] ) : '';
					$out['color'] = isset( self::COLORS[ $color ] ) ? $color : '';
					// RUN PLUGIN W2: your own colour, only when white text on it is easy to read (4.5 to 1).
					if ( 'custom' === $color ) {
						if ( self::custom_ok( $out['color_custom'] ) ) {
							$out['color'] = 'custom';
						} elseif ( function_exists( 'add_settings_error' ) ) {
							add_settings_error( self::OPTION, 'webfymt_color', __( 'That colour is too light: white text on it would be hard to read. Choose a darker one.', 'bitevio-online-ordering' ) );
							$out['color'] = (string) self::get()['color'];
						}
					}
				}
				if ( $has( 'font' ) ) {
					$out['font'] = self::one_of( $input['font'] ?? '', array( 'theme', 'webfymt' ), $d['font'] );
				}
				if ( $has( 'radius' ) ) {
					$out['radius'] = isset( $input['radius'] ) ? max( 0, min( 24, absint( $input['radius'] ) ) ) : $d['radius'];
				}
				foreach ( array(
					'button_style' => array( 'filled', 'outline' ),
					'card_style'   => array( 'border', 'shadow', 'flat' ),
					'preset'       => array( 'classic', 'compact', 'cards' ),
					'scheme'       => array( 'light', 'dark', 'auto' ),
				) as $key => $allowed ) {
					if ( $has( $key ) ) {
						$out[ $key ] = self::one_of( $input[ $key ] ?? '', $allowed, $d[ $key ] );
					}
				}
			}
			if ( 'menu' === $t ) {
				if ( $has( 'layout' ) ) {
					$out['layout'] = self::one_of( $input['layout'] ?? '', array( 'grid', 'list' ), 'grid' );
				}
				if ( $has( 'columns' ) ) {
					$out['columns'] = isset( $input['columns'] ) ? max( 1, min( 4, absint( $input['columns'] ) ) ) : 3;
				}
				if ( $has( 'photo_size' ) ) {
					$out['photo_size'] = self::one_of( $input['photo_size'] ?? '', array( 'none', 'small', 'medium', 'large' ), 'medium' );
				}
				if ( $has( 'photo_shape' ) ) {
					$out['photo_shape'] = self::one_of( $input['photo_shape'] ?? '', array( 'square', 'rounded', 'circle' ), 'rounded' );
				}
				foreach ( array( 'show_desc', 'show_allergens', 'show_prices', 'show_sold_out' ) as $key ) {
					$out[ $key ] = $flag( $key );
				}
				if ( isset( $input['cat_pos'] ) && is_array( $input['cat_pos'] ) ) {
					// Positions typed on the Menu display tab: smallest first, empty boxes last.
					$pos = array();
					foreach ( $input['cat_pos'] as $id => $n ) {
						$pos[ (string) $id ] = '' === trim( (string) $n ) ? 9999 : absint( $n );
					}
					asort( $pos, SORT_NUMERIC );
					$input['cat_order'] = array_keys( $pos );
				}
				foreach ( array( 'cat_order', 'cat_hidden', 'featured' ) as $key ) {
					if ( 'all' === $tab ? array_key_exists( $key, $input ) : ! empty( $input['_lists'] ) ) {
						$out[ $key ] = self::id_list( $input[ $key ] ?? array() );
					}
				}
			}
			if ( 'hero' === $t ) {
				foreach ( array(
					'hero_kicker' => 60,
					'hero_title'  => 90,
					'hero_text'   => 240,
				) as $key => $max ) {
					if ( $has( $key ) ) {
						$out[ $key ] = mb_substr( sanitize_text_field( (string) ( $input[ $key ] ?? '' ) ), 0, $max );
					}
				}
				if ( $has( 'phone' ) ) {
					// Digits, spaces, +, -, (, ), / and dots only.
					$out['phone'] = mb_substr( trim( (string) preg_replace( '/[^0-9+\-()\/. ]/', '', sanitize_text_field( (string) ( $input['phone'] ?? '' ) ) ) ), 0, 30 );
				}
			}
			if ( 'floating' === $t ) {
				$out['floating']       = $flag( 'floating' );
				$out['fb_hide_closed'] = $flag( 'fb_hide_closed' );
				$out['fb_pulse']       = $flag( 'fb_pulse' );
				if ( $has( 'floating_text' ) ) {
					$out['floating_text'] = mb_substr( sanitize_text_field( (string) ( $input['floating_text'] ?? '' ) ), 0, 40 );
				}
				if ( $has( 'position' ) ) {
					$out['position'] = self::one_of( $input['position'] ?? '', array( 'bottom-right', 'bottom-left' ), 'bottom-right' );
				}
				foreach ( array(
					'fb_icon'    => array( 'bag', 'cart', 'none' ),
					'fb_size'    => array( 's', 'm', 'l' ),
					'fb_pages'   => array( 'all', 'front', 'ids' ),
					'fb_devices' => array( 'all', 'mobile', 'desktop' ),
				) as $key => $allowed ) {
					if ( $has( $key ) ) {
						$out[ $key ] = self::one_of( $input[ $key ] ?? '', $allowed, $d[ $key ] );
					}
				}
				if ( $has( 'fb_offset' ) ) {
					$out['fb_offset'] = isset( $input['fb_offset'] ) ? max( 0, min( 80, absint( $input['fb_offset'] ) ) ) : 20;
				}
				if ( $has( 'fb_page_ids' ) ) {
					$raw                = $input['fb_page_ids'] ?? '';
					$ids                = array_filter( array_map( 'absint', is_array( $raw ) ? $raw : explode( ',', (string) $raw ) ) );
					$out['fb_page_ids'] = implode( ',', array_slice( array_unique( $ids ), 0, 100 ) );
				}
			}
			if ( 'popup' === $t ) {
				if ( $has( 'lang' ) ) {
					$lang        = is_string( $input['lang'] ?? null ) ? $input['lang'] : '';
					$out['lang'] = self::is_language( $lang ) ? $lang : 'auto';
				}
				if ( $has( 'popup_width' ) ) {
					$out['popup_width'] = self::one_of( $input['popup_width'] ?? '', array( 'narrow', 'normal', 'wide' ), 'normal' );
				}
				$out['dish_clicks'] = $flag( 'dish_clicks' );
				$out['guest_note']  = $flag( 'guest_note' );
				if ( $has( 'start_mode' ) ) {
					$out['start_mode'] = self::one_of( $input['start_mode'] ?? '', array( '', 'pickup', 'delivery' ), '' );
				}
			}
			if ( 'bar' === $t ) {
				if ( $has( 'bar_mode' ) ) {
					$out['bar_mode'] = self::one_of( $input['bar_mode'] ?? '', array( 'off', 'closed', 'holiday', 'custom' ), 'off' );
				}
				if ( $has( 'bar_text' ) ) {
					$out['bar_text'] = mb_substr( sanitize_text_field( (string) ( $input['bar_text'] ?? '' ) ), 0, 200 );
				}
			}
			if ( 'seo' === $t ) {
				$out['schema'] = $flag( 'schema' );
			}
		}
		if ( 'all' === $tab ) {
			foreach ( array( 'menu_page', 'order_page', 'home_page' ) as $key ) {
				if ( isset( $input[ $key ] ) ) {
					$out[ $key ] = absint( $input[ $key ] );
				}
			}
			if ( isset( $input['site_key'] ) ) {
				$key             = (string) $input['site_key'];
				$out['site_key'] = preg_match( '/^wfk_[a-f0-9]{64}$/', $key ) ? $key : '';
			}
			if ( isset( $input['setup'] ) ) {
				$out['setup'] = self::one_of( $input['setup'], array( '', 'connect', 'look', 'site', 'done' ), '' );
			}
		}
		return array_intersect_key( $out, $d );
	}

	/**
	 * Saves a whole settings array (already cleaned).
	 *
	 * @param array $s Settings.
	 */
	private static function store( $s ) {
		// Our sanitize callback runs on update_option too: a whole array passes through it unchanged.
		update_option( self::OPTION, $s, false );
	}

	/**
	 * Saves the connection (called after the API confirmed it).
	 *
	 * @param string $origin bitevio address, e.g. https://example.com.
	 * @param string $slug   Restaurant address name.
	 */
	public static function save_connection( $origin, $slug, $site_key = '' ) {
		$s             = self::get();
		$s['origin']   = $origin;
		$s['slug']     = $slug;
		$s['site_key'] = preg_match( '/^wfk_[a-f0-9]{64}$/', (string) $site_key ) ? $site_key : '';
		self::store( $s );
	}

	/**
	 * The first-run setup step: connect, look, site, or done. Sites connected before the setup
	 * existed are done.
	 *
	 * @return string
	 */
	public static function setup_step() {
		$s = self::get();
		if ( ! self::connected() ) {
			return 'connect';
		}
		return in_array( $s['setup'], array( 'look', 'site' ), true ) ? $s['setup'] : 'done';
	}

	/**
	 * Saves the setup step.
	 *
	 * @param string $step look, site or done.
	 */
	public static function save_setup( $step ) {
		$s          = self::get();
		$s['setup'] = in_array( $step, array( 'look', 'site', 'done' ), true ) ? $step : 'done';
		self::store( $s );
	}

	/**
	 * Forgets the connection.
	 */
	public static function clear_connection() {
		$s             = self::get();
		$s['origin']   = '';
		$s['slug']     = '';
		$s['site_key'] = '';
		$s['setup']    = '';
		self::store( $s );
	}

	/**
	 * Remembers a page the plugin created (Pages tab).
	 *
	 * @param string $key     menu_page, order_page or home_page.
	 * @param int    $page_id Page id.
	 */
	public static function save_page( $key, $page_id ) {
		$s         = self::get();
		$s[ $key ] = absint( $page_id );
		self::store( $s );
	}

	/**
	 * Turns what the owner pasted (a full ordering link or just the address name) into
	 * a bitevio address and a restaurant name. Returns null when it cannot be read.
	 *
	 * @param string $input Pasted text.
	 * @return array|null array( origin, slug )
	 */
	public static function parse_link( $input ) {
		$input = trim( (string) $input );
		if ( preg_match( '/^[a-z0-9-]{1,80}$/', strtolower( $input ) ) ) {
			return array( WEBFYMT_DEFAULT_ORIGIN, strtolower( $input ) );
		}
		$parts = wp_parse_url( $input );
		if ( empty( $parts['scheme'] ) || empty( $parts['host'] ) || ! in_array( $parts['scheme'], array( 'https', 'http' ), true ) ) {
			return null;
		}
		if ( empty( $parts['path'] ) || ! preg_match( '#^/order/([a-z0-9-]{1,80})/?#', strtolower( $parts['path'] ), $m ) ) {
			return null;
		}
		$origin = $parts['scheme'] . '://' . $parts['host'] . ( isset( $parts['port'] ) ? ':' . (int) $parts['port'] : '' );
		return array( $origin, $m[1] );
	}

	/**
	 * The three shades of the colour to use: the owner's choice, else the restaurant's own.
	 *
	 * @param array|null $menu Menu from the API (for the restaurant's own colour).
	 * @return array array( base, deep, tint )
	 */
	public static function colors( $menu = null ) {
		$s = self::get();
		if ( 'custom' === $s['color'] && self::custom_ok( $s['color_custom'] ) ) {
			return self::shades( $s['color_custom'] );
		}
		if ( isset( self::COLORS[ $s['color'] ] ) ) {
			return self::COLORS[ $s['color'] ];
		}
		return self::own_colors( $menu );
	}

	/**
	 * RUN PLUGIN W2: is white text on this colour easy to read (contrast 4.5 to 1 or more)?
	 *
	 * @param string $hex Colour like #1f5fbf.
	 * @return bool
	 */
	public static function custom_ok( $hex ) {
		if ( ! is_string( $hex ) || ! preg_match( '/^#[0-9a-f]{6}$/i', $hex ) ) {
			return false;
		}
		$lum = 0;
		foreach ( array( 0.2126, 0.7152, 0.0722 ) as $i => $w ) {
			$c    = hexdec( substr( $hex, 1 + 2 * $i, 2 ) ) / 255;
			$lum += $w * ( $c <= 0.03928 ? $c / 12.92 : pow( ( $c + 0.055 ) / 1.055, 2.4 ) );
		}
		return ( 1.05 / ( $lum + 0.05 ) ) >= 4.5;
	}

	/**
	 * The three shades for a custom colour: itself, darker (hover), and a very light tint.
	 *
	 * @param string $hex Colour like #1f5fbf.
	 * @return array array( base, deep, tint )
	 */
	public static function shades( $hex ) {
		$mix = function ( $to, $amount ) use ( $hex ) {
			$out = '#';
			for ( $i = 0; $i < 3; $i++ ) {
				$c    = hexdec( substr( $hex, 1 + 2 * $i, 2 ) );
				$out .= sprintf( '%02x', (int) round( $c + ( $to - $c ) * $amount ) );
			}
			return $out;
		};
		return array( strtolower( $hex ), $mix( 0, 0.18 ), $mix( 255, 0.9 ) );
	}

	/**
	 * The restaurant's own colour from bitevio (one of the safe colours), tomato red otherwise.
	 *
	 * @param array|null $menu Menu from the API.
	 * @return array array( base, deep, tint )
	 */
	public static function own_colors( $menu = null ) {
		if ( is_array( $menu ) && ! empty( $menu['restaurant']['brandColor']['base'] ) ) {
			$c = $menu['restaurant']['brandColor'];
			foreach ( self::COLORS as $safe ) {
				if ( strtolower( $safe[0] ) === strtolower( $c['base'] ) ) {
					return $safe;
				}
			}
		}
		return self::COLORS['tomato'];
	}
}
