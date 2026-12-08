<?php
/**
 * The bitevio pages in wp-admin: menu entry, settings registration, files for our pages only, and
 * the actions behind the buttons (connect, setup, refresh, pages, tools). The pages themselves are
 * drawn by WebFymt_Admin_Page.
 *
 * No orders are shown or handled here: orders arrive in the bitevio dashboard.
 *
 * @package WebFymt_Online_Ordering
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin hooks and actions. Every action checks the capability and a nonce.
 */
class WebFymt_Admin {

	const PAGE = 'webfymt';
	const CAP  = 'manage_options';

	/**
	 * The buttons that post to admin-post.php (action name => method).
	 */
	const ACTIONS = array(
		'webfymt_connect'      => 'connect',
		'webfymt_setup'        => 'setup',
		'webfymt_go_live'      => 'go_live',
		'webfymt_home_dishes'  => 'home_dishes',
		'webfymt_refresh'      => 'refresh',
		'webfymt_disconnect'   => 'disconnect',
		'webfymt_create_page'  => 'create_page',
		'webfymt_clear_photos' => 'clear_photos',
		'webfymt_export'       => 'export',
		'webfymt_import'       => 'import',
		'webfymt_reset'        => 'reset',
		'webfymt_reset_page'   => 'reset_page',
		'webfymt_test'         => 'test',
		// RUN MARKET W2 (2.7.0): the widgets' design defaults and the app store links.
		'webfymt_design'       => 'design',
	);

	/**
	 * Old tab names (plugin 1.x links and bookmarks) => the page that has those options now.
	 */
	const OLD_TABS = array(
		'overview' => 'home',
		'design'   => 'look',
		'menu'     => 'menu',
		'floating' => 'button',
		'popup'    => 'checkout',
		'bar'      => 'bar',
		'pages'    => 'google',
		'seo'      => 'google',
		'tools'    => 'tools',
		'help'     => 'help',
	);

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		foreach ( self::ACTIONS as $action => $method ) {
			add_action( 'admin_post_' . $action, array( __CLASS__, $method ) );
		}
		add_action( 'wp_ajax_webfymt_lookup', array( __CLASS__, 'lookup' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WEBFYMT_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/**
	 * Admin menu entry.
	 */
	public static function menu() {
		add_menu_page(
			__( 'bitevio Online Ordering', 'bitevio-online-ordering' ),
			__( 'bitevio', 'bitevio-online-ordering' ),
			self::CAP,
			self::PAGE,
			array( 'WebFymt_Admin_Page', 'render' ),
			// RUN BRAND N3: the bitevio b as the menu icon.
			'data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjIyIDggMTYwIDE4OCI+PHBhdGggZD0iTTU2IDM0VjEyNmE0NCA0NCAwIDEgMCA0NC00NCIgZmlsbD0ibm9uZSIgc3Ryb2tlPSIjYTdhYWFkIiBzdHJva2Utd2lkdGg9IjMwIiBzdHJva2UtbGluZWNhcD0icm91bmQiIHN0cm9rZS1saW5lam9pbj0icm91bmQiLz48Y2lyY2xlIGN4PSIxNTAiIGN5PSI1NiIgcj0iMTUiIGZpbGw9IiNmZmMxMzAiLz48L3N2Zz4=',
			58
		);
	}

	/**
	 * "Settings" link on the Plugins screen.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Settings', 'bitevio-online-ordering' ) . '</a>' );
		return $links;
	}

	/**
	 * Address of one of our pages (home, look, menu, button, bar, google, tools, help, setup).
	 * Old tab names are accepted too.
	 *
	 * @param string $view Page key.
	 * @param array  $args Extra query arguments.
	 * @return string
	 */
	public static function url( $view = '', $args = array() ) {
		$view = isset( self::OLD_TABS[ $view ] ) ? self::OLD_TABS[ $view ] : $view;
		$q    = array( 'page' => self::PAGE );
		if ( '' !== $view && 'home' !== $view ) {
			$q['view'] = $view;
		}
		return add_query_arg( array_merge( $q, $args ), admin_url( 'admin.php' ) );
	}

	/**
	 * The plugin's settings form uses the Settings API (nonce and capability handled by options.php).
	 */
	public static function register_settings() {
		register_setting(
			'webfymt_style',
			WebFymt_Settings::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( 'WebFymt_Settings', 'sanitize' ),
				'show_in_rest'      => false,
			)
		);
	}

	/**
	 * Our styles, fonts and script, only on our own admin page (never on other wp-admin screens).
	 *
	 * @param string $hook Current admin page.
	 */
	public static function assets( $hook ) {
		if ( 'toplevel_page_' . self::PAGE !== $hook ) {
			return;
		}
		wp_enqueue_style( 'webfymt-font', WEBFYMT_URL . 'assets/css/webfymt-font.css', array(), WEBFYMT_VERSION );
		wp_enqueue_style( 'webfymt', WEBFYMT_URL . 'assets/css/webfymt.css', array(), WEBFYMT_VERSION );
		wp_enqueue_style( 'webfymt-admin', WEBFYMT_URL . 'assets/css/admin.css', array( 'webfymt' ), WEBFYMT_VERSION );
		wp_enqueue_script( 'webfymt-admin', WEBFYMT_URL . 'assets/js/admin.js', array(), WEBFYMT_VERSION, array( 'in_footer' => true ) );
		wp_localize_script(
			'webfymt-admin',
			'webfymtAdmin',
			array(
				'ajax'  => admin_url( 'admin-ajax.php' ),
				'nonce' => wp_create_nonce( 'webfymt_lookup' ),
				'text'  => array(
					'checking' => __( 'Looking for your restaurant…', 'bitevio-online-ordering' ),
					'dishes'   => __( '%d dishes', 'bitevio-online-ordering' ),
					'open'     => __( 'Open now', 'bitevio-online-ordering' ),
					'closed'   => __( 'Closed right now', 'bitevio-online-ordering' ),
					'notLink'  => __( 'This does not look like an ordering link. It looks like https://…/order/your-restaurant', 'bitevio-online-ordering' ),
				),
			)
		);
	}

	/* ---------- Actions ---------- */

	/**
	 * Stops unless the user may change settings and the nonce is right.
	 *
	 * @param string $action Nonce action.
	 */
	private static function guard( $action ) {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to change these settings.', 'bitevio-online-ordering' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( $action );
	}

	/**
	 * RUN MARKET W2: saves the design defaults of every widget, "Use my theme's colours" and the app store links.
	 */
	public static function design() {
		self::guard( 'webfymt_design' );
		$input = isset( $_POST['wf_design'] ) && is_array( $_POST['wf_design'] ) ? map_deep( wp_unslash( $_POST['wf_design'] ), 'sanitize_text_field' ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized by map_deep, then checked key by key.
		WebFymt_Design::save_defaults( $input );
		self::back( 'success', __( 'Saved.', 'bitevio-online-ordering' ), 'look' );
	}

	/**
	 * Back to one of our pages with a message.
	 *
	 * @param string $type    success|error|warning.
	 * @param string $message Plain text.
	 * @param string $view    Page to return to.
	 */
	private static function back( $type, $message, $view = 'home' ) {
		set_transient(
			'webfymt_notice_' . get_current_user_id(),
			array(
				'type'    => $type,
				'message' => $message,
			),
			MINUTE_IN_SECONDS
		);
		wp_safe_redirect( self::url( $view ) );
		exit;
	}

	/**
	 * The page a button came from (only our own page names).
	 *
	 * @param string $fallback Page when none was sent.
	 * @return string
	 */
	private static function return_view( $fallback = 'home' ) {
		// Nonce already checked by guard().
		$view = isset( $_POST['webfymt_view'] ) ? sanitize_key( wp_unslash( $_POST['webfymt_view'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( '' === $view && isset( $_POST['webfymt_tab'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$view = sanitize_key( wp_unslash( $_POST['webfymt_tab'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		}
		$view = isset( self::OLD_TABS[ $view ] ) ? self::OLD_TABS[ $view ] : $view;
		return array_key_exists( $view, WebFymt_Admin_Page::pages() ) || 'setup' === $view ? $view : $fallback;
	}

	/**
	 * Connect, with a pasted link or a 6-character connection code. The restaurant is checked with
	 * bitevio before anything is saved.
	 */
	public static function connect() {
		self::guard( 'webfymt_connect' );
		$view = self::return_view( 'setup' );
		$code = isset( $_POST['webfymt_code'] ) ? sanitize_text_field( wp_unslash( $_POST['webfymt_code'] ) ) : '';
		$code = is_array( $code ) ? '' : $code;
		if ( isset( $_POST['webfymt_code_part'] ) && is_array( $_POST['webfymt_code_part'] ) ) {
			$code = implode( '', array_map( 'sanitize_text_field', wp_unslash( $_POST['webfymt_code_part'] ) ) );
		}
		$code = preg_replace( '/[^A-Za-z0-9]/', '', $code );
		$key  = '';
		if ( '' !== $code ) {
			$got = WebFymt_Api::redeem_code( $code );
			if ( is_wp_error( $got ) ) {
				self::back( 'error', $got->get_error_message(), $view );
			}
			$parsed = array( $got['origin'], $got['slug'] );
			$key    = $got['key'];
		} else {
			$raw    = isset( $_POST['webfymt_link'] ) ? sanitize_text_field( wp_unslash( $_POST['webfymt_link'] ) ) : '';
			$parsed = WebFymt_Settings::parse_link( $raw );
			if ( ! $parsed ) {
				self::back( 'error', __( 'Please paste your ordering link, for example https://bitevio.com/order/your-restaurant (you find it in your bitevio dashboard under "Add to your website"), or type a connection code.', 'bitevio-online-ordering' ), $view );
			}
		}
		$menu = WebFymt_Api::fetch( $parsed[0], $parsed[1] );
		if ( is_wp_error( $menu ) ) {
			self::back( 'error', $menu->get_error_message(), $view );
		}
		WebFymt_Api::clear();
		$first = 'connect' === WebFymt_Settings::setup_step();
		WebFymt_Settings::save_connection( $parsed[0], $parsed[1], $key );
		WebFymt_Api::menu( true );
		if ( $first ) {
			WebFymt_Settings::save_setup( 'look' );
			/* translators: %s: restaurant name */
			self::back( 'success', sprintf( __( 'Connected to %s. Now choose a look.', 'bitevio-online-ordering' ), $menu['restaurant']['name'] ), 'setup' );
		}
		/* translators: %s: restaurant name */
		self::back( 'success', sprintf( __( 'Connected to %s.', 'bitevio-online-ordering' ), $menu['restaurant']['name'] ), 'home' === $view || 'setup' === $view ? 'home' : $view );
	}

	/**
	 * Setup, step 2: the colour and style chosen on the "Choose a look" step (or skip the setup).
	 */
	public static function setup() {
		self::guard( 'webfymt_setup' );
		if ( isset( $_POST['webfymt_skip'] ) ) {
			WebFymt_Settings::save_setup( 'done' );
			self::back( 'success', __( 'Setup closed. You can change everything on these pages at any time.', 'bitevio-online-ordering' ) );
		}
		$raw   = isset( $_POST[ WebFymt_Settings::OPTION ] ) && is_array( $_POST[ WebFymt_Settings::OPTION ] ) ? wp_unslash( $_POST[ WebFymt_Settings::OPTION ] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- cleaned by WebFymt_Settings::sanitize() below.
		// Start from the current look (a page form always sends every field of its page).
		$input = array_intersect_key( WebFymt_Settings::get(), array_flip( WebFymt_Settings::TABS['design'] ) );
		$input['_tab'] = 'design';
		foreach ( array( 'color', 'preset', 'card_style' ) as $key ) {
			if ( isset( $raw[ $key ] ) && is_string( $raw[ $key ] ) ) {
				$input[ $key ] = $raw[ $key ];
			}
		}
		update_option( WebFymt_Settings::OPTION, WebFymt_Settings::sanitize( $input ), false );
		WebFymt_Settings::save_setup( 'site' );
		self::back( 'success', __( 'Look saved. Last step: put it on your site.', 'bitevio-online-ordering' ), 'setup' );
	}

	/**
	 * Setup, step 3 (also on the Pages page): the menu page, the order button on every page and
	 * popular dishes on the home page, each only when ticked.
	 */
	public static function go_live() {
		self::guard( 'webfymt_go_live' );
		$done = array();
		$warn = array();
		// Nonce checked by guard().
		if ( ! empty( $_POST['webfymt_make_menu'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$made = self::make_page( 'menu' );
			if ( is_wp_error( $made ) ) {
				$warn[] = $made->get_error_message();
			} else {
				$done[] = __( 'Menu page published', 'bitevio-online-ordering' );
			}
		}
		if ( ! empty( $_POST['webfymt_floating'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$s             = WebFymt_Settings::get();
			$s['floating'] = true;
			$s['fb_pages'] = 'all';
			update_option( WebFymt_Settings::OPTION, $s, false );
			$done[] = __( 'Order button on every page', 'bitevio-online-ordering' );
		}
		if ( ! empty( $_POST['webfymt_home'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$home = self::add_home_dishes();
			if ( is_wp_error( $home ) ) {
				$warn[] = $home->get_error_message();
			} else {
				$done[] = __( 'Popular dishes on the home page', 'bitevio-online-ordering' );
			}
		}
		WebFymt_Settings::save_setup( 'done' );
		$text = $done ? __( 'You\'re live!', 'bitevio-online-ordering' ) . ' ' . implode( ' · ', $done ) . '.' : __( 'Setup finished.', 'bitevio-online-ordering' );
		self::back( $warn ? 'warning' : 'success', $text . ( $warn ? ' ' . implode( ' ', $warn ) : '' ) );
	}

	/**
	 * Pages and Google: "Show popular dishes on the home page".
	 */
	public static function home_dishes() {
		self::guard( 'webfymt_home_dishes' );
		$home = self::add_home_dishes();
		if ( is_wp_error( $home ) ) {
			self::back( 'warning', $home->get_error_message(), 'google' );
		}
		self::back( 'success', __( 'Popular dishes now show on your home page. Edit the page to move them.', 'bitevio-online-ordering' ), 'google' );
	}

	/**
	 * Adds the "Selected dishes" block (popular dishes) to the end of the home page, once. Only
	 * when the site uses a page as its home page (Settings > Reading).
	 *
	 * @return int|WP_Error The page id.
	 */
	public static function add_home_dishes() {
		$id   = 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_on_front' ) : 0;
		$page = $id ? get_post( $id ) : null;
		if ( ! $page || 'page' !== $page->post_type ) {
			return new WP_Error( 'webfymt_no_home', __( 'Your home page shows your latest posts, so nothing was added there. Add the "Selected dishes" block to any page you like.', 'bitevio-online-ordering' ) );
		}
		if ( ! current_user_can( 'edit_post', $id ) ) {
			return new WP_Error( 'webfymt_no_rights', __( 'Your user may not change the home page.', 'bitevio-online-ordering' ) );
		}
		if ( false === strpos( $page->post_content, '<!-- wp:webfymt/dishes' ) ) {
			$block = "\n\n<!-- wp:webfymt/dishes {\"popular\":true,\"headings\":true,\"align\":\"wide\"} /-->";
			$saved = wp_update_post(
				array(
					'ID'           => $id,
					'post_content' => $page->post_content . $block,
				),
				true
			);
			if ( is_wp_error( $saved ) ) {
				return $saved;
			}
		}
		WebFymt_Settings::save_page( 'home_page', $id );
		return $id;
	}

	/**
	 * "Update menu now": fetch the menu (and the numbers) again instead of waiting for the cache.
	 */
	public static function refresh() {
		self::guard( 'webfymt_refresh' );
		$view  = self::return_view();
		$s     = WebFymt_Settings::get();
		$fresh = WebFymt_Api::fetch( $s['origin'], $s['slug'] );
		if ( is_wp_error( $fresh ) ) {
			/* translators: %s: error message */
			self::back( 'warning', sprintf( __( 'Could not reach bitevio: %s Your site keeps showing the last saved menu.', 'bitevio-online-ordering' ), $fresh->get_error_message() ), $view );
		}
		WebFymt_Api::menu( true );
		WebFymt_Api::stats( true );
		self::back( 'success', __( 'Menu updated.', 'bitevio-online-ordering' ), $view );
	}

	/**
	 * Disconnect: forget the restaurant and remove the saved menu and photos.
	 */
	public static function disconnect() {
		self::guard( 'webfymt_disconnect' );
		WebFymt_Api::clear();
		WebFymt_Settings::clear_connection();
		self::back( 'success', __( 'Disconnected. bitevio blocks on your pages now show nothing to visitors.', 'bitevio-online-ordering' ), 'setup' );
	}

	/**
	 * The two pages the plugin can create: title and blocks.
	 *
	 * @param string $kind menu or order.
	 * @return array array( title, content )
	 */
	public static function page_template( $kind ) {
		if ( 'order' === $kind ) {
			return array(
				__( 'Order online', 'bitevio-online-ordering' ),
				"<!-- wp:webfymt/banner {\"align\":\"wide\"} /-->\n\n<!-- wp:webfymt/order-button {\"align\":\"full\"} /-->\n\n<!-- wp:webfymt/hours {\"align\":\"wide\"} /-->",
			);
		}
		return array(
			__( 'Menu', 'bitevio-online-ordering' ),
			"<!-- wp:webfymt/banner {\"align\":\"full\"} /-->\n\n<!-- wp:webfymt/menu {\"align\":\"full\"} /-->\n\n<!-- wp:webfymt/hours {\"align\":\"full\"} /-->",
		);
	}

	/**
	 * The page the plugin created earlier, if it still exists (not in the bin).
	 *
	 * @param string $kind menu, order or home.
	 * @return WP_Post|null
	 */
	public static function created_page( $kind ) {
		$key  = array(
			'order' => 'order_page',
			'home'  => 'home_page',
		)[ $kind ] ?? 'menu_page';
		$id   = (int) WebFymt_Settings::get()[ $key ];
		$post = $id ? get_post( $id ) : null;
		return ( $post && 'page' === $post->post_type && 'trash' !== $post->post_status ) ? $post : null;
	}

	/**
	 * Creates and publishes the Menu or Order page (once).
	 *
	 * @param string $kind menu or order.
	 * @return int|WP_Error Page id.
	 */
	private static function make_page( $kind ) {
		if ( ! current_user_can( 'publish_pages' ) ) {
			return new WP_Error( 'webfymt_no_rights', __( 'Your user may not publish pages.', 'bitevio-online-ordering' ) );
		}
		$old = self::created_page( $kind );
		if ( $old ) {
			return $old->ID;
		}
		list( $title, $content ) = self::page_template( $kind );
		$id                      = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => $title,
				'post_content' => $content,
			),
			true
		);
		if ( ! is_wp_error( $id ) ) {
			WebFymt_Settings::save_page( 'order' === $kind ? 'order_page' : 'menu_page', $id );
		}
		return $id;
	}

	/**
	 * Pages and Google: creates and publishes the Menu or Order page (once).
	 */
	public static function create_page() {
		self::guard( 'webfymt_create_page' );
		$kind = isset( $_POST['webfymt_kind'] ) && 'order' === sanitize_key( wp_unslash( $_POST['webfymt_kind'] ) ) ? 'order' : 'menu';
		if ( self::created_page( $kind ) ) {
			self::back( 'warning', __( 'This page already exists. Open it from the list below.', 'bitevio-online-ordering' ), 'google' );
		}
		$id = self::make_page( $kind );
		if ( is_wp_error( $id ) ) {
			self::back( 'error', $id->get_error_message(), 'google' );
		}
		list( $title ) = self::page_template( $kind );
		/* translators: %s: page title */
		self::back( 'success', sprintf( __( 'The page "%s" was created and published. You can change it like any other page.', 'bitevio-online-ordering' ), $title ), 'google' );
	}

	/**
	 * Tools: deletes the saved copies of the photos and downloads them again.
	 */
	public static function clear_photos() {
		self::guard( 'webfymt_clear_photos' );
		$removed = WebFymt_Api::clear_photos();
		$menu    = WebFymt_Settings::connected() ? WebFymt_Api::menu( true ) : null;
		$now     = count( WebFymt_Api::photo_files() );
		self::back(
			$menu ? 'success' : 'warning',
			/* translators: 1: number of photos deleted, 2: number of photos downloaded again */
			sprintf( __( 'Removed %1$d saved photos. %2$d photos were downloaded again from bitevio.', 'bitevio-online-ordering' ), $removed, $now ),
			'tools'
		);
	}

	/**
	 * The settings worth moving to another site (not the connection or its key, not this site's
	 * page ids).
	 *
	 * @return array
	 */
	public static function exportable() {
		$s = WebFymt_Settings::get();
		unset( $s['origin'], $s['slug'], $s['menu_page'], $s['order_page'], $s['home_page'], $s['fb_page_ids'], $s['site_key'], $s['setup'] );
		return $s;
	}

	/**
	 * Tools: downloads the settings as a JSON file.
	 */
	public static function export() {
		self::guard( 'webfymt_export' );
		$data = array(
			'plugin'   => 'bitevio-online-ordering',
			'version'  => WEBFYMT_VERSION,
			'exported' => gmdate( 'c' ),
			'settings' => self::exportable(),
		);
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="webfymt-settings-' . gmdate( 'Y-m-d' ) . '.json"' );
		echo wp_json_encode( $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
		exit;
	}

	/**
	 * Tools: reads a settings file made by "Export". The connection and this site's pages stay.
	 */
	public static function import() {
		self::guard( 'webfymt_import' );
		$file = isset( $_FILES['webfymt_file'] ) && is_array( $_FILES['webfymt_file'] ) ? $_FILES['webfymt_file'] : null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- only the temporary path is used, checked below.
		$tmp  = $file && isset( $file['tmp_name'] ) ? (string) $file['tmp_name'] : '';
		if ( '' === $tmp || ! is_uploaded_file( $tmp ) || (int) $file['size'] > 100 * KB_IN_BYTES ) {
			self::back( 'error', __( 'Please choose a settings file made with "Export settings" (a small .json file).', 'bitevio-online-ordering' ), 'tools' );
		}
		$data = wp_json_file_decode( $tmp, array( 'associative' => true ) );
		if ( ! is_array( $data ) || 'bitevio-online-ordering' !== ( $data['plugin'] ?? '' ) || ! is_array( $data['settings'] ?? null ) ) {
			self::back( 'error', __( 'This file is not a bitevio settings file.', 'bitevio-online-ordering' ), 'tools' );
		}
		$keep     = WebFymt_Settings::get();
		$incoming = array_intersect_key( $data['settings'], array_flip( array_keys( self::exportable() ) ) );
		unset( $incoming['_tab'] );
		$clean = WebFymt_Settings::sanitize( $incoming );
		foreach ( array( 'origin', 'slug', 'menu_page', 'order_page', 'home_page', 'fb_page_ids', 'site_key', 'setup' ) as $key ) {
			$clean[ $key ] = $keep[ $key ];
		}
		update_option( WebFymt_Settings::OPTION, $clean, false );
		self::back( 'success', __( 'Settings imported. Your connection and pages were kept.', 'bitevio-online-ordering' ), 'tools' );
	}

	/**
	 * Tools: back to the original settings. The connection and the created pages stay.
	 */
	public static function reset() {
		self::guard( 'webfymt_reset' );
		$keep  = WebFymt_Settings::get();
		$fresh = WebFymt_Settings::defaults();
		foreach ( array( 'origin', 'slug', 'menu_page', 'order_page', 'home_page', 'site_key', 'setup' ) as $key ) {
			$fresh[ $key ] = $keep[ $key ];
		}
		update_option( WebFymt_Settings::OPTION, $fresh, false );
		self::back( 'success', __( 'All options are back to their original values. Your connection and pages were kept.', 'bitevio-online-ordering' ), 'tools' );
	}

	/**
	 * RUN PLUGIN W2: "Reset this page to recommended": only the options of that settings page go back
	 * to how they were after installing (the connection, pages and other pages' options stay).
	 */
	public static function reset_page() {
		self::guard( 'webfymt_reset_page' );
		$page = isset( $_POST['webfymt_view'] ) ? sanitize_key( wp_unslash( $_POST['webfymt_view'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- guard() checked the nonce.
		if ( ! isset( WebFymt_Settings::PAGES[ $page ] ) ) {
			self::back( 'error', __( 'Unknown settings page.', 'bitevio-online-ordering' ), 'home' );
		}
		$now   = WebFymt_Settings::get();
		$fresh = WebFymt_Settings::defaults();
		foreach ( WebFymt_Settings::PAGES[ $page ] as $group ) {
			foreach ( WebFymt_Settings::TABS[ $group ] as $key ) {
				$now[ $key ] = $fresh[ $key ];
			}
		}
		update_option( WebFymt_Settings::OPTION, $now, false );
		self::back( 'success', __( 'This page is back to the recommended options.', 'bitevio-online-ordering' ), $page );
	}

	/**
	 * Advanced > Diagnostics: asks bitevio for the menu now and says how long it took.
	 */
	public static function test() {
		self::guard( 'webfymt_test' );
		if ( ! WebFymt_Settings::connected() ) {
			self::back( 'warning', __( 'Connect your restaurant first.', 'bitevio-online-ordering' ), 'tools' );
		}
		$s     = WebFymt_Settings::get();
		$start = microtime( true );
		$menu  = WebFymt_Api::fetch( $s['origin'], $s['slug'], WebFymt_Settings::language() );
		$ms    = (int) round( ( microtime( true ) - $start ) * 1000 );
		if ( is_wp_error( $menu ) ) {
			/* translators: %s: error message */
			self::back( 'error', sprintf( __( 'bitevio could not be reached: %s', 'bitevio-online-ordering' ), $menu->get_error_message() ), 'tools' );
		}
		/* translators: 1: restaurant name, 2: milliseconds */
		self::back( 'success', sprintf( __( 'bitevio answered for %1$s in %2$d ms. The connection works.', 'bitevio-online-ordering' ), $menu['restaurant']['name'], $ms ), 'tools' );
	}

	/**
	 * Setup step 1: while the owner types the link, checks it with bitevio and answers with the
	 * restaurant's name, city, number of dishes and open/closed for the green "found" card.
	 * Nothing is saved. Admins only, with a nonce.
	 */
	public static function lookup() {
		if ( ! current_user_can( self::CAP ) || ! check_ajax_referer( 'webfymt_lookup', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'You are not allowed to change these settings.', 'bitevio-online-ordering' ) ), 403 );
		}
		$raw    = isset( $_POST['link'] ) ? sanitize_text_field( wp_unslash( $_POST['link'] ) ) : '';
		$parsed = WebFymt_Settings::parse_link( $raw );
		if ( ! $parsed ) {
			wp_send_json_error( array( 'message' => __( 'This does not look like an ordering link. It looks like https://…/order/your-restaurant', 'bitevio-online-ordering' ) ) );
		}
		$menu = WebFymt_Api::fetch( $parsed[0], $parsed[1] );
		if ( is_wp_error( $menu ) ) {
			wp_send_json_error( array( 'message' => $menu->get_error_message() ) );
		}
		$count = 0;
		foreach ( $menu['categories'] as $c ) {
			$count += count( $c['dishes'] );
		}
		wp_send_json_success(
			array(
				'name'   => (string) $menu['restaurant']['name'],
				'city'   => (string) $menu['restaurant']['city'],
				'dishes' => $count,
				'open'   => ! empty( $menu['status']['open'] ),
			)
		);
	}
}
