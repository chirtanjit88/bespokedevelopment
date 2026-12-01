<?php
/**
 * Admin Interface and Menus for Product ACF Export & Import
 *
 * @package WC_Product_ACF_Export_Import
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WCPAEI_Admin {

	/**
	 * Constructor. Registers admin hooks.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_admin_menus' ), 25 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
	}

	/**
	 * Register admin submenus under Products and WooCommerce.
	 */
	public function register_admin_menus() {
		// Under Products menu.
		add_submenu_page(
			'edit.php?post_type=product',
			__( 'Product ACF Export & Import', 'wc-product-acf-export-import' ),
			__( 'ACF Export / Import', 'wc-product-acf-export-import' ),
			'manage_woocommerce',
			'wc-product-acf-export-import',
			array( $this, 'render_admin_page' )
		);
	}

	/**
	 * Enqueue admin styles and scripts on the plugin page.
	 *
	 * @param string $hook_suffix Current admin page hook.
	 */
	public function enqueue_admin_assets( $hook_suffix ) {
		if ( false === strpos( $hook_suffix, 'wc-product-acf-export-import' ) ) {
			return;
		}

		wp_enqueue_style(
			'wcpaei-admin-css',
			WCPAEI_URL . 'assets/css/admin.css',
			array(),
			WCPAEI_VERSION
		);

		wp_enqueue_script(
			'wcpaei-admin-js',
			WCPAEI_URL . 'assets/js/admin.js',
			array( 'jquery' ),
			WCPAEI_VERSION,
			true
		);

		wp_localize_script(
			'wcpaei-admin-js',
			'wcpaei_vars',
			array(
				'ajax_url' => admin_url( 'admin-ajax.php' ),
				'nonce'    => wp_create_nonce( 'wcpaei_admin_nonce' ),
				'i18n'     => array(
					'select_file'       => __( 'Please select a CSV file to upload.', 'wc-product-acf-export-import' ),
					'uploading'         => __( 'Analyzing CSV headers and columns...', 'wc-product-acf-export-import' ),
					'processing'        => __( 'Processing batch %d of %d (%d%%)...', 'wc-product-acf-export-import' ),
					'import_completed'  => __( 'Import Completed Successfully!', 'wc-product-acf-export-import' ),
					'import_stopped'    => __( 'Import cancelled by user.', 'wc-product-acf-export-import' ),
					'error_occurred'    => __( 'An error occurred during import.', 'wc-product-acf-export-import' ),
					'confirm_cancel'    => __( 'Are you sure you want to cancel the active import?', 'wc-product-acf-export-import' ),
					'no_fields_mapped'  => __( 'Please map at least one column before importing.', 'wc-product-acf-export-import' ),
					'do_not_import'     => __( '-- Do Not Import --', 'wc-product-acf-export-import' ),
				),
			)
		);
	}

	/**
	 * Render the main plugin administration page with tabs.
	 */
	public function render_admin_page() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'wc-product-acf-export-import' ) );
		}

		$current_tab = isset( $_GET['tab'] ) ? sanitize_text_field( wp_unslash( $_GET['tab'] ) ) : 'export';
		$valid_tabs  = array( 'export', 'import', 'template', 'docs' );
		if ( ! in_array( $current_tab, $valid_tabs, true ) ) {
			$current_tab = 'export';
		}

		$acf_active    = WCPAEI_ACF_Handler::is_acf_active();
		$core_cols     = WCPAEI_Exporter::get_core_columns();
		$include_all_acf = ! empty( $_GET['all_acf'] );
		$product_groups  = WCPAEI_ACF_Handler::get_product_field_groups( $include_all_acf );
		$all_acf_fields  = WCPAEI_ACF_Handler::get_product_fields( $include_all_acf );

		// Categories for export filter.
		$categories = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => false,
			)
		);

		?>
		<div class="wrap wcpaei-wrap">
			<div class="wcpaei-header">
				<div class="wcpaei-header-left">
					<h1 class="wcpaei-title">
						<span class="dashicons dashicons-database-export"></span>
						<?php esc_html_e( 'WooCommerce Product ACF Export & Import', 'wc-product-acf-export-import' ); ?>
						<span class="wcpaei-badge-version">v<?php echo esc_html( WCPAEI_VERSION ); ?></span>
					</h1>
					<p class="wcpaei-subtitle">
						<?php esc_html_e( 'Bulk export and import WooCommerce products with full fidelity support for Advanced Custom Fields (ACF / SCF), repeaters, images, and specifications.', 'wc-product-acf-export-import' ); ?>
					</p>
				</div>
				<div class="wcpaei-header-status">
					<?php if ( $acf_active ) : ?>
						<span class="wcpaei-pill wcpaei-pill-success">
							<span class="dashicons dashicons-yes-alt"></span>
							<?php printf( esc_html__( 'ACF / SCF Active (%d Fields)', 'wc-product-acf-export-import' ), count( $all_acf_fields ) ); ?>
						</span>
						<?php if ( $include_all_acf ) : ?>
							<a href="<?php echo esc_url( remove_query_arg( 'all_acf' ) ); ?>" class="button button-small"><?php esc_html_e( 'Show Product Fields Only', 'wc-product-acf-export-import' ); ?></a>
						<?php else : ?>
							<a href="<?php echo esc_url( add_query_arg( 'all_acf', '1' ) ); ?>" class="button button-small" title="<?php esc_attr_e( 'Include ACF field groups assigned to other post types or blocks', 'wc-product-acf-export-import' ); ?>"><?php esc_html_e( 'Show All ACF Groups', 'wc-product-acf-export-import' ); ?></a>
						<?php endif; ?>
					<?php else : ?>
						<span class="wcpaei-pill wcpaei-pill-warning">
							<span class="dashicons dashicons-warning"></span>
							<?php esc_html_e( 'ACF / SCF Not Detected', 'wc-product-acf-export-import' ); ?>
						</span>
					<?php endif; ?>
				</div>
			</div>

			<!-- Navigation Tabs -->
			<nav class="nav-tab-wrapper wcpaei-tabs">
				<a href="<?php echo esc_url( add_query_arg( 'tab', 'export', admin_url( 'edit.php?post_type=product&page=wc-product-acf-export-import' ) ) ); ?>" class="nav-tab <?php echo 'export' === $current_tab ? 'nav-tab-active' : ''; ?>">
					<span class="dashicons dashicons-upload"></span> <?php esc_html_e( 'Export Products', 'wc-product-acf-export-import' ); ?>
				</a>
				<a href="<?php echo esc_url( add_query_arg( 'tab', 'import', admin_url( 'edit.php?post_type=product&page=wc-product-acf-export-import' ) ) ); ?>" class="nav-tab <?php echo 'import' === $current_tab ? 'nav-tab-active' : ''; ?>">
					<span class="dashicons dashicons-download"></span> <?php esc_html_e( 'Import Products', 'wc-product-acf-export-import' ); ?>
				</a>
				<a href="<?php echo esc_url( add_query_arg( 'tab', 'template', admin_url( 'edit.php?post_type=product&page=wc-product-acf-export-import' ) ) ); ?>" class="nav-tab <?php echo 'template' === $current_tab ? 'nav-tab-active' : ''; ?>">
					<span class="dashicons dashicons-media-spreadsheet"></span> <?php esc_html_e( 'Sample Template & ACF Schema', 'wc-product-acf-export-import' ); ?>
				</a>
				<a href="<?php echo esc_url( add_query_arg( 'tab', 'docs', admin_url( 'edit.php?post_type=product&page=wc-product-acf-export-import' ) ) ); ?>" class="nav-tab <?php echo 'docs' === $current_tab ? 'nav-tab-active' : ''; ?>">
					<span class="dashicons dashicons-book"></span> <?php esc_html_e( 'Documentation & Guide', 'wc-product-acf-export-import' ); ?>
				</a>
			</nav>

			<div class="wcpaei-tab-content">
				<?php
				switch ( $current_tab ) {
					case 'export':
						$this->render_export_tab( $categories, $core_cols, $product_groups, $all_acf_fields );
						break;
					case 'import':
						$this->render_import_tab();
						break;
					case 'template':
						$this->render_template_tab( $product_groups, $all_acf_fields );
						break;
					case 'docs':
						$this->render_docs_tab();
						break;
				}
				?>
			</div>
		</div>
		<?php
	}

	/**
	 * Render Export Tab.
	 */
	private function render_export_tab( $categories, $core_cols, $product_groups, $all_acf_fields ) {
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="wcpaei-card">
			<?php wp_nonce_field( 'wcpaei_export_action', 'wcpaei_export_nonce' ); ?>
			<input type="hidden" name="action" value="wcpaei_export_csv" />

			<div class="wcpaei-section-header">
				<h2><?php esc_html_e( '1. Export Filters', 'wc-product-acf-export-import' ); ?></h2>
				<p class="description"><?php esc_html_e( 'Choose which products to include in your export.', 'wc-product-acf-export-import' ); ?></p>
			</div>

			<div class="wcpaei-filter-grid">
				<div class="wcpaei-field">
					<label for="wcpaei_category"><?php esc_html_e( 'Product Category', 'wc-product-acf-export-import' ); ?></label>
					<select name="wcpaei_category" id="wcpaei_category">
						<option value="all"><?php esc_html_e( 'All Categories', 'wc-product-acf-export-import' ); ?></option>
						<?php if ( ! empty( $categories ) && ! is_wp_error( $categories ) ) : ?>
							<?php foreach ( $categories as $cat ) : ?>
								<option value="<?php echo esc_attr( $cat->slug ); ?>"><?php echo esc_html( $cat->name ); ?> (<?php echo esc_html( $cat->count ); ?>)</option>
							<?php endforeach; ?>
						<?php endif; ?>
					</select>
				</div>

				<div class="wcpaei-field">
					<label for="wcpaei_status"><?php esc_html_e( 'Product Status', 'wc-product-acf-export-import' ); ?></label>
					<select name="wcpaei_status" id="wcpaei_status">
						<option value="all"><?php esc_html_e( 'All Statuses', 'wc-product-acf-export-import' ); ?></option>
						<option value="publish" selected><?php esc_html_e( 'Published Only', 'wc-product-acf-export-import' ); ?></option>
						<option value="draft"><?php esc_html_e( 'Draft Only', 'wc-product-acf-export-import' ); ?></option>
						<option value="pending"><?php esc_html_e( 'Pending Review', 'wc-product-acf-export-import' ); ?></option>
						<option value="private"><?php esc_html_e( 'Private', 'wc-product-acf-export-import' ); ?></option>
					</select>
				</div>

				<div class="wcpaei-field">
					<label for="wcpaei_type"><?php esc_html_e( 'Product Type', 'wc-product-acf-export-import' ); ?></label>
					<select name="wcpaei_type" id="wcpaei_type">
						<option value="all"><?php esc_html_e( 'All Types', 'wc-product-acf-export-import' ); ?></option>
						<option value="simple"><?php esc_html_e( 'Simple Product', 'wc-product-acf-export-import' ); ?></option>
						<option value="variable"><?php esc_html_e( 'Variable Product', 'wc-product-acf-export-import' ); ?></option>
						<option value="grouped"><?php esc_html_e( 'Grouped Product', 'wc-product-acf-export-import' ); ?></option>
						<option value="external"><?php esc_html_e( 'External / Affiliate', 'wc-product-acf-export-import' ); ?></option>
					</select>
				</div>

				<div class="wcpaei-field">
					<label for="wcpaei_stock_status"><?php esc_html_e( 'Stock Status', 'wc-product-acf-export-import' ); ?></label>
					<select name="wcpaei_stock_status" id="wcpaei_stock_status">
						<option value="all"><?php esc_html_e( 'All Stock Statuses', 'wc-product-acf-export-import' ); ?></option>
						<option value="instock"><?php esc_html_e( 'In Stock', 'wc-product-acf-export-import' ); ?></option>
						<option value="outofstock"><?php esc_html_e( 'Out of Stock', 'wc-product-acf-export-import' ); ?></option>
						<option value="onbackorder"><?php esc_html_e( 'On Backorder', 'wc-product-acf-export-import' ); ?></option>
					</select>
				</div>
			</div>

			<hr class="wcpaei-separator" />

			<div class="wcpaei-section-header">
				<div class="wcpaei-section-header-row">
					<div>
						<h2><?php esc_html_e( '2. Columns & Associated ACF Fields', 'wc-product-acf-export-import' ); ?></h2>
						<p class="description"><?php esc_html_e( 'Check or uncheck the fields you want to include in the exported CSV.', 'wc-product-acf-export-import' ); ?></p>
					</div>
					<div class="wcpaei-quick-actions">
						<button type="button" class="button button-secondary wcpaei-btn-select-all"><?php esc_html_e( 'Select All', 'wc-product-acf-export-import' ); ?></button>
						<button type="button" class="button button-secondary wcpaei-btn-deselect-all"><?php esc_html_e( 'Deselect All', 'wc-product-acf-export-import' ); ?></button>
					</div>
				</div>
			</div>

			<!-- Core WooCommerce Columns -->
			<div class="wcpaei-group-box">
				<div class="wcpaei-group-title">
					<label>
						<input type="checkbox" class="wcpaei-toggle-subgroup" checked />
						<strong><?php esc_html_e( 'Core WooCommerce Fields', 'wc-product-acf-export-import' ); ?></strong>
						<span class="wcpaei-count">(<?php echo count( $core_cols ); ?> fields)</span>
					</label>
				</div>
				<div class="wcpaei-checkbox-grid">
					<?php foreach ( $core_cols as $key => $label ) : ?>
						<label class="wcpaei-checkbox-item">
							<input type="checkbox" name="wcpaei_core_cols[]" value="<?php echo esc_attr( $key ); ?>" checked />
							<span class="wcpaei-cb-label"><?php echo esc_html( $label ); ?></span>
							<code class="wcpaei-cb-code"><?php echo esc_html( $key ); ?></code>
						</label>
					<?php endforeach; ?>
				</div>
			</div>

			<!-- ACF Field Groups -->
			<?php if ( ! empty( $all_acf_fields ) ) : ?>
				<?php
				// Group fields by group title.
				$by_group = array();
				foreach ( $all_acf_fields as $f_name => $f ) {
					$g_title = ! empty( $f['group_title'] ) ? $f['group_title'] : __( 'General ACF Fields', 'wc-product-acf-export-import' );
					$by_group[ $g_title ][ $f_name ] = $f;
				}
				?>
				<?php foreach ( $by_group as $grp_title => $fields_in_group ) : ?>
					<div class="wcpaei-group-box">
						<div class="wcpaei-group-title">
							<label>
								<input type="checkbox" class="wcpaei-toggle-subgroup" checked />
								<strong><?php printf( esc_html__( 'ACF Group: %s', 'wc-product-acf-export-import' ), esc_html( $grp_title ) ); ?></strong>
								<span class="wcpaei-count">(<?php echo count( $fields_in_group ); ?> fields)</span>
							</label>
						</div>
						<div class="wcpaei-checkbox-grid">
							<?php foreach ( $fields_in_group as $fname => $field_obj ) : ?>
								<label class="wcpaei-checkbox-item">
									<input type="checkbox" name="wcpaei_acf_cols[]" value="<?php echo esc_attr( $fname ); ?>" checked />
									<span class="wcpaei-cb-label"><?php echo esc_html( $field_obj['label'] ); ?></span>
									<span class="wcpaei-type-tag wcpaei-type-<?php echo esc_attr( $field_obj['type'] ); ?>"><?php echo esc_html( $field_obj['type'] ); ?></span>
									<code class="wcpaei-cb-code">acf:<?php echo esc_html( $fname ); ?></code>
								</label>
							<?php endforeach; ?>
						</div>
					</div>
				<?php endforeach; ?>
			<?php else : ?>
				<div class="notice notice-info inline">
					<p><?php esc_html_e( 'No ACF field groups assigned to products were detected. You can still export standard WooCommerce fields, or assign ACF field groups to "product" to include custom fields.', 'wc-product-acf-export-import' ); ?></p>
				</div>
			<?php endif; ?>

			<hr class="wcpaei-separator" />

			<div class="wcpaei-section-header">
				<h2><?php esc_html_e( '3. Export Format Options', 'wc-product-acf-export-import' ); ?></h2>
			</div>

			<div class="wcpaei-format-options">
				<div class="wcpaei-field inline">
					<label for="wcpaei_delimiter"><strong><?php esc_html_e( 'CSV Delimiter:', 'wc-product-acf-export-import' ); ?></strong></label>
					<select name="wcpaei_delimiter" id="wcpaei_delimiter">
						<option value="," selected><?php esc_html_e( 'Comma (,)', 'wc-product-acf-export-import' ); ?></option>
						<option value=";"><?php esc_html_e( 'Semicolon (;)', 'wc-product-acf-export-import' ); ?></option>
						<option value="&#9;"><?php esc_html_e( 'Tab (\t)', 'wc-product-acf-export-import' ); ?></option>
					</select>
				</div>

				<div class="wcpaei-field inline">
					<label>
						<input type="checkbox" name="wcpaei_bom" value="1" checked />
						<?php esc_html_e( 'Include UTF-8 BOM (Recommended for Excel on Windows to preserve special characters & symbols)', 'wc-product-acf-export-import' ); ?>
					</label>
				</div>
			</div>

			<div class="wcpaei-submit-bar">
				<button type="submit" class="button button-primary button-hero">
					<span class="dashicons dashicons-download"></span>
					<?php esc_html_e( 'Generate & Download CSV Export', 'wc-product-acf-export-import' ); ?>
				</button>
			</div>
		</form>
		<?php
	}

	/**
	 * Render Import Tab.
	 */
	private function render_import_tab() {
		?>
		<div class="wcpaei-card wcpaei-import-wizard">
			<!-- Step 1: Upload -->
			<div class="wcpaei-wizard-step" id="wcpaei-step-upload">
				<div class="wcpaei-section-header">
					<h2><?php esc_html_e( 'Step 1: Upload CSV File & Configure Match Strategy', 'wc-product-acf-export-import' ); ?></h2>
					<p class="description"><?php esc_html_e( 'Upload your product CSV file containing standard WooCommerce attributes and ACF columns.', 'wc-product-acf-export-import' ); ?></p>
				</div>

				<div class="wcpaei-upload-container">
					<div class="wcpaei-dropzone" id="wcpaei-dropzone">
						<span class="dashicons dashicons-upload wcpaei-dropzone-icon"></span>
						<h3><?php esc_html_e( 'Drag and drop your CSV file here', 'wc-product-acf-export-import' ); ?></h3>
						<p><?php esc_html_e( 'or', 'wc-product-acf-export-import' ); ?></p>
						<input type="file" id="wcpaei_csv_file" accept=".csv, text/csv, text/plain" class="wcpaei-file-input" />
						<label for="wcpaei_csv_file" class="button button-secondary"><?php esc_html_e( 'Choose CSV File', 'wc-product-acf-export-import' ); ?></label>
						<div class="wcpaei-selected-filename" id="wcpaei-selected-filename"></div>
					</div>
				</div>

				<div class="wcpaei-import-options-grid">
					<div class="wcpaei-field">
						<label for="wcpaei_match_by"><strong><?php esc_html_e( 'Match Existing Products By:', 'wc-product-acf-export-import' ); ?></strong></label>
						<select id="wcpaei_match_by">
							<option value="sku" selected><?php esc_html_e( 'SKU (Recommended)', 'wc-product-acf-export-import' ); ?></option>
							<option value="id"><?php esc_html_e( 'Product ID', 'wc-product-acf-export-import' ); ?></option>
							<option value="name"><?php esc_html_e( 'Product Title / Name', 'wc-product-acf-export-import' ); ?></option>
						</select>
						<p class="description"><?php esc_html_e( 'Identifies existing products to avoid duplicating them.', 'wc-product-acf-export-import' ); ?></p>
					</div>

					<div class="wcpaei-field">
						<label for="wcpaei_update_action"><strong><?php esc_html_e( 'Action for Existing / New Products:', 'wc-product-acf-export-import' ); ?></strong></label>
						<select id="wcpaei_update_action">
							<option value="update_and_create" selected><?php esc_html_e( 'Update existing products & create new ones', 'wc-product-acf-export-import' ); ?></option>
							<option value="update_only"><?php esc_html_e( 'Update existing products only (skip new)', 'wc-product-acf-export-import' ); ?></option>
							<option value="create_only"><?php esc_html_e( 'Create new products only (skip existing)', 'wc-product-acf-export-import' ); ?></option>
						</select>
					</div>

					<div class="wcpaei-field">
						<label for="wcpaei_import_delimiter"><strong><?php esc_html_e( 'CSV Delimiter:', 'wc-product-acf-export-import' ); ?></strong></label>
						<select id="wcpaei_import_delimiter">
							<option value="auto" selected><?php esc_html_e( 'Auto-Detect', 'wc-product-acf-export-import' ); ?></option>
							<option value=","><?php esc_html_e( 'Comma (,)', 'wc-product-acf-export-import' ); ?></option>
							<option value=";"><?php esc_html_e( 'Semicolon (;)', 'wc-product-acf-export-import' ); ?></option>
							<option value="&#9;"><?php esc_html_e( 'Tab (\t)', 'wc-product-acf-export-import' ); ?></option>
						</select>
					</div>

					<div class="wcpaei-field">
						<label for="wcpaei_batch_size"><strong><?php esc_html_e( 'Batch Size (rows per step):', 'wc-product-acf-export-import' ); ?></strong></label>
						<select id="wcpaei_batch_size">
							<option value="5">5 rows (conservative / low memory)</option>
							<option value="10" selected>10 rows (recommended)</option>
							<option value="25">25 rows (fast)</option>
							<option value="50">50 rows (very fast)</option>
						</select>
					</div>
				</div>

				<div class="wcpaei-field-checkbox">
					<label>
						<input type="checkbox" id="wcpaei_download_images" value="1" checked />
						<strong><?php esc_html_e( 'Automatically import / sideload external image URLs into WordPress Media Library', 'wc-product-acf-export-import' ); ?></strong>
						<span class="description"><?php esc_html_e( 'Applies to featured images, gallery images, and ACF image subfields in repeaters.', 'wc-product-acf-export-import' ); ?></span>
					</label>
				</div>

				<div class="wcpaei-submit-bar">
					<button type="button" class="button button-primary button-hero" id="wcpaei-btn-start-upload">
						<?php esc_html_e( 'Continue to Column Mapping →', 'wc-product-acf-export-import' ); ?>
					</button>
				</div>
			</div>

			<!-- Step 2: Mapping -->
			<div class="wcpaei-wizard-step" id="wcpaei-step-mapping" style="display:none;">
				<div class="wcpaei-section-header">
					<h2><?php esc_html_e( 'Step 2: Verify & Map Columns', 'wc-product-acf-export-import' ); ?></h2>
					<p class="description">
						<?php esc_html_e( 'The importer has automatically paired your CSV headers with corresponding WooCommerce and ACF fields. Review and adjust any mappings below.', 'wc-product-acf-export-import' ); ?>
					</p>
				</div>

				<div class="wcpaei-mapping-summary">
					<span class="wcpaei-pill wcpaei-pill-info">
						<span class="dashicons dashicons-media-spreadsheet"></span>
						<span id="wcpaei-mapped-total-rows">0</span> <?php esc_html_e( 'Products Found in CSV', 'wc-product-acf-export-import' ); ?>
					</span>
					<span class="wcpaei-pill wcpaei-pill-neutral">
						<span class="dashicons dashicons-editor-table"></span>
						<span id="wcpaei-mapped-total-cols">0</span> <?php esc_html_e( 'Columns Detected', 'wc-product-acf-export-import' ); ?>
					</span>
				</div>

				<table class="wp-list-table widefat fixed striped wcpaei-mapping-table">
					<thead>
						<tr>
							<th style="width: 25%;"><?php esc_html_e( 'CSV Column Header', 'wc-product-acf-export-import' ); ?></th>
							<th style="width: 40%;"><?php esc_html_e( 'Map to Product / ACF Field', 'wc-product-acf-export-import' ); ?></th>
							<th style="width: 35%;"><?php esc_html_e( 'Preview (Row 1 Sample)', 'wc-product-acf-export-import' ); ?></th>
						</tr>
					</thead>
					<tbody id="wcpaei-mapping-tbody">
						<!-- Injected via JavaScript -->
					</tbody>
				</table>

				<div class="wcpaei-submit-bar wcpaei-split-bar">
					<button type="button" class="button button-secondary button-hero" id="wcpaei-btn-back-upload">
						<?php esc_html_e( '← Back to Upload', 'wc-product-acf-export-import' ); ?>
					</button>
					<button type="button" class="button button-primary button-hero" id="wcpaei-btn-start-import">
						<span class="dashicons dashicons-controls-play"></span>
						<?php esc_html_e( 'Run Product Import Now', 'wc-product-acf-export-import' ); ?>
					</button>
				</div>
			</div>

			<!-- Step 3: Progress & Live Log -->
			<div class="wcpaei-wizard-step" id="wcpaei-step-progress" style="display:none;">
				<div class="wcpaei-section-header">
					<h2 id="wcpaei-progress-title"><?php esc_html_e( 'Step 3: Importing Products & ACF Data...', 'wc-product-acf-export-import' ); ?></h2>
					<p class="description" id="wcpaei-progress-subtitle"><?php esc_html_e( 'Processing in chunks to ensure high performance and prevent timeouts. Do not close this browser window.', 'wc-product-acf-export-import' ); ?></p>
				</div>

				<!-- Progress bar -->
				<div class="wcpaei-progress-container">
					<div class="wcpaei-progress-bar" id="wcpaei-progress-bar" style="width: 0%;">
						<span class="wcpaei-progress-text" id="wcpaei-progress-percent">0%</span>
					</div>
				</div>

				<!-- Stats Counter Cards -->
				<div class="wcpaei-stats-grid">
					<div class="wcpaei-stat-card">
						<div class="wcpaei-stat-val" id="wcpaei-stat-processed">0</div>
						<div class="wcpaei-stat-lbl"><?php esc_html_e( 'Total Processed', 'wc-product-acf-export-import' ); ?></div>
					</div>
					<div class="wcpaei-stat-card wcpaei-stat-success">
						<div class="wcpaei-stat-val" id="wcpaei-stat-created">0</div>
						<div class="wcpaei-stat-lbl"><?php esc_html_e( 'Products Created', 'wc-product-acf-export-import' ); ?></div>
					</div>
					<div class="wcpaei-stat-card wcpaei-stat-primary">
						<div class="wcpaei-stat-val" id="wcpaei-stat-updated">0</div>
						<div class="wcpaei-stat-lbl"><?php esc_html_e( 'Products Updated', 'wc-product-acf-export-import' ); ?></div>
					</div>
					<div class="wcpaei-stat-card wcpaei-stat-warning">
						<div class="wcpaei-stat-val" id="wcpaei-stat-skipped">0</div>
						<div class="wcpaei-stat-lbl"><?php esc_html_e( 'Skipped', 'wc-product-acf-export-import' ); ?></div>
					</div>
					<div class="wcpaei-stat-card wcpaei-stat-danger">
						<div class="wcpaei-stat-val" id="wcpaei-stat-errors">0</div>
						<div class="wcpaei-stat-lbl"><?php esc_html_e( 'Errors', 'wc-product-acf-export-import' ); ?></div>
					</div>
				</div>

				<!-- Live Activity Console -->
				<div class="wcpaei-log-console-wrap">
					<div class="wcpaei-log-console-header">
						<span><span class="dashicons dashicons-format-aside"></span> <?php esc_html_e( 'Real-Time Activity Log', 'wc-product-acf-export-import' ); ?></span>
						<button type="button" class="button button-small" id="wcpaei-btn-clear-log"><?php esc_html_e( 'Clear Log', 'wc-product-acf-export-import' ); ?></button>
					</div>
					<div class="wcpaei-log-console" id="wcpaei-log-console">
						<!-- Live messages appended here -->
					</div>
				</div>

				<div class="wcpaei-submit-bar" id="wcpaei-progress-controls">
					<button type="button" class="button button-secondary" id="wcpaei-btn-cancel-import">
						<span class="dashicons dashicons-no-alt"></span> <?php esc_html_e( 'Cancel Import', 'wc-product-acf-export-import' ); ?>
					</button>
				</div>
			</div>

			<!-- Step 4: Finished -->
			<div class="wcpaei-wizard-step" id="wcpaei-step-finished" style="display:none;">
				<div class="wcpaei-success-hero">
					<span class="dashicons dashicons-yes-alt wcpaei-success-icon"></span>
					<h2><?php esc_html_e( 'Import Finished Successfully!', 'wc-product-acf-export-import' ); ?></h2>
					<p class="wcpaei-hero-desc" id="wcpaei-finished-summary">
						<!-- Summary text injected here -->
					</p>
					<div class="wcpaei-finished-actions">
						<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=product' ) ); ?>" class="button button-primary button-hero">
							<span class="dashicons dashicons-cart"></span>
							<?php esc_html_e( 'View Products in WooCommerce', 'wc-product-acf-export-import' ); ?>
						</a>
						<button type="button" class="button button-secondary button-hero" id="wcpaei-btn-import-another">
							<span class="dashicons dashicons-update"></span>
							<?php esc_html_e( 'Import Another File', 'wc-product-acf-export-import' ); ?>
						</button>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Render Sample Template & Schema Tab.
	 */
	private function render_template_tab( $product_groups, $all_acf_fields ) {
		?>
		<div class="wcpaei-card">
			<div class="wcpaei-section-header-row">
				<div>
					<h2><?php esc_html_e( 'Download Pre-Populated Sample CSV Template', 'wc-product-acf-export-import' ); ?></h2>
					<p class="description">
						<?php esc_html_e( 'This template includes all active core WooCommerce product headers alongside every custom ACF field detected on your site, pre-filled with clean sample data (including repeaters, images, and hamper contents).', 'wc-product-acf-export-import' ); ?>
					</p>
				</div>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php wp_nonce_field( 'wcpaei_template_action', 'wcpaei_template_nonce' ); ?>
					<input type="hidden" name="action" value="wcpaei_download_template" />
					<button type="submit" class="button button-primary button-hero">
						<span class="dashicons dashicons-media-spreadsheet"></span>
						<?php esc_html_e( 'Download Sample Template (.CSV)', 'wc-product-acf-export-import' ); ?>
					</button>
				</form>
			</div>

			<hr class="wcpaei-separator" />

			<div class="wcpaei-section-header">
				<h2><?php esc_html_e( 'Active ACF Product Field Schema Inspector', 'wc-product-acf-export-import' ); ?></h2>
				<p class="description"><?php esc_html_e( 'Reference for exact field names, types, and CSV formatting rules for this site.', 'wc-product-acf-export-import' ); ?></p>
			</div>

			<?php if ( ! empty( $all_acf_fields ) ) : ?>
				<table class="wp-list-table widefat fixed striped">
					<thead>
						<tr>
							<th style="width: 22%;"><?php esc_html_e( 'Field Label & Group', 'wc-product-acf-export-import' ); ?></th>
							<th style="width: 20%;"><?php esc_html_e( 'CSV Header (Name)', 'wc-product-acf-export-import' ); ?></th>
							<th style="width: 14%;"><?php esc_html_e( 'Type', 'wc-product-acf-export-import' ); ?></th>
							<th style="width: 44%;"><?php esc_html_e( 'Expected Format / Sample CSV Value', 'wc-product-acf-export-import' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $all_acf_fields as $fname => $f ) : ?>
							<tr>
								<td>
									<strong><?php echo esc_html( $f['label'] ); ?></strong><br />
									<small class="wcpaei-text-muted"><?php echo esc_html( $f['group_title'] ?? 'Product Details' ); ?></small>
								</td>
								<td>
									<code>acf:<?php echo esc_html( $fname ); ?></code>
									<br /><small class="wcpaei-text-muted">or <code><?php echo esc_html( $fname ); ?></code></small>
								</td>
								<td>
									<span class="wcpaei-type-tag wcpaei-type-<?php echo esc_attr( $f['type'] ); ?>"><?php echo esc_html( $f['type'] ); ?></span>
								</td>
								<td>
									<code class="wcpaei-code-sample"><?php echo esc_html( WCPAEI_Exporter::generate_field_sample_value( $f ) ); ?></code>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php else : ?>
				<div class="notice notice-warning inline">
					<p><?php esc_html_e( 'No ACF fields for products were detected. Please create or activate ACF field groups assigned to the "product" post type.', 'wc-product-acf-export-import' ); ?></p>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Render Documentation Tab.
	 */
	private function render_docs_tab() {
		?>
		<div class="wcpaei-card wcpaei-docs-card">
			<h2><?php esc_html_e( 'How to Format and Manage ACF Product Data in CSV', 'wc-product-acf-export-import' ); ?></h2>

			<div class="wcpaei-doc-section">
				<h3><span class="dashicons dashicons-image-rotate"></span> <?php esc_html_e( '1. How Repeater Fields Work in CSV', 'wc-product-acf-export-import' ); ?></h3>
				<p><?php esc_html_e( 'ACF Repeater fields (like Hamper Items, FAQs, Feature Checklists, and Additional Specifications) contain multiple rows and subfields. This plugin gives you two clean formatting methods:', 'wc-product-acf-export-import' ); ?></p>
				<ul>
					<li>
						<strong><?php esc_html_e( 'Format A: JSON Array (Universal & Recommended):', 'wc-product-acf-export-import' ); ?></strong><br />
						<?php esc_html_e( 'Provide a JSON array of row objects where keys match your subfield names:', 'wc-product-acf-export-import' ); ?><br />
						<code>[{"item_title":"Artisanal Honey","item_quantity":"(200g)","item_image":"https://example.com/honey.jpg"}]</code>
					</li>
					<li>
						<strong><?php esc_html_e( 'Format B: Simple Delimiter (For Single-Column Repeaters):', 'wc-product-acf-export-import' ); ?></strong><br />
						<?php esc_html_e( 'For repeaters with a single subfield (such as "Key Highlights / Checklist" with subfield "feature_text"), you can simply separate items with pipes:', 'wc-product-acf-export-import' ); ?><br />
						<code>Handcrafted Selection | Premium Gift Box | Pan-India Express Delivery</code>
					</li>
				</ul>
			</div>

			<div class="wcpaei-doc-section">
				<h3><span class="dashicons dashicons-format-image"></span> <?php esc_html_e( '2. Automatic Image Sideloading & Media Library Resolution', 'wc-product-acf-export-import' ); ?></h3>
				<p><?php esc_html_e( 'When importing images (Featured Image, Gallery Images, or ACF Image subfields):', 'wc-product-acf-export-import' ); ?></p>
				<ul>
					<li><?php esc_html_e( 'If you enter a numeric ID (e.g. 142), it links directly to that existing attachment.', 'wc-product-acf-export-import' ); ?></li>
					<li><?php esc_html_e( 'If you enter a URL on your existing WordPress domain, the plugin looks up the existing attachment without creating duplicates.', 'wc-product-acf-export-import' ); ?></li>
					<li><?php esc_html_e( 'If you enter an external image URL (e.g. https://images.unsplash.com/... or a staging CDN), with "Automatically import external images" checked, the plugin downloads the image, optimizes it in the WordPress Media Library, and links it automatically!', 'wc-product-acf-export-import' ); ?></li>
				</ul>
			</div>

			<div class="wcpaei-doc-section">
				<h3><span class="dashicons dashicons-admin-tools"></span> <?php esc_html_e( '3. Matching and Updating Products', 'wc-product-acf-export-import' ); ?></h3>
				<p><?php esc_html_e( 'We recommend matching by SKU. The importer checks if the SKU already exists. If it exists, it safely updates all core attributes and ACF fields. If it does not exist, it creates a new product with all attributes and ACF data.', 'wc-product-acf-export-import' ); ?></p>
			</div>

			<div class="wcpaei-doc-section">
				<h3><span class="dashicons dashicons-rest-api"></span> <?php esc_html_e( '4. Native WooCommerce CSV Exporter / Importer Integration', 'wc-product-acf-export-import' ); ?></h3>
				<p><?php esc_html_e( 'This plugin automatically registers all ACF product fields in WooCommerce\'s built-in CSV tools under Products → Export and Products → Import with the "ACF:" prefix, providing full compatibility with any native WooCommerce CSV workflows.', 'wc-product-acf-export-import' ); ?></p>
			</div>
		</div>
		<?php
	}
}
