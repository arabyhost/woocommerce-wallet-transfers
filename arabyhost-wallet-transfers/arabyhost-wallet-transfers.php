<?php
/**
 * Plugin Name:          ArabyHost Wallet Transfers for WooCommerce
 * Plugin URI:           https://arabyhost.com/en/guides/woocommerce-vodafone-cash-instapay/
 * Description:          Take Vodafone Cash, InstaPay and other Egyptian wallet transfers at checkout. The buyer sees your number and the exact amount, uploads a picture of the transfer, and you approve it from the order.
 * Version:              1.0.1
 * Requires at least:    6.4
 * Requires PHP:         7.4
 * Requires Plugins:     woocommerce
 * WC requires at least: 8.2
 * WC tested up to:      11.4
 * Author:               ArabyHost
 * Author URI:           https://arabyhost.com/en/
 * License:              GPL-2.0-or-later
 * License URI:          https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:          arabyhost-wallet-transfers
 * Domain Path:          /languages
 *
 * @package AHWT
 */

defined( 'ABSPATH' ) || exit;

define( 'AHWT_VERSION', '1.0.1' );
define( 'AHWT_FILE', __FILE__ );
define( 'AHWT_ID', 'ahwt_wallet' );

add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', AHWT_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', AHWT_FILE, true );
		}
	}
);

add_action(
	'init',
	static function () {
		// The Arabic texts come with the plugin, so a store reads them before a language pack exists.
		load_plugin_textdomain( 'arabyhost-wallet-transfers', false, dirname( plugin_basename( AHWT_FILE ) ) . '/languages' ); // phpcs:ignore PluginCheck.CodeAnalysis.DiscouragedFunctions.load_plugin_textdomainFound
	}
);

add_action(
	'plugins_loaded',
	static function () {
		if ( ! class_exists( 'WC_Payment_Gateway' ) ) {
			return;
		}

		require_once __DIR__ . '/includes/class-ahwt-ways.php';
		require_once __DIR__ . '/includes/class-ahwt-gateway.php';
		require_once __DIR__ . '/includes/class-ahwt-receipts.php';
		require_once __DIR__ . '/includes/class-ahwt-order-screen.php';

		add_filter(
			'woocommerce_payment_gateways',
			static function ( $gateways ) {
				$gateways[] = AHWT_Gateway::class;

				return $gateways;
			}
		);

		AHWT_Receipts::hook();
		AHWT_Order_Screen::hook();
	}
);

add_action(
	'woocommerce_blocks_payment_method_type_registration',
	static function ( $registry ) {
		require_once __DIR__ . '/includes/class-ahwt-blocks.php';
		$registry->register( new AHWT_Blocks() );
	}
);

add_filter(
	'plugin_action_links_' . plugin_basename( __FILE__ ),
	static function ( $links ) {
		$url = admin_url( 'admin.php?page=wc-settings&tab=checkout&section=' . AHWT_ID );
		array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'arabyhost-wallet-transfers' ) . '</a>' );

		return $links;
	}
);
