<?php
/**
 * Main plugin class
 *
 * Singleton orchestrator for the plugin.
 *
 * @author ilGhera
 * @package ilghera-contributo-raee-for-woocommerce/includes
 *
 * @since 1.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * ICRFW class
 *
 * @since 1.0.0
 */
class ICRFW {

	/**
	 * Singleton instance
	 *
	 * @var ICRFW
	 */
	private static $instance = null;

	/**
	 * Plugin version
	 *
	 * @var string
	 */
	public $version = '1.0.0';

	/**
	 * Get singleton instance
	 *
	 * @return ICRFW
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Private constructor
	 *
	 * @return void
	 */
	private function __construct() {
		$this->init_hooks();
	}

	/**
	 * Initialize hooks
	 *
	 * @return void
	 */
	private function init_hooks() {
		/* Plugin action links */
		add_filter( 'plugin_action_links_' . ICRFW_BASENAME, array( $this, 'plugin_action_links' ) );

		/* Plugin row meta */
		add_filter( 'plugin_row_meta', array( $this, 'plugin_row_meta' ), 10, 2 );

		/* Add RAEE icon to product tab */
		add_action( 'admin_head', array( $this, 'add_raee_tab_icon' ) );
	}

	/**
	 * Add plugin action links
	 *
	 * @param array $links Plugin action links.
	 *
	 * @return array
	 */
	public function plugin_action_links( $links ) {
		$plugin_links = array(
			'<a href="' . esc_url( admin_url( 'admin.php?page=icrfw-settings' ) ) . '">' . esc_html__( 'Impostazioni', 'icrfw' ) . '</a>',
		);

		return array_merge( $plugin_links, $links );
	}

	/**
	 * Add plugin row meta
	 *
	 * @param array  $links Plugin row meta.
	 * @param string $file  Plugin file.
	 *
	 * @return array
	 */
	public function plugin_row_meta( $links, $file ) {
		if ( ICRFW_BASENAME === $file ) {
			$row_meta = array(
				'docs'    => '<a href="' . esc_url( 'https://www.ilghera.com/documentation/ilghera-contributo-raee-for-woocommerce/' ) . '" target="_blank">' . esc_html__( 'Documentazione', 'icrfw' ) . '</a>',
				'support' => '<a href="' . esc_url( 'https://www.ilghera.com/support/' ) . '" target="_blank">' . esc_html__( 'Supporto', 'icrfw' ) . '</a>',
			);

			return array_merge( $links, $row_meta );
		}

		return $links;
	}

	/**
	 * Add RAEE tab icon
	 *
	 * @return void
	 */
	public function add_raee_tab_icon() {
		$screen = get_current_screen();

		if ( ! $screen || 'product' !== $screen->id ) {
			return;
		}
		?>
		<style>
			#woocommerce-product-data ul.wc-tabs li.raee_options a::before {
				content: "\f463";
				font-family: dashicons;
			}
		</style>
		<?php
	}

	/**
	 * Check if plugin is enabled
	 *
	 * @return bool
	 */
	public static function is_enabled() {
		return (bool) get_option( 'icrfw-enabled', 1 );
	}

	/**
	 * Check if premium version is active
	 *
	 * @return bool
	 */
	public static function is_premium() {
		return file_exists( ICRFW_INCLUDES . 'premium/class-icrfw-import-export.php' );
	}

	/**
	 * Check if premium license is valid
	 *
	 * @return bool
	 */
	public static function is_license_valid() {
		$key = get_option( 'icrfw-premium-key' );

		if ( empty( $key ) ) {
			return false;
		}

		$decoded_key = explode( '|', base64_decode( $key ) );

		if ( ! isset( $decoded_key[1] ) ) {
			return false;
		}

		$bought_date = gmdate( 'd-m-Y', strtotime( $decoded_key[1] ) );
		$limit       = strtotime( $bought_date . ' + 365 day' );
		$now         = strtotime( 'today' );

		return $limit >= $now;
	}

	/**
	 * Get RAEE info for order
	 *
	 * @param int $order_id Order ID.
	 *
	 * @return array
	 */
	public static function get_order_raee_info( $order_id ) {
		$order = wc_get_order( $order_id );

		if ( ! $order ) {
			return array();
		}

		return array(
			'total_fee'          => $order->get_meta( '_icrfw_total_fee' ),
			'fee_details'        => $order->get_meta( '_icrfw_fee_details' ),
			'takeback_requested' => $order->get_meta( '_icrfw_takeback_requested' ),
			'takeback_products'  => $order->get_meta( '_icrfw_takeback_products' ),
		);
	}

	/**
	 * Get orders with RAEE fee
	 *
	 * @param array $args Query arguments.
	 *
	 * @return array
	 */
	public static function get_orders_with_raee( $args = array() ) {
		$defaults = array(
			'limit'      => -1,
			'status'     => array( 'wc-completed', 'wc-processing' ),
			'date_after' => '',
			'date_before' => '',
		);

		$args = wp_parse_args( $args, $defaults );

		$query_args = array(
			'limit'      => $args['limit'],
			'status'     => $args['status'],
			'meta_key'   => '_icrfw_total_fee',
			'meta_compare' => 'EXISTS',
			'return'     => 'ids',
		);

		if ( ! empty( $args['date_after'] ) ) {
			$query_args['date_after'] = $args['date_after'];
		}

		if ( ! empty( $args['date_before'] ) ) {
			$query_args['date_before'] = $args['date_before'];
		}

		return wc_get_orders( $query_args );
	}

	/**
	 * Get total RAEE collected in period
	 *
	 * @param string $date_from Start date (Y-m-d).
	 * @param string $date_to   End date (Y-m-d).
	 *
	 * @return float
	 */
	public static function get_total_raee_collected( $date_from = '', $date_to = '' ) {
		$args = array(
			'status' => array( 'wc-completed', 'wc-processing' ),
		);

		if ( ! empty( $date_from ) ) {
			$args['date_after'] = $date_from;
		}

		if ( ! empty( $date_to ) ) {
			$args['date_before'] = $date_to . ' 23:59:59';
		}

		$order_ids = self::get_orders_with_raee( $args );
		$total     = 0;

		foreach ( $order_ids as $order_id ) {
			$order = wc_get_order( $order_id );
			if ( $order ) {
				$fee = $order->get_meta( '_icrfw_total_fee' );
				if ( $fee ) {
					$total += floatval( $fee );
				}
			}
		}

		return $total;
	}

	/**
	 * Get RAEE statistics by category
	 *
	 * @param string $date_from Start date (Y-m-d).
	 * @param string $date_to   End date (Y-m-d).
	 *
	 * @return array
	 */
	public static function get_raee_stats_by_category( $date_from = '', $date_to = '' ) {
		$args = array(
			'status' => array( 'wc-completed', 'wc-processing' ),
		);

		if ( ! empty( $date_from ) ) {
			$args['date_after'] = $date_from;
		}

		if ( ! empty( $date_to ) ) {
			$args['date_before'] = $date_to . ' 23:59:59';
		}

		$order_ids = self::get_orders_with_raee( $args );
		$stats     = array();

		foreach ( ICRFW_Rates::get_categories() as $code => $name ) {
			$stats[ $code ] = array(
				'name'     => $name,
				'quantity' => 0,
				'total'    => 0,
			);
		}

		foreach ( $order_ids as $order_id ) {
			$order       = wc_get_order( $order_id );
			$fee_details = $order->get_meta( '_icrfw_fee_details' );

			if ( ! empty( $fee_details ) && is_array( $fee_details ) ) {
				foreach ( $fee_details as $detail ) {
					$category = $detail['category'];
					if ( isset( $stats[ $category ] ) ) {
						$stats[ $category ]['quantity'] += $detail['quantity'];
						$stats[ $category ]['total']    += $detail['subtotal'];
					}
				}
			}
		}

		return $stats;
	}
}

/* Initialize the plugin */
ICRFW::get_instance();
