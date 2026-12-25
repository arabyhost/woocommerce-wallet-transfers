<?php
/**
 * A store in two languages, with Polylang, which reads the same wpml-config.xml as WPML.
 * Run twice: `wp eval-file two-languages.php add`, then `wp eval-file two-languages.php`.
 *
 * @package AHWT
 */

// phpcs:disable
$option = 'woocommerce_' . AHWT_ID . '_settings';

if ( array( 'add' ) === $args ) {
	$languages = PLL()->model->languages ?? null;
	foreach ( array( array( 'العربية', 'ar', 1 ), array( 'English', 'en_US', 0 ) ) as $n => $l ) {
		$one   = array( 'name' => $l[0], 'slug' => substr( $l[1], 0, 2 ), 'locale' => $l[1], 'rtl' => $l[2], 'term_group' => $n, 'flag' => '' );
		$added = is_object( $languages ) && method_exists( $languages, 'add' ) ? $languages->add( $one ) : PLL()->model->add_language( $one );
		if ( is_wp_error( $added ) ) {
			fwrite( STDERR, $added->get_error_message() . "\n" );
			exit( 1 );
		}
	}
	update_option( $option, array( 'enabled' => 'yes', 'title' => 'Pay by wallet', 'description' => 'Send the total from your phone.', 'vodafone' => '01012345678', 'holder' => 'Mona Ali' ) );
	echo "two languages\n";
	return;
}

$failed = 0;
$check  = function ( $what, $ok ) use ( &$failed ) {
	echo ( $ok ? 'ok   ' : 'FAIL ' ) . $what . "\n";
	$failed += $ok ? 0 : 1;
};

$known = simplexml_load_file( dirname( AHWT_FILE ) . '/wpml-config.xml' );
$outer = $known->{'admin-texts'}->key;
$check( 'the file names our settings', $option === (string) $outer['name'] );
$fields = ( new AHWT_Gateway() )->form_fields;
foreach ( $outer->key as $key ) {
	$check( "the setting “{$key['name']}” exists", isset( $fields[ (string) $key['name'] ] ) );
}

$words = new PLL_MO();
foreach ( array( 'Pay by wallet' => 'ادفع بالمحفظة', 'Send the total from your phone.' => 'حوّل المبلغ من هاتفك.', '01012345678' => 'wrong', 'Mona Ali' => 'wrong' ) as $from => $to ) {
	$words->add_entry( $words->make_entry( $from, $to ) );
}
$GLOBALS['l10n']['pll_string'] = $words;
$gateway                       = new AHWT_Gateway();
$check( 'the title is translated', 'ادفع بالمحفظة' === $gateway->title );
$check( 'the description is translated', 'حوّل المبلغ من هاتفك.' === $gateway->description );
$check( 'the number stays as typed', '01012345678' === $gateway->get_option( 'vodafone' ) );
$check( 'the holder\'s name stays as typed', 'Mona Ali' === $gateway->get_option( 'holder' ) );

exit( $failed ? 1 : 0 );
