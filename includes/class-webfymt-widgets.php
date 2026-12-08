<?php
/**
 * RUN MARKET W1 (plugin 2.7.0): ten new widgets, each a block, an Elementor widget and a shortcode
 * ([bitevio_category_products] and the same with webfymt_): Category products, Dish slider, Featured dishes, Deal of
 * the day, Category list, Dish search, Open now badge, Floating cart, Reviews and App download buttons.
 *
 * Data (W4): every widget reads the one saved copy of the menu (WebFymt_Api::menu(), cached), so a page with ten
 * widgets makes at most one request to bitevio. Anything that depends on the time (open now, the deal's countdown,
 * the end of a deal) is worked out again in the visitor's browser from the times in the page, so a page cache never
 * shows a stale "Open now". Real data only: no rating, review or store link is ever made up.
 *
 * @package WebFymt_Online_Ordering
 */

defined( 'ABSPATH' ) || exit;

/**
 * The new widgets.
 */
class WebFymt_Widgets {

	/**
	 * Block folder => array( render method, shortcode name ).
	 */
	const ALL = array(
		'category-products' => array( 'category_products', 'category_products' ),
		'dish-slider'       => array( 'dish_slider', 'dish_slider' ),
		'featured-dishes'   => array( 'featured_dishes', 'featured_dishes' ),
		'deal-of-the-day'   => array( 'deal', 'deal_of_the_day' ),
		'category-list'     => array( 'category_list', 'category_list' ),
		'dish-search'       => array( 'search', 'dish_search' ),
		'open-badge'        => array( 'open_badge', 'open_badge' ),
		'floating-cart'     => array( 'floating_cart', 'floating_cart' ),
		'reviews'           => array( 'reviews', 'reviews' ),
		'app-buttons'       => array( 'app_buttons', 'app_buttons' ),
	);

	/**
	 * Each widget's own options (besides WebFymt_Design::KEYS and the old Style keys) and their defaults.
	 */
	const OPTIONS = array(
		'category_products' => array( 'categories' => '', 'popular' => '', 'layout' => 'grid', 'count' => '8' ),
		'dish_slider'       => array( 'categories' => '', 'popular' => '', 'count' => '10' ),
		'featured_dishes'   => array( 'layout' => 'grid', 'count' => '6' ),
		'deal'              => array( 'title' => '' ),
		'category_list'     => array( 'style' => 'tiles', 'target' => '' ),
		'search'            => array( 'placeholder' => '' ),
		'open_badge'        => array( 'hours' => '' ),
		'floating_cart'     => array( 'position' => 'end', 'empty' => 'hide' ),
		'reviews'           => array(),
		'app_buttons'       => array( 'align' => 'start' ),
	);

	/** A small set of icons (the same drawing style as the rest of the plugin). */
	const ICONS = array(
		'cart'   => '<circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/><path d="M3 4h2l2.4 11h11.2L21 8H6.2"/>',
		'search' => '<circle cx="11" cy="11" r="6.5"/><path d="M20 20l-4.2-4.2"/>',
		'bolt'   => '<path d="M13 3L5 14h6l-1 7 8-11h-6z"/>',
		'prev'   => '<path d="M15 5l-7 7 7 7"/>',
		'next'   => '<path d="M9 5l7 7-7 7"/>',
		'clock'  => '<circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/>',
	);

	/**
	 * An icon.
	 *
	 * @param string $name Name.
	 * @return string HTML.
	 */
	private static function icon( $name ) {
		return '<svg class="webfymt-i" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . ( self::ICONS[ $name ] ?? '' ) . '</svg>';
	}

	/**
	 * Options of one widget with their defaults (unknown keys dropped).
	 *
	 * @param string $method Render method.
	 * @param array  $a      Raw options.
	 * @return array
	 */
	public static function options( $method, $a ) {
		$a   = is_array( $a ) ? $a : array();
		$out = array();
		foreach ( self::OPTIONS[ $method ] ?? array() as $k => $default ) {
			$v         = $a[ $k ] ?? $default;
			$out[ $k ] = is_array( $v ) ? implode( ',', array_map( 'strval', $v ) ) : (string) $v;
		}
		return $out;
	}

	/**
	 * Every dish of the menu with its category (id and name).
	 *
	 * @param array $menu Menu.
	 * @return array
	 */
	private static function all_dishes( $menu ) {
		$out = array();
		foreach ( (array) ( $menu['categories'] ?? array() ) as $c ) {
			if ( isset( $c['availability']['availableNow'] ) && false === $c['availability']['availableNow'] && '' === (string) ( $c['availability']['times'] ?? '' ) ) {
				continue;
			}
			foreach ( (array) ( $c['dishes'] ?? array() ) as $d ) {
				$d['_cat']     = (string) $c['id'];
				$d['_catName'] = (string) $c['name'];
				$out[]         = $d;
			}
		}
		return $out;
	}

	/**
	 * Popular dishes: the ones labelled "popular" or marked featured, else the first ones with a photo.
	 *
	 * @param array $dishes Dishes.
	 * @return array
	 */
	private static function popular( $dishes ) {
		$hit = array_values(
			array_filter(
				$dishes,
				function ( $d ) {
					foreach ( (array) ( $d['labels'] ?? array() ) as $l ) {
						if ( 'popular' === ( $l['code'] ?? '' ) ) {
							return true;
						}
					}
					return ! empty( $d['featured'] );
				}
			)
		);
		if ( $hit ) {
			return $hit;
		}
		return array_values( array_filter( $dishes, function ( $d ) { return ! empty( $d['photo'] ); } ) );
	}

	/**
	 * Dishes of the chosen categories (ids or names; empty = all), or the popular ones.
	 *
	 * @param array $menu Menu.
	 * @param array $o    Options (categories, popular).
	 * @return array
	 */
	private static function chosen( $menu, $o ) {
		$dishes = self::all_dishes( $menu );
		$cats   = array_filter( array_map( 'trim', explode( ',', (string) ( $o['categories'] ?? '' ) ) ), 'strlen' );
		$pop    = in_array( strtolower( (string) ( $o['popular'] ?? '' ) ), array( 'yes', '1', 'true' ), true ) || in_array( 'popular', array_map( 'strtolower', $cats ), true );
		if ( $pop ) {
			return self::popular( $dishes );
		}
		if ( ! $cats ) {
			return $dishes;
		}
		$lower = array_map( 'mb_strtolower', $cats );
		return array_values(
			array_filter(
				$dishes,
				function ( $d ) use ( $cats, $lower ) {
					return in_array( $d['_cat'], $cats, true ) || in_array( mb_strtolower( $d['_catName'] ), $lower, true );
				}
			)
		);
	}

	/**
	 * One product card: photo, name, description, allergens, price and the "Order" button. The whole card is a
	 * link (W3 decides in the browser where it goes; without JavaScript it is the ordering page at that dish).
	 *
	 * @param array $d Dish.
	 * @param int   $i Position (for the screen reader label only).
	 * @return string HTML.
	 */
	private static function card( $d, $i ) {
		$sold   = ! empty( $d['soldOut'] );
		$happy  = isset( $d['happy']['price']['formatted'], $d['happy']['until'] ) && strtotime( (string) $d['happy']['until'] ) > time() ? $d['happy'] : null;
		$price  = $happy
			? '<s class="wf-was"><span class="screen-reader-text">' . esc_html__( 'Usual price', 'bitevio-online-ordering' ) . ' </span>' . esc_html( $d['price']['formatted'] ) . '</s> <span class="wf-now">' . esc_html( $happy['price']['formatted'] ) . '</span>'
			: '<span class="wf-now">' . esc_html( $d['price']['formatted'] ) . '</span>';
		$photo  = ! empty( $d['photo']['small'] )
			? '<img class="wf-photo" src="' . esc_url( $d['photo']['small'] ) . '" alt="" width="360" height="270" loading="lazy" decoding="async">'
			: '<span class="wf-photo wf-noimg" aria-hidden="true">' . esc_html( mb_strtoupper( mb_substr( trim( (string) $d['name'] ), 0, 1 ) ) ) . '</span>';
		$button = $sold ? '<span class="wf-btn is-off">' . esc_html__( 'Sold out', 'bitevio-online-ordering' ) . '</span>' : '<span class="wf-btn" data-wf-label>' . esc_html__( 'Order', 'bitevio-online-ordering' ) . '</span>';
		$inner  = '<span class="wf-media">' . $photo . '</span><span class="wf-body"><span class="wf-name">' . esc_html( (string) $d['name'] ) . '</span>'
			. ( '' !== trim( (string) $d['description'] ) ? '<span class="wf-desc">' . esc_html( (string) $d['description'] ) . '</span>' : '' )
			. ( ! empty( $d['allergens'] ) ? '<span class="wf-allergens">' . esc_html( implode( ' · ', (array) $d['allergens'] ) ) . '</span>' : '' )
			. '<span class="wf-foot"><span class="wf-price">' . $price . '</span>' . $button . '</span></span>';
		/* translators: 1: dish name, 2: price */
		$label = sprintf( __( 'Order %1$s, %2$s', 'bitevio-online-ordering' ), $d['name'], $happy ? $happy['price']['formatted'] : $d['price']['formatted'] );
		$attrs = ' data-cat="' . esc_attr( (string) ( $d['_cat'] ?? '' ) ) . '" data-name="' . esc_attr( mb_strtolower( (string) $d['name'] . ' ' . (string) ( $d['_catName'] ?? '' ) ) ) . '"';
		if ( $sold ) {
			return '<li class="wf-card is-sold-out"' . $attrs . '><div class="wf-link">' . $inner . '</div></li>';
		}
		return '<li class="wf-card"' . $attrs . '><a class="wf-link" href="' . esc_url( (string) $d['orderUrl'] ) . '" data-webfymt-order data-dish="' . esc_attr( (string) $d['id'] ) . '" aria-label="' . esc_attr( $label ) . '">' . $inner . '</a></li>';
	}

	/**
	 * The outer element of a widget.
	 *
	 * @param array  $menu  Menu.
	 * @param string $class Extra class.
	 * @param string $inner Inner HTML.
	 * @param string $attrs Extra attributes (escaped).
	 * @param string $tag   Element.
	 * @return string HTML.
	 */
	private static function box( $menu, $class, $inner, $attrs = '', $tag = 'div' ) {
		WebFymt_Assets::need();
		WebFymt_Assets::need_widgets();
		return '<' . $tag . ' class="' . WebFymt_Render::classes( 'wf-w ' . $class ) . '" style="' . WebFymt_Render::style( $menu ) . '"' . $attrs . '>' . $inner . '</' . $tag . '>';
	}

	/**
	 * Category products (grid or list), or "Popular".
	 *
	 * @param array $a Options.
	 * @return string HTML.
	 */
	public static function category_products( $a ) {
		$menu = WebFymt_Api::menu();
		if ( ! $menu ) {
			return WebFymt_Render::unavailable();
		}
		$o      = self::options( 'category_products', $a );
		$dishes = array_slice( self::chosen( $menu, $o ), 0, max( 1, min( 48, absint( $o['count'] ) ?: 8 ) ) );
		if ( ! $dishes ) {
			return WebFymt_Render::editor_note( __( 'bitevio: no dishes in the chosen categories, so this widget is hidden. (Only editors see this note.)', 'bitevio-online-ordering' ) );
		}
		$cards = '';
		foreach ( $dishes as $i => $d ) {
			$cards .= self::card( $d, $i );
		}
		$layout = 'list' === $o['layout'] ? 'wf-list' : 'wf-grid';
		return self::box( $menu, 'wf-products', '<ul class="' . $layout . '" role="list" data-wf-products>' . $cards . '</ul>', ' aria-label="' . esc_attr__( 'Dishes', 'bitevio-online-ordering' ) . '"', 'section' );
	}

	/**
	 * Dish slider: cards that slide sideways (swipe, scroll or the two arrow buttons).
	 *
	 * @param array $a Options.
	 * @return string HTML.
	 */
	public static function dish_slider( $a ) {
		$menu = WebFymt_Api::menu();
		if ( ! $menu ) {
			return WebFymt_Render::unavailable();
		}
		$o      = self::options( 'dish_slider', $a );
		$dishes = array_slice( self::chosen( $menu, $o ), 0, max( 2, min( 24, absint( $o['count'] ) ?: 10 ) ) );
		if ( ! $dishes ) {
			return WebFymt_Render::editor_note( __( 'bitevio: no dishes in the chosen categories, so this widget is hidden. (Only editors see this note.)', 'bitevio-online-ordering' ) );
		}
		$cards = '';
		foreach ( $dishes as $i => $d ) {
			$cards .= self::card( $d, $i );
		}
		$nav = '<div class="wf-nav"><button type="button" class="wf-arrow" data-wf-prev aria-label="' . esc_attr__( 'Previous dishes', 'bitevio-online-ordering' ) . '">' . self::icon( 'prev' ) . '</button>'
			. '<button type="button" class="wf-arrow" data-wf-next aria-label="' . esc_attr__( 'Next dishes', 'bitevio-online-ordering' ) . '">' . self::icon( 'next' ) . '</button></div>';
		return self::box( $menu, 'wf-slider', $nav . '<ul class="wf-track" role="list" tabindex="0" data-wf-track data-wf-products>' . $cards . '</ul>', ' aria-roledescription="' . esc_attr__( 'carousel', 'bitevio-online-ordering' ) . '" aria-label="' . esc_attr__( 'Dishes', 'bitevio-online-ordering' ) . '"', 'section' );
	}

	/**
	 * Featured dishes: the ones the owner marked "Featured" in bitevio (or, without any, the ones picked on the
	 * plugin's Menu page).
	 *
	 * @param array $a Options.
	 * @return string HTML.
	 */
	public static function featured_dishes( $a ) {
		$menu = WebFymt_Api::menu();
		if ( ! $menu ) {
			return WebFymt_Render::unavailable();
		}
		$o      = self::options( 'featured_dishes', $a );
		$all    = self::all_dishes( $menu );
		$marked = array_values( array_filter( $all, function ( $d ) { return ! empty( $d['featured'] ); } ) );
		if ( ! $marked ) {
			$picked = (array) WebFymt_Settings::get()['featured'];
			$marked = array_values( array_filter( $all, function ( $d ) use ( $picked ) { return in_array( (string) $d['id'], array_map( 'strval', $picked ), true ); } ) );
		}
		if ( ! $marked ) {
			return WebFymt_Render::editor_note( __( 'bitevio: no featured dishes yet. Mark dishes as Featured in your bitevio dashboard (bitevio app page) or pick them on the Menu page of this plugin. (Only editors see this note.)', 'bitevio-online-ordering' ) );
		}
		$cards = '';
		foreach ( array_slice( $marked, 0, max( 1, min( 24, absint( $o['count'] ) ?: 6 ) ) ) as $i => $d ) {
			$cards .= self::card( $d, $i );
		}
		return self::box( $menu, 'wf-products wf-featured', '<ul class="' . ( 'list' === $o['layout'] ? 'wf-list' : 'wf-grid' ) . '" role="list" data-wf-products>' . $cards . '</ul>', ' aria-label="' . esc_attr__( 'Featured dishes', 'bitevio-online-ordering' ) . '"', 'section' );
	}

	/**
	 * Deal of the day with a countdown. The old price is the dish's real price. Hidden by the browser when the
	 * deal ends (also on a cached page).
	 *
	 * @param array $a Options.
	 * @return string HTML.
	 */
	public static function deal( $a ) {
		$menu = WebFymt_Api::menu();
		if ( ! $menu ) {
			return WebFymt_Render::unavailable();
		}
		$deal  = isset( $menu['deal'] ) && is_array( $menu['deal'] ) ? $menu['deal'] : null;
		$until = $deal ? strtotime( (string) $deal['until'] ) : 0;
		if ( ! $deal || $until <= time() ) {
			return WebFymt_Render::editor_note( __( 'bitevio: no deal of the day is running, so this widget is hidden. Start one in your bitevio dashboard (bitevio app page). (Only editors see this note.)', 'bitevio-online-ordering' ) );
		}
		$o     = self::options( 'deal', $a );
		$title = '' !== trim( $o['title'] ) ? $o['title'] : __( 'Deal of the day', 'bitevio-online-ordering' );
		$src   = (string) ( $deal['photo']['large'] ?? '' ) ?: (string) ( $deal['photo']['small'] ?? '' );
		$photo = '' !== $src ? '<img class="wf-photo" src="' . esc_url( $src ) . '" alt="" width="720" height="540" loading="lazy" decoding="async">' : '';
		/* translators: %s: time left, e.g. 2:14:09 */
		$left  = __( 'Ends in %s', 'bitevio-online-ordering' );
		$inner = ( '' !== $photo ? '<span class="wf-media">' . $photo . '</span>' : '' )
			. '<div class="wf-body"><div class="wf-kicker">' . self::icon( 'bolt' ) . esc_html( $title ) . '</div><h3 class="wf-name">' . esc_html( (string) $deal['name'] ) . '</h3>'
			. '<div class="wf-price"><s class="wf-was"><span class="screen-reader-text">' . esc_html__( 'Usual price', 'bitevio-online-ordering' ) . ' </span>' . esc_html( $deal['was']['formatted'] ) . '</s> <span class="wf-now">' . esc_html( $deal['price']['formatted'] ) . '</span></div>'
			. '<div class="wf-countdown" data-wf-countdown="' . esc_attr( gmdate( 'c', $until ) ) . '" data-wf-text="' . esc_attr( $left ) . '" aria-live="off">' . self::icon( 'clock' ) . '<span>' . esc_html( sprintf( $left, gmdate( 'G:i', max( 0, $until - time() ) ) ) ) . '</span></div>'
			. '<a class="wf-btn" href="' . esc_url( (string) $deal['orderUrl'] ) . '" data-webfymt-order data-dish="' . esc_attr( (string) $deal['dishId'] ) . '" data-wf-label>' . esc_html__( 'Order', 'bitevio-online-ordering' ) . '</a></div>';
		return self::box( $menu, 'wf-deal', $inner, ' data-wf-until="' . esc_attr( gmdate( 'c', $until ) ) . '" aria-label="' . esc_attr( $title ) . '"', 'section' );
	}

	/**
	 * Category list: tiles (with the category photo) or chips. A click filters the Category products widget on the
	 * same page; without one, it opens the menu at that category.
	 *
	 * @param array $a Options.
	 * @return string HTML.
	 */
	public static function category_list( $a ) {
		$menu = WebFymt_Api::menu();
		if ( ! $menu ) {
			return WebFymt_Render::unavailable();
		}
		$o     = self::options( 'category_list', $a );
		$chips = 'chips' === $o['style'];
		$base  = WebFymt_Design::menu_url();
		$items = '';
		foreach ( (array) ( $menu['categories'] ?? array() ) as $c ) {
			if ( empty( $c['dishes'] ) ) {
				continue;
			}
			$href   = '' !== $base ? $base . '#' . rawurlencode( (string) $c['id'] ) : (string) $menu['restaurant']['orderingUrl'];
			$img    = ! $chips && ! empty( $c['photo']['small'] ) ? '<img src="' . esc_url( $c['photo']['small'] ) . '" alt="" width="160" height="160" loading="lazy" decoding="async">' : '';
			$items .= '<li><a class="wf-cat" href="' . esc_url( $href ) . '" data-wf-cat="' . esc_attr( (string) $c['id'] ) . '">' . $img . '<span>' . esc_html( (string) $c['name'] ) . '</span></a></li>';
		}
		if ( '' === $items ) {
			return WebFymt_Render::unavailable();
		}
		$all = '<li><a class="wf-cat is-on" href="' . esc_url( '' !== $base ? $base : (string) $menu['restaurant']['orderingUrl'] ) . '" data-wf-cat="">' . '<span>' . esc_html__( 'All', 'bitevio-online-ordering' ) . '</span></a></li>';
		return self::box( $menu, 'wf-cats ' . ( $chips ? 'wf-chips' : 'wf-tiles' ), '<ul role="list">' . ( $chips ? $all : '' ) . $items . '</ul>', ' aria-label="' . esc_attr__( 'Categories', 'bitevio-online-ordering' ) . '"', 'nav' );
	}

	/**
	 * Dish search: a search box; the matching dishes show right under it (all dishes are in the page, so it works
	 * without asking bitevio again).
	 *
	 * @param array $a Options.
	 * @return string HTML.
	 */
	public static function search( $a ) {
		$menu = WebFymt_Api::menu();
		if ( ! $menu ) {
			return WebFymt_Render::unavailable();
		}
		$o     = self::options( 'search', $a );
		$id    = 'wf-search-' . wp_unique_id();
		$hint  = '' !== trim( $o['placeholder'] ) ? $o['placeholder'] : __( 'Search the menu', 'bitevio-online-ordering' );
		$cards = '';
		foreach ( self::all_dishes( $menu ) as $i => $d ) {
			$cards .= self::card( $d, $i );
		}
		/* translators: %s: what the visitor typed */
		$none  = __( 'Nothing found for "%s".', 'bitevio-online-ordering' );
		$inner = '<form class="wf-search-form" role="search" onsubmit="return false"><label class="screen-reader-text" for="' . esc_attr( $id ) . '">' . esc_html( $hint ) . '</label>'
			. self::icon( 'search' ) . '<input id="' . esc_attr( $id ) . '" type="search" autocomplete="off" placeholder="' . esc_attr( $hint ) . '" data-wf-q></form>'
			. '<div class="wf-none" role="status" hidden data-wf-none="' . esc_attr( $none ) . '"></div>'
			. '<ul class="wf-list" role="list" hidden data-wf-results data-wf-products>' . $cards . '</ul>';
		return self::box( $menu, 'wf-search', $inner, ' role="search"' );
	}

	/**
	 * Open now badge: "Open now · until 22:00" or "Closed · opens 11:30", worked out in the visitor's browser from
	 * the opening hours (so it is right on a cached page too).
	 *
	 * @param array $a Options.
	 * @return string HTML.
	 */
	public static function open_badge( $a ) {
		$menu = WebFymt_Api::menu();
		if ( ! $menu ) {
			return WebFymt_Render::unavailable();
		}
		$open  = ! empty( $menu['status']['open'] );
		$hours = array(
			'tz'     => (string) ( $menu['hours']['timeZone'] ?? 'UTC' ),
			'clock'  => (string) ( $menu['hours']['clock'] ?? '24h' ),
			'week'   => array_map(
				function ( $d ) {
					return array_map( function ( $r ) { return array( (string) $r['opens'], (string) $r['closes'] ); }, (array) ( $d['ranges'] ?? array() ) );
				},
				(array) ( $menu['hours']['week'] ?? array() )
			),
			'closed' => array_map( function ( $c ) { return array( (string) $c['start'], (string) $c['end'] ); }, (array) ( $menu['hours']['closedDays'] ?? array() ) ),
		);
		$words = array(
			/* translators: %s: closing time */
			'open'   => __( 'Open now · until %s', 'bitevio-online-ordering' ),
			'open24' => __( 'Open now', 'bitevio-online-ordering' ),
			/* translators: %s: opening time */
			'today'  => __( 'Closed · opens at %s', 'bitevio-online-ordering' ),
			/* translators: 1: day, 2: opening time */
			'later'  => __( 'Closed · opens %1$s at %2$s', 'bitevio-online-ordering' ),
			'closed' => __( 'Closed', 'bitevio-online-ordering' ),
		);
		$inner = '<span class="webfymt-dot" aria-hidden="true"></span><span data-wf-status>' . esc_html( (string) ( $menu['status']['text'] ?? '' ) ) . '</span>';
		// A div, not a paragraph: WordPress puts a shortcode on its own line inside a paragraph already.
		return self::box( $menu, 'wf-open ' . ( $open ? 'is-open' : 'is-closed' ), $inner, ' role="status" data-wf-hours="' . esc_attr( wp_json_encode( $hours ) ) . '" data-wf-words="' . esc_attr( wp_json_encode( $words ) ) . '" lang="' . esc_attr( get_bloginfo( 'language' ) ) . '"' );
	}

	/**
	 * Floating cart: follows the visitor; shows the real basket of the ordering window (count and total) and
	 * opens it. Hidden while empty, unless chosen otherwise.
	 *
	 * @param array $a Options.
	 * @return string HTML.
	 */
	public static function floating_cart( $a ) {
		$menu = WebFymt_Api::menu();
		if ( ! $menu ) {
			return WebFymt_Render::unavailable();
		}
		$o     = self::options( 'floating_cart', $a );
		$label = __( 'Your order', 'bitevio-online-ordering' );
		$side  = 'start' === $o['position'] ? 'wf-at-start' : 'wf-at-end';
		$inner = '<a class="wf-cart-btn" href="' . esc_url( (string) $menu['restaurant']['orderingUrl'] ) . '" data-webfymt-order aria-label="' . esc_attr( $label ) . '">' . self::icon( 'cart' )
			. '<span class="wf-count" data-wf-count>0</span><span class="wf-total" data-wf-total data-label="' . esc_attr( $label ) . '">' . esc_html( $label ) . '</span></a>';
		return self::box( $menu, 'wf-cart ' . $side . ( 'show' === $o['empty'] ? ' wf-keep' : ' is-empty' ), $inner, ' data-wf-cart' );
	}

	/**
	 * Reviews: only real ratings that guests agreed to share, as an average from 5 ratings on (R6). Guests so far
	 * were told "Only the restaurant sees it", so until bitevio may show them this widget shows nothing to visitors.
	 *
	 * @param array $a Options.
	 * @return string HTML.
	 */
	public static function reviews( $a ) {
		$menu = WebFymt_Api::menu();
		if ( ! $menu ) {
			return WebFymt_Render::unavailable();
		}
		$r = isset( $menu['rating'] ) && is_array( $menu['rating'] ) ? $menu['rating'] : null;
		if ( ! $r || (int) ( $r['count'] ?? 0 ) < 5 || ! is_numeric( $r['average'] ?? null ) ) {
			return WebFymt_Render::editor_note( __( 'bitevio: star ratings are not shown here yet. Guests were told that only you see their stars, so only ratings that guests agreed to share are shown, from 5 ratings on. Nothing is ever made up. (Only editors see this note.)', 'bitevio-online-ordering' ) );
		}
		$avg   = max( 1, min( 5, (float) $r['average'] ) );
		$stars = '';
		for ( $i = 1; $i <= 5; $i++ ) {
			$stars .= '<span class="wf-star' . ( $avg >= $i - 0.25 ? ' is-on' : '' ) . '" aria-hidden="true">★</span>';
		}
		/* translators: 1: average stars, e.g. 4.6, 2: number of ratings */
		$text = sprintf( __( '%1$s out of 5 from %2$d ratings', 'bitevio-online-ordering' ), number_format_i18n( $avg, 1 ), (int) $r['count'] );
		return self::box( $menu, 'wf-reviews', '<div class="wf-stars">' . $stars . '<span>' . esc_html( $text ) . '</span></div>' );
	}

	/**
	 * App download buttons: only the store links the owner typed on the plugin's Look page.
	 *
	 * @param array $a Options.
	 * @return string HTML.
	 */
	public static function app_buttons( $a ) {
		$links = self::store_links();
		if ( ! $links ) {
			return WebFymt_Render::editor_note( __( 'bitevio: type your app\'s store links on the Look page of this plugin to show the download buttons. (Only editors see this note.)', 'bitevio-online-ordering' ) );
		}
		$o    = self::options( 'app_buttons', $a );
		$out  = '';
		$name = array(
			'android' => array( __( 'Get it on Google Play', 'bitevio-online-ordering' ), '<path d="M5 3.5v17l9.5-8.5z"/><path d="M5 3.5l12 7-2.5 2M5 20.5l12-7"/>' ),
			'ios'     => array( __( 'Download on the App Store', 'bitevio-online-ordering' ), '<path d="M16 3c-1 .1-2.3.8-3 1.7-.7.8-1.2 2-1 3.1 1.1 0 2.3-.7 3-1.6.7-.9 1.1-2 1-3.2zM19.5 16.6c-.6 1.3-.9 1.9-1.6 3-1 1.6-2.5 3.5-4.3 3.5-1.6 0-2-1-4.2-1s-2.6 1-4.2 1C3.4 23.1 2 21.3 1 19.8-1.6 15.6.4 9 3.7 9c1.6 0 2.7 1 4.1 1s2.2-1 4.2-1c1.4 0 2.9.8 3.9 2.1-3.4 1.9-2.9 6.7.6 8z"/>' ),
		);
		foreach ( $links as $store => $url ) {
			$out .= '<li><a class="wf-store" href="' . esc_url( $url ) . '" target="_blank" rel="noopener"><svg class="webfymt-i" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . $name[ $store ][1] . '</svg><span>' . esc_html( $name[ $store ][0] ) . '</span><span class="screen-reader-text"> ' . esc_html__( '(opens in a new tab)', 'bitevio-online-ordering' ) . '</span></a></li>';
		}
		WebFymt_Assets::need( false );
		WebFymt_Assets::need_widgets();
		return '<ul class="' . WebFymt_Render::classes( 'wf-w wf-stores wf-align-' . ( in_array( $o['align'], array( 'start', 'center', 'end' ), true ) ? $o['align'] : 'start' ) ) . '" role="list">' . $out . '</ul>';
	}

	/**
	 * The store links typed on the Look page: Google Play (play.google.com) and the App Store (apps.apple.com) only.
	 *
	 * @return array store => url
	 */
	public static function store_links() {
		$d   = get_option( WebFymt_Design::OPTION, array() );
		$out = array();
		foreach ( array( 'android' => 'play.google.com', 'ios' => 'apps.apple.com' ) as $store => $host ) {
			$url = isset( $d[ 'store_' . $store ] ) ? esc_url_raw( (string) $d[ 'store_' . $store ] ) : '';
			if ( '' !== $url && 'https' === wp_parse_url( $url, PHP_URL_SCHEME ) && wp_parse_url( $url, PHP_URL_HOST ) === $host ) {
				$out[ $store ] = $url;
			}
		}
		return $out;
	}
}
