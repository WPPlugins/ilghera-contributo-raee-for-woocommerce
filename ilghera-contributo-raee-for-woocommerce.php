<?php
/**
 * Plugin name: ilGhera Contributo RAEE for WooCommerce
 * Plugin URI: https://wordpress.org/plugins/ilghera-contributo-raee-for-woocommerce/
 * Description: Gestione dell'eco-contributo RAEE (Rifiuti di Apparecchiature Elettriche ed Elettroniche) per WooCommerce, conforme alla normativa italiana.
 * Author: ilGhera
 *
 * @package ilghera-contributo-raee-for-woocommerce
 * Version: 1.0.11
 * Stable tag: 1.0.11
 * Author URI: https://ilghera.com
 * Requires at least: 6.0
 * Tested up to: 7.2
 * Requires Plugins: woocommerce
 * WC requires at least: 8.0
 * WC tested up to: 11.3.1
 * Requires PHP: 8.0
 * Text Domain: ilghera-contributo-raee-for-woocommerce
 * Domain Path: /languages
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

defined( 'ABSPATH' ) || exit;

/**
 * Plugin activation
 *
 * @return void
 */
function icrfw_activation() {

	/* WooCommerce is required */
	if ( ! class_exists( 'WooCommerce' ) ) {
		add_action( 'admin_notices', 'icrfw_woocommerce_required_notice' );
		return;
	}

	/* Define constants */
	define( 'ICRFW_VERSION', '1.0.11' );
	define( 'ICRFW_DIR', plugin_dir_path( __FILE__ ) );
	define( 'ICRFW_URI', plugin_dir_url( __FILE__ ) );
	define( 'ICRFW_INCLUDES', ICRFW_DIR . 'includes/' );
	define( 'ICRFW_INCLUDES_URI', ICRFW_URI . 'includes/' );
	define( 'ICRFW_FILE', __FILE__ );
	define( 'ICRFW_BASENAME', plugin_basename( __FILE__ ) );

	/* Core includes */
	require_once ICRFW_INCLUDES . 'class-icrfw-install.php';
	require_once ICRFW_INCLUDES . 'class-icrfw-rates.php';
	require_once ICRFW_INCLUDES . 'class-icrfw-product.php';
	require_once ICRFW_INCLUDES . 'class-icrfw-cart.php';
	require_once ICRFW_INCLUDES . 'class-icrfw-admin.php';
	require_once ICRFW_INCLUDES . 'class-icrfw-takeback.php';
	require_once ICRFW_INCLUDES . 'class-icrfw.php';

	/* Register rate CRUD AJAX handlers */
	ICRFW_Rates::init_ajax();

	/**
	 * Enqueue front-end scripts and styles
	 *
	 * @return void
	 */
	function icrfw_load_scripts() {
		if ( is_cart() || is_checkout() ) {
			wp_enqueue_style( 'icrfw-style', ICRFW_URI . 'css/icrfw-style.css', array(), ICRFW_VERSION );
		}
	}

	/**
	 * Enqueue back-end scripts and styles
	 *
	 * @return void
	 */
	function icrfw_load_admin_scripts() {
		$screen = get_current_screen();

		if ( isset( $screen->base ) ) {
			$allowed_screens = array(
				'woocommerce_page_icrfw-settings',
				'product',
				'edit-product',
			);

			if ( in_array( $screen->base, $allowed_screens, true ) || ( isset( $screen->id ) && 'product' === $screen->id ) ) {
				/* Vendor scripts */
				wp_enqueue_script( 'tzcheckbox', ICRFW_URI . 'js/tzCheckbox/jquery.tzCheckbox/jquery.tzCheckbox.js', array( 'jquery' ), ICRFW_VERSION . '.1', false );

				/* Vendor styles */
				wp_enqueue_style( 'tzcheckbox-style', ICRFW_URI . 'js/tzCheckbox/jquery.tzCheckbox/jquery.tzCheckbox.css', array(), ICRFW_VERSION );

				/* Plugin scripts and styles */
				wp_enqueue_style( 'icrfw-admin-style', ICRFW_URI . 'css/icrfw-admin-style.css', array(), ICRFW_VERSION );
				wp_enqueue_script( 'icrfw-admin-script', ICRFW_URI . 'js/icrfw-admin.js', array( 'jquery', 'tzcheckbox' ), ICRFW_VERSION, true );

				wp_localize_script(
					'icrfw-admin-script',
					'icrfwData',
					array(
						'ajaxURL'       => admin_url( 'admin-ajax.php' ),
						'nonce'         => wp_create_nonce( 'icrfw-admin-nonce' ),
						'subcategories' => ICRFW_Rates::get_subcategories_map(),
					)
				);
			}
		}
	}

	/* Enqueue scripts */
	add_action( 'wp_enqueue_scripts', 'icrfw_load_scripts' );
	add_action( 'admin_enqueue_scripts', 'icrfw_load_admin_scripts' );
}
add_action( 'plugins_loaded', 'icrfw_activation', 1 );

/**
 * WooCommerce required notice
 *
 * @return void
 */
function icrfw_woocommerce_required_notice() {
	?>
	<div class="notice notice-error">
		<p>
			<?php
			printf(
				/* translators: 1: Plugin name 2: WooCommerce */
				esc_html__( '%1$s richiede %2$s per funzionare.', 'ilghera-contributo-raee-for-woocommerce' ),
				'<strong>ilGhera Contributo RAEE for WooCommerce</strong>',
				'<strong>WooCommerce</strong>'
			);
			?>
		</p>
	</div>
	<?php
}

/**
 * HPOS compatibility
 */
add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		}
	}
);

/**
 * Plugin activation hook
 */
register_activation_hook( __FILE__, 'icrfw_plugin_activation' );

/**
 * Run on plugin activation
 *
 * @return void
 */
function icrfw_plugin_activation() {
	/* Schedule a transient to run installation on next load */
	set_transient( 'icrfw_activation_redirect', true, 30 );
}

