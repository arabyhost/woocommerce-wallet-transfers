<?php
/**
 * The pictures buyers upload: taking them in, keeping them private, reading them back.
 *
 * @package AHWT
 */

defined( 'ABSPATH' ) || exit;

/**
 * A receipt shows a name, a number and a balance, so it is sealed before it reaches the disk. The key stays with the order:
 * whoever gets hold of the file alone, on any web server, sees nothing.
 */
class AHWT_Receipts {

	const META      = '_ahwt_receipts';
	const HASH      = '_ahwt_hash';
	const FOLDER    = 'ahwt_folder';
	const MAX_FILES = 3;
	const MAX_BYTES = 5242880;
	const TYPES     = array(
		'jpg|jpeg' => 'image/jpeg',
		'png'      => 'image/png',
		'webp'     => 'image/webp',
	);

	/**
	 * Hooks.
	 */
	public static function hook() {
		add_action( 'wp_loaded', array( __CLASS__, 'take' ), 20 );
		add_action( 'woocommerce_before_delete_order', array( __CLASS__, 'forget' ) );
		add_action( 'before_delete_post', array( __CLASS__, 'forget' ) );
		add_action( 'woocommerce_privacy_before_remove_order_personal_data', array( __CLASS__, 'forget' ) );
	}

	/**
	 * The receipts of an order, oldest first.
	 *
	 * @param WC_Order $order Order.
	 * @return array<int, array{file: string, key?: string, type: string, at: int, state: string, same: int}>
	 */
	public static function of( $order ) {
		$list = $order->get_meta( self::META );

		return is_array( $list ) ? array_values( $list ) : array();
	}

	/**
	 * The folder receipts live in: a name nobody can guess, closed to the web where the server reads .htaccess.
	 *
	 * @return string Path, or an empty string when it cannot be made.
	 */
	public static function folder() {
		$name = get_option( self::FOLDER );
		if ( ! is_string( $name ) || ! preg_match( '/^ahwt-[a-z0-9]{24}$/', $name ) ) {
			$name = 'ahwt-' . strtolower( wp_generate_password( 24, false ) );
			update_option( self::FOLDER, $name, false );
		}
		$path = trailingslashit( wp_upload_dir( null, false )['basedir'] ) . $name;
		if ( ! wp_mkdir_p( $path ) ) {
			return '';
		}
		if ( ! file_exists( $path . '/.htaccess' ) ) {
			// phpcs:disable WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- two small guard files beside the uploads.
			file_put_contents( $path . '/.htaccess', "Require all denied\n" );
			file_put_contents( $path . '/index.php', "<?php\n// Nothing to see here.\n" );
			// phpcs:enable
		}

		return $path;
	}

	/**
	 * Takes an upload from the order page and goes back to it with the outcome.
	 */
	public static function take() {
		if ( ! isset( $_POST['ahwt_order'], $_POST['ahwt_key'], $_POST['ahwt_nonce'] ) ) {
			return;
		}
		$order_id = absint( wp_unslash( $_POST['ahwt_order'] ) );
		$order    = wc_get_order( $order_id );
		$key      = sanitize_text_field( wp_unslash( $_POST['ahwt_key'] ) );

		// The order key is what WooCommerce itself trusts to show a guest their order.
		if ( ! $order instanceof WC_Order || ! hash_equals( $order->get_order_key(), $key ) ) {
			wp_die( esc_html__( 'This order could not be found.', 'arabyhost-wallet-transfers' ), '', array( 'response' => 404 ) );
		}

		$back = is_user_logged_in() && (int) $order->get_customer_id() === get_current_user_id() && ! empty( $_POST['ahwt_account'] )
			? $order->get_view_order_url()
			: $order->get_checkout_order_received_url();

		$result = wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ahwt_nonce'] ) ), 'ahwt_upload_' . $order_id )
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- the file is checked in store().
			? self::store( $order, isset( $_FILES['ahwt_file'] ) && is_array( $_FILES['ahwt_file'] ) ? $_FILES['ahwt_file'] : array() )
			: 'expired';

		wp_safe_redirect( add_query_arg( 'ahwt', $result, $back ) . '#ahwt' );
		exit;
	}

	/**
	 * Checks one uploaded picture and files it with the order.
	 *
	 * @param WC_Order $order Order.
	 * @param array    $file  One entry of $_FILES.
	 * @return string What happened: sent, or the reason it was refused.
	 */
	public static function store( $order, array $file ) {
		if ( $order->get_payment_method() !== AHWT_ID || ! $order->has_status( array( 'on-hold', 'pending' ) ) ) {
			return 'closed';
		}
		$list    = self::of( $order );
		$waiting = array_filter(
			$list,
			static function ( $r ) {
				return 'refused' !== $r['state'];
			}
		);
		if ( count( $waiting ) >= self::MAX_FILES || count( $list ) >= 4 * self::MAX_FILES ) {
			return 'many';
		}
		$error = isset( $file['error'] ) && is_int( $file['error'] ) ? $file['error'] : UPLOAD_ERR_NO_FILE;
		if ( in_array( $error, array( UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE ), true ) ) {
			return 'size';
		}
		if ( UPLOAD_ERR_OK !== $error || ! is_string( $file['tmp_name'] ) || ! self::uploaded( $file['tmp_name'] ) ) {
			return 'none';
		}
		if ( filesize( $file['tmp_name'] ) > self::MAX_BYTES ) {
			return 'size';
		}
		// The type comes from the picture itself: neither the name nor what the browser said counts.
		$info = getimagesize( $file['tmp_name'] );
		$ext  = $info ? array_search( $info['mime'], self::TYPES, true ) : false;
		if ( false === $ext ) {
			return 'type';
		}
		$folder  = self::folder();
		$name    = $order->get_id() . '-' . strtolower( wp_generate_password( 32, false ) ) . '.bin';
		$picture = (string) file_get_contents( $file['tmp_name'] ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- PHP's own temporary file.
		$hash    = hash( 'sha256', $picture );
		$key     = random_bytes( SODIUM_CRYPTO_SECRETBOX_KEYBYTES );
		$nonce   = random_bytes( SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
		$sealed  = $nonce . sodium_crypto_secretbox( $picture, $nonce, $key );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- a private folder outside the media library, which wp_handle_upload() cannot write to.
		if ( '' === $folder || strlen( $sealed ) !== file_put_contents( $folder . '/' . $name, $sealed ) ) {
			return 'failed';
		}

		$list[] = array(
			'file'  => $name,
			'key'   => bin2hex( $key ),
			'type'  => $info['mime'],
			'at'    => time(),
			'state' => 'new',
			'same'  => self::seen_on( $hash, $order->get_id() ),
		);
		$order->update_meta_data( self::META, $list );
		$order->add_meta_data( self::HASH, $hash );
		$order->save();
		$order->add_order_note( __( 'The buyer uploaded a picture of the transfer.', 'arabyhost-wallet-transfers' ) );
		self::tell_shop( $order );

		return 'sent';
	}

	/**
	 * Whether PHP itself received this file in the current request.
	 *
	 * @param string $path Temporary file.
	 * @return bool
	 */
	private static function uploaded( $path ) {
		// The plugin's own tests hand in files that did not come over HTTP.
		return is_uploaded_file( $path ) || ( defined( 'AHWT_TESTS' ) && AHWT_TESTS && is_file( $path ) );
	}

	/**
	 * Another order that already carries this very picture, so the shop does not accept one transfer twice.
	 *
	 * @param string $hash     Picture's hash.
	 * @param int    $order_id The order it was just uploaded to.
	 * @return int Order id, or 0.
	 */
	private static function seen_on( $hash, $order_id ) {
		$ids = wc_get_orders(
			array(
				'limit'      => 5,
				'return'     => 'ids',
				'meta_key'   => self::HASH, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value' => $hash, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			)
		);
		foreach ( $ids as $id ) {
			if ( (int) $id !== (int) $order_id ) {
				return (int) $id;
			}
		}

		return 0;
	}

	/**
	 * Mails the shop that a receipt is waiting. The picture itself is not attached.
	 *
	 * @param WC_Order $order Order.
	 */
	private static function tell_shop( $order ) {
		$new = WC()->mailer()->emails['WC_Email_New_Order'] ?? null;
		$to  = $new ? $new->get_recipient() : get_option( 'admin_email' );
		/* translators: %s: order number */
		$subject = sprintf( __( 'Transfer receipt for order #%s', 'arabyhost-wallet-transfers' ), $order->get_order_number() );
		/* translators: 1: order number, 2: amount */
		$body = '<p>' . esc_html( sprintf( __( 'A buyer uploaded a picture of the transfer for order #%1$s (%2$s). Check that the money arrived, then approve it from the order.', 'arabyhost-wallet-transfers' ), $order->get_order_number(), AHWT_Gateway::amount( $order ) ) ) . '</p>'
			. '<p><a href="' . esc_url( $order->get_edit_order_url() ) . '">' . esc_html__( 'Open the order', 'arabyhost-wallet-transfers' ) . '</a></p>';
		WC()->mailer()->send( $to, $subject, WC()->mailer()->wrap_message( $subject, $body ) );
	}

	/**
	 * What to tell the buyer after an upload.
	 *
	 * @return array{ok: bool, text: string}|null
	 */
	public static function notice() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- picks one of the fixed sentences below, nothing else.
		$code  = isset( $_GET['ahwt'] ) ? sanitize_key( wp_unslash( $_GET['ahwt'] ) ) : '';
		$texts = array(
			'sent'    => __( 'We received your picture. We will check the transfer and start on your order.', 'arabyhost-wallet-transfers' ),
			'none'    => __( 'No picture arrived. Choose the picture, then press send.', 'arabyhost-wallet-transfers' ),
			'size'    => __( 'The picture is larger than 5 MB. A screenshot is enough.', 'arabyhost-wallet-transfers' ),
			'type'    => __( 'That file is not a JPG, PNG or WebP picture.', 'arabyhost-wallet-transfers' ),
			'many'    => __( 'This order already has enough pictures. We are checking them.', 'arabyhost-wallet-transfers' ),
			'closed'  => __( 'This order no longer waits for a transfer.', 'arabyhost-wallet-transfers' ),
			'expired' => __( 'The page was open for too long. Send the picture again.', 'arabyhost-wallet-transfers' ),
			'failed'  => __( 'The picture could not be saved. Try again, or contact the shop.', 'arabyhost-wallet-transfers' ),
		);

		return isset( $texts[ $code ] ) ? array(
			'ok'   => 'sent' === $code,
			'text' => $texts[ $code ],
		) : null;
	}

	/**
	 * The path of one receipt of this order, or an empty string.
	 *
	 * @param WC_Order $order Order.
	 * @param string   $file  File name.
	 * @return string
	 */
	public static function path( $order, $file ) {
		foreach ( self::of( $order ) as $receipt ) {
			if ( hash_equals( $receipt['file'], (string) $file ) ) {
				$path = self::folder() . '/' . basename( $receipt['file'] );

				return is_file( $path ) ? $path : '';
			}
		}

		return '';
	}

	/**
	 * One receipt of this order as the picture it was, or an empty string.
	 *
	 * @param WC_Order $order Order.
	 * @param string   $file  File name.
	 * @return string
	 */
	public static function read( $order, $file ) {
		$path = self::path( $order, $file );
		if ( '' === $path ) {
			return '';
		}
		$bytes   = (string) file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a local file.
		$receipt = current( wp_list_filter( self::of( $order ), array( 'file' => $file ) ) );
		if ( empty( $receipt['key'] ) ) {
			return $bytes; // Taken by version 1.0, which did not seal.
		}
		$size    = SODIUM_CRYPTO_SECRETBOX_NONCEBYTES;
		$picture = strlen( $bytes ) > $size + SODIUM_CRYPTO_SECRETBOX_MACBYTES
			? sodium_crypto_secretbox_open( substr( $bytes, $size ), substr( $bytes, 0, $size ), (string) hex2bin( $receipt['key'] ) )
			: false;

		return is_string( $picture ) ? $picture : '';
	}

	/**
	 * Marks every receipt that is still waiting.
	 *
	 * @param WC_Order $order Order.
	 * @param string   $state accepted or refused.
	 */
	public static function mark( $order, $state ) {
		$list = self::of( $order );
		foreach ( $list as $i => $receipt ) {
			if ( 'new' === $receipt['state'] ) {
				$list[ $i ]['state'] = $state;
			}
		}
		$order->update_meta_data( self::META, $list );
		$order->save();
	}

	/**
	 * Deletes an order's pictures: when the order goes, or when its buyer's personal data is erased.
	 *
	 * @param int|WC_Order $order Order or its id.
	 */
	public static function forget( $order ) {
		$order = $order instanceof WC_Order ? $order : wc_get_order( $order );
		if ( ! $order instanceof WC_Order || ! self::of( $order ) ) {
			return;
		}
		foreach ( self::of( $order ) as $receipt ) {
			$path = self::path( $order, $receipt['file'] );
			if ( '' !== $path ) {
				wp_delete_file( $path );
			}
		}
		$order->delete_meta_data( self::META );
		$order->delete_meta_data( self::HASH );
		$order->save_meta_data();
	}
}
