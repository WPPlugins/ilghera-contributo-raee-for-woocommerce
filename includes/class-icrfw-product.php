<?php
/**
 * Product metabox class
 *
 * Handles RAEE tab in product data panel and bulk actions.
 *
 * @author ilGhera
 * @package ilghera-contributo-raee-for-woocommerce/includes
 *
 * @since 1.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * ICRFW_Product class
 *
 * @since 1.0.0
 */
class ICRFW_Product {

	/**
	 * The constructor
	 *
	 * @return void
	 */
	public function __construct() {
		/* Product data tabs */
		add_filter( 'woocommerce_product_data_tabs', array( $this, 'add_raee_tab' ) );
		add_action( 'woocommerce_product_data_panels', array( $this, 'raee_tab_content' ) );
		add_action( 'woocommerce_process_product_meta', array( $this, 'save_raee_data' ) );

		/* Product list columns */
		add_filter( 'manage_edit-product_columns', array( $this, 'add_raee_column' ), 20 );
		add_action( 'manage_product_posts_custom_column', array( $this, 'render_raee_column' ), 10, 2 );

		/* Bulk actions */
		add_filter( 'bulk_actions-edit-product', array( $this, 'register_bulk_actions' ) );
		add_filter( 'handle_bulk_actions-edit-product', array( $this, 'handle_bulk_action' ), 10, 3 );
		add_action( 'admin_notices', array( $this, 'bulk_action_notice' ) );

		/* Quick edit */
		add_action( 'quick_edit_custom_box', array( $this, 'quick_edit_field' ), 10, 2 );
		add_action( 'save_post_product', array( $this, 'save_quick_edit_data' ) );
	}

	/**
	 * Add RAEE tab to product data
	 *
	 * @param array $tabs Product data tabs.
	 *
	 * @return array
	 */
	public function add_raee_tab( $tabs ) {
		$tabs['raee'] = array(
			'label'    => __( 'RAEE', 'ilghera-contributo-raee-for-woocommerce' ),
			'target'   => 'raee_product_data',
			'class'    => array( 'show_if_simple', 'show_if_variable', 'show_if_external' ),
			'priority' => 80,
		);

		return $tabs;
	}

	/**
	 * RAEE tab content
	 *
	 * @return void
	 */
	public function raee_tab_content() {
		global $post;

		$product_id  = $post->ID;
		$category    = get_post_meta( $product_id, '_icrfw_category', true );
		$subcategory = get_post_meta( $product_id, '_icrfw_subcategory', true );
		$override    = get_post_meta( $product_id, '_icrfw_rate_override', true );
		$categories  = ICRFW_Rates::get_categories();
		$subcats     = $category ? ICRFW_Rates::get_subcategories( $category ) : array();

		wp_nonce_field( 'icrfw_save_product_meta', 'icrfw_product_nonce' );
		?>
		<div id="raee_product_data" class="panel woocommerce_options_panel">
			<div class="options_group">
				<p class="form-field">
					<label for="_icrfw_category"><?php esc_html_e( 'Categoria RAEE', 'ilghera-contributo-raee-for-woocommerce' ); ?></label>
					<select id="_icrfw_category" name="_icrfw_category" class="select short">
						<option value=""><?php esc_html_e( '— Nessuna —', 'ilghera-contributo-raee-for-woocommerce' ); ?></option>
						<?php foreach ( $categories as $code => $name ) : ?>
							<option value="<?php echo esc_attr( $code ); ?>" <?php selected( $category, $code ); ?>>
								<?php echo esc_html( $code . ' - ' . $name ); ?>
							</option>
						<?php endforeach; ?>
					</select>
					<?php
					echo wc_help_tip( __( 'Seleziona la categoria RAEE per questo prodotto. Verrà applicato l\'eco-contributo corrispondente.', 'ilghera-contributo-raee-for-woocommerce' ) );
					?>
				</p>

				<p class="form-field">
					<label for="_icrfw_subcategory"><?php esc_html_e( 'Sottocategoria RAEE', 'ilghera-contributo-raee-for-woocommerce' ); ?></label>
					<select id="_icrfw_subcategory" name="_icrfw_subcategory" class="select short">
						<option value=""><?php esc_html_e( '— Tariffa di categoria —', 'ilghera-contributo-raee-for-woocommerce' ); ?></option>
						<?php foreach ( $subcats as $subcat ) : ?>
							<option value="<?php echo esc_attr( $subcat ); ?>" <?php selected( $subcategory, $subcat ); ?>>
								<?php echo esc_html( $subcat ); ?>
							</option>
						<?php endforeach; ?>
					</select>
					<?php
					echo wc_help_tip( __( 'Seleziona la sottocategoria per applicare una tariffa deterministica. Lascia "Tariffa di categoria" per usare la tariffa generica.', 'ilghera-contributo-raee-for-woocommerce' ) );
					?>
				</p>

				<?php
				$default_rate = $category ? ICRFW_Rates::get_rate_for_category( $category, 0, $subcategory ) : 0;
				?>
				<p class="form-field icrfw-current-rate">
					<label><?php esc_html_e( 'Tariffa corrente', 'ilghera-contributo-raee-for-woocommerce' ); ?></label>
					<span class="icrfw-rate-display" data-product-id="<?php echo esc_attr( $product_id ); ?>">
						<span class="icrfw-rate-value"><?php echo wp_kses_post( wc_price( $default_rate ) ); ?></span>
						<?php echo ' ' . esc_html__( 'per unità', 'ilghera-contributo-raee-for-woocommerce' ); ?>
					</span>
				</p>

				<p class="form-field">
					<label for="_icrfw_rate_override"><?php esc_html_e( 'Tariffa personalizzata', 'ilghera-contributo-raee-for-woocommerce' ); ?></label>
					<input type="text" id="_icrfw_rate_override" name="_icrfw_rate_override" value="<?php echo esc_attr( $override ); ?>" class="short wc_input_price" placeholder="<?php esc_attr_e( 'Usa tariffa predefinita', 'ilghera-contributo-raee-for-woocommerce' ); ?>">
					<?php
					echo wc_help_tip( __( 'Inserisci una tariffa personalizzata per questo prodotto. Lascia vuoto per usare la tariffa predefinita della categoria.', 'ilghera-contributo-raee-for-woocommerce' ) );
					?>
				</p>

			</div>

			<div class="options_group">
				<p class="form-field">
					<span class="description">
						<strong><?php esc_html_e( 'Categorie RAEE:', 'ilghera-contributo-raee-for-woocommerce' ); ?></strong><br>
						<?php foreach ( $categories as $code => $name ) : ?>
							<strong><?php echo esc_html( $code ); ?>:</strong> <?php echo esc_html( $name ); ?> - <?php echo esc_html( ICRFW_Rates::get_category_description( $code ) ); ?><br>
						<?php endforeach; ?>
					</span>
				</p>
			</div>
		</div>
		<?php
	}

	/**
	 * Save RAEE product data
	 *
	 * @param int $post_id Product ID.
	 *
	 * @return void
	 */
	public function save_raee_data( $post_id ) {
		if ( ! isset( $_POST['icrfw_product_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['icrfw_product_nonce'] ) ), 'icrfw_save_product_meta' ) ) {
			return;
		}

		/* Verify user capability */
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		/* Category */
		$category = isset( $_POST['_icrfw_category'] ) ? sanitize_text_field( wp_unslash( $_POST['_icrfw_category'] ) ) : '';
		update_post_meta( $post_id, '_icrfw_category', $category );

		/* Subcategory - must belong to the saved category */
		$subcategory = isset( $_POST['_icrfw_subcategory'] ) ? sanitize_text_field( wp_unslash( $_POST['_icrfw_subcategory'] ) ) : '';
		if ( '' !== $subcategory && ! in_array( $subcategory, ICRFW_Rates::get_subcategories( $category ), true ) ) {
			$subcategory = '';
		}

		if ( '' !== $subcategory ) {
			update_post_meta( $post_id, '_icrfw_subcategory', $subcategory );
		} else {
			delete_post_meta( $post_id, '_icrfw_subcategory' );
		}

		/* Rate override */
		$override = isset( $_POST['_icrfw_rate_override'] ) ? sanitize_text_field( wp_unslash( $_POST['_icrfw_rate_override'] ) ) : '';
		if ( '' !== $override && is_numeric( $override ) ) {
			update_post_meta( $post_id, '_icrfw_rate_override', floatval( $override ) );
		} else {
			delete_post_meta( $post_id, '_icrfw_rate_override' );
		}
	}


	/**
	 * Add RAEE column to products list
	 *
	 * @param array $columns Columns.
	 *
	 * @return array
	 */
	public function add_raee_column( $columns ) {
		$new_columns = array();

		foreach ( $columns as $key => $value ) {
			$new_columns[ $key ] = $value;
			if ( 'price' === $key ) {
				$new_columns['raee'] = __( 'RAEE', 'ilghera-contributo-raee-for-woocommerce' );
			}
		}

		return $new_columns;
	}

	/**
	 * Render RAEE column content
	 *
	 * @param string $column  Column name.
	 * @param int    $post_id Post ID.
	 *
	 * @return void
	 */
	public function render_raee_column( $column, $post_id ) {
		if ( 'raee' !== $column ) {
			return;
		}

		$category    = get_post_meta( $post_id, '_icrfw_category', true );
		$subcategory = get_post_meta( $post_id, '_icrfw_subcategory', true );

		if ( $category ) {
			$rate = ICRFW_Rates::get_rate_for_category( $category, $post_id );

			$label = $subcategory ? $category . ' · ' . $subcategory : $category;

			echo '<span class="icrfw-category-badge" data-category="' . esc_attr( $category ) . '" data-subcategory="' . esc_attr( $subcategory ) . '">' . esc_html( $label ) . '</span>';
			echo '<br><small>' . wp_kses_post( wc_price( $rate ) ) . '</small>';
		} else {
			echo '<span class="icrfw-no-category">—</span>';
		}
	}

	/**
	 * Register bulk actions
	 *
	 * @param array $bulk_actions Bulk actions.
	 *
	 * @return array
	 */
	public function register_bulk_actions( $bulk_actions ) {
		$categories = ICRFW_Rates::get_categories();

		foreach ( $categories as $code => $name ) {
			$bulk_actions[ 'icrfw_set_' . strtolower( $code ) ] = sprintf(
				/* translators: %s: category code and name */
				__( 'RAEE: Assegna %s', 'ilghera-contributo-raee-for-woocommerce' ),
				$code . ' - ' . $name
			);
		}

		$bulk_actions['icrfw_remove_category'] = __( 'RAEE: Rimuovi categoria', 'ilghera-contributo-raee-for-woocommerce' );

		return $bulk_actions;
	}

	/**
	 * Handle bulk action
	 *
	 * @param string $redirect_url Redirect URL.
	 * @param string $action       Action name.
	 * @param array  $post_ids     Post IDs.
	 *
	 * @return string
	 */
	public function handle_bulk_action( $redirect_url, $action, $post_ids ) {
		/* Remove category */
		if ( 'icrfw_remove_category' === $action ) {
			$count = 0;
			foreach ( $post_ids as $post_id ) {
				delete_post_meta( $post_id, '_icrfw_category' );
				delete_post_meta( $post_id, '_icrfw_subcategory' );
				delete_post_meta( $post_id, '_icrfw_rate_override' );
				++$count;
			}
			$redirect_url = add_query_arg( 'icrfw_bulk_removed', $count, $redirect_url );
			return $redirect_url;
		}

		/* Set category */
		if ( strpos( $action, 'icrfw_set_r' ) === 0 ) {
			$category = strtoupper( str_replace( 'icrfw_set_', '', $action ) );
			$count    = 0;

			foreach ( $post_ids as $post_id ) {
				update_post_meta( $post_id, '_icrfw_category', $category );
				delete_post_meta( $post_id, '_icrfw_subcategory' );
				++$count;
			}

			$redirect_url = add_query_arg(
				array(
					'icrfw_bulk_updated'  => $count,
					'icrfw_bulk_category' => $category,
				),
				$redirect_url
			);
		}

		return $redirect_url;
	}

	/**
	 * Bulk action notice
	 *
	 * @return void
	 */
	public function bulk_action_notice() {
		if ( isset( $_GET['icrfw_bulk_updated'] ) && isset( $_GET['icrfw_bulk_category'] ) ) {
			$count    = intval( $_GET['icrfw_bulk_updated'] );
			$category = sanitize_text_field( wp_unslash( $_GET['icrfw_bulk_category'] ) );

			printf(
				'<div class="notice notice-success is-dismissible"><p>%s</p></div>',
				sprintf(
					/* translators: 1: number of products 2: category */
					esc_html( _n( '%1$d prodotto assegnato alla categoria RAEE %2$s.', '%1$d prodotti assegnati alla categoria RAEE %2$s.', $count, 'ilghera-contributo-raee-for-woocommerce' ) ),
					esc_html( $count ),
					esc_html( $category )
				)
			);
		}

		if ( isset( $_GET['icrfw_bulk_removed'] ) ) {
			$count = intval( $_GET['icrfw_bulk_removed'] );

			printf(
				'<div class="notice notice-success is-dismissible"><p>%s</p></div>',
				sprintf(
					/* translators: %d: number of products */
					esc_html( _n( 'Categoria RAEE rimossa da %d prodotto.', 'Categoria RAEE rimossa da %d prodotti.', $count, 'ilghera-contributo-raee-for-woocommerce' ) ),
					esc_html( $count )
				)
			);
		}
	}

	/**
	 * Quick edit field
	 *
	 * @param string $column_name Column name.
	 * @param string $post_type   Post type.
	 *
	 * @return void
	 */
	public function quick_edit_field( $column_name, $post_type ) {
		if ( 'raee' !== $column_name || 'product' !== $post_type ) {
			return;
		}

		$categories    = ICRFW_Rates::get_categories();
		$subcategories = ICRFW_Rates::get_subcategories_map();
		?>
		<fieldset class="inline-edit-col-right">
			<div class="inline-edit-col">
				<label class="inline-edit-group">
					<span class="title"><?php esc_html_e( 'RAEE', 'ilghera-contributo-raee-for-woocommerce' ); ?></span>
					<select name="_icrfw_category">
						<option value=""><?php esc_html_e( '— Nessuna modifica —', 'ilghera-contributo-raee-for-woocommerce' ); ?></option>
						<option value="remove"><?php esc_html_e( '— Rimuovi —', 'ilghera-contributo-raee-for-woocommerce' ); ?></option>
						<?php foreach ( $categories as $code => $name ) : ?>
							<option value="<?php echo esc_attr( $code ); ?>">
								<?php echo esc_html( $code . ' - ' . $name ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</label>
				<label class="inline-edit-group">
					<span class="title"><?php esc_html_e( 'Sottocategoria', 'ilghera-contributo-raee-for-woocommerce' ); ?></span>
					<select name="_icrfw_subcategory" data-subcategories="<?php echo esc_attr( wp_json_encode( $subcategories ) ); ?>">
						<option value=""><?php esc_html_e( '— Tariffa di categoria —', 'ilghera-contributo-raee-for-woocommerce' ); ?></option>
					</select>
				</label>
			</div>
		</fieldset>
		<?php
	}

	/**
	 * Save quick edit data
	 *
	 * @param int $post_id Post ID.
	 *
	 * @return void
	 */
	public function save_quick_edit_data( $post_id ) {
		/* Skip autosave */
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		/* Check post type */
		if ( 'product' !== get_post_type( $post_id ) ) {
			return;
		}

		/* Verify nonce - WooCommerce inline edit uses woocommerce_quick_edit_nonce */
		if ( ! isset( $_POST['woocommerce_quick_edit_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['woocommerce_quick_edit_nonce'] ) ), 'woocommerce_quick_edit_nonce' ) ) {
			return;
		}

		/* Verify user capability */
		if ( ! current_user_can( 'edit_product', $post_id ) ) {
			return;
		}

		/* Check if our field is set */
		if ( ! isset( $_POST['_icrfw_category'] ) ) {
			return;
		}

		$category = sanitize_text_field( wp_unslash( $_POST['_icrfw_category'] ) );

		if ( '' === $category ) {
			return; /* No change */
		}

		if ( 'remove' === $category ) {
			delete_post_meta( $post_id, '_icrfw_category' );
			delete_post_meta( $post_id, '_icrfw_subcategory' );
			delete_post_meta( $post_id, '_icrfw_rate_override' );
		} else {
			update_post_meta( $post_id, '_icrfw_category', $category );

			/* Subcategory - only saved when present in the newly assigned category */
			$subcategory = isset( $_POST['_icrfw_subcategory'] ) ? sanitize_text_field( wp_unslash( $_POST['_icrfw_subcategory'] ) ) : '';
			if ( '' !== $subcategory && in_array( $subcategory, ICRFW_Rates::get_subcategories( $category ), true ) ) {
				update_post_meta( $post_id, '_icrfw_subcategory', $subcategory );
			} else {
				delete_post_meta( $post_id, '_icrfw_subcategory' );
			}
		}
	}

	/**
	 * Check if product has RAEE category
	 *
	 * @param int $product_id Product ID.
	 *
	 * @return bool
	 */
	public static function has_raee_category( $product_id ) {
		$category = get_post_meta( $product_id, '_icrfw_category', true );
		return ! empty( $category );
	}

	/**
	 * Get product RAEE data
	 *
	 * @param int $product_id Product ID.
	 *
	 * @return array
	 */
	public static function get_raee_data( $product_id ) {
		$category    = get_post_meta( $product_id, '_icrfw_category', true );
		$subcategory = get_post_meta( $product_id, '_icrfw_subcategory', true );
		$override    = get_post_meta( $product_id, '_icrfw_rate_override', true );

		$rate = 0;
		if ( $category ) {
			$rate = ICRFW_Rates::get_rate_for_category( $category, $product_id, $subcategory );
		}

		return array(
			'category'      => $category,
			'subcategory'   => $subcategory,
			'category_name' => $category ? ICRFW_Rates::get_category_name( $category ) : '',
			'rate_override' => $override,
			'rate'          => $rate,
		);
	}
}

new ICRFW_Product();
