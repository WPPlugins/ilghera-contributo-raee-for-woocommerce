<?php
/**
 * Rates management class
 *
 * Handles CRUD operations for RAEE rates.
 *
 * @author ilGhera
 * @package ilghera-contributo-raee-for-woocommerce/includes
 *
 * @since 1.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * ICRFW_Rates class
 *
 * @since 1.0.0
 */
class ICRFW_Rates {

	/**
	 * RAEE categories
	 *
	 * @var array
	 */
	public static $categories = array(
		'R1' => 'Freddo e clima',
		'R2' => 'Grandi bianchi',
		'R3' => 'TV e monitor',
		'R4' => 'PED e elettronica',
		'R5' => 'Sorgenti luminose',
	);

	/**
	 * Category descriptions
	 *
	 * @var array
	 */
	public static $category_descriptions = array(
		'R1' => 'Frigoriferi, congelatori, condizionatori',
		'R2' => 'Lavatrici, lavastoviglie, forni',
		'R3' => 'Televisori, monitor, display',
		'R4' => 'Piccoli elettrodomestici, PC, telefoni',
		'R5' => 'Lampade, tubi fluorescenti',
	);

	/**
	 * The constructor
	 *
	 * @return void
	 */
	public function __construct() {
		add_action( 'wp_ajax_icrfw_save_rate', array( $this, 'save_rate_callback' ) );
		add_action( 'wp_ajax_icrfw_delete_rate', array( $this, 'delete_rate_callback' ) );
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
	 * Get all rates
	 *
	 * @param array $args Query arguments.
	 *
	 * @return array
	 */
	public static function get_all( $args = array() ) {
		global $wpdb;

		$defaults = array(
			'orderby' => 'category',
			'order'   => 'ASC',
			'limit'   => -1,
			'offset'  => 0,
		);

		$args       = wp_parse_args( $args, $defaults );
		$table_name = self::get_table_name();

		$orderby = sanitize_sql_orderby( $args['orderby'] . ' ' . $args['order'] );
		if ( ! $orderby ) {
			$orderby = 'category ASC';
		}

		$limit_clause = '';
		if ( $args['limit'] > 0 ) {
			$limit_clause = $wpdb->prepare( ' LIMIT %d OFFSET %d', $args['limit'], $args['offset'] );
		}

		$results = $wpdb->get_results(
			"SELECT * FROM $table_name ORDER BY $orderby" . $limit_clause,
			ARRAY_A
		);

		return $results ? $results : array();
	}

	/**
	 * Get rate by ID
	 *
	 * @param int $id Rate ID.
	 *
	 * @return array|null
	 */
	public static function get( $id ) {
		global $wpdb;

		$table_name = self::get_table_name();

		$result = $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM $table_name WHERE id = %d", $id ),
			ARRAY_A
		);

		return $result;
	}

	/**
	 * Get rates by category
	 *
	 * @param string $category Category code (R1-R5).
	 *
	 * @return array
	 */
	public static function get_by_category( $category ) {
		global $wpdb;

		$table_name = self::get_table_name();
		$today      = current_time( 'Y-m-d' );

		$results = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM $table_name
				WHERE category = %s
				AND (effective_date IS NULL OR effective_date <= %s)
				AND (expiry_date IS NULL OR expiry_date >= %s)
				ORDER BY effective_date DESC",
				$category,
				$today,
				$today
			),
			ARRAY_A
		);

		return $results ? $results : array();
	}

	/**
	 * Get rate for a specific category and product
	 *
	 * @param string $category   Category code (R1-R5).
	 * @param int    $product_id Product ID.
	 *
	 * @return float
	 */
	public static function get_rate_for_category( $category, $product_id = 0 ) {
		/* Check for product-specific override first */
		if ( $product_id ) {
			$override = get_post_meta( $product_id, '_icrfw_rate_override', true );
			if ( '' !== $override && is_numeric( $override ) ) {
				return floatval( $override );
			}
		}

		/* Get rate from database */
		$rates = self::get_by_category( $category );

		if ( ! empty( $rates ) ) {
			return floatval( $rates[0]['rate'] );
		}

		return 0.0;
	}

	/**
	 * Add a new rate
	 *
	 * @param array $data Rate data.
	 *
	 * @return int|false
	 */
	public static function add( $data ) {
		global $wpdb;

		$table_name = self::get_table_name();

		$result = $wpdb->insert(
			$table_name,
			array(
				'category'       => sanitize_text_field( $data['category'] ),
				'subcategory'    => isset( $data['subcategory'] ) ? sanitize_text_field( $data['subcategory'] ) : '',
				'description'    => isset( $data['description'] ) ? sanitize_text_field( $data['description'] ) : '',
				'rate'           => floatval( $data['rate'] ),
				'unit'           => isset( $data['unit'] ) ? sanitize_text_field( $data['unit'] ) : 'piece',
				'consortium'     => isset( $data['consortium'] ) ? sanitize_text_field( $data['consortium'] ) : 'erion',
				'effective_date' => isset( $data['effective_date'] ) ? sanitize_text_field( $data['effective_date'] ) : current_time( 'Y-m-d' ),
				'expiry_date'    => isset( $data['expiry_date'] ) && ! empty( $data['expiry_date'] ) ? sanitize_text_field( $data['expiry_date'] ) : null,
			),
			array( '%s', '%s', '%s', '%f', '%s', '%s', '%s', '%s' )
		);

		return $result ? $wpdb->insert_id : false;
	}

	/**
	 * Update a rate
	 *
	 * @param int   $id   Rate ID.
	 * @param array $data Rate data.
	 *
	 * @return bool
	 */
	public static function update( $id, $data ) {
		global $wpdb;

		$table_name = self::get_table_name();

		$update_data = array();
		$format      = array();

		if ( isset( $data['category'] ) ) {
			$update_data['category'] = sanitize_text_field( $data['category'] );
			$format[]                = '%s';
		}

		if ( isset( $data['subcategory'] ) ) {
			$update_data['subcategory'] = sanitize_text_field( $data['subcategory'] );
			$format[]                   = '%s';
		}

		if ( isset( $data['description'] ) ) {
			$update_data['description'] = sanitize_text_field( $data['description'] );
			$format[]                   = '%s';
		}

		if ( isset( $data['rate'] ) ) {
			$update_data['rate'] = floatval( $data['rate'] );
			$format[]            = '%f';
		}

		if ( isset( $data['unit'] ) ) {
			$update_data['unit'] = sanitize_text_field( $data['unit'] );
			$format[]            = '%s';
		}

		if ( isset( $data['consortium'] ) ) {
			$update_data['consortium'] = sanitize_text_field( $data['consortium'] );
			$format[]                  = '%s';
		}

		if ( isset( $data['effective_date'] ) ) {
			$update_data['effective_date'] = sanitize_text_field( $data['effective_date'] );
			$format[]                      = '%s';
		}

		if ( isset( $data['expiry_date'] ) ) {
			$update_data['expiry_date'] = ! empty( $data['expiry_date'] ) ? sanitize_text_field( $data['expiry_date'] ) : null;
			$format[]                   = '%s';
		}

		if ( empty( $update_data ) ) {
			return false;
		}

		$result = $wpdb->update(
			$table_name,
			$update_data,
			array( 'id' => $id ),
			$format,
			array( '%d' )
		);

		return false !== $result;
	}

	/**
	 * Delete a rate
	 *
	 * @param int $id Rate ID.
	 *
	 * @return bool
	 */
	public static function delete( $id ) {
		global $wpdb;

		$table_name = self::get_table_name();

		$result = $wpdb->delete(
			$table_name,
			array( 'id' => $id ),
			array( '%d' )
		);

		return false !== $result;
	}

	/**
	 * Get categories
	 *
	 * @return array
	 */
	public static function get_categories() {
		return self::$categories;
	}

	/**
	 * Get category name
	 *
	 * @param string $category Category code.
	 *
	 * @return string
	 */
	public static function get_category_name( $category ) {
		return isset( self::$categories[ $category ] ) ? self::$categories[ $category ] : $category;
	}

	/**
	 * Get category description
	 *
	 * @param string $category Category code.
	 *
	 * @return string
	 */
	public static function get_category_description( $category ) {
		return isset( self::$category_descriptions[ $category ] ) ? self::$category_descriptions[ $category ] : '';
	}

	/**
	 * Count rates
	 *
	 * @return int
	 */
	public static function count() {
		global $wpdb;

		$table_name = self::get_table_name();

		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table_name" );
	}

	/**
	 * AJAX callback to save rate
	 *
	 * @return void
	 */
	public function save_rate_callback() {
		check_ajax_referer( 'icrfw-admin-nonce', 'nonce' );

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permessi insufficienti.', 'icrfw' ) ) );
		}

		$rate_id = isset( $_POST['rate_id'] ) ? intval( $_POST['rate_id'] ) : 0;

		$data = array(
			'category'       => isset( $_POST['category'] ) ? sanitize_text_field( wp_unslash( $_POST['category'] ) ) : '',
			'subcategory'    => isset( $_POST['subcategory'] ) ? sanitize_text_field( wp_unslash( $_POST['subcategory'] ) ) : '',
			'description'    => isset( $_POST['description'] ) ? sanitize_text_field( wp_unslash( $_POST['description'] ) ) : '',
			'rate'           => isset( $_POST['rate'] ) ? floatval( $_POST['rate'] ) : 0,
			'unit'           => isset( $_POST['unit'] ) ? sanitize_text_field( wp_unslash( $_POST['unit'] ) ) : 'piece',
			'consortium'     => isset( $_POST['consortium'] ) ? sanitize_text_field( wp_unslash( $_POST['consortium'] ) ) : 'erion',
			'effective_date' => isset( $_POST['effective_date'] ) ? sanitize_text_field( wp_unslash( $_POST['effective_date'] ) ) : '',
			'expiry_date'    => isset( $_POST['expiry_date'] ) ? sanitize_text_field( wp_unslash( $_POST['expiry_date'] ) ) : '',
		);

		if ( empty( $data['category'] ) || empty( $data['rate'] ) ) {
			wp_send_json_error( array( 'message' => __( 'Categoria e tariffa sono obbligatori.', 'icrfw' ) ) );
		}

		if ( $rate_id > 0 ) {
			$result = self::update( $rate_id, $data );
			$action = 'updated';
		} else {
			$result = self::add( $data );
			$action = 'added';
		}

		if ( $result ) {
			wp_send_json_success(
				array(
					'message' => 'added' === $action ? __( 'Tariffa aggiunta con successo.', 'icrfw' ) : __( 'Tariffa aggiornata con successo.', 'icrfw' ),
					'action'  => $action,
				)
			);
		} else {
			wp_send_json_error( array( 'message' => __( 'Errore durante il salvataggio.', 'icrfw' ) ) );
		}
	}

	/**
	 * AJAX callback to delete rate
	 *
	 * @return void
	 */
	public function delete_rate_callback() {
		check_ajax_referer( 'icrfw-admin-nonce', 'nonce' );

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permessi insufficienti.', 'icrfw' ) ) );
		}

		$rate_id = isset( $_POST['rate_id'] ) ? intval( $_POST['rate_id'] ) : 0;

		if ( ! $rate_id ) {
			wp_send_json_error( array( 'message' => __( 'ID tariffa non valido.', 'icrfw' ) ) );
		}

		$result = self::delete( $rate_id );

		if ( $result ) {
			wp_send_json_success( array( 'message' => __( 'Tariffa eliminata con successo.', 'icrfw' ) ) );
		} else {
			wp_send_json_error( array( 'message' => __( 'Errore durante l\'eliminazione.', 'icrfw' ) ) );
		}
	}
}

new ICRFW_Rates();
