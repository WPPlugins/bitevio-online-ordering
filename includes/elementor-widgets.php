<?php
/**
 * The Elementor widgets (category "bitevio"): order button, full menu, featured dishes, menu in tabs,
 * one dish, offer banner, opening hours (or just the open/closed badge), stamp card, and the banner
 * and guest links. Loaded by WebFymt_Elementor::widgets() only, when Elementor exists. Each one passes
 * its settings to the same code as the matching block and shortcode; the Style tab sets the look.
 *
 * @package WebFymt_Online_Ordering
 */

defined( 'ABSPATH' ) || exit;

/**
 * Shared parts of our widgets.
 */
abstract class WebFymt_Widget_Base extends \Elementor\Widget_Base {

	/**
	 * Our group in the panel.
	 *
	 * @return string[]
	 */
	public function get_categories() {
		return array( 'bitevio' );
	}

	/**
	 * Search words in the panel.
	 *
	 * @return string[]
	 */
	public function get_keywords() {
		return array( 'bitevio', 'webfymt', 'menu', 'order', 'restaurant', 'food' );
	}

	/**
	 * Starts the "Content" section of the controls.
	 */
	protected function start_content() {
		$this->start_controls_section( 'content', array( 'label' => __( 'Content', 'bitevio-online-ordering' ) ) );
	}

	/**
	 * A yes/no switch.
	 *
	 * @param string $id      Control id.
	 * @param string $label   Label.
	 * @param string $default "yes" or "".
	 */
	protected function switcher( $id, $label, $default = 'yes' ) {
		$this->add_control(
			$id,
			array(
				'label'        => $label,
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => $default,
			)
		);
	}

	/**
	 * Layout and columns (empty = as set in bitevio Ordering > Menu display).
	 */
	protected function layout_controls() {
		$this->add_control(
			'layout',
			array(
				'label'   => __( 'Layout', 'bitevio-online-ordering' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => '',
				'options' => array(
					''     => __( 'As set in bitevio Ordering', 'bitevio-online-ordering' ),
					'grid' => __( 'Grid', 'bitevio-online-ordering' ),
					'list' => __( 'List', 'bitevio-online-ordering' ),
				),
			)
		);
		$this->add_control(
			'columns',
			array(
				'label'   => __( 'Columns', 'bitevio-online-ordering' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => '',
				'options' => array(
					''  => __( 'As set in bitevio Ordering', 'bitevio-online-ordering' ),
					'1' => '1',
					'2' => '2',
					'3' => '3',
					'4' => '4',
				),
			)
		);
	}

	/**
	 * RUN MENU V8: "Full width" (automatic = on for the menu page the plugin made). Works best in a
	 * full-width section.
	 */
	protected function full_control() {
		$this->add_control(
			'full',
			array(
				'label'       => __( 'Full width', 'bitevio-online-ordering' ),
				'type'        => \Elementor\Controls_Manager::SELECT,
				'default'     => '',
				'options'     => array(
					''    => __( 'Automatic (on for your menu page)', 'bitevio-online-ordering' ),
					'yes' => __( 'On', 'bitevio-online-ordering' ),
					'no'  => __( 'Off', 'bitevio-online-ordering' ),
				),
				'description' => __( 'Edge to edge across the whole screen. In Elementor, use a full-width section.', 'bitevio-online-ordering' ),
			)
		);
	}

	/**
	 * A setting as plain text ("yes"/"no" for switches).
	 *
	 * @param array  $s   Settings.
	 * @param string $key Key.
	 * @return string
	 */
	protected static function yes( $s, $key ) {
		return ( isset( $s[ $key ] ) && 'yes' === $s[ $key ] ) ? 'yes' : 'no';
	}

	/**
	 * Prints HTML built by WebFymt_Render, which escapes every value it outputs.
	 *
	 * @param string $html HTML.
	 */
	protected static function out( $html ) {
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts in WebFymt_Render, like the blocks.
	}

	/**
	 * RUN PLUGIN W1: draws the widget with its Style tab choices (colour, text colour, roundness,
	 * font, photo size) on top of the plugin settings.
	 *
	 * @param array    $s    Widget settings.
	 * @param callable $draw Returns the HTML.
	 */
	protected static function draw( $s, $draw ) {
		// RUN MARKET W2/W3: the Design section and "On click" of every widget (one wrapper, CSS variables).
		self::out( WebFymt_Design::wrap( $s, WebFymt_Render::with_look( $s, $draw ) ) );
	}

	/**
	 * RUN MARKET W2/W3: the same design controls as the block editor sidebar, on every widget's Style tab. Empty =
	 * the defaults on the plugin's Look page.
	 */
	protected function design_controls() {
		$as_set = __( 'As set in bitevio Ordering', 'bitevio-online-ordering' );
		$this->start_controls_section(
			'wf_design',
			array(
				'label' => __( 'Design', 'bitevio-online-ordering' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);
		foreach ( array(
			'cols_desktop' => array( __( 'Columns on a computer', 'bitevio-online-ordering' ), 6 ),
			'cols_tablet'  => array( __( 'Columns on a tablet', 'bitevio-online-ordering' ), 4 ),
			'cols_phone'   => array( __( 'Columns on a phone', 'bitevio-online-ordering' ), 2 ),
		) as $id => $c ) {
			$this->add_control( $id, array( 'label' => $c[0], 'type' => \Elementor\Controls_Manager::SELECT, 'default' => '', 'options' => array( '' => $as_set ) + array_combine( range( 1, $c[1] ), range( 1, $c[1] ) ) ) );
		}
		foreach ( array(
			'gap'          => array( __( 'Space between cards', 'bitevio-online-ordering' ), 0, 48 ),
			'border_width' => array( __( 'Border width', 'bitevio-online-ordering' ), 0, 8 ),
			'font_size'    => array( __( 'Text size', 'bitevio-online-ordering' ), 11, 28 ),
		) as $id => $c ) {
			$this->add_control( $id, array( 'label' => $c[0], 'type' => \Elementor\Controls_Manager::SLIDER, 'size_units' => array( 'px' ), 'range' => array( 'px' => array( 'min' => $c[1], 'max' => $c[2] ) ) ) );
		}
		foreach ( array(
			'card_bg'           => __( 'Card background', 'bitevio-online-ordering' ),
			'ink'               => __( 'Text colour', 'bitevio-online-ordering' ),
			'price_color'       => __( 'Price colour', 'bitevio-online-ordering' ),
			'button_color'      => __( 'Button colour', 'bitevio-online-ordering' ),
			'button_text_color' => __( 'Button text colour', 'bitevio-online-ordering' ),
			'border_color'      => __( 'Border colour', 'bitevio-online-ordering' ),
		) as $id => $label ) {
			$this->add_control( $id, array( 'label' => $label, 'type' => \Elementor\Controls_Manager::COLOR, 'alpha' => false, 'global' => array( 'active' => false ) ) );
		}
		$this->add_control( 'button_label', array( 'label' => __( 'Button text', 'bitevio-online-ordering' ), 'type' => \Elementor\Controls_Manager::TEXT, 'placeholder' => __( 'Order', 'bitevio-online-ordering' ) ) );
		$selects = array(
			'border_style' => array( __( 'Border style', 'bitevio-online-ordering' ), array( 'none' => __( 'None', 'bitevio-online-ordering' ), 'solid' => __( 'Solid', 'bitevio-online-ordering' ), 'dashed' => __( 'Dashed', 'bitevio-online-ordering' ), 'dotted' => __( 'Dotted', 'bitevio-online-ordering' ) ) ),
			'shadow'       => array( __( 'Shadow', 'bitevio-online-ordering' ), array( 'yes' => __( 'On', 'bitevio-online-ordering' ), 'no' => __( 'Off', 'bitevio-online-ordering' ) ) ),
			'font_family'  => array( __( 'Font', 'bitevio-online-ordering' ), array( 'theme' => __( 'Theme default', 'bitevio-online-ordering' ), 'webfymt' => __( 'bitevio font (Poppins)', 'bitevio-online-ordering' ), 'system' => __( 'Phone and computer font', 'bitevio-online-ordering' ), 'serif' => __( 'Serif', 'bitevio-online-ordering' ) ) ),
			'font_weight'  => array( __( 'Text weight', 'bitevio-online-ordering' ), array( '400' => __( 'Normal', 'bitevio-online-ordering' ), '500' => '500', '600' => '600', '700' => __( 'Bold', 'bitevio-online-ordering' ), '800' => '800' ) ),
			'image_shape'  => array( __( 'Photo shape', 'bitevio-online-ordering' ), array( 'square' => __( 'Square', 'bitevio-online-ordering' ), '43' => '4:3', 'round' => __( 'Round', 'bitevio-online-ordering' ) ) ),
		);
		$show = array( 'yes' => __( 'Show', 'bitevio-online-ordering' ), 'no' => __( 'Hide', 'bitevio-online-ordering' ) );
		foreach ( array(
			'show_photo'       => __( 'Photo', 'bitevio-online-ordering' ),
			'show_description' => __( 'Description', 'bitevio-online-ordering' ),
			'show_price'       => __( 'Price', 'bitevio-online-ordering' ),
			'show_button'      => __( 'Button', 'bitevio-online-ordering' ),
			'show_allergens'   => __( 'Allergens', 'bitevio-online-ordering' ),
		) as $id => $label ) {
			$selects[ $id ] = array( $label, $show );
		}
		$selects['click'] = array(
			__( 'On click', 'bitevio-online-ordering' ),
			array(
				'menu'  => __( 'Open this dish in the main menu', 'bitevio-online-ordering' ),
				'popup' => __( 'Open the order popup with this dish', 'bitevio-online-ordering' ),
				'page'  => __( 'Open the bitevio ordering page', 'bitevio-online-ordering' ),
			),
		);
		foreach ( $selects as $id => $c ) {
			$this->add_control( $id, array( 'label' => $c[0], 'type' => \Elementor\Controls_Manager::SELECT, 'default' => '', 'options' => array( '' => $as_set ) + $c[1] ) );
		}
		$this->end_controls_section();
	}

	/**
	 * RUN PLUGIN W1: the Style tab. Empty = as set in bitevio Ordering > Design. The colours are the
	 * same safe colours as the Design page, so text on them stays readable.
	 *
	 * @param bool $photos Also the photo size.
	 */
	protected function style_controls( $photos = false ) {
		$as_set = __( 'As set in bitevio Ordering', 'bitevio-online-ordering' );
		$this->start_controls_section(
			'style',
			array(
				'label' => __( 'Style', 'bitevio-online-ordering' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'color',
			array(
				'label'   => __( 'Colour', 'bitevio-online-ordering' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => '',
				'options' => array(
					''         => $as_set,
					'tomato'   => __( 'Tomato red', 'bitevio-online-ordering' ),
					'ocean'    => __( 'Ocean blue', 'bitevio-online-ordering' ),
					'forest'   => __( 'Forest green', 'bitevio-online-ordering' ),
					'teal'     => __( 'Teal', 'bitevio-online-ordering' ),
					'plum'     => __( 'Plum', 'bitevio-online-ordering' ),
					'charcoal' => __( 'Charcoal', 'bitevio-online-ordering' ),
				),
			)
		);
		$this->add_control(
			'text_color',
			array(
				'label'  => __( 'Text colour', 'bitevio-online-ordering' ),
				'type'   => \Elementor\Controls_Manager::COLOR,
				'alpha'  => false,
				'global' => array( 'active' => false ),
			)
		);
		$this->add_control(
			'radius',
			array(
				'label'      => __( 'Roundness of corners', 'bitevio-online-ordering' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 24,
					),
				),
			)
		);
		$this->add_control(
			'font',
			array(
				'label'   => __( 'Font', 'bitevio-online-ordering' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => '',
				'options' => array(
					''        => $as_set,
					'theme'   => __( 'The theme\'s font', 'bitevio-online-ordering' ),
					'webfymt' => __( 'bitevio font (Poppins)', 'bitevio-online-ordering' ),
				),
			)
		);
		if ( $photos ) {
			$this->add_control(
				'photo_size',
				array(
					'label'   => __( 'Photo size', 'bitevio-online-ordering' ),
					'type'    => \Elementor\Controls_Manager::SELECT,
					'default' => '',
					'options' => array(
						''       => $as_set,
						'small'  => __( 'Small', 'bitevio-online-ordering' ),
						'medium' => __( 'Medium', 'bitevio-online-ordering' ),
						'large'  => __( 'Large', 'bitevio-online-ordering' ),
						'none'   => __( 'No photos', 'bitevio-online-ordering' ),
					),
				)
			);
		}
		$this->end_controls_section();
		$this->design_controls();
	}

	/**
	 * The restaurant's categories (id => name) for a pick list; empty when not connected.
	 *
	 * @return array
	 */
	protected static function category_options() {
		$menu = WebFymt_Api::menu();
		$out  = array();
		foreach ( $menu ? (array) $menu['categories'] : array() as $c ) {
			$out[ (string) $c['id'] ] = (string) $c['name'];
		}
		return $out;
	}

	/**
	 * The restaurant's dishes (id => "Category › Dish") for a pick list.
	 *
	 * @return array
	 */
	protected static function dish_options() {
		$menu = WebFymt_Api::menu();
		$out  = array( '' => __( 'Choose a dish', 'bitevio-online-ordering' ) );
		foreach ( $menu ? (array) $menu['categories'] : array() as $c ) {
			foreach ( (array) $c['dishes'] as $d ) {
				$out[ (string) $d['id'] ] = $c['name'] . ' › ' . $d['name'];
			}
		}
		return $out;
	}
}

/**
 * The whole menu.
 */
class WebFymt_Widget_Menu extends WebFymt_Widget_Base {
	/** Name. */
	public function get_name() {
		return 'webfymt-menu';
	}
	/** Title. */
	public function get_title() {
		return __( 'bitevio full menu', 'bitevio-online-ordering' );
	}
	/** Icon. */
	public function get_icon() {
		return 'eicon-menu-card';
	}
	/** Controls. */
	protected function register_controls() {
		$this->start_content();
		// RUN MENU T4: categories as tabs (new default) or the one long list of plugin 2.5.
		$this->add_control(
			'category_layout',
			array(
				'label'   => __( 'Category layout', 'bitevio-online-ordering' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => 'tabs',
				'options' => array(
					'tabs' => __( 'Tabs: the dishes change in place (new)', 'bitevio-online-ordering' ),
					'list' => __( 'One long list (old)', 'bitevio-online-ordering' ),
				),
			)
		);
		$this->full_control();
		$this->layout_controls();
		$this->switcher( 'photos', __( 'Photos', 'bitevio-online-ordering' ) );
		$this->switcher( 'descriptions', __( 'Descriptions', 'bitevio-online-ordering' ) );
		$this->switcher( 'headings', __( 'Category headings', 'bitevio-online-ordering' ) );
		$this->add_control(
			'categories',
			array(
				'label'       => __( 'Only these categories (optional)', 'bitevio-online-ordering' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'placeholder' => __( 'For example: Pizza, Pasta', 'bitevio-online-ordering' ),
			)
		);
		$this->end_controls_section();
		$this->style_controls(true);
	}
	/** Output. */
	protected function render() {
		$s = $this->get_settings_for_display();
		self::draw(
			$s,
			function () use ( $s ) {
				return WebFymt_Render::menu(
					array(
						'layout'          => (string) ( $s['layout'] ?? '' ),
						'columns'         => (string) ( $s['columns'] ?? '' ),
						'photos'          => self::yes( $s, 'photos' ),
						'descriptions'    => self::yes( $s, 'descriptions' ),
						'headings'        => self::yes( $s, 'headings' ),
						'categories'      => (string) ( $s['categories'] ?? '' ),
						'category_layout' => (string) ( $s['category_layout'] ?? 'tabs' ),
						'full'            => (string) ( $s['full'] ?? '' ),
					)
				);
			}
		);
	}
}

/**
 * Selected dishes (one category, or chosen dish ids).
 */
class WebFymt_Widget_Dishes extends WebFymt_Widget_Base {
	/** Name. */
	public function get_name() {
		return 'webfymt-dishes';
	}
	/** Title. */
	public function get_title() {
		return __( 'bitevio featured dishes', 'bitevio-online-ordering' );
	}
	/** Icon. */
	public function get_icon() {
		return 'eicon-gallery-grid';
	}
	/** Controls. */
	protected function register_controls() {
		$this->start_content();
		$this->add_control(
			'category',
			array(
				'label'       => __( 'Category', 'bitevio-online-ordering' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'placeholder' => __( 'For example: Pizza', 'bitevio-online-ordering' ),
			)
		);
		$this->add_control(
			'dishes',
			array(
				'label'       => __( 'Or dish ids, separated by commas', 'bitevio-online-ordering' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'description' => __( 'The ids are listed in bitevio Ordering > Menu on your site.', 'bitevio-online-ordering' ),
			)
		);
		$this->layout_controls();
		$this->switcher( 'photos', __( 'Photos', 'bitevio-online-ordering' ) );
		$this->switcher( 'descriptions', __( 'Descriptions', 'bitevio-online-ordering' ) );
		$this->switcher( 'popular', __( 'Most popular dishes (photo cards)', 'bitevio-online-ordering' ), '' );
		$this->end_controls_section();
		$this->style_controls(true);
	}
	/** Output. */
	protected function render() {
		$s = $this->get_settings_for_display();
		self::draw(
			$s,
			function () use ( $s ) {
				return WebFymt_Blocks::shortcode_dishes(
					array(
						'category'     => (string) ( $s['category'] ?? '' ),
						'dishes'       => (string) ( $s['dishes'] ?? '' ),
						'layout'       => (string) ( $s['layout'] ?? '' ),
						'columns'      => (string) ( $s['columns'] ?? '' ),
						'photos'       => self::yes( $s, 'photos' ),
						'descriptions' => self::yes( $s, 'descriptions' ),
						'popular'      => self::yes( $s, 'popular' ),
						'headings'     => self::yes( $s, 'popular' ),
					)
				);
			}
		);
	}
}

/**
 * The "Order online" button.
 */
class WebFymt_Widget_Button extends WebFymt_Widget_Base {
	/** Name. */
	public function get_name() {
		return 'webfymt-order-button';
	}
	/** Title. */
	public function get_title() {
		return __( 'bitevio order button', 'bitevio-online-ordering' );
	}
	/** Icon. */
	public function get_icon() {
		return 'eicon-button';
	}
	/** Controls. */
	protected function register_controls() {
		$this->start_content();
		$this->add_control(
			'text',
			array(
				'label'       => __( 'Button text (optional)', 'bitevio-online-ordering' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'placeholder' => __( 'Order online', 'bitevio-online-ordering' ),
			)
		);
		$this->add_control(
			'dish',
			array(
				'label' => __( 'Open at this dish id (optional)', 'bitevio-online-ordering' ),
				'type'  => \Elementor\Controls_Manager::TEXT,
			)
		);
		$this->add_control(
			'align',
			array(
				'label'   => __( 'Alignment', 'bitevio-online-ordering' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => 'left',
				'options' => array(
					'left'   => __( 'Left', 'bitevio-online-ordering' ),
					'center' => __( 'Centre', 'bitevio-online-ordering' ),
					'right'  => __( 'Right', 'bitevio-online-ordering' ),
					'full'   => __( 'Full width', 'bitevio-online-ordering' ),
				),
			)
		);
		$this->end_controls_section();
		$this->style_controls();
	}
	/** Output. */
	protected function render() {
		$s = $this->get_settings_for_display();
		self::draw(
			$s,
			function () use ( $s ) {
				return WebFymt_Blocks::shortcode_button(
					array(
						'text'  => (string) ( $s['text'] ?? '' ),
						'dish'  => (string) ( $s['dish'] ?? '' ),
						'align' => (string) ( $s['align'] ?? 'left' ),
					)
				);
			}
		);
	}
}

/**
 * Opening hours with open/closed status.
 */
class WebFymt_Widget_Hours extends WebFymt_Widget_Base {
	/** Name. */
	public function get_name() {
		return 'webfymt-hours';
	}
	/** Title. */
	public function get_title() {
		return __( 'bitevio opening hours', 'bitevio-online-ordering' );
	}
	/** Icon. */
	public function get_icon() {
		return 'eicon-clock-o';
	}
	/** Controls. */
	protected function register_controls() {
		$this->start_content();
		$this->switcher( 'title', __( 'Show the heading', 'bitevio-online-ordering' ) );
		$this->switcher( 'badge', __( 'Only the open/closed badge', 'bitevio-online-ordering' ), '' );
		$this->full_control();
		$this->end_controls_section();
		$this->style_controls();
	}
	/** Output. */
	protected function render() {
		$s = $this->get_settings_for_display();
		self::draw(
			$s,
			function () use ( $s ) {
				return WebFymt_Render::hours(
					array(
						'title' => self::yes( $s, 'title' ),
						'badge' => self::yes( $s, 'badge' ),
						'full'  => (string) ( $s['full'] ?? '' ),
					)
				);
			}
		);
	}
}

/**
 * Cover banner with logo, name and status.
 */
class WebFymt_Widget_Banner extends WebFymt_Widget_Base {
	/** Name. */
	public function get_name() {
		return 'webfymt-banner';
	}
	/** Title. */
	public function get_title() {
		return __( 'bitevio banner', 'bitevio-online-ordering' );
	}
	/** Icon. */
	public function get_icon() {
		return 'eicon-header';
	}
	/** Controls. */
	protected function register_controls() {
		$this->start_content();
		$this->switcher( 'button', __( 'Show the order button', 'bitevio-online-ordering' ) );
		$this->full_control();
		$this->end_controls_section();
		$this->style_controls();
	}
	/** Output. */
	protected function render() {
		$s = $this->get_settings_for_display();
		self::draw(
			$s,
			function () use ( $s ) {
				return WebFymt_Blocks::shortcode_banner(
					array(
						'button' => self::yes( $s, 'button' ),
						'full'   => (string) ( $s['full'] ?? '' ),
					)
				);
			}
		);
	}
}

/**
 * Guest links: book a table, gift cards, allergen guide, choose a location (bitevio 2.2.0).
 */
class WebFymt_Widget_Links extends WebFymt_Widget_Base {
	/** Name. */
	public function get_name() {
		return 'webfymt-links';
	}
	/** Title. */
	public function get_title() {
		return __( 'bitevio guest links', 'bitevio-online-ordering' );
	}
	/** Icon. */
	public function get_icon() {
		return 'eicon-link';
	}
	/** Controls. */
	protected function register_controls() {
		$this->start_content();
		$this->switcher( 'locations', __( 'Choose your restaurant', 'bitevio-online-ordering' ) );
		$this->switcher( 'reserve', __( 'Book a table', 'bitevio-online-ordering' ) );
		$this->switcher( 'gift', __( 'Gift cards', 'bitevio-online-ordering' ) );
		$this->switcher( 'allergens', __( 'Allergens and nutrition', 'bitevio-online-ordering' ) );
		$this->end_controls_section();
		$this->style_controls();
	}
	/** Output. */
	protected function render() {
		$s = $this->get_settings_for_display();
		self::draw(
			$s,
			function () use ( $s ) {
				return WebFymt_Render::links(
					array(
						'locations' => self::yes( $s, 'locations' ),
						'reserve'   => self::yes( $s, 'reserve' ),
						'gift'      => self::yes( $s, 'gift' ),
						'allergens' => self::yes( $s, 'allergens' ),
					)
				);
			}
		);
	}
}
/**
 * RUN PLUGIN W1: the menu as category tabs (one category at a time).
 */
class WebFymt_Widget_Tabs extends WebFymt_Widget_Base {
	/** Name. */
	public function get_name() {
		return 'webfymt-category-tabs';
	}
	/** Title. */
	public function get_title() {
		return __( 'bitevio menu in tabs', 'bitevio-online-ordering' );
	}
	/** Icon. */
	public function get_icon() {
		return 'eicon-tabs';
	}
	/** The small tabs script. */
	public function get_script_depends() {
		return array( 'webfymt-tabs' );
	}
	/** Controls. */
	protected function register_controls() {
		$this->start_content();
		$this->add_control(
			'categories',
			array(
				'label'       => __( 'Categories', 'bitevio-online-ordering' ),
				'type'        => \Elementor\Controls_Manager::SELECT2,
				'multiple'    => true,
				'options'     => self::category_options(),
				'description' => __( 'None chosen = all categories.', 'bitevio-online-ordering' ),
			)
		);
		$this->layout_controls();
		$this->switcher( 'photos', __( 'Photos', 'bitevio-online-ordering' ) );
		$this->switcher( 'descriptions', __( 'Descriptions', 'bitevio-online-ordering' ) );
		$this->full_control();
		$this->end_controls_section();
		$this->style_controls( true );
	}
	/** Output. */
	protected function render() {
		$s = $this->get_settings_for_display();
		self::draw(
			$s,
			function () use ( $s ) {
				return WebFymt_Render::tabs(
					array(
						'categories'   => is_array( $s['categories'] ?? null ) ? $s['categories'] : (string) ( $s['categories'] ?? '' ),
						'layout'       => (string) ( $s['layout'] ?? '' ),
						'columns'      => (string) ( $s['columns'] ?? '' ),
						'photos'       => self::yes( $s, 'photos' ),
						'descriptions' => self::yes( $s, 'descriptions' ),
						'full'         => (string) ( $s['full'] ?? '' ),
					)
				);
			}
		);
	}
}

/**
 * RUN PLUGIN W1: one dish, large, with an "Add to order" button.
 */
class WebFymt_Widget_Dish extends WebFymt_Widget_Base {
	/** Name. */
	public function get_name() {
		return 'webfymt-dish';
	}
	/** Title. */
	public function get_title() {
		return __( 'bitevio one dish', 'bitevio-online-ordering' );
	}
	/** Icon. */
	public function get_icon() {
		return 'eicon-image-box';
	}
	/** Controls. */
	protected function register_controls() {
		$this->start_content();
		$this->add_control(
			'dish',
			array(
				'label'   => __( 'Dish', 'bitevio-online-ordering' ),
				'type'    => \Elementor\Controls_Manager::SELECT2,
				'options' => self::dish_options(),
				'default' => '',
			)
		);
		$this->add_control(
			'text',
			array(
				'label'       => __( 'Button text', 'bitevio-online-ordering' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'placeholder' => __( 'Add to order', 'bitevio-online-ordering' ),
			)
		);
		$this->add_control(
			'layout',
			array(
				'label'   => __( 'Layout', 'bitevio-online-ordering' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => 'side',
				'options' => array(
					'side'  => __( 'Photo beside the text', 'bitevio-online-ordering' ),
					'stack' => __( 'Photo above the text', 'bitevio-online-ordering' ),
				),
			)
		);
		$this->switcher( 'photos', __( 'Photos', 'bitevio-online-ordering' ) );
		$this->switcher( 'descriptions', __( 'Descriptions', 'bitevio-online-ordering' ) );
		$this->end_controls_section();
		$this->style_controls();
	}
	/** Output. */
	protected function render() {
		$s = $this->get_settings_for_display();
		self::draw(
			$s,
			function () use ( $s ) {
				return WebFymt_Render::single_dish(
					array(
						'dish'         => (string) ( $s['dish'] ?? '' ),
						'text'         => (string) ( $s['text'] ?? '' ),
						'layout'       => (string) ( $s['layout'] ?? 'side' ),
						'photos'       => self::yes( $s, 'photos' ),
						'descriptions' => self::yes( $s, 'descriptions' ),
					)
				);
			}
		);
	}
}

/**
 * RUN PLUGIN W1: the offer that is on right now, as a big banner (hidden when none is on).
 */
class WebFymt_Widget_Offer extends WebFymt_Widget_Base {
	/** Name. */
	public function get_name() {
		return 'webfymt-offer';
	}
	/** Title. */
	public function get_title() {
		return __( 'bitevio offer banner', 'bitevio-online-ordering' );
	}
	/** Icon. */
	public function get_icon() {
		return 'eicon-call-to-action';
	}
	/** Controls. */
	protected function register_controls() {
		$this->start_content();
		$this->add_control(
			'offer',
			array(
				'label'       => __( 'Which offer', 'bitevio-online-ordering' ),
				'type'        => \Elementor\Controls_Manager::SELECT,
				'default'     => '',
				'options'     => array(
					''  => __( 'The first one that is on', 'bitevio-online-ordering' ),
					'2' => __( 'The second one', 'bitevio-online-ordering' ),
					'3' => __( 'The third one', 'bitevio-online-ordering' ),
				),
				'description' => __( 'Offers are made in your bitevio dashboard under Offers. With no offer on, visitors see nothing.', 'bitevio-online-ordering' ),
			)
		);
		$this->switcher( 'button', __( 'Show the order button', 'bitevio-online-ordering' ) );
		$this->add_control(
			'text',
			array(
				'label'       => __( 'Button text', 'bitevio-online-ordering' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'placeholder' => __( 'Order now', 'bitevio-online-ordering' ),
			)
		);
		$this->end_controls_section();
		$this->style_controls();
	}
	/** Output. */
	protected function render() {
		$s = $this->get_settings_for_display();
		self::draw(
			$s,
			function () use ( $s ) {
				return WebFymt_Render::offer(
					array(
						'offer'  => (string) ( $s['offer'] ?? '' ),
						'button' => self::yes( $s, 'button' ),
						'text'   => (string) ( $s['text'] ?? '' ),
					)
				);
			}
		);
	}
}

/**
 * RUN PLUGIN W1: the stamp card (only when it is on in bitevio). Guest ratings are never shown:
 * guests were told only the restaurant sees them.
 */
class WebFymt_Widget_Stamps extends WebFymt_Widget_Base {
	/** Name. */
	public function get_name() {
		return 'webfymt-stamp-card';
	}
	/** Title. */
	public function get_title() {
		return __( 'bitevio stamp card', 'bitevio-online-ordering' );
	}
	/** Icon. */
	public function get_icon() {
		return 'eicon-rating';
	}
	/** Controls. */
	protected function register_controls() {
		$this->start_content();
		$this->switcher( 'title', __( 'Show the heading', 'bitevio-online-ordering' ) );
		$this->switcher( 'button', __( 'Show the order button', 'bitevio-online-ordering' ) );
		$this->end_controls_section();
		$this->style_controls();
	}
	/** Output. */
	protected function render() {
		$s = $this->get_settings_for_display();
		self::draw(
			$s,
			function () use ( $s ) {
				return WebFymt_Render::stamp_card(
					array(
						'title'  => self::yes( $s, 'title' ),
						'button' => self::yes( $s, 'button' ),
					)
				);
			}
		);
	}
}


/**
 * RUN MARKET W1 (2.7.0): the ten new widgets share one class; each subclass only names its kind.
 */
abstract class WebFymt_Widget_New extends WebFymt_Widget_Base {
	/** The render method in WebFymt_Widgets. */
	abstract protected function kind();
	/** Title and icon. */
	abstract protected function meta();
	/** Name. */
	public function get_name() {
		return 'bitevio-' . str_replace( '_', '-', $this->kind() );
	}
	/** Title. */
	public function get_title() {
		return $this->meta()[0];
	}
	/** Icon. */
	public function get_icon() {
		return $this->meta()[1];
	}
	/** The widgets script. */
	public function get_script_depends() {
		return array( 'webfymt-widgets' );
	}
	/** Controls: the widget's own, then Style and Design. */
	protected function register_controls() {
		$this->start_content();
		$k    = $this->kind();
		$cats = array( 'popular' => __( 'Popular', 'bitevio-online-ordering' ) ) + self::category_options();
		if ( in_array( $k, array( 'category_products', 'dish_slider' ), true ) ) {
			$this->add_control( 'categories', array( 'label' => __( 'Categories', 'bitevio-online-ordering' ), 'type' => \Elementor\Controls_Manager::SELECT2, 'multiple' => true, 'options' => $cats, 'description' => __( 'None chosen = all categories.', 'bitevio-online-ordering' ) ) );
		}
		if ( in_array( $k, array( 'category_products', 'featured_dishes' ), true ) ) {
			$this->add_control( 'layout', array( 'label' => __( 'Layout', 'bitevio-online-ordering' ), 'type' => \Elementor\Controls_Manager::SELECT, 'default' => 'grid', 'options' => array( 'grid' => __( 'Grid', 'bitevio-online-ordering' ), 'list' => __( 'List', 'bitevio-online-ordering' ) ) ) );
		}
		if ( in_array( $k, array( 'category_products', 'dish_slider', 'featured_dishes' ), true ) ) {
			$this->add_control( 'count', array( 'label' => __( 'How many dishes', 'bitevio-online-ordering' ), 'type' => \Elementor\Controls_Manager::NUMBER, 'min' => 1, 'max' => 48, 'default' => WebFymt_Widgets::OPTIONS[ $k ]['count'] ) );
		}
		if ( 'deal' === $k ) {
			$this->add_control( 'title', array( 'label' => __( 'Heading', 'bitevio-online-ordering' ), 'type' => \Elementor\Controls_Manager::TEXT, 'placeholder' => __( 'Deal of the day', 'bitevio-online-ordering' ) ) );
		}
		if ( 'category_list' === $k ) {
			$this->add_control( 'style', array( 'label' => __( 'Look', 'bitevio-online-ordering' ), 'type' => \Elementor\Controls_Manager::SELECT, 'default' => 'tiles', 'options' => array( 'tiles' => __( 'Tiles', 'bitevio-online-ordering' ), 'chips' => __( 'Chips', 'bitevio-online-ordering' ) ) ) );
		}
		if ( 'search' === $k ) {
			$this->add_control( 'placeholder', array( 'label' => __( 'Text in the search box', 'bitevio-online-ordering' ), 'type' => \Elementor\Controls_Manager::TEXT, 'placeholder' => __( 'Search the menu', 'bitevio-online-ordering' ) ) );
		}
		if ( 'floating_cart' === $k ) {
			$this->add_control( 'position', array( 'label' => __( 'Side', 'bitevio-online-ordering' ), 'type' => \Elementor\Controls_Manager::SELECT, 'default' => 'end', 'options' => array( 'end' => __( 'Right (left on right-to-left sites)', 'bitevio-online-ordering' ), 'start' => __( 'Left (right on right-to-left sites)', 'bitevio-online-ordering' ) ) ) );
			$this->add_control( 'empty', array( 'label' => __( 'While the basket is empty', 'bitevio-online-ordering' ), 'type' => \Elementor\Controls_Manager::SELECT, 'default' => 'hide', 'options' => array( 'hide' => __( 'Hide', 'bitevio-online-ordering' ), 'show' => __( 'Show', 'bitevio-online-ordering' ) ) ) );
		}
		if ( 'app_buttons' === $k ) {
			$this->add_control( 'align', array( 'label' => __( 'Alignment', 'bitevio-online-ordering' ), 'type' => \Elementor\Controls_Manager::SELECT, 'default' => 'start', 'options' => array( 'start' => __( 'Start', 'bitevio-online-ordering' ), 'center' => __( 'Centre', 'bitevio-online-ordering' ), 'end' => __( 'End', 'bitevio-online-ordering' ) ) ) );
		}
		$this->end_controls_section();
		$this->style_controls( in_array( $k, array( 'category_products', 'dish_slider', 'featured_dishes', 'search' ), true ) );
	}
	/** Output. */
	protected function render() {
		$s = $this->get_settings_for_display();
		$k = $this->kind();
		self::draw(
			$s,
			function () use ( $s, $k ) {
				return WebFymt_Widgets::$k( $s );
			}
		);
	}
}

/** Category products. */
class WebFymt_Widget_Category_Products extends WebFymt_Widget_New {
	/** Kind. */
	protected function kind() { return 'category_products'; }
	/** Meta. */
	protected function meta() { return array( __( 'bitevio category products', 'bitevio-online-ordering' ), 'eicon-products' ); }
}
/** Dish slider. */
class WebFymt_Widget_Dish_Slider extends WebFymt_Widget_New {
	/** Kind. */
	protected function kind() { return 'dish_slider'; }
	/** Meta. */
	protected function meta() { return array( __( 'bitevio dish slider', 'bitevio-online-ordering' ), 'eicon-slider-push' ); }
}
/** Featured dishes. */
class WebFymt_Widget_Featured_Dishes extends WebFymt_Widget_New {
	/** Kind. */
	protected function kind() { return 'featured_dishes'; }
	/** Meta. */
	protected function meta() { return array( __( 'bitevio featured dishes', 'bitevio-online-ordering' ), 'eicon-star' ); }
}
/** Deal of the day. */
class WebFymt_Widget_Deal extends WebFymt_Widget_New {
	/** Kind. */
	protected function kind() { return 'deal'; }
	/** Meta. */
	protected function meta() { return array( __( 'bitevio deal of the day', 'bitevio-online-ordering' ), 'eicon-countdown' ); }
}
/** Category list. */
class WebFymt_Widget_Category_List extends WebFymt_Widget_New {
	/** Kind. */
	protected function kind() { return 'category_list'; }
	/** Meta. */
	protected function meta() { return array( __( 'bitevio category list', 'bitevio-online-ordering' ), 'eicon-bullet-list' ); }
}
/** Dish search. */
class WebFymt_Widget_Search extends WebFymt_Widget_New {
	/** Kind. */
	protected function kind() { return 'search'; }
	/** Meta. */
	protected function meta() { return array( __( 'bitevio dish search', 'bitevio-online-ordering' ), 'eicon-search' ); }
}
/** Open now badge. */
class WebFymt_Widget_Open_Badge extends WebFymt_Widget_New {
	/** Kind. */
	protected function kind() { return 'open_badge'; }
	/** Meta. */
	protected function meta() { return array( __( 'bitevio open now badge', 'bitevio-online-ordering' ), 'eicon-clock-o' ); }
}
/** Floating cart. */
class WebFymt_Widget_Floating_Cart extends WebFymt_Widget_New {
	/** Kind. */
	protected function kind() { return 'floating_cart'; }
	/** Meta. */
	protected function meta() { return array( __( 'bitevio floating cart', 'bitevio-online-ordering' ), 'eicon-cart-medium' ); }
}
/** Reviews. */
class WebFymt_Widget_Reviews extends WebFymt_Widget_New {
	/** Kind. */
	protected function kind() { return 'reviews'; }
	/** Meta. */
	protected function meta() { return array( __( 'bitevio reviews', 'bitevio-online-ordering' ), 'eicon-rating' ); }
}
/** App download buttons. */
class WebFymt_Widget_App_Buttons extends WebFymt_Widget_New {
	/** Kind. */
	protected function kind() { return 'app_buttons'; }
	/** Meta. */
	protected function meta() { return array( __( 'bitevio app download buttons', 'bitevio-online-ordering' ), 'eicon-download-button' ); }
}
