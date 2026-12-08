<?php
/**
 * RUN MARKET W2 + W3 (plugin 2.7.0): the style controls and the click behaviour of EVERY bitevio widget, old and new,
 * the same in the block editor sidebar, Elementor's Style tab and the shortcodes. Everything becomes CSS variables
 * and a few classes on ONE wrapper around the widget (never inline styles per card): columns (desktop / tablet /
 * phone), gap, card background, text, price and button colours, button text, border, corner radius (the existing
 * "radius"), shadow, font family, size and weight, image shape, and show/hide of photo, description, price, button,
 * allergens. Empty = the global defaults on the plugin's Look page ("Use my theme's colours" leaves colours alone).
 *
 * @package WebFymt_Online_Ordering
 */

defined( 'ABSPATH' ) || exit;

/**
 * Style controls and click behaviour.
 */
class WebFymt_Design {

	/**
	 * Every design option (attribute / shortcode / Elementor control) and its "not set" value.
	 */
	const KEYS = array(
		'cols_desktop'      => '',
		'cols_tablet'       => '',
		'cols_phone'        => '',
		'gap'               => '',
		'card_bg'           => '',
		'ink'               => '',
		'price_color'       => '',
		'button_color'      => '',
		'button_text_color' => '',
		'button_label'      => '',
		'border_width'      => '',
		'border_style'      => '',
		'border_color'      => '',
		'shadow'            => '',
		'font_family'       => '',
		'font_size'         => '',
		'font_weight'       => '',
		'image_shape'       => '',
		'show_photo'        => '',
		'show_description'  => '',
		'show_price'        => '',
		'show_button'       => '',
		'show_allergens'    => '',
		'click'             => '',
	);

	/** Colour keys (only #hex colours are kept). */
	const COLOR_KEYS = array( 'card_bg', 'ink', 'price_color', 'button_color', 'button_text_color', 'border_color' );

	/** Show/hide switches and the part each one hides. */
	const SHOW_KEYS = array( 'show_photo', 'show_description', 'show_price', 'show_button', 'show_allergens' );

	/** Font families ("theme" first: the theme's own font). */
	const FONTS = array(
		'theme'   => 'inherit',
		'webfymt' => 'Poppins,"WebFymt Poppins",system-ui,sans-serif',
		'system'  => 'system-ui,-apple-system,"Segoe UI",Roboto,sans-serif',
		'serif'   => 'Georgia,"Times New Roman",serif',
	);

	/** W3: what a click on a dish does. */
	const CLICKS = array( 'menu', 'popup', 'page' );

	/** The global defaults option (Look page). */
	const OPTION = 'webfymt_design';

	/**
	 * The global defaults: every key empty, and "Use my theme's colours" (on = the widgets take no colours).
	 *
	 * @return array
	 */
	public static function defaults() {
		$saved = get_option( self::OPTION, array() );
		$out   = self::clean( is_array( $saved ) ? $saved : array() );
		$out['theme_colors'] = ! empty( $saved['theme_colors'] );
		return $out;
	}

	/**
	 * Saves the global defaults from the Look page form.
	 *
	 * @param array $input Raw input.
	 */
	public static function save_defaults( $input ) {
		$clean                 = self::clean( is_array( $input ) ? $input : array() );
		$clean['theme_colors'] = ! empty( $input['theme_colors'] );
		// App download buttons: the store links (checked again when shown: only Google Play and the App Store).
		foreach ( array( 'store_android', 'store_ios' ) as $k ) {
			$clean[ $k ] = isset( $input[ $k ] ) ? esc_url_raw( trim( (string) $input[ $k ] ), array( 'https' ) ) : '';
		}
		update_option( self::OPTION, $clean, false );
	}

	/**
	 * Checks every option: only allowed values survive (anything else = not set).
	 *
	 * @param array $a Raw options (block attributes, shortcode attributes or Elementor settings).
	 * @return array Every KEYS key, cleaned.
	 */
	public static function clean( $a ) {
		$out = self::KEYS;
		foreach ( array( 'cols_desktop' => 6, 'cols_tablet' => 4, 'cols_phone' => 2 ) as $k => $max ) {
			$v = self::number( $a[ $k ] ?? '' );
			if ( null !== $v ) {
				$out[ $k ] = (string) max( 1, min( $max, (int) $v ) );
			}
		}
		foreach ( array( 'gap' => array( 0, 48 ), 'border_width' => array( 0, 8 ), 'font_size' => array( 11, 28 ) ) as $k => $range ) {
			$v = self::number( $a[ $k ] ?? '' );
			if ( null !== $v ) {
				$out[ $k ] = (string) max( $range[0], min( $range[1], (int) $v ) );
			}
		}
		foreach ( self::COLOR_KEYS as $k ) {
			$hex = isset( $a[ $k ] ) && is_string( $a[ $k ] ) ? sanitize_hex_color( trim( $a[ $k ] ) ) : '';
			$out[ $k ] = $hex ? strtolower( $hex ) : '';
		}
		$out['button_label'] = isset( $a['button_label'] ) ? mb_substr( sanitize_text_field( (string) $a['button_label'] ), 0, 40 ) : '';
		$pick                = function ( $k, $allowed ) use ( $a ) {
			$v = isset( $a[ $k ] ) ? strtolower( trim( (string) $a[ $k ] ) ) : '';
			return in_array( $v, $allowed, true ) ? $v : '';
		};
		$out['border_style'] = $pick( 'border_style', array( 'none', 'solid', 'dashed', 'dotted' ) );
		$out['shadow']       = self::yes_no( $a['shadow'] ?? '' );
		$out['font_family']  = $pick( 'font_family', array_keys( self::FONTS ) );
		$out['font_weight']  = $pick( 'font_weight', array( '400', '500', '600', '700', '800' ) );
		$out['image_shape']  = $pick( 'image_shape', array( 'square', '43', 'round' ) );
		foreach ( self::SHOW_KEYS as $k ) {
			$out[ $k ] = self::yes_no( $a[ $k ] ?? '' );
		}
		$out['click'] = $pick( 'click', self::CLICKS );
		return $out;
	}

	/**
	 * "yes", "no" or "" (not set) from a switch (true/false, "yes"/"no", "1"/"0", Elementor's "yes"/"").
	 *
	 * @param mixed $v Value.
	 * @return string
	 */
	private static function yes_no( $v ) {
		if ( true === $v ) {
			return 'yes';
		}
		if ( false === $v ) {
			return 'no';
		}
		$v = strtolower( trim( (string) $v ) );
		if ( in_array( $v, array( 'yes', '1', 'true', 'on', 'show' ), true ) ) {
			return 'yes';
		}
		return in_array( $v, array( 'no', '0', 'false', 'off', 'hide' ), true ) ? 'no' : '';
	}

	/**
	 * A number from text or an Elementor slider (array( 'size' => 12 )), or null.
	 *
	 * @param mixed $v Value.
	 * @return float|null
	 */
	private static function number( $v ) {
		if ( is_array( $v ) ) {
			$v = $v['size'] ?? '';
		}
		return ( '' !== $v && null !== $v && is_numeric( $v ) ) ? (float) $v : null;
	}

	/**
	 * The widget's own choices on top of the global defaults (own wins; "Use my theme's colours" drops the
	 * default colours, never the widget's own).
	 *
	 * @param array $a Raw options.
	 * @return array
	 */
	public static function resolve( $a ) {
		$own  = self::clean( is_array( $a ) ? $a : array() );
		$def  = self::defaults();
		$out  = array();
		foreach ( self::KEYS as $k => $none ) {
			$fallback = ( $def['theme_colors'] && in_array( $k, self::COLOR_KEYS, true ) ) ? '' : ( $def[ $k ] ?? '' );
			$out[ $k ] = '' !== $own[ $k ] ? $own[ $k ] : $fallback;
		}
		return $out;
	}

	/**
	 * The CSS variables (one style attribute on the wrapper) for the resolved choices.
	 *
	 * @param array $d Resolved choices.
	 * @return string Unescaped CSS (escape with esc_attr).
	 */
	public static function vars( $d ) {
		$map = array(
			'cols_desktop'      => array( '--wfd-cols', '' ),
			'cols_tablet'       => array( '--wfd-cols-t', '' ),
			'cols_phone'        => array( '--wfd-cols-p', '' ),
			'gap'               => array( '--wfd-gap', 'px' ),
			'card_bg'           => array( '--wfd-card-bg', '' ),
			'ink'               => array( '--wfd-ink', '' ),
			'price_color'       => array( '--wfd-price', '' ),
			'button_color'      => array( '--wfd-btn', '' ),
			'button_text_color' => array( '--wfd-btn-ink', '' ),
			'border_width'      => array( '--wfd-bw', 'px' ),
			'border_style'      => array( '--wfd-bs', '' ),
			'border_color'      => array( '--wfd-bc', '' ),
			'font_size'         => array( '--wfd-fs', 'px' ),
			'font_weight'       => array( '--wfd-fw', '' ),
		);
		$css = '';
		foreach ( $map as $k => $v ) {
			if ( '' !== ( $d[ $k ] ?? '' ) ) {
				$css .= $v[0] . ':' . $d[ $k ] . $v[1] . ';';
			}
		}
		if ( '' !== ( $d['font_family'] ?? '' ) ) {
			$css .= '--wfd-ff:' . self::FONTS[ $d['font_family'] ] . ';';
		}
		return $css;
	}

	/**
	 * The classes for the resolved choices (shadow, image shape, hidden parts).
	 *
	 * @param array $d Resolved choices.
	 * @return string
	 */
	public static function classes( $d ) {
		$c = array( 'webfymt-design' );
		if ( '' !== $d['shadow'] ) {
			$c[] = 'yes' === $d['shadow'] ? 'wf-shadow' : 'wf-no-shadow';
		}
		if ( '' !== $d['image_shape'] ) {
			$c[] = 'wf-img-' . $d['image_shape'];
		}
		foreach ( self::SHOW_KEYS as $k ) {
			if ( 'no' === $d[ $k ] ) {
				$c[] = 'wf-hide-' . substr( $k, 5 );
			}
		}
		foreach ( array( 'cols_desktop', 'gap', 'card_bg', 'ink', 'price_color', 'button_color', 'border_width', 'border_style', 'font_family', 'font_size', 'font_weight' ) as $k ) {
			if ( '' !== $d[ $k ] ) {
				$c[] = 'wf-has-' . str_replace( '_', '-', $k );
			}
		}
		return implode( ' ', $c );
	}

	/**
	 * W3: what a click on a dish does here (own choice, else the global default, else "popup" as before).
	 *
	 * @param array $d Resolved choices.
	 * @return string menu|popup|page
	 */
	public static function click( $d ) {
		return '' !== ( $d['click'] ?? '' ) ? $d['click'] : 'popup';
	}

	/**
	 * Wraps one widget's HTML in the design wrapper (nothing to wrap = nothing changes).
	 *
	 * @param array  $a    Raw options.
	 * @param string $html The widget's HTML.
	 * @return string
	 */
	public static function wrap( $a, $html ) {
		if ( '' === trim( (string) $html ) ) {
			return (string) $html;
		}
		$d     = self::resolve( $a );
		$click = self::click( $d );
		$label = '' !== $d['button_label'] ? ' data-wf-button="' . esc_attr( $d['button_label'] ) . '"' : '';
		$menu  = 'menu' === $click ? ' data-wf-menu="' . esc_url( self::menu_url() ) . '"' : '';
		if ( 'popup' === $click && '' === self::vars( $d ) && 'webfymt-design' === self::classes( $d ) && '' === $label ) {
			return (string) $html; // Nothing chosen anywhere: exactly the HTML of plugin 2.6.
		}
		WebFymt_Assets::need_widgets();
		return '<div class="' . esc_attr( self::classes( $d ) ) . '" style="' . esc_attr( self::vars( $d ) ) . '" data-wf-click="' . esc_attr( $click ) . '"' . $menu . $label . '>' . $html . '</div>';
	}

	/**
	 * W3 "Open this dish in the main menu": the site's menu page (the one the plugin made, else the first page
	 * with a bitevio menu), or '' (then the dish opens in the order popup).
	 *
	 * @return string
	 */
	public static function menu_url() {
		$page = class_exists( 'WebFymt_Admin' ) ? WebFymt_Admin::created_page( 'menu' ) : null;
		return $page ? (string) get_permalink( $page ) : '';
	}
}
