<?php
/**
 * Admin class
 *
 * Handles plugin settings page and admin functionality.
 *
 * @author ilGhera
 * @package ilghera-contributo-raee-for-woocommerce/includes
 *
 * @since 1.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * ICRFW_Admin class
 *
 * @since 1.0.0
 */
class ICRFW_Admin {

	/**
	 * The constructor
	 *
	 * @return void
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_init', array( $this, 'save_settings' ) );
	}

	/**
	 * Register admin menu
	 *
	 * @return void
	 */
	public function register_menu() {
		add_submenu_page(
			'woocommerce',
			__( 'Contributo RAEE - Impostazioni', 'icrfw' ),
			__( 'Contributo RAEE', 'icrfw' ),
			'manage_woocommerce',
			'icrfw-settings',
			array( $this, 'settings_page' )
		);
	}

	/**
	 * Settings page
	 *
	 * @return void
	 */
	public function settings_page() {
		/* Get current tab */
		$current_tab = isset( $_GET['tab'] ) ? sanitize_text_field( wp_unslash( $_GET['tab'] ) ) : 'general';

		/* Get options */
		$premium_key = get_option( 'icrfw-premium-key' );
		?>
		<div class="wrap icrfw-settings">
			<h1><?php esc_html_e( 'ilGhera Contributo RAEE for WooCommerce', 'icrfw' ); ?></h1>

			<?php if ( file_exists( ICRFW_INCLUDES . 'premium/' ) ) : ?>
				<!-- Premium key form -->
				<form method="post" action="">
					<table class="form-table icrfw-premium-key-table">
						<tr>
							<th scope="row"><?php esc_html_e( 'Premium Key', 'icrfw' ); ?></th>
							<td>
								<input type="text" class="regular-text code" name="icrfw-premium-key" value="<?php echo esc_attr( $premium_key ); ?>" placeholder="<?php esc_attr_e( 'Inserisci la tua Premium Key', 'icrfw' ); ?>">
								<?php wp_nonce_field( 'icrfw-premium-key', 'icrfw-premium-key-nonce' ); ?>
								<input type="submit" class="button button-primary" value="<?php esc_attr_e( 'Salva', 'icrfw' ); ?>">
								<p class="description">
									<?php esc_html_e( 'Aggiungi la tua Premium Key per ricevere aggiornamenti automatici.', 'icrfw' ); ?>
								</p>
							</td>
						</tr>
					</table>
				</form>
			<?php endif; ?>

			<!-- Tabs -->
			<h2 class="nav-tab-wrapper">
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=icrfw-settings&tab=general' ) ); ?>" class="nav-tab <?php echo 'general' === $current_tab ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'Generale', 'icrfw' ); ?>
				</a>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=icrfw-settings&tab=rates' ) ); ?>" class="nav-tab <?php echo 'rates' === $current_tab ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'Tariffe', 'icrfw' ); ?>
				</a>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=icrfw-settings&tab=takeback' ) ); ?>" class="nav-tab <?php echo 'takeback' === $current_tab ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'Ritiro 1:1', 'icrfw' ); ?>
				</a>
				<?php if ( file_exists( ICRFW_INCLUDES . 'premium/' ) ) : ?>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=icrfw-settings&tab=reports' ) ); ?>" class="nav-tab <?php echo 'reports' === $current_tab ? 'nav-tab-active' : ''; ?>">
						<?php esc_html_e( 'Report', 'icrfw' ); ?>
					</a>
				<?php endif; ?>
			</h2>

			<div class="icrfw-tab-content">
				<?php
				switch ( $current_tab ) {
					case 'rates':
						$this->rates_tab();
						break;
					case 'takeback':
						$this->takeback_tab();
						break;
					case 'reports':
						if ( file_exists( ICRFW_INCLUDES . 'premium/' ) ) {
							$this->reports_tab();
						}
						break;
					default:
						$this->general_tab();
						break;
				}
				?>
			</div>
		</div>
		<?php
	}

	/**
	 * General tab
	 *
	 * @return void
	 */
	private function general_tab() {
		$enabled     = get_option( 'icrfw-enabled', 1 );
		$fee_label   = get_option( 'icrfw-fee-label', __( 'Eco-contributo RAEE', 'icrfw' ) );
		$fee_taxable = get_option( 'icrfw-fee-taxable', 'no' );
		?>
		<form method="post" action="">
			<table class="form-table">
				<tr>
					<th scope="row"><?php esc_html_e( 'Abilita eco-contributo', 'icrfw' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="icrfw-enabled" value="1" <?php checked( $enabled, 1 ); ?>>
							<?php esc_html_e( 'Abilita il calcolo e la visualizzazione dell\'eco-contributo RAEE', 'icrfw' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Etichetta fee', 'icrfw' ); ?></th>
					<td>
						<input type="text" name="icrfw-fee-label" value="<?php echo esc_attr( $fee_label ); ?>" class="regular-text">
						<p class="description">
							<?php esc_html_e( 'L\'etichetta mostrata nel carrello e nel checkout per l\'eco-contributo.', 'icrfw' ); ?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Tassabilità', 'icrfw' ); ?></th>
					<td>
						<select name="icrfw-fee-taxable">
							<option value="no" <?php selected( $fee_taxable, 'no' ); ?>><?php esc_html_e( 'Non tassabile', 'icrfw' ); ?></option>
							<option value="yes" <?php selected( $fee_taxable, 'yes' ); ?>><?php esc_html_e( 'Tassabile', 'icrfw' ); ?></option>
						</select>
						<p class="description">
							<?php esc_html_e( 'Indica se l\'eco-contributo è soggetto a IVA.', 'icrfw' ); ?>
						</p>
					</td>
				</tr>
			</table>

			<?php wp_nonce_field( 'icrfw-save-general', 'icrfw-general-nonce' ); ?>
			<input type="hidden" name="icrfw-general-submit" value="1">
			<?php submit_button( __( 'Salva impostazioni', 'icrfw' ) ); ?>
		</form>

		<hr>

		<h3><?php esc_html_e( 'Informazioni RAEE', 'icrfw' ); ?></h3>
		<div class="icrfw-info-box">
			<h4><?php esc_html_e( 'Categorie RAEE', 'icrfw' ); ?></h4>
			<table class="widefat striped">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Categoria', 'icrfw' ); ?></th>
						<th><?php esc_html_e( 'Nome', 'icrfw' ); ?></th>
						<th><?php esc_html_e( 'Esempi', 'icrfw' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php
					$categories = ICRFW_Rates::get_categories();
					foreach ( $categories as $code => $name ) :
						?>
						<tr>
							<td><strong><?php echo esc_html( $code ); ?></strong></td>
							<td><?php echo esc_html( $name ); ?></td>
							<td><?php echo esc_html( ICRFW_Rates::get_category_description( $code ) ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>

			<p class="description" style="margin-top: 15px;">
				<?php esc_html_e( 'L\'eco-contributo RAEE è un contributo obbligatorio destinato a coprire i costi di raccolta, trattamento e smaltimento dei Rifiuti di Apparecchiature Elettriche ed Elettroniche. I produttori e distributori sono tenuti a versare questo contributo ai consorzi di raccolta.', 'icrfw' ); ?>
			</p>
		</div>
		<?php
	}

	/**
	 * Rates tab
	 *
	 * @return void
	 */
	private function rates_tab() {
		$rates      = ICRFW_Rates::get_all();
		$categories = ICRFW_Rates::get_categories();
		?>
		<h3><?php esc_html_e( 'Gestione tariffe RAEE', 'icrfw' ); ?></h3>
		<p class="description">
			<?php esc_html_e( 'Le tariffe sono precaricate con i valori Erion. Puoi modificarle o aggiungerne di nuove.', 'icrfw' ); ?>
		</p>

		<!-- Add/Edit form -->
		<div class="icrfw-rate-form-container" style="margin-bottom: 20px;">
			<h4><?php esc_html_e( 'Aggiungi/Modifica tariffa', 'icrfw' ); ?></h4>
			<form id="icrfw-rate-form" method="post">
				<input type="hidden" id="icrfw-rate-id" name="rate_id" value="">
				<table class="form-table">
					<tr>
						<th scope="row"><?php esc_html_e( 'Categoria', 'icrfw' ); ?></th>
						<td>
							<select name="category" id="icrfw-rate-category" required>
								<option value=""><?php esc_html_e( 'Seleziona categoria', 'icrfw' ); ?></option>
								<?php foreach ( $categories as $code => $name ) : ?>
									<option value="<?php echo esc_attr( $code ); ?>">
										<?php echo esc_html( $code . ' - ' . $name ); ?>
									</option>
								<?php endforeach; ?>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Sottocategoria', 'icrfw' ); ?></th>
						<td>
							<input type="text" name="subcategory" id="icrfw-rate-subcategory" class="regular-text" placeholder="<?php esc_attr_e( 'Opzionale', 'icrfw' ); ?>">
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Descrizione', 'icrfw' ); ?></th>
						<td>
							<input type="text" name="description" id="icrfw-rate-description" class="regular-text" placeholder="<?php esc_attr_e( 'Opzionale', 'icrfw' ); ?>">
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Tariffa (€)', 'icrfw' ); ?></th>
						<td>
							<input type="number" step="0.0001" name="rate" id="icrfw-rate-value" class="small-text" required>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Consorzio', 'icrfw' ); ?></th>
						<td>
							<select name="consortium" id="icrfw-rate-consortium">
								<option value="erion">Erion</option>
								<option value="ecodom">Ecodom</option>
								<option value="ecolamp">Ecolamp</option>
								<option value="ecolight">Ecolight</option>
								<option value="altro"><?php esc_html_e( 'Altro', 'icrfw' ); ?></option>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Data decorrenza', 'icrfw' ); ?></th>
						<td>
							<input type="date" name="effective_date" id="icrfw-rate-effective-date">
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Data scadenza', 'icrfw' ); ?></th>
						<td>
							<input type="date" name="expiry_date" id="icrfw-rate-expiry-date">
							<p class="description"><?php esc_html_e( 'Lasciare vuoto se la tariffa non ha scadenza.', 'icrfw' ); ?></p>
						</td>
					</tr>
				</table>
				<p class="submit">
					<button type="submit" class="button button-primary" id="icrfw-rate-submit">
						<?php esc_html_e( 'Salva tariffa', 'icrfw' ); ?>
					</button>
					<button type="button" class="button" id="icrfw-rate-cancel" style="display: none;">
						<?php esc_html_e( 'Annulla', 'icrfw' ); ?>
					</button>
				</p>
			</form>
		</div>

		<!-- Rates table -->
		<table class="widefat striped icrfw-rates-table">
			<thead>
				<tr>
					<th><?php esc_html_e( 'ID', 'icrfw' ); ?></th>
					<th><?php esc_html_e( 'Categoria', 'icrfw' ); ?></th>
					<th><?php esc_html_e( 'Sottocategoria', 'icrfw' ); ?></th>
					<th><?php esc_html_e( 'Descrizione', 'icrfw' ); ?></th>
					<th><?php esc_html_e( 'Tariffa', 'icrfw' ); ?></th>
					<th><?php esc_html_e( 'Consorzio', 'icrfw' ); ?></th>
					<th><?php esc_html_e( 'Decorrenza', 'icrfw' ); ?></th>
					<th><?php esc_html_e( 'Scadenza', 'icrfw' ); ?></th>
					<th><?php esc_html_e( 'Azioni', 'icrfw' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php if ( empty( $rates ) ) : ?>
					<tr>
						<td colspan="9"><?php esc_html_e( 'Nessuna tariffa trovata.', 'icrfw' ); ?></td>
					</tr>
				<?php else : ?>
					<?php foreach ( $rates as $rate ) : ?>
						<tr data-rate-id="<?php echo esc_attr( $rate['id'] ); ?>">
							<td><?php echo esc_html( $rate['id'] ); ?></td>
							<td>
								<strong><?php echo esc_html( $rate['category'] ); ?></strong>
								<br><small><?php echo esc_html( ICRFW_Rates::get_category_name( $rate['category'] ) ); ?></small>
							</td>
							<td><?php echo esc_html( $rate['subcategory'] ); ?></td>
							<td><?php echo esc_html( $rate['description'] ); ?></td>
							<td><strong><?php echo wp_kses_post( wc_price( $rate['rate'] ) ); ?></strong></td>
							<td><?php echo esc_html( ucfirst( $rate['consortium'] ) ); ?></td>
							<td><?php echo esc_html( $rate['effective_date'] ? date_i18n( get_option( 'date_format' ), strtotime( $rate['effective_date'] ) ) : '—' ); ?></td>
							<td><?php echo esc_html( $rate['expiry_date'] ? date_i18n( get_option( 'date_format' ), strtotime( $rate['expiry_date'] ) ) : '—' ); ?></td>
							<td>
								<button type="button" class="button button-small icrfw-edit-rate"
									data-rate='<?php echo esc_attr( wp_json_encode( $rate ) ); ?>'>
									<?php esc_html_e( 'Modifica', 'icrfw' ); ?>
								</button>
								<button type="button" class="button button-small button-link-delete icrfw-delete-rate"
									data-rate-id="<?php echo esc_attr( $rate['id'] ); ?>">
									<?php esc_html_e( 'Elimina', 'icrfw' ); ?>
								</button>
							</td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>
		<?php
	}

	/**
	 * Takeback tab
	 *
	 * @return void
	 */
	private function takeback_tab() {
		$takeback_enabled = get_option( 'icrfw-takeback-enabled', 1 );
		$takeback_email   = get_option( 'icrfw-takeback-email', get_option( 'admin_email' ) );
		$takeback_text    = get_option( 'icrfw-takeback-text', __( 'Richiedo il ritiro gratuito del mio vecchio apparecchio (ritiro 1:1)', 'icrfw' ) );
		$takeback_info    = get_option( 'icrfw-takeback-info', '' );
		?>
		<h3><?php esc_html_e( 'Ritiro 1:1', 'icrfw' ); ?></h3>
		<p class="description">
			<?php esc_html_e( 'Il ritiro 1:1 consente al cliente di richiedere il ritiro gratuito del vecchio apparecchio equivalente al momento della consegna del nuovo.', 'icrfw' ); ?>
		</p>

		<form method="post" action="">
			<table class="form-table">
				<tr>
					<th scope="row"><?php esc_html_e( 'Abilita ritiro 1:1', 'icrfw' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="icrfw-takeback-enabled" value="1" <?php checked( $takeback_enabled, 1 ); ?>>
							<?php esc_html_e( 'Mostra l\'opzione di ritiro 1:1 nel checkout', 'icrfw' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Email notifica', 'icrfw' ); ?></th>
					<td>
						<input type="email" name="icrfw-takeback-email" value="<?php echo esc_attr( $takeback_email ); ?>" class="regular-text">
						<p class="description">
							<?php esc_html_e( 'Indirizzo email che riceverà le notifiche di richiesta ritiro 1:1.', 'icrfw' ); ?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Testo checkbox', 'icrfw' ); ?></th>
					<td>
						<input type="text" name="icrfw-takeback-text" value="<?php echo esc_attr( $takeback_text ); ?>" class="large-text">
						<p class="description">
							<?php esc_html_e( 'Testo mostrato accanto alla checkbox nel checkout.', 'icrfw' ); ?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Informazioni aggiuntive', 'icrfw' ); ?></th>
					<td>
						<?php
						wp_editor(
							$takeback_info,
							'icrfw-takeback-info',
							array(
								'textarea_name' => 'icrfw-takeback-info',
								'textarea_rows' => 5,
								'media_buttons' => false,
								'teeny'         => true,
							)
						);
						?>
						<p class="description">
							<?php esc_html_e( 'Testo informativo mostrato sotto la checkbox (opzionale).', 'icrfw' ); ?>
						</p>
					</td>
				</tr>
			</table>

			<?php wp_nonce_field( 'icrfw-save-takeback', 'icrfw-takeback-nonce' ); ?>
			<input type="hidden" name="icrfw-takeback-submit" value="1">
			<?php submit_button( __( 'Salva impostazioni', 'icrfw' ) ); ?>
		</form>

		<hr>

		<div class="icrfw-info-box">
			<h4><?php esc_html_e( 'Cos\'è il ritiro 1:1?', 'icrfw' ); ?></h4>
			<p>
				<?php esc_html_e( 'Il D.Lgs. 49/2014 stabilisce che i distributori di AEE (Apparecchiature Elettriche ed Elettroniche) devono assicurare, al momento della fornitura di una nuova apparecchiatura, il ritiro gratuito, in ragione di uno contro uno, dell\'apparecchiatura usata di tipo equivalente.', 'icrfw' ); ?>
			</p>
			<p>
				<?php esc_html_e( 'Questa opzione permette ai tuoi clienti di richiedere questo servizio direttamente al checkout.', 'icrfw' ); ?>
			</p>
		</div>
		<?php
	}

	/**
	 * Reports tab (premium only)
	 *
	 * @return void
	 */
	private function reports_tab() {
		?>
		<h3><?php esc_html_e( 'Report eco-contributo RAEE', 'icrfw' ); ?></h3>
		<p class="description">
			<?php esc_html_e( 'Genera report per le dichiarazioni ai consorzi.', 'icrfw' ); ?>
		</p>

		<?php
		if ( class_exists( 'ICRFW_Reports' ) ) {
			ICRFW_Reports::render_reports_page();
		} else {
			?>
			<div class="notice notice-info">
				<p><?php esc_html_e( 'Questa funzionalità è disponibile solo nella versione Premium.', 'icrfw' ); ?></p>
			</div>
			<?php
		}
	}

	/**
	 * Save settings
	 *
	 * @return void
	 */
	public function save_settings() {
		/* Premium key */
		if ( isset( $_POST['icrfw-premium-key'], $_POST['icrfw-premium-key-nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['icrfw-premium-key-nonce'] ) ), 'icrfw-premium-key' ) ) {
			$premium_key = sanitize_text_field( wp_unslash( $_POST['icrfw-premium-key'] ) );
			update_option( 'icrfw-premium-key', $premium_key );
		}

		/* General settings */
		if ( isset( $_POST['icrfw-general-submit'], $_POST['icrfw-general-nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['icrfw-general-nonce'] ) ), 'icrfw-save-general' ) ) {
			$enabled     = isset( $_POST['icrfw-enabled'] ) ? 1 : 0;
			$fee_label   = isset( $_POST['icrfw-fee-label'] ) ? sanitize_text_field( wp_unslash( $_POST['icrfw-fee-label'] ) ) : '';
			$fee_taxable = isset( $_POST['icrfw-fee-taxable'] ) ? sanitize_text_field( wp_unslash( $_POST['icrfw-fee-taxable'] ) ) : 'no';

			update_option( 'icrfw-enabled', $enabled );
			update_option( 'icrfw-fee-label', $fee_label );
			update_option( 'icrfw-fee-taxable', $fee_taxable );

			add_action( 'admin_notices', array( $this, 'settings_saved_notice' ) );
		}

		/* Takeback settings */
		if ( isset( $_POST['icrfw-takeback-submit'], $_POST['icrfw-takeback-nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['icrfw-takeback-nonce'] ) ), 'icrfw-save-takeback' ) ) {
			$takeback_enabled = isset( $_POST['icrfw-takeback-enabled'] ) ? 1 : 0;
			$takeback_email   = isset( $_POST['icrfw-takeback-email'] ) ? sanitize_email( wp_unslash( $_POST['icrfw-takeback-email'] ) ) : '';
			$takeback_text    = isset( $_POST['icrfw-takeback-text'] ) ? sanitize_text_field( wp_unslash( $_POST['icrfw-takeback-text'] ) ) : '';
			$takeback_info    = isset( $_POST['icrfw-takeback-info'] ) ? wp_kses_post( wp_unslash( $_POST['icrfw-takeback-info'] ) ) : '';

			update_option( 'icrfw-takeback-enabled', $takeback_enabled );
			update_option( 'icrfw-takeback-email', $takeback_email );
			update_option( 'icrfw-takeback-text', $takeback_text );
			update_option( 'icrfw-takeback-info', $takeback_info );

			add_action( 'admin_notices', array( $this, 'settings_saved_notice' ) );
		}
	}

	/**
	 * Settings saved notice
	 *
	 * @return void
	 */
	public function settings_saved_notice() {
		?>
		<div class="notice notice-success is-dismissible">
			<p><?php esc_html_e( 'Impostazioni salvate con successo.', 'icrfw' ); ?></p>
		</div>
		<?php
	}
}

new ICRFW_Admin();
