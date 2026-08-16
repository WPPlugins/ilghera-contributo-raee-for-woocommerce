<?php
/**
 * Installation class
 *
 * Handles plugin installation, database creation, and default data import.
 *
 * @author ilGhera
 * @package ilghera-contributo-raee-for-woocommerce/includes
 *
 * @since 1.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * ICRFW_Install class
 *
 * @since 1.0.0
 */
class ICRFW_Install {

	/**
	 * Database version
	 *
	 * @var string
	 */
	private static $db_version = '1.0.0';

	/**
	 * The constructor
	 *
	 * @return void
	 */
	public function __construct() {
		add_action( 'admin_init', array( $this, 'check_version' ) );
		add_action( 'admin_init', array( $this, 'activation_redirect' ) );
	}

	/**
	 * Check version and run install if needed
	 *
	 * @return void
	 */
	public function check_version() {
		$installed_version = get_option( 'icrfw_db_version' );

		if ( ! $installed_version || version_compare( $installed_version, self::$db_version, '<' ) ) {
			self::install();
		}
	}

	/**
	 * Redirect to settings page after activation
	 *
	 * @return void
	 */
	public function activation_redirect() {
		if ( get_transient( 'icrfw_activation_redirect' ) ) {
			delete_transient( 'icrfw_activation_redirect' );

			if ( ! isset( $_GET['activate-multi'] ) ) {
				wp_safe_redirect( admin_url( 'admin.php?page=icrfw-settings' ) );
				exit;
			}
		}
	}

	/**
	 * Install the plugin
	 *
	 * @return void
	 */
	public static function install() {
		self::create_tables();
		self::import_default_rates();
		self::set_default_options();
		update_option( 'icrfw_db_version', self::$db_version );
	}

	/**
	 * Create database tables
	 *
	 * @return void
	 */
	private static function create_tables() {
		global $wpdb;

		$charset_collate = $wpdb->get_charset_collate();
		$table_name      = $wpdb->prefix . 'icrfw_rates';

		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table_name ) ) !== $table_name ) {

			$sql = "CREATE TABLE $table_name (
				id              BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
				category        VARCHAR(10) NOT NULL,
				subcategory     VARCHAR(100),
				description     VARCHAR(255),
				rate            DECIMAL(10,4) NOT NULL,
				unit            VARCHAR(20) DEFAULT 'piece',
				consortium      VARCHAR(50) DEFAULT 'erion',
				effective_date  DATE,
				expiry_date     DATE,
				PRIMARY KEY (id),
				KEY category (category),
				KEY consortium (consortium)
			) $charset_collate;";

			require_once ABSPATH . 'wp-admin/includes/upgrade.php';
			dbDelta( $sql );
		}
	}

	/**
	 * Import default rates from JSON file
	 *
	 * @return bool
	 */
	private static function import_default_rates() {
		global $wpdb;

		$table_name = $wpdb->prefix . 'icrfw_rates';

		/* Check if rates already exist */
		$count = $wpdb->get_var( "SELECT COUNT(*) FROM $table_name" );

		if ( $count > 0 ) {
			return false;
		}

		$json_file = ICRFW_DIR . 'data/erion-rates-default.json';

		if ( ! file_exists( $json_file ) ) {
			return false;
		}

		$json_data = file_get_contents( $json_file );
		$rates     = json_decode( $json_data, true );

		if ( ! is_array( $rates ) ) {
			return false;
		}

		foreach ( $rates as $rate_data ) {
			$wpdb->insert(
				$table_name,
				array(
					'category'       => sanitize_text_field( $rate_data['category'] ),
					'subcategory'    => isset( $rate_data['subcategory'] ) ? sanitize_text_field( $rate_data['subcategory'] ) : '',
					'description'    => isset( $rate_data['description'] ) ? sanitize_text_field( $rate_data['description'] ) : '',
					'rate'           => floatval( $rate_data['rate'] ),
					'unit'           => isset( $rate_data['unit'] ) ? sanitize_text_field( $rate_data['unit'] ) : 'piece',
					'consortium'     => isset( $rate_data['consortium'] ) ? sanitize_text_field( $rate_data['consortium'] ) : 'erion',
					'effective_date' => isset( $rate_data['effective_date'] ) ? sanitize_text_field( $rate_data['effective_date'] ) : current_time( 'Y-m-d' ),
					'expiry_date'    => isset( $rate_data['expiry_date'] ) ? sanitize_text_field( $rate_data['expiry_date'] ) : null,
				),
				array( '%s', '%s', '%s', '%f', '%s', '%s', '%s', '%s' )
			);
		}

		return true;
	}

	/**
	 * Set default options
	 *
	 * @return void
	 */
	private static function set_default_options() {
		$defaults = array(
			'icrfw-enabled'          => 1,
			'icrfw-fee-label'        => __( 'Eco-contributo RAEE', 'icrfw' ),
			'icrfw-fee-taxable'      => 'no',
			'icrfw-takeback-enabled' => 1,
			'icrfw-takeback-email'   => get_option( 'admin_email' ),
		);

		foreach ( $defaults as $key => $value ) {
			if ( false === get_option( $key ) ) {
				update_option( $key, $value );
			}
		}
	}

	/**
	 * Get table name
	 *
	 * @return string
	 */
	public static function get_table_name() {
		global $wpdb;
		return $wpdb->prefix . 'icrfw_rates';
	}

	/**
	 * Drop tables on uninstall
	 *
	 * @return void
	 */
	public static function uninstall() {
		global $wpdb;

		$table_name = $wpdb->prefix . 'icrfw_rates';
		$wpdb->query( "DROP TABLE IF EXISTS $table_name" );

		/* Delete options */
		$wpdb->query( "DELETE FROM $wpdb->options WHERE option_name LIKE 'icrfw%'" );

		/* Delete post meta */
		$wpdb->query( "DELETE FROM $wpdb->postmeta WHERE meta_key LIKE '_icrfw%'" );

		/* Delete order meta (HPOS compatible) */
		if ( class_exists( '\Automattic\WooCommerce\Utilities\OrderUtil' ) ) {
			if ( \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled() ) {
				$orders_meta_table = $wpdb->prefix . 'wc_orders_meta';
				$wpdb->query( "DELETE FROM $orders_meta_table WHERE meta_key LIKE '_icrfw%'" );
			}
		}

		delete_option( 'icrfw_db_version' );
	}
}

new ICRFW_Install();
