<?php
/**
 * The wallets and the InstaPay address a store takes transfers on.
 *
 * @package AHWT
 */

defined( 'ABSPATH' ) || exit;

/**
 * Reads the store's numbers from the gateway's settings and checks what is typed there.
 */
class AHWT_Ways {

	/**
	 * Every way the plugin knows, in the order buyers see them.
	 *
	 * @return array<string, string> Setting key => name.
	 */
	public static function known() {
		return array(
			'vodafone' => __( 'Vodafone Cash', 'arabyhost-wallet-transfers' ),
			'instapay' => __( 'InstaPay', 'arabyhost-wallet-transfers' ),
			'orange'   => __( 'Orange Cash', 'arabyhost-wallet-transfers' ),
			'etisalat' => __( 'e& money (Etisalat Cash)', 'arabyhost-wallet-transfers' ),
			'we'       => __( 'WE Pay', 'arabyhost-wallet-transfers' ),
		);
	}

	/**
	 * The ways this store filled in.
	 *
	 * @param array $settings The gateway's settings.
	 * @return array<int, array{key: string, name: string, value: string, link: string}>
	 */
	public static function active( array $settings ) {
		$ways = array();
		foreach ( self::known() as $key => $name ) {
			$value = isset( $settings[ $key ] ) ? trim( (string) $settings[ $key ] ) : '';
			if ( '' === $value ) {
				continue;
			}
			$link   = 'instapay' === $key && ! empty( $settings['instapay_link'] ) ? (string) $settings['instapay_link'] : '';
			$ways[] = compact( 'key', 'name', 'value', 'link' );
		}

		return $ways;
	}

	/**
	 * Arabic and Persian digits as Latin ones, with spaces and dashes gone.
	 *
	 * @param string $text What was typed.
	 * @return string
	 */
	public static function digits( $text ) {
		$text = str_replace( array( '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩' ), range( 0, 9 ), (string) $text );
		$text = str_replace( array( '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹' ), range( 0, 9 ), $text );

		return (string) preg_replace( '/[\s\-().\x{200E}\x{200F}\x{202A}-\x{202E}\x{2066}-\x{2069}]+/u', '', $text );
	}

	/**
	 * An Egyptian mobile number as 01xxxxxxxxx, or an empty string.
	 *
	 * @param string $text What was typed.
	 * @return string
	 */
	public static function mobile( $text ) {
		return preg_match( '/^(?:\+|00)?(?:20)?0?(1[0125]\d{8})$/', self::digits( $text ), $m ) ? '0' . $m[1] : '';
	}

	/**
	 * An InstaPay address (name@instapay) or the mobile number behind one, or an empty string.
	 *
	 * @param string $text What was typed.
	 * @return string
	 */
	public static function instapay( $text ) {
		$text = strtolower( trim( (string) $text ) );

		return preg_match( '/^[a-z0-9][a-z0-9._-]{1,62}@instapay$/', $text ) ? $text : self::mobile( $text );
	}

	/**
	 * A payment link made by the InstaPay app, or an empty string.
	 *
	 * @param string $text What was typed.
	 * @return string
	 */
	public static function link( $text ) {
		$text = esc_url_raw( trim( (string) $text ), array( 'https' ) );

		return 'ipn.eg' === wp_parse_url( $text, PHP_URL_HOST ) ? $text : '';
	}
}
