<?php
/**
 * Runs when the plugin is deleted: the settings go. Receipts stay with their orders, because they are the shop's payment records.
 *
 * @package AHWT
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'woocommerce_ahwt_wallet_settings' );
