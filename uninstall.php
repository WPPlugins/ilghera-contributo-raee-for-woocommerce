<?php
/**
 * Plugin uninstall
 *
 * Fired when the plugin is uninstalled.
 *
 * @author ilGhera
 * @package ilghera-contributo-raee-for-woocommerce
 *
 * @since 1.0.0
 */

/* If uninstall not called from WordPress, then exit */
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/* Check if we should remove data */
$remove_data = get_option( 'icrfw-remove-data-on-uninstall', false );

if ( $remove_data ) {
	global $wpdb;

	/* Drop custom tables */
	$table_name = $wpdb->prefix . 'icrfw_rates';
	$wpdb->query( "DROP TABLE IF EXISTS $table_name" );

	/* Delete all plugin options */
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

	/* Clear any cached data */
	wp_cache_flush();
}
