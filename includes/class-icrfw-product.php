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

		/* Variable products */
		add_action( 'woocommerce_variation_options', array( $this, 'variation_options' ), 10, 3 );
		add_action( 'woocommerce_save_product_variation', array( $this, 'save_variation_data' ), 10, 2 );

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
			'label'    => __( 'RAEE', 'icrfw' ),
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

		$product_id = $post->ID;
		$category   = get_post_meta( $product_id, '_icrfw_category', true );
		$override   = get_post_meta( $product_id, '_icrfw_rate_override', true );
		$exempt     = get_post_meta( $product_id, '_icrfw_exempt', true );
		$categories = ICRFW_Rates::get_categories();

		wp_nonce_field( 'icrfw_save_product_meta', 'icrfw_product_nonce' );
		?>
		<div id="raee_product_data" class="panel woocommerce_options_panel">
			<div class="options_group">
				<p class="form-field">
					<label for="_icrfw_category"><?php esc_html_e( 'Categoria RAEE', 'icrfw' ); ?></label>
					<select id="_icrfw_category" name="_icrfw_category" class="select short">
						<option value=""><?php esc_html_e( '— Nessuna —', 'icrfw' ); ?></option>
						<?php foreach ( $categories as $code => $name ) : ?>
							<option value="<?php echo esc_attr( $code ); ?>" <?php selected( $category, $code ); ?>>
								<?php echo esc_html( $code . ' - ' . $name ); ?>
							</option>
						<?php endforeach; ?>
					</select>
					<?php
					echo wc_help_tip( __( 'Seleziona la categoria RAEE per questo prodotto. Verrà applicato l\'eco-contributo corrispondente.', 'icrfw' ) );
					?>
				</p>

				<?php if ( $category ) : ?>
					<?php
					$default_rate = ICRFW_Rates::get_rate_for_category( $category, 0 );
					?>
					<p class="form-field icrfw-current-rate">
						<label><?php esc_html_e( 'Tariffa corrente', 'icrfw' ); ?></label>
						<span class="icrfw-rate-display">
							<?php
							echo esc_html(
								sprintf(
									/* translators: %s: formatted rate */
									__( '%s per unità', 'icrfw' ),
									wc_price( $default_rate )
								)
							);
							?>
						</span>
					</p>
				<?php endif; ?>

				<p class="form-field">
					<label for="_icrfw_rate_override"><?php esc_html_e( 'Tariffa personalizzata', 'icrfw' ); ?></label>
					<input type="text" id="_icrfw_rate_override" name="_icrfw_rate_override" value="<?php echo esc_attr( $override ); ?>" class="short wc_input_price" placeholder="<?php esc_attr_e( 'Usa tariffa predefinita', 'icrfw' ); ?>">
					<?php
					echo wc_help_tip( __( 'Inserisci una tariffa personalizzata per questo prodotto. Lascia vuoto per usare la tariffa predefinita della categoria.', 'icrfw' ) );
					?>
				</p>

				<p class="form-field">
					<label for="_icrfw_exempt"><?php esc_html_e( 'Esente da eco-contributo', 'icrfw' ); ?></label>
					<input type="checkbox" id="_icrfw_exempt" name="_icrfw_exempt" value="yes" <?php checked( $exempt, 'yes' ); ?>>
					<span class="description"><?php esc_html_e( 'Questo prodotto non è soggetto a eco-contributo RAEE.', 'icrfw' ); ?></span>
				</p>
			</div>

			<div class="options_group">
				<p class="form-field">
					<span class="description">
						<strong><?php esc_html_e( 'Categorie RAEE:', 'icrfw' ); ?></strong><br>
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

		/* Category */
		$category = isset( $_POST['_icrfw_category'] ) ? sanitize_text_field( wp_unslash( $_POST['_icrfw_category'] ) ) : '';
		update_post_meta( $post_id, '_icrfw_category', $category );

		/* Rate override */
		$override = isset( $_POST['_icrfw_rate_override'] ) ? sanitize_text_field( wp_unslash( $_POST['_icrfw_rate_override'] ) ) : '';
		if ( '' !== $override && is_numeric( $override ) ) {
			update_post_meta( $post_id, '_icrfw_rate_override', floatval( $override ) );
		} else {
			delete_post_meta( $post_id, '_icrfw_rate_override' );
		}

		/* Exempt */
		$exempt = isset( $_POST['_icrfw_exempt'] ) ? 'yes' : 'no';
		update_post_meta( $post_id, '_icrfw_exempt', $exempt );
	}

	/**
	 * Variation options
	 *
	 * @param int     $loop           Variation loop index.
	 * @param array   $variation_data Variation data.
	 * @param WP_Post $variation      Variation post object.
	 *
	 * @return void
	 */
	public function variation_options( $loop, $variation_data, $variation ) {
		$variation_id = $variation->ID;
		$exempt       = get_post_meta( $variation_id, '_icrfw_exempt', true );
		?>
		<label class="tips" data-tip="<?php esc_attr_e( 'Esente da eco-contributo RAEE', 'icrfw' ); ?>">
			<?php esc_html_e( 'Esente RAEE', 'icrfw' ); ?>
			<input type="checkbox" class="checkbox variable_icrfw_exempt" name="_icrfw_variation_exempt[<?php echo esc_attr( $loop ); ?>]" <?php checked( $exempt, 'yes' ); ?>>
		</label>
		<?php
	}

	/**
	 * Save variation data
	 *
	 * @param int $variation_id Variation ID.
	 * @param int $i            Variation loop index.
	 *
	 * @return void
	 */
	public function save_variation_data( $variation_id, $i ) {
		$exempt = isset( $_POST['_icrfw_variation_exempt'][ $i ] ) ? 'yes' : 'no';
		update_post_meta( $variation_id, '_icrfw_exempt', $exempt );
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
				$new_columns['raee'] = __( 'RAEE', 'icrfw' );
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

		$category = get_post_meta( $post_id, '_icrfw_category', true );
		$exempt   = get_post_meta( $post_id, '_icrfw_exempt', true );

		if ( 'yes' === $exempt ) {
			echo '<span class="icrfw-exempt-badge">' . esc_html__( 'Esente', 'icrfw' ) . '</span>';
		} elseif ( $category ) {
			$rate = ICRFW_Rates::get_rate_for_category( $category, $post_id );
			echo '<span class="icrfw-category-badge" data-category="' . esc_attr( $category ) . '">' . esc_html( $category ) . '</span>';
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
				__( 'RAEE: Assegna %s', 'icrfw' ),
				$code . ' - ' . $name
			);
		}

		$bulk_actions['icrfw_remove_category'] = __( 'RAEE: Rimuovi categoria', 'icrfw' );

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
					esc_html( _n( '%1$d prodotto assegnato alla categoria RAEE %2$s.', '%1$d prodotti assegnati alla categoria RAEE %2$s.', $count, 'icrfw' ) ),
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
					esc_html( _n( 'Categoria RAEE rimossa da %d prodotto.', 'Categoria RAEE rimossa da %d prodotti.', $count, 'icrfw' ) ),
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

		$categories = ICRFW_Rates::get_categories();
		?>
		<fieldset class="inline-edit-col-right">
			<div class="inline-edit-col">
				<label class="inline-edit-group">
					<span class="title"><?php esc_html_e( 'RAEE', 'icrfw' ); ?></span>
					<select name="_icrfw_category">
						<option value=""><?php esc_html_e( '— Nessuna modifica —', 'icrfw' ); ?></option>
						<option value="remove"><?php esc_html_e( '— Rimuovi —', 'icrfw' ); ?></option>
						<?php foreach ( $categories as $code => $name ) : ?>
							<option value="<?php echo esc_attr( $code ); ?>">
								<?php echo esc_html( $code . ' - ' . $name ); ?>
							</option>
						<?php endforeach; ?>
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

		/* Check nonce (WooCommerce sets this) */
		if ( ! isset( $_POST['_icrfw_category'] ) ) {
			return;
		}

		$category = sanitize_text_field( wp_unslash( $_POST['_icrfw_category'] ) );

		if ( '' === $category ) {
			return; /* No change */
		}

		if ( 'remove' === $category ) {
			delete_post_meta( $post_id, '_icrfw_category' );
			delete_post_meta( $post_id, '_icrfw_rate_override' );
		} else {
			update_post_meta( $post_id, '_icrfw_category', $category );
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
	 * Check if product is exempt
	 *
	 * @param int $product_id Product ID.
	 *
	 * @return bool
	 */
	public static function is_exempt( $product_id ) {
		$exempt = get_post_meta( $product_id, '_icrfw_exempt', true );
		return 'yes' === $exempt;
	}

	/**
	 * Get product RAEE data
	 *
	 * @param int $product_id Product ID.
	 *
	 * @return array
	 */
	public static function get_raee_data( $product_id ) {
		$category = get_post_meta( $product_id, '_icrfw_category', true );
		$override = get_post_meta( $product_id, '_icrfw_rate_override', true );
		$exempt   = get_post_meta( $product_id, '_icrfw_exempt', true );

		$rate = 0;
		if ( $category && 'yes' !== $exempt ) {
			$rate = ICRFW_Rates::get_rate_for_category( $category, $product_id );
		}

		return array(
			'category'      => $category,
			'category_name' => $category ? ICRFW_Rates::get_category_name( $category ) : '',
			'rate_override' => $override,
			'exempt'        => 'yes' === $exempt,
			'rate'          => $rate,
		);
	}
}

new ICRFW_Product();
