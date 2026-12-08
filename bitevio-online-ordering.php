<?php
/**
 * Plugin Name:       bitevio Online Ordering
 * Plugin URI:        https://bitevio.com/
 * Description:       Show your restaurant's menu, opening hours and an order button on your own WordPress site. Customers order without leaving your site; 0% commission.
 * Version:           2.7.2
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Author:            Brightness IT
 * Author URI:        https://bitevio.com/about
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       bitevio-online-ordering
 * Domain Path:       /languages
 *
 * @package WebFymt_Online_Ordering
 */

defined( 'ABSPATH' ) || exit;

define( 'WEBFYMT_VERSION', '2.7.2' );
define( 'WEBFYMT_FILE', __FILE__ );
define( 'WEBFYMT_DIR', plugin_dir_path( __FILE__ ) );
define( 'WEBFYMT_URL', plugin_dir_url( __FILE__ ) );
/**
 * Where bitevio lives: used when the owner pastes only an address name, and for connection codes.
 * A self-hosted bitevio can set it in wp-config.php before the plugin loads.
 */
if ( ! defined( 'WEBFYMT_DEFAULT_ORIGIN' ) ) {
	define( 'WEBFYMT_DEFAULT_ORIGIN', 'https://bitevio.com' );
}

require_once WEBFYMT_DIR . 'includes/class-webfymt-settings.php';
require_once WEBFYMT_DIR . 'includes/class-webfymt-api.php';
require_once WEBFYMT_DIR . 'includes/trait-webfymt-v3.php';
require_once WEBFYMT_DIR . 'includes/class-webfymt-render.php';
// RUN MARKET W1-W3 (2.7.0): the style controls and click behaviour of every widget, and the ten new widgets.
require_once WEBFYMT_DIR . 'includes/class-webfymt-design.php';
require_once WEBFYMT_DIR . 'includes/class-webfymt-widgets.php';
require_once WEBFYMT_DIR . 'includes/class-webfymt-assets.php';
require_once WEBFYMT_DIR . 'includes/class-webfymt-blocks.php';
require_once WEBFYMT_DIR . 'includes/class-webfymt-admin.php';
require_once WEBFYMT_DIR . 'includes/class-webfymt-admin-page.php';
require_once WEBFYMT_DIR . 'includes/class-webfymt-elementor.php';

/**
 * The plugin's own texts in every language of the site (languages/*.l10n.php, WordPress 6.5+), used
 * when the site is in one of them. WordPress.org language packs, if any, are used first.
 */
function webfymt_load_textdomain() {
	load_plugin_textdomain( 'bitevio-online-ordering', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
}
add_action( 'init', 'webfymt_load_textdomain' );

WebFymt_Assets::init();
WebFymt_Blocks::init();
WebFymt_Admin::init();
WebFymt_Elementor::init();
