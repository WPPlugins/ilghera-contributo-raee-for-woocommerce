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

		/* Order details (thank you page + my account) */
		add_action( 'woocommerce_order_details_after_order_table', array( $this, 'display_takeback_order_details' ) );
	}

	/**
	 * Check if takeback is enabled
	 *
	 * Takeback requires both the main plugin and takeback-specific option to be enabled.
	 *
	 * @return bool
	 */
	public static function is_enabled() {
		/* Check if main plugin is enabled */
		if ( ! get_option( 'icrfw-enabled', 1 ) ) {
			return false;
		}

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

			if ( ICRFW_Product::has_raee_category( $product_id ) ) {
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

		$checkbox_text = get_option( 'icrfw-takeback-text', __( 'Richiedo il ritiro gratuito del mio vecchio apparecchio (ritiro 1:1)', 'ilghera-contributo-raee-for-woocommerce' ) );
		$info_text     = get_option( 'icrfw-takeback-info', '' );
		?>
		<div class="icrfw-takeback-wrapper">
			<h3><?php esc_html_e( 'Ritiro 1:1 RAEE', 'ilghera-contributo-raee-for-woocommerce' ); ?></h3>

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
						<?php esc_html_e( 'Descrizione apparecchio da ritirare', 'ilghera-contributo-raee-for-woocommerce' ); ?>
						<span class="optional">(<?php esc_html_e( 'opzionale', 'ilghera-contributo-raee-for-woocommerce' ); ?>)</span>
					</label>
					<textarea name="icrfw_takeback_description" id="icrfw_takeback_description" class="input-text" rows="3" placeholder="<?php esc_attr_e( 'Es: Frigorifero marca XYZ, modello ABC, colore bianco', 'ilghera-contributo-raee-for-woocommerce' ); ?>"></textarea>
				</p>
			</div>

			<p class="icrfw-takeback-note">
				<small>
					<?php esc_html_e( 'Ai sensi del D.Lgs. 49/2014, hai diritto al ritiro gratuito del tuo vecchio apparecchio equivalente al momento della consegna del nuovo prodotto.', 'ilghera-contributo-raee-for-woocommerce' ); ?>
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

				if ( ICRFW_Product::has_raee_category( $product_id ) ) {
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
				<?php esc_html_e( 'Ritiro 1:1 RAEE', 'ilghera-contributo-raee-for-woocommerce' ); ?>
			</h3>

			<p>
				<span class="icrfw-takeback-status" style="background: #00a32a; color: #fff; padding: 2px 8px; border-radius: 3px;">
					<?php esc_html_e( 'Richiesto', 'ilghera-contributo-raee-for-woocommerce' ); ?>
				</span>
			</p>

			<?php if ( ! empty( $description ) ) : ?>
				<p>
					<strong><?php esc_html_e( 'Descrizione apparecchio:', 'ilghera-contributo-raee-for-woocommerce' ); ?></strong><br>
					<?php echo esc_html( $description ); ?>
				</p>
			<?php endif; ?>

			<?php if ( ! empty( $products ) && is_array( $products ) ) : ?>
				<p>
					<strong><?php esc_html_e( 'Prodotti RAEE ordinati:', 'ilghera-contributo-raee-for-woocommerce' ); ?></strong>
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
	 * Display takeback info in order details (thank you page + My Account)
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
			<h2><?php esc_html_e( 'Ritiro 1:1 RAEE', 'ilghera-contributo-raee-for-woocommerce' ); ?></h2>
			<p>
				<span class="icrfw-takeback-badge"><?php esc_html_e( 'Richiesto', 'ilghera-contributo-raee-for-woocommerce' ); ?></span>
			</p>
			<?php if ( ! empty( $description ) ) : ?>
				<p>
					<strong><?php esc_html_e( 'Apparecchio da ritirare:', 'ilghera-contributo-raee-for-woocommerce' ); ?></strong>
					<?php echo esc_html( $description ); ?>
				</p>
			<?php endif; ?>
			<p>
				<small><?php esc_html_e( 'Sarai contattato per organizzare il ritiro al momento della consegna.', 'ilghera-contributo-raee-for-woocommerce' ); ?></small>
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
