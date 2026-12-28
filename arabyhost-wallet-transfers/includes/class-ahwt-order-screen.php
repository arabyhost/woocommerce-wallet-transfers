<?php
/**
 * The shop's side: the pictures on the order, approve, refuse, and a mark in the orders list.
 *
 * @package AHWT
 */

defined( 'ABSPATH' ) || exit;

/**
 * Everything here needs the right to edit orders.
 */
class AHWT_Order_Screen {

	/**
	 * Hooks.
	 */
	public static function hook() {
		add_action( 'add_meta_boxes', array( __CLASS__, 'box' ) );
		add_action( 'admin_post_ahwt_receipt', array( __CLASS__, 'picture' ) );
		add_action( 'admin_post_ahwt_decide', array( __CLASS__, 'decide' ) );

		// Orders list: WooCommerce's own order tables, then the older posts table.
		add_filter( 'manage_woocommerce_page_wc-orders_columns', array( __CLASS__, 'column' ) );
		add_filter( 'manage_edit-shop_order_columns', array( __CLASS__, 'column' ) );
		add_action( 'manage_woocommerce_page_wc-orders_custom_column', array( __CLASS__, 'cell' ), 10, 2 );
		add_action( 'manage_shop_order_posts_custom_column', array( __CLASS__, 'cell' ), 10, 2 );
	}

	/**
	 * Adds the box to orders paid this way.
	 *
	 * @param string $screen Screen or post type.
	 */
	public static function box( $screen ) {
		$orders = function_exists( 'wc_get_page_screen_id' ) ? wc_get_page_screen_id( 'shop-order' ) : 'shop_order';
		if ( ! in_array( $screen, array( $orders, 'shop_order' ), true ) ) {
			return;
		}
		add_meta_box( 'ahwt', __( 'Transfer receipt', 'arabyhost-wallet-transfers' ), array( __CLASS__, 'show' ), $screen, 'side', 'high' );
	}

	/**
	 * Draws the box.
	 *
	 * @param WP_Post|WC_Order $thing What the screen edits.
	 */
	public static function show( $thing ) {
		$order = $thing instanceof WC_Order ? $thing : wc_get_order( $thing->ID );
		if ( ! $order instanceof WC_Order || $order->get_payment_method() !== AHWT_ID ) {
			echo '<p>' . esc_html__( 'This order was not paid by transfer.', 'arabyhost-wallet-transfers' ) . '</p>';

			return;
		}
		$receipts = AHWT_Receipts::of( $order );
		if ( ! $receipts ) {
			echo '<p>' . esc_html__( 'The buyer has not uploaded a picture yet.', 'arabyhost-wallet-transfers' ) . '</p>';
		}
		$states = array(
			'new'      => __( 'Waiting for you', 'arabyhost-wallet-transfers' ),
			'accepted' => __( 'Accepted', 'arabyhost-wallet-transfers' ),
			'refused'  => __( 'Not accepted', 'arabyhost-wallet-transfers' ),
		);
		foreach ( array_reverse( $receipts ) as $receipt ) {
			$url = wp_nonce_url(
				add_query_arg(
					array(
						'action' => 'ahwt_receipt',
						'order'  => $order->get_id(),
						'file'   => $receipt['file'],
					),
					admin_url( 'admin-post.php' )
				),
				'ahwt_receipt_' . $order->get_id()
			);
			echo '<p><a href="' . esc_url( $url ) . '" target="_blank" rel="noopener"><img src="' . esc_url( $url ) . '" alt="' . esc_attr__( 'Picture of the transfer', 'arabyhost-wallet-transfers' ) . '" style="max-width:100%;max-height:320px;height:auto;border:1px solid #c3c4c7;border-radius:4px"></a><br>';
			echo esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $receipt['at'] ) . ' · ' . ( $states[ $receipt['state'] ] ?? '' ) ) . '</p>';
			if ( $receipt['same'] ) {
				/* translators: %d: order number */
				echo '<p style="color:#b32d2e"><strong>' . esc_html( sprintf( __( 'The very same picture was already used on order #%d.', 'arabyhost-wallet-transfers' ), $receipt['same'] ) ) . '</strong></p>';
			}
		}
		if ( ! $order->has_status( array( 'on-hold', 'pending' ) ) ) {
			return;
		}

		// The order screen is already one big form, so these are links with their own nonce rather than a form inside it.
		$decide = static function ( $what ) use ( $order ) {
			return wp_nonce_url(
				add_query_arg(
					array(
						'action' => 'ahwt_decide',
						'order'  => $order->get_id(),
						'what'   => $what,
					),
					admin_url( 'admin-post.php' )
				),
				'ahwt_decide_' . $order->get_id()
			);
		};
		echo '<p>' . esc_html__( 'Look for the amount in your own wallet or bank app before you approve: a picture can be edited.', 'arabyhost-wallet-transfers' ) . '</p>';
		echo '<p style="display:flex;flex-wrap:wrap;gap:8px"><a class="button button-primary" href="' . esc_url( $decide( 'accept' ) ) . '">' . esc_html__( 'The money arrived', 'arabyhost-wallet-transfers' ) . '</a>';
		if ( array_filter( $receipts, array( __CLASS__, 'is_new' ) ) ) {
			echo '<a class="button" href="' . esc_url( $decide( 'refuse' ) ) . '">' . esc_html__( 'Ask for another picture', 'arabyhost-wallet-transfers' ) . '</a>';
		}
		echo '</p>';
	}

	/**
	 * Whether a receipt still waits for the shop.
	 *
	 * @param array $receipt Receipt.
	 * @return bool
	 */
	public static function is_new( $receipt ) {
		return 'new' === $receipt['state'];
	}

	/**
	 * The order named in the address, once the visitor and the link are checked.
	 *
	 * @param string $action Nonce's action without the order id.
	 * @return WC_Order
	 */
	private static function asked( $action ) {
		$id = isset( $_GET['order'] ) ? absint( wp_unslash( $_GET['order'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- checked on the next line.
		check_admin_referer( $action . '_' . $id );
		$order = current_user_can( 'edit_shop_orders' ) ? wc_get_order( $id ) : false;
		if ( ! $order instanceof WC_Order || $order->get_payment_method() !== AHWT_ID ) {
			wp_die( esc_html__( 'This order could not be found.', 'arabyhost-wallet-transfers' ), '', array( 'response' => 404 ) );
		}

		return $order;
	}

	/**
	 * Sends one picture to someone who may edit orders.
	 */
	public static function picture() {
		$order = self::asked( 'ahwt_receipt' );
		$file  = isset( $_GET['file'] ) ? sanitize_file_name( wp_unslash( $_GET['file'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- checked in asked().
		$bytes = AHWT_Receipts::read( $order, $file );
		$info  = '' !== $bytes ? getimagesizefromstring( $bytes ) : false;
		if ( ! $info || ! in_array( $info['mime'], AHWT_Receipts::TYPES, true ) ) {
			wp_die( esc_html__( 'The picture is no longer there.', 'arabyhost-wallet-transfers' ), '', array( 'response' => 404 ) );
		}
		nocache_headers();
		header( 'Content-Type: ' . $info['mime'] );
		header( 'Content-Length: ' . strlen( $bytes ) );
		header( 'Content-Disposition: inline; filename="receipt-' . $order->get_id() . '"' );
		header( 'X-Content-Type-Options: nosniff' );
		header( "Content-Security-Policy: default-src 'none'" );
		echo $bytes; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the bytes of a picture, whose type was just read from them.
		exit;
	}

	/**
	 * Approves the transfer, or asks the buyer for another picture.
	 */
	public static function decide() {
		$order = self::asked( 'ahwt_decide' );
		$what  = isset( $_GET['what'] ) ? sanitize_key( wp_unslash( $_GET['what'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- checked in asked().
		if ( $order->has_status( array( 'on-hold', 'pending' ) ) ) {
			self::apply( $order, $what );
		}
		wp_safe_redirect( $order->get_edit_order_url() );
		exit;
	}

	/**
	 * Carries out the shop's decision.
	 *
	 * @param WC_Order $order Order.
	 * @param string   $what  accept or refuse.
	 */
	public static function apply( $order, $what ) {
		if ( 'accept' === $what ) {
			AHWT_Receipts::mark( $order, 'accepted' );
			/* translators: %s: name of the person who approved */
			$order->add_order_note( sprintf( __( 'Transfer approved by %s.', 'arabyhost-wallet-transfers' ), wp_get_current_user()->display_name ) );
			$order->payment_complete();
		} elseif ( 'refuse' === $what ) {
			AHWT_Receipts::mark( $order, 'refused' );
			// A customer note: WooCommerce mails it to the buyer.
			$order->add_order_note(
				sprintf(
					/* translators: %s: link to the order */
					__( 'We could not match your transfer with this order. Please send a clear picture that shows the amount, the date and the number you sent it to: %s', 'arabyhost-wallet-transfers' ),
					$order->get_checkout_order_received_url()
				),
				1
			);
		}
	}

	/**
	 * Adds the column after the status.
	 *
	 * @param array $columns Columns.
	 * @return array
	 */
	public static function column( $columns ) {
		$out = array();
		foreach ( $columns as $key => $name ) {
			$out[ $key ] = $name;
			if ( 'order_status' === $key ) {
				$out['ahwt'] = __( 'Receipt', 'arabyhost-wallet-transfers' );
			}
		}

		return $out;
	}

	/**
	 * Fills the column.
	 *
	 * @param string       $column Column.
	 * @param int|WC_Order $order  Order or its id.
	 */
	public static function cell( $column, $order ) {
		if ( 'ahwt' !== $column ) {
			return;
		}
		$order = $order instanceof WC_Order ? $order : wc_get_order( $order );
		if ( ! $order instanceof WC_Order || $order->get_payment_method() !== AHWT_ID ) {
			echo '–';

			return;
		}
		$waits = array_filter( AHWT_Receipts::of( $order ), array( __CLASS__, 'is_new' ) );
		if ( $waits && $order->has_status( array( 'on-hold', 'pending' ) ) ) {
			echo '<strong>' . esc_html__( 'To check', 'arabyhost-wallet-transfers' ) . '</strong>';
		} else {
			echo esc_html( AHWT_Receipts::of( $order ) ? __( 'Checked', 'arabyhost-wallet-transfers' ) : __( 'None yet', 'arabyhost-wallet-transfers' ) );
		}
	}
}
