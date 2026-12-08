<?php
/**
 * The bitevio pages in wp-admin: first-run setup (3 steps), Home, and the settings pages
 * (Look and colours, Menu on your site, Order button, Announcement bar, Pages and Google, Tools,
 * Help), all inside our own frame with its own menu.
 *
 * @package WebFymt_Online_Ordering
 */

defined( 'ABSPATH' ) || exit;

/**
 * Draws the pages. Settings forms post to options.php (Settings API: nonce and capability checked
 * by WordPress); buttons post to admin-post.php (checked in WebFymt_Admin). Every value printed
 * here is escaped.
 */
class WebFymt_Admin_Page {

	/**
	 * Line icons (24x24, stroke). Fixed strings, never built from data.
	 */
	const ICONS = array(
		'home'   => '<path d="M4 11l8-7 8 7v8a1 1 0 01-1 1h-4v-6H9v6H5a1 1 0 01-1-1z"/>',
		'brush'  => '<path d="M14 4l6 6-8 8-6-6z"/><path d="M6 12l-2 6 2 2 6-2"/>',
		'menu'   => '<rect x="4" y="4" width="7" height="7" rx="2"/><rect x="13" y="4" width="7" height="7" rx="2"/><rect x="4" y="13" width="7" height="7" rx="2"/><rect x="13" y="13" width="7" height="7" rx="2"/>',
		'cart'   => '<path d="M3 4h2l2.4 11h10.2L20 8H6.2"/><circle cx="9" cy="19.5" r="1.3"/><circle cx="17" cy="19.5" r="1.3"/>',
		'bell'   => '<path d="M6 16V11a6 6 0 0112 0v5l2 2H4z"/><path d="M10 20a2 2 0 004 0"/>',
		'search' => '<circle cx="11" cy="11" r="6.5"/><path d="M20 20l-4-4"/>',
		'tool'   => '<path d="M14.5 6.5a4 4 0 00-5 5L4 17l3 3 5.5-5.5a4 4 0 005-5L15 12l-3-3z"/>',
		'help'   => '<circle cx="12" cy="12" r="9"/><path d="M9.5 9.5a2.5 2.5 0 015 .5c0 2-2.5 2-2.5 4M12 17.5v.01"/>',
		'sync'   => '<path d="M4 12a8 8 0 0114-5.3L20 9M20 4v5h-5M20 12a8 8 0 01-14 5.3L4 15M4 20v-5h5"/>',
		'ext'    => '<path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 01-1 1H5a1 1 0 01-1-1V7a1 1 0 011-1h5"/>',
		'clock'  => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
		'pin'    => '<path d="M12 21s7-6.2 7-11.5A7 7 0 005 9.5C5 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>',
		'eye'    => '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
		'phone'  => '<rect x="7" y="3" width="10" height="18" rx="2"/><path d="M11 18h2"/>',
		'desk'   => '<rect x="3" y="4" width="18" height="12" rx="2"/><path d="M9 20h6M12 16v4"/>',
		'star'   => '<path d="M12 4l2.4 5 5.4.6-4 3.7 1.1 5.4L12 16l-4.9 2.7 1.1-5.4-4-3.7 5.4-.6z"/>',
		'key'    => '<circle cx="8" cy="15" r="4"/><path d="M11 12l8-8M16 7l3 3"/>',
		'arrow'  => '<path d="M5 12h14M13 6l6 6-6 6"/>',
		'truck'  => '<path d="M3 6h11v10H3zM14 10h4l3 3v3h-7"/><circle cx="7" cy="17.5" r="1.8"/><circle cx="17" cy="17.5" r="1.8"/>',
		'money'  => '<rect x="3" y="6" width="18" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/><path d="M6.5 9.5v.01M17.5 14.5v.01"/>',
		'bag'    => '<path d="M5 8h14l-1 12H6zM9 8V6a3 3 0 016 0v2"/>',
		'check'  => '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
		'link'   => '<path d="M10 14a4 4 0 005.7 0l3-3a4 4 0 00-5.7-5.7l-1 1"/><path d="M14 10a4 4 0 00-5.7 0l-3 3a4 4 0 005.7 5.7l1-1"/>',
		'page'   => '<path d="M6 3h8l4 4v14H6z"/><path d="M14 3v4h4M9 12h6M9 16h6"/>',
		'plus'   => '<path d="M12 5v14M5 12h14"/>',
		'gift'   => '<rect x="3" y="8" width="18" height="5" rx="1"/><path d="M5 13v8h14v-8M12 8v13M12 8S10.5 3 8 4s0 4 4 4zM12 8s1.5-5 4-4 0 4-4 4z"/>',
	);

	/**
	 * Our pages: key => array( title, icon ). The first six are settings, then Tools and Help.
	 *
	 * @return array
	 */
	public static function pages() {
		return array(
			'home'   => array( __( 'Home', 'bitevio-online-ordering' ), 'home' ),
			'look'   => array( __( 'Look and colours', 'bitevio-online-ordering' ), 'brush' ),
			'menu'   => array( __( 'Menu on your site', 'bitevio-online-ordering' ), 'menu' ),
			'button' => array( __( 'Order button', 'bitevio-online-ordering' ), 'cart' ),
			// RUN PLUGIN W2: what the ordering window starts with, the note box, language and width.
			'checkout' => array( __( 'Checkout', 'bitevio-online-ordering' ), 'bag' ),
			'bar'    => array( __( 'Announcement bar', 'bitevio-online-ordering' ), 'bell' ),
			'google' => array( __( 'Pages and Google', 'bitevio-online-ordering' ), 'search' ),
			'tools'  => array( __( 'Advanced', 'bitevio-online-ordering' ), 'tool' ),
			'help'   => array( __( 'Help', 'bitevio-online-ordering' ), 'help' ),
		);
	}

	/**
	 * Old name kept for code that still asks for the tabs.
	 *
	 * @return array
	 */
	public static function tabs() {
		return self::pages();
	}

	/**
	 * An inline line icon.
	 *
	 * @param string $name  Icon name (see ICONS).
	 * @param string $class Extra class.
	 * @return string Safe HTML.
	 */
	public static function icon( $name, $class = '' ) {
		$path = self::ICONS[ $name ] ?? self::ICONS['star'];
		return '<svg class="wf-i ' . esc_attr( $class ) . '" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . $path . '</svg>';
	}

	/**
	 * The page asked for in the address (only our own names; old tab names still work).
	 *
	 * @return string
	 */
	private static function current() {
		// Reading which page to show; nothing is changed.
		$view = isset( $_GET['view'] ) ? sanitize_key( wp_unslash( $_GET['view'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( '' === $view && isset( $_GET['tab'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$view = sanitize_key( wp_unslash( $_GET['tab'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}
		$view = WebFymt_Admin::OLD_TABS[ $view ] ?? $view;
		if ( 'setup' === $view ) {
			return 'setup';
		}
		return array_key_exists( $view, self::pages() ) ? $view : 'home';
	}

	/**
	 * Our admin page.
	 */
	public static function render() {
		if ( ! current_user_can( WebFymt_Admin::CAP ) ) {
			return;
		}
		$view   = self::current();
		$notice = get_transient( 'webfymt_notice_' . get_current_user_id() );
		delete_transient( 'webfymt_notice_' . get_current_user_id() );
		$step = WebFymt_Settings::setup_step();
		echo '<div class="wrap webfymt-admin"><h1 class="screen-reader-text">' . esc_html__( 'bitevio Online Ordering', 'bitevio-online-ordering' ) . '</h1>';
		// The first-run setup: until connected, and after connecting until it is finished or skipped.
		if ( 'setup' === $view || ( 'home' === $view && 'done' !== $step ) ) {
			self::notice( $notice );
			self::setup( 'done' === $step ? 'connect' : $step );
			echo '</div>';
			return;
		}
		echo '<div class="wf-app">';
		self::nav( $view );
		echo '<div class="wf-main">';
		self::notice( $notice );
		settings_errors(); // "Settings saved." after a settings form.
		if ( ! WebFymt_Settings::connected() && ! in_array( $view, array( 'help', 'tools' ), true ) ) {
			echo '<p class="wf-note">' . esc_html__( 'You can choose these options now; they show on your site once your restaurant is connected.', 'bitevio-online-ordering' ) . ' <a href="' . esc_url( WebFymt_Admin::url( 'setup' ) ) . '">' . esc_html__( 'Connect now', 'bitevio-online-ordering' ) . '</a></p>';
		}
		call_user_func( array( __CLASS__, 'page_' . $view ) );
		echo '</div></div></div>';
	}

	/**
	 * The message after a button (from WebFymt_Admin::back).
	 *
	 * @param mixed $notice Saved notice.
	 */
	private static function notice( $notice ) {
		if ( ! is_array( $notice ) || empty( $notice['message'] ) ) {
			return;
		}
		$type = in_array( $notice['type'], array( 'success', 'error', 'warning' ), true ) ? $notice['type'] : 'info';
		echo '<div class="wf-flash is-' . esc_attr( $type ) . '" role="' . ( 'error' === $type ? 'alert' : 'status' ) . '">' . self::icon( 'error' === $type ? 'help' : 'check' ) . '<p>' . esc_html( $notice['message'] ) . '</p></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- icon() is a fixed string.
	}

	/**
	 * Our own menu: the pages, Tools and Help, and the "Your own app" card.
	 *
	 * @param string $view Current page.
	 */
	private static function nav( $view ) {
		echo '<nav class="wf-nav" aria-label="' . esc_attr__( 'bitevio', 'bitevio-online-ordering' ) . '"><div class="wf-brand"><span class="wf-logo" aria-hidden="true"><svg viewBox="22 8 160 188" width="24" height="28" focusable="false"><path d="M56 34V126a44 44 0 1 0 44-44" fill="none" stroke="#fff" stroke-width="34" stroke-linecap="round" stroke-linejoin="round"/><circle cx="150" cy="56" r="14" fill="#ffc130"/></svg></span><span><b>bitevio</b><small>' . esc_html__( 'Online ordering', 'bitevio-online-ordering' ) . '</small></span></div><ul>';
		foreach ( self::pages() as $key => $p ) {
			if ( 'tools' === $key ) {
				echo '</ul><hr><ul>';
			}
			$on = $key === $view;
			echo '<li><a href="' . esc_url( WebFymt_Admin::url( $key ) ) . '"' . ( $on ? ' class="is-on" aria-current="page"' : '' ) . '>' . self::icon( $p[1] ) . esc_html( $p[0] ) . '</a></li>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- icon() is a fixed string.
		}
		echo '</ul>';
		$menu  = self::menu();
		$photo = $menu ? WebFymt_Render::photos( $menu, 1 ) : array();
		$s     = WebFymt_Settings::get();
		$base  = '' !== $s['origin'] ? $s['origin'] : WEBFYMT_DEFAULT_ORIGIN;
		echo '<div class="wf-app-card">' . ( $photo ? '<img src="' . esc_url( $photo[0] ) . '" alt="" width="84" height="84">' : '<span class="wf-app-icon" aria-hidden="true">' . self::icon( 'phone' ) . '</span>' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- icon() is a fixed string.
			. '<b>' . esc_html__( 'Your own app', 'bitevio-online-ordering' ) . '</b><p>' . esc_html__( 'Get your restaurant\'s own app in the App Store and Google Play.', 'bitevio-online-ordering' ) . '</p>'
			. '<a class="wf-btn is-red is-small" href="' . esc_url( $base . '/pricing' ) . '" target="_blank" rel="noopener">' . esc_html__( 'See how', 'bitevio-online-ordering' ) . '<span class="screen-reader-text"> ' . esc_html__( '(opens in a new tab)', 'bitevio-online-ordering' ) . '</span></a></div></nav>';
	}

	/* ---------- Small helpers ---------- */

	/**
	 * Escaped form field name for a setting.
	 *
	 * @param string $key Setting.
	 * @return string
	 */
	private static function name( $key ) {
		return esc_attr( WebFymt_Settings::OPTION . '[' . $key . ']' );
	}

	/**
	 * Starts a settings form for one page.
	 *
	 * @param string $page Page key (look, menu, button, bar, google).
	 * @param string $class Extra class.
	 */
	private static function form_start( $page, $class = '' ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'options.php' ) ) . '" class="wf-form ' . esc_attr( $class ) . '">';
		settings_fields( 'webfymt_style' );
		echo '<input type="hidden" name="' . self::name( '_tab' ) . '" value="' . esc_attr( $page ) . '">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- name() escapes.
	}

	/**
	 * Ends a settings form with the save button.
	 */
	private static function form_end() {
		echo '<div class="wf-save"><button type="submit" class="wf-btn is-red">' . esc_html__( 'Save changes', 'bitevio-online-ordering' ) . '</button></div></form>';
	}

	/**
	 * A setting row inside a card: label, field, help.
	 *
	 * @param string $label Title (plain text).
	 * @param string $field Field HTML (already escaped).
	 * @param string $help  Help text (plain text).
	 * @param string $for   Id of the field the label belongs to ('' for groups).
	 */
	private static function row( $label, $field, $help = '', $for = '' ) {
		$title = '' !== $for ? '<label class="wf-label" for="' . esc_attr( $for ) . '">' . esc_html( $label ) . '</label>' : '<p class="wf-label">' . esc_html( $label ) . '</p>';
		echo '<div class="wf-row">' . $title . '<div class="wf-field">' . $field . ( '' !== $help ? '<p class="wf-help">' . esc_html( $help ) . '</p>' : '' ) . '</div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped parts.
	}

	/**
	 * Pill choices (radio buttons) for a setting.
	 *
	 * @param string $key     Setting.
	 * @param array  $options value => label.
	 * @param string $legend  Group name for screen readers.
	 * @return string HTML.
	 */
	private static function pills( $key, $options, $legend ) {
		$value = (string) WebFymt_Settings::get()[ $key ];
		$html  = '<fieldset class="wf-pills"><legend class="screen-reader-text">' . esc_html( $legend ) . '</legend>';
		foreach ( $options as $v => $label ) {
			$html .= '<label><input type="radio" name="' . self::name( $key ) . '" value="' . esc_attr( $v ) . '"' . checked( (string) $v, $value, false ) . '><span>' . esc_html( $label ) . '</span></label>';
		}
		return $html . '</fieldset>';
	}

	/**
	 * Picture choices: big cards with a small drawing.
	 *
	 * @param string $key     Setting.
	 * @param array  $options value => array( label, drawing kind ).
	 * @param string $legend  Group name for screen readers.
	 * @return string HTML.
	 */
	private static function pictures( $key, $options, $legend ) {
		$value = (string) WebFymt_Settings::get()[ $key ];
		$html  = '<fieldset class="wf-pics"><legend class="screen-reader-text">' . esc_html( $legend ) . '</legend>';
		foreach ( $options as $v => $o ) {
			$html .= '<label class="wf-pic"><input type="radio" name="' . self::name( $key ) . '" value="' . esc_attr( $v ) . '"' . checked( (string) $v, $value, false ) . '>'
				. '<span class="wf-pic-art wf-art-' . esc_attr( $o[1] ) . '" aria-hidden="true"><i></i><i></i><i></i><i></i></span><span class="wf-pic-label">' . esc_html( $o[0] ) . '</span></label>';
		}
		return $html . '</fieldset>';
	}

	/**
	 * The language choices: "Same as this site" and every language the restaurant offers in bitevio
	 * (switched on there), each in its own name. The language saved before stays in the list.
	 *
	 * @return array
	 */
	private static function language_choices() {
		$out   = array( 'auto' => __( 'Same as this site', 'bitevio-online-ordering' ) );
		$names = WebFymt_Settings::offered_names();
		if ( ! $names ) {
			$names = array( 'en' => 'English' );
		}
		$saved = WebFymt_Settings::get()['lang'];
		if ( 'auto' !== $saved && WebFymt_Settings::is_language( $saved ) && ! isset( $names[ $saved ] ) ) {
			$names[ $saved ] = $saved;
		}
		return $out + $names;
	}

	/**
	 * A drop-down for a setting.
	 *
	 * @param string $key     Setting.
	 * @param array  $options value => label.
	 * @return string HTML.
	 */
	private static function select( $key, $options ) {
		$value = (string) WebFymt_Settings::get()[ $key ];
		$html  = '<select class="wf-select" id="webfymt_' . esc_attr( $key ) . '" name="' . self::name( $key ) . '">';
		foreach ( $options as $v => $label ) {
			$html .= '<option value="' . esc_attr( $v ) . '"' . selected( (string) $v, $value, false ) . '>' . esc_html( $label ) . '</option>';
		}
		return $html . '</select>';
	}

	/**
	 * An on/off switch for a setting.
	 *
	 * @param string $key   Setting.
	 * @param string $label Text next to the switch.
	 * @return string HTML.
	 */
	private static function toggle( $key, $label ) {
		return self::switch_field( self::name( $key ), (bool) WebFymt_Settings::get()[ $key ], $label, 'webfymt_' . $key );
	}

	/**
	 * A switch (a checkbox shown as a switch).
	 *
	 * @param string $name    Escaped field name.
	 * @param bool   $on      Checked.
	 * @param string $label   Text (plain).
	 * @param string $id      Field id.
	 * @param bool   $disabled Disabled.
	 * @param string $value   Value sent when on.
	 * @param bool   $hide_label Label only for screen readers.
	 * @return string HTML.
	 */
	private static function switch_field( $name, $on, $label, $id, $disabled = false, $value = '1', $hide_label = false ) {
		return '<label class="wf-switch" for="' . esc_attr( $id ) . '"><input type="checkbox" role="switch" id="' . esc_attr( $id ) . '" name="' . $name . '" value="' . esc_attr( $value ) . '"' . checked( $on, true, false ) . disabled( $disabled, true, false ) . '><span class="wf-track" aria-hidden="true"></span><span' . ( $hide_label ? ' class="screen-reader-text"' : '' ) . '>' . esc_html( $label ) . '</span></label>';
	}

	/**
	 * A button posting to admin-post.php with a nonce.
	 *
	 * @param string $action  Action name.
	 * @param string $label   Button text.
	 * @param string $class   Button class.
	 * @param array  $hidden  Extra hidden fields (name => value).
	 * @param string $fields  Extra (already escaped) HTML before the button.
	 * @param string $confirm Question asked before sending (plain text), or ''.
	 * @param string $icon    Icon name or ''.
	 */
	private static function action_form( $action, $label, $class = 'wf-btn is-line', $hidden = array(), $fields = '', $confirm = '', $icon = '' ) {
		$attrs = '' !== $confirm ? ' data-webfymt-confirm="' . esc_attr( $confirm ) . '"' : '';
		$multi = 'webfymt_import' === $action ? ' enctype="multipart/form-data"' : '';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="wf-inline-form"' . $attrs . $multi . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
		echo '<input type="hidden" name="action" value="' . esc_attr( $action ) . '">';
		foreach ( $hidden as $name => $value ) {
			echo '<input type="hidden" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '">';
		}
		wp_nonce_field( $action );
		echo $fields; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts by the caller.
		echo '<button type="submit" class="' . esc_attr( $class ) . '">' . ( '' !== $icon ? self::icon( $icon ) : '' ) . esc_html( $label ) . '</button></form>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- icon() is a fixed string.
	}

	/**
	 * The menu, or null when not connected / not reachable.
	 *
	 * @return array|null
	 */
	private static function menu() {
		return WebFymt_Settings::connected() ? WebFymt_Api::menu() : null;
	}

	/**
	 * Page title row: heading, short text, and (when connected) the Connected pill and "Update menu now".
	 *
	 * @param string $title Heading.
	 * @param string $lead  Text under it.
	 * @param string $view  Page key (for the refresh button).
	 */
	private static function top( $title, $lead, $view ) {
		echo '<header class="wf-top"><div><h2 class="wf-h1">' . esc_html( $title ) . '</h2><p>' . esc_html( $lead ) . '</p></div>';
		if ( WebFymt_Settings::connected() ) {
			$last = WebFymt_Api::last_fetched();
			$when = $last ? sprintf(
				/* translators: %s: time since, e.g. "4 mins" */
				__( 'menu updated %s ago', 'bitevio-online-ordering' ),
				human_time_diff( (int) strtotime( $last ), time() )
			) : __( 'menu not loaded yet', 'bitevio-online-ordering' );
			echo '<span class="wf-pill-ok"><i aria-hidden="true"></i>' . esc_html__( 'Connected', 'bitevio-online-ordering' ) . ' · ' . esc_html( $when ) . '</span>';
			self::action_form( 'webfymt_refresh', __( 'Update menu now', 'bitevio-online-ordering' ), 'wf-btn is-line', array( 'webfymt_view' => $view ), '', '', 'sync' );
		}
		echo '</header>';
	}

	/**
	 * A sideways list of a few dishes in the saved look (not clickable), for the live preview.
	 *
	 * @param string $kind menu (dish rows/cards) or button (the floating bar).
	 */
	private static function preview( $kind = 'menu' ) {
		$menu = self::menu();
		echo '<section class="wf-card wf-preview" aria-labelledby="wf-preview-title"><div class="wf-card-head"><h3 id="wf-preview-title">' . esc_html__( 'Live preview', 'bitevio-online-ordering' ) . '</h3>'
			. '<div class="wf-device" role="group" aria-label="' . esc_attr__( 'Preview size', 'bitevio-online-ordering' ) . '">'
			. '<button type="button" class="is-on" data-webfymt-device="desktop" aria-pressed="true">' . self::icon( 'desk' ) . esc_html__( 'Computer', 'bitevio-online-ordering' ) . '</button>' // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- icon() is a fixed string.
			. '<button type="button" data-webfymt-device="phone" aria-pressed="false">' . self::icon( 'phone' ) . esc_html__( 'Phone', 'bitevio-online-ordering' ) . '</button></div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- icon() is a fixed string.
		if ( ! $menu ) {
			echo '<p class="wf-help">' . esc_html__( 'Connect your restaurant to see your own dishes here.', 'bitevio-online-ordering' ) . '</p></section>';
			return;
		}
		echo '<div class="wf-screen" data-webfymt-screen><div class="wf-screen-in" inert>';
		if ( 'button' === $kind ) {
			echo '<div class="wf-fake-page"><i></i><i></i><i></i><i></i></div>' . WebFymt_Render::floating_preview(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the renderer escapes.
		} else {
			$ids = array();
			foreach ( WebFymt_Render::popular( $menu, 3 ) as $d ) {
				$ids[] = $d['id'];
			}
			echo WebFymt_Render::menu( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the renderer escapes.
				array(
					'dishes'   => $ids,
					'headings' => 'no',
					'schema'   => 'no',
				)
			);
			echo WebFymt_Render::button( array() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the renderer escapes.
		}
		echo '</div></div><p class="wf-help">' . esc_html__( 'Your own dishes with the chosen look. Changes show here at once; press Save to put them on your site.', 'bitevio-online-ordering' ) . '</p></section>';
	}

	/* ---------- First-run setup ---------- */

	/**
	 * The 3-step setup: Connect, Choose a look, Put it on your site.
	 *
	 * @param string $step connect, look or site.
	 */
	private static function setup( $step ) {
		$user  = wp_get_current_user();
		$first = trim( (string) ( $user->first_name ? $user->first_name : $user->display_name ) );
		$menu  = 'connect' === $step ? null : self::menu();
		$steps = array(
			'connect' => __( '1. Connect', 'bitevio-online-ordering' ),
			'look'    => __( '2. Choose a look', 'bitevio-online-ordering' ),
			'site'    => __( '3. Put it on your site', 'bitevio-online-ordering' ),
		);
		$pos   = array_search( $step, array_keys( $steps ), true );
		echo '<div class="wf-setup"><section class="wf-setup-left"><div class="wf-setup-brand"><span aria-hidden="true"><svg viewBox="22 8 160 188" width="22" height="26" focusable="false"><path d="M56 34V126a44 44 0 1 0 44-44" fill="none" stroke="currentColor" stroke-width="34" stroke-linecap="round" stroke-linejoin="round"/><circle cx="150" cy="56" r="14" fill="#ffc130"/></svg></span>bitevio</div>';
		/* translators: %s: the user's first name */
		echo '<p class="wf-hand">' . esc_html( '' !== $first ? sprintf( __( 'Welcome, %s!', 'bitevio-online-ordering' ), $first ) : __( 'Welcome!', 'bitevio-online-ordering' ) ) . '</p>';
		/* translators: %s: the words "right here" in yellow */
		echo '<h2 class="wf-setup-title">' . sprintf( esc_html__( 'Let guests order %s on your website', 'bitevio-online-ordering' ), '<em>' . esc_html__( 'right here', 'bitevio-online-ordering' ) . '</em>' ) . '</h2><ul class="wf-ticks">';
		foreach ( array(
			__( 'Your menu, photos and prices update on their own', 'bitevio-online-ordering' ),
			__( 'Guests pay you directly, card or cash', 'bitevio-online-ordering' ),
			__( 'Ready in about 2 minutes', 'bitevio-online-ordering' ),
		) as $line ) {
			echo '<li><span aria-hidden="true">' . self::icon( 'check' ) . '</span>' . esc_html( $line ) . '</li>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- icon() is a fixed string.
		}
		echo '</ul><div class="wf-setup-art" aria-hidden="true">';
		$photos = $menu ? WebFymt_Render::photos( $menu, 2 ) : array();
		if ( $photos ) {
			echo '<img class="wf-art-a" src="' . esc_url( $photos[0] ) . '" alt="">' . ( isset( $photos[1] ) ? '<img class="wf-art-b" src="' . esc_url( $photos[1] ) . '" alt="">' : '' );
		} else {
			echo '<span class="wf-art-a wf-art-plate">' . self::icon( 'bag' ) . '</span><span class="wf-art-b wf-art-plate">' . self::icon( 'star' ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- icon() is a fixed string.
		}
		echo '</div><p class="wf-zero"><b>0%</b>' . esc_html__( 'commission on every order', 'bitevio-online-ordering' ) . '</p></section>';

		echo '<section class="wf-setup-right"><ol class="wf-steps">';
		$i = 0;
		foreach ( $steps as $key => $label ) {
			echo '<li class="' . ( $i <= $pos ? 'is-on' : '' ) . '"' . ( $key === $step ? ' aria-current="step"' : '' ) . '><i aria-hidden="true"></i><span>' . esc_html( $label ) . '</span></li>';
			++$i;
		}
		echo '</ol>';
		call_user_func( array( __CLASS__, 'setup_' . $step ), $menu );
		echo '</section></div>';
	}

	/**
	 * Setup step 1: paste the link (a green card shows the restaurant as soon as it is found) or
	 * type a connection code.
	 */
	private static function setup_connect() {
		$s = WebFymt_Settings::get();
		echo '<h2 class="wf-h2">' . esc_html__( 'Connect your restaurant', 'bitevio-online-ordering' ) . '</h2>';
		echo '<p class="wf-lead">' . esc_html__( 'Paste the link to your ordering page. You\'ll find it in bitevio under "Add to your website".', 'bitevio-online-ordering' ) . '</p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="wf-connect" data-webfymt-connect>';
		echo '<input type="hidden" name="action" value="webfymt_connect"><input type="hidden" name="webfymt_view" value="setup">';
		wp_nonce_field( 'webfymt_connect' );
		echo '<label class="wf-label" for="webfymt_link">' . esc_html__( 'Your ordering page link', 'bitevio-online-ordering' ) . '</label>';
		echo '<div class="wf-input">' . self::icon( 'link' ) . '<input type="url" id="webfymt_link" name="webfymt_link" autocomplete="off" spellcheck="false" placeholder="https://bitevio.com/order/your-restaurant" value="' . esc_attr( '' !== $s['slug'] ? $s['origin'] . '/order/' . $s['slug'] : '' ) . '" aria-describedby="webfymt_found"></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- icon() is a fixed string.
		echo '<div id="webfymt_found" class="wf-found" aria-live="polite" hidden></div>';
		echo '<p class="wf-or">' . esc_html__( 'or use a connection code', 'bitevio-online-ordering' ) . '</p>';
		echo '<fieldset class="wf-code"><legend class="screen-reader-text">' . esc_html__( 'Connection code (6 letters and numbers)', 'bitevio-online-ordering' ) . '</legend>';
		for ( $n = 1; $n <= 6; $n++ ) {
			/* translators: %d: position of the character (1 to 6) */
			echo '<input type="text" name="webfymt_code_part[]" maxlength="1" inputmode="text" autocomplete="off" spellcheck="false" aria-label="' . esc_attr( sprintf( __( 'Character %d of the code', 'bitevio-online-ordering' ), $n ) ) . '" placeholder="–">';
		}
		echo '</fieldset><p class="wf-help">' . esc_html__( 'Make a code in bitevio under "Add to your website". With a code, this page also shows your orders and money.', 'bitevio-online-ordering' ) . '</p>';
		echo '<div class="wf-foot"><span class="wf-sec">' . self::icon( 'key' ) . esc_html__( 'We never see your WordPress password', 'bitevio-online-ordering' ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- icon() is a fixed string.
		echo '<button type="submit" class="wf-btn is-red">' . esc_html__( 'Continue', 'bitevio-online-ordering' ) . self::icon( 'arrow' ) . '</button></div></form>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- icon() is a fixed string.
	}

	/**
	 * Setup step 2: colour and style, with the restaurant's own dishes as preview.
	 *
	 * @param array|null $menu Menu.
	 */
	private static function setup_look( $menu ) {
		echo '<h2 class="wf-h2">' . esc_html__( 'Choose a look', 'bitevio-online-ordering' ) . '</h2>';
		echo '<p class="wf-lead">' . esc_html__( 'Pick a colour and a style for your menu. You can change it later under Look and colours.', 'bitevio-online-ordering' ) . '</p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="wf-form" data-webfymt-look>';
		echo '<input type="hidden" name="action" value="webfymt_setup">';
		wp_nonce_field( 'webfymt_setup' );
		echo '<p class="wf-label">' . esc_html__( 'Colour', 'bitevio-online-ordering' ) . '</p>' . self::colors(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped parts.
		echo '<p class="wf-label">' . esc_html__( 'Style', 'bitevio-online-ordering' ) . '</p>' . self::preset_pictures(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped parts.
		if ( $menu ) {
			$ids = array();
			foreach ( WebFymt_Render::popular( $menu, 2 ) as $d ) {
				$ids[] = $d['id'];
			}
			echo '<div class="wf-mini-preview" data-webfymt-screen><div inert>' . WebFymt_Render::menu( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the renderer escapes.
				array(
					'dishes'   => $ids,
					'headings' => 'no',
					'schema'   => 'no',
				)
			) . '</div></div>';
		}
		echo '<div class="wf-foot"><button type="submit" name="webfymt_skip" value="1" class="wf-btn is-ghost">' . esc_html__( 'Skip setup', 'bitevio-online-ordering' ) . '</button>';
		echo '<button type="submit" class="wf-btn is-red">' . esc_html__( 'Continue', 'bitevio-online-ordering' ) . self::icon( 'arrow' ) . '</button></div></form>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- icon() is a fixed string.
	}

	/**
	 * Setup step 3: one click puts the menu page, the order button and popular dishes on the site.
	 */
	private static function setup_site() {
		$home_ok = 'page' === get_option( 'show_on_front' ) && (int) get_option( 'page_on_front' ) > 0;
		$exists  = WebFymt_Admin::created_page( 'menu' );
		echo '<h2 class="wf-h2">' . esc_html__( 'Put it on your site', 'bitevio-online-ordering' ) . '</h2>';
		echo '<p class="wf-lead">' . esc_html__( 'Choose what to add. Everything stays a normal WordPress page or setting that you can change later.', 'bitevio-online-ordering' ) . '</p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="wf-form">';
		echo '<input type="hidden" name="action" value="webfymt_go_live">';
		wp_nonce_field( 'webfymt_go_live' );
		echo '<div class="wf-choices">';
		$rows = array(
			array( 'webfymt_make_menu', 'menu', __( 'Create a Menu page', 'bitevio-online-ordering' ), $exists ? __( 'You already have one: it stays as it is.', 'bitevio-online-ordering' ) : __( 'Your full menu with photos, opening hours and delivery details.', 'bitevio-online-ordering' ), true, false ),
			array( 'webfymt_floating', 'cart', __( 'Show the order button on every page', 'bitevio-online-ordering' ), __( 'A small bar in the corner opens ordering from anywhere on your site.', 'bitevio-online-ordering' ), true, false ),
			array( 'webfymt_home', 'home', __( 'Show popular dishes on the home page', 'bitevio-online-ordering' ), $home_ok ? __( 'Added at the end of your home page; move it in the editor if you like.', 'bitevio-online-ordering' ) : __( 'Your home page shows your latest posts, so this is not possible. Add the "Selected dishes" block to any page instead.', 'bitevio-online-ordering' ), $home_ok, ! $home_ok ),
		);
		foreach ( $rows as $r ) {
			echo '<div class="wf-choice"><span class="wf-ic is-red" aria-hidden="true">' . self::icon( $r[1] ) . '</span><div><p class="wf-choice-title">' . esc_html( $r[2] ) . '</p><p class="wf-help">' . esc_html( $r[3] ) . '</p></div>' // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- icon() is a fixed string.
				. self::switch_field( esc_attr( $r[0] ), $r[4], $r[2], $r[0] . '_on', $r[5] ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped parts.
		}
		echo '</div><div class="wf-foot"><a class="wf-btn is-ghost" href="' . esc_url( WebFymt_Admin::url( 'setup' ) ) . '">' . esc_html__( 'Back', 'bitevio-online-ordering' ) . '</a>';
		echo '<button type="submit" class="wf-btn is-red">' . esc_html__( 'Go live', 'bitevio-online-ordering' ) . self::icon( 'arrow' ) . '</button></div></form>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- icon() is a fixed string.
	}

	/* ---------- Home ---------- */

	/**
	 * RUN PLUGIN W3: the checklist after the setup: menu on a page, order button on, delivery on,
	 * a photo on every dish. Each open item has one button to do it; all done = a short "all set".
	 *
	 * @param array     $menu  Menu.
	 * @param WP_Post[] $pages Pages that show the menu.
	 */
	private static function checklist( $menu, $pages ) {
		$s        = WebFymt_Settings::get();
		$facts    = WebFymt_Render::ordering_facts( $menu );
		$no_photo = WebFymt_Render::dishes_without_photo( $menu );
		$items    = array(
			array( ! empty( $pages ), __( 'Your menu is on a page', 'bitevio-online-ordering' ), __( 'One click makes a Menu page; add it to your site\'s menu afterwards.', 'bitevio-online-ordering' ), WebFymt_Admin::url( 'google' ), __( 'Create the Menu page', 'bitevio-online-ordering' ), false ),
			array( (bool) $s['floating'], __( 'The order button is on', 'bitevio-online-ordering' ), __( 'Guests can order from every page.', 'bitevio-online-ordering' ), WebFymt_Admin::url( 'button' ), __( 'Switch it on', 'bitevio-online-ordering' ), false ),
			array( ! empty( $facts['delivery'] ), __( 'Delivery is on', 'bitevio-online-ordering' ), __( 'Switch on delivery and add one area in your bitevio dashboard. Pickup only? Then leave this open.', 'bitevio-online-ordering' ), $s['origin'] . '/dashboard/delivery', __( 'Set up delivery', 'bitevio-online-ordering' ), true ),
			array( 0 === $no_photo, __( 'Every dish has a photo', 'bitevio-online-ordering' ), __( 'Dishes with a photo get ordered more often.', 'bitevio-online-ordering' ), $s['origin'] . '/dashboard/menu', __( 'Add photos', 'bitevio-online-ordering' ), true ),
		);
		$done = count( array_filter( wp_list_pluck( $items, 0 ) ) );
		echo '<section class="wf-card wf-checklist" aria-labelledby="wf-checklist-title"><div class="wf-card-head"><h3 id="wf-checklist-title">' . esc_html__( 'Your checklist', 'bitevio-online-ordering' ) . '</h3>';
		/* translators: 1: items done, 2: all items */
		echo '<span class="wf-muted">' . esc_html( sprintf( __( '%1$d of %2$d done', 'bitevio-online-ordering' ), $done, count( $items ) ) ) . '</span></div>';
		echo '<progress class="wf-progress" max="' . esc_attr( (string) count( $items ) ) . '" value="' . esc_attr( (string) $done ) . '">' . esc_html( $done . '/' . count( $items ) ) . '</progress>';
		if ( count( $items ) === $done ) {
			echo '<p class="wf-hand">' . esc_html__( 'All set: your site is ready for guests.', 'bitevio-online-ordering' ) . '</p>';
		}
		echo '<ul class="wf-check-steps">';
		$next = true;
		foreach ( $items as $it ) {
			$is_next = ! $it[0] && $next;
			$next    = $next && $it[0];
			$out     = $it[5] ? ' target="_blank" rel="noopener"' : '';
			echo '<li class="' . ( $it[0] ? 'is-done' : ( $is_next ? 'is-next' : '' ) ) . '"><span class="wf-step-mark" aria-hidden="true">' . ( $it[0] ? self::icon( 'check' ) : '' ) . '</span><div><b>' . esc_html( $it[1] ) . '</b>' // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- icon() is a fixed string.
				. ( $it[0] ? ' <span class="screen-reader-text">' . esc_html__( '(done)', 'bitevio-online-ordering' ) . '</span>' : '<p>' . esc_html( $it[2] ) . '</p>' ) . '</div>'
				. ( $it[0] ? '' : '<a class="wf-btn is-small ' . ( $is_next ? 'is-red' : 'is-line' ) . '" href="' . esc_url( $it[3] ) . '"' . $out . '>' . esc_html( $it[4] ) . ( $it[5] ? '<span class="screen-reader-text"> ' . esc_html__( '(opens in a new tab)', 'bitevio-online-ordering' ) . '</span>' : '' ) . '</a>' ) . '</li>';
		}
		echo '</ul></section>';
	}

	/**
	 * Pages and posts that show the menu (bitevio blocks or shortcodes), at most 20.
	 *
	 * @return WP_Post[]
	 */
	private static function pages_with_menu() {
		$found = get_posts(
			array(
				'post_type'      => array( 'page', 'post' ),
				'post_status'    => 'publish',
				's'              => 'webfymt',
				'posts_per_page' => 50,
				'no_found_rows'  => true,
			)
		);
		$out   = array();
		foreach ( $found as $p ) {
			if ( false !== strpos( $p->post_content, '<!-- wp:webfymt/' ) || false !== strpos( $p->post_content, '[webfymt_' ) ) {
				$out[ $p->ID ] = $p;
			}
		}
		return array_slice( $out, 0, 20, true );
	}

	/**
	 * Home: greeting, the red "You're live" card, numbers, best sellers, where the menu is, quick
	 * changes, photo tip and today.
	 */
	private static function page_home() {
		$menu = self::menu();
		$user = wp_get_current_user();
		$name = trim( (string) ( $user->first_name ? $user->first_name : $user->display_name ) );
		$hour = (int) wp_date( 'G' );
		/* translators: %s: the user's first name */
		$hi = $hour < 12 ? __( 'Good morning, %s', 'bitevio-online-ordering' ) : ( $hour < 18 ? __( 'Good afternoon, %s', 'bitevio-online-ordering' ) : __( 'Good evening, %s', 'bitevio-online-ordering' ) );
		self::top( sprintf( $hi, $name ), __( 'Here is how your website is selling today.', 'bitevio-online-ordering' ), 'home' );
		if ( ! $menu ) {
			echo '<section class="wf-card"><h3>' . esc_html__( 'bitevio cannot be reached right now', 'bitevio-online-ordering' ) . '</h3><p>' . esc_html__( 'No menu was saved yet. Please try "Update menu now" in a minute, or check the connection under Advanced.', 'bitevio-online-ordering' ) . '</p></section>';
			return;
		}
		$s      = WebFymt_Settings::get();
		$r      = $menu['restaurant'];
		$pages  = self::pages_with_menu();
		$stats  = WebFymt_Api::stats();
		$photo  = WebFymt_Render::photos( $menu, 1 );
		$open   = ! empty( $menu['status']['open'] );
		echo '<div class="wf-grid"><div class="wf-col">';

		// The red card.
		echo '<section class="wf-hero"><div class="wf-hero-tx"><p class="wf-hand">' . esc_html( $pages || $s['floating'] ? __( 'You\'re live!', 'bitevio-online-ordering' ) : __( 'Almost there!', 'bitevio-online-ordering' ) ) . '</p>';
		/* translators: %s: restaurant name */
		echo '<h3>' . esc_html( sprintf( $open ? __( '%s is taking orders', 'bitevio-online-ordering' ) : __( '%s is closed right now', 'bitevio-online-ordering' ), $r['name'] ) ) . '</h3><p>';
		if ( $pages ) {
			/* translators: %d: number of pages */
			echo esc_html( sprintf( _n( 'Your menu shows on %d page. Guests order and pay you directly.', 'Your menu shows on %d pages. Guests order and pay you directly.', count( $pages ), 'bitevio-online-ordering' ), count( $pages ) ) );
		} else {
			echo esc_html__( 'Your menu is not on a page yet. Create the Menu page under Pages and Google.', 'bitevio-online-ordering' );
		}
		echo '</p><div class="wf-hero-bt"><a class="wf-btn is-yellow" href="' . esc_url( home_url( '/' ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'View my website', 'bitevio-online-ordering' ) . self::icon( 'arrow' ) . '</a>' // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- icon() is a fixed string.
			. '<a class="wf-btn is-glass" href="' . esc_url( $s['origin'] . '/dashboard' ) . '" target="_blank" rel="noopener">' . esc_html__( 'Open bitevio', 'bitevio-online-ordering' ) . '</a></div></div>';
		echo '<p class="wf-badge"><b>0%</b>' . esc_html__( 'commission', 'bitevio-online-ordering' ) . '</p>';
		echo $photo ? '<img class="wf-hero-photo" src="' . esc_url( $photo[0] ) . '" alt="" width="200" height="200">' : '<span class="wf-hero-photo wf-hero-initial" aria-hidden="true">' . esc_html( mb_strtoupper( mb_substr( trim( $r['name'] ), 0, 1 ) ) ) . '</span>';
		echo '</section>';
		self::checklist( $menu, $pages );

		// Numbers (only with a connection code; hidden when bitevio sends none).
		if ( $stats ) {
			$cards = array(
				array( 'bag', 'is-red-full', __( 'Orders, last 7 days', 'bitevio-online-ordering' ), number_format_i18n( (int) $stats['orders'] ), $stats['ordersChange'] ?? null, wp_list_pluck( $stats['days'], 'orders' ), '#e03122' ),
				array( 'money', 'is-green', __( 'Money received, 7 days', 'bitevio-online-ordering' ), (string) ( $stats['revenue']['formatted'] ?? '' ), $stats['revenueChange'] ?? null, array_map( fn( $d ) => (int) ( $d['revenue']['minor'] ?? 0 ), $stats['days'] ), '#1a9b62' ),
			);
			echo '<div class="wf-kpis" style="--wf-kpis:' . count( $cards ) . '">';
			foreach ( $cards as $c ) {
				$change = null === $c[4] ? '' : '<span class="wf-up' . ( (int) $c[4] < 0 ? ' is-down' : '' ) . '">' . esc_html( ( (int) $c[4] > 0 ? '+' : '' ) . (int) $c[4] . '%' ) . '</span>';
				echo '<section class="wf-kpi"><div class="wf-kpi-h"><span class="wf-ic is-round ' . esc_attr( $c[1] ) . '" aria-hidden="true">' . self::icon( $c[0] ) . '</span>' . $change . '</div>' // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped parts.
					. '<p class="wf-kpi-label">' . esc_html( $c[2] ) . '</p><p class="wf-kpi-n">' . esc_html( $c[3] ) . '</p>' . self::spark( $c[5], $c[6] ) . '</section>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- spark() builds numbers only.
			}
			echo '</div>';
		}

		echo '<div class="wf-two">';
		// Best sellers (with a code), else the dishes shown as popular.
		$best = array();
		if ( $stats && ! empty( $stats['bestSellers'] ) ) {
			foreach ( $stats['bestSellers'] as $b ) {
				$d      = WebFymt_Render::find_dish( $menu, (string) ( $b['name'] ?? '' ) );
				$best[] = array( (string) $b['name'], $d ? $d['price']['formatted'] : '', $d && ! empty( $d['photo']['small'] ) ? $d['photo']['small'] : '', sprintf( /* translators: %d: how many were sold */ _n( '%d sold', '%d sold', (int) $b['sold'], 'bitevio-online-ordering' ), (int) $b['sold'] ) );
			}
		}
		$title = $best ? __( 'Best sellers', 'bitevio-online-ordering' ) : __( 'Popular on your menu', 'bitevio-online-ordering' );
		if ( ! $best ) {
			foreach ( WebFymt_Render::popular( $menu, 4 ) as $d ) {
				$best[] = array( $d['name'], $d['price']['formatted'], $d['photo']['small'] ?? '', '' );
			}
		}
		echo '<section class="wf-card"><div class="wf-card-head"><h3>' . esc_html( $title ) . '</h3><a href="' . esc_url( WebFymt_Admin::url( 'menu' ) ) . '">' . esc_html__( 'See all', 'bitevio-online-ordering' ) . '</a></div><ul class="wf-best">';
		foreach ( array_slice( $best, 0, 4 ) as $b ) {
			echo '<li>' . ( '' !== $b[2] ? '<img src="' . esc_url( $b[2] ) . '" alt="" width="52" height="52">' : '<span class="wf-noimg" aria-hidden="true">' . esc_html( mb_strtoupper( mb_substr( $b[0], 0, 1 ) ) ) . '</span>' )
				. '<div><b>' . esc_html( $b[0] ) . '</b><small>' . esc_html( $b[1] ) . '</small></div>' . ( '' !== $b[3] ? '<span class="wf-sold">' . esc_html( $b[3] ) . '</span>' : '' ) . '</li>';
		}
		echo '</ul>' . ( $stats ? '' : '<p class="wf-help">' . esc_html__( 'Connect with a code to see how many of each dish were sold.', 'bitevio-online-ordering' ) . '</p>' ) . '</section>';

		// Where the menu shows.
		echo '<section class="wf-card"><div class="wf-card-head"><h3>' . esc_html__( 'Your menu is on', 'bitevio-online-ordering' ) . '</h3><a href="' . esc_url( WebFymt_Admin::url( 'google' ) ) . '">' . esc_html__( 'Add a page', 'bitevio-online-ordering' ) . '</a></div>';
		$rows      = array();
		$menu_page = WebFymt_Admin::created_page( 'menu' );
		$home_page = WebFymt_Admin::created_page( 'home' );
		foreach ( $pages as $p ) {
			$is_menu = $menu_page && $menu_page->ID === $p->ID;
			$is_home = $home_page && $home_page->ID === $p->ID;
			$rows[]  = array( $is_home ? 'home' : 'menu', $is_home ? 'is-yellow-full' : 'is-red-full', get_the_title( $p ), $is_menu ? __( 'Full menu with photos', 'bitevio-online-ordering' ) : ( $is_home ? __( 'Popular dishes', 'bitevio-online-ordering' ) : __( 'Shows bitevio blocks', 'bitevio-online-ordering' ) ), get_permalink( $p ) );
		}
		if ( $s['floating'] ) {
			$where  = 'front' === $s['fb_pages'] ? __( 'Home page only', 'bitevio-online-ordering' ) : ( 'ids' === $s['fb_pages'] ? __( 'Chosen pages', 'bitevio-online-ordering' ) : __( 'Every page', 'bitevio-online-ordering' ) );
			$corner = 'bottom-left' === $s['position'] ? __( 'bottom left', 'bitevio-online-ordering' ) : __( 'bottom right', 'bitevio-online-ordering' );
			$rows[] = array( 'cart', 'is-orange', __( 'Order button', 'bitevio-online-ordering' ), $where . ', ' . $corner, WebFymt_Admin::url( 'button' ) );
		}
		if ( ! $rows ) {
			echo '<p class="wf-help">' . esc_html__( 'Not on any page yet.', 'bitevio-online-ordering' ) . '</p>';
			self::action_form( 'webfymt_create_page', __( 'Create the Menu page', 'bitevio-online-ordering' ), 'wf-btn is-red is-small', array( 'webfymt_kind' => 'menu' ) );
		}
		echo '<ul class="wf-where">';
		foreach ( array_slice( $rows, 0, 5 ) as $w ) {
			echo '<li><a href="' . esc_url( $w[4] ) . '"' . ( 'cart' === $w[0] ? '' : ' target="_blank" rel="noopener"' ) . '><span class="wf-ic ' . esc_attr( $w[1] ) . '" aria-hidden="true">' . self::icon( $w[0] ) . '</span><span><b>' . esc_html( $w[2] ) . '</b><small>' . esc_html( $w[3] ) . '</small></span>' . self::icon( 'ext', 'wf-muted' ) . '</a></li>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- icon() is a fixed string.
		}
		echo '</ul></section></div></div>';

		// Right column.
		echo '<div class="wf-col">';
		$preview = $menu_page ? get_permalink( $menu_page ) : home_url( '/' );
		echo '<section class="wf-card"><h3>' . esc_html__( 'Quick changes', 'bitevio-online-ordering' ) . '</h3><ul class="wf-quick">';
		foreach ( array(
			array( WebFymt_Admin::url( 'look' ), 'brush', 'is-red', __( 'Change colours', 'bitevio-online-ordering' ), false ),
			array( WebFymt_Admin::url( 'bar' ), 'bell', 'is-yellow', __( 'Post an announcement', 'bitevio-online-ordering' ), false ),
			array( WebFymt_Admin::url( 'button' ), 'cart', 'is-orange', __( 'Change the order button', 'bitevio-online-ordering' ), false ),
			array( $preview, 'eye', 'is-green', __( 'Preview my site', 'bitevio-online-ordering' ), true ),
		) as $q ) {
			echo '<li><a href="' . esc_url( $q[0] ) . '"' . ( $q[4] ? ' target="_blank" rel="noopener"' : '' ) . '><span class="wf-ic ' . esc_attr( $q[2] ) . '" aria-hidden="true">' . self::icon( $q[1] ) . '</span>' . esc_html( $q[3] ) . '</a></li>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- icon() is a fixed string.
		}
		echo '</ul></section>';

		$no_photo = WebFymt_Render::dishes_without_photo( $menu );
		if ( $no_photo > 0 ) {
			/* translators: %d: number of dishes */
			echo '<section class="wf-tip"><span class="wf-ic is-red-full is-round" aria-hidden="true">' . self::icon( 'star' ) . '</span><div><b>' . esc_html( sprintf( _n( '%d dish has no photo', '%d dishes have no photo', $no_photo, 'bitevio-online-ordering' ), $no_photo ) ) . '</b>' // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- icon() is a fixed string.
				. '<p>' . esc_html__( 'Dishes with a photo get ordered more often.', 'bitevio-online-ordering' ) . '</p><a class="wf-btn is-red is-small" href="' . esc_url( $s['origin'] . '/dashboard/menu' ) . '" target="_blank" rel="noopener">' . esc_html__( 'Add photos', 'bitevio-online-ordering' ) . self::icon( 'arrow' ) . '</a></div></section>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- icon() is a fixed string.
		}

		// Guests cannot choose delivery yet (bitevio sends the ordering facts since 2026-11-21): one click to set it up.
		$del_facts = WebFymt_Render::ordering_facts( $menu );
		if ( ! empty( $menu['ordering'] ) && ! $del_facts['delivery'] && $del_facts['pickup'] ) {
			echo '<section class="wf-tip"><span class="wf-ic is-yellow-full is-round" aria-hidden="true">' . self::icon( 'truck' ) . '</span><div><b>' . esc_html__( 'Guests cannot choose delivery yet', 'bitevio-online-ordering' ) . '</b>' // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- icon() is a fixed string.
				. '<p>' . esc_html__( 'Switch on delivery and add one area in your bitevio dashboard. Then guests see Delivery at the checkout. Selling pickup only? Then all is well.', 'bitevio-online-ordering' ) . '</p><a class="wf-btn is-red is-small" href="' . esc_url( $s['origin'] . '/dashboard/delivery' ) . '" target="_blank" rel="noopener">' . esc_html__( 'Set up delivery', 'bitevio-online-ordering' ) . self::icon( 'arrow' ) . '</a></div></section>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- icon() is a fixed string.
		}

		$today = WebFymt_Render::today_text( $menu );
		$facts = WebFymt_Render::ordering_facts( $menu );
		echo '<section class="wf-card"><h3>' . esc_html__( 'Today', 'bitevio-online-ordering' ) . '</h3><ul class="wf-today">';
		echo '<li><span class="wf-ic is-round ' . ( $open ? 'is-green' : 'is-red' ) . '" aria-hidden="true">' . self::icon( 'clock' ) . '</span><span><b>' . esc_html( $today ) . '</b>' . esc_html( WebFymt_Render::status_text( $menu ) ) . '</span></li>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- icon() is a fixed string.
		if ( '' !== $facts['title'] ) {
			echo '<li><span class="wf-ic is-round is-yellow-full" aria-hidden="true">' . self::icon( 'truck' ) . '</span><span><b>' . esc_html( $facts['title'] ) . '</b>' . esc_html( $facts['line'] ) . '</span></li>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- icon() is a fixed string.
		}
		echo '</ul></section></div></div>';
	}

	/**
	 * A small line chart (numbers only).
	 *
	 * @param int[]  $values Values, oldest first.
	 * @param string $color  Fixed colour.
	 * @return string SVG.
	 */
	private static function spark( $values, $color ) {
		$values = array_map( 'intval', array_values( (array) $values ) );
		$n      = count( $values );
		if ( $n < 2 ) {
			return '';
		}
		$max = max( 1, max( $values ) );
		$pts = array();
		foreach ( $values as $i => $v ) {
			$pts[] = round( $i * 200 / ( $n - 1 ), 1 ) . ' ' . round( 30 - ( $v / $max ) * 26, 1 );
		}
		return '<svg class="wf-spark" viewBox="0 0 200 34" preserveAspectRatio="none" aria-hidden="true"><path d="M' . esc_attr( implode( ' L', $pts ) ) . '" fill="none" stroke="' . esc_attr( $color ) . '" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg>';
	}

	/* ---------- Look and colours ---------- */

	/**
	 * Colour circles: the restaurant's own colour and the safe colours.
	 *
	 * @return string HTML.
	 */
	private static function colors() {
		$s      = WebFymt_Settings::get();
		$labels = array(
			''         => __( 'Your restaurant\'s colour (from bitevio)', 'bitevio-online-ordering' ),
			'tomato'   => __( 'Tomato red', 'bitevio-online-ordering' ),
			'ocean'    => __( 'Ocean blue', 'bitevio-online-ordering' ),
			'forest'   => __( 'Forest green', 'bitevio-online-ordering' ),
			'teal'     => __( 'Teal', 'bitevio-online-ordering' ),
			'plum'     => __( 'Plum', 'bitevio-online-ordering' ),
			'charcoal' => __( 'Charcoal', 'bitevio-online-ordering' ),
		);
		$own    = WebFymt_Settings::own_colors( self::menu() );
		$html   = '<fieldset class="wf-colors"><legend class="screen-reader-text">' . esc_html__( 'Colour', 'bitevio-online-ordering' ) . '</legend>';
		foreach ( $labels as $key => $label ) {
			$shades = '' === $key ? $own : WebFymt_Settings::COLORS[ $key ];
			$html  .= '<label class="wf-color' . ( '' === $key ? ' is-own' : '' ) . '" title="' . esc_attr( $label ) . '"><input type="radio" name="' . self::name( 'color' ) . '" value="' . esc_attr( $key ) . '" data-base="' . esc_attr( $shades[0] ) . '" data-deep="' . esc_attr( $shades[1] ) . '" data-tint="' . esc_attr( $shades[2] ) . '"' . checked( $key, $s['color'], false ) . '>'
				. '<span style="background:' . esc_attr( $shades[0] ) . '" aria-hidden="true"></span><em class="screen-reader-text">' . esc_html( $label ) . '</em></label>';
		}
		// RUN PLUGIN W2: your own colour (saved only when white text on it stays easy to read).
		$custom = '' !== $s['color_custom'] ? $s['color_custom'] : '#7a3e9d';
		$mine   = WebFymt_Settings::custom_ok( $custom ) ? WebFymt_Settings::shades( $custom ) : WebFymt_Settings::COLORS['plum'];
		$html  .= '<label class="wf-color is-custom" title="' . esc_attr__( 'Your own colour', 'bitevio-online-ordering' ) . '"><input type="radio" name="' . self::name( 'color' ) . '" value="custom" data-base="' . esc_attr( $mine[0] ) . '" data-deep="' . esc_attr( $mine[1] ) . '" data-tint="' . esc_attr( $mine[2] ) . '"' . checked( 'custom', $s['color'], false ) . '>'
			. '<span style="background:' . esc_attr( $mine[0] ) . '" aria-hidden="true"></span><em class="screen-reader-text">' . esc_html__( 'Your own colour', 'bitevio-online-ordering' ) . '</em></label>';
		$html  .= '</fieldset><p class="wf-custom-color"><label for="webfymt_color_custom">' . esc_html__( 'Your own colour (the last circle)', 'bitevio-online-ordering' ) . '</label> <input type="color" id="webfymt_color_custom" name="' . self::name( 'color_custom' ) . '" value="' . esc_attr( $custom ) . '"></p>'
			. '<p class="wf-help wf-warn" id="webfymt_color_warn" role="status"' . ( WebFymt_Settings::custom_ok( $custom ) ? ' hidden' : '' ) . '>' . esc_html__( 'That colour is too light: white text on it would be hard to read. Choose a darker one.', 'bitevio-online-ordering' ) . '</p>';
		return $html . '<p class="wf-help">' . esc_html__( 'The first circle is your restaurant\'s colour from bitevio. Your own colour is saved only when white text on it stays easy to read.', 'bitevio-online-ordering' ) . '</p>';
	}

	/**
	 * The three style presets as picture choices.
	 *
	 * @return string HTML.
	 */
	private static function preset_pictures() {
		return self::pictures(
			'preset',
			array(
				'classic' => array( __( 'Classic: roomy cards', 'bitevio-online-ordering' ), 'classic' ),
				'compact' => array( __( 'Compact: more dishes on the screen', 'bitevio-online-ordering' ), 'compact' ),
				'cards'   => array( __( 'Coloured: each category on a light colour panel', 'bitevio-online-ordering' ), 'cards' ),
			),
			__( 'Style preset', 'bitevio-online-ordering' )
		);
	}

	/**
	 * Look and colours: colour, style, cards, buttons, background, font, corners, own CSS, with a
	 * live preview (computer or phone).
	 */
	private static function page_look() {
		$s = WebFymt_Settings::get();
		self::top( __( 'Look and colours', 'bitevio-online-ordering' ), __( 'Make the menu on your site look like your restaurant.', 'bitevio-online-ordering' ), 'look' );
		echo '<div class="wf-split"><div>';
		self::form_start( 'look', 'wf-card' );
		echo '<div data-webfymt-look>';
		self::row( __( 'Colour', 'bitevio-online-ordering' ), self::colors() );
		self::row( __( 'Style', 'bitevio-online-ordering' ), self::preset_pictures() );
		self::row(
			__( 'Dish cards', 'bitevio-online-ordering' ),
			self::pills(
				'card_style',
				array(
					'border' => __( 'Thin border', 'bitevio-online-ordering' ),
					'shadow' => __( 'Soft shadow', 'bitevio-online-ordering' ),
					'flat'   => __( 'No frame', 'bitevio-online-ordering' ),
				),
				__( 'Dish cards', 'bitevio-online-ordering' )
			)
		);
		self::row(
			__( 'Buttons', 'bitevio-online-ordering' ),
			self::pills(
				'button_style',
				array(
					'filled'  => __( 'Filled with the colour', 'bitevio-online-ordering' ),
					'outline' => __( 'Outline only', 'bitevio-online-ordering' ),
				),
				__( 'Buttons', 'bitevio-online-ordering' )
			)
		);
		self::row(
			__( 'Background', 'bitevio-online-ordering' ),
			self::pills(
				'scheme',
				array(
					'light' => __( 'Same as my theme', 'bitevio-online-ordering' ),
					'dark'  => __( 'Dark panel', 'bitevio-online-ordering' ),
					'auto'  => __( 'Dark only when the visitor\'s device is in dark mode', 'bitevio-online-ordering' ),
				),
				__( 'Background', 'bitevio-online-ordering' )
			)
		);
		self::row(
			__( 'Font', 'bitevio-online-ordering' ),
			self::pills(
				'font',
				array(
					'webfymt' => __( 'Poppins (included with the plugin, not loaded from Google)', 'bitevio-online-ordering' ),
					'theme'   => __( 'Use my theme\'s fonts', 'bitevio-online-ordering' ),
				),
				__( 'Font', 'bitevio-online-ordering' )
			)
		);
		self::row(
			__( 'Corner roundness', 'bitevio-online-ordering' ),
			'<div class="wf-range"><input type="range" id="webfymt_radius" name="' . self::name( 'radius' ) . '" min="0" max="24" step="1" value="' . esc_attr( (string) $s['radius'] ) . '"><output for="webfymt_radius">' . esc_html( (string) $s['radius'] ) . ' px</output></div>',
			__( '0 = square corners, 24 = very round.', 'bitevio-online-ordering' ),
			'webfymt_radius'
		);
		echo '</div>';
		self::form_end();
		self::design_defaults();
		self::reset_page( 'look' );
		echo '</div><div class="wf-sticky">';
		self::preview();
		echo '</div></div>';
	}

	/**
	 * RUN MARKET W2 (2.7.0): the design defaults of every bitevio widget (blocks, Elementor, shortcodes). A widget's
	 * own choice wins; empty = as before. "Use my theme's colours" leaves the colours to the theme. And the app store
	 * links for the "App download buttons" widget (shown only when typed).
	 */
	private static function design_defaults() {
		$d    = WebFymt_Design::defaults();
		$raw  = get_option( WebFymt_Design::OPTION, array() );
		$f    = function ( $k ) {
			return 'wf_design[' . $k . ']';
		};
		$text = function ( $k, $label, $type = 'text', $extra = '' ) use ( $d, $raw, $f ) {
			$v = $d[ $k ] ?? ( is_array( $raw ) ? (string) ( $raw[ $k ] ?? '' ) : '' );
			return '<p class="wf-field"><label for="wfd_' . esc_attr( $k ) . '">' . esc_html( $label ) . '</label><input class="wf-input" id="wfd_' . esc_attr( $k ) . '" type="' . esc_attr( $type ) . '" name="' . esc_attr( $f( $k ) ) . '" value="' . esc_attr( (string) $v ) . '"' . $extra . '></p>';
		};
		$sel  = function ( $k, $label, $options ) use ( $d, $f ) {
			$o = '<option value="">' . esc_html__( 'As before', 'bitevio-online-ordering' ) . '</option>';
			foreach ( $options as $v => $l ) {
				$o .= '<option value="' . esc_attr( (string) $v ) . '"' . selected( (string) ( $d[ $k ] ?? '' ), (string) $v, false ) . '>' . esc_html( $l ) . '</option>';
			}
			return '<p class="wf-field"><label for="wfd_' . esc_attr( $k ) . '">' . esc_html( $label ) . '</label><select class="wf-input" id="wfd_' . esc_attr( $k ) . '" name="' . esc_attr( $f( $k ) ) . '">' . $o . '</select></p>';
		};
		$html  = '<p class="wf-help">' . esc_html__( 'These apply to every bitevio widget, block and shortcode. A widget\'s own choice wins. Empty = as before.', 'bitevio-online-ordering' ) . '</p>';
		$html .= '<p class="wf-field"><label><input type="checkbox" name="' . esc_attr( $f( 'theme_colors' ) ) . '" value="1"' . checked( ! empty( $d['theme_colors'] ), true, false ) . '> ' . esc_html__( 'Use my theme\'s colours', 'bitevio-online-ordering' ) . '</label></p>';
		$html .= '<div class="wf-grid-2">';
		$html .= $sel( 'cols_desktop', __( 'Columns on a computer', 'bitevio-online-ordering' ), array_combine( range( 1, 6 ), range( 1, 6 ) ) );
		$html .= $sel( 'cols_tablet', __( 'Columns on a tablet', 'bitevio-online-ordering' ), array_combine( range( 1, 4 ), range( 1, 4 ) ) );
		$html .= $sel( 'cols_phone', __( 'Columns on a phone', 'bitevio-online-ordering' ), array_combine( range( 1, 2 ), range( 1, 2 ) ) );
		$html .= $text( 'gap', __( 'Space between cards', 'bitevio-online-ordering' ), 'number', ' min="0" max="48"' );
		foreach ( array(
			'card_bg'           => __( 'Card background', 'bitevio-online-ordering' ),
			'ink'               => __( 'Text colour', 'bitevio-online-ordering' ),
			'price_color'       => __( 'Price colour', 'bitevio-online-ordering' ),
			'button_color'      => __( 'Button colour', 'bitevio-online-ordering' ),
			'button_text_color' => __( 'Button text colour', 'bitevio-online-ordering' ),
			'border_color'      => __( 'Border colour', 'bitevio-online-ordering' ),
		) as $k => $label ) {
			$html .= $text( $k, $label, 'text', ' placeholder="#1b1412" pattern="#[0-9A-Fa-f]{3,6}"' );
		}
		$html .= $text( 'button_label', __( 'Button text', 'bitevio-online-ordering' ), 'text', ' maxlength="40" placeholder="' . esc_attr__( 'Order', 'bitevio-online-ordering' ) . '"' );
		$html .= $text( 'border_width', __( 'Border width', 'bitevio-online-ordering' ), 'number', ' min="0" max="8"' );
		$html .= $sel( 'border_style', __( 'Border style', 'bitevio-online-ordering' ), array( 'none' => __( 'None', 'bitevio-online-ordering' ), 'solid' => __( 'Solid', 'bitevio-online-ordering' ), 'dashed' => __( 'Dashed', 'bitevio-online-ordering' ), 'dotted' => __( 'Dotted', 'bitevio-online-ordering' ) ) );
		$html .= $sel( 'shadow', __( 'Shadow', 'bitevio-online-ordering' ), array( 'yes' => __( 'On', 'bitevio-online-ordering' ), 'no' => __( 'Off', 'bitevio-online-ordering' ) ) );
		$html .= $sel( 'font_family', __( 'Font', 'bitevio-online-ordering' ), array( 'theme' => __( 'Theme default', 'bitevio-online-ordering' ), 'webfymt' => __( 'bitevio font (Poppins)', 'bitevio-online-ordering' ), 'system' => __( 'Phone and computer font', 'bitevio-online-ordering' ), 'serif' => __( 'Serif', 'bitevio-online-ordering' ) ) );
		$html .= $text( 'font_size', __( 'Text size', 'bitevio-online-ordering' ), 'number', ' min="11" max="28"' );
		$html .= $sel( 'font_weight', __( 'Text weight', 'bitevio-online-ordering' ), array( '400' => __( 'Normal', 'bitevio-online-ordering' ), '500' => '500', '600' => '600', '700' => __( 'Bold', 'bitevio-online-ordering' ), '800' => '800' ) );
		$html .= $sel( 'image_shape', __( 'Photo shape', 'bitevio-online-ordering' ), array( 'square' => __( 'Square', 'bitevio-online-ordering' ), '43' => '4:3', 'round' => __( 'Round', 'bitevio-online-ordering' ) ) );
		$show  = array( 'yes' => __( 'Show', 'bitevio-online-ordering' ), 'no' => __( 'Hide', 'bitevio-online-ordering' ) );
		foreach ( array( 'show_photo' => __( 'Photo', 'bitevio-online-ordering' ), 'show_description' => __( 'Description', 'bitevio-online-ordering' ), 'show_price' => __( 'Price', 'bitevio-online-ordering' ), 'show_button' => __( 'Button', 'bitevio-online-ordering' ), 'show_allergens' => __( 'Allergens', 'bitevio-online-ordering' ) ) as $k => $label ) {
			$html .= $sel( $k, $label, $show );
		}
		$html .= $sel( 'click', __( 'On click', 'bitevio-online-ordering' ), array( 'menu' => __( 'Open this dish in the main menu', 'bitevio-online-ordering' ), 'popup' => __( 'Open the order popup with this dish', 'bitevio-online-ordering' ), 'page' => __( 'Open the bitevio ordering page', 'bitevio-online-ordering' ) ) );
		$html .= '</div><h3 class="wf-h3">' . esc_html__( 'App download buttons', 'bitevio-online-ordering' ) . '</h3>';
		$html .= '<p class="wf-help">' . esc_html__( 'Only links to Google Play (play.google.com) and the App Store (apps.apple.com) are shown.', 'bitevio-online-ordering' ) . '</p>';
		$html .= $text( 'store_android', __( 'Google Play link', 'bitevio-online-ordering' ), 'url', ' placeholder="https://play.google.com/store/apps/details?id=…"' );
		$html .= $text( 'store_ios', __( 'App Store link', 'bitevio-online-ordering' ), 'url', ' placeholder="https://apps.apple.com/app/…"' );
		echo '<section class="wf-card" aria-labelledby="wf-design-h"><h2 class="wf-h2" id="wf-design-h">' . esc_html__( 'Widget design (all widgets)', 'bitevio-online-ordering' ) . '</h2>';
		self::action_form( 'webfymt_design', __( 'Save', 'bitevio-online-ordering' ), 'wf-btn', array(), $html );
		echo '</section>';
	}

	/* ---------- Menu on your site ---------- */

	/**
	 * Menu on your site: top of the menu page, layout, photos, what to show, category order, hidden
	 * categories and recommended dishes.
	 */
	private static function page_menu() {
		$s    = WebFymt_Settings::get();
		$menu = self::menu();
		self::top( __( 'Menu on your site', 'bitevio-online-ordering' ), __( 'Choose how the menu looks and what it shows on every page with a bitevio block.', 'bitevio-online-ordering' ), 'menu' );
		self::form_start( 'menu' );
		echo '<div class="wf-split"><div>';

		echo '<section class="wf-card"><h3>' . esc_html__( 'Top of the menu page', 'bitevio-online-ordering' ) . '</h3><p class="wf-help">' . esc_html__( 'Shown by the Restaurant banner block. Leave empty to use your restaurant\'s name and our standard text.', 'bitevio-online-ordering' ) . '</p>';
		self::row( __( 'Small handwritten line', 'bitevio-online-ordering' ), '<input type="text" class="wf-text" id="webfymt_hero_kicker" name="' . self::name( 'hero_kicker' ) . '" maxlength="60" value="' . esc_attr( $s['hero_kicker'] ) . '" placeholder="' . esc_attr__( 'Fresh from our kitchen', 'bitevio-online-ordering' ) . '">', '', 'webfymt_hero_kicker' );
		self::row( __( 'Big heading', 'bitevio-online-ordering' ), '<input type="text" class="wf-text" id="webfymt_hero_title" name="' . self::name( 'hero_title' ) . '" maxlength="90" value="' . esc_attr( $s['hero_title'] ) . '" placeholder="' . esc_attr__( 'Real Italian food, *delivered hot* to you', 'bitevio-online-ordering' ) . '">', __( 'Put *stars* around the words that should be in your colour.', 'bitevio-online-ordering' ), 'webfymt_hero_title' );
		self::row( __( 'Short text', 'bitevio-online-ordering' ), '<textarea class="wf-textarea" id="webfymt_hero_text" name="' . self::name( 'hero_text' ) . '" maxlength="240" rows="2">' . esc_textarea( $s['hero_text'] ) . '</textarea>', '', 'webfymt_hero_text' );
		// RUN MENU P6: the phone on the "Questions?" card at the bottom of the menu page.
		self::row( __( 'Phone for guests\' questions', 'bitevio-online-ordering' ), '<input type="tel" class="wf-text" id="webfymt_phone" name="' . self::name( 'phone' ) . '" maxlength="30" value="' . esc_attr( $s['phone'] ) . '" autocomplete="tel">', __( 'Shown on the "Questions?" card under the menu. Empty: no phone is shown.', 'bitevio-online-ordering' ), 'webfymt_phone' );
		echo '</section>';

		echo '<section class="wf-card"><h3>' . esc_html__( 'Dishes', 'bitevio-online-ordering' ) . '</h3>';
		self::row(
			__( 'Layout', 'bitevio-online-ordering' ),
			self::pictures(
				'layout',
				array(
					'list' => array( __( 'List with round photos', 'bitevio-online-ordering' ), 'list' ),
					'grid' => array( __( 'Cards side by side', 'bitevio-online-ordering' ), 'grid' ),
				),
				__( 'Layout', 'bitevio-online-ordering' )
			),
			__( 'Used by every menu block and shortcode set to "As set in bitevio". A block can still choose its own.', 'bitevio-online-ordering' )
		);
		self::row(
			__( 'Columns on wide screens', 'bitevio-online-ordering' ),
			self::select(
				'columns',
				array(
					1 => '1',
					2 => '2',
					3 => '3',
					4 => '4',
				)
			),
			__( 'Phones always show one column.', 'bitevio-online-ordering' ),
			'webfymt_columns'
		);
		self::row(
			__( 'Photos', 'bitevio-online-ordering' ),
			self::select(
				'photo_size',
				array(
					'small'  => __( 'Small', 'bitevio-online-ordering' ),
					'medium' => __( 'Medium', 'bitevio-online-ordering' ),
					'large'  => __( 'Large', 'bitevio-online-ordering' ),
					'none'   => __( 'No photos', 'bitevio-online-ordering' ),
				)
			) . ' ' . self::select(
				'photo_shape',
				array(
					'circle'  => __( 'Circle', 'bitevio-online-ordering' ),
					'rounded' => __( 'Rounded corners', 'bitevio-online-ordering' ),
					'square'  => __( 'Square corners', 'bitevio-online-ordering' ),
				)
			),
			'',
			'webfymt_photo_size'
		);
		self::row(
			__( 'Show', 'bitevio-online-ordering' ),
			'<div class="wf-stack">' . self::toggle( 'show_desc', __( 'Descriptions', 'bitevio-online-ordering' ) )
				. self::toggle( 'show_prices', __( 'Prices', 'bitevio-online-ordering' ) )
				. self::toggle( 'show_allergens', __( 'Allergens', 'bitevio-online-ordering' ) )
				. self::toggle( 'show_sold_out', __( 'Sold-out dishes (greyed out, with "Sold out")', 'bitevio-online-ordering' ) ) . '</div>',
			__( 'Switching off prices or allergens here hides them on your site only; the ordering page always shows them.', 'bitevio-online-ordering' )
		);
		echo '</section>';

		echo '<section class="wf-card"><h3>' . esc_html__( 'Categories and recommended dishes', 'bitevio-online-ordering' ) . '</h3>';
		if ( $menu ) {
			echo '<input type="hidden" name="' . self::name( '_lists' ) . '" value="1">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- name() escapes.
			$cats  = WebFymt_Render::arranged( $menu['categories'], false );
			$table = '<table class="wf-table"><thead><tr><th scope="col">' . esc_html__( 'Position', 'bitevio-online-ordering' ) . '</th><th scope="col">' . esc_html__( 'Category', 'bitevio-online-ordering' ) . '</th><th scope="col">' . esc_html__( 'Hide on the full menu', 'bitevio-online-ordering' ) . '</th></tr></thead><tbody>';
			foreach ( $cats as $i => $cat ) {
				$id     = 'webfymt_pos_' . sanitize_html_class( $cat['id'] );
				$table .= '<tr><td><input type="number" min="1" max="999" class="wf-num" id="' . esc_attr( $id ) . '" name="' . self::name( 'cat_pos' ) . '[' . esc_attr( $cat['id'] ) . ']" value="' . esc_attr( (string) ( $i + 1 ) ) . '"></td>'
					/* translators: %d: number of dishes */
					. '<td><label for="' . esc_attr( $id ) . '"><b>' . esc_html( $cat['name'] ) . '</b></label> <span class="wf-muted">' . esc_html( sprintf( _n( '%d dish', '%d dishes', count( $cat['dishes'] ), 'bitevio-online-ordering' ), count( $cat['dishes'] ) ) ) . '</span></td>'
					/* translators: %s: category name */
					. '<td>' . self::switch_field( self::name( 'cat_hidden' ) . '[]', in_array( $cat['id'], $s['cat_hidden'], true ), sprintf( __( 'Hide %s', 'bitevio-online-ordering' ), $cat['name'] ), 'webfymt_hide_' . sanitize_html_class( $cat['id'] ), false, $cat['id'], true ) . '</td></tr>';
			}
			$table .= '</tbody></table>';
			self::row( __( 'Category order', 'bitevio-online-ordering' ), $table, __( 'Type 1 for the first category, 2 for the second, and so on. A hidden category can still be shown by a block that picks it by name.', 'bitevio-online-ordering' ) );

			$featured = '<div class="wf-featured">';
			foreach ( $cats as $cat ) {
				$featured .= '<details><summary>' . esc_html( $cat['name'] ) . '</summary><fieldset class="wf-stack"><legend class="screen-reader-text">' . esc_html( $cat['name'] ) . '</legend>';
				foreach ( $cat['dishes'] as $d ) {
					$featured .= '<label class="wf-check"><input type="checkbox" name="' . self::name( 'featured' ) . '[]" value="' . esc_attr( $d['id'] ) . '"' . checked( in_array( $d['id'], $s['featured'], true ), true, false ) . '> ' . esc_html( $d['name'] ) . '</label>';
				}
				$featured .= '</fieldset></details>';
			}
			$featured .= '</div>';
			/* translators: %d: number of dishes */
			$chosen = sprintf( _n( '%d dish chosen.', '%d dishes chosen.', count( $s['featured'] ), 'bitevio-online-ordering' ), count( $s['featured'] ) );
			self::row( __( 'Most popular dishes', 'bitevio-online-ordering' ), $featured, $chosen . ' ' . __( 'Shown as big photo cards at the top of the menu. Without a choice, dishes you marked "Popular" in bitevio are shown.', 'bitevio-online-ordering' ) );
		} else {
			echo '<p class="wf-help">' . esc_html__( 'Connect your restaurant to order, hide or recommend categories and dishes.', 'bitevio-online-ordering' ) . '</p>';
		}
		echo '</section></div><div class="wf-sticky">';
		self::preview();
		echo '</div></div>';
		self::form_end();
		self::reset_page( 'menu' );
	}

	/* ---------- Order button ---------- */

	/**
	 * Order button: the floating bar (on/off, text, icon, size, corner, distance, pages, devices,
	 * closed) and the ordering window (language, width, dish clicks).
	 */
	private static function page_button() {
		$s = WebFymt_Settings::get();
		self::top( __( 'Order button', 'bitevio-online-ordering' ), __( 'A dark bar in the corner of your pages opens ordering on top of your site.', 'bitevio-online-ordering' ), 'button' );
		self::form_start( 'button' );
		echo '<div class="wf-split"><div><section class="wf-card" data-webfymt-button>';
		self::row( __( 'Order button', 'bitevio-online-ordering' ), self::toggle( 'floating', __( 'Show the order button in a corner of the page', 'bitevio-online-ordering' ) ) );
		self::row(
			__( 'Button text', 'bitevio-online-ordering' ),
			'<input type="text" class="wf-text" id="webfymt_floating_text" name="' . self::name( 'floating_text' ) . '" maxlength="40" value="' . esc_attr( $s['floating_text'] ) . '" placeholder="' . esc_attr__( 'Order online', 'bitevio-online-ordering' ) . '">',
			__( 'Leave empty for "Order online" in the visitor\'s language.', 'bitevio-online-ordering' ),
			'webfymt_floating_text'
		);
		self::row(
			__( 'Icon', 'bitevio-online-ordering' ),
			self::pills(
				'fb_icon',
				array(
					'bag'  => __( 'Shopping bag', 'bitevio-online-ordering' ),
					'cart' => __( 'Shopping cart', 'bitevio-online-ordering' ),
					'none' => __( 'No icon', 'bitevio-online-ordering' ),
				),
				__( 'Icon', 'bitevio-online-ordering' )
			)
		);
		self::row(
			__( 'Size', 'bitevio-online-ordering' ),
			self::pills(
				'fb_size',
				array(
					's' => __( 'Small', 'bitevio-online-ordering' ),
					'm' => __( 'Medium', 'bitevio-online-ordering' ),
					'l' => __( 'Large', 'bitevio-online-ordering' ),
				),
				__( 'Size', 'bitevio-online-ordering' )
			)
		);
		self::row(
			__( 'Corner', 'bitevio-online-ordering' ),
			self::pictures(
				'position',
				array(
					'bottom-left'  => array( __( 'Bottom left', 'bitevio-online-ordering' ), 'corner-left' ),
					'bottom-right' => array( __( 'Bottom right', 'bitevio-online-ordering' ), 'corner-right' ),
				),
				__( 'Corner', 'bitevio-online-ordering' )
			)
		);
		self::row(
			__( 'Distance from the corner', 'bitevio-online-ordering' ),
			'<div class="wf-range"><input type="range" id="webfymt_fb_offset" name="' . self::name( 'fb_offset' ) . '" min="0" max="80" value="' . esc_attr( (string) $s['fb_offset'] ) . '"><output for="webfymt_fb_offset">' . esc_html( (string) $s['fb_offset'] ) . ' px</output></div>',
			__( 'Move it up if it covers your theme\'s "back to top" button or a chat bubble.', 'bitevio-online-ordering' ),
			'webfymt_fb_offset'
		);
		$pages = get_pages(
			array(
				'number'      => 100,
				'sort_column' => 'post_title',
			)
		);
		$ids   = array_map( 'absint', explode( ',', $s['fb_page_ids'] ) );
		$list  = '<details class="wf-more"><summary>' . esc_html__( 'Choose pages', 'bitevio-online-ordering' ) . '</summary><fieldset class="wf-stack wf-page-list"><legend class="screen-reader-text">' . esc_html__( 'Pages', 'bitevio-online-ordering' ) . '</legend>';
		foreach ( (array) $pages as $p ) {
			$list .= '<label class="wf-check"><input type="checkbox" name="' . self::name( 'fb_page_ids' ) . '[]" value="' . esc_attr( (string) $p->ID ) . '"' . checked( in_array( (int) $p->ID, $ids, true ), true, false ) . '> ' . esc_html( get_the_title( $p ) ) . '</label>';
		}
		$list .= '</fieldset></details><input type="hidden" name="' . self::name( 'fb_page_ids' ) . '[]" value="0">';
		self::row(
			__( 'Show on', 'bitevio-online-ordering' ),
			self::pills(
				'fb_pages',
				array(
					'all'   => __( 'Every page', 'bitevio-online-ordering' ),
					'front' => __( 'Home page only', 'bitevio-online-ordering' ),
					'ids'   => __( 'Only the pages ticked below', 'bitevio-online-ordering' ),
				),
				__( 'Show on', 'bitevio-online-ordering' )
			) . $list
		);
		self::row(
			__( 'Devices', 'bitevio-online-ordering' ),
			self::pills(
				'fb_devices',
				array(
					'all'     => __( 'Phones and computers', 'bitevio-online-ordering' ),
					'mobile'  => __( 'Phones only', 'bitevio-online-ordering' ),
					'desktop' => __( 'Computers only', 'bitevio-online-ordering' ),
				),
				__( 'Devices', 'bitevio-online-ordering' )
			)
		);
		self::row( __( 'While closed', 'bitevio-online-ordering' ), self::toggle( 'fb_hide_closed', __( 'Hide the button while the restaurant is closed', 'bitevio-online-ordering' ) ), __( 'When it stays visible, customers can still look at the menu (and schedule an order if you allow that).', 'bitevio-online-ordering' ) );
		self::row( __( 'Attention', 'bitevio-online-ordering' ), self::toggle( 'fb_pulse', __( 'Pulse gently three times when the page opens', 'bitevio-online-ordering' ) ), __( 'Never for visitors who asked their device for less motion.', 'bitevio-online-ordering' ) );
		echo '</section></div><div class="wf-sticky">';
		self::preview( 'button' );
		echo '</div></div>';
		self::form_end();
		self::reset_page( 'button' );
	}

	/* ---------- Checkout (RUN PLUGIN W2) ---------- */

	/**
	 * Checkout: what the ordering window starts with (pickup or delivery), the note box, the
	 * language and the width of the window.
	 */
	private static function page_checkout() {
		self::top( __( 'Checkout', 'bitevio-online-ordering' ), __( 'What the ordering window opens with when a customer clicks to order.', 'bitevio-online-ordering' ), 'checkout' );
		self::form_start( 'checkout' );
		echo '<section class="wf-card"><h3>' . esc_html__( 'Ordering window', 'bitevio-online-ordering' ) . '</h3>';
		self::row(
			__( 'Starts with', 'bitevio-online-ordering' ),
			self::pills(
				'start_mode',
				array(
					''         => __( 'As bitevio decides (pickup first)', 'bitevio-online-ordering' ),
					'pickup'   => __( 'Pickup', 'bitevio-online-ordering' ),
					'delivery' => __( 'Delivery', 'bitevio-online-ordering' ),
				),
				__( 'Starts with', 'bitevio-online-ordering' )
			),
			__( 'Customers can always switch. Delivery is used only when it is switched on in bitevio.', 'bitevio-online-ordering' )
		);
		self::row( __( 'Note for the kitchen', 'bitevio-online-ordering' ), self::toggle( 'guest_note', __( 'Show the note box at the checkout', 'bitevio-online-ordering' ) ), __( 'Switch off if you do not want free notes. Notes on single dishes still reach the kitchen.', 'bitevio-online-ordering' ) );
		self::row( __( 'Prices', 'bitevio-online-ordering' ), '<p class="wf-muted">' . esc_html__( 'Always shown with tax included, as the law asks for prices to customers in the EU.', 'bitevio-online-ordering' ) . '</p>' );
		echo '</section>';
		echo '<section class="wf-card"><h3>' . esc_html__( 'Language and size', 'bitevio-online-ordering' ) . '</h3><p class="wf-help">' . esc_html__( 'The ordering window opens on top of your page when a customer clicks to order. Cart, checkout and payment happen in it, run by bitevio; nothing is stored in WordPress.', 'bitevio-online-ordering' ) . '</p>';
		self::row(
			__( 'Language', 'bitevio-online-ordering' ),
			self::select( 'lang', self::language_choices() ),
			__( 'For the menu, the buttons and the ordering window. Only languages your restaurant offers in bitevio are used; otherwise its main language.', 'bitevio-online-ordering' ),
			'webfymt_lang'
		);
		self::row(
			__( 'Window width on computers', 'bitevio-online-ordering' ),
			self::pills(
				'popup_width',
				array(
					'narrow' => __( 'Narrow', 'bitevio-online-ordering' ),
					'normal' => __( 'Normal', 'bitevio-online-ordering' ),
					'wide'   => __( 'Wide', 'bitevio-online-ordering' ),
				),
				__( 'Window width on computers', 'bitevio-online-ordering' )
			),
			__( 'Phones always use the full screen.', 'bitevio-online-ordering' )
		);
		self::row( __( 'Dishes', 'bitevio-online-ordering' ), self::toggle( 'dish_clicks', __( 'Clicking a dish opens ordering at that dish', 'bitevio-online-ordering' ) ), __( 'Switch off to show the menu as information only; order buttons still work.', 'bitevio-online-ordering' ) );
		echo '</section>';
		self::form_end();
		self::reset_page( 'checkout' );
	}

	/**
	 * "Reset to recommended" for one settings page (its own form, under the Save button).
	 *
	 * @param string $page Page key (look, menu, button, checkout, bar, google).
	 */
	private static function reset_page( $page ) {
		echo '<div class="wf-reset">';
		self::action_form(
			'webfymt_reset_page',
			__( 'Reset this page to recommended', 'bitevio-online-ordering' ),
			'wf-btn is-line is-small',
			array( 'webfymt_view' => $page ),
			'',
			__( 'Put the options on this page back to the recommended ones?', 'bitevio-online-ordering' ),
			'sync'
		);
		echo '</div>';
	}

	/* ---------- Announcement bar ---------- */

	/**
	 * Short names of the announcement bar modes.
	 *
	 * @return array
	 */
	private static function bar_modes() {
		return array(
			'off'     => __( 'Off', 'bitevio-online-ordering' ),
			'closed'  => __( 'Only while closed', 'bitevio-online-ordering' ),
			'holiday' => __( 'Holidays and closed days', 'bitevio-online-ordering' ),
			'custom'  => __( 'My own text', 'bitevio-online-ordering' ),
		);
	}

	/**
	 * Announcement bar: off, only while closed, holidays, or own text.
	 */
	private static function page_bar() {
		$s = WebFymt_Settings::get();
		self::top( __( 'Announcement bar', 'bitevio-online-ordering' ), __( 'A thin bar at the very top of every page, in your colour.', 'bitevio-online-ordering' ), 'bar' );
		self::form_start( 'bar', 'wf-card' );
		$modes = array(
			'off'     => array( __( 'Off', 'bitevio-online-ordering' ), __( 'No bar.', 'bitevio-online-ordering' ) ),
			'closed'  => array( __( 'Only while closed', 'bitevio-online-ordering' ), __( 'Says when you open again.', 'bitevio-online-ordering' ) ),
			'holiday' => array( __( 'Holidays', 'bitevio-online-ordering' ), __( 'Your next closed days from bitevio (two weeks ahead), with your note.', 'bitevio-online-ordering' ) ),
			'custom'  => array( __( 'My own text', 'bitevio-online-ordering' ), __( 'Always: your text with an "Order online" link.', 'bitevio-online-ordering' ) ),
		);
		$html  = '<fieldset class="wf-cards-choice"><legend class="screen-reader-text">' . esc_html__( 'Announcement bar', 'bitevio-online-ordering' ) . '</legend>';
		foreach ( $modes as $v => $m ) {
			$html .= '<label><input type="radio" name="' . self::name( 'bar_mode' ) . '" value="' . esc_attr( $v ) . '"' . checked( $v, $s['bar_mode'], false ) . '><span><b>' . esc_html( $m[0] ) . '</b><small>' . esc_html( $m[1] ) . '</small></span></label>';
		}
		$html .= '</fieldset>';
		self::row( __( 'Announcement bar', 'bitevio-online-ordering' ), $html, __( 'Closed days are entered in your bitevio dashboard under Opening hours.', 'bitevio-online-ordering' ) );
		self::row(
			__( 'Your text', 'bitevio-online-ordering' ),
			'<input type="text" class="wf-text" id="webfymt_bar_text" name="' . self::name( 'bar_text' ) . '" maxlength="200" value="' . esc_attr( $s['bar_text'] ) . '" placeholder="' . esc_attr__( 'Free delivery over 25 € this week!', 'bitevio-online-ordering' ) . '">',
			__( 'Up to 200 characters, plain text.', 'bitevio-online-ordering' ),
			'webfymt_bar_text'
		);
		self::form_end();
		self::reset_page( 'bar' );
		echo '<p class="wf-note">' . esc_html__( 'The bar needs a theme that supports the standard "wp_body_open" spot (all default WordPress themes do). If it does not appear, use the Order button block at the top of your pages instead.', 'bitevio-online-ordering' ) . '</p>';
		$bar = WebFymt_Render::bar();
		echo '<section class="wf-card"><h3>' . esc_html__( 'Preview', 'bitevio-online-ordering' ) . '</h3>' . ( '' !== $bar ? '<div class="wf-bar-preview" inert>' . $bar . '</div>' : '<p class="wf-help">' . esc_html__( 'Nothing to show right now (the bar is off, or there is nothing to say at the moment).', 'bitevio-online-ordering' ) . '</p>' ) . '</section>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the renderer escapes.
	}

	/* ---------- Pages and Google ---------- */

	/**
	 * Pages and Google: the Menu and Order pages, popular dishes on the home page, and search
	 * engine data.
	 */
	private static function page_google() {
		self::top( __( 'Pages and Google', 'bitevio-online-ordering' ), __( 'Ready-made pages in one click, and data that helps Google show your menu.', 'bitevio-online-ordering' ), 'google' );
		echo '<div class="wf-cards3">';
		$kinds = array(
			'menu'  => array( 'menu', 'is-red-full', __( 'Menu page', 'bitevio-online-ordering' ), __( 'Your full menu with photos, a banner and your opening hours. Clicking a dish opens ordering.', 'bitevio-online-ordering' ) ),
			'order' => array( 'cart', 'is-orange', __( 'Order page', 'bitevio-online-ordering' ), __( 'A short page with your banner, a big "Order online" button and your opening hours. Good for links on social media and flyers.', 'bitevio-online-ordering' ) ),
		);
		foreach ( $kinds as $kind => $k ) {
			list( $title ) = WebFymt_Admin::page_template( $kind );
			$page          = WebFymt_Admin::created_page( $kind );
			echo '<section class="wf-card"><span class="wf-ic ' . esc_attr( $k[1] ) . '" aria-hidden="true">' . self::icon( $k[0] ) . '</span><h3>' . esc_html( $k[2] ) . '</h3><p class="wf-help">' . esc_html( $k[3] ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- icon() is a fixed string.
			if ( $page ) {
				echo '<p><b>' . esc_html( get_the_title( $page ) ) . '</b> · ' . esc_html( 'publish' === $page->post_status ? __( 'Published', 'bitevio-online-ordering' ) : __( 'Not published', 'bitevio-online-ordering' ) ) . '</p><div class="wf-actions">';
				echo '<a class="wf-btn is-red is-small" href="' . esc_url( get_permalink( $page ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'View page', 'bitevio-online-ordering' ) . '</a> ';
				echo '<a class="wf-btn is-line is-small" href="' . esc_url( (string) get_edit_post_link( $page->ID ) ) . '">' . esc_html__( 'Edit page', 'bitevio-online-ordering' ) . '</a></div>';
			} else {
				/* translators: %s: page title */
				self::action_form( 'webfymt_create_page', sprintf( __( 'Create the "%s" page', 'bitevio-online-ordering' ), $title ), 'wf-btn is-red is-small', array( 'webfymt_kind' => $kind ) );
			}
			echo '</section>';
		}
		$home = WebFymt_Admin::created_page( 'home' );
		echo '<section class="wf-card"><span class="wf-ic is-yellow-full" aria-hidden="true">' . self::icon( 'home' ) . '</span><h3>' . esc_html__( 'Home page', 'bitevio-online-ordering' ) . '</h3><p class="wf-help">' . esc_html__( 'Your most popular dishes as photo cards at the end of your home page.', 'bitevio-online-ordering' ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- icon() is a fixed string.
		if ( $home ) {
			echo '<p><b>' . esc_html( get_the_title( $home ) ) . '</b> · ' . esc_html__( 'Shows popular dishes', 'bitevio-online-ordering' ) . '</p><div class="wf-actions"><a class="wf-btn is-line is-small" href="' . esc_url( (string) get_edit_post_link( $home->ID ) ) . '">' . esc_html__( 'Edit page', 'bitevio-online-ordering' ) . '</a></div>';
		} else {
			self::action_form( 'webfymt_home_dishes', __( 'Show popular dishes on the home page', 'bitevio-online-ordering' ), 'wf-btn is-red is-small' );
		}
		echo '</section></div>';

		self::form_start( 'google', 'wf-card' );
		echo '<h3>' . esc_html__( 'Google and other search engines', 'bitevio-online-ordering' ) . '</h3>';
		self::row(
			__( 'Search engine data', 'bitevio-online-ordering' ),
			self::toggle( 'schema', __( 'Add schema.org data (restaurant, menu, prices, opening hours) to pages with the full menu', 'bitevio-online-ordering' ) ),
			__( 'Helps Google show your menu and opening hours in search results. Switch off if another SEO plugin already adds restaurant data, so it is not there twice.', 'bitevio-online-ordering' )
		);
		echo '<ul class="wf-list">'
			. '<li>' . esc_html__( 'Your menu is real text on your page (not a picture or a frame), so search engines can read every dish.', 'bitevio-online-ordering' ) . '</li>'
			. '<li>' . esc_html__( 'Photos are copied to this site and load lazily, which keeps pages fast.', 'bitevio-online-ordering' ) . '</li>'
			. '<li>' . esc_html__( 'The data is added once per page, only where the full menu is shown.', 'bitevio-online-ordering' ) . '</li></ul>';
		// 2.3.0: the address of the ordering page on this site, to paste into bitevio so search engines send guests here.
		$order = WebFymt_Admin::created_page( 'order' );
		if ( $order ) {
			echo '<p><b>' . esc_html__( 'Your ordering page on this site', 'bitevio-online-ordering' ) . '</b><br><code>' . esc_html( (string) get_permalink( $order ) ) . '</code></p>';
			echo '<p class="wf-help">' . esc_html__( 'Paste this address in bitevio under "Add to your website" > "How Google shows you". Search engines then show this page instead of the bitevio page, so guests come to your website.', 'bitevio-online-ordering' ) . '</p>';
		}
		echo '<p class="wf-help">' . esc_html__( 'Your description, kind of food and "keep out of search engines" are set in bitevio and used here too.', 'bitevio-online-ordering' ) . '</p>';
		self::form_end();
		self::reset_page( 'google' );
	}

	/* ---------- Tools ---------- */

	/**
	 * Tools: refresh, photos, export/import, diagnostics, disconnect, reset.
	 */
	private static function page_tools() {
		$hidden = array( 'webfymt_view' => 'tools' );
		self::top( __( 'Advanced', 'bitevio-online-ordering' ), __( 'Menu updates, photos, settings files, shortcodes, diagnostics and the connection.', 'bitevio-online-ordering' ), 'tools' );
		echo '<div class="wf-cards2">';
		echo '<section class="wf-card"><h3>' . esc_html__( 'Menu and photos', 'bitevio-online-ordering' ) . '</h3>';
		echo '<p class="wf-help">' . esc_html__( 'Your menu refreshes by itself every few minutes. Use these when you just changed something in bitevio or photos look wrong.', 'bitevio-online-ordering' ) . '</p><div class="wf-actions">';
		self::action_form( 'webfymt_clear_photos', __( 'Clear saved photos', 'bitevio-online-ordering' ), 'wf-btn is-line is-small', $hidden, '', __( 'Delete the saved copies of your menu photos and download them again?', 'bitevio-online-ordering' ) );
		echo '</div></section>';

		echo '<section class="wf-card"><h3>' . esc_html__( 'Export and import settings', 'bitevio-online-ordering' ) . '</h3>';
		echo '<p class="wf-help">' . esc_html__( 'Move your look and options to another site, or keep a copy. The connection and this site\'s pages are not included.', 'bitevio-online-ordering' ) . '</p><div class="wf-actions">';
		self::action_form( 'webfymt_export', __( 'Export settings', 'bitevio-online-ordering' ), 'wf-btn is-line is-small' );
		$file = '<label for="webfymt_file" class="screen-reader-text">' . esc_html__( 'Settings file', 'bitevio-online-ordering' ) . '</label><input type="file" id="webfymt_file" name="webfymt_file" accept=".json,application/json" required>';
		self::action_form( 'webfymt_import', __( 'Import settings', 'bitevio-online-ordering' ), 'wf-btn is-line is-small', array(), $file );
		echo '</div></section></div>';

		echo '<section class="wf-card"><h3>' . esc_html__( 'Shortcodes', 'bitevio-online-ordering' ) . '</h3><p class="wf-help">' . esc_html__( 'Paste one into any page, post or widget. Every one also takes color, radius, font and photo_size (the Style choices). The old [webfymt_…] names keep working.', 'bitevio-online-ordering' ) . '</p><table class="wf-table"><tbody>';
		foreach ( self::shortcodes() as $c ) {
			echo '<tr><th scope="row">' . esc_html( $c[0] ) . '</th><td><code>' . esc_html( $c[1] ) . '</code></td></tr>';
		}
		echo '</tbody></table></section>';

		echo '<section class="wf-card"><h3>' . esc_html__( 'Diagnostics', 'bitevio-online-ordering' ) . '</h3>';
		$rows = self::diagnostics();
		echo '<table class="wf-table"><tbody>';
		foreach ( $rows as $label => $value ) {
			echo '<tr><th scope="row">' . esc_html( $label ) . '</th><td>' . esc_html( $value ) . '</td></tr>';
		}
		echo '</tbody></table><div class="wf-actions">';
		self::action_form( 'webfymt_test', __( 'Test the connection now', 'bitevio-online-ordering' ), 'wf-btn is-line is-small', $hidden );
		echo '</div>';
		$copy = '';
		foreach ( $rows as $label => $value ) {
			$copy .= $label . ': ' . $value . "\n";
		}
		echo '<p><label class="wf-label" for="webfymt_diag">' . esc_html__( 'When you ask bitevio support for help, copy this (it contains no passwords):', 'bitevio-online-ordering' ) . '</label></p>';
		echo '<textarea id="webfymt_diag" class="wf-textarea code" rows="8" readonly>' . esc_textarea( $copy ) . '</textarea></section>';

		echo '<div class="wf-cards2">';
		if ( WebFymt_Settings::connected() ) {
			echo '<section class="wf-card"><h3>' . esc_html__( 'Connection', 'bitevio-online-ordering' ) . '</h3><p class="wf-help">' . esc_html__( 'Disconnect this site from your restaurant. bitevio blocks will show nothing until you connect again.', 'bitevio-online-ordering' ) . '</p>';
			self::action_form( 'webfymt_disconnect', __( 'Disconnect', 'bitevio-online-ordering' ), 'wf-btn is-danger is-small', array(), '', __( 'Disconnect this site from your restaurant? bitevio blocks will show nothing until you connect again.', 'bitevio-online-ordering' ) );
			echo '</section>';
		}
		echo '<section class="wf-card"><h3>' . esc_html__( 'Reset', 'bitevio-online-ordering' ) . '</h3>';
		echo '<p class="wf-help">' . esc_html__( 'Puts every option on these pages back to how it was after installing. Your connection and the pages created by the plugin stay. Each settings page also has its own "Reset this page to recommended".', 'bitevio-online-ordering' ) . '</p>';
		self::action_form( 'webfymt_reset', __( 'Reset all options', 'bitevio-online-ordering' ), 'wf-btn is-danger is-small', $hidden, '', __( 'Reset every bitevio option to its original value?', 'bitevio-online-ordering' ) );
		echo '</section></div>';
	}

	/**
	 * Every block with its shortcode (Help and Advanced).
	 *
	 * @return array array( array( name, shortcode ) )
	 */
	private static function shortcodes() {
		return array(
			array( __( 'Menu (all categories, or the ones you pick)', 'bitevio-online-ordering' ), '[bitevio_menu]' ),
			array( __( 'Menu in tabs', 'bitevio-online-ordering' ), '[bitevio_category_tabs]' ),
			array( __( 'Selected dishes or one category', 'bitevio-online-ordering' ), '[bitevio_dishes category="Pizza"]' ),
			array( __( 'Most popular dishes', 'bitevio-online-ordering' ), '[bitevio_dishes popular="yes"]' ),
			array( __( 'One dish', 'bitevio-online-ordering' ), '[bitevio_dish dish="Margherita"]' ),
			array( __( 'Order button', 'bitevio-online-ordering' ), '[bitevio_order_button text="Order now"]' ),
			array( __( 'Offer banner', 'bitevio-online-ordering' ), '[bitevio_offer]' ),
			array( __( 'Opening hours', 'bitevio-online-ordering' ), '[bitevio_hours]' ),
			array( __( 'Open or closed badge', 'bitevio-online-ordering' ), '[bitevio_hours badge="yes"]' ),
			array( __( 'Stamp card', 'bitevio-online-ordering' ), '[bitevio_stamp_card]' ),
			array( __( 'Restaurant banner', 'bitevio-online-ordering' ), '[bitevio_banner]' ),
			array( __( 'Guest links', 'bitevio-online-ordering' ), '[bitevio_links]' ),
		);
	}

	/**
	 * Facts for Advanced > Diagnostics (label => plain text). No passwords or keys.
	 *
	 * @return array
	 */
	private static function diagnostics() {
		global $wp_version;
		$s      = WebFymt_Settings::get();
		$yes    = __( 'Yes', 'bitevio-online-ordering' );
		$no     = __( 'No', 'bitevio-online-ordering' );
		$last   = WebFymt_Api::last_fetched();
		$folder = WebFymt_Api::photo_folder();
		return array(
			__( 'Plugin version', 'bitevio-online-ordering' )        => WEBFYMT_VERSION,
			__( 'Ordering script', 'bitevio-online-ordering' )       => 'embed v1 (' . WEBFYMT_VERSION . ')',
			__( 'WordPress version', 'bitevio-online-ordering' )     => $wp_version,
			__( 'PHP version', 'bitevio-online-ordering' )           => PHP_VERSION,
			__( 'Site language', 'bitevio-online-ordering' )         => determine_locale() . ' → ' . WebFymt_Settings::language(),
			__( 'Connected to', 'bitevio-online-ordering' )          => WebFymt_Settings::connected() ? $s['origin'] . '/order/' . $s['slug'] : $no,
			__( 'Connected with a code (numbers on Home)', 'bitevio-online-ordering' ) => '' !== $s['site_key'] ? $yes : $no,
			__( 'Menu last updated', 'bitevio-online-ordering' )     => $last ? wp_date( 'Y-m-d H:i', strtotime( $last ) ) : $no,
			__( 'Saved photos', 'bitevio-online-ordering' )          => (string) count( WebFymt_Api::photo_files() ),
			__( 'Photo folder can be written', 'bitevio-online-ordering' ) => $folder ? ( $folder[1] ? $yes : $no ) : $no,
			__( 'Floating button', 'bitevio-online-ordering' )       => $s['floating'] ? $yes : $no,
			__( 'Theme supports the announcement bar', 'bitevio-online-ordering' ) => self::theme_has_body_open() ? $yes : __( 'Not sure', 'bitevio-online-ordering' ),
		);
	}

	/**
	 * Block themes and themes that print wp_body_open() support the announcement bar.
	 *
	 * @return bool
	 */
	private static function theme_has_body_open() {
		if ( function_exists( 'wp_is_block_theme' ) && wp_is_block_theme() ) {
			return true;
		}
		$header = locate_template( 'header.php' );
		if ( ! $header ) {
			return false;
		}
		global $wp_filesystem;
		if ( ! function_exists( 'WP_Filesystem' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		if ( ! WP_Filesystem() || ! $wp_filesystem ) {
			return false;
		}
		return false !== strpos( (string) $wp_filesystem->get_contents( $header ), 'wp_body_open' );
	}

	/* ---------- Help ---------- */

	/**
	 * Help: setup checklist, blocks and shortcodes, questions and answers.
	 */
	private static function page_help() {
		$s     = WebFymt_Settings::get();
		$menu  = self::menu();
		self::top( __( 'Help', 'bitevio-online-ordering' ), __( 'The steps to get started, the blocks and shortcodes, and answers to common questions.', 'bitevio-online-ordering' ), 'help' );
		$steps = array(
			array( WebFymt_Settings::connected(), __( 'Connect your restaurant', 'bitevio-online-ordering' ), __( 'Paste your ordering link or type a connection code.', 'bitevio-online-ordering' ), 'setup' ),
			array( '' !== $s['color'] || 'classic' !== $s['preset'] || 'border' !== $s['card_style'], __( 'Choose the look', 'bitevio-online-ordering' ), __( 'Colour, style and buttons under Look and colours (optional: the defaults look good too).', 'bitevio-online-ordering' ), 'look' ),
			array( null !== WebFymt_Admin::created_page( 'menu' ), __( 'Create your menu page', 'bitevio-online-ordering' ), __( 'One click under Pages and Google, then add the page to your site\'s menu (Appearance > Menus or the site editor).', 'bitevio-online-ordering' ), 'google' ),
			array( (bool) $s['floating'], __( 'Switch on the order button', 'bitevio-online-ordering' ), __( 'So customers can order from every page.', 'bitevio-online-ordering' ), 'button' ),
		);
		$done  = 0;
		foreach ( $steps as $st ) {
			$done += $st[0] ? 1 : 0;
		}
		echo '<section class="wf-card"><div class="wf-card-head"><h3>' . esc_html__( 'Setup steps', 'bitevio-online-ordering' ) . '</h3>';
		/* translators: 1: steps done, 2: all steps */
		echo '<span class="wf-muted">' . esc_html( sprintf( __( '%1$d of %2$d steps done.', 'bitevio-online-ordering' ), $done, count( $steps ) ) ) . '</span></div>';
		echo '<progress class="wf-progress" max="' . esc_attr( (string) count( $steps ) ) . '" value="' . esc_attr( (string) $done ) . '">' . esc_html( $done . '/' . count( $steps ) ) . '</progress><ol class="wf-check-steps">';
		$next = true;
		foreach ( $steps as $st ) {
			$is_next = ! $st[0] && $next;
			$next    = $next && $st[0];
			echo '<li class="' . ( $st[0] ? 'is-done' : ( $is_next ? 'is-next' : '' ) ) . '"><span class="wf-step-mark" aria-hidden="true">' . ( $st[0] ? self::icon( 'check' ) : '' ) . '</span><div><b>' . esc_html( $st[1] ) . '</b>' // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- icon() is a fixed string.
				. ( $st[0] ? ' <span class="screen-reader-text">' . esc_html__( '(done)', 'bitevio-online-ordering' ) . '</span>' : '' )
				. '<p>' . esc_html( $st[2] ) . '</p></div><a class="wf-btn is-small ' . ( $is_next ? 'is-red' : 'is-line' ) . '" href="' . esc_url( WebFymt_Admin::url( $st[3] ) ) . '">' . esc_html( $st[0] ? __( 'Change', 'bitevio-online-ordering' ) : __( 'Do this now', 'bitevio-online-ordering' ) ) . '</a></li>';
		}
		echo '<li class="' . ( $done === count( $steps ) ? 'is-next' : '' ) . '"><span class="wf-step-mark" aria-hidden="true"></span><div><b>' . esc_html__( 'Try it like a customer', 'bitevio-online-ordering' ) . '</b><p>'
			. esc_html__( 'Open your site on your phone, click a dish and go to the checkout. To test without a real order, stop before "Place order", or place one and reject it in your bitevio dashboard.', 'bitevio-online-ordering' ) . '</p></div>';
		if ( $menu ) {
			echo '<a class="wf-btn is-line is-small" href="' . esc_url( home_url( '/' ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Open my site', 'bitevio-online-ordering' ) . '</a>';
		}
		echo '</li></ol></section>';

		echo '<section class="wf-card"><h3>' . esc_html__( 'Blocks and shortcodes', 'bitevio-online-ordering' ) . '</h3>';
		echo '<p class="wf-help">' . esc_html__( 'In the page editor, click + and search for "bitevio". Or paste a shortcode into any page, post or widget:', 'bitevio-online-ordering' ) . '</p>';
		echo '<table class="wf-table"><thead><tr><th scope="col">' . esc_html__( 'Block', 'bitevio-online-ordering' ) . '</th><th scope="col">' . esc_html__( 'Shortcode', 'bitevio-online-ordering' ) . '</th></tr></thead><tbody>';
		foreach ( self::shortcodes() as $c ) {
			echo '<tr><td>' . esc_html( $c[0] ) . '</td><td><code>' . esc_html( $c[1] ) . '</code></td></tr>';
		}
		echo '</tbody></table></section>';

		$faq = array(
			array( __( 'Where do the orders arrive?', 'bitevio-online-ordering' ), __( 'In your bitevio dashboard and on your kitchen screen, exactly like orders from your ordering page. WordPress never sees or stores orders or customer details.', 'bitevio-online-ordering' ) ),
			array( __( 'I changed a dish in bitevio. When does my site show it?', 'bitevio-online-ordering' ), __( 'Within five minutes. "Update menu now" shows it at once.', 'bitevio-online-ordering' ) ),
			array( __( 'Does the plugin set cookies or track visitors?', 'bitevio-online-ordering' ), __( 'No. Pages load nothing from bitevio; only when a customer clicks to order does the ordering window open from bitevio.', 'bitevio-online-ordering' ) ),
			array( __( 'Why do I not see orders and money on Home?', 'bitevio-online-ordering' ), __( 'They are shown only when this site was connected with a connection code (made in bitevio under "Add to your website"). Connect again with a code under Advanced > Disconnect, then the setup.', 'bitevio-online-ordering' ) ),
			array( __( 'The order button covers something on my site.', 'bitevio-online-ordering' ), __( 'Order button page: choose the other corner or a larger distance from the corner.', 'bitevio-online-ordering' ) ),
			array( __( 'Something does not work.', 'bitevio-online-ordering' ), __( 'Advanced > Diagnostics > Test the connection now. If it still fails, send the diagnostics text to bitevio support.', 'bitevio-online-ordering' ) ),
		);
		echo '<section class="wf-card"><h3>' . esc_html__( 'Questions and answers', 'bitevio-online-ordering' ) . '</h3>';
		foreach ( $faq as $q ) {
			echo '<details class="wf-faq"><summary>' . esc_html( $q[0] ) . '</summary><p>' . esc_html( $q[1] ) . '</p></details>';
		}
		echo '</section>';
	}
}
