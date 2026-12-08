<?php
/**
 * Styles and the order button script: loaded only on pages that use a bitevio block or
 * shortcode, or everywhere when the floating button is switched on.
 *
 * The script is a copy bundled with this plugin (no file is loaded from bitevio). It opens the
 * ordering window from bitevio only when a visitor clicks to order.
 *
 * @package WebFymt_Online_Ordering
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registers and prints the plugin's CSS and JS when needed.
 */
class WebFymt_Assets {

	const SCRIPT   = 'webfymt-order';
	const STYLE    = 'webfymt';
	const TEMPLATE = 'webfymt-full-width';

	/**
	 * Was the script requested on this page?
	 *
	 * @var bool
	 */
	private static $script = false;

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register' ), 5 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'early' ), 20 );
		add_filter( 'script_loader_tag', array( __CLASS__, 'script_attributes' ), 10, 2 );
		add_action( 'wp_body_open', array( __CLASS__, 'bar' ) );
		// RUN MENU P0/V8: the full-width page template (classic themes; block themes use full-width blocks).
		add_filter( 'theme_page_templates', array( __CLASS__, 'page_templates' ) );
		add_filter( 'template_include', array( __CLASS__, 'page_template' ), 20 );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
		add_filter( 'render_block_core/post-title', array( __CLASS__, 'hide_title' ), 10, 3 );
	}

	/**
	 * Is this the menu page the plugin made, or a page that chose the full-width template?
	 *
	 * @return bool
	 */
	public static function is_menu_page() {
		if ( ! is_page() ) {
			return false;
		}
		$id   = (int) get_queried_object_id();
		$menu = WebFymt_Admin::created_page( 'menu' );
		return ( $menu && $menu->ID === $id ) || self::TEMPLATE === get_page_template_slug( $id );
	}

	/**
	 * A body class for the menu page (block themes: the hero starts right under the header).
	 *
	 * @param string[] $classes Classes.
	 * @return string[]
	 */
	public static function body_class( $classes ) {
		if ( self::is_menu_page() ) {
			$classes[] = 'webfymt-menu-page';
		}
		return $classes;
	}

	/**
	 * Block themes: on the menu page the theme's big page title is kept only for screen readers and
	 * search engines (the hero is the visible heading).
	 *
	 * @param string   $html     Block HTML.
	 * @param array    $block    Block.
	 * @param WP_Block $instance Block instance.
	 * @return string
	 */
	public static function hide_title( $html, $block, $instance = null ) {
		$post = is_object( $instance ) && isset( $instance->context['postId'] ) ? (int) $instance->context['postId'] : 0;
		if ( '' === $html || ! self::is_menu_page() || $post !== (int) get_queried_object_id() ) {
			return $html;
		}
		return '<h1 class="screen-reader-text">' . esc_html( get_the_title( $post ) ) . '</h1>';
	}

	/**
	 * The template name in the page editor's Template list.
	 *
	 * @param array $templates Templates.
	 * @return array
	 */
	public static function page_templates( $templates ) {
		if ( function_exists( 'wp_is_block_theme' ) && wp_is_block_theme() ) {
			return $templates;
		}
		$templates[ self::TEMPLATE ] = __( 'bitevio full width (no theme title)', 'bitevio-online-ordering' );
		return $templates;
	}

	/**
	 * Uses the full-width template on the menu page the plugin made (unless another template was
	 * chosen for it) and on pages that chose it.
	 *
	 * @param string $template Template file.
	 * @return string
	 */
	public static function page_template( $template ) {
		if ( ! is_page() || ( function_exists( 'wp_is_block_theme' ) && wp_is_block_theme() ) ) {
			return $template;
		}
		$id     = (int) get_queried_object_id();
		$chosen = (string) get_page_template_slug( $id );
		$menu   = WebFymt_Admin::created_page( 'menu' );
		if ( self::TEMPLATE === $chosen || ( '' === $chosen && $menu && $menu->ID === $id ) ) {
			return WEBFYMT_DIR . 'templates/page-full-width.php';
		}
		return $template;
	}

	/**
	 * Prints the announcement bar right after the opening body tag (themes that support it).
	 */
	public static function bar() {
		echo WebFymt_Render::bar(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts.
	}

	/**
	 * Should this page show the floating button (Floating button tab: on, which pages, closed)?
	 *
	 * @return bool
	 */
	public static function floating_here() {
		static $here = null;
		if ( null !== $here ) {
			return $here;
		}
		$s    = WebFymt_Settings::get();
		$here = (bool) $s['floating'];
		if ( $here && 'front' === $s['fb_pages'] ) {
			$here = is_front_page();
		}
		if ( $here && 'ids' === $s['fb_pages'] ) {
			$ids  = array_map( 'absint', explode( ',', $s['fb_page_ids'] ) );
			$here = is_singular() && in_array( (int) get_queried_object_id(), $ids, true );
		}
		if ( $here && $s['fb_hide_closed'] ) {
			$menu = WebFymt_Api::menu();
			$here = ! $menu || ! empty( $menu['status']['open'] );
		}
		return $here;
	}

	/**
	 * Registers the files (nothing is printed yet).
	 */
	public static function register() {
		wp_register_style( self::STYLE, WEBFYMT_URL . 'assets/css/webfymt.css', array(), WEBFYMT_VERSION );
		wp_register_style( 'webfymt-font', WEBFYMT_URL . 'assets/css/webfymt-font.css', array(), WEBFYMT_VERSION );
		wp_register_script(
			self::SCRIPT,
			WEBFYMT_URL . 'assets/js/webfymt-order.js',
			array(),
			WEBFYMT_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'async',
			)
		);
		wp_register_script(
			'webfymt-widgets',
			WEBFYMT_URL . 'assets/js/webfymt-widgets.js',
			array(),
			WEBFYMT_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		// RUN PLUGIN W1: category tabs (loaded only on pages with the tabs block, shortcode or widget).
		wp_register_script(
			'webfymt-tabs',
			WEBFYMT_URL . 'assets/js/webfymt-tabs.js',
			array(),
			WEBFYMT_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
	}

	/**
	 * Loads the styles in the page head when this page's content uses our blocks or shortcodes
	 * (so the menu never appears unstyled), and the script when the floating button is on.
	 */
	public static function early() {
		if ( ! WebFymt_Settings::connected() ) {
			return;
		}
		if ( self::floating_here() ) {
			self::need();
		}
		// RUN MARKET W3: a dish clicked in a widget elsewhere opens here (?wf_dish=…): scrolled to and highlighted.
		if ( isset( $_GET['wf_dish'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only shows a dish, changes nothing.
			self::need_widgets();
		}
		if ( 'off' !== WebFymt_Settings::get()['bar_mode'] ) {
			self::styles();
		}
		$post = get_post();
		if ( is_singular() && $post && ( false !== strpos( $post->post_content, '<!-- wp:webfymt/' ) || false !== strpos( $post->post_content, '[webfymt_' ) || false !== strpos( $post->post_content, '[bitevio_' ) ) ) {
			self::styles();
		}
	}

	/**
	 * RUN MARKET W1-W4: the small script of the new widgets (slider, countdown, open now, search, category filter,
	 * floating cart, click behaviour). Loaded only on pages that use them, deferred, about 10 KB (3 KB gzipped).
	 */
	public static function need_widgets() {
		self::styles();
		wp_enqueue_script( 'webfymt-widgets' );
	}

	/**
	 * Called by every block and shortcode that shows something.
	 *
	 * @param bool $script Also load the order button script (not needed for opening hours).
	 */
	public static function need( $script = true ) {
		self::styles();
		if ( $script ) {
			self::$script = true;
			wp_enqueue_script( self::SCRIPT );
		}
	}

	/**
	 * Enqueues our CSS and the bundled fonts (a browser downloads a font file only when the page uses it:
	 * Poppins when the owner chose it, Caveat for the short handwritten lines).
	 */
	private static function styles() {
		wp_enqueue_style( self::STYLE );
		$s = WebFymt_Settings::get();
		wp_enqueue_style( 'webfymt-font' );
		// RUN PLUGIN W5: the theme already loads Poppins: use the theme's (one download, not two). Our
		// own copy stays behind it for letters the theme's file lacks (Greek).
		static $poppins = false;
		if ( ! $poppins && wp_style_is( self::STYLE, 'registered' ) && self::theme_has_poppins() ) {
			$poppins = wp_add_inline_style( self::STYLE, '.webfymt-font,.webfymt-font button{font-family:Poppins,"WebFymt Poppins",system-ui,-apple-system,"Segoe UI",sans-serif}' );
		}
	}

	/**
	 * Does the theme bring the Poppins font (a block theme's font list, or a stylesheet with Poppins
	 * in its address, such as one from a font service)?
	 *
	 * @return bool
	 */
	public static function theme_has_poppins() {
		if ( function_exists( 'wp_get_global_settings' ) ) {
			$families = wp_get_global_settings( array( 'typography', 'fontFamilies' ) );
			foreach ( is_array( $families ) ? $families : array() as $origin ) {
				foreach ( is_array( $origin ) ? $origin : array() as $family ) {
					if ( is_array( $family ) && false !== stripos( (string) ( $family['fontFamily'] ?? '' ), 'poppins' ) && ! empty( $family['fontFace'] ) ) {
						return true;
					}
				}
			}
		}
		foreach ( wp_styles()->registered as $handle => $style ) {
			if ( 0 !== strpos( (string) $handle, 'webfymt' ) && is_string( $style->src ) && false !== stripos( $style->src, 'poppins' ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Adds the settings the script reads (restaurant, bitevio address, floating button options)
	 * as data attributes on its tag.
	 *
	 * @param string $tag    The script tag.
	 * @param string $handle Script handle.
	 * @return string
	 */
	public static function script_attributes( $tag, $handle ) {
		if ( self::SCRIPT !== $handle || ! WebFymt_Settings::connected() ) {
			return $tag;
		}
		$s     = WebFymt_Settings::get();
		$menu  = WebFymt_Api::menu();
		$attrs = array(
			'data-restaurant' => $s['slug'],
			'data-origin'     => $s['origin'],
			'data-color'      => WebFymt_Settings::colors( $menu )[0],
			'data-lang'       => WebFymt_Settings::language(),
		);
		$attrs['data-width'] = $s['popup_width'];
		// RUN PLUGIN W2: what the ordering window starts with, and the note box.
		if ( '' !== $s['start_mode'] ) {
			$attrs['data-start'] = $s['start_mode'];
		}
		if ( ! $s['guest_note'] ) {
			$attrs['data-guest-note'] = 'off';
		}
		// The look of the plugin's design: a dark bar with the status, and a rounder ordering window.
		$attrs['data-look'] = 'v2';
		if ( $menu ) {
			$attrs['data-note'] = WebFymt_Render::status_text( $menu );
		}
		// RUN MENU V11: the menu's own "Your order" button replaces the floating button on that page.
		if ( ! self::floating_here() || WebFymt_Render::$basket_drawn ) {
			$attrs['data-button'] = 'none';
		} else {
			$attrs['data-position'] = $s['position'];
			$attrs['data-size']     = $s['fb_size'];
			$attrs['data-offset']   = (string) $s['fb_offset'];
			$attrs['data-icon']     = $s['fb_icon'];
			$attrs['data-devices']  = $s['fb_devices'];
			if ( $s['fb_pulse'] ) {
				$attrs['data-pulse'] = 'on';
			}
			if ( '' !== $s['floating_text'] ) {
				$attrs['data-text'] = $s['floating_text'];
			}
		}
		$extra = '';
		foreach ( $attrs as $name => $value ) {
			$extra .= ' ' . $name . '="' . esc_attr( $value ) . '"';
		}
		return preg_replace( '/<script\b/', '<script' . $extra, $tag, 1 );
	}
}
