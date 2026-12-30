<?php
/**
 * The buyer's side of a transfer: where to send it, how much, and the upload form.
 *
 * @var WC_Order                          $order    Order.
 * @var array                             $ways     Where to transfer.
 * @var string                            $holder   Account holder.
 * @var array                             $receipts Pictures already sent.
 * @var bool                              $waiting  Whether the order still waits for the transfer.
 * @var array{ok: bool, text: string}|null $notice  Outcome of the last upload.
 *
 * @package AHWT
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- included inside a method, so none of these is global.
$last = end( $receipts );
?>
<section class="ahwt" id="ahwt">
	<h2 class="ahwt-title"><?php esc_html_e( 'Transfer the total', 'arabyhost-wallet-transfers' ); ?></h2>

	<?php if ( $notice ) : ?>
		<p class="ahwt-notice <?php echo $notice['ok'] ? 'is-ok' : 'is-bad'; ?>" role="status"><?php echo esc_html( $notice['text'] ); ?></p>
	<?php endif; ?>

	<?php if ( ! $waiting ) : ?>
		<p><?php echo esc_html( $order->is_paid() ? __( 'We received your transfer. Thank you.', 'arabyhost-wallet-transfers' ) : __( 'This order no longer waits for a transfer.', 'arabyhost-wallet-transfers' ) ); ?></p>
	<?php else : ?>
		<div class="ahwt-amount">
			<span><?php esc_html_e( 'Amount', 'arabyhost-wallet-transfers' ); ?></span>
			<strong><?php echo wp_kses_post( wc_price( $order->get_total(), array( 'currency' => $order->get_currency() ) ) ); ?></strong>
		</div>

		<ul class="ahwt-ways">
			<?php foreach ( $ways as $way ) : ?>
				<li>
					<span class="ahwt-way">
						<?php if ( 'instapay' === $way['key'] ) : ?>
							<svg class="ahwt-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M4 8.5h14M14.5 5 18 8.5 14.5 12M20 15.5H6M9.5 12 6 15.5 9.5 19"/></svg>
						<?php else : ?>
							<svg class="ahwt-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><rect x="7" y="3" width="10" height="18" rx="2.2"/><path d="M10.8 17.8h2.4"/></svg>
						<?php endif; ?>
						<?php echo esc_html( $way['name'] ); ?>
					</span>
					<bdi class="ahwt-value" dir="ltr"><?php echo esc_html( $way['value'] ); ?></bdi>
					<span class="ahwt-do">
						<button type="button" class="ahwt-copy" data-copy="<?php echo esc_attr( $way['value'] ); ?>"><?php esc_html_e( 'Copy', 'arabyhost-wallet-transfers' ); ?></button>
						<?php if ( $way['link'] ) : ?>
							<a class="ahwt-open" href="<?php echo esc_url( $way['link'] ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Open the app', 'arabyhost-wallet-transfers' ); ?></a>
						<?php endif; ?>
					</span>
				</li>
			<?php endforeach; ?>
		</ul>

		<?php if ( '' !== $holder ) : ?>
			<p class="ahwt-holder">
				<?php
				/* translators: %s: name of the account holder */
				echo esc_html( sprintf( __( 'The app shows this name before you confirm: %s', 'arabyhost-wallet-transfers' ), $holder ) );
				?>
			</p>
		<?php endif; ?>

		<?php if ( $last && 'new' === $last['state'] && ! ( $notice && $notice['ok'] ) ) : ?>
			<p class="ahwt-state"><?php esc_html_e( 'Your picture is with us and the transfer is being checked. You can send another one if the first was not clear.', 'arabyhost-wallet-transfers' ); ?></p>
		<?php elseif ( $last && 'refused' === $last['state'] ) : ?>
			<p class="ahwt-state is-bad"><?php esc_html_e( 'The last picture was not accepted. See our note on the order, then send another one.', 'arabyhost-wallet-transfers' ); ?></p>
		<?php endif; ?>

		<form class="ahwt-form" method="post" enctype="multipart/form-data">
			<div class="ahwt-drop">
				<svg class="ahwt-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><rect x="3.5" y="4.5" width="17" height="15" rx="2.2"/><circle cx="9" cy="9.8" r="1.6"/><path d="m4 17 4.8-4.4 3.2 2.9 3.4-3.6 4.6 4.6"/></svg>
				<label for="ahwt-file"><?php esc_html_e( 'Picture of the transfer (JPG, PNG or WebP, up to 5 MB)', 'arabyhost-wallet-transfers' ); ?></label>
				<input type="file" id="ahwt-file" name="ahwt_file" accept="image/jpeg,image/png,image/webp" required>
				<span class="ahwt-picked" aria-live="polite" hidden><img alt=""><bdi></bdi></span>
			</div>
			<input type="hidden" name="ahwt_order" value="<?php echo esc_attr( (string) $order->get_id() ); ?>">
			<input type="hidden" name="ahwt_key" value="<?php echo esc_attr( $order->get_order_key() ); ?>">
			<?php if ( is_wc_endpoint_url( 'view-order' ) ) : ?>
				<input type="hidden" name="ahwt_account" value="1">
			<?php endif; ?>
			<?php wp_nonce_field( 'ahwt_upload_' . $order->get_id(), 'ahwt_nonce', false ); ?>
			<button type="submit" class="button wp-element-button"><?php esc_html_e( 'Send the picture', 'arabyhost-wallet-transfers' ); ?></button>
		</form>
	<?php endif; ?>
</section>
