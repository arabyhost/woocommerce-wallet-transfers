<?php
/**
 * Runs inside WordPress with WooCommerce: wp eval-file tests/run.php
 * Prints one line per check and stops with an error when any of them fails.
 */

define( 'AHWT_TESTS', true );
$failed = 0;
$check  = function ( $name, $ok ) use ( &$failed ) {
	echo ( $ok ? 'ok   ' : 'FAIL ' ) . $name . "\n";
	$failed += $ok ? 0 : 1;
};
$picture = function ( $seed, $name = 'receipt.png' ) {
	$path = tempnam( sys_get_temp_dir(), 'ahwt' );
	$img  = imagecreatetruecolor( 60, 60 );
	imagefill( $img, 0, 0, imagecolorallocate( $img, $seed % 255, 90, 120 ) );
	imagepng( $img, $path );
	return array( 'name' => $name, 'type' => 'image/png', 'tmp_name' => $path, 'error' => UPLOAD_ERR_OK, 'size' => filesize( $path ) );
};
$raw = function ( $bytes, $name ) {
	$path = tempnam( sys_get_temp_dir(), 'ahwt' );
	file_put_contents( $path, $bytes );
	return array( 'name' => $name, 'type' => 'image/jpeg', 'tmp_name' => $path, 'error' => UPLOAD_ERR_OK, 'size' => strlen( $bytes ) );
};
$order_with = function ( $method = 'ahwt_wallet' ) {
	$order = wc_create_order();
	$item  = new WC_Order_Item_Fee();
	$item->set_name( 'Shirt' );
	$item->set_total( 1250 );
	$order->add_item( $item );
	$order->set_currency( 'EGP' );
	$order->set_payment_method( $method );
	$order->set_billing_email( 'buyer@example.com' );
	$order->calculate_totals( false );
	$order->save();
	return $order;
};
$fresh = function ( $order ) {
	return wc_get_order( $order->get_id() );
};
$settings = function ( array $with ) {
	update_option( 'woocommerce_ahwt_wallet_settings', array_merge( array( 'enabled' => 'yes', 'title' => 'Wallet', 'description' => 'Transfer, then upload.' ), $with ) );
	return new AHWT_Gateway();
};

// Numbers.
$check( 'a number with spaces and Arabic digits', '01012345678' === AHWT_Ways::mobile( '٠١٠ ١٢٣٤ ٥٦٧٨' ) );
$check( 'a number with the country code', '01512345678' === AHWT_Ways::mobile( '+20 151 234 5678' ) );
$check( 'a landline or a short number is refused', '' === AHWT_Ways::mobile( '0223456789' ) && '' === AHWT_Ways::mobile( '0101234567' ) && '' === AHWT_Ways::mobile( '01312345678' ) );
$check( 'an InstaPay address', 'my.shop@instapay' === AHWT_Ways::instapay( ' My.Shop@InstaPay ' ) && '' === AHWT_Ways::instapay( 'shop@bank' ) );
$check( 'only InstaPay links', 'https://ipn.eg/S/shop/instapay/abc' === AHWT_Ways::link( 'https://ipn.eg/S/shop/instapay/abc' ) && '' === AHWT_Ways::link( 'https://ipn.eg.example.com/x' ) && '' === AHWT_Ways::link( 'javascript:alert(1)' ) );

// When the method shows.
update_option( 'woocommerce_currency', 'EGP' );
$check( 'the method is registered', isset( WC()->payment_gateways()->payment_gateways()['ahwt_wallet'] ) );
$check( 'hidden without a number', ! $settings( array() )->is_available() );
$check( 'shown with a number', $settings( array( 'vodafone' => '01012345678' ) )->is_available() );
update_option( 'woocommerce_currency', 'USD' );
$check( 'hidden when the store sells in dollars', ! $settings( array( 'vodafone' => '01012345678' ) )->is_available() );
update_option( 'woocommerce_currency', 'EGP' );
$gateway = $settings( array( 'vodafone' => '01012345678', 'instapay' => 'shop@instapay', 'instapay_link' => 'https://ipn.eg/S/shop/instapay/abc', 'holder' => 'Mona <b>A</b>' ) );

// What the buyer reads: the shop's words, or ours in the language of the store.
$check( 'the shop writes its own title', 'Wallet' === $gateway->title );
$ours = $settings( array( 'title' => '', 'description' => '', 'vodafone' => '01012345678' ) );
$check( 'an empty title shows ours', 'Vodafone Cash, InstaPay or another wallet' === $ours->title && '' !== $ours->description );
$gateway = $settings( $gateway->settings );

// Settings refuse a wrong number and keep the old one.
require_once WC_ABSPATH . 'includes/admin/class-wc-admin-settings.php';
$check( 'a wrong number is not saved', '01012345678' === $gateway->validate_vodafone_field( 'vodafone', '0101234' ) );
$check( 'a right number is saved clean', '01098765432' === $gateway->validate_vodafone_field( 'vodafone', '010 9876 5432' ) );

// The order.
$order = $order_with();
$out   = $gateway->process_payment( $order->get_id() );
$order = $fresh( $order );
$check( 'the order waits on hold', 'success' === $out['result'] && $order->has_status( 'on-hold' ) );
ob_start();
$gateway->after_order( $order->get_id() );
$html = ob_get_clean();
$check( 'the order page shows the numbers, the amount and the form', strpos( $html, '01012345678' ) && strpos( $html, 'shop@instapay' ) && strpos( $html, '1,250' ) && strpos( $html, 'multipart/form-data' ) );
$check( 'the holder name is escaped', false === strpos( $html, '<b>A</b>' ) && strpos( $html, 'Mona' ) );
ob_start();
$gateway->after_order( $order_with( 'cod' )->get_id() );
$check( 'nothing on orders paid another way', '' === ob_get_clean() );
ob_start();
$gateway->in_email( $order, false, true );
$mail = ob_get_clean();
$check( 'the e-mail carries the numbers and the amount', strpos( $mail, '01012345678' ) && strpos( $mail, '1,250' ) );
ob_start();
$gateway->in_email( $order, true, true );
$check( 'the shop\'s own e-mail does not', '' === ob_get_clean() );

// Receipts.
$media  = function () {
	return count( get_posts( array( 'post_type' => 'attachment', 'post_status' => 'any', 'numberposts' => -1 ) ) );
};
$before = $media(); // WooCommerce puts a placeholder picture there itself.
$check( 'a script named like a picture is refused', 'type' === AHWT_Receipts::store( $order, $raw( '<?php echo 1;', 'receipt.jpg' ) ) );
$check( 'an SVG is refused', 'type' === AHWT_Receipts::store( $order, $raw( '<svg xmlns="http://www.w3.org/2000/svg"><script>1</script></svg>', 'receipt.png' ) ) );
$check( 'an empty choice is told', 'none' === AHWT_Receipts::store( $order, array( 'error' => UPLOAD_ERR_NO_FILE, 'tmp_name' => '' ) ) );
$big = $picture( 3 );
file_put_contents( $big['tmp_name'], str_repeat( 'x', 5242881 ), FILE_APPEND );
clearstatcache();
$check( 'a picture over 5 MB is refused', 'size' === AHWT_Receipts::store( $order, $big ) );
$check( 'a picture is taken', 'sent' === AHWT_Receipts::store( $order, $picture( 10, '../../evil.php' ) ) );
$order = $fresh( $order );
$list  = AHWT_Receipts::of( $order );
$check( 'its name is ours, not the buyer\'s', 1 === count( $list ) && preg_match( '/^' . $order->get_id() . '-[a-z0-9]{32}\.bin$/', $list[0]['file'] ) );
$path = AHWT_Receipts::path( $order, $list[0]['file'] );
$check( 'it is on disk, in a closed folder', is_file( $path ) && is_file( dirname( $path ) . '/.htaccess' ) && is_file( dirname( $path ) . '/index.php' ) );
$check( 'the file by itself is not a picture', false === getimagesize( $path ) && false === strpos( file_get_contents( $path ), 'PNG' ) );
$same = $picture( 10 );
$check( 'the shop reads the picture it was', file_get_contents( $same['tmp_name'] ) === AHWT_Receipts::read( $order, $list[0]['file'] ) );
$kept = file_get_contents( $path );
file_put_contents( $path, substr( $kept, 0, -1 ) . chr( ord( substr( $kept, -1 ) ) ^ 1 ) );
$check( 'a changed file gives nothing', '' === AHWT_Receipts::read( $order, $list[0]['file'] ) );
file_put_contents( $path, 'x' );
$check( 'nor does a cut one', '' === AHWT_Receipts::read( $order, $list[0]['file'] ) );
file_put_contents( $path, $kept );
$old           = $order_with();
$old_list      = array( array( 'file' => $old->get_id() . '-' . str_repeat( 'a', 32 ) . '.png', 'type' => 'image/png', 'at' => time(), 'state' => 'new', 'same' => 0 ) );
copy( $same['tmp_name'], dirname( $path ) . '/' . $old_list[0]['file'] );
$old->update_meta_data( AHWT_Receipts::META, $old_list );
$old->save();
$check( 'a picture taken by version 1.0 still opens', file_get_contents( $same['tmp_name'] ) === AHWT_Receipts::read( $fresh( $old ), $old_list[0]['file'] ) );
$check( 'it is not in the media library', $media() === $before );
$check( 'another file name gives nothing', '' === AHWT_Receipts::path( $order, '../../../wp-config.php' ) );
$other = $order_with();
$gateway->process_payment( $other->get_id() );
$other = $fresh( $other );
$check( 'another order cannot reach it', '' === AHWT_Receipts::path( $other, $list[0]['file'] ) && '' === AHWT_Receipts::read( $other, $list[0]['file'] ) );
AHWT_Receipts::store( $other, $picture( 10 ) );
$other = $fresh( $other );
$check( 'the same picture on another order is spotted', AHWT_Receipts::of( $other )[0]['same'] === $order->get_id() );
AHWT_Receipts::store( $other, $picture( 11 ) );
AHWT_Receipts::store( $other, $picture( 12 ) );
$check( 'three pictures are enough', 'many' === AHWT_Receipts::store( $fresh( $other ), $picture( 13 ) ) );

// The shop decides.
wp_set_current_user( 1 );
ob_start();
AHWT_Order_Screen::show( $fresh( $other ) );
$box = ob_get_clean();
$check( 'the order screen shows the picture and the warning', strpos( $box, 'ahwt_receipt' ) && strpos( $box, '#' . $order->get_id() ) );
AHWT_Order_Screen::apply( $other, 'refuse' );
$other = $fresh( $other );
$notes = wc_get_order_notes( array( 'order_id' => $other->get_id(), 'type' => 'customer' ) );
$check( 'asking for another picture writes to the buyer', 1 === count( $notes ) && $other->has_status( 'on-hold' ) );
$check( 'and the buyer can send again', 'sent' === AHWT_Receipts::store( $other, $picture( 14 ) ) );
AHWT_Order_Screen::apply( $order, 'accept' );
$order = $fresh( $order );
$check( 'approving marks the order paid', $order->is_paid() && $order->get_date_paid() && 'accepted' === AHWT_Receipts::of( $order )[0]['state'] );
$check( 'a paid order takes no more pictures', 'closed' === AHWT_Receipts::store( $order, $picture( 15 ) ) );

// Personal data.
do_action( 'woocommerce_privacy_before_remove_order_personal_data', $order );
clearstatcache();
$check( 'erasing the buyer\'s data deletes the picture', ! is_file( $path ) && array() === AHWT_Receipts::of( $fresh( $order ) ) );
$last = AHWT_Receipts::path( $other, AHWT_Receipts::of( $fresh( $other ) )[0]['file'] );
$check( 'the other order still has its pictures', is_file( $last ) );
$fresh( $other )->delete( true );
clearstatcache();
$check( 'deleting an order deletes its pictures', ! is_file( $last ) );

// Arabic.
load_textdomain( 'ahwt-check', dirname( AHWT_FILE ) . '/languages/arabyhost-wallet-transfers-ar.mo' );
$check( 'the Arabic texts load', 'وصل المبلغ' === translate( 'The money arrived', 'ahwt-check' ) ); // phpcs:ignore

echo $failed ? "\n$failed failed\n" : "\nall passed\n";
exit( $failed ? 1 : 0 );
