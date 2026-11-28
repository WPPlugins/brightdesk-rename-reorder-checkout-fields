<?php
/**
 * Plugin Name: BrightDesk Rename & Reorder Checkout Fields
 * Description: Edit built-in WooCommerce checkout fields and transfer your settings as JSON.
 * Version: 1.0.0
 * Author: BrightDesk Apps
 * Requires at least: 6.6
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * WC requires at least: 9.0
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html
 * Text Domain: brightdesk-rename-reorder-checkout-fields
 *
 * @package BrightDeskCheckoutFieldEditor
 */

namespace BrightDesk\CheckoutFieldEditor;

use Automattic\WooCommerce\Utilities\FeaturesUtil;

defined( 'ABSPATH' ) || exit;

/**
 * Register the field rules and merchant editor after WooCommerce loads.
 */
function load(): void {
	if ( ! function_exists( 'WC' ) || version_compare( WC()->version, '9.0', '<' ) ) {
		return;
	}

	require_once __DIR__ . '/includes/settings.php';
	require_once __DIR__ . '/includes/class-core-fields.php';
	require_once __DIR__ . '/includes/admin.php';

	( new Core_Fields( __NAMESPACE__ . '\\read_field_settings' ) )->register();
}
add_action( 'plugins_loaded', __NAMESPACE__ . '\\load' );

/**
 * Declare support for HPOS and the Cart and Checkout blocks.
 */
function declare_compatibility(): void {
	if ( class_exists( FeaturesUtil::class ) ) {
		FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
	}
}
add_action( 'before_woocommerce_init', __NAMESPACE__ . '\\declare_compatibility' );
