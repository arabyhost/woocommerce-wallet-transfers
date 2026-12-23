<?php
/**
 * The payment method: its settings, the checkout and what the buyer sees after ordering.
 *
 * @package AHWT
 */

defined( 'ABSPATH' ) || exit;

/**
 * Wallet and InstaPay transfers. The order waits on hold until the shop approves the receipt.
 */
class AHWT_Gateway extends WC_Payment_Gateway {

	/**
	 * Whether the "after ordering" parts are already on the page's hooks: WooCommerce builds a gateway more than once.
	 *
	 * @var bool
	 */
	private static $hooked = false;

	/**
	 * Sets the method up.
	 */
	public function __construct() {
		$this->id                 = AHWT_ID;
		$this->method_title       = __( 'Wallet and InstaPay transfers', 'arabyhost-wallet-transfers' );
		$this->method_description = __( 'The buyer transfers the total to your wallet or InstaPay address and uploads a picture of the transfer. You approve it from the order. No fee and no other company in between.', 'arabyhost-wallet-transfers' );
		$this->has_fields         = true;
		$this->supports           = array( 'products' );

		$this->init_form_fields();
		$this->init_settings();
		$this->title       = $this->own_text( 'title' );
		$this->description = $this->own_text( 'description' );

		add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );

		if ( ! self::$hooked ) {
			self::$hooked = true;
			add_action( 'woocommerce_thankyou_' . $this->id, array( $this, 'after_order' ) );
			add_action( 'woocommerce_view_order', array( $this, 'after_order' ), 5 );
			add_action( 'woocommerce_email_before_order_table', array( $this, 'in_email' ), 10, 3 );
		}
	}

	/**
	 * What the shop wrote for the buyer, or our text when it wrote nothing. Ours is translated when it is shown, so a store
	 * that changes its language, or sells in two, never keeps the old one.
	 *
	 * @param string $key 'title' or 'description'.
	 * @return string
	 */
	private function own_text( $key ) {
		$written = trim( (string) $this->get_option( $key ) );

		return '' === $written ? $this->our_text( $key ) : $written;
	}

	/**
	 * Our text for the buyer.
	 *
	 * @param string $key 'title' or 'description'.
	 * @return string
	 */
	private function our_text( $key ) {
		return 'title' === $key
			? __( 'Vodafone Cash, InstaPay or another wallet', 'arabyhost-wallet-transfers' )
			: __( 'Place the order, transfer the total from your phone, then upload a picture of the transfer. We start on your order once we see it.', 'arabyhost-wallet-transfers' );
	}

	/**
	 * The settings page.
	 */
	public function init_form_fields() {
		$fields = array(
			'enabled'     => array(
				'title'   => __( 'Enable', 'arabyhost-wallet-transfers' ),
				'type'    => 'checkbox',
				'label'   => __( 'Take wallet and InstaPay transfers at checkout', 'arabyhost-wallet-transfers' ),
				'default' => 'no',
			),
			'title'       => array(
				'title'       => __( 'Title', 'arabyhost-wallet-transfers' ),
				'type'        => 'text',
				'description' => __( 'What the buyer reads at checkout. Leave it empty to show our text in the language of the store.', 'arabyhost-wallet-transfers' ),
				'default'     => '',
				'placeholder' => $this->our_text( 'title' ),
				'desc_tip'    => true,
			),
			'description' => array(
				'title'       => __( 'Description', 'arabyhost-wallet-transfers' ),
				'type'        => 'textarea',
				'description' => __( 'One or two sentences under the title. Leave it empty to show our text in the language of the store.', 'arabyhost-wallet-transfers' ),
				'default'     => '',
				'placeholder' => $this->our_text( 'description' ),
				'desc_tip'    => true,
			),
			'numbers'     => array(
				'title'       => __( 'Where buyers transfer to', 'arabyhost-wallet-transfers' ),
				'type'        => 'title',
				'description' => __( 'Fill in the ones you use. An empty one is not shown.', 'arabyhost-wallet-transfers' ),
			),
		);

		foreach ( AHWT_Ways::known() as $key => $name ) {
			$fields[ $key ] = array(
				'title'       => $name,
				'type'        => 'text',
				'placeholder' => 'instapay' === $key ? 'name@instapay' : '01xxxxxxxxx',
				'default'     => '',
			);
		}

		$fields['instapay_link'] = array(
			'title'       => __( 'InstaPay link', 'arabyhost-wallet-transfers' ),
			'type'        => 'text',
			'placeholder' => 'https://ipn.eg/…',
			'description' => __( 'Optional. The payment link from your InstaPay app: a buyer on a phone opens the app with one tap.', 'arabyhost-wallet-transfers' ),
			'default'     => '',
		);
		$fields['holder']        = array(
			'title'       => __( 'Account holder', 'arabyhost-wallet-transfers' ),
			'type'        => 'text',
			'description' => __( 'Optional. The name the buyer sees in the app before confirming, so they know the number is yours.', 'arabyhost-wallet-transfers' ),
			'default'     => '',
		);

		$this->form_fields = $fields;
	}

	/**
	 * Checks a wallet number typed in the settings, whichever wallet it is.
	 *
	 * @param string $key   Field.
	 * @param string $value What was typed.
	 * @return string
	 */
	private function checked( $key, $value ) {
		$value = sanitize_text_field( wp_unslash( (string) $value ) );
		if ( '' === $value ) {
			return '';
		}
		if ( 'instapay_link' === $key ) {
			$clean = AHWT_Ways::link( $value );
		} else {
			$clean = 'instapay' === $key ? AHWT_Ways::instapay( $value ) : AHWT_Ways::mobile( $value );
		}
		if ( '' === $clean ) {
			/* translators: 1: name of the setting, 2: what was typed */
			WC_Admin_Settings::add_error( sprintf( __( '%1$s was not saved: “%2$s” does not look right.', 'arabyhost-wallet-transfers' ), $this->form_fields[ $key ]['title'], $value ) );

			return $this->get_option( $key );
		}

		return $clean;
	}

	/**
	 * Vodafone Cash number.
	 *
	 * @param string $key   Field.
	 * @param string $value What was typed.
	 * @return string
	 */
	public function validate_vodafone_field( $key, $value ) {
		return $this->checked( $key, $value );
	}

	/**
	 * Orange Cash number.
	 *
	 * @param string $key   Field.
	 * @param string $value What was typed.
	 * @return string
	 */
	public function validate_orange_field( $key, $value ) {
		return $this->checked( $key, $value );
	}

	/**
	 * Etisalat number.
	 *
	 * @param string $key   Field.
	 * @param string $value What was typed.
	 * @return string
	 */
	public function validate_etisalat_field( $key, $value ) {
		return $this->checked( $key, $value );
	}

	/**
	 * WE Pay number.
	 *
	 * @param string $key   Field.
	 * @param string $value What was typed.
	 * @return string
	 */
	public function validate_we_field( $key, $value ) {
		return $this->checked( $key, $value );
	}

	/**
	 * InstaPay address.
	 *
	 * @param string $key   Field.
	 * @param string $value What was typed.
	 * @return string
	 */
	public function validate_instapay_field( $key, $value ) {
		return $this->checked( $key, $value );
	}

	/**
	 * InstaPay link.
	 *
	 * @param string $key   Field.
	 * @param string $value What was typed.
	 * @return string
	 */
	public function validate_instapay_link_field( $key, $value ) {
		return $this->checked( $key, $value );
	}

	/**
	 * Says on the settings page why the method does not show at checkout.
	 */
	public function admin_options() {
		if ( 'EGP' !== get_woocommerce_currency() ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'Your store does not sell in Egyptian pounds. These wallets take pounds only, so buyers do not see this method until the store currency is EGP.', 'arabyhost-wallet-transfers' ) . '</p></div>';
		} elseif ( 'yes' === $this->enabled && ! AHWT_Ways::active( $this->settings ) ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'Add at least one number or InstaPay address below: until then buyers do not see this method.', 'arabyhost-wallet-transfers' ) . '</p></div>';
		}
		parent::admin_options();
	}

	/**
	 * Shown only when a transfer could really be made: a store in pounds, with a number to transfer to.
	 *
	 * @return bool
	 */
	public function is_available() {
		return parent::is_available() && 'EGP' === get_woocommerce_currency() && array() !== AHWT_Ways::active( $this->settings );
	}

	/**
	 * What the buyer reads at checkout, before there is an order.
	 */
	public function payment_fields() {
		if ( $this->description ) {
			echo wp_kses_post( wpautop( wptexturize( $this->description ) ) );
		}
		echo '<p class="ahwt-names">' . esc_html( implode( ' · ', wp_list_pluck( AHWT_Ways::active( $this->settings ), 'name' ) ) ) . '</p>';
	}

	/**
	 * Takes the order. It waits on hold: nothing is paid yet.
	 *
	 * @param int $order_id Order.
	 * @return array{result: string, redirect: string}
	 */
	public function process_payment( $order_id ) {
		$order = wc_get_order( $order_id );
		$order->update_status( 'on-hold', __( 'Waiting for the transfer and its receipt.', 'arabyhost-wallet-transfers' ) );
		if ( WC()->cart ) {
			WC()->cart->empty_cart();
		}

		return array(
			'result'   => 'success',
			'redirect' => $this->get_return_url( $order ),
		);
	}

	/**
	 * The numbers, the amount and the upload form, on the "order received" page and on the order in My Account.
	 *
	 * @param int $order_id Order.
	 */
	public function after_order( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order || $order->get_payment_method() !== $this->id ) {
			return;
		}

		wp_enqueue_style( 'ahwt', plugins_url( 'assets/transfer.css', AHWT_FILE ), array(), AHWT_VERSION );
		wp_enqueue_script( 'ahwt', plugins_url( 'assets/transfer.js', AHWT_FILE ), array(), AHWT_VERSION, true );
		wp_localize_script( 'ahwt', 'ahwtText', array( 'copied' => __( 'Copied', 'arabyhost-wallet-transfers' ) ) );

		$ways     = AHWT_Ways::active( $this->settings );
		$holder   = $this->get_option( 'holder' );
		$receipts = AHWT_Receipts::of( $order );
		$waiting  = $order->has_status( array( 'on-hold', 'pending' ) );
		$notice   = AHWT_Receipts::notice();
		include __DIR__ . '/view-transfer.php';
	}

	/**
	 * The same numbers in the "order on hold" e-mail, with the link that opens the upload form.
	 *
	 * @param WC_Order $order         Order.
	 * @param bool     $sent_to_admin Whether the shop gets it.
	 * @param bool     $plain_text    Whether it is a text e-mail.
	 */
	public function in_email( $order, $sent_to_admin, $plain_text = false ) {
		if ( $sent_to_admin || ! $order instanceof WC_Order || $order->get_payment_method() !== $this->id || ! $order->has_status( 'on-hold' ) ) {
			return;
		}

		/* translators: %s: amount */
		$lines = array( sprintf( __( 'Transfer %s to one of these:', 'arabyhost-wallet-transfers' ), self::amount( $order ) ) );
		foreach ( AHWT_Ways::active( $this->settings ) as $way ) {
			$lines[] = $way['name'] . ': ' . $way['value'];
		}
		$ask  = __( 'Then upload a picture of the transfer:', 'arabyhost-wallet-transfers' );
		$link = $order->get_checkout_order_received_url();

		if ( $plain_text ) {
			echo esc_html( implode( "\n", $lines ) . "\n\n" . $ask ) . "\n" . esc_url_raw( $link ) . "\n\n";

			return;
		}
		echo '<p>' . implode( '<br>', array_map( 'esc_html', $lines ) ) . '</p>';
		echo '<p>' . esc_html( $ask ) . ' <a href="' . esc_url( $link ) . '">' . esc_html__( 'open the order', 'arabyhost-wallet-transfers' ) . '</a></p>';
	}

	/**
	 * The order's total as plain text, for places where HTML does not belong.
	 *
	 * @param WC_Order $order Order.
	 * @return string
	 */
	public static function amount( $order ) {
		return html_entity_decode( wp_strip_all_tags( wc_price( $order->get_total(), array( 'currency' => $order->get_currency() ) ) ), ENT_QUOTES, 'UTF-8' );
	}
}
