<?php
/**
 * The method in the block checkout.
 *
 * @package AHWT
 */

defined( 'ABSPATH' ) || exit;

use Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType;

/**
 * Gives the block checkout the same title, text and availability as the classic one.
 */
final class AHWT_Blocks extends AbstractPaymentMethodType {

	/**
	 * Method id.
	 *
	 * @var string
	 */
	protected $name = AHWT_ID;

	/**
	 * Reads the settings.
	 */
	public function initialize() {
		$this->settings = get_option( 'woocommerce_' . AHWT_ID . '_settings', array() );
	}

	/**
	 * Whether buyers can pick it now.
	 *
	 * @return bool
	 */
	public function is_active() {
		$gateway = $this->gateway();

		return $gateway && 'yes' === $gateway->enabled && 'EGP' === get_woocommerce_currency() && array() !== AHWT_Ways::active( $gateway->settings );
	}

	/**
	 * The script that draws it.
	 *
	 * @return string[]
	 */
	public function get_payment_method_script_handles() {
		wp_register_script( 'ahwt-blocks', plugins_url( 'assets/blocks.js', AHWT_FILE ), array( 'wc-blocks-registry', 'wc-settings', 'wp-element', 'wp-html-entities' ), AHWT_VERSION, true );

		return array( 'ahwt-blocks' );
	}

	/**
	 * What the script shows. The numbers stay out: they appear once there is an order to pay.
	 *
	 * @return array{title: string, description: string, names: string}
	 */
	public function get_payment_method_data() {
		$gateway = $this->gateway();

		return array(
			'title'       => $gateway ? $gateway->title : '',
			'description' => $gateway ? $gateway->description : '',
			'names'       => $gateway ? implode( ' · ', wp_list_pluck( AHWT_Ways::active( $gateway->settings ), 'name' ) ) : '',
		);
	}

	/**
	 * The gateway WooCommerce built.
	 *
	 * @return AHWT_Gateway|null
	 */
	private function gateway() {
		$all = WC()->payment_gateways()->payment_gateways();

		return $all[ AHWT_ID ] ?? null;
	}
}
