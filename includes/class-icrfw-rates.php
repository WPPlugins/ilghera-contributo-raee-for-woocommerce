<?php
/**
 * Rates class
 *
 * Handles read and CRUD operations for RAEE rates.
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
	 * Get rates by category, optionally filtered by subcategory
	 *
	 * @param string $category    Category code (R1-R5).
	 * @param string $subcategory Subcategory name.
	 *
	 * @return array
	 */
	public static function get_by_category( $category, $subcategory = '' ) {
		global $wpdb;

		$table_name = self::get_table_name();
		$today      = current_time( 'Y-m-d' );

		if ( '' !== $subcategory ) {
			$results = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT * FROM $table_name
					WHERE category = %s
					AND subcategory = %s
					AND (effective_date IS NULL OR effective_date <= %s)
					AND (expiry_date IS NULL OR expiry_date >= %s)
					ORDER BY effective_date DESC, id ASC",
					$category,
					$subcategory,
					$today,
					$today
				),
				ARRAY_A
			);
		} else {
			$results = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT * FROM $table_name
					WHERE category = %s
					AND (effective_date IS NULL OR effective_date <= %s)
					AND (expiry_date IS NULL OR expiry_date >= %s)
					ORDER BY effective_date DESC, id ASC",
					$category,
					$today,
					$today
				),
				ARRAY_A
			);
		}

		return $results ? $results : array();
	}

	/**
	 * Get rate for a specific category and product
	 *
	 * @param string $category    Category code (R1-R5).
	 * @param int    $product_id  Product ID.
	 * @param string $subcategory Subcategory name.
	 *
	 * @return float
	 */
	public static function get_rate_for_category( $category, $product_id = 0, $subcategory = '' ) {
		/* Check for product-specific override first */
		if ( $product_id ) {
			$override = get_post_meta( $product_id, '_icrfw_rate_override', true );
			if ( '' !== $override && is_numeric( $override ) ) {
				return floatval( $override );
			}
		}

		/* Fall back to the product subcategory when not explicitly provided */
		if ( '' === $subcategory && $product_id ) {
			$subcategory = get_post_meta( $product_id, '_icrfw_subcategory', true );
		}

		/* Subcategory-specific rates take precedence over plain category rates */
		if ( '' !== $subcategory ) {
			$rates = self::get_by_category( $category, $subcategory );

			if ( ! empty( $rates ) ) {
				return floatval( $rates[0]['rate'] );
			}
		}

		/* Category-wide rates */
		$rates = self::get_by_category( $category );

		if ( ! empty( $rates ) ) {
			return floatval( $rates[0]['rate'] );
		}

		return 0.0;
	}

	/**
	 * Get distinct subcategory names for a category
	 *
	 * @param string $category Category code (R1-R5).
	 *
	 * @return array
	 */
	public static function get_subcategories( $category ) {
		global $wpdb;

		$table_name = self::get_table_name();

		$results = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT DISTINCT subcategory FROM $table_name
				WHERE category = %s
				AND subcategory IS NOT NULL
				AND subcategory != ''
				ORDER BY subcategory ASC",
				$category
			)
		);

		return $results ? $results : array();
	}

	/**
	 * Get subcategories map for all categories
	 *
	 * @return array
	 */
	public static function get_subcategories_map() {
		$map = array();

		foreach ( array_keys( self::$categories ) as $category ) {
			$map[ $category ] = self::get_subcategories( $category );
		}

		return $map;
	}

	/**
	 * Register AJAX handlers for rate CRUD
	 *
	 * @return void
	 */
	public static function init_ajax() {
		add_action( 'wp_ajax_icrfw_save_rate', array( __CLASS__, 'save_rate_callback' ) );
		add_action( 'wp_ajax_icrfw_delete_rate', array( __CLASS__, 'delete_rate_callback' ) );
		add_action( 'wp_ajax_icrfw_get_rate', array( __CLASS__, 'get_rate_callback' ) );
	}

	/**
	 * AJAX callback to get the rate for a category and subcategory
	 *
	 * @return void
	 */
	public static function get_rate_callback() {
		/* Verify nonce */
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'icrfw-admin-nonce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Verifica di sicurezza fallita.', 'ilghera-contributo-raee-for-woocommerce' ) ) );
		}

		/* Verify capability */
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permessi insufficienti.', 'ilghera-contributo-raee-for-woocommerce' ) ) );
		}

		$category    = isset( $_POST['category'] ) ? sanitize_text_field( wp_unslash( $_POST['category'] ) ) : '';
		$subcategory = isset( $_POST['subcategory'] ) ? sanitize_text_field( wp_unslash( $_POST['subcategory'] ) ) : '';
		$product_id  = isset( $_POST['product_id'] ) ? intval( wp_unslash( $_POST['product_id'] ) ) : 0;

		$rate = '' !== $category ? self::get_rate_for_category( $category, $product_id, $subcategory ) : 0.0;

		wp_send_json_success(
			array(
				'rate'      => $rate,
				'formatted' => wp_strip_all_tags( wc_price( $rate ) ),
			)
		);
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
	 * AJAX callback to save rate
	 *
	 * @return void
	 */
	public static function save_rate_callback() {
		/* Verify nonce */
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'icrfw-admin-nonce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Verifica di sicurezza fallita.', 'ilghera-contributo-raee-for-woocommerce' ) ) );
		}

		/* Verify capability */
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permessi insufficienti.', 'ilghera-contributo-raee-for-woocommerce' ) ) );
		}

		$rate_id = isset( $_POST['rate_id'] ) ? intval( $_POST['rate_id'] ) : 0;

		$data = array(
			'category'       => isset( $_POST['category'] ) ? sanitize_text_field( wp_unslash( $_POST['category'] ) ) : '',
			'subcategory'    => isset( $_POST['subcategory'] ) ? sanitize_text_field( wp_unslash( $_POST['subcategory'] ) ) : '',
			'description'    => isset( $_POST['description'] ) ? sanitize_text_field( wp_unslash( $_POST['description'] ) ) : '',
			'rate'           => isset( $_POST['rate'] ) ? floatval( wp_unslash( $_POST['rate'] ) ) : 0,
			'unit'           => isset( $_POST['unit'] ) ? sanitize_text_field( wp_unslash( $_POST['unit'] ) ) : 'piece',
			'consortium'     => isset( $_POST['consortium'] ) ? sanitize_text_field( wp_unslash( $_POST['consortium'] ) ) : 'erion',
			'effective_date' => isset( $_POST['effective_date'] ) ? sanitize_text_field( wp_unslash( $_POST['effective_date'] ) ) : '',
			'expiry_date'    => isset( $_POST['expiry_date'] ) ? sanitize_text_field( wp_unslash( $_POST['expiry_date'] ) ) : '',
		);

		if ( empty( $data['category'] ) || empty( $data['rate'] ) ) {
			wp_send_json_error( array( 'message' => __( 'Categoria e tariffa sono obbligatori.', 'ilghera-contributo-raee-for-woocommerce' ) ) );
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
					'message' => 'added' === $action ? __( 'Tariffa aggiunta con successo.', 'ilghera-contributo-raee-for-woocommerce' ) : __( 'Tariffa aggiornata con successo.', 'ilghera-contributo-raee-for-woocommerce' ),
					'action'  => $action,
				)
			);
		} else {
			wp_send_json_error( array( 'message' => __( 'Errore durante il salvataggio.', 'ilghera-contributo-raee-for-woocommerce' ) ) );
		}
	}

	/**
	 * AJAX callback to delete rate
	 *
	 * @return void
	 */
	public static function delete_rate_callback() {
		/* Verify nonce */
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'icrfw-admin-nonce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Verifica di sicurezza fallita.', 'ilghera-contributo-raee-for-woocommerce' ) ) );
		}

		/* Verify capability */
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permessi insufficienti.', 'ilghera-contributo-raee-for-woocommerce' ) ) );
		}

		$rate_id = isset( $_POST['rate_id'] ) ? intval( wp_unslash( $_POST['rate_id'] ) ) : 0;

		if ( ! $rate_id ) {
			wp_send_json_error( array( 'message' => __( 'ID tariffa non valido.', 'ilghera-contributo-raee-for-woocommerce' ) ) );
		}

		$result = self::delete( $rate_id );

		if ( $result ) {
			wp_send_json_success( array( 'message' => __( 'Tariffa eliminata con successo.', 'ilghera-contributo-raee-for-woocommerce' ) ) );
		} else {
			wp_send_json_error( array( 'message' => __( 'Errore durante l\'eliminazione.', 'ilghera-contributo-raee-for-woocommerce' ) ) );
		}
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
}
