<?php
/**
 * Test only, copied to mu-plugins: ?ahwt_check=1 prints what the buyer would read in the language of the page.
 *
 * @package AHWT
 */

// phpcs:disable
add_action( 'template_redirect', function () {
	if ( empty( $_GET['ahwt_check'] ) ) {
		return;
	}
	$gateway = new AHWT_Gateway();
	header( 'Content-Type: text/plain; charset=utf-8' );
	echo pll_current_language() . '|' . $gateway->title . '|' . $gateway->description . '|' . $gateway->get_option( 'vodafone' ) . '|' . $gateway->get_option( 'holder' ) . "\n";
	exit;
}, 1 );
