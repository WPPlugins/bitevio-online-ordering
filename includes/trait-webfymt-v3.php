<?php
/**
 * RUN MENU (plugin 2.6): the new menu page. The hero (green or tomato-red panel with the food
 * pattern, headline, buttons, facts and a turning plate), "Explore our menu" with a search field,
 * category cards that switch the dishes in place (tabs), food cards with a round plate over the
 * top, the "Your order" button in the category bar (a bar at the bottom on phones), and the info
 * cards (opening hours, pickup or delivery, questions). Used by WebFymt_Render for the banner,
 * menu, category tabs and opening hours blocks.
 *
 * Every category is in the HTML (search engines read them all); the tabs only hide them. Without
 * JavaScript every category is shown, one after another.
 *
 * @package WebFymt_Online_Ordering
 */

defined( 'ABSPATH' ) || exit;

/**
 * The new look ("Version 3"). A trait so it can use the helpers of WebFymt_Render.
 */
trait WebFymt_V3 {

	/**
	 * Was the "Your order" button drawn on this page (then the floating button is not needed)?
	 *
	 * @var bool
	 */
	public static $basket_drawn = false;

	/**
	 * Was the hero drawn on this page (it shows whether the restaurant is open)?
	 *
	 * @var bool
	 */
	private static $hero_drawn = false;

	/**
	 * Counts menus on the page (each gets its own ids).
	 *
	 * @var int
	 */
	private static $v3_seen = 0;

	/**
	 * Small line icons of the new look (fixed strings).
	 *
	 * @param string $name Icon name.
	 * @param int    $size Size in px.
	 * @return string Safe HTML.
	 */
	private static function v3_icon( $name, $size = 18 ) {
		$paths = array(
			'search'  => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
			'next'    => '<path d="m9 6 6 6-6 6"/>',
			'bag'     => '<path d="M5 8h14l-1.2 12H6.2Z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/>',
			'info'    => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/>',
			'plus'    => '<path d="M12 5v14M5 12h14"/>',
			'flame'   => '<path d="M12 21c-4 0-6.5-2.7-6.5-6.3 0-3.3 2.6-5.2 3.7-8.7 2 1.6 2.3 3.5 2.3 3.5S13.4 7.6 13 3c3.6 2.2 5.5 6.4 5.5 10.4C18.5 18.3 16 21 12 21Z"/>',
			'clock'   => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
			'phone'   => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/>',
			'truck'   => '<path d="M3 6h11v10H3zM14 10h4l3 3v3h-7"/><circle cx="7" cy="17.5" r="1.8"/><circle cx="17" cy="17.5" r="1.8"/>',
			'x'       => '<path d="M6 6l12 12M18 6 6 18"/>',
			// Food drawings (also the pattern in img/doodle-*.svg).
			'pizza'   => '<path d="M3 6.5C8.5 3.6 15.5 3.6 21 6.5L12 21.5Z"/><path d="M4.6 9.3c4.6-2.3 10.2-2.3 14.8 0"/><circle cx="10" cy="12.4" r="1.1"/><circle cx="13.6" cy="14.2" r="1.1"/>',
			'burger'  => '<path d="M3.5 10.5a8.5 6.5 0 0 1 17 0Z"/><path d="M3 13.6c1.5-1.3 3-1.3 4.5 0s3 1.3 4.5 0 3-1.3 4.5 0 3 1.3 4.5 0"/><path d="M4 16.6h16v1.2a2.6 2.6 0 0 1-2.6 2.6H6.6A2.6 2.6 0 0 1 4 17.8Z"/>',
			'cup'     => '<path d="M6 8h12l-1.3 12.5H7.3Z"/><path d="M5 8h14"/><path d="M12.5 8l1.5-5.5 3 .8"/>',
			'bowl'    => '<path d="M3 12h18a9 8 0 0 1-18 0Z"/><path d="M8 20.5h8"/><path d="M9 8.5c-1-1.2 1-2.3 0-3.5M13 8.5c-1-1.2 1-2.3 0-3.5M17 8.5c-1-1.2 1-2.3 0-3.5"/>',
			'leaf'    => '<path d="M5 19C4 11 9 5 20 4c1 11-5 16-13 15Z"/><path d="M5 19 14.5 9.5"/>',
			'chilli'  => '<path d="M15.5 7.5c3.5 1.5 3.5 6-.5 9.5s-8.5 4-11.5 3c4-.5 6.5-2.5 7.5-6s1.5-5.5 4.5-6.5Z"/><path d="M15.5 7.5c0-2 1.2-3.6 3.5-4"/>',
			'lemon'   => '<ellipse cx="12" cy="12" rx="8" ry="6" transform="rotate(-30 12 12)"/><path d="M8 15l8-6"/>',
			'dessert' => '<path d="M4 13h16l-1.5 7.5h-13Z"/><path d="M6 13a6 6 0 0 1 12 0"/><path d="M12 7V4"/>',
		);
		// "next" points the reading way: on right-to-left sites (Arabic) the stylesheet mirrors it.
		return '<svg class="wf3-ic' . ( 'next' === $name ? ' wf3-ic-next' : '' ) . '" viewBox="0 0 24 24" width="' . (int) $size . '" height="' . (int) $size . '" aria-hidden="true" focusable="false">' . ( $paths[ $name ] ?? $paths['bowl'] ) . '</svg>';
	}

	/**
	 * Which drawing a dish or category without a photo gets, from its name (EN, DE, EL), else the
	 * category's name. Never a letter, never an empty circle.
	 *
	 * @param string $name     Dish or category name.
	 * @param string $category Category name.
	 * @return string Icon name.
	 */
	private static function drawing_for( $name, $category = '' ) {
		$words = array(
			'cup'     => '/coffee|kaffee|καφ[έε]|espresso|cappuccino|latte|\btea\b|\btee\b|τσάι|drink|getr[äa]nk|beverage|ποτ[άα]|αναψυκτ|water|wasser|νερ[όο]|lemonade|limonade|cola|juice|saft|χυμ|\bbeer\b|\bbier\b|μπ[ύυ]ρα|\bwine\b|\bwein\b|κρασ|soda|smoothie|shake/iu',
			'dessert' => '/dessert|nachtisch|nachspeise|γλυκ|cake|kuchen|torte|tiramis|ice ?cream|\beis\b|παγωτ|brownie|cheesecake|baklava|μπακλαβ|waffle|waffel|cr[eê]pe|κρέπα/iu',
			'pizza'   => '/pizza|π[ίι]τσα|margherita|diavola|calzone/iu',
			'burger'  => '/burger|μπέργκερ|sandwich|wrap|panini|toast/iu',
			'leaf'    => '/salad|salat|σαλ[άα]τ|vegan|veggie|green/iu',
			'chilli'  => '/spicy|scharf|chilli|chili|καυτερ/iu',
			'bowl'    => '/soup|suppe|σο[ύυ]π|ramen|pho\b|pasta|noodle|nudel|bowl|curry|rice|reis/iu',
		);
		foreach ( array( (string) $name, (string) $category ) as $text ) {
			foreach ( $words as $icon => $re ) {
				if ( '' !== $text && preg_match( $re, $text ) ) {
					return $icon;
				}
			}
		}
		return 'bowl';
	}

	/**
	 * The colour chosen in bitevio (Add to your website > Design): green (default) or tomato red.
	 *
	 * @param array $menu Menu.
	 * @return string "green" or "tomato".
	 */
	private static function look_color( $menu ) {
		return isset( $menu['restaurant']['look']['color'] ) && 'tomato' === $menu['restaurant']['look']['color'] ? 'tomato' : 'green';
	}

	/**
	 * Opens a part of the new look: the outer element with the colour variables.
	 *
	 * @param array  $menu  Menu.
	 * @param string $extra Extra classes.
	 * @param bool   $full  Full width.
	 * @param string $attrs Extra attributes (safe HTML).
	 * @return string HTML.
	 */
	private static function v3_open( $menu, $extra, $full, $attrs = '' ) {
		$tomato = 'tomato' === self::look_color( $menu );
		$vars   = $tomato
			? '--wf3-h1:#ff6a45;--wf3-h2:#e03122;--wf3-h3:#b51b10;--wf3-acc:#e03122;--wf3-accl:#ff6a45;--wf3-soft:#ffd9d2;--wf3-tint:#fde8e5;'
			: '--wf3-h1:#2f9a63;--wf3-h2:#1f7a4d;--wf3-h3:#14532f;--wf3-acc:#1f7a4d;--wf3-accl:#2f9a63;--wf3-soft:#cfe9da;--wf3-tint:#e7f2e6;';
		$class  = 'webfymt webfymt-v3 ' . $extra . ( $tomato ? ' wf3-tomato' : ' wf3-green' ) . ( $full ? ' webfymt-full' : '' ) . ( 'webfymt' === self::setting( 'font' ) ? ' webfymt-font' : '' );
		return '<div class="' . esc_attr( $class ) . '" style="' . self::style( $menu ) . esc_attr( $vars ) . '"' . $attrs . '>';
	}

	/**
	 * Full width: the block's own "Full width" switch; when not set, on for the plugin's own menu page.
	 *
	 * @param array $a Options.
	 * @return bool
	 */
	public static function full_width( $a ) {
		$v = $a['full'] ?? ( $a['fullWidth'] ?? null );
		if ( is_bool( $v ) ) {
			return $v;
		}
		if ( null !== $v && '' !== $v ) {
			return in_array( strtolower( (string) $v ), array( '1', 'yes', 'true', 'on' ), true );
		}
		$page = class_exists( 'WebFymt_Admin' ) ? WebFymt_Admin::created_page( 'menu' ) : null;
		return $page && is_singular() && (int) get_queried_object_id() === (int) $page->ID;
	}

	/**
	 * "0,00 €" / "£0.00": zero in the restaurant's money format, made from one of its prices.
	 *
	 * @param array $menu     Menu.
	 * @param bool  $decimals With the cents ("£0.00") or without ("£0").
	 * @return string Plain text, or '' without any price.
	 */
	private static function zero_money( $menu, $decimals = true ) {
		foreach ( self::all_dishes( $menu ) as $d ) {
			$p = (string) ( $d['price']['formatted'] ?? '' );
			if ( '' !== $p && preg_match( '/\d/', $p ) ) {
				// "12,50 €" -> "0,00 €", "£12.50" -> "£0.00", "¥1,200" -> "¥0".
				return (string) preg_replace_callback(
					'/\d(?:[\d.,\x{00a0}\x{202f} ]*\d)?/u',
					function ( $m ) use ( $decimals ) {
						return $decimals && preg_match( '/([.,])(\d+)$/', $m[0], $dec ) && strlen( $dec[2] ) < 3 ? '0' . $dec[1] . str_repeat( '0', strlen( $dec[2] ) ) : '0';
					},
					$p,
					1
				);
			}
		}
		return '';
	}

	/**
	 * Is ordering possible right now (open, or the restaurant takes orders for later)?
	 *
	 * @param array $menu Menu.
	 * @return bool
	 */
	private static function can_order( $menu ) {
		return ! empty( $menu['status']['open'] ) || ! empty( $menu['ordering']['later'] );
	}

	/**
	 * "Ordering opens Thursday 11:30" (when closed), or ''.
	 *
	 * @param array $menu Menu.
	 * @return string Plain text.
	 */
	private static function opens_text( $menu ) {
		if ( self::can_order( $menu ) ) {
			return '';
		}
		$next = ! empty( $menu['status']['nextOpenAt'] ) ? strtotime( (string) $menu['status']['nextOpenAt'] ) : 0;
		if ( ! $next ) {
			return __( 'Not taking online orders right now', 'bitevio-online-ordering' );
		}
		$tz       = self::tz( $menu );
		$fmt      = self::time_format( $menu );
		$same_day = wp_date( 'Y-m-d', $next, $tz ) === wp_date( 'Y-m-d', time(), $tz );
		/* translators: %s: day and time ordering starts again, e.g. "Thursday 11:30" */
		return sprintf( __( 'Ordering opens %s', 'bitevio-online-ordering' ), $same_day ? wp_date( $fmt, $next, $tz ) : wp_date( 'l ' . $fmt, $next, $tz ) );
	}

	/**
	 * The popular dishes for the Popular tab and the hero card: the existing popular rule (chosen
	 * dishes, else dishes marked Popular, else dishes with a photo). Empty when none of these exist.
	 *
	 * @param array $menu Menu.
	 * @param int   $n    At most.
	 * @return array
	 */
	private static function popular_strict( $menu, $n ) {
		$has = WebFymt_Settings::get()['featured'];
		foreach ( self::all_dishes( $menu ) as $d ) {
			if ( empty( $d['soldOut'] ) && ( ! empty( $d['photo']['small'] ) || in_array( 'popular', array_column( (array) ( $d['labels'] ?? array() ), 'code' ), true ) ) ) {
				$has = true;
			}
		}
		return $has ? self::popular( $menu, $n ) : array();
	}

	/* ---------- V1: the hero ---------- */

	/**
	 * The headline: the plugin's "Big heading", else the one from bitevio (Add to your website >
	 * Design), else "Hot food, straight from our kitchen". The word between *stars* (or the last
	 * word) gets the drawn yellow line; it never stays alone on a line.
	 *
	 * @param array $menu Menu.
	 * @return string HTML.
	 */
	private static function headline( $menu ) {
		$own   = trim( (string) WebFymt_Settings::get()['hero_title'] );
		$bv    = trim( (string) ( $menu['restaurant']['look']['headline'] ?? '' ) );
		$title = '' !== $own ? $own : ( '' !== $bv ? $bv : __( 'Hot food, straight from our *kitchen*', 'bitevio-online-ordering' ) );
		$line  = '<svg viewBox="0 0 200 18" preserveAspectRatio="none" aria-hidden="true" focusable="false"><path d="M3 12C50 4 120 4 197 10"/></svg>';
		$title = trim( (string) preg_replace( '/\s+/u', ' ', $title ) );
		if ( ! preg_match( '/\*([^*]{1,80})\*/', $title ) ) {
			$title = (string) preg_replace( '/(\S+)$/u', '*$1*', $title, 1 );
		}
		// The last two words stay together (no single word alone on the last line).
		$title = (string) preg_replace( '/ (?=\S+$)/u', "\x01", $title, 1 );
		$html  = (string) preg_replace( '/\*([^*]{1,80})\*/', '<em>$1' . $line . '</em>', esc_html( $title ), 1 );
		return str_replace( array( '*', "\x01" ), array( '', '&nbsp;' ), $html );
	}

	/**
	 * V1: the hero of the menu page.
	 *
	 * @param array $a Options: button (bool), full.
	 * @return string HTML.
	 */
	public static function hero3( $a ) {
		$menu = WebFymt_Api::menu();
		if ( ! $menu ) {
			return self::unavailable();
		}
		WebFymt_Assets::need();
		wp_enqueue_script( 'webfymt-tabs' );
		$s     = WebFymt_Settings::get();
		$r     = $menu['restaurant'];
		$f     = self::ordering_facts( $menu );
		$open  = ! empty( $menu['status']['open'] );
		$show  = ! isset( $a['button'] ) || true === $a['button'] || ( ! is_bool( $a['button'] ) && ! in_array( strtolower( (string) $a['button'] ), array( '0', 'no', 'false' ), true ) );
		$name  = (string) $r['name'];
		$badge = ! empty( $r['logo']['small'] )
			? '<img src="' . esc_url( $r['logo']['small'] ) . '" alt="" width="44" height="44" decoding="async">'
			: esc_html( mb_strtoupper( mb_substr( trim( $name ), 0, 1 ) ) );
		$short = self::short_status( $menu );
		$state = ( $open ? __( 'Open now', 'bitevio-online-ordering' ) : __( 'Closed now', 'bitevio-online-ordering' ) ) . ( '' !== $short ? ' · ' . $short : '' );
		$text  = '' !== $s['hero_text'] ? $s['hero_text'] : ( '' !== (string) $r['city']
			/* translators: 1: restaurant name, 2: city */
			? sprintf( __( 'Order here from %1$s in %2$s and pay the restaurant directly.', 'bitevio-online-ordering' ), $name, $r['city'] )
			/* translators: %s: restaurant name */
			: sprintf( __( 'Order here from %s and pay the restaurant directly.', 'bitevio-online-ordering' ), $name ) );

		$cta = '';
		if ( $show ) {
			$cta = '<div class="wf3-cta"><a class="wf3-btn" href="' . esc_url( $r['orderingUrl'] ) . '" data-webfymt-order>' . esc_html__( 'Order now', 'bitevio-online-ordering' ) . self::v3_icon( 'next', 20 ) . '</a>'
				. ( ! empty( $menu['hours']['week'] ) ? '<a class="wf3-btn2" href="#webfymt-hours" data-wf3-hours>' . esc_html__( 'See opening hours', 'bitevio-online-ordering' ) . '</a>' : '' ) . '</div>';
		}

		// Three facts: pickup or delivery time, service fee, how to pay (only what the restaurant has).
		$facts = array();
		if ( $f['pickup_minutes'] ) {
			/* translators: %d: minutes */
			$facts[] = array( sprintf( __( '~%d min', 'bitevio-online-ordering' ), $f['pickup_minutes'] ), __( 'Pickup time', 'bitevio-online-ordering' ) );
		} elseif ( '' !== $f['delivery_minutes'] ) {
			$facts[] = array( $f['delivery_minutes'], __( 'Delivery time', 'bitevio-online-ordering' ) );
		}
		$zero = self::zero_money( $menu, false );
		if ( isset( $menu['serviceFees'] ) && is_array( $menu['serviceFees'] ) && ! $menu['serviceFees'] && '' !== $zero ) {
			$facts[] = array( $zero, __( 'Service fee', 'bitevio-online-ordering' ) );
		}
		$pays = (array) ( $menu['payment'][ $f['pickup'] ? 'pickup' : 'delivery' ] ?? array() );
		if ( $pays ) {
			$ids  = array_column( $pays, 'id' );
			$card = in_array( 'online', $ids, true ) || in_array( 'card_on_delivery', $ids, true ) || ! empty( $menu['payment']['cardAtCounter'] );
			$facts[] = array( $card ? __( 'Card or cash', 'bitevio-online-ordering' ) : __( 'Pay in cash', 'bitevio-online-ordering' ), (string) ( $pays[0]['name'] ?? '' ) );
		}
		$facts_html = '';
		foreach ( array_slice( $facts, 0, 3 ) as $x ) {
			$facts_html .= '<li><b>' . esc_html( $x[0] ) . '</b>' . esc_html( $x[1] ) . '</li>';
		}

		// The plate: the first popular dish photo, else the cover photo, else a drawn plate.
		$pop   = self::popular_strict( $menu, 1 );
		$first = $pop ? $pop[0] : null;
		$src   = $first && ! empty( $first['photo']['large'] ) ? $first['photo'] : ( $r['banner'] ?? null );
		$plate = ! empty( $src['large'] )
			? '<img src="' . esc_url( $src['large'] ) . '" srcset="' . esc_attr( esc_url( $src['small'] ?? $src['large'] ) . ' 360w, ' . esc_url( $src['large'] ) . ' 1200w' ) . '" sizes="(max-width: 760px) 220px, 400px" alt="" width="400" height="400" decoding="async" fetchpriority="high">'
			: self::v3_icon( self::drawing_for( $name ), 120 );
		$bits = '';
		foreach ( array( 'leaf', 'chilli', 'leaf', 'lemon', 'leaf' ) as $i => $icon ) {
			$bits .= '<span class="wf3-bit wf3-b' . $i . '">' . self::v3_icon( $icon, array( 34, 30, 26, 30, 22 )[ $i ] ) . '</span>';
		}
		$g1 = '';
		if ( $f['pickup_minutes'] || '' !== $f['delivery_minutes'] ) {
			$where = trim( (string) ( $r['seo']['street'] ?? '' ) );
			$where = '' !== $where ? $where : (string) $r['city'];
			$g1    = '<span class="wf3-glass wf3-g1"><span class="wf3-gi">' . self::v3_icon( $f['pickup_minutes'] ? 'bag' : 'truck' ) . '</span><span><b>'
				/* translators: %d: minutes */
				. esc_html( $f['pickup_minutes'] ? sprintf( __( 'Ready in ~%d min', 'bitevio-online-ordering' ), $f['pickup_minutes'] ) : sprintf( /* translators: %s: delivery time */ __( 'Delivery %s', 'bitevio-online-ordering' ), $f['delivery_minutes'] ) ) . '</b>'
				/* translators: %s: street or town */
				. esc_html( $f['pickup_minutes'] ? ( '' !== $where ? sprintf( __( 'Pickup at %s', 'bitevio-online-ordering' ), $where ) : __( 'Pickup', 'bitevio-online-ordering' ) ) : __( 'Straight to your door', 'bitevio-online-ordering' ) ) . '</span></span>';
		}
		$g2 = $first ? '<span class="wf3-glass wf3-g2"><span class="wf3-gi">' . self::v3_icon( 'flame' ) . '</span><span><b>' . esc_html( $first['name'] ) . '</b>' . esc_html__( 'Popular', 'bitevio-online-ordering' ) . '</span></span>' : '';

		$full             = self::full_width( $a );
		self::$hero_drawn = true;
		return self::v3_open( $menu, 'wf3-herobox', $full )
			. '<div class="wf3-hero"><div class="wf3-hin"><div class="wf3-hl">'
			. '<div class="wf3-who"><span class="wf3-badge" aria-hidden="true">' . $badge . '</span><span class="wf3-name">' . esc_html( $name ) . '</span>'
			. '<span class="wf3-st ' . ( $open ? 'is-open' : 'is-closed' ) . '" role="status"><i aria-hidden="true"></i>' . esc_html( $state ) . '</span></div>'
			. '<h2 class="wf3-h1">' . self::headline( $menu ) . '</h2>'
			. '<p class="wf3-sub">' . esc_html( $text ) . '</p>' . $cta
			. ( '' !== $facts_html ? '<ul class="wf3-facts" role="list">' . $facts_html . '</ul>' : '' )
			. '</div><div class="wf3-hr" aria-hidden="true"><span class="wf3-blob"></span><span class="wf3-plate' . ( empty( $src['large'] ) ? ' is-np' : '' ) . '">' . $plate . '</span>' . $bits . $g1 . $g2 . '</div>'
			. '</div></div></div>';
	}

	/* ---------- V2-V5, V11, T1-T3: the menu ---------- */

	/**
	 * The category photo: its own, else its first dish photo, else a drawing.
	 *
	 * @param array $cat Category.
	 * @param bool  $photos Photos on.
	 * @return string HTML.
	 */
	private static function cat_plate( $cat, $photos ) {
		$photo = $cat['photo']['small'] ?? '';
		foreach ( $cat['dishes'] as $d ) {
			if ( '' === $photo && ! empty( $d['photo']['small'] ) ) {
				$photo = $d['photo']['small'];
			}
		}
		if ( '' !== $photo && $photos ) {
			return '<span class="wf3-cp"><img src="' . esc_url( $photo ) . '" alt="" width="64" height="64" loading="lazy" decoding="async"></span>';
		}
		return '<span class="wf3-cp is-dd">' . self::v3_icon( self::drawing_for( $cat['name'] ), 26 ) . '</span>';
	}

	/**
	 * The label pill on a food card: Popular, Vegan, Vegetarian, New... or Spicy.
	 *
	 * @param array $d Dish.
	 * @return string Plain text or ''.
	 */
	private static function card_label( $d ) {
		$codes = array();
		foreach ( (array) ( $d['labels'] ?? array() ) as $l ) {
			if ( isset( $l['code'], $l['name'] ) ) {
				$codes[ (string) $l['code'] ] = (string) $l['name'];
			}
		}
		foreach ( array( 'popular', 'vegan', 'vegetarian', 'new', 'gluten_free', 'lactose_free', 'halal' ) as $code ) {
			if ( isset( $codes[ $code ] ) ) {
				return $codes[ $code ];
			}
		}
		$spicy = isset( $d['spicy'] ) ? (int) $d['spicy'] : 0;
		if ( $spicy > 0 ) {
			return array(
				1 => __( 'Mild', 'bitevio-online-ordering' ),
				2 => __( 'Hot', 'bitevio-online-ordering' ),
				3 => __( 'Very hot', 'bitevio-online-ordering' ),
			)[ min( 3, $spicy ) ];
		}
		return '';
	}

	/**
	 * V4: one food card. A round plate over the top of the card (or a cream plate with a drawing),
	 * the label, name, two lines of description, price, the allergen button (the full list one tap
	 * away, no JavaScript needed) and the "+" that opens ordering at this dish.
	 *
	 * @param array  $d        Dish.
	 * @param array  $o        Options.
	 * @param int    $i        Position (for the animation delay).
	 * @param string $category Category name (for the drawing and the search).
	 * @return string HTML.
	 */
	private static function food_card( $d, $o, $i, $category ) {
		$sold  = ! empty( $d['soldOut'] );
		$photo = $o['photos'] && ! empty( $d['photo']['small'] );
		$plate = $photo
			? '<img src="' . esc_url( $d['photo']['small'] ) . '" alt="" width="170" height="170" loading="lazy" decoding="async">'
			: self::v3_icon( self::drawing_for( $d['name'], $category ), 48 );
		$label = $sold ? __( 'Sold out', 'bitevio-online-ordering' ) : self::card_label( $d );
		$desc  = $sold ? self::sold_out_text( $d ) : ( $o['descriptions'] ? trim( (string) $d['description'] ) : '' );
		$gone  = array();
		foreach ( (array) ( $d['extras'] ?? array() ) as $g ) {
			foreach ( (array) ( $g['options'] ?? array() ) as $opt ) {
				if ( ! empty( $opt['soldOut'] ) && isset( $opt['name'] ) ) {
					$gone[] = (string) $opt['name'];
				}
			}
		}
		$all = '';
		if ( $o['allergens'] && ! empty( $d['allergens'] ) ) {
			$n = count( (array) $d['allergens'] );
			/* translators: %d: number of allergens */
			$count = sprintf( _n( '%d allergen', '%d allergens', $n, 'bitevio-online-ordering' ), $n );
			$all   = '<details class="wf3-al"><summary title="' . esc_attr__( 'Allergens', 'bitevio-online-ordering' ) . '">' . self::v3_icon( 'info', 16 ) . '<span class="wf3-alt">' . esc_html( $count ) . '</span></summary>'
				. '<div class="wf3-alist" role="note"><b>' . esc_html__( 'Allergens', 'bitevio-online-ordering' ) . '</b> ' . esc_html( implode( ' · ', (array) $d['allergens'] ) ) . '</div></details>';
		}
		$happy = self::happy( $d );
		$price = $o['prices'] ? self::price_html( $d ) : '';
		$order = $o['clicks'] && ! $sold && ! empty( $d['orderUrl'] );
		/* translators: 1: dish name, 2: price */
		$aria = sprintf( __( 'Order %1$s, %2$s', 'bitevio-online-ordering' ), $d['name'], $happy ? $happy['price']['formatted'] : $d['price']['formatted'] );
		$add  = $order
			? '<a class="wf3-add" href="' . esc_url( $d['orderUrl'] ) . '" data-webfymt-order data-dish="' . esc_attr( $d['id'] ) . '" aria-label="' . esc_attr( $aria ) . '">' . self::v3_icon( 'plus', 22 ) . '</a>'
			: ( $sold ? '<span class="wf3-add is-off" aria-hidden="true">' . self::v3_icon( 'plus', 22 ) . '</span>' : '' );
		return '<li class="wf3-fc' . ( $sold ? ' is-sold-out' : '' ) . '" style="--i:' . (int) min( $i, 12 ) . '" data-cat="' . esc_attr( $category ) . '">'
			. '<span class="wf3-plt' . ( $photo ? '' : ' is-np' ) . '" aria-hidden="true">' . $plate . '</span>'
			. ( '' !== $label ? '<span class="wf3-tg' . ( $sold ? ' is-off' : '' ) . '">' . esc_html( $label ) . '</span>' : '' )
			. '<h4 class="wf3-dn">' . esc_html( $d['name'] ) . '</h4>'
			. ( '' !== $desc ? '<p class="wf3-dd">' . esc_html( $desc ) . '</p>' : '' )
			/* translators: %s: list of sold-out options, e.g. "Large, Extra cheese" */
			. ( $gone && ! $sold ? '<p class="wf3-gone">' . esc_html( sprintf( __( 'Sold out: %s', 'bitevio-online-ordering' ), implode( ', ', $gone ) ) ) . '</p>' : '' )
			. '<div class="wf3-fb"><span class="wf3-pr">' . $price . '</span>' . $all . $add . '</div></li>';
	}

	/**
	 * A tab id from a category name: "pizza", "salads-bowls" (never one the theme may use).
	 *
	 * @param string $name Name.
	 * @param array  $used Ids already used.
	 * @return string
	 */
	private static function tab_slug( $name, &$used ) {
		$slug = sanitize_title( $name );
		$slug = '' === $slug || is_numeric( $slug ) ? 'menu-' . ( count( $used ) + 1 ) : $slug;
		if ( in_array( $slug, array( 'main', 'content', 'primary', 'page', 'header', 'footer', 'menu', 'site', 'top', 'search', 'popular', 'masthead', 'colophon', 'comments' ), true ) || 0 === strpos( $slug, 'wp-' ) || 0 === strpos( $slug, 'webfymt' ) ) {
			$slug .= '-dishes';
		}
		$base = $slug;
		for ( $n = 2; in_array( $slug, $used, true ) || null !== self::slug_taken( $slug ); $n++ ) {
			$slug = $base . '-' . $n;
		}
		$used[] = $slug;
		return $slug;
	}

	/**
	 * Ids used by earlier menus on the same page.
	 *
	 * @var string[]
	 */
	private static $v3_ids = array();

	/**
	 * Is this id used by an earlier menu on this page?
	 *
	 * @param string $slug Id.
	 * @return true|null
	 */
	private static function slug_taken( $slug ) {
		return in_array( $slug, self::$v3_ids, true ) ? true : null;
	}

	/**
	 * V2, V3, V4, V11, T1-T3: the menu with category cards as tabs.
	 *
	 * @param array $menu       Menu.
	 * @param array $o          Options (menu_options).
	 * @param array $categories Categories to show (already arranged and chosen).
	 * @param array $args       title (bool: "Explore our menu" and search), popular (bool: the Popular tab), full (bool), headings (bool), columns (int, 0 = automatic).
	 * @return string HTML, or '' when no dish is shown.
	 */
	private static function menu3( $menu, $o, $categories, $args ) {
		wp_enqueue_script( 'webfymt-tabs' );
		$uid    = 'wf3-' . ( ++self::$v3_seen );
		$used   = array();
		$tabs   = '';
		$panels = '';
		$count  = 0;
		$heads  = ! isset( $args['headings'] ) || $args['headings'];
		$sec    = function ( $slug, $title, $help, $count_text, $items, $note = '', $not_now = false ) use ( &$count, $heads ) {
			$first = 0 === $count++;
			return '<section id="' . esc_attr( $slug ) . '" class="wf3-sec' . ( $not_now ? ' is-not-now' : '' ) . '" data-tab="' . esc_attr( $slug ) . '"' . ( $first ? '' : ' hidden' ) . ( $heads ? ' aria-labelledby="' . esc_attr( $slug ) . '-h"' : ' aria-label="' . esc_attr( $title ) . '"' ) . '>'
				. ( $heads ? '<div class="wf3-sh"><div><h3 id="' . esc_attr( $slug ) . '-h">' . esc_html( $title ) . '</h3>' . ( '' !== $help ? '<p>' . esc_html( $help ) . '</p>' : '' ) . $note . '</div><span>' . esc_html( $count_text ) . '</span></div>' : $note )
				. '<ul class="wf3-cards" role="list">' . $items . '</ul></section>';
		};
		$tab = function ( $slug, $plate, $name, $small, $i ) use ( &$tabs ) {
			$tabs .= '<a class="wf3-cat' . ( '' === $tabs ? ' is-on' : '' ) . '" href="#' . esc_attr( $slug ) . '" id="' . esc_attr( $slug ) . '-tab" style="--i:' . (int) min( $i, 14 ) . '">' . $plate . '<b>' . esc_html( $name ) . '</b><small>' . esc_html( $small ) . '</small></a>';
		};

		// The Popular tab first (the existing popular rule), when there are popular dishes.
		$pop = ! empty( $args['popular'] ) ? self::popular_strict( $menu, 8 ) : array();
		if ( $pop ) {
			$items = '';
			foreach ( $pop as $i => $d ) {
				$items .= self::food_card( $d, $o, $i, '' );
			}
			$slug = 'popular';
			$used[] = $slug;
			$tab( $slug, '<span class="wf3-cp is-pop">' . self::v3_icon( 'flame', 26 ) . '</span>', __( 'Popular', 'bitevio-online-ordering' ), __( 'Top picks', 'bitevio-online-ordering' ), 0 );
			/* translators: %d: number of dishes */
			$panels .= $sec( $slug, __( 'Popular', 'bitevio-online-ordering' ), __( 'The dishes our guests love.', 'bitevio-online-ordering' ), sprintf( _n( '%d dish', '%d dishes', count( $pop ), 'bitevio-online-ordering' ), count( $pop ) ), $items );
		}
		foreach ( $categories as $ci => $cat ) {
			$items = '';
			$n     = 0;
			foreach ( $cat['dishes'] as $dish ) {
				if ( ! empty( $o['dishes'] ) && ! in_array( $dish['id'], $o['dishes'], true ) ) {
					continue;
				}
				if ( ! empty( $dish['soldOut'] ) && ! $o['sold_out'] ) {
					continue;
				}
				$items .= self::food_card( $dish, $o, $n, $cat['name'] );
				++$n;
			}
			if ( '' === $items ) {
				continue;
			}
			$slug = self::tab_slug( $cat['name'], $used );
			/* translators: %d: number of dishes */
			$small = sprintf( _n( '%d dish', '%d dishes', $n, 'bitevio-online-ordering' ), $n );
			$tab( $slug, self::cat_plate( $cat, $o['photos'] ), $cat['name'], $small, $ci + ( $pop ? 1 : 0 ) );
			$not_now = isset( $cat['availability']['availableNow'] ) && false === $cat['availability']['availableNow'];
			$note    = $not_now && ! empty( $cat['availability']['text'] ) ? '<p class="wf3-time">' . esc_html( (string) $cat['availability']['text'] ) . '</p>' : '';
			$panels .= str_replace( '<section ', '<section data-id="' . esc_attr( 'webfymt-cat-' . sanitize_html_class( $cat['id'] ) ) . '" ', $sec( $slug, $cat['name'], (string) ( $cat['description'] ?? '' ), $small, $items, $note, $not_now ) );
		}
		if ( '' === $panels ) {
			return '';
		}
		self::$v3_ids = array_merge( self::$v3_ids, $used );

		$head = '';
		if ( ! empty( $args['title'] ) ) {
			$head = '<div class="wf3-mh"><div><h2 id="' . esc_attr( $uid ) . '-t">' . esc_html__( 'Explore our menu', 'bitevio-online-ordering' ) . '</h2><p>' . esc_html__( 'Pick a category. The dishes change right here.', 'bitevio-online-ordering' ) . '</p></div>'
				. '<form class="wf3-srch" role="search" data-wf3-search hidden><label class="screen-reader-text" for="' . esc_attr( $uid ) . '-q">' . esc_html__( 'Search the menu', 'bitevio-online-ordering' ) . '</label>' . self::v3_icon( 'search' )
				. '<input id="' . esc_attr( $uid ) . '-q" type="search" autocomplete="off" enterkeyhint="search" placeholder="' . esc_attr__( 'Search the menu…', 'bitevio-online-ordering' ) . '">'
				. '<button class="wf3-go" type="submit" aria-label="' . esc_attr__( 'Search', 'bitevio-online-ordering' ) . '">' . self::v3_icon( 'next', 18 ) . '</button></form></div>';
		}

		// V5, V11: "Your order", with the real basket from the ordering window (count and total).
		self::$basket_drawn = true;
		$zero  = self::zero_money( $menu );
		$label = __( 'Your order', 'bitevio-online-ordering' );
		$fab   = '<button type="button" class="wf3-fab is-empty" data-webfymt-order data-wf3-fab data-label="' . esc_attr( $label ) . '" data-zero="' . esc_attr( $zero ) . '">'
			. '<span class="wf3-bg">' . self::v3_icon( 'bag', 20 ) . '<span class="wf3-n" aria-hidden="true">0</span></span><span class="wf3-tot">' . esc_html( $label . ( '' !== $zero ? ' · ' . $zero : '' ) ) . '</span><span class="wf3-view" aria-hidden="true">' . esc_html__( 'View', 'bitevio-online-ordering' ) . '</span></button>';

		$closed = self::opens_text( $menu );
		// P2: the closed message once. The hero shows it; without a hero on the page, one line here.
		$state = '' !== $closed && ! self::$hero_drawn ? '<p class="wf3-closed" role="status"><i aria-hidden="true"></i>' . esc_html( self::status_text( $menu ) ) . '</p>' : '';
		$cols   = ! empty( $args['columns'] ) ? ' style="--wf3-cols:' . (int) $args['columns'] . '"' : '';
		$attrs  = ' data-webfymt-menu3' . ( '' !== $closed ? ' data-closed="' . esc_attr( $closed ) . '"' : '' )
			/* translators: %s: what was searched for */
			. ' data-none="' . esc_attr__( 'No dishes found for "%s"', 'bitevio-online-ordering' ) . '"';
		return self::v3_open( $menu, 'wf3-menu', ! empty( $args['full'] ), $attrs . $cols ) . '<div class="wf3-wrap">' . $head . $state . self::offers_html( $menu )
			. '<div class="wf3-catbar"><nav class="wf3-cats" aria-label="' . esc_attr__( 'Menu categories', 'bitevio-online-ordering' ) . '">' . $tabs . '</nav>' . $fab . '</div>'
			. '<div class="wf3-found" role="status" aria-live="polite" hidden><p></p><button type="button" class="wf3-clear">' . self::v3_icon( 'x', 16 ) . esc_html__( 'Clear search', 'bitevio-online-ordering' ) . '</button></div>'
			. '<section class="wf3-sec wf3-results" hidden aria-label="' . esc_attr__( 'Search results', 'bitevio-online-ordering' ) . '"><ul class="wf3-cards" role="list"></ul></section>'
			. '<div class="wf3-panels">' . $panels . '</div>'
			. '<p class="wf3-toast" role="status" aria-live="polite"></p>'
			. '</div></div>';
	}

	/* ---------- P6: info cards ---------- */

	/**
	 * Opening hours (today in bold), pickup or delivery, and questions: three cards.
	 *
	 * @param array $menu  Menu.
	 * @param array $a     Options: title (bool), full.
	 * @param array $rows  Hours rows: array( days, times, today ).
	 * @param string $closed Closed-days list HTML ('' when none).
	 * @return string HTML.
	 */
	private static function info3( $menu, $a, $rows, $closed ) {
		$f     = self::ordering_facts( $menu );
		$title = ! isset( $a['title'] ) || ! in_array( strtolower( is_bool( $a['title'] ) ? ( $a['title'] ? 'yes' : 'no' ) : (string) $a['title'] ), array( '0', 'no', 'false' ), true );
		$hrs   = '';
		foreach ( $rows as $r ) {
			$hrs .= '<tr' . ( $r[2] ? ' class="is-today" aria-current="date"' : '' ) . '><th scope="row">' . esc_html( $r[0] ) . '</th><td>' . esc_html( $r[1] ) . '</td></tr>';
		}
		$cards  = '<div class="wf3-card wf3-hours-card">' . ( $title ? '<h2 class="wf3-h5"><span class="wf3-ci">' . self::v3_icon( 'clock' ) . '</span>' . esc_html__( 'Opening hours', 'bitevio-online-ordering' ) . '</h2>' : '' )
			. '<p class="wf3-now ' . ( ! empty( $menu['status']['open'] ) ? 'is-open' : 'is-closed' ) . '"><i aria-hidden="true"></i>' . esc_html( self::status_text( $menu ) ) . '</p>'
			. '<table class="wf3-hrs"><caption class="screen-reader-text">' . esc_html__( 'Opening hours for online orders', 'bitevio-online-ordering' ) . '</caption><tbody>' . $hrs . '</tbody></table>'
			. ( '' !== $closed ? '<p class="wf3-closed-title">' . esc_html__( 'Closed on', 'bitevio-online-ordering' ) . '</p><ul class="wf3-closed-days">' . $closed . '</ul>' : '' ) . '</div>';

		// Pickup / delivery.
		$lines = array();
		if ( $f['pickup_minutes'] ) {
			/* translators: %d: minutes */
			$lines[] = '<b>' . esc_html( sprintf( __( 'Ready in about %d minutes.', 'bitevio-online-ordering' ), $f['pickup_minutes'] ) ) . '</b>';
		}
		if ( '' !== $f['delivery_minutes'] ) {
			/* translators: %s: delivery time, e.g. "30–40 min" */
			$lines[] = '<b>' . esc_html( sprintf( __( 'Delivery in %s', 'bitevio-online-ordering' ), $f['delivery_minutes'] ) ) . '</b>';
		}
		$street = trim( (string) ( $menu['restaurant']['seo']['street'] ?? '' ) );
		$place  = trim( $street . ( '' !== $street && '' !== (string) $menu['restaurant']['city'] ? ', ' : '' ) . (string) $menu['restaurant']['city'] );
		if ( $f['pickup'] && '' !== $place ) {
			$lines[] = esc_html( $place );
		}
		if ( '' !== $f['minimum'] ) {
			/* translators: %s: amount */
			$lines[] = esc_html( sprintf( __( 'Minimum order %s', 'bitevio-online-ordering' ), $f['minimum'] ) );
		}
		if ( '' !== $f['fee'] ) {
			/* translators: 1: delivery fee, 2: amount for free delivery */
			$lines[] = esc_html( '' !== $f['free_from'] ? sprintf( __( 'Delivery %1$s, free over %2$s', 'bitevio-online-ordering' ), $f['fee'], $f['free_from'] ) : sprintf( /* translators: %s: delivery fee */ __( 'Delivery fee %s', 'bitevio-online-ordering' ), $f['fee'] ) );
		}
		if ( $f['later'] ) {
			$lines[] = esc_html__( 'Order ahead for later', 'bitevio-online-ordering' );
		}
		foreach ( self::payment_lines( $menu ) as $p ) {
			$lines[] = esc_html( $p );
		}
		if ( $lines ) {
			$cards .= '<div class="wf3-card"><h2 class="wf3-h5"><span class="wf3-ci">' . self::v3_icon( $f['delivery'] && ! $f['pickup'] ? 'truck' : 'bag' ) . '</span>' . esc_html( '' !== $f['title'] ? $f['title'] : __( 'How to order', 'bitevio-online-ordering' ) ) . '</h2>'
				. '<p>' . implode( '<br>', $lines ) . '</p><span class="wf3-bgd" aria-hidden="true">' . self::v3_icon( 'pizza', 96 ) . '</span></div>';
		}

		// Questions: the phone from the plugin settings, or the allergen guide.
		$phone = trim( (string) WebFymt_Settings::get()['phone'] );
		$guide = (string) ( $menu['restaurant']['allergenGuideUrl'] ?? '' );
		if ( '' !== $phone || '' !== $guide ) {
			$tel    = preg_replace( '/[^0-9+]/', '', $phone );
			$cards .= '<div class="wf3-card"><h2 class="wf3-h5"><span class="wf3-ci">' . self::v3_icon( 'phone' ) . '</span>' . esc_html__( 'Questions?', 'bitevio-online-ordering' ) . '</h2><p>'
				. ( '' !== $phone ? esc_html__( 'Call us about allergies or big orders.', 'bitevio-online-ordering' ) . '<br><a class="wf3-tel" href="' . esc_url( 'tel:' . $tel ) . '">' . esc_html( $phone ) . '</a>' : '' )
				. ( '' !== $guide ? ( '' !== $phone ? '<br>' : '' ) . '<a href="' . esc_url( $guide ) . '" target="_blank" rel="noopener">' . esc_html__( 'Read our allergen guide', 'bitevio-online-ordering' ) . '</a>' : '' )
				. '</p><span class="wf3-bgd" aria-hidden="true">' . self::v3_icon( 'cup', 96 ) . '</span></div>';
		}
		return self::v3_open( $menu, 'wf3-infobox', self::full_width( $a ), ' id="webfymt-hours"' ) . '<div class="wf3-wrap"><div class="wf3-info">' . $cards . '</div></div></div>';
	}
}
