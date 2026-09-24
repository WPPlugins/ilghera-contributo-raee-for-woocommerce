<?php
/**
 * Cart class
 *
 * Handles RAEE fee calculation and display in cart/checkout.
 *
 * @author ilGhera
 * @package ilghera-contributo-raee-for-woocommerce/includes
 *
 * @since 1.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * ICRFW_Cart class
 *
 * @since 1.0.0
 */
class ICRFW_Cart {

	/**
	 * Fee details for current cart
	 *
	 * @var array
	 */
	private $fee_details = array();

	/**
	 * The constructor
	 *
	 * @return void
	 */
	public function __construct() {
		/* Calculate fees */
		add_action( 'woocommerce_cart_calculate_fees', array( $this, 'add_raee_fees' ) );

		/* Save fee details to order */
		add_action( 'woocommerce_checkout_create_order', array( $this, 'save_order_raee_data' ), 20, 2 );

		/* Display fee details in cart */
		add_action( 'woocommerce_cart_totals_after_order_total', array( $this, 'display_fee_details_cart' ) );
		add_action( 'woocommerce_review_order_after_order_total', array( $this, 'display_fee_details_checkout' ) );

		/* Admin order display */
		add_action( 'woocommerce_admin_order_data_after_billing_address', array( $this, 'display_order_raee_data' ) );

		/* Order item meta */
		add_action( 'woocommerce_checkout_create_order_line_item', array( $this, 'add_order_item_meta' ), 10, 4 );

		/* Email */
		add_action( 'woocommerce_email_after_order_table', array( $this, 'add_raee_info_to_email' ), 10, 4 );

		/* Thank you page */
		add_action( 'woocommerce_thankyou', array( $this, 'display_raee_info_thankyou' ), 5 );
	}

	/**
	 * Calculate and add RAEE fees to cart
	 *
	 * @param WC_Cart $cart Cart object.
	 *
	 * @return void
	 */
	public function add_raee_fees( $cart ) {
		if ( is_admin() && ! defined( 'DOING_AJAX' ) ) {
			return;
		}

		/* Check if plugin is enabled */
		if ( ! get_option( 'icrfw-enabled', 1 ) ) {
			return;
		}

		$total_fee        = 0;
		$this->fee_details = array();

		foreach ( $cart->get_cart() as $cart_item_key => $cart_item ) {
			$product_id = $cart_item['product_id'];
			$quantity   = $cart_item['quantity'];

			/* Get RAEE data */
			$raee_data = ICRFW_Product::get_raee_data( $product_id );

			if ( empty( $raee_data['category'] ) ) {
				continue;
			}

			$rate     = $raee_data['rate'];
			$item_fee = $rate * $quantity;

			if ( $item_fee > 0 ) {
				$total_fee += $item_fee;

				$product = $cart_item['data'];

				$this->fee_details[] = array(
					'product_id'   => $product_id,
					'product_name' => $product->get_name(),
					'category'     => $raee_data['category'],
					'subcategory'  => $raee_data['subcategory'],
					'rate'         => $rate,
					'quantity'     => $quantity,
					'subtotal'     => $item_fee,
				);
			}
		}

		if ( $total_fee > 0 ) {
			$fee_label  = get_option( 'icrfw-fee-label', __( 'Eco-contributo RAEE', 'ilghera-contributo-raee-for-woocommerce' ) );
			$is_taxable = 'yes' === get_option( 'icrfw-fee-taxable', 'no' );

			$cart->add_fee( $fee_label, $total_fee, $is_taxable );

			/* Store details in session */
			WC()->session->set( 'icrfw_fee_details', $this->fee_details );
		} else {
			WC()->session->set( 'icrfw_fee_details', array() );
		}
	}

	/**
	 * Save RAEE data to order
	 *
	 * @param WC_Order $order Order object.
	 * @param array    $data  Posted data.
	 *
	 * @return void
	 */
	public function save_order_raee_data( $order, $data ) {
		$fee_details = WC()->session->get( 'icrfw_fee_details', array() );

		if ( ! empty( $fee_details ) ) {
			$total_fee = array_sum( array_column( $fee_details, 'subtotal' ) );

			$order->update_meta_data( '_icrfw_total_fee', $total_fee );
			$order->update_meta_data( '_icrfw_fee_details', $fee_details );
		}
	}

	/**
	 * Add RAEE meta to order line item
	 *
	 * @param WC_Order_Item_Product $item          Order item.
	 * @param string                $cart_item_key Cart item key.
	 * @param array                 $values        Cart item values.
	 * @param WC_Order              $order         Order object.
	 *
	 * @return void
	 */
	public function add_order_item_meta( $item, $cart_item_key, $values, $order ) {
		$product_id = $values['product_id'];
		$raee_data  = ICRFW_Product::get_raee_data( $product_id );

		if ( ! empty( $raee_data['category'] ) ) {
			$item->update_meta_data( '_icrfw_category', $raee_data['category'] );
			if ( ! empty( $raee_data['subcategory'] ) ) {
				$item->update_meta_data( '_icrfw_subcategory', $raee_data['subcategory'] );
			}
			$item->update_meta_data( '_icrfw_rate', $raee_data['rate'] );
		}
	}

	/**
	 * Display fee details in cart
	 *
	 * @return void
	 */
	public function display_fee_details_cart() {
		$this->display_fee_details( 'cart' );
	}

	/**
	 * Display fee details in checkout
	 *
	 * @return void
	 */
	public function display_fee_details_checkout() {
		$this->display_fee_details( 'checkout' );
	}

	/**
	 * Display fee details
	 *
	 * @param string $context Context (cart or checkout).
	 *
	 * @return void
	 */
	private function display_fee_details( $context = 'cart' ) {
		/* Check if plugin is enabled */
		if ( ! get_option( 'icrfw-enabled', 1 ) ) {
			return;
		}

		$fee_details = WC()->session->get( 'icrfw_fee_details', array() );

		if ( empty( $fee_details ) ) {
			return;
		}

		$show_details = apply_filters( 'icrfw_show_fee_details', true, $context );

		if ( ! $show_details ) {
			return;
		}
		?>
		<tr class="icrfw-fee-details">
			<td colspan="2">
				<details class="icrfw-details">
					<summary><?php esc_html_e( 'Dettaglio eco-contributo RAEE', 'ilghera-contributo-raee-for-woocommerce' ); ?></summary>
					<table class="icrfw-details-table">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Prodotto', 'ilghera-contributo-raee-for-woocommerce' ); ?></th>
								<th><?php esc_html_e( 'Cat.', 'ilghera-contributo-raee-for-woocommerce' ); ?></th>
								<th><?php esc_html_e( 'Tariffa', 'ilghera-contributo-raee-for-woocommerce' ); ?></th>
								<th><?php esc_html_e( 'Qtà', 'ilghera-contributo-raee-for-woocommerce' ); ?></th>
								<th><?php esc_html_e( 'Totale', 'ilghera-contributo-raee-for-woocommerce' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $fee_details as $detail ) : ?>
								<tr>
									<td><?php echo esc_html( $detail['product_name'] ); ?></td>
									<td><?php echo esc_html( self::format_category_label( $detail ) ); ?></td>
									<td><?php echo wp_kses_post( wc_price( $detail['rate'] ) ); ?></td>
									<td><?php echo esc_html( $detail['quantity'] ); ?></td>
									<td><?php echo wp_kses_post( wc_price( $detail['subtotal'] ) ); ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</details>
			</td>
		</tr>
		<?php
	}

	/**
	 * Display RAEE data in admin order page
	 *
	 * @param WC_Order $order Order object.
	 *
	 * @return void
	 */
	public function display_order_raee_data( $order ) {
		$total_fee   = $order->get_meta( '_icrfw_total_fee' );
		$fee_details = $order->get_meta( '_icrfw_fee_details' );

		if ( empty( $total_fee ) ) {
			return;
		}
		?>
		<div class="icrfw-order-data">
			<h3><?php esc_html_e( 'Eco-contributo RAEE', 'ilghera-contributo-raee-for-woocommerce' ); ?></h3>
			<p>
				<strong><?php esc_html_e( 'Totale:', 'ilghera-contributo-raee-for-woocommerce' ); ?></strong>
				<?php echo wp_kses_post( wc_price( $total_fee ) ); ?>
			</p>

			<?php if ( ! empty( $fee_details ) && is_array( $fee_details ) ) : ?>
				<table class="widefat striped">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Prodotto', 'ilghera-contributo-raee-for-woocommerce' ); ?></th>
							<th><?php esc_html_e( 'Categoria', 'ilghera-contributo-raee-for-woocommerce' ); ?></th>
							<th><?php esc_html_e( 'Tariffa', 'ilghera-contributo-raee-for-woocommerce' ); ?></th>
							<th><?php esc_html_e( 'Qtà', 'ilghera-contributo-raee-for-woocommerce' ); ?></th>
							<th><?php esc_html_e( 'Totale', 'ilghera-contributo-raee-for-woocommerce' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $fee_details as $detail ) : ?>
							<tr>
								<td><?php echo esc_html( $detail['product_name'] ); ?></td>
								<td><?php echo esc_html( self::format_category_label( $detail ) . ' - ' . ICRFW_Rates::get_category_name( $detail['category'] ) ); ?></td>
								<td><?php echo wp_kses_post( wc_price( $detail['rate'] ) ); ?></td>
								<td><?php echo esc_html( $detail['quantity'] ); ?></td>
								<td><?php echo wp_kses_post( wc_price( $detail['subtotal'] ) ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Add RAEE info to order emails
	 *
	 * @param WC_Order $order         Order object.
	 * @param bool     $sent_to_admin Whether email is sent to admin.
	 * @param bool     $plain_text    Whether email is plain text.
	 * @param WC_Email $email         Email object.
	 *
	 * @return void
	 */
	public function add_raee_info_to_email( $order, $sent_to_admin, $plain_text, $email = null ) {
		$total_fee = $order->get_meta( '_icrfw_total_fee' );

		if ( empty( $total_fee ) ) {
			return;
		}

		$fee_details = $order->get_meta( '_icrfw_fee_details' );

		if ( $plain_text ) {
			echo "\n" . esc_html__( 'Eco-contributo RAEE', 'ilghera-contributo-raee-for-woocommerce' ) . "\n";
			echo '================================' . "\n";
			echo esc_html__( 'Totale:', 'ilghera-contributo-raee-for-woocommerce' ) . ' ' . esc_html( wp_strip_all_tags( wc_price( $total_fee ) ) ) . "\n";

			if ( ! empty( $fee_details ) && is_array( $fee_details ) ) {
				echo "\n";
				foreach ( $fee_details as $detail ) {
					echo esc_html( $detail['product_name'] ) . ' (' . esc_html( self::format_category_label( $detail ) ) . '): ';
					echo esc_html( $detail['quantity'] ) . ' x ' . esc_html( wp_strip_all_tags( wc_price( $detail['rate'] ) ) );
					echo ' = ' . esc_html( wp_strip_all_tags( wc_price( $detail['subtotal'] ) ) ) . "\n";
				}
			}
		} else {
			?>
			<div class="icrfw-email-section" style="margin-bottom: 20px; padding: 15px; background-color: #f8f8f8; border-left: 3px solid #0073aa;">
				<h3 style="margin-top: 0; color: #0073aa;"><?php esc_html_e( 'Eco-contributo RAEE', 'ilghera-contributo-raee-for-woocommerce' ); ?></h3>
				<p style="margin: 0;">
					<strong><?php esc_html_e( 'Totale eco-contributo:', 'ilghera-contributo-raee-for-woocommerce' ); ?></strong>
					<?php echo wp_kses_post( wc_price( $total_fee ) ); ?>
				</p>

				<?php if ( ! empty( $fee_details ) && is_array( $fee_details ) ) : ?>
					<table style="width: 100%; margin-top: 10px; border-collapse: collapse;">
						<thead>
							<tr style="background-color: #e9e9e9;">
								<th style="text-align: left; padding: 5px;"><?php esc_html_e( 'Prodotto', 'ilghera-contributo-raee-for-woocommerce' ); ?></th>
								<th style="text-align: center; padding: 5px;"><?php esc_html_e( 'Cat.', 'ilghera-contributo-raee-for-woocommerce' ); ?></th>
								<th style="text-align: right; padding: 5px;"><?php esc_html_e( 'Importo', 'ilghera-contributo-raee-for-woocommerce' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $fee_details as $detail ) : ?>
								<tr>
									<td style="padding: 5px; border-bottom: 1px solid #e9e9e9;">
										<?php echo esc_html( $detail['product_name'] ); ?>
									</td>
									<td style="text-align: center; padding: 5px; border-bottom: 1px solid #e9e9e9;">
										<?php echo esc_html( self::format_category_label( $detail ) ); ?>
									</td>
									<td style="text-align: right; padding: 5px; border-bottom: 1px solid #e9e9e9;">
										<?php echo wp_kses_post( wc_price( $detail['subtotal'] ) ); ?>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				<?php endif; ?>

				<p style="margin: 10px 0 0 0; font-size: 0.9em; color: #666;">
					<?php esc_html_e( 'L\'eco-contributo RAEE è destinato al finanziamento del sistema di raccolta e riciclaggio dei rifiuti di apparecchiature elettriche ed elettroniche (RAEE), in conformità con la normativa italiana.', 'ilghera-contributo-raee-for-woocommerce' ); ?>
				</p>
			</div>
			<?php

			/* Add takeback info if requested */
			$this->add_takeback_info_to_email( $order, $sent_to_admin, $plain_text );
		}
	}

	/**
	 * Add takeback info to order emails
	 *
	 * @param WC_Order $order         Order object.
	 * @param bool     $sent_to_admin Whether email is sent to admin.
	 * @param bool     $plain_text    Whether email is plain text.
	 *
	 * @return void
	 */
	private function add_takeback_info_to_email( $order, $sent_to_admin, $plain_text ) {
		$takeback_requested = $order->get_meta( '_icrfw_takeback_requested' );

		if ( 'yes' !== $takeback_requested ) {
			return;
		}

		$description = $order->get_meta( '_icrfw_takeback_description' );

		if ( $plain_text ) {
			echo "\n" . esc_html__( 'Ritiro 1:1 RAEE', 'ilghera-contributo-raee-for-woocommerce' ) . "\n";
			echo '================================' . "\n";
			echo esc_html__( 'È stato richiesto il ritiro gratuito del vecchio apparecchio.', 'ilghera-contributo-raee-for-woocommerce' ) . "\n";
			if ( $description ) {
				echo esc_html__( 'Apparecchio da ritirare:', 'ilghera-contributo-raee-for-woocommerce' ) . ' ' . esc_html( $description ) . "\n";
			}
		} else {
			?>
			<div class="icrfw-email-section" style="margin-bottom: 20px; padding: 15px; background-color: #fff8e5; border-left: 3px solid #f0ad4e;">
				<h3 style="margin-top: 0; color: #d68000;"><?php esc_html_e( 'Ritiro 1:1 RAEE', 'ilghera-contributo-raee-for-woocommerce' ); ?></h3>
				<p style="margin: 0;">
					<span style="display: inline-block; background-color: #28a745; color: #fff; padding: 2px 8px; border-radius: 3px; font-size: 12px; margin-right: 10px;">
						<?php esc_html_e( 'Richiesto', 'ilghera-contributo-raee-for-woocommerce' ); ?>
					</span>
					<?php esc_html_e( 'È stato richiesto il ritiro gratuito del vecchio apparecchio.', 'ilghera-contributo-raee-for-woocommerce' ); ?>
				</p>
				<?php if ( $description ) : ?>
					<p style="margin: 10px 0 0 0;">
						<strong><?php esc_html_e( 'Apparecchio da ritirare:', 'ilghera-contributo-raee-for-woocommerce' ); ?></strong><br>
						<?php echo esc_html( $description ); ?>
					</p>
				<?php endif; ?>
				<p style="margin: 10px 0 0 0; font-size: 0.9em; color: #666;">
					<?php esc_html_e( 'Il cliente verrà contattato per organizzare il ritiro al momento della consegna.', 'ilghera-contributo-raee-for-woocommerce' ); ?>
				</p>
			</div>
			<?php
		}
	}

	/**
	 * Display RAEE info on thank you page
	 *
	 * @param int $order_id Order ID.
	 *
	 * @return void
	 */
	public function display_raee_info_thankyou( $order_id ) {
		$order     = wc_get_order( $order_id );
		$total_fee = $order->get_meta( '_icrfw_total_fee' );

		if ( empty( $total_fee ) ) {
			return;
		}
		?>
		<div class="icrfw-thankyou-info">
			<h2><?php esc_html_e( 'Eco-contributo RAEE', 'ilghera-contributo-raee-for-woocommerce' ); ?></h2>
			<p>
				<?php
				printf(
					/* translators: %s: total fee */
					esc_html__( 'Questo ordine include un eco-contributo RAEE di %s destinato al finanziamento del sistema di raccolta e riciclaggio dei rifiuti di apparecchiature elettriche ed elettroniche.', 'ilghera-contributo-raee-for-woocommerce' ),
					wp_kses_post( wc_price( $total_fee ) )
				);
				?>
			</p>
		</div>
		<?php
	}

	/**
	 * Format a fee detail category label, including subcategory when present
	 *
	 * @param array $detail Fee detail.
	 *
	 * @return string
	 */
	private static function format_category_label( $detail ) {
		$category    = isset( $detail['category'] ) ? $detail['category'] : '';
		$subcategory = isset( $detail['subcategory'] ) ? $detail['subcategory'] : '';

		if ( '' !== $subcategory ) {
			return $category . ' · ' . $subcategory;
		}

		return $category;
	}

	/**
	 * Get total RAEE fee for current cart
	 *
	 * @return float
	 */
	public static function get_cart_raee_total() {
		$fee_details = WC()->session ? WC()->session->get( 'icrfw_fee_details', array() ) : array();

		if ( empty( $fee_details ) ) {
			return 0;
		}

		return array_sum( array_column( $fee_details, 'subtotal' ) );
	}

	/**
	 * Check if cart has RAEE products
	 *
	 * @return bool
	 */
	public static function cart_has_raee_products() {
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
}

new ICRFW_Cart();
