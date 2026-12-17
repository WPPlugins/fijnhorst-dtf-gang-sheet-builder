<?php
/**
 * Plugin Name: Fijnhorst DTF Gang Sheet Builder
 * Plugin URI: https://builder.fijnhorst.co.za
 * Description: Let customers build a DTF gang sheet on your product pages and pay through your existing WooCommerce checkout, using the hosted Fijnhorst builder.
 * Version: 1.0.0
 * Requires at least: 6.5
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * Author: Fijnhorst
 * Author URI: https://fijnhorst.co.za
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: fijnhorst-dtf-gang-sheet-builder
 * WC requires at least: 8.0
 * WC tested up to: 11.3
 *
 * @package GangsheetBuilderForDtf
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'GANGSHEET_FIJNHORST_VERSION', '1.0.0' );
define( 'GANGSHEET_FIJNHORST_FILE', __FILE__ );
define( 'GANGSHEET_FIJNHORST_DIR', plugin_dir_path( __FILE__ ) );
define( 'GANGSHEET_FIJNHORST_URL', plugin_dir_url( __FILE__ ) );

add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', GANGSHEET_FIJNHORST_FILE, true );
		}
	}
);

add_action(
	'plugins_loaded',
	static function () {
		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action(
				'admin_notices',
				static function () {
					echo '<div class="notice notice-error"><p>';
					echo esc_html__( 'Fijnhorst DTF Gang Sheet Builder needs WooCommerce.', 'fijnhorst-dtf-gang-sheet-builder' );
					echo '</p></div>';
				}
			);
			return;
		}

		require_once GANGSHEET_FIJNHORST_DIR . 'includes/class-settings.php';
		require_once GANGSHEET_FIJNHORST_DIR . 'includes/class-api.php';
		require_once GANGSHEET_FIJNHORST_DIR . 'includes/class-product.php';
		require_once GANGSHEET_FIJNHORST_DIR . 'includes/class-cart.php';
		require_once GANGSHEET_FIJNHORST_DIR . 'includes/class-order.php';
		require_once GANGSHEET_FIJNHORST_DIR . 'includes/class-plugin.php';

		Gangsheet_Fijnhorst_Plugin::instance()->init();
	}
);
