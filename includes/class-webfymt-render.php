<?php
/**
 * Turns the menu into real HTML (readable by search engines) for blocks, shortcodes and Elementor
 * widgets: the top of the menu page (hero and facts), round category photos, popular dishes,
 * each category as rows or cards, opening hours with delivery details, the order button, and the
 * announcement bar.
 *
 * @package WebFymt_Online_Ordering
 */

defined( 'ABSPATH' ) || exit;

/**
 * HTML for the menu, selected dishes, order button, opening hours, banner and bar. Every value
 * from the menu is escaped here.
 */
class WebFymt_Render {
	use WebFymt_V3;

	/**
	 * Structured data is printed once per page.
	 *
	 * @var bool
	 */
	private static $schema_done = false;

	/**
	 * Small line icons used on the site (fixed strings).
	 */
	const ICONS = array(
		'arrow'  => '<path d="M5 12h14M13 6l6 6-6 6"/>',
		'plus'   => '<path d="M12 5v14M5 12h14"/>',
		'truck'  => '<path d="M3 6h11v10H3zM14 10h4l3 3v3h-7"/><circle cx="7" cy="17.5" r="1.8"/><circle cx="17" cy="17.5" r="1.8"/>',
		'bag'    => '<path d="M5 8h14l-1 12H6zM9 8V6a3 3 0 016 0v2"/>',
		'shield' => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="M8.5 12l2.5 2.5 4.5-5"/>',
		'clock'  => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
		'money'  => '<rect x="3" y="6" width="18" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/><path d="M6.5 9.5v.01M17.5 14.5v.01"/>',
		'gift'   => '<rect x="3" y="8" width="18" height="5" rx="1"/><path d="M5 13v8h14v-8M12 8v13M12 8S10.5 3 8 4s0 4 4 4zM12 8s1.5-5 4-4 0 4-4 4z"/>',
		'leaf'   => '<path d="M5 19c0-8 5-13 14-14-1 9-6 14-14 14zM5 19l7-7"/>',
		'fire'   => '<path d="M12 21a6 6 0 006-6c0-4-3-6-4-10-2 2-3 4-3 6-1-1-2-2-2-3-2 2-3 4-3 7a6 6 0 006 6z"/>',
		'star'   => '<path d="M12 4l2.4 5 5.4.6-4 3.7 1.1 5.4L12 16l-4.9 2.7 1.1-5.4-4-3.7 5.4-.6z"/>',
		'pin'    => '<path d="M12 21s7-6.2 7-11.5A7 7 0 005 9.5C5 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>',
		'plate'  => '<circle cx="12" cy="12" r="8"/><circle cx="12" cy="12" r="4.5"/>',
		'cal'    => '<rect x="4" y="5" width="16" height="15" rx="2"/><path d="M4 10h16M9 3v4M15 3v4"/>',
	);

	/**
	 * An inline icon.
	 *
	 * @param string $name Icon name.
	 * @return string Safe HTML.
	 */
	public static function icon( $name ) {
		// The arrow points the reading way: on right-to-left sites (Arabic) the stylesheet mirrors it.
		return '<svg class="webfymt-i' . ( 'arrow' === $name ? ' webfymt-i-arrow' : '' ) . '" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . ( self::ICONS[ $name ] ?? self::ICONS['star'] ) . '</svg>';
	}

	/**
	 * Style variables on the outer element (colour, roundness, columns).
	 *
	 * @param array $menu Menu.
	 * @return string Escaped style attribute value.
	 */
	public static function style( $menu ) {
		$s = WebFymt_Settings::get();
		// RUN PLUGIN W1: a block's own Style choices (colour, text colour, roundness) win over the settings.
		list( $base, $deep, $tint ) = isset( self::$look['color'] ) ? WebFymt_Settings::COLORS[ self::$look['color'] ] : WebFymt_Settings::colors( $menu );
		$radius = self::$look['radius'] ?? (int) $s['radius'];
		$ink    = isset( self::$look['text_color'] ) ? '--wf-ink:' . self::$look['text_color'] . ';' : '';
		return esc_attr( sprintf( '--webfymt-accent:%s;--webfymt-accent-deep:%s;--webfymt-accent-tint:%s;--webfymt-radius:%dpx;', $base, $deep, $tint, (int) $radius ) . $ink );
	}

	/**
	 * Classes on the outer element.
	 *
	 * @param string $extra Extra classes.
	 * @return string
	 */
	public static function classes( $extra ) {
		$s = WebFymt_Settings::get();
		// Each choice on the Look and Menu pages is one class (all styled in webfymt.css).
		$design = sprintf(
			' webfymt-preset-%s webfymt-cards-%s webfymt-btn-%s webfymt-scheme-%s webfymt-photo-%s webfymt-shape-%s',
			$s['preset'],
			$s['card_style'],
			$s['button_style'],
			$s['scheme'],
			self::setting( 'photo_size' ),
			$s['photo_shape']
		);
		return esc_attr( 'webfymt ' . $extra . ( 'webfymt' === self::setting( 'font' ) ? ' webfymt-font' : '' ) . $design );
	}

	/**
	 * What to show when nothing can be shown. Editors see why; visitors see nothing.
	 *
	 * @return string
	 */
	public static function unavailable() {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return '';
		}
		$link = admin_url( 'admin.php?page=webfymt' );
		return '<div class="webfymt webfymt-notice" role="note">' . sprintf(
			/* translators: %s: link to the plugin settings page */
			esc_html__( 'bitevio: connect your restaurant first, or check the connection in %s. (Only editors see this note.)', 'bitevio-online-ordering' ),
			'<a href="' . esc_url( $link ) . '">' . esc_html__( 'the bitevio settings', 'bitevio-online-ordering' ) . '</a>'
		) . '</div>';
	}

	/* ---------- Data helpers (also used by the admin pages) ---------- */

	/**
	 * Every dish, in menu order.
	 *
	 * @param array $menu Menu.
	 * @return array
	 */
	public static function all_dishes( $menu ) {
		$out = array();
		foreach ( $menu['categories'] as $cat ) {
			foreach ( $cat['dishes'] as $d ) {
				$out[] = $d;
			}
		}
		return $out;
	}

	/**
	 * Up to $n dish photo addresses (small), popular dishes first.
	 *
	 * @param array $menu Menu.
	 * @param int   $n    How many.
	 * @param bool  $large Large photos.
	 * @return string[]
	 */
	public static function photos( $menu, $n, $large = false ) {
		$out  = array();
		$size = $large ? 'large' : 'small';
		foreach ( array_merge( self::popular( $menu, 50 ), self::all_dishes( $menu ) ) as $d ) {
			if ( ! empty( $d['photo'][ $size ] ) && ! in_array( $d['photo'][ $size ], $out, true ) ) {
				$out[] = $d['photo'][ $size ];
			}
			if ( count( $out ) >= $n ) {
				break;
			}
		}
		return $out;
	}

	/**
	 * The popular dishes: the ones chosen under Menu on your site, else the ones the restaurant
	 * marked "Popular" in bitevio, else dishes with a photo. Sold-out dishes are left out.
	 *
	 * @param array $menu Menu.
	 * @param int   $n    At most this many.
	 * @return array Dishes.
	 */
	public static function popular( $menu, $n = 4 ) {
		$all  = array_values(
			array_filter(
				self::all_dishes( $menu ),
				function ( $d ) {
					return empty( $d['soldOut'] );
				}
			)
		);
		$by   = array();
		foreach ( $all as $d ) {
			$by[ $d['id'] ] = $d;
		}
		$out = array();
		foreach ( WebFymt_Settings::get()['featured'] as $id ) {
			if ( isset( $by[ $id ] ) ) {
				$out[ $id ] = $by[ $id ];
			}
		}
		if ( ! $out ) {
			foreach ( $all as $d ) {
				foreach ( (array) ( $d['labels'] ?? array() ) as $l ) {
					if ( 'popular' === ( $l['code'] ?? '' ) ) {
						$out[ $d['id'] ] = $d;
					}
				}
			}
		}
		if ( ! $out ) {
			foreach ( $all as $d ) {
				if ( ! empty( $d['photo']['small'] ) ) {
					$out[ $d['id'] ] = $d;
				}
			}
		}
		if ( ! $out ) {
			foreach ( $all as $d ) {
				$out[ $d['id'] ] = $d;
			}
		}
		return array_slice( array_values( $out ), 0, max( 1, (int) $n ) );
	}

	/**
	 * A dish by its name (for the best sellers), or null.
	 *
	 * @param array  $menu Menu.
	 * @param string $name Dish name.
	 * @return array|null
	 */
	public static function find_dish( $menu, $name ) {
		foreach ( self::all_dishes( $menu ) as $d ) {
			if ( 0 === strcasecmp( $d['name'], $name ) ) {
				return $d;
			}
		}
		return null;
	}

	/**
	 * How many dishes have no photo.
	 *
	 * @param array $menu Menu.
	 * @return int
	 */
	public static function dishes_without_photo( $menu ) {
		$n = 0;
		foreach ( self::all_dishes( $menu ) as $d ) {
			$n += empty( $d['photo']['small'] ) ? 1 : 0;
		}
		return $n;
	}

	/**
	 * Today's opening times, e.g. "Open 12:00 – 23:00" or "Closed today".
	 *
	 * @param array $menu Menu.
	 * @return string Plain text.
	 */
	public static function today_text( $menu ) {
		$today = (int) wp_date( 'N', time(), self::tz( $menu ) );
		foreach ( $menu['hours']['week'] ?? array() as $day ) {
			if ( (int) $day['weekday'] === $today && ! empty( $day['ranges'] ) ) {
				/* translators: %s: opening times, e.g. "12:00 – 23:00" */
				return sprintf( __( 'Open %s', 'bitevio-online-ordering' ), self::ranges_text( $day['ranges'], $menu ) );
			}
		}
		return __( 'Closed today', 'bitevio-online-ordering' );
	}

	/**
	 * "12:00 – 15:00, 18:00 – 23:00" or "Open all day".
	 *
	 * @param array $ranges Ranges.
	 * @param array $menu   Menu.
	 * @return string
	 */
	private static function ranges_text( $ranges, $menu ) {
		$times = array();
		foreach ( $ranges as $r ) {
			$times[] = ( '00:00' === $r['opens'] && '00:00' === $r['closes'] )
				? __( 'Open all day', 'bitevio-online-ordering' )
				: self::clock( $r['opens'], $menu ) . ' – ' . self::clock( $r['closes'], $menu );
		}
		return implode( ', ', $times );
	}

	/**
	 * Pickup and delivery facts from the menu (bitevio 2026-11-21 and later; empty otherwise).
	 *
	 * @param array $menu Menu.
	 * @return array delivery_minutes, pickup_minutes, fee, free_from, minimum, later, delivery, pickup, title, line.
	 */
	public static function ordering_facts( $menu ) {
		$o   = isset( $menu['ordering'] ) && is_array( $menu['ordering'] ) ? $menu['ordering'] : array();
		$del = $o['delivery'] ?? array();
		$pk  = $o['pickup'] ?? array();
		$f   = array(
			'delivery'         => ! empty( $del['available'] ),
			'pickup'           => ! empty( $pk['available'] ),
			'delivery_minutes' => '',
			'pickup_minutes'   => ! empty( $pk['available'] ) && ! empty( $pk['minutes'] ) ? (int) $pk['minutes'] : 0,
			'fee'              => '',
			'free_from'        => (string) ( $del['freeFrom']['formatted'] ?? '' ),
			'minimum'          => (string) ( $del['minimumOrder']['formatted'] ?? '' ),
			'later'            => ! empty( $o['later'] ),
			'curbside'         => ! empty( $o['curbside'] ),
		);
		if ( ! empty( $del['minutes']['from'] ) ) {
			$from                  = (int) $del['minutes']['from'];
			$to                    = (int) ( $del['minutes']['to'] ?? $from );
			/* translators: 1: shortest, 2: longest delivery time in minutes */
			$f['delivery_minutes'] = $from === $to ? sprintf( __( '%d min', 'bitevio-online-ordering' ), $from ) : sprintf( __( '%1$d–%2$d min', 'bitevio-online-ordering' ), $from, $to );
		}
		if ( ! empty( $del['fee']['from']['formatted'] ) ) {
			$a        = (string) $del['fee']['from']['formatted'];
			$b        = (string) ( $del['fee']['to']['formatted'] ?? $a );
			$f['fee'] = $a === $b ? $a : $a . ' – ' . $b;
		}
		$f['title'] = $f['delivery'] && $f['pickup'] ? __( 'Delivery and pickup', 'bitevio-online-ordering' ) : ( $f['delivery'] ? __( 'Delivery', 'bitevio-online-ordering' ) : ( $f['pickup'] ? __( 'Pickup', 'bitevio-online-ordering' ) : '' ) );
		/* translators: %s: delivery time, e.g. "30–40 min" */
		$f['line'] = '' !== $f['delivery_minutes'] ? sprintf( __( 'Delivery %s', 'bitevio-online-ordering' ), $f['delivery_minutes'] ) : ( $f['pickup_minutes'] ? sprintf( /* translators: %d: minutes */ __( 'Ready in about %d min', 'bitevio-online-ordering' ), $f['pickup_minutes'] ) : '' );
		return $f;
	}

	/* ---------- Menu and selected dishes ---------- */

	/**
	 * Normalises block/shortcode options. Layout "default" (or none) and columns left empty use the
	 * Menu on your site page; its "show" switches apply on top of every block and shortcode.
	 *
	 * @param array $a Raw options.
	 * @return array
	 */
	public static function menu_options( $a ) {
		$s    = WebFymt_Settings::get();
		$bool = function ( $v, $default ) {
			if ( is_bool( $v ) ) {
				return $v;
			}
			if ( null === $v || '' === $v ) {
				return $default;
			}
			return in_array( strtolower( (string) $v ), array( '1', 'yes', 'true', 'on' ), true );
		};
		$list = function ( $v ) {
			if ( is_array( $v ) ) {
				$v = implode( ',', $v );
			}
			return array_values( array_filter( array_map( 'trim', explode( ',', (string) $v ) ), 'strlen' ) );
		};
		$own  = isset( $a['layout'] ) && in_array( $a['layout'], array( 'grid', 'list' ), true );
		return array(
			'layout'       => $own ? $a['layout'] : $s['layout'],
			'columns'      => $own && isset( $a['columns'] ) && '' !== $a['columns'] ? max( 1, min( 4, absint( $a['columns'] ) ) ) : (int) $s['columns'],
			'photos'       => $bool( $a['photos'] ?? null, true ) && 'none' !== self::setting( 'photo_size' ),
			'descriptions' => $bool( $a['descriptions'] ?? null, true ) && $s['show_desc'],
			'headings'     => $bool( $a['headings'] ?? null, true ),
			'categories'   => $list( $a['categories'] ?? '' ),
			'dishes'       => $list( $a['dishes'] ?? '' ),
			'popular'      => $bool( $a['popular'] ?? null, false ),
			'count'        => isset( $a['count'] ) && '' !== $a['count'] ? max( 1, min( 12, absint( $a['count'] ) ) ) : 6,
			'schema'       => $bool( $a['schema'] ?? null, true ) && $s['schema'],
			'allergens'    => (bool) $s['show_allergens'],
			'prices'       => (bool) $s['show_prices'],
			'sold_out'     => (bool) $s['show_sold_out'],
			'clicks'       => (bool) $s['dish_clicks'],
		);
	}

	/**
	 * Does a category match the chosen ones (by id or by name, any case)?
	 *
	 * @param array    $cat    Category.
	 * @param string[] $chosen Ids or names.
	 * @return bool
	 */
	private static function category_chosen( $cat, $chosen ) {
		if ( empty( $chosen ) ) {
			return true;
		}
		foreach ( $chosen as $c ) {
			if ( $c === $cat['id'] || 0 === strcasecmp( $c, $cat['name'] ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * The categories in the order chosen under Menu on your site (the rest keep bitevio's order,
	 * after the chosen ones). Hidden categories are left out unless a block asks for them by name.
	 *
	 * @param array $categories Categories from the API.
	 * @param bool  $full       Showing the whole menu (hidden categories are left out).
	 * @return array
	 */
	public static function arranged( $categories, $full ) {
		$s     = WebFymt_Settings::get();
		$order = array_flip( $s['cat_order'] );
		$rank  = array();
		foreach ( array_values( $categories ) as $i => $cat ) {
			$rank[ $cat['id'] ] = isset( $order[ $cat['id'] ] ) ? $order[ $cat['id'] ] : 1000 + $i;
		}
		usort(
			$categories,
			function ( $a, $b ) use ( $rank ) {
				return $rank[ $a['id'] ] - $rank[ $b['id'] ];
			}
		);
		if ( $full ) {
			$categories = array_values(
				array_filter(
					$categories,
					function ( $cat ) use ( $s ) {
						return ! in_array( $cat['id'], $s['cat_hidden'], true );
					}
				)
			);
		}
		return $categories;
	}

	/**
	 * A section heading: a short handwritten line, the heading (words between *stars* in the
	 * accent colour), and an optional link on the right.
	 *
	 * @param string $hand    Handwritten line (plain text) or ''.
	 * @param string $title   Heading (plain text, *stars* allowed).
	 * @param string $link    Link HTML (escaped) or ''.
	 * @param string $id      Heading id.
	 * @return string HTML.
	 */
	private static function head( $hand, $title, $link = '', $id = '' ) {
		return '<div class="webfymt-head"><div>' . ( '' !== $hand ? '<p class="webfymt-hand">' . esc_html( $hand ) . '</p>' : '' )
			. '<h2 class="webfymt-title"' . ( '' !== $id ? ' id="' . esc_attr( $id ) . '"' : '' ) . '>' . self::stars( $title ) . '</h2></div>' . $link . '</div>';
	}

	/**
	 * Escapes a text and turns *words* into the accent colour.
	 *
	 * @param string $text Plain text.
	 * @return string HTML.
	 */
	public static function stars( $text ) {
		return preg_replace( '/\*([^*]{1,80})\*/', '<em>$1</em>', esc_html( $text ) );
	}

	/**
	 * The full menu (round categories, popular dishes, every category), a few categories, chosen
	 * dishes, or the popular dishes only.
	 *
	 * @param array $atts Options (see menu_options).
	 * @return string HTML.
	 */
	public static function menu( $atts ) {
		$menu = WebFymt_Api::menu();
		if ( ! $menu ) {
			return self::unavailable();
		}
		WebFymt_Assets::need();
		$o = self::menu_options( $atts );

		if ( $o['popular'] ) {
			$items = '';
			foreach ( self::popular( $menu, $o['count'] ) as $d ) {
				$items .= self::card( $d, $o );
			}
			$head = $o['headings'] ? self::head( __( 'Guests love these', 'bitevio-online-ordering' ), __( 'Most *popular* dishes', 'bitevio-online-ordering' ), self::menu_link(), 'webfymt-popular-title' ) : '';
			return '<div class="' . self::classes( 'webfymt-menu webfymt-popular-only' ) . '" style="' . self::style( $menu ) . '--webfymt-columns:' . (int) min( 4, $o['count'] ) . ';">'
				. '<section class="webfymt-popular"' . ( $o['headings'] ? ' aria-labelledby="webfymt-popular-title"' : '' ) . '>' . $head . '<ul class="webfymt-cards" role="list">' . $items . '</ul></section></div>';
		}

		$full       = empty( $o['categories'] ) && empty( $o['dishes'] );
		$categories = self::arranged( $menu['categories'], $full );

		// RUN MENU: categories as tabs (new default). "One long list" (category_layout="list") and
		// chosen dishes keep the menu of plugin 2.5 below.
		if ( empty( $o['dishes'] ) && 'list' !== self::category_layout( $atts ) ) {
			$chosen = array();
			foreach ( $categories as $cat ) {
				if ( self::category_chosen( $cat, $o['categories'] ) ) {
					$chosen[] = $cat;
				}
			}
			$html = self::menu3(
				$menu,
				$o,
				$chosen,
				array(
					'title'    => $full,
					'popular'  => $full,
					'headings' => $o['headings'],
					'full'     => self::full_width( $atts ),
					'columns'  => self::own_columns( $atts ),
				)
			);
			if ( '' === $html ) {
				return current_user_can( 'edit_posts' ) ? '<div class="webfymt webfymt-notice" role="note">' . esc_html__( 'bitevio: no dishes match these settings. (Only editors see this note.)', 'bitevio-online-ordering' ) . '</div>' : '';
			}
			return $html . ( $o['schema'] && $full ? self::schema( array_merge( $menu, array( 'categories' => $categories ) ) ) : '' );
		}
		$sections   = '';
		$shown      = array();
		foreach ( $categories as $cat ) {
			if ( ! self::category_chosen( $cat, $o['categories'] ) ) {
				continue;
			}
			$items = '';
			$count = 0;
			foreach ( $cat['dishes'] as $dish ) {
				if ( ! empty( $o['dishes'] ) && ! in_array( $dish['id'], $o['dishes'], true ) ) {
					continue;
				}
				if ( ! empty( $dish['soldOut'] ) && ! $o['sold_out'] ) {
					continue;
				}
				$items .= 'grid' === $o['layout'] ? self::card( $dish, $o ) : self::dish( $dish, $o );
				++$count;
			}
			if ( '' === $items ) {
				continue;
			}
			$shown[] = array( $cat, $count );
			$anchor  = 'webfymt-cat-' . sanitize_html_class( $cat['id'] );
			// Menus by time: outside its times the category is dimmed with "Available from 11:30"
			// (the text comes from bitevio in the visitor's language; the ordering page enforces it).
			$not_now   = isset( $cat['availability']['availableNow'] ) && false === $cat['availability']['availableNow'];
			$note      = $not_now && ! empty( $cat['availability']['text'] ) ? '<p class="webfymt-category-time">' . esc_html( (string) $cat['availability']['text'] ) . '</p>' : '';
			$title     = $o['headings'] ? self::head( '', $cat['name'], '', $anchor . '-title' ) : '';
			$list      = 'grid' === $o['layout'] ? 'webfymt-cards' : 'webfymt-dishes';
			$sections .= '<section id="' . esc_attr( $anchor ) . '" class="webfymt-category' . ( $not_now ? ' is-not-now' : '' ) . '"' . ( $o['headings'] ? ' aria-labelledby="' . esc_attr( $anchor ) . '-title"' : ' aria-label="' . esc_attr( $cat['name'] ) . '"' ) . '>' . $title . $note
				. '<ul class="' . $list . '" role="list">' . $items . '</ul></section>';
		}
		if ( '' === $sections ) {
			return current_user_can( 'edit_posts' ) ? '<div class="webfymt webfymt-notice" role="note">' . esc_html__( 'bitevio: no dishes match these settings. (Only editors see this note.)', 'bitevio-online-ordering' ) . '</div>' : '';
		}

		// On the whole menu: round category photos and the popular dishes first.
		$top = '';
		if ( $full && $o['headings'] ) {
			if ( count( $shown ) > 1 ) {
				$cats = '';
				foreach ( $shown as $i => $c ) {
					$photo = ! empty( $c[0]['photo']['small'] ) ? $c[0]['photo']['small'] : '';
					foreach ( $c[0]['dishes'] as $d ) {
						if ( '' === $photo && ! empty( $d['photo']['small'] ) ) {
							$photo = $d['photo']['small'];
						}
					}
					$img = '' !== $photo && $o['photos'] ? '<img src="' . esc_url( $photo ) . '" alt="" width="104" height="104" loading="lazy" decoding="async">' : '<span class="webfymt-noimg" aria-hidden="true">' . esc_html( mb_strtoupper( mb_substr( trim( $c[0]['name'] ), 0, 1 ) ) ) . '</span>';
					/* translators: %d: number of dishes */
					$cats .= '<li><a class="webfymt-cat' . ( 0 === $i ? ' is-first' : '' ) . '" href="#webfymt-cat-' . esc_attr( sanitize_html_class( $c[0]['id'] ) ) . '"><span class="webfymt-cat-photo">' . $img . '</span><span class="webfymt-cat-name">' . esc_html( $c[0]['name'] ) . '</span><small>' . esc_html( sprintf( _n( '%d dish', '%d dishes', $c[1], 'bitevio-online-ordering' ), $c[1] ) ) . '</small></a></li>';
				}
				$top .= '<section class="webfymt-browse" aria-labelledby="webfymt-browse-title">' . self::head( __( 'What are you craving?', 'bitevio-online-ordering' ), __( 'Browse the menu', 'bitevio-online-ordering' ), '', 'webfymt-browse-title' ) . '<ul class="webfymt-cats" role="list">' . $cats . '</ul></section>';
			}
			$pop = '';
			foreach ( self::popular( $menu, 4 ) as $d ) {
				if ( ! empty( $d['photo']['small'] ) || WebFymt_Settings::get()['featured'] ) {
					$pop .= self::card( $d, $o );
				}
			}
			if ( '' !== $pop ) {
				$top .= '<section class="webfymt-popular" aria-labelledby="webfymt-popular-title">' . self::head( __( 'Guests love these', 'bitevio-online-ordering' ), __( 'Most *popular* dishes', 'bitevio-online-ordering' ), '', 'webfymt-popular-title' ) . '<ul class="webfymt-cards" role="list">' . $pop . '</ul></section>';
			}
		}

		// The restaurant's offers that are on right now (from bitevio; none = nothing is shown).
		$top = self::offers_html( $menu ) . $top;

		$status = empty( $menu['status']['open'] )
			? '<p class="webfymt-closed-note" role="status">' . esc_html( self::status_text( $menu ) ) . ' ' . esc_html__( 'You can look at the menu now and order when we are open.', 'bitevio-online-ordering' ) . '</p>'
			: '';
		$schema = $o['schema'] && $full ? self::schema( array_merge( $menu, array( 'categories' => $categories ) ) ) : '';
		$cols   = 'grid' === $o['layout'] ? (int) $o['columns'] : min( 2, (int) $o['columns'] );

		return '<div id="webfymt-menu" class="' . self::classes( 'webfymt-menu webfymt-layout-' . $o['layout'] ) . '" style="' . self::style( $menu ) . '--webfymt-columns:' . (int) max( 1, $cols ) . ';">'
			. $status . $top . $sections . '</div>' . $schema;
	}

	/**
	 * RUN MENU T4: "tabs" (new default) or "list" (one long list, the menu of plugin 2.5).
	 *
	 * @param array $a Options.
	 * @return string
	 */
	public static function category_layout( $a ) {
		$v = (string) ( $a['categoryLayout'] ?? ( $a['category_layout'] ?? '' ) );
		return 'list' === strtolower( $v ) ? 'list' : 'tabs';
	}

	/**
	 * Columns chosen on the block itself (0 = automatic: the cards fill the row).
	 *
	 * @param array $a Options.
	 * @return int
	 */
	private static function own_columns( $a ) {
		$own = isset( $a['layout'] ) && in_array( $a['layout'], array( 'grid', 'list' ), true );
		return $own && isset( $a['columns'] ) && '' !== $a['columns'] ? max( 1, min( 4, absint( $a['columns'] ) ) ) : 0;
	}

	/**
	 * The "Selected dishes" block and [bitevio_dishes]: a list of dishes (never tabs).
	 *
	 * @param array $atts Options (see menu_options).
	 * @return string HTML.
	 */
	public static function dishes( $atts ) {
		$atts                    = is_array( $atts ) ? $atts : array();
		$atts['category_layout'] = 'list';
		return self::menu( $atts );
	}

	/**
	 * "Full menu" link to the menu page (when the plugin made one and this is not it).
	 *
	 * @return string HTML or ''.
	 */
	private static function menu_link() {
		$page = WebFymt_Admin::created_page( 'menu' );
		if ( ! $page || get_queried_object_id() === $page->ID ) {
			return '';
		}
		return '<a class="webfymt-link" href="' . esc_url( get_permalink( $page ) ) . '">' . esc_html__( 'Full menu', 'bitevio-online-ordering' ) . self::icon( 'arrow' ) . '</a>';
	}

	/**
	 * The photo of a dish, or a neat placeholder with its first letter.
	 *
	 * @param array  $d    Dish.
	 * @param array  $o    Options.
	 * @param string $size small or large.
	 * @return string HTML.
	 */
	public static function dish_photo( $d, $o, $size = 'small' ) {
		if ( ! $o['photos'] ) {
			return '';
		}
		if ( ! empty( $d['photo'][ $size ] ) ) {
			return '<img class="webfymt-dish-photo" src="' . esc_url( $d['photo'][ $size ] ) . '" alt="" width="360" height="360" loading="lazy" decoding="async">';
		}
		return '<span class="webfymt-dish-photo webfymt-noimg" aria-hidden="true">' . self::icon( 'plate' ) . '<b>' . esc_html( mb_strtoupper( mb_substr( trim( $d['name'] ), 0, 1 ) ) ) . '</b></span>';
	}

	/**
	 * Text parts of a dish: name, description, labels, price, allergens, sold-out extras.
	 *
	 * @param array $d Dish.
	 * @param array $o Options.
	 * @return array array( name, description, labels, price, allergens, extras )
	 */
	public static function dish_parts( $d, $o ) {
		$sold = ! empty( $d['soldOut'] );
		$desc = $sold ? self::sold_out_text( $d ) : ( $o['descriptions'] ? (string) $d['description'] : '' );
		$gone = array();
		foreach ( (array) ( $d['extras'] ?? array() ) as $g ) {
			foreach ( (array) ( $g['options'] ?? array() ) as $opt ) {
				if ( ! empty( $opt['soldOut'] ) && isset( $opt['name'] ) ) {
					$gone[] = (string) $opt['name'];
				}
			}
		}
		return array(
			'<span class="webfymt-dish-name">' . esc_html( $d['name'] ) . '</span>',
			'' !== $desc ? '<span class="webfymt-dish-desc">' . esc_html( $desc ) . '</span>' : '',
			self::labels( $d ),
			$o['prices'] ? self::price_html( $d ) : '',
			( $o['allergens'] && ! empty( $d['allergens'] ) ) ? '<span class="webfymt-dish-allergens">' . esc_html( implode( ' · ', $d['allergens'] ) ) . '</span>' : '',
			/* translators: %s: list of sold-out options, e.g. "Large, Extra cheese" */
			( $gone && ! $sold ) ? '<span class="webfymt-dish-options-sold-out">' . esc_html( sprintf( __( 'Sold out: %s', 'bitevio-online-ordering' ), implode( ', ', $gone ) ) ) . '</span>' : '',
		);
	}

	/**
	 * A happy hour on this dish right now (bitevio 2.2.0): the API's happy data while it has not
	 * ended (the saved menu can be a few minutes old), else null.
	 *
	 * @param array $d Dish from the menu API.
	 * @return array|null
	 */
	private static function happy( $d ) {
		$h = isset( $d['happy'] ) && is_array( $d['happy'] ) ? $d['happy'] : null;
		if ( ! $h || empty( $h['price']['formatted'] ) || empty( $h['until'] ) ) {
			return null;
		}
		$until = strtotime( (string) $h['until'] );
		return ( $until && $until > time() ) ? $h : null;
	}

	/**
	 * The price, or during a happy hour the lower price with the usual one crossed out and a badge.
	 *
	 * @param array $d Dish from the menu API.
	 * @return string HTML.
	 */
	public static function price_html( $d ) {
		$h = self::happy( $d );
		if ( ! $h ) {
			return '<span class="webfymt-dish-price">' . esc_html( $d['price']['formatted'] ) . '</span>';
		}
		$name = '' !== trim( (string) ( $h['name'] ?? '' ) ) ? (string) $h['name'] : __( 'Happy hour', 'bitevio-online-ordering' );
		/* translators: %s: the usual price, e.g. "9,50 €" */
		$was = sprintf( __( 'Usual price %s', 'bitevio-online-ordering' ), $d['price']['formatted'] );
		/* translators: 1: percent off, 2: name of the happy hour, e.g. "-20% · Happy hour" */
		$badge = sprintf( __( '-%1$d%% · %2$s', 'bitevio-online-ordering' ), (int) $h['percent'], $name );
		return '<span class="webfymt-dish-price is-happy"><s class="webfymt-price-was"><span class="screen-reader-text">' . esc_html( $was ) . '</span><span aria-hidden="true">' . esc_html( $d['price']['formatted'] ) . '</span></s> '
			. esc_html( $h['price']['formatted'] ) . '</span><span class="webfymt-happy">' . esc_html( $badge ) . '</span>';
	}

	/**
	 * Opens a dish: a link to ordering at that dish (without JavaScript the ordering page itself),
	 * or plain text when dish clicks are off or the dish is sold out.
	 *
	 * @param array  $d     Dish.
	 * @param array  $o     Options.
	 * @param string $inner Inner HTML.
	 * @param string $class Extra class.
	 * @return string HTML.
	 */
	private static function dish_wrap( $d, $o, $inner, $class ) {
		$sold = ! empty( $d['soldOut'] );
		if ( $sold || ! $o['clicks'] ) {
			return '<li class="' . esc_attr( $class . ( $sold ? ' is-sold-out' : '' ) ) . '"><div class="webfymt-dish-inner">' . $inner . '</div></li>';
		}
		/* translators: 1: dish name, 2: price */
		$happy = self::happy( $d );
		$label = sprintf( __( 'Order %1$s, %2$s', 'bitevio-online-ordering' ), $d['name'], $happy ? $happy['price']['formatted'] : $d['price']['formatted'] );
		return '<li class="' . esc_attr( $class ) . '"><a class="webfymt-dish-inner" href="' . esc_url( $d['orderUrl'] ) . '" data-webfymt-order data-dish="' . esc_attr( $d['id'] ) . '" aria-label="' . esc_attr( $label ) . '">' . $inner . '</a></li>';
	}

	/**
	 * The round red "+" (grey when sold out).
	 *
	 * @param array $d Dish.
	 * @return string HTML.
	 */
	public static function plus( $d ) {
		return '<span class="webfymt-add' . ( empty( $d['soldOut'] ) ? '' : ' is-off' ) . '" aria-hidden="true">' . self::icon( 'plus' ) . '</span>';
	}

	/**
	 * One dish as a row with a round photo.
	 *
	 * @param array $d Dish.
	 * @param array $o Options.
	 * @return string HTML.
	 */
	public static function dish( $d, $o ) {
		list( $name, $desc, $labels, $price, $allergens, $extras ) = self::dish_parts( $d, $o );
		$sold  = empty( $d['soldOut'] ) ? '' : '<span class="webfymt-sold-out">' . esc_html__( 'Sold out', 'bitevio-online-ordering' ) . '</span>';
		$inner = self::dish_photo( $d, $o ) . '<span class="webfymt-dish-text">' . $name . $desc . $labels . '<span class="webfymt-dish-meta">' . $price . $allergens . $sold . '</span>' . $extras . '</span>'
			. ( $o['clicks'] || ! empty( $d['soldOut'] ) ? self::plus( $d ) : '' );
		return self::dish_wrap( $d, $o, $inner, 'webfymt-dish' );
	}

	/**
	 * One dish as a big card with a photo (popular dishes and the "cards" layout).
	 *
	 * @param array $d Dish.
	 * @param array $o Options.
	 * @return string HTML.
	 */
	public static function card( $d, $o ) {
		list( $name, $desc, $labels, $price, $allergens, $extras ) = self::dish_parts( $d, $o );
		$tag   = self::tag( $d );
		$sold  = empty( $d['soldOut'] ) ? '' : '<span class="webfymt-sold-out">' . esc_html__( 'Sold out', 'bitevio-online-ordering' ) . '</span>';
		$photo = $o['photos'] ? '<span class="webfymt-card-img">' . self::dish_photo( $d, $o ) . $tag . '</span>' : '';
		$inner = $photo . '<span class="webfymt-dish-text">' . $name . $desc . ( '' === $photo ? $labels : '' ) . $extras . '</span>'
			. '<span class="webfymt-card-row"><span class="webfymt-dish-meta">' . $price . $allergens . $sold . '</span>' . ( $o['clicks'] || ! empty( $d['soldOut'] ) ? self::plus( $d ) : '' ) . '</span>';
		return self::dish_wrap( $d, $o, $inner, 'webfymt-dish webfymt-card' );
	}

	/**
	 * The first label of a dish as a tag on its photo (vegetarian, vegan, spicy, new, popular...).
	 *
	 * @param array $d Dish.
	 * @return string HTML or ''.
	 */
	public static function tag( $d ) {
		$labels = (array) ( $d['labels'] ?? array() );
		$codes  = array();
		foreach ( $labels as $l ) {
			if ( isset( $l['code'], $l['name'] ) ) {
				$codes[ (string) $l['code'] ] = (string) $l['name'];
			}
		}
		foreach ( array( 'vegan', 'vegetarian', 'popular', 'new', 'gluten_free', 'lactose_free', 'halal' ) as $code ) {
			if ( isset( $codes[ $code ] ) ) {
				$icon = in_array( $code, array( 'vegan', 'vegetarian', 'gluten_free', 'lactose_free' ), true ) ? 'leaf' : 'star';
				return '<span class="webfymt-tag webfymt-tag-' . esc_attr( sanitize_html_class( $code ) ) . '">' . self::icon( $icon ) . esc_html( $codes[ $code ] ) . '</span>';
			}
		}
		$spicy = isset( $d['spicy'] ) ? (int) $d['spicy'] : 0;
		if ( $spicy > 0 ) {
			$words = array(
				1 => __( 'Mild', 'bitevio-online-ordering' ),
				2 => __( 'Hot', 'bitevio-online-ordering' ),
				3 => __( 'Very hot', 'bitevio-online-ordering' ),
			);
			return '<span class="webfymt-tag webfymt-tag-spicy">' . self::icon( 'fire' ) . esc_html( $words[ min( 3, $spicy ) ] ) . '</span>';
		}
		return '';
	}

	/**
	 * The restaurant's labels for a dish (vegetarian, vegan, spicy...), names from the API.
	 *
	 * @param array $d Dish from the menu API.
	 * @return string HTML, or '' without labels.
	 */
	public static function labels( $d ) {
		$codes = array();
		foreach ( (array) ( $d['labels'] ?? array() ) as $l ) {
			if ( isset( $l['code'], $l['name'] ) ) {
				$codes[ (string) $l['code'] ] = (string) $l['name'];
			}
		}
		if ( isset( $codes['vegan'] ) ) {
			unset( $codes['vegetarian'] );
		}
		$out = '';
		foreach ( $codes as $code => $name ) {
			$out .= '<span class="webfymt-label webfymt-label-' . esc_attr( sanitize_html_class( $code ) ) . '">' . esc_html( $name ) . '</span>';
		}
		$spicy = isset( $d['spicy'] ) ? (int) $d['spicy'] : 0;
		if ( $spicy > 0 ) {
			$words = array(
				1 => __( 'Mild', 'bitevio-online-ordering' ),
				2 => __( 'Hot', 'bitevio-online-ordering' ),
				3 => __( 'Very hot', 'bitevio-online-ordering' ),
			);
			$out  .= '<span class="webfymt-label webfymt-label-spicy">' . esc_html( $words[ min( 3, $spicy ) ] ) . '</span>';
		}
		return '' === $out ? '' : '<span class="webfymt-dish-labels">' . $out . '</span>';
	}

	/**
	 * "Sold out", or "Sold out · back on 21 November 2026" when bitevio says when it returns.
	 *
	 * @param array $d Dish from the menu API.
	 * @return string Plain text.
	 */
	private static function sold_out_text( $d ) {
		$back = isset( $d['backOn'] ) ? (string) $d['backOn'] : '';
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $back ) ) {
			return __( 'Sold out', 'bitevio-online-ordering' );
		}
		$date = wp_date( get_option( 'date_format' ), strtotime( $back . ' 12:00:00 UTC' ), new DateTimeZone( 'UTC' ) );
		/* translators: %s: the date the dish is back, e.g. "21 November 2026" */
		return sprintf( __( 'Sold out · back on %s', 'bitevio-online-ordering' ), $date );
	}

	/* ---------- RUN PLUGIN W1: the look of one block or widget (Style tab) ---------- */

	/**
	 * The Style choices every block, shortcode and widget accepts. Empty = as set in bitevio Ordering
	 * > Design and Menu display. Colours are the same safe colours as the Design page (readable text).
	 */
	const LOOK_KEYS = array(
		'color'      => '',
		'text_color' => '',
		'radius'     => '',
		'font'       => '',
		'photo_size' => '',
	);

	/**
	 * The look of the block being drawn right now (set by with_look, empty otherwise).
	 *
	 * @var array
	 */
	private static $look = array();

	/**
	 * Draws a block, shortcode or widget with its own Style choices on top of the plugin settings.
	 *
	 * @param array    $a  Options (only the LOOK_KEYS are read here).
	 * @param callable $fn Draws the HTML.
	 * @return string HTML.
	 */
	public static function with_look( $a, $fn ) {
		$before     = self::$look;
		// Inside another one (an Elementor widget drawing through its shortcode), choices add up.
		self::$look = array_merge( $before, self::look_of( is_array( $a ) ? $a : array() ) );
		try {
			$html = (string) call_user_func( $fn );
		} finally {
			self::$look = $before;
		}
		return $html;
	}

	/**
	 * Checks the Style choices: a known colour, a #hex text colour, roundness 0-24, our font or the
	 * theme's, a photo size. Anything else is ignored (the plugin settings apply).
	 *
	 * @param array $a Options.
	 * @return array
	 */
	public static function look_of( $a ) {
		$out   = array();
		$color = isset( $a['color'] ) ? sanitize_key( (string) $a['color'] ) : '';
		if ( isset( WebFymt_Settings::COLORS[ $color ] ) ) {
			$out['color'] = $color;
		}
		$ink = isset( $a['text_color'] ) ? sanitize_hex_color( (string) $a['text_color'] ) : '';
		if ( $ink ) {
			$out['text_color'] = $ink;
		}
		$radius = $a['radius'] ?? '';
		if ( is_array( $radius ) ) {
			$radius = $radius['size'] ?? ''; // Elementor slider: array( 'size' => 12, 'unit' => 'px' ).
		}
		if ( '' !== $radius && null !== $radius && is_numeric( $radius ) ) {
			$out['radius'] = max( 0, min( 24, (int) $radius ) );
		}
		if ( isset( $a['font'] ) && in_array( $a['font'], array( 'theme', 'webfymt' ), true ) ) {
			$out['font'] = $a['font'];
		}
		if ( isset( $a['photo_size'] ) && in_array( $a['photo_size'], array( 'none', 'small', 'medium', 'large' ), true ) ) {
			$out['photo_size'] = $a['photo_size'];
		}
		return $out;
	}

	/**
	 * A design setting, or this block's own Style choice for it.
	 *
	 * @param string $key Setting key (font, photo_size).
	 * @return mixed
	 */
	private static function setting( $key ) {
		return self::$look[ $key ] ?? WebFymt_Settings::get()[ $key ];
	}

	/**
	 * Editors see why a block is empty; visitors see nothing.
	 *
	 * @param string $text Plain text.
	 * @return string HTML.
	 */
	public static function editor_note( $text ) {
		return current_user_can( 'edit_posts' ) ? '<p class="webfymt webfymt-note" role="note">' . esc_html( $text ) . '</p>' : '';
	}

	/* ---------- RUN PLUGIN W1: category tabs, one dish, offer banner, stamp card ---------- */

	/**
	 * The menu as tabs: one category at a time, a row of category names on top. Without JavaScript
	 * (and in the block editor) every category is shown, one below the other, with the names as links.
	 *
	 * @param array $atts Options: categories, layout, columns, photos, descriptions.
	 * @return string HTML.
	 */
	public static function tabs( $atts ) {
		$menu = WebFymt_Api::menu();
		if ( ! $menu ) {
			return self::unavailable();
		}
		WebFymt_Assets::need();
		$atts       = is_array( $atts ) ? $atts : array();
		$o          = self::menu_options( $atts );
		$categories = array();
		foreach ( self::arranged( $menu['categories'], empty( $o['categories'] ) ) as $cat ) {
			if ( self::category_chosen( $cat, $o['categories'] ) ) {
				$categories[] = $cat;
			}
		}
		// RUN MENU: the same category cards and food cards as the menu page.
		$html = self::menu3(
			$menu,
			$o,
			$categories,
			array(
				'title'    => false,
				'popular'  => false,
				'headings' => true,
				'full'     => self::full_width( $atts ),
				'columns'  => self::own_columns( $atts ),
			)
		);
		return '' === $html ? self::editor_note( __( 'bitevio: no dishes match these settings. (Only editors see this note.)', 'bitevio-online-ordering' ) ) : $html;
	}

	/**
	 * One dish, large: photo, labels, name, description, price and an "Add to order" button that
	 * opens ordering at this dish. The dish is chosen by its id (or its name).
	 *
	 * @param array $a Options: dish, photos, descriptions, text (button), layout (side|stack).
	 * @return string HTML.
	 */
	public static function single_dish( $a ) {
		$menu = WebFymt_Api::menu();
		if ( ! $menu ) {
			return self::unavailable();
		}
		$want = trim( (string) ( $a['dish'] ?? '' ) );
		$d    = null;
		foreach ( self::all_dishes( $menu ) as $x ) {
			if ( '' !== $want && ( $x['id'] === $want || 0 === strcasecmp( $x['name'], $want ) ) ) {
				$d = $x;
				break;
			}
		}
		if ( ! $d ) {
			return self::editor_note( __( 'bitevio: choose a dish for this block (the dish was not found on your menu). (Only editors see this note.)', 'bitevio-online-ordering' ) );
		}
		WebFymt_Assets::need();
		$o      = self::menu_options( $a );
		$o['clicks'] = false; // The button orders; the card itself is not a second link.
		list( $name, $desc, $labels, $price, $allergens, $extras ) = self::dish_parts( $d, $o );
		$sold   = ! empty( $d['soldOut'] );
		$text   = isset( $a['text'] ) && '' !== trim( (string) $a['text'] ) ? (string) $a['text'] : __( 'Add to order', 'bitevio-online-ordering' );
		$layout = isset( $a['layout'] ) && 'stack' === $a['layout'] ? 'stack' : 'side';
		$button = $sold
			? '<span class="webfymt-sold-out">' . esc_html__( 'Sold out', 'bitevio-online-ordering' ) . '</span>'
			: '<a class="webfymt-button" href="' . esc_url( $d['orderUrl'] ) . '" data-webfymt-order data-dish="' . esc_attr( $d['id'] ) . '"><span>' . esc_html( $text ) . '</span>' . self::icon( 'arrow' ) . '</a>';
		$photo  = $o['photos'] ? '<div class="webfymt-one-photo">' . self::dish_photo( $d, $o, 'large' ) . self::tag( $d ) . '</div>' : '';
		return '<article class="' . self::classes( 'webfymt-one webfymt-one-' . $layout . ( $sold ? ' is-sold-out' : '' ) ) . '" style="' . self::style( $menu ) . '">' . $photo
			. '<div class="webfymt-one-text">' . $labels . '<h3 class="webfymt-one-name">' . esc_html( $d['name'] ) . '</h3>' . $desc . $extras
			. '<div class="webfymt-one-row"><span class="webfymt-dish-meta">' . $price . $allergens . '</span>' . $button . '</div></div></article>';
	}

	/**
	 * One offer that is on right now, as a big yellow banner with an order button. bitevio sends only
	 * live offers (never secret codes): with none, visitors see nothing.
	 *
	 * @param array $a Options: offer (1-3: which one, or its name), button (yes/no), text.
	 * @return string HTML.
	 */
	public static function offer( $a ) {
		$menu = WebFymt_Api::menu();
		if ( ! $menu ) {
			return self::unavailable();
		}
		$offers = isset( $menu['offers'] ) && is_array( $menu['offers'] ) ? array_values( $menu['offers'] ) : array();
		$want   = trim( (string) ( $a['offer'] ?? '' ) );
		$o      = null;
		foreach ( $offers as $i => $x ) {
			if ( empty( $x['name'] ) ) {
				continue;
			}
			if ( '' === $want || ( ctype_digit( $want ) && (int) $want === $i + 1 ) || 0 === strcasecmp( (string) $x['name'], $want ) ) {
				$o = $x;
				break;
			}
		}
		if ( ! $o ) {
			return self::editor_note( __( 'bitevio: no offer is on right now, so this banner is hidden. Make one in your bitevio dashboard under Offers. (Only editors see this note.)', 'bitevio-online-ordering' ) );
		}
		WebFymt_Assets::need();
		$button = ! isset( $a['button'] ) || ! in_array( strtolower( (string) $a['button'] ), array( '0', 'no', 'false' ), true );
		$text   = isset( $a['text'] ) && '' !== trim( (string) $a['text'] ) ? (string) $a['text'] : __( 'Order now', 'bitevio-online-ordering' );
		$ends   = '';
		if ( ! empty( $o['endsOn'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $o['endsOn'] ) ) {
			/* translators: %s: last day of the offer, as a date */
			$ends = '<span class="webfymt-offer-ends">' . esc_html( sprintf( __( 'Until %s', 'bitevio-online-ordering' ), wp_date( get_option( 'date_format' ), strtotime( $o['endsOn'] . ' 12:00' ), new DateTimeZone( 'UTC' ) ) ) ) . '</span>';
		}
		$code = ! empty( $o['code'] ) ? '<span class="webfymt-offer-code"><span class="screen-reader-text">' . esc_html__( 'Code', 'bitevio-online-ordering' ) . ' </span>' . esc_html( (string) $o['code'] ) . '</span>' : '';
		return '<aside class="' . self::classes( 'webfymt-offer-banner' ) . '" style="' . self::style( $menu ) . '" aria-label="' . esc_attr__( 'Offer', 'bitevio-online-ordering' ) . '">'
			. '<span class="webfymt-offer-burst" aria-hidden="true">' . self::icon( 'gift' ) . '</span>'
			. '<div class="webfymt-offer-text"><p class="webfymt-hand">' . esc_html__( 'Offer of the moment', 'bitevio-online-ordering' ) . '</p><h3 class="webfymt-offer-name">' . esc_html( (string) $o['name'] ) . '</h3>'
			. ( ! empty( $o['text'] ) ? '<p class="webfymt-offer-line">' . esc_html( (string) $o['text'] ) . '</p>' : '' ) . ( '' !== $code . $ends ? '<p class="webfymt-offer-meta">' . $code . $ends . '</p>' : '' ) . '</div>'
			. ( $button ? '<a class="webfymt-button" href="' . esc_url( $menu['restaurant']['orderingUrl'] ) . '" data-webfymt-order><span>' . esc_html( $text ) . '</span>' . self::icon( 'arrow' ) . '</a>' : '' )
			. '</aside>';
	}

	/**
	 * The restaurant's stamp card (when it is switched on in bitevio): how many stamps, the reward,
	 * empty stamps to look at, and an order button. Guest star ratings are never shown: guests were
	 * told only the restaurant sees them, so nothing here is a review.
	 *
	 * @param array $a Options: button (yes/no), title (yes/no).
	 * @return string HTML.
	 */
	public static function stamp_card( $a ) {
		$menu = WebFymt_Api::menu();
		if ( ! $menu ) {
			return self::unavailable();
		}
		$card = isset( $menu['stampCard'] ) && is_array( $menu['stampCard'] ) ? $menu['stampCard'] : null;
		if ( ! $card || empty( $card['stampsNeeded'] ) ) {
			return self::editor_note( __( 'bitevio: the stamp card is not switched on, so this block is hidden. Switch it on in your bitevio dashboard under Stamp card. (Only editors see this note.)', 'bitevio-online-ordering' ) );
		}
		WebFymt_Assets::need();
		$n      = max( 2, min( 50, (int) $card['stampsNeeded'] ) );
		$show   = min( $n, 10 );
		$stamps = '';
		for ( $i = 0; $i < $show; $i++ ) {
			$stamps .= '<li class="webfymt-stamp' . ( $i === $show - 1 ? ' is-reward' : '' ) . '">' . ( $i === $show - 1 ? self::icon( 'gift' ) : '' ) . '</li>';
		}
		$more   = $n > $show ? '<li class="webfymt-stamp-more">+' . (int) ( $n - $show ) . '</li>' : '';
		$button = ! isset( $a['button'] ) || ! in_array( strtolower( (string) $a['button'] ), array( '0', 'no', 'false' ), true );
		$title  = ! isset( $a['title'] ) || ! in_array( strtolower( (string) $a['title'] ), array( '0', 'no', 'false' ), true );
		/* translators: %d: number of stamps */
		$count  = sprintf( _n( '%d stamp', '%d stamps', $n, 'bitevio-online-ordering' ), $n );
		return '<section class="' . self::classes( 'webfymt-stampcard' ) . '" style="' . self::style( $menu ) . '"' . ( $title ? ' aria-labelledby="webfymt-stampcard-title"' : ' aria-label="' . esc_attr__( 'Stamp card', 'bitevio-online-ordering' ) . '"' ) . '>'
			. ( $title ? '<p class="webfymt-hand">' . esc_html__( 'Come back, get rewarded', 'bitevio-online-ordering' ) . '</p><h3 class="webfymt-stampcard-title" id="webfymt-stampcard-title">' . esc_html__( 'Stamp card', 'bitevio-online-ordering' ) . ' <span class="webfymt-stampcard-count">' . esc_html( $count ) . '</span></h3>' : '' )
			. '<p class="webfymt-stampcard-text">' . esc_html( (string) ( $card['text'] ?? '' ) ) . '</p>'
			. '<ul class="webfymt-stamps" role="list" aria-hidden="true">' . $stamps . $more . '</ul>'
			. '<p class="webfymt-stampcard-how">' . esc_html__( 'No app and no sign-up: stamps are counted by the phone number you order with.', 'bitevio-online-ordering' ) . '</p>'
			. ( $button ? '<a class="webfymt-button" href="' . esc_url( $menu['restaurant']['orderingUrl'] ) . '" data-webfymt-order><span>' . esc_html__( 'Order and collect', 'bitevio-online-ordering' ) . '</span>' . self::icon( 'arrow' ) . '</a>' : '' )
			. '</section>';
	}

	/**
	 * Just the round "Open now, until 22:00" / "Closed, opens …" badge (the opening hours block's
	 * small version).
	 *
	 * @param array $menu Menu.
	 * @return string HTML.
	 */
	private static function status_badge( $menu ) {
		$open = ! empty( $menu['status']['open'] );
		return '<p class="' . self::classes( 'webfymt-badge ' . ( $open ? 'is-open' : 'is-closed' ) ) . '" style="' . self::style( $menu ) . '" role="status"><span class="webfymt-dot" aria-hidden="true"></span>' . esc_html( self::status_text( $menu ) ) . '</p>';
	}

	/* ---------- Order button ---------- */

	/**
	 * An inline "Order online" button (optionally opening at one dish): a pill with an arrow.
	 *
	 * @param array $a Options: text, dish, align (left|center|right|full).
	 * @return string HTML.
	 */
	public static function button( $a ) {
		$menu = WebFymt_Api::menu();
		if ( ! $menu ) {
			return self::unavailable();
		}
		WebFymt_Assets::need();
		$text  = isset( $a['text'] ) && '' !== trim( (string) $a['text'] ) ? (string) $a['text'] : __( 'Order online', 'bitevio-online-ordering' );
		$dish  = isset( $a['dish'] ) ? preg_replace( '/[^A-Za-z0-9-]/', '', (string) $a['dish'] ) : '';
		$align = ( isset( $a['align'] ) && in_array( $a['align'], array( 'left', 'center', 'right', 'full' ), true ) ) ? $a['align'] : 'left';
		$href  = '' !== $dish ? add_query_arg( 'dish', rawurlencode( $dish ), $menu['restaurant']['orderingUrl'] ) : $menu['restaurant']['orderingUrl'];
		$attrs = '' !== $dish ? ' data-dish="' . esc_attr( $dish ) . '"' : '';
		return '<div class="' . self::classes( 'webfymt-button-wrap webfymt-align-' . $align ) . '" style="' . self::style( $menu ) . '">'
			. '<a class="webfymt-button" href="' . esc_url( $href ) . '" data-webfymt-order' . $attrs . '>'
			. '<span>' . esc_html( $text ) . '</span>' . self::icon( 'arrow' ) . '</a></div>';
	}

	/**
	 * Guest links (bitevio 2.2.0): "Choose your restaurant", "Book a table", "Gift cards" and
	 * "Allergens and nutrition", each only when the restaurant has switched it on in bitevio.
	 *
	 * @param array $a Options: locations, reserve, gift, allergens (true/false), align.
	 * @return string HTML.
	 */
	public static function links( $a ) {
		$menu = WebFymt_Api::menu();
		if ( ! $menu ) {
			return self::unavailable();
		}
		$on    = function ( $key ) use ( $a ) {
			return ! isset( $a[ $key ] ) || ( true === $a[ $key ] || in_array( strtolower( (string) $a[ $key ] ), array( '1', 'yes', 'true', 'on' ), true ) );
		};
		$r     = (array) ( $menu['restaurant'] ?? array() );
		$items = array();
		if ( $on( 'locations' ) && ! empty( $r['brand']['chooserUrl'] ) ) {
			$items[] = array( 'pin', __( 'Choose your restaurant', 'bitevio-online-ordering' ), (string) $r['brand']['chooserUrl'] );
		}
		if ( $on( 'reserve' ) && ! empty( $r['reserveUrl'] ) ) {
			$items[] = array( 'cal', __( 'Book a table', 'bitevio-online-ordering' ), (string) $r['reserveUrl'] );
		}
		if ( $on( 'gift' ) && ! empty( $r['giftCardsUrl'] ) ) {
			$items[] = array( 'star', __( 'Gift cards', 'bitevio-online-ordering' ), (string) $r['giftCardsUrl'] );
		}
		if ( $on( 'allergens' ) && ! empty( $r['allergenGuideUrl'] ) ) {
			$items[] = array( 'leaf', __( 'Allergens and nutrition', 'bitevio-online-ordering' ), (string) $r['allergenGuideUrl'] );
		}
		if ( ! $items ) {
			return current_user_can( 'edit_posts' ) ? '<p class="webfymt-note">' . esc_html__( 'bitevio: none of these pages is switched on in your bitevio dashboard yet (table booking, gift cards, allergen guide, several locations). (Only editors see this note.)', 'bitevio-online-ordering' ) . '</p>' : '';
		}
		$align = ( isset( $a['align'] ) && in_array( $a['align'], array( 'left', 'center', 'right' ), true ) ) ? $a['align'] : 'left';
		$html  = '<ul class="webfymt-links" role="list">';
		foreach ( $items as $i ) {
			$html .= '<li><a class="webfymt-button-line" href="' . esc_url( $i[2] ) . '">' . self::icon( $i[0] ) . '<span>' . esc_html( $i[1] ) . '</span></a></li>';
		}
		return '<nav class="' . self::classes( 'webfymt-links-wrap webfymt-align-' . $align ) . '" style="' . self::style( $menu ) . '" aria-label="' . esc_attr__( 'More from the restaurant', 'bitevio-online-ordering' ) . '">' . $html . '</ul></nav>';
	}

	/**
	 * The floating order bar as a picture, for the Order button page (the real one is drawn by the
	 * order button script).
	 *
	 * @return string HTML.
	 */
	public static function floating_preview() {
		$menu = WebFymt_Api::menu();
		if ( ! $menu ) {
			return '';
		}
		$s    = WebFymt_Settings::get();
		$text = '' !== $s['floating_text'] ? $s['floating_text'] : __( 'Order online', 'bitevio-online-ordering' );
		$icon = 'none' === $s['fb_icon'] ? '' : '<span class="webfymt-fab-ic">' . self::icon( 'bag' ) . '</span>';
		return '<div class="' . self::classes( 'webfymt-fab-preview webfymt-fab-' . esc_attr( $s['fb_size'] ) . ( 'bottom-left' === $s['position'] ? ' is-left' : '' ) ) . '" style="' . self::style( $menu ) . '--webfymt-fab-offset:' . (int) $s['fb_offset'] . 'px;">'
			. $icon . '<span class="webfymt-fab-text"><small>' . esc_html( self::status_text( $menu ) ) . '</small><b>' . esc_html( $text ) . '</b></span><span class="webfymt-fab-go">' . esc_html__( 'Order now', 'bitevio-online-ordering' ) . self::icon( 'arrow' ) . '</span></div>';
	}

	/* ---------- Opening hours ---------- */

	/**
	 * "Open now, until 22:00" / "Closed, opens Tuesday 11:30" in the site's language.
	 *
	 * @param array $menu Menu.
	 * @return string Plain text.
	 */
	public static function status_text( $menu ) {
		$st   = $menu['status'];
		$tz   = self::tz( $menu );
		$fmt  = self::time_format( $menu );
		$open = ! empty( $st['open'] );
		if ( $open && ! empty( $st['closesAt'] ) ) {
			$closes = strtotime( $st['closesAt'] );
			if ( $closes && $closes - time() < 2 * DAY_IN_SECONDS ) {
				/* translators: %s: closing time */
				return sprintf( __( 'Open now, until %s', 'bitevio-online-ordering' ), wp_date( $fmt, $closes, $tz ) );
			}
			return __( 'Open now', 'bitevio-online-ordering' );
		}
		if ( ! $open && ! empty( $st['nextOpenAt'] ) ) {
			$next = strtotime( $st['nextOpenAt'] );
			if ( $next ) {
				$same_day = wp_date( 'Y-m-d', $next, $tz ) === wp_date( 'Y-m-d', time(), $tz );
				/* translators: %s: opening day and time, e.g. "Tuesday 11:30" */
				return sprintf( __( 'Closed, opens %s', 'bitevio-online-ordering' ), $same_day ? wp_date( $fmt, $next, $tz ) : wp_date( 'l ' . $fmt, $next, $tz ) );
			}
		}
		return __( 'Not taking online orders right now', 'bitevio-online-ordering' );
	}

	/**
	 * The restaurant's time zone.
	 *
	 * @param array $menu Menu.
	 * @return DateTimeZone
	 */
	private static function tz( $menu ) {
		try {
			return new DateTimeZone( $menu['hours']['timeZone'] ?? 'UTC' );
		} catch ( Exception $e ) {
			return new DateTimeZone( 'UTC' );
		}
	}

	/**
	 * Clock style used where the restaurant is (12-hour in the UK and US).
	 *
	 * @param array $menu Menu.
	 * @return string PHP date format.
	 */
	private static function time_format( $menu ) {
		return ( isset( $menu['hours']['clock'] ) && '12h' === $menu['hours']['clock'] ) ? 'g:i a' : 'H:i';
	}

	/**
	 * "11:30" or "11:30 am" from "HH:MM".
	 *
	 * @param string $hhmm Time.
	 * @param array  $menu Menu.
	 * @return string
	 */
	private static function clock( $hhmm, $menu ) {
		list( $h, $m ) = array_map( 'intval', explode( ':', $hhmm ) );
		if ( '12h' !== ( $menu['hours']['clock'] ?? '24h' ) ) {
			return sprintf( '%02d:%02d', $h, $m );
		}
		return sprintf( '%d:%02d %s', ( 0 === $h % 12 ) ? 12 : $h % 12, $m, $h < 12 ? 'am' : 'pm' );
	}

	/**
	 * Opening hours (dark panel, days with the same times grouped, today in yellow) next to the
	 * delivery and pickup details (pale yellow panel).
	 *
	 * @param array $a Options: title (bool).
	 * @return string HTML.
	 */
	public static function hours( $a ) {
		global $wp_locale;
		$menu = WebFymt_Api::menu();
		if ( ! $menu || empty( $menu['hours']['week'] ) ) {
			return self::unavailable();
		}
		WebFymt_Assets::need( false );
		$today = (int) wp_date( 'N', time(), self::tz( $menu ) );
		$name  = function ( $day ) use ( $wp_locale ) {
			return $wp_locale ? $wp_locale->get_weekday( (int) $day['weekday'] % 7 ) : $day['day'];
		};
		// Group days in a row with the same times (today always on its own line).
		$groups = array();
		foreach ( $menu['hours']['week'] as $day ) {
			$text     = $day['ranges'] ? self::ranges_text( $day['ranges'], $menu ) : __( 'Closed', 'bitevio-online-ordering' );
			$is_today = (int) $day['weekday'] === $today;
			$last     = count( $groups ) - 1;
			if ( $last >= 0 && ! $is_today && ! $groups[ $last ]['today'] && $groups[ $last ]['text'] === $text ) {
				$groups[ $last ]['to'] = $name( $day );
			} else {
				$groups[] = array(
					'from'  => $name( $day ),
					'to'    => '',
					'text'  => $text,
					'today' => $is_today,
				);
			}
		}
		$rows = array();
		foreach ( $groups as $g ) {
			$days = '' !== $g['to'] ? $g['from'] . ' – ' . $g['to'] : $g['from'];
			/* translators: %s: day name */
			$rows[] = array( $g['today'] ? sprintf( __( '%s (today)', 'bitevio-online-ordering' ), $days ) : $days, $g['text'], $g['today'] );
		}
		$closed = '';
		foreach ( $menu['hours']['closedDays'] ?? array() as $c ) {
			$from    = wp_date( get_option( 'date_format' ), strtotime( $c['start'] . ' 12:00' ), new DateTimeZone( 'UTC' ) );
			$to      = wp_date( get_option( 'date_format' ), strtotime( $c['end'] . ' 12:00' ), new DateTimeZone( 'UTC' ) );
			$closed .= '<li>' . esc_html( $c['start'] === $c['end'] ? $from : $from . ' – ' . $to ) . ( '' !== $c['note'] ? ': ' . esc_html( $c['note'] ) : '' ) . '</li>';
		}
		// RUN PLUGIN W1: badge="yes" shows only the open/closed badge.
		if ( isset( $a['badge'] ) && ( true === $a['badge'] || in_array( strtolower( (string) $a['badge'] ), array( '1', 'yes', 'true' ), true ) ) ) {
			return self::status_badge( $menu );
		}
		// RUN MENU P6: three info cards (opening hours, pickup or delivery, questions).
		return self::info3( $menu, is_array( $a ) ? $a : array(), $rows, $closed );
	}

	/**
	 * How customers can pay (names from the menu API, already in the visitor's language).
	 *
	 * @param array $menu Menu from the API.
	 * @return string[] Plain text lines.
	 */
	private static function payment_lines( $menu ) {
		if ( empty( $menu['payment'] ) || ! is_array( $menu['payment'] ) ) {
			return array();
		}
		$lines = array();
		foreach ( array( 'pickup', 'delivery' ) as $mode ) {
			$names = array();
			foreach ( (array) ( $menu['payment'][ $mode ] ?? array() ) as $m ) {
				$name = (string) ( $m['name'] ?? '' );
				if ( 'pay_at_pickup' === ( $m['id'] ?? '' ) && ! empty( $menu['payment']['cardAtCounter'] ) ) {
					/* translators: %s: payment method name, e.g. "Pay at pickup". */
					$name = sprintf( __( '%s (cash or card)', 'bitevio-online-ordering' ), $name );
				}
				$names[] = $name;
			}
			if ( $names ) {
				$lines[] = 'pickup' === $mode
					/* translators: %s: list of payment methods. */
					? sprintf( __( 'Pickup: %s', 'bitevio-online-ordering' ), implode( ', ', $names ) )
					/* translators: %s: list of payment methods. */
					: sprintf( __( 'Delivery: %s', 'bitevio-online-ordering' ), implode( ', ', $names ) );
			}
		}
		return $lines;
	}

	/* ---------- Banner (top of the menu page) ---------- */

	/**
	 * The top of the menu page: a handwritten line, a big heading, a short text, Order now and See
	 * the menu, pickup and delivery facts, a big round dish photo with "Open now" and delivery
	 * cards, and a strip of facts underneath.
	 *
	 * @param array $a Options: button (bool).
	 * @return string HTML.
	 */
	/**
	 * The offers that are on right now, as a yellow banner above the menu. bitevio sends only live
	 * offers (never secret codes), so nothing is shown when there is none.
	 *
	 * @param array $menu Menu data.
	 * @return string Safe HTML.
	 */
	public static function offers_html( $menu ) {
		$offers = isset( $menu['offers'] ) && is_array( $menu['offers'] ) ? array_slice( $menu['offers'], 0, 3 ) : array();
		if ( ! $offers ) {
			return '';
		}
		$items = '';
		foreach ( $offers as $o ) {
			if ( empty( $o['name'] ) ) {
				continue;
			}
			$items .= '<li class="webfymt-offer"><span class="webfymt-ic is-red" aria-hidden="true">' . self::icon( 'gift' ) . '</span><span><b>' . esc_html( (string) $o['name'] ) . '</b>'
				. ( ! empty( $o['text'] ) ? '<span>' . esc_html( (string) $o['text'] ) . '</span>' : '' ) . '</span></li>';
		}
		return '' === $items ? '' : '<ul class="webfymt-offers" role="list">' . $items . '</ul>';
	}

	/**
	 * A small yellow sticker on the hero picture for the first live offer (none = nothing).
	 *
	 * @param array $menu Menu data.
	 * @return string Safe HTML.
	 */
	public static function offer_sticker( $menu ) {
		$o = isset( $menu['offers'][0] ) && is_array( $menu['offers'][0] ) ? $menu['offers'][0] : null;
		if ( ! $o || empty( $o['name'] ) ) {
			return '';
		}
		return '<span class="webfymt-offer-sticker"><b>' . esc_html( (string) $o['name'] ) . '</b>' . ( ! empty( $o['code'] ) ? '<span>' . esc_html( (string) $o['code'] ) . '</span>' : '' ) . '</span>';
	}

	public static function banner( $a ) {
		// RUN MENU V1: the new hero (green or tomato red, chosen in bitevio > Add to your website > Design).
		return self::hero3( is_array( $a ) ? $a : array() );
	}

	/**
	 * "until 22:00" or "opens Tuesday 11:30" (the second half of the status).
	 *
	 * @param array $menu Menu.
	 * @return string Plain text.
	 */
	private static function short_status( $menu ) {
		$st  = $menu['status'];
		$tz  = self::tz( $menu );
		$fmt = self::time_format( $menu );
		if ( ! empty( $st['open'] ) && ! empty( $st['closesAt'] ) ) {
			/* translators: %s: closing time */
			return sprintf( __( 'until %s', 'bitevio-online-ordering' ), wp_date( $fmt, strtotime( $st['closesAt'] ), $tz ) );
		}
		if ( empty( $st['open'] ) && ! empty( $st['nextOpenAt'] ) ) {
			/* translators: %s: day and time, e.g. "Tuesday 11:30" */
			return sprintf( __( 'opens %s', 'bitevio-online-ordering' ), wp_date( 'D ' . $fmt, strtotime( $st['nextOpenAt'] ), $tz ) );
		}
		return '';
	}

	/* ---------- Announcement bar ---------- */

	/**
	 * The bar at the top of every page (Announcement bar page): the owner's own text, or only while
	 * the restaurant is closed, when it opens again. Empty when switched off or nothing to say.
	 *
	 * @return string HTML.
	 */
	public static function bar() {
		$s = WebFymt_Settings::get();
		if ( 'off' === $s['bar_mode'] ) {
			return '';
		}
		$menu = WebFymt_Api::menu();
		if ( ! $menu ) {
			return '';
		}
		if ( 'closed' === $s['bar_mode'] ) {
			if ( ! empty( $menu['status']['open'] ) ) {
				return '';
			}
			$text = self::status_text( $menu ) . '. ' . __( 'You can look at the menu now and order when we are open.', 'bitevio-online-ordering' );
			$link = '';
		} elseif ( 'holiday' === $s['bar_mode'] ) {
			$text = self::holiday_text( $menu );
			if ( '' === $text ) {
				return '';
			}
			$link = '';
		} else {
			$text = $s['bar_text'];
			if ( '' === $text ) {
				return '';
			}
			WebFymt_Assets::need();
			$link = ' <a class="webfymt-bar-link" href="' . esc_url( $menu['restaurant']['orderingUrl'] ) . '" data-webfymt-order>' . esc_html__( 'Order online', 'bitevio-online-ordering' ) . self::icon( 'arrow' ) . '</a>';
		}
		return '<div class="' . self::classes( 'webfymt-bar' ) . '" style="' . self::style( $menu ) . '" role="region" aria-label="' . esc_attr__( 'Announcement', 'bitevio-online-ordering' ) . '">'
			. '<p><span class="webfymt-bar-ic" aria-hidden="true">' . self::icon( 'gift' ) . '</span><span>' . esc_html( $text ) . '</span>' . $link . '</p></div>';
	}

	/**
	 * Holiday mode: the next closed days entered in bitevio (today or within two weeks), with the
	 * owner's note, e.g. "Closed 24 December – 26 December: Christmas". Empty when none are near.
	 *
	 * @param array $menu Menu.
	 * @return string Plain text.
	 */
	public static function holiday_text( $menu ) {
		$tz    = self::tz( $menu );
		$today = wp_date( 'Y-m-d', time(), $tz );
		$soon  = wp_date( 'Y-m-d', time() + 14 * DAY_IN_SECONDS, $tz );
		foreach ( $menu['hours']['closedDays'] ?? array() as $c ) {
			$start = (string) ( $c['start'] ?? '' );
			$end   = (string) ( $c['end'] ?? $start );
			if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $start ) || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $end ) || $end < $today || $start > $soon ) {
				continue;
			}
			$utc  = new DateTimeZone( 'UTC' );
			$from = wp_date( get_option( 'date_format' ), strtotime( $start . ' 12:00 UTC' ), $utc );
			$to   = wp_date( get_option( 'date_format' ), strtotime( $end . ' 12:00 UTC' ), $utc );
			$note = '' !== (string) ( $c['note'] ?? '' ) ? ': ' . $c['note'] : '';
			if ( $start <= $today ) {
				/* translators: 1: last closed day, 2: the owner's note (starts with ": ") or nothing */
				return sprintf( __( 'Closed until %1$s%2$s', 'bitevio-online-ordering' ), $to, $note );
			}
			if ( $start === $end ) {
				/* translators: 1: the closed day, 2: the owner's note (starts with ": ") or nothing */
				return sprintf( __( 'Closed on %1$s%2$s', 'bitevio-online-ordering' ), $from, $note );
			}
			/* translators: 1: first closed day, 2: last closed day, 3: the owner's note (starts with ": ") or nothing */
			return sprintf( __( 'Closed %1$s – %2$s%3$s', 'bitevio-online-ordering' ), $from, $to, $note );
		}
		return '';
	}

	/* ---------- schema.org ---------- */

	/**
	 * Restaurant + Menu structured data (JSON-LD), once per page.
	 *
	 * @param array $menu Menu.
	 * @return string
	 */
	public static function schema( $menu ) {
		if ( self::$schema_done ) {
			return '';
		}
		self::$schema_done = true;
		$r        = $menu['restaurant'];
		// 2.3.0: facts for search engines from bitevio (older bitevio servers do not send them).
		$seo = isset( $r['seo'] ) && is_array( $r['seo'] ) ? $r['seo'] : array();
		// The owner chose "Keep my ordering page out of search engines" in bitevio: add no restaurant data.
		if ( isset( $seo['indexable'] ) && false === $seo['indexable'] ) {
			return '';
		}
		$sections = array();
		foreach ( $menu['categories'] as $cat ) {
			$items = array();
			foreach ( $cat['dishes'] as $d ) {
				$item = array(
					'@type'  => 'MenuItem',
					'name'   => $d['name'],
					'offers' => array(
						'@type'         => 'Offer',
						'price'         => number_format( $d['price']['minor'] / 100, 2, '.', '' ),
						'priceCurrency' => $r['currency'],
						'availability'  => empty( $d['soldOut'] ) ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
						'url'           => $d['orderUrl'],
					),
				);
				if ( '' !== $d['description'] ) {
					$item['description'] = $d['description'];
				}
				if ( ! empty( $d['photo']['large'] ) ) {
					$item['image'] = $d['photo']['large'];
				}
				$items[] = $item;
			}
			$sections[] = array(
				'@type'       => 'MenuSection',
				'name'        => $cat['name'],
				'hasMenuItem' => $items,
			);
		}
		// The ordering page made by the plugin is the restaurant's page on this site; else the home page.
		$settings   = WebFymt_Settings::get();
		$order_page = ! empty( $settings['order_page'] ) ? get_permalink( (int) $settings['order_page'] ) : false;
		$delivery   = array();
		if ( ! empty( $seo['pickup'] ) ) {
			$delivery[] = 'http://purl.org/goodrelations/v1#DeliveryModePickUp';
		}
		if ( ! empty( $seo['delivery'] ) ) {
			$delivery[] = 'http://purl.org/goodrelations/v1#DeliveryModeOwnFleet';
		}
		$order_action = array(
			'@type'  => 'OrderAction',
			'target' => array(
				'@type'          => 'EntryPoint',
				'urlTemplate'    => $r['orderingUrl'],
				'actionPlatform' => array( 'https://schema.org/DesktopWebPlatform', 'https://schema.org/MobileWebPlatform' ),
			),
		);
		if ( $delivery ) {
			$order_action['deliveryMethod'] = $delivery;
		}
		$actions = array( $order_action );
		if ( ! empty( $r['reserveUrl'] ) ) {
			$actions[] = array(
				'@type'  => 'ReserveAction',
				'target' => array(
					'@type'       => 'EntryPoint',
					'urlTemplate' => $r['reserveUrl'],
				),
			);
		}
		$data = array(
			'@context'            => 'https://schema.org',
			'@type'               => 'Restaurant',
			'name'                => $r['name'],
			'url'                 => $order_page ? $order_page : home_url( '/' ),
			'acceptsReservations' => ! empty( $r['reserveUrl'] ),
			'hasMenu'             => array(
				'@type'          => 'Menu',
				'hasMenuSection' => $sections,
			),
			'potentialAction'     => $actions,
		);
		if ( ! empty( $seo['description'] ) ) {
			$data['description'] = $seo['description'];
		}
		if ( ! empty( $seo['cuisine'] ) ) {
			$data['servesCuisine'] = array_values( array_filter( array_map( 'trim', explode( ',', $seo['cuisine'] ) ) ) );
		}
		if ( isset( $seo['latitude'], $seo['longitude'] ) ) {
			$data['geo'] = array(
				'@type'     => 'GeoCoordinates',
				'latitude'  => (float) $seo['latitude'],
				'longitude' => (float) $seo['longitude'],
			);
		}
		if ( ! empty( $r['logo']['large'] ) ) {
			$data['logo'] = $r['logo']['large'];
		}
		if ( ! empty( $r['banner']['large'] ) ) {
			$data['image'] = $r['banner']['large'];
		}
		if ( '' !== $r['city'] || ! empty( $seo['street'] ) ) {
			$data['address'] = array_filter(
				array(
					'@type'           => 'PostalAddress',
					'streetAddress'   => $seo['street'] ?? '',
					'postalCode'      => $seo['postcode'] ?? '',
					'addressLocality' => $r['city'],
					'addressCountry'  => $r['country'],
				)
			);
		}
		$hours = array();
		$names = array( 1 => 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday' );
		foreach ( $menu['hours']['week'] ?? array() as $day ) {
			foreach ( $day['ranges'] as $range ) {
				$hours[] = array(
					'@type'     => 'OpeningHoursSpecification',
					'dayOfWeek' => 'https://schema.org/' . $names[ (int) $day['weekday'] ],
					'opens'     => $range['opens'],
					'closes'    => '00:00' === $range['closes'] ? '23:59' : $range['closes'],
				);
			}
		}
		if ( $hours ) {
			$data['openingHoursSpecification'] = $hours;
		}
		/**
		 * Lets a site change the restaurant data before it is printed (for example to add a price range).
		 * Never add ratings or reviews you did not collect yourself.
		 *
		 * @param array $data The schema.org Restaurant data.
		 * @param array $menu The menu from bitevio.
		 */
		$data = apply_filters( 'webfymt_schema', $data, $menu );
		if ( ! is_array( $data ) || ! $data ) {
			return '';
		}
		return '<script type="application/ld+json">' . wp_json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP ) . '</script>';
	}
}
