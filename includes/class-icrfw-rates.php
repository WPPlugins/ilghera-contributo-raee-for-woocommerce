<?php
/**
 * Rates class
 *
 * Handles read operations for RAEE rates.
 * CRUD operations are in premium/class-icrfw-rates-manager.php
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
