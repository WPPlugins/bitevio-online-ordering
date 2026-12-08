<?php
/**
 * Elementor widgets (RUN PLUGIN W1: eight plus the banner and guest links, in the "bitevio" group).
 * Loaded only when Elementor is active. Each widget renders exactly like its block and shortcode
 * (WebFymt_Render), so the look and the data are the same everywhere.
 *
 * @package WebFymt_Online_Ordering
 */

defined( 'ABSPATH' ) || exit;

/**
 * Hooks into Elementor (nothing happens on sites without Elementor).
 */
class WebFymt_Elementor {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'elementor/elements/categories_registered', array( __CLASS__, 'category' ) );
		add_action( 'elementor/widgets/register', array( __CLASS__, 'widgets' ) );
	}

	/**
	 * Our own group in the Elementor panel.
	 *
	 * @param object $elements_manager Elementor's elements manager.
	 */
	public static function category( $elements_manager ) {
		$elements_manager->add_category(
			'bitevio',
			array(
				'title' => __( 'bitevio online ordering', 'bitevio-online-ordering' ),
				'icon'  => 'eicon-cart',
			)
		);
	}

	/**
	 * Registers the widgets (the classes need Elementor, so they are loaded only now).
	 *
	 * @param object $widgets_manager Elementor's widgets manager.
	 */
	public static function widgets( $widgets_manager ) {
		require_once WEBFYMT_DIR . 'includes/elementor-widgets.php';
		foreach ( array( 'WebFymt_Widget_Menu', 'WebFymt_Widget_Dishes', 'WebFymt_Widget_Button', 'WebFymt_Widget_Hours', 'WebFymt_Widget_Banner', 'WebFymt_Widget_Links', 'WebFymt_Widget_Tabs', 'WebFymt_Widget_Dish', 'WebFymt_Widget_Offer', 'WebFymt_Widget_Stamps',
			// RUN MARKET W1 (2.7.0).
			'WebFymt_Widget_Category_Products', 'WebFymt_Widget_Dish_Slider', 'WebFymt_Widget_Featured_Dishes', 'WebFymt_Widget_Deal', 'WebFymt_Widget_Category_List',
			'WebFymt_Widget_Search', 'WebFymt_Widget_Open_Badge', 'WebFymt_Widget_Floating_Cart', 'WebFymt_Widget_Reviews', 'WebFymt_Widget_App_Buttons' ) as $class ) {
			$widgets_manager->register( new $class() );
		}
	}
}
