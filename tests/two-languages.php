<?php
/**
 * A store in Arabic and English with Polylang, which reads the same wpml-config.xml as WPML: makes the two languages, types a
 * title and a description, and translates them. two-languages.sh then opens the store in each language.
 *
 * @package AHWT
 */

// phpcs:disable
$model     = PLL()->model;
$languages = isset( $model->languages ) && is_object( $model->languages ) && method_exists( $model->languages, 'add' ) ? $model->languages : null;
foreach ( array( array( 'English', 'en', 'en_US', 0, 'us' ), array( 'العربية', 'ar', 'ar', 1, 'arab' ) ) as $n => $l ) {
	$one   = array( 'name' => $l[0], 'slug' => $l[1], 'locale' => $l[2], 'rtl' => $l[3], 'term_group' => $n, 'flag' => $l[4] );
	$added = $languages ? $languages->add( $one ) : $model->add_language( $one );
	if ( is_wp_error( $added ) ) {
		echo 'FAIL ' . implode( ' / ', $added->get_error_messages() ) . "\n";
		exit( 1 );
	}
}
update_option( 'woocommerce_' . AHWT_ID . '_settings', array( 'enabled' => 'yes', 'title' => 'Pay by wallet', 'description' => 'Send the total from your phone.', 'vodafone' => '01012345678', 'holder' => 'Mona Ali' ) );

$arabic = $model->get_language( 'ar' );
$words  = new PLL_MO();
foreach ( array( 'Pay by wallet' => 'ادفع بالمحفظة', 'Send the total from your phone.' => 'حوّل المبلغ من هاتفك.', '01012345678' => 'wrong', 'Mona Ali' => 'wrong' ) as $from => $to ) {
	$words->add_entry( $words->make_entry( $from, $to ) );
}
$words->export_to_db( $arabic );
echo "ok   two languages\n";
