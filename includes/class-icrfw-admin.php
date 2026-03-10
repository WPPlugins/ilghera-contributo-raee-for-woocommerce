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
			__( 'Contributo RAEE - Impostazioni', 'ilghera-contributo-raee-for-woocommerce' ),
			__( 'Contributo RAEE', 'ilghera-contributo-raee-for-woocommerce' ),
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
		
		?>
		<div class="wrap icrfw-settings">
			<h1><?php esc_html_e( 'ilGhera Contributo RAEE for WooCommerce', 'ilghera-contributo-raee-for-woocommerce' ); ?></h1>

			

			<!-- Tabs -->
			<h2 class="nav-tab-wrapper">
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=icrfw-settings&tab=general' ) ); ?>" class="nav-tab <?php echo 'general' === $current_tab ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'Generale', 'ilghera-contributo-raee-for-woocommerce' ); ?>
				</a>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=icrfw-settings&tab=rates' ) ); ?>" class="nav-tab <?php echo 'rates' === $current_tab ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'Tariffe', 'ilghera-contributo-raee-for-woocommerce' ); ?>
				</a>
				<?php if ( false ) : ?>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=icrfw-settings&tab=takeback' ) ); ?>" class="nav-tab <?php echo 'takeback' === $current_tab ? 'nav-tab-active' : ''; ?>">
						<?php esc_html_e( 'Ritiro 1:1', 'ilghera-contributo-raee-for-woocommerce' ); ?>
					</a>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=icrfw-settings&tab=reports' ) ); ?>" class="nav-tab <?php echo 'reports' === $current_tab ? 'nav-tab-active' : ''; ?>">
						<?php esc_html_e( 'Report', 'ilghera-contributo-raee-for-woocommerce' ); ?>
					</a>
				<?php else : ?>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=icrfw-settings&tab=premium' ) ); ?>" class="nav-tab nav-tab-premium <?php echo 'premium' === $current_tab ? 'nav-tab-active' : ''; ?>">
						<span class="dashicons dashicons-star-filled"></span> <?php esc_html_e( 'Premium', 'ilghera-contributo-raee-for-woocommerce' ); ?>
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
						if ( false ) {
							$this->takeback_tab();
						}
						break;
					case 'reports':
						if ( false ) {
							$this->reports_tab();
						}
						break;
					case 'premium':
						if ( ! false ) {
							$this->premium_tab();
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
		$fee_label   = get_option( 'icrfw-fee-label', __( 'Eco-contributo RAEE', 'ilghera-contributo-raee-for-woocommerce' ) );
		$fee_taxable = get_option( 'icrfw-fee-taxable', 'no' );
		?>
		<form method="post" action="">
			<table class="form-table">
				<tr>
					<th scope="row"><?php esc_html_e( 'Abilita eco-contributo', 'ilghera-contributo-raee-for-woocommerce' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="icrfw-enabled" value="1" <?php checked( $enabled, 1 ); ?>>
							<?php esc_html_e( 'Abilita il calcolo e la visualizzazione dell\'eco-contributo RAEE', 'ilghera-contributo-raee-for-woocommerce' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Etichetta fee', 'ilghera-contributo-raee-for-woocommerce' ); ?></th>
					<td>
						<input type="text" name="icrfw-fee-label" value="<?php echo esc_attr( $fee_label ); ?>" class="regular-text">
						<p class="description">
							<?php esc_html_e( 'L\'etichetta mostrata nel carrello e nel checkout per l\'eco-contributo.', 'ilghera-contributo-raee-for-woocommerce' ); ?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Tassabilità', 'ilghera-contributo-raee-for-woocommerce' ); ?></th>
					<td>
						<select name="icrfw-fee-taxable">
							<option value="no" <?php selected( $fee_taxable, 'no' ); ?>><?php esc_html_e( 'Non tassabile', 'ilghera-contributo-raee-for-woocommerce' ); ?></option>
							<option value="yes" <?php selected( $fee_taxable, 'yes' ); ?>><?php esc_html_e( 'Tassabile', 'ilghera-contributo-raee-for-woocommerce' ); ?></option>
						</select>
						<p class="description">
							<?php esc_html_e( 'Indica se l\'eco-contributo è soggetto a IVA.', 'ilghera-contributo-raee-for-woocommerce' ); ?>
						</p>
					</td>
				</tr>
			</table>

			<?php wp_nonce_field( 'icrfw-save-general', 'icrfw-general-nonce' ); ?>
			<input type="hidden" name="icrfw-general-submit" value="1">
			<?php submit_button( __( 'Salva impostazioni', 'ilghera-contributo-raee-for-woocommerce' ) ); ?>
		</form>

		<hr>

		<h3><?php esc_html_e( 'Informazioni RAEE', 'ilghera-contributo-raee-for-woocommerce' ); ?></h3>
		<div class="icrfw-info-box">
			<h4><?php esc_html_e( 'Categorie RAEE', 'ilghera-contributo-raee-for-woocommerce' ); ?></h4>
			<table class="widefat striped">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Categoria', 'ilghera-contributo-raee-for-woocommerce' ); ?></th>
						<th><?php esc_html_e( 'Nome', 'ilghera-contributo-raee-for-woocommerce' ); ?></th>
						<th><?php esc_html_e( 'Esempi', 'ilghera-contributo-raee-for-woocommerce' ); ?></th>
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
				<?php esc_html_e( 'L\'eco-contributo RAEE è un contributo obbligatorio destinato a coprire i costi di raccolta, trattamento e smaltimento dei Rifiuti di Apparecchiature Elettriche ed Elettroniche. I produttori e distributori sono tenuti a versare questo contributo ai consorzi di raccolta.', 'ilghera-contributo-raee-for-woocommerce' ); ?>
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
		<h3><?php esc_html_e( 'Tariffe RAEE', 'ilghera-contributo-raee-for-woocommerce' ); ?></h3>
		<p class="description">
			<?php esc_html_e( 'Le tariffe sono precaricate con i valori Erion.', 'ilghera-contributo-raee-for-woocommerce' ); ?>
		</p>

		<?php if ( false ) : ?>
			<!-- Add/Edit form (Premium only) -->
			<div class="icrfw-rate-form-container" style="margin-bottom: 20px;">
				<h4><?php esc_html_e( 'Aggiungi/Modifica tariffa', 'ilghera-contributo-raee-for-woocommerce' ); ?></h4>
				<form id="icrfw-rate-form" method="post">
					<input type="hidden" id="icrfw-rate-id" name="rate_id" value="">
					<table class="form-table">
						<tr>
							<th scope="row"><?php esc_html_e( 'Categoria', 'ilghera-contributo-raee-for-woocommerce' ); ?></th>
							<td>
								<select name="category" id="icrfw-rate-category">
									<option value=""><?php esc_html_e( 'Seleziona categoria', 'ilghera-contributo-raee-for-woocommerce' ); ?></option>
									<?php foreach ( $categories as $code => $name ) : ?>
										<option value="<?php echo esc_attr( $code ); ?>">
											<?php echo esc_html( $code . ' - ' . $name ); ?>
										</option>
									<?php endforeach; ?>
								</select>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Sottocategoria', 'ilghera-contributo-raee-for-woocommerce' ); ?></th>
							<td>
								<input type="text" name="subcategory" id="icrfw-rate-subcategory" class="regular-text" placeholder="<?php esc_attr_e( 'Opzionale', 'ilghera-contributo-raee-for-woocommerce' ); ?>">
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Descrizione', 'ilghera-contributo-raee-for-woocommerce' ); ?></th>
							<td>
								<input type="text" name="description" id="icrfw-rate-description" class="regular-text" placeholder="<?php esc_attr_e( 'Opzionale', 'ilghera-contributo-raee-for-woocommerce' ); ?>">
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Tariffa (€)', 'ilghera-contributo-raee-for-woocommerce' ); ?></th>
							<td>
								<input type="number" step="0.0001" name="rate" id="icrfw-rate-value" class="small-text">
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Consorzio', 'ilghera-contributo-raee-for-woocommerce' ); ?></th>
							<td>
								<select name="consortium" id="icrfw-rate-consortium">
									<option value="erion">Erion</option>
									<option value="ecodom">Ecodom</option>
									<option value="ecolamp">Ecolamp</option>
									<option value="ecolight">Ecolight</option>
									<option value="altro"><?php esc_html_e( 'Altro', 'ilghera-contributo-raee-for-woocommerce' ); ?></option>
								</select>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Data decorrenza', 'ilghera-contributo-raee-for-woocommerce' ); ?></th>
							<td>
								<input type="date" name="effective_date" id="icrfw-rate-effective-date">
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Data scadenza', 'ilghera-contributo-raee-for-woocommerce' ); ?></th>
							<td>
								<input type="date" name="expiry_date" id="icrfw-rate-expiry-date">
								<p class="description"><?php esc_html_e( 'Lasciare vuoto se la tariffa non ha scadenza.', 'ilghera-contributo-raee-for-woocommerce' ); ?></p>
							</td>
						</tr>
					</table>
					<p class="submit">
						<button type="submit" class="button button-primary" id="icrfw-rate-submit">
							<?php esc_html_e( 'Salva tariffa', 'ilghera-contributo-raee-for-woocommerce' ); ?>
						</button>
						<button type="button" class="button" id="icrfw-rate-cancel" style="display: none;">
							<?php esc_html_e( 'Annulla', 'ilghera-contributo-raee-for-woocommerce' ); ?>
						</button>
					</p>
				</form>
			</div>
		<?php endif; ?>

		<!-- Rates table -->
		<table class="widefat striped icrfw-rates-table">
			<thead>
				<tr>
					<th><?php esc_html_e( 'ID', 'ilghera-contributo-raee-for-woocommerce' ); ?></th>
					<th><?php esc_html_e( 'Categoria', 'ilghera-contributo-raee-for-woocommerce' ); ?></th>
					<th><?php esc_html_e( 'Sottocategoria', 'ilghera-contributo-raee-for-woocommerce' ); ?></th>
					<th><?php esc_html_e( 'Descrizione', 'ilghera-contributo-raee-for-woocommerce' ); ?></th>
					<th><?php esc_html_e( 'Tariffa', 'ilghera-contributo-raee-for-woocommerce' ); ?></th>
					<th><?php esc_html_e( 'Consorzio', 'ilghera-contributo-raee-for-woocommerce' ); ?></th>
					<th><?php esc_html_e( 'Decorrenza', 'ilghera-contributo-raee-for-woocommerce' ); ?></th>
					<th><?php esc_html_e( 'Scadenza', 'ilghera-contributo-raee-for-woocommerce' ); ?></th>
					<?php if ( false ) : ?>
						<th><?php esc_html_e( 'Azioni', 'ilghera-contributo-raee-for-woocommerce' ); ?></th>
					<?php endif; ?>
				</tr>
			</thead>
			<tbody>
				<?php if ( empty( $rates ) ) : ?>
					<tr>
						<td colspan="<?php echo '8'; ?>"><?php esc_html_e( 'Nessuna tariffa trovata.', 'ilghera-contributo-raee-for-woocommerce' ); ?></td>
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
							<?php if ( false ) : ?>
								<td>
									<button type="button" class="button button-small icrfw-edit-rate"
										data-rate='<?php echo esc_attr( wp_json_encode( $rate ) ); ?>'>
										<?php esc_html_e( 'Modifica', 'ilghera-contributo-raee-for-woocommerce' ); ?>
									</button>
									<button type="button" class="button button-small button-link-delete icrfw-delete-rate"
										data-rate-id="<?php echo esc_attr( $rate['id'] ); ?>">
										<?php esc_html_e( 'Elimina', 'ilghera-contributo-raee-for-woocommerce' ); ?>
									</button>
								</td>
							<?php endif; ?>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>
		<?php
	}

	/**
	 * Takeback tab (Premium only)
	 *
	 * @return void
	 */
	private function takeback_tab() {
		$takeback_enabled = get_option( 'icrfw-takeback-enabled', 1 );
		$takeback_text    = get_option( 'icrfw-takeback-text', __( 'Richiedo il ritiro gratuito del mio vecchio apparecchio (ritiro 1:1)', 'ilghera-contributo-raee-for-woocommerce' ) );
		?>
		<h3><?php esc_html_e( 'Ritiro 1:1', 'ilghera-contributo-raee-for-woocommerce' ); ?></h3>
		<p class="description">
			<?php esc_html_e( 'Il ritiro 1:1 consente al cliente di richiedere il ritiro gratuito del vecchio apparecchio equivalente al momento della consegna del nuovo.', 'ilghera-contributo-raee-for-woocommerce' ); ?>
		</p>

		<!-- Takeback settings form -->
		<div class="icrfw-takeback-form-container">
			<form method="post" action="">
				<table class="form-table">
					<tr>
						<th scope="row"><?php esc_html_e( 'Abilita ritiro 1:1', 'ilghera-contributo-raee-for-woocommerce' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="icrfw-takeback-enabled" value="1" <?php checked( $takeback_enabled, 1 ); ?>>
								<?php esc_html_e( 'Mostra l\'opzione di ritiro 1:1 nel checkout', 'ilghera-contributo-raee-for-woocommerce' ); ?>
							</label>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Testo checkbox', 'ilghera-contributo-raee-for-woocommerce' ); ?></th>
						<td>
							<input type="text" name="icrfw-takeback-text" value="<?php echo esc_attr( $takeback_text ); ?>" class="large-text">
							<p class="description">
								<?php esc_html_e( 'Testo mostrato accanto alla checkbox nel checkout.', 'ilghera-contributo-raee-for-woocommerce' ); ?>
							</p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Informazioni aggiuntive', 'ilghera-contributo-raee-for-woocommerce' ); ?></th>
						<td>
							<textarea name="icrfw-takeback-info" rows="5" class="large-text" placeholder="<?php esc_attr_e( 'Testo informativo opzionale...', 'ilghera-contributo-raee-for-woocommerce' ); ?>"></textarea>
							<p class="description">
								<?php esc_html_e( 'Testo informativo mostrato sotto la checkbox (opzionale).', 'ilghera-contributo-raee-for-woocommerce' ); ?>
							</p>
						</td>
					</tr>
				</table>

				<?php wp_nonce_field( 'icrfw-save-takeback', 'icrfw-takeback-nonce' ); ?>
				<input type="hidden" name="icrfw-takeback-submit" value="1">
				<?php submit_button( __( 'Salva impostazioni', 'ilghera-contributo-raee-for-woocommerce' ) ); ?>
			</form>
		</div>

		<div class="icrfw-info-box" style="margin-top: 20px;">
			<h4><?php esc_html_e( 'Cos\'è il ritiro 1:1?', 'ilghera-contributo-raee-for-woocommerce' ); ?></h4>
			<p>
				<?php esc_html_e( 'Il D.Lgs. 49/2014 stabilisce che i distributori di AEE (Apparecchiature Elettriche ed Elettroniche) devono assicurare, al momento della fornitura di una nuova apparecchiatura, il ritiro gratuito, in ragione di uno contro uno, dell\'apparecchiatura usata di tipo equivalente.', 'ilghera-contributo-raee-for-woocommerce' ); ?>
			</p>
			<p>
				<?php esc_html_e( 'Questa opzione permette ai tuoi clienti di richiedere questo servizio direttamente al checkout.', 'ilghera-contributo-raee-for-woocommerce' ); ?>
			</p>
		</div>
		<?php
	}

	/**
	 * Reports tab (Premium only)
	 *
	 * @return void
	 */
	private function reports_tab() {
		?>
		<h3><?php esc_html_e( 'Report eco-contributo RAEE', 'ilghera-contributo-raee-for-woocommerce' ); ?></h3>
		<p class="description">
			<?php esc_html_e( 'Genera report per le dichiarazioni ai consorzi.', 'ilghera-contributo-raee-for-woocommerce' ); ?>
		</p>

		<?php
		if ( class_exists( 'ICRFW_Reports' ) ) {
			ICRFW_Reports::render_reports_page();
		} else {
			?>
			<p><?php esc_html_e( 'Funzionalità report in arrivo.', 'ilghera-contributo-raee-for-woocommerce' ); ?></p>
			<?php
		}
	}

	/**
	 * Premium upsell tab (Free version only)
	 *
	 * @return void
	 */
	private function premium_tab() {
		?>
		<div class="icrfw-premium-upsell">
			<div class="icrfw-premium-header">
				<span class="dashicons dashicons-star-filled"></span>
				<h2><?php esc_html_e( 'Passa alla versione Premium', 'ilghera-contributo-raee-for-woocommerce' ); ?></h2>
				<p class="description"><?php esc_html_e( 'Sblocca tutte le funzionalità avanzate per gestire al meglio l\'eco-contributo RAEE nel tuo negozio.', 'ilghera-contributo-raee-for-woocommerce' ); ?></p>
			</div>

			<div class="icrfw-premium-features">
				<div class="icrfw-feature">
					<span class="dashicons dashicons-edit"></span>
					<h3><?php esc_html_e( 'Gestione Tariffe Avanzata', 'ilghera-contributo-raee-for-woocommerce' ); ?></h3>
					<p><?php esc_html_e( 'Aggiungi, modifica ed elimina tariffe personalizzate. Gestisci tariffe per sottocategoria, consorzio e date di validità.', 'ilghera-contributo-raee-for-woocommerce' ); ?></p>
				</div>

				<div class="icrfw-feature">
					<span class="dashicons dashicons-update"></span>
					<h3><?php esc_html_e( 'Ritiro 1:1', 'ilghera-contributo-raee-for-woocommerce' ); ?></h3>
					<p><?php esc_html_e( 'Permetti ai tuoi clienti di richiedere il ritiro gratuito del vecchio apparecchio direttamente dal checkout.', 'ilghera-contributo-raee-for-woocommerce' ); ?></p>
				</div>

				<div class="icrfw-feature">
					<span class="dashicons dashicons-chart-bar"></span>
					<h3><?php esc_html_e( 'Report e Statistiche', 'ilghera-contributo-raee-for-woocommerce' ); ?></h3>
					<p><?php esc_html_e( 'Genera report dettagliati per le dichiarazioni ai consorzi. Esporta i dati in CSV per la contabilità.', 'ilghera-contributo-raee-for-woocommerce' ); ?></p>
				</div>

				<div class="icrfw-feature">
					<span class="dashicons dashicons-admin-generic"></span>
					<h3><?php esc_html_e( 'Supporto Prioritario', 'ilghera-contributo-raee-for-woocommerce' ); ?></h3>
					<p><?php esc_html_e( 'Accedi al supporto tecnico prioritario e ricevi aggiornamenti automatici direttamente in WordPress.', 'ilghera-contributo-raee-for-woocommerce' ); ?></p>
				</div>
			</div>

			<div class="icrfw-premium-cta">
				<a href="https://www.ilghera.com/product/ilghera-contributo-raee-for-woocommerce-premium/" target="_blank" class="button button-primary button-hero">
					<?php esc_html_e( 'Acquista Premium', 'ilghera-contributo-raee-for-woocommerce' ); ?>
				</a>
				<p class="description">
					<?php esc_html_e( 'Licenza annuale con aggiornamenti e supporto inclusi.', 'ilghera-contributo-raee-for-woocommerce' ); ?>
				</p>
			</div>
		</div>
		<?php
	}

	/**
	 * Save settings
	 *
	 * @return void
	 */
	public function save_settings() {
				/* General settings */
		if ( isset( $_POST['icrfw-general-submit'], $_POST['icrfw-general-nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['icrfw-general-nonce'] ) ), 'icrfw-save-general' ) ) {
			/* Verify user capability */
			if ( ! current_user_can( 'manage_woocommerce' ) ) {
				return;
			}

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
			/* Verify user capability */
			if ( ! current_user_can( 'manage_woocommerce' ) ) {
				return;
			}

			$takeback_enabled = isset( $_POST['icrfw-takeback-enabled'] ) ? 1 : 0;
			$takeback_text    = isset( $_POST['icrfw-takeback-text'] ) ? sanitize_text_field( wp_unslash( $_POST['icrfw-takeback-text'] ) ) : '';
			$takeback_info    = isset( $_POST['icrfw-takeback-info'] ) ? wp_kses_post( wp_unslash( $_POST['icrfw-takeback-info'] ) ) : '';

			update_option( 'icrfw-takeback-enabled', $takeback_enabled );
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
			<p><?php esc_html_e( 'Impostazioni salvate con successo.', 'ilghera-contributo-raee-for-woocommerce' ); ?></p>
		</div>
		<?php
	}
}

new ICRFW_Admin();
