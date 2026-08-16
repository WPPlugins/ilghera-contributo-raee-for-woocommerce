<?php
/**
 * Takeback class
 *
 * Handles 1:1 takeback (ritiro 1:1) functionality.
 *
 * @author ilGhera
 * @package ilghera-contributo-raee-for-woocommerce/includes
 *
 * @since 1.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * ICRFW_Takeback class
 *
 * @since 1.0.0
 */
class ICRFW_Takeback {

	/**
	 * The constructor
	 *
	 * @return void
	 */
	public function __construct() {
		/* Checkout */
		add_action( 'woocommerce_review_order_before_submit', array( $this, 'display_takeback_checkbox' ) );
		add_action( 'woocommerce_checkout_create_order', array( $this, 'save_takeback_to_order' ), 10, 2 );

		/* Order display */
		add_action( 'woocommerce_admin_order_data_after_shipping_address', array( $this, 'display_takeback_admin' ) );

		/* Email notifications */
		add_action( 'woocommerce_order_status_processing', array( $this, 'send_takeback_notification' ) );
		add_action( 'woocommerce_order_status_completed', array( $this, 'send_takeback_notification' ) );

		/* Thank you page */
		add_action( 'woocommerce_thankyou', array( $this, 'display_takeback_thankyou' ), 10 );

		/* My account */
		add_action( 'woocommerce_order_details_after_order_table', array( $this, 'display_takeback_order_details' ) );
	}

	/**
	 * Check if takeback is enabled
	 *
	 * @return bool
	 */
	public static function is_enabled() {
		return (bool) get_option( 'icrfw-takeback-enabled', 1 );
	}

	/**
	 * Check if cart has RAEE products
	 *
	 * @return bool
	 */
	private function cart_has_raee_products() {
		if ( ! WC()->cart ) {
			return false;
		}

		foreach ( WC()->cart->get_cart() as $cart_item ) {
			$product_id = $cart_item['product_id'];

			if ( ICRFW_Product::has_raee_category( $product_id ) && ! ICRFW_Product::is_exempt( $product_id ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Display takeback checkbox in checkout
	 *
	 * @return void
	 */
	public function display_takeback_checkbox() {
		if ( ! self::is_enabled() ) {
			return;
		}

		if ( ! $this->cart_has_raee_products() ) {
			return;
		}

		$checkbox_text = get_option( 'icrfw-takeback-text', __( 'Richiedo il ritiro gratuito del mio vecchio apparecchio (ritiro 1:1)', 'icrfw' ) );
		$info_text     = get_option( 'icrfw-takeback-info', '' );
		?>
		<div class="icrfw-takeback-wrapper">
			<h3><?php esc_html_e( 'Ritiro 1:1 RAEE', 'icrfw' ); ?></h3>

			<p class="form-row icrfw-takeback-field">
				<label class="woocommerce-form__label woocommerce-form__label-for-checkbox checkbox">
					<input type="checkbox" class="woocommerce-form__input woocommerce-form__input-checkbox input-checkbox" name="icrfw_takeback_request" id="icrfw_takeback_request" value="1">
					<span class="icrfw-takeback-text"><?php echo esc_html( $checkbox_text ); ?></span>
				</label>
			</p>

			<?php if ( ! empty( $info_text ) ) : ?>
				<div class="icrfw-takeback-info">
					<?php echo wp_kses_post( $info_text ); ?>
				</div>
			<?php endif; ?>

			<div class="icrfw-takeback-details" style="display: none;">
				<p class="form-row form-row-wide">
					<label for="icrfw_takeback_description">
						<?php esc_html_e( 'Descrizione apparecchio da ritirare', 'icrfw' ); ?>
						<span class="optional">(<?php esc_html_e( 'opzionale', 'icrfw' ); ?>)</span>
					</label>
					<textarea name="icrfw_takeback_description" id="icrfw_takeback_description" class="input-text" rows="3" placeholder="<?php esc_attr_e( 'Es: Frigorifero marca XYZ, modello ABC, colore bianco', 'icrfw' ); ?>"></textarea>
				</p>
			</div>

			<p class="icrfw-takeback-note">
				<small>
					<?php esc_html_e( 'Ai sensi del D.Lgs. 49/2014, hai diritto al ritiro gratuito del tuo vecchio apparecchio equivalente al momento della consegna del nuovo prodotto.', 'icrfw' ); ?>
				</small>
			</p>
		</div>

		<script type="text/javascript">
			jQuery(function($) {
				$('#icrfw_takeback_request').on('change', function() {
					$('.icrfw-takeback-details').toggle(this.checked);
				});
			});
		</script>
		<?php
	}

	/**
	 * Save takeback request to order
	 *
	 * @param WC_Order $order Order object.
	 * @param array    $data  Posted data.
	 *
	 * @return void
	 */
	public function save_takeback_to_order( $order, $data ) {
		if ( ! self::is_enabled() ) {
			return;
		}

		$takeback_requested = isset( $_POST['icrfw_takeback_request'] ) && '1' === $_POST['icrfw_takeback_request'];

		if ( $takeback_requested ) {
			$order->update_meta_data( '_icrfw_takeback_requested', 'yes' );

			$description = isset( $_POST['icrfw_takeback_description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['icrfw_takeback_description'] ) ) : '';

			if ( ! empty( $description ) ) {
				$order->update_meta_data( '_icrfw_takeback_description', $description );
			}

			/* Get RAEE products from cart for reference */
			$raee_products = array();
			foreach ( WC()->cart->get_cart() as $cart_item ) {
				$product_id = $cart_item['product_id'];

				if ( ICRFW_Product::has_raee_category( $product_id ) && ! ICRFW_Product::is_exempt( $product_id ) ) {
					$raee_data       = ICRFW_Product::get_raee_data( $product_id );
					$raee_products[] = array(
						'product_id'   => $product_id,
						'product_name' => $cart_item['data']->get_name(),
						'category'     => $raee_data['category'],
						'quantity'     => $cart_item['quantity'],
					);
				}
			}

			if ( ! empty( $raee_products ) ) {
				$order->update_meta_data( '_icrfw_takeback_products', $raee_products );
			}
		}
	}

	/**
	 * Display takeback info in admin order
	 *
	 * @param WC_Order $order Order object.
	 *
	 * @return void
	 */
	public function display_takeback_admin( $order ) {
		$takeback_requested = $order->get_meta( '_icrfw_takeback_requested' );

		if ( 'yes' !== $takeback_requested ) {
			return;
		}

		$description = $order->get_meta( '_icrfw_takeback_description' );
		$products    = $order->get_meta( '_icrfw_takeback_products' );
		?>
		<div class="icrfw-takeback-admin-info">
			<h3>
				<span class="dashicons dashicons-update" style="color: #0073aa;"></span>
				<?php esc_html_e( 'Ritiro 1:1 RAEE', 'icrfw' ); ?>
			</h3>

			<p>
				<span class="icrfw-takeback-status" style="background: #00a32a; color: #fff; padding: 2px 8px; border-radius: 3px;">
					<?php esc_html_e( 'Richiesto', 'icrfw' ); ?>
				</span>
			</p>

			<?php if ( ! empty( $description ) ) : ?>
				<p>
					<strong><?php esc_html_e( 'Descrizione apparecchio:', 'icrfw' ); ?></strong><br>
					<?php echo esc_html( $description ); ?>
				</p>
			<?php endif; ?>

			<?php if ( ! empty( $products ) && is_array( $products ) ) : ?>
				<p>
					<strong><?php esc_html_e( 'Prodotti RAEE ordinati:', 'icrfw' ); ?></strong>
				</p>
				<ul>
					<?php foreach ( $products as $product ) : ?>
						<li>
							<?php echo esc_html( $product['product_name'] ); ?>
							(<?php echo esc_html( $product['category'] ); ?>)
							x<?php echo esc_html( $product['quantity'] ); ?>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Send takeback notification email
	 *
	 * @param int $order_id Order ID.
	 *
	 * @return void
	 */
	public function send_takeback_notification( $order_id ) {
		$order              = wc_get_order( $order_id );
		$takeback_requested = $order->get_meta( '_icrfw_takeback_requested' );

		if ( 'yes' !== $takeback_requested ) {
			return;
		}

		/* Check if notification already sent */
		$notification_sent = $order->get_meta( '_icrfw_takeback_notification_sent' );
		if ( 'yes' === $notification_sent ) {
			return;
		}

		$recipient = get_option( 'icrfw-takeback-email', get_option( 'admin_email' ) );

		if ( empty( $recipient ) ) {
			return;
		}

		$subject = sprintf(
			/* translators: %s: order number */
			__( '[Ritiro 1:1] Richiesta per ordine #%s', 'icrfw' ),
			$order->get_order_number()
		);

		$description = $order->get_meta( '_icrfw_takeback_description' );
		$products    = $order->get_meta( '_icrfw_takeback_products' );

		ob_start();
		?>
		<p><?php esc_html_e( 'È stata ricevuta una nuova richiesta di ritiro 1:1 RAEE.', 'icrfw' ); ?></p>

		<h3><?php esc_html_e( 'Dettagli ordine', 'icrfw' ); ?></h3>
		<table style="width: 100%; border-collapse: collapse;">
			<tr>
				<td style="padding: 5px; border-bottom: 1px solid #ccc;"><strong><?php esc_html_e( 'Ordine:', 'icrfw' ); ?></strong></td>
				<td style="padding: 5px; border-bottom: 1px solid #ccc;">#<?php echo esc_html( $order->get_order_number() ); ?></td>
			</tr>
			<tr>
				<td style="padding: 5px; border-bottom: 1px solid #ccc;"><strong><?php esc_html_e( 'Cliente:', 'icrfw' ); ?></strong></td>
				<td style="padding: 5px; border-bottom: 1px solid #ccc;"><?php echo esc_html( $order->get_formatted_billing_full_name() ); ?></td>
			</tr>
			<tr>
				<td style="padding: 5px; border-bottom: 1px solid #ccc;"><strong><?php esc_html_e( 'Email:', 'icrfw' ); ?></strong></td>
				<td style="padding: 5px; border-bottom: 1px solid #ccc;"><?php echo esc_html( $order->get_billing_email() ); ?></td>
			</tr>
			<tr>
				<td style="padding: 5px; border-bottom: 1px solid #ccc;"><strong><?php esc_html_e( 'Telefono:', 'icrfw' ); ?></strong></td>
				<td style="padding: 5px; border-bottom: 1px solid #ccc;"><?php echo esc_html( $order->get_billing_phone() ); ?></td>
			</tr>
		</table>

		<h3><?php esc_html_e( 'Indirizzo di consegna/ritiro', 'icrfw' ); ?></h3>
		<p><?php echo wp_kses_post( $order->get_formatted_shipping_address() ?: $order->get_formatted_billing_address() ); ?></p>

		<?php if ( ! empty( $description ) ) : ?>
			<h3><?php esc_html_e( 'Descrizione apparecchio da ritirare', 'icrfw' ); ?></h3>
			<p><?php echo esc_html( $description ); ?></p>
		<?php endif; ?>

		<?php if ( ! empty( $products ) && is_array( $products ) ) : ?>
			<h3><?php esc_html_e( 'Prodotti RAEE ordinati', 'icrfw' ); ?></h3>
			<table style="width: 100%; border-collapse: collapse;">
				<thead>
					<tr style="background-color: #f5f5f5;">
						<th style="padding: 8px; text-align: left; border-bottom: 1px solid #ccc;"><?php esc_html_e( 'Prodotto', 'icrfw' ); ?></th>
						<th style="padding: 8px; text-align: center; border-bottom: 1px solid #ccc;"><?php esc_html_e( 'Categoria', 'icrfw' ); ?></th>
						<th style="padding: 8px; text-align: center; border-bottom: 1px solid #ccc;"><?php esc_html_e( 'Quantità', 'icrfw' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $products as $product ) : ?>
						<tr>
							<td style="padding: 8px; border-bottom: 1px solid #ccc;"><?php echo esc_html( $product['product_name'] ); ?></td>
							<td style="padding: 8px; text-align: center; border-bottom: 1px solid #ccc;"><?php echo esc_html( $product['category'] ); ?></td>
							<td style="padding: 8px; text-align: center; border-bottom: 1px solid #ccc;"><?php echo esc_html( $product['quantity'] ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>

		<p style="margin-top: 20px;">
			<a href="<?php echo esc_url( admin_url( 'post.php?post=' . $order_id . '&action=edit' ) ); ?>" style="background: #0073aa; color: #fff; padding: 10px 20px; text-decoration: none; border-radius: 3px;">
				<?php esc_html_e( 'Visualizza ordine', 'icrfw' ); ?>
			</a>
		</p>
		<?php
		$message = ob_get_clean();

		$headers = array( 'Content-Type: text/html; charset=UTF-8' );

		$sent = wp_mail( $recipient, $subject, $message, $headers );

		if ( $sent ) {
			$order->update_meta_data( '_icrfw_takeback_notification_sent', 'yes' );
			$order->save();
		}
	}

	/**
	 * Display takeback info on thank you page
	 *
	 * @param int $order_id Order ID.
	 *
	 * @return void
	 */
	public function display_takeback_thankyou( $order_id ) {
		$order              = wc_get_order( $order_id );
		$takeback_requested = $order->get_meta( '_icrfw_takeback_requested' );

		if ( 'yes' !== $takeback_requested ) {
			return;
		}
		?>
		<div class="icrfw-takeback-thankyou">
			<h2><?php esc_html_e( 'Ritiro 1:1 RAEE', 'icrfw' ); ?></h2>
			<p>
				<?php esc_html_e( 'Hai richiesto il ritiro gratuito del tuo vecchio apparecchio. Sarai contattato per organizzare il ritiro al momento della consegna.', 'icrfw' ); ?>
			</p>
		</div>
		<?php
	}

	/**
	 * Display takeback info in order details (My Account)
	 *
	 * @param WC_Order $order Order object.
	 *
	 * @return void
	 */
	public function display_takeback_order_details( $order ) {
		$takeback_requested = $order->get_meta( '_icrfw_takeback_requested' );

		if ( 'yes' !== $takeback_requested ) {
			return;
		}

		$description = $order->get_meta( '_icrfw_takeback_description' );
		?>
		<section class="icrfw-takeback-order-details">
			<h2><?php esc_html_e( 'Ritiro 1:1 RAEE', 'icrfw' ); ?></h2>
			<p>
				<span class="icrfw-takeback-badge"><?php esc_html_e( 'Richiesto', 'icrfw' ); ?></span>
			</p>
			<?php if ( ! empty( $description ) ) : ?>
				<p>
					<strong><?php esc_html_e( 'Apparecchio da ritirare:', 'icrfw' ); ?></strong>
					<?php echo esc_html( $description ); ?>
				</p>
			<?php endif; ?>
			<p>
				<small><?php esc_html_e( 'Sarai contattato per organizzare il ritiro al momento della consegna.', 'icrfw' ); ?></small>
			</p>
		</section>
		<?php
	}

	/**
	 * Check if order has takeback request
	 *
	 * @param int $order_id Order ID.
	 *
	 * @return bool
	 */
	public static function order_has_takeback( $order_id ) {
		$order = wc_get_order( $order_id );

		if ( ! $order ) {
			return false;
		}

		return 'yes' === $order->get_meta( '_icrfw_takeback_requested' );
	}
}

new ICRFW_Takeback();
