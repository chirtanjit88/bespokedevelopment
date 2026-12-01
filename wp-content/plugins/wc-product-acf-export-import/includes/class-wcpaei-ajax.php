<?php
/**
 * AJAX Handler for Product ACF Export & Import
 *
 * @package WC_Product_ACF_Export_Import
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WCPAEI_Ajax {

	/**
	 * Constructor. Registers AJAX actions.
	 */
	public function __construct() {
		// File upload and preview mapping.
		add_action( 'wp_ajax_wcpaei_upload_preview', array( $this, 'ajax_upload_preview' ) );

		// Batch processing.
		add_action( 'wp_ajax_wcpaei_process_batch', array( $this, 'ajax_process_batch' ) );

		// Cleanup temp file.
		add_action( 'wp_ajax_wcpaei_cleanup_temp', array( $this, 'ajax_cleanup_temp' ) );

		// Direct export download handler.
		add_action( 'admin_post_wcpaei_export_csv', array( $this, 'handle_export_csv' ) );

		// Direct sample template download handler.
		add_action( 'admin_post_wcpaei_download_template', array( $this, 'handle_download_template' ) );
	}

	/**
	 * Get temporary storage directory for uploaded CSV files.
	 *
	 * @return string Path to temp directory.
	 */
	public static function get_temp_dir() {
		$upload_dir = wp_upload_dir();
		$temp_dir   = trailingslashit( $upload_dir['basedir'] ) . 'wcpaei-temp/';
		if ( ! file_exists( $temp_dir ) ) {
			wp_mkdir_p( $temp_dir );
			// Write htaccess to protect direct access.
			$htaccess = $temp_dir . '.htaccess';
			if ( ! file_exists( $htaccess ) ) {
				file_put_contents( $htaccess, "deny from all\n" );
			}
			$index = $temp_dir . 'index.php';
			if ( ! file_exists( $index ) ) {
				file_put_contents( $index, "<?php // Silence is golden.\n" );
			}
		}
		return $temp_dir;
	}

	/**
	 * Handle CSV file upload and inspect for mapping preview.
	 */
	public function ajax_upload_preview() {
		check_ajax_referer( 'wcpaei_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'wc-product-acf-export-import' ) ) );
		}

		if ( empty( $_FILES['file'] ) || ! is_uploaded_file( $_FILES['file']['tmp_name'] ) ) {
			wp_send_json_error( array( 'message' => __( 'No file uploaded or upload error occurred.', 'wc-product-acf-export-import' ) ) );
		}

		$file = $_FILES['file'];
		$ext  = strtolower( pathinfo( $file['name'], PATHINFO_EXTENSION ) );

		if ( ! in_array( $ext, array( 'csv', 'txt' ), true ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid file type. Please upload a valid CSV file.', 'wc-product-acf-export-import' ) ) );
		}

		$temp_dir   = self::get_temp_dir();
		$file_token = 'wcpaei_' . wp_generate_password( 20, false ) . '.csv';
		$target_path = $temp_dir . $file_token;

		if ( ! move_uploaded_file( $file['tmp_name'], $target_path ) ) {
			wp_send_json_error( array( 'message' => __( 'Failed to save uploaded file to server.', 'wc-product-acf-export-import' ) ) );
		}

		$delimiter = isset( $_POST['delimiter'] ) ? sanitize_text_field( wp_unslash( $_POST['delimiter'] ) ) : 'auto';
		$inspection = WCPAEI_Importer::inspect_csv( $target_path, $delimiter );

		if ( is_wp_error( $inspection ) ) {
			unlink( $target_path );
			wp_send_json_error( array( 'message' => $inspection->get_error_message() ) );
		}

		// Prepare options lists for mapping dropdowns.
		$core_cols  = WCPAEI_Exporter::get_core_columns();
		$acf_fields = WCPAEI_ACF_Handler::get_product_fields( false );
		if ( empty( $acf_fields ) ) {
			$acf_fields = WCPAEI_ACF_Handler::get_product_fields( true );
		}

		$core_options = array();
		foreach ( $core_cols as $key => $lbl ) {
			$core_options[] = array(
				'value' => 'core:' . $key,
				'label' => $lbl,
			);
		}

		$acf_options = array();
		foreach ( $acf_fields as $name => $f ) {
			$acf_options[] = array(
				'value' => 'acf:' . $name,
				'label' => sprintf( '%s (%s) [%s]', $f['label'], $name, $f['type'] ),
				'group' => $f['group_title'] ?? '',
			);
		}

		wp_send_json_success(
			array(
				'file_token'   => $file_token,
				'delimiter'    => $inspection['delimiter'],
				'headers'      => $inspection['headers'],
				'preview_rows' => $inspection['preview_rows'],
				'total_rows'   => $inspection['total_rows'],
				'mapping'      => $inspection['mapping'],
				'core_options' => $core_options,
				'acf_options'  => $acf_options,
			)
		);
	}

	/**
	 * Process a batch chunk of rows.
	 */
	public function ajax_process_batch() {
		check_ajax_referer( 'wcpaei_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'wc-product-acf-export-import' ) ) );
		}

		$file_token = isset( $_POST['file_token'] ) ? sanitize_file_name( wp_unslash( $_POST['file_token'] ) ) : '';
		$target_path = self::get_temp_dir() . $file_token;

		if ( empty( $file_token ) || ! file_exists( $target_path ) ) {
			wp_send_json_error( array( 'message' => __( 'Temporary import file not found or expired.', 'wc-product-acf-export-import' ) ) );
		}

		$offset     = isset( $_POST['offset'] ) ? (int) $_POST['offset'] : 0;
		$batch_size = isset( $_POST['batch_size'] ) ? max( 1, (int) $_POST['batch_size'] ) : 10;

		$raw_mapping = isset( $_POST['mapping'] ) ? wp_unslash( $_POST['mapping'] ) : array();
		$mapping     = array();

		// Convert mapping to normalized array format.
		if ( is_array( $raw_mapping ) ) {
			foreach ( $raw_mapping as $col_idx => $val ) {
				$val = sanitize_text_field( $val );
				if ( strpos( $val, 'core:' ) === 0 ) {
					$mapping[ $col_idx ] = array(
						'type'   => 'core',
						'target' => substr( $val, 5 ),
					);
				} elseif ( strpos( $val, 'acf:' ) === 0 ) {
					$mapping[ $col_idx ] = array(
						'type'   => 'acf',
						'target' => substr( $val, 4 ),
					);
				} else {
					$mapping[ $col_idx ] = array(
						'type'   => 'ignore',
						'target' => '',
					);
				}
			}
		}

		$options = array(
			'match_by'        => isset( $_POST['match_by'] ) ? sanitize_text_field( wp_unslash( $_POST['match_by'] ) ) : 'sku',
			'update_action'   => isset( $_POST['update_action'] ) ? sanitize_text_field( wp_unslash( $_POST['update_action'] ) ) : 'update_and_create',
			'download_images' => ! empty( $_POST['download_images'] ),
			'delimiter'       => isset( $_POST['delimiter'] ) ? sanitize_text_field( wp_unslash( $_POST['delimiter'] ) ) : 'auto',
		);

		$batch_result = WCPAEI_Importer::process_batch( $target_path, $offset, $batch_size, $mapping, $options );

		if ( isset( $batch_result['error'] ) ) {
			wp_send_json_error( array( 'message' => $batch_result['error'] ) );
		}

		wp_send_json_success( $batch_result );
	}

	/**
	 * Clean up temporary upload file.
	 */
	public function ajax_cleanup_temp() {
		check_ajax_referer( 'wcpaei_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'wc-product-acf-export-import' ) ) );
		}

		$file_token = isset( $_POST['file_token'] ) ? sanitize_file_name( wp_unslash( $_POST['file_token'] ) ) : '';
		if ( ! empty( $file_token ) ) {
			$target_path = self::get_temp_dir() . $file_token;
			if ( file_exists( $target_path ) ) {
				unlink( $target_path );
			}
		}

		wp_send_json_success();
	}

	/**
	 * Handle direct export download form submission.
	 */
	public function handle_export_csv() {
		check_admin_referer( 'wcpaei_export_action', 'wcpaei_export_nonce' );

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'wc-product-acf-export-import' ) );
		}

		$selected_core = isset( $_POST['wcpaei_core_cols'] ) && is_array( $_POST['wcpaei_core_cols'] )
			? array_map( 'sanitize_text_field', wp_unslash( $_POST['wcpaei_core_cols'] ) )
			: array();

		$selected_acf = isset( $_POST['wcpaei_acf_cols'] ) && is_array( $_POST['wcpaei_acf_cols'] )
			? array_map( 'sanitize_text_field', wp_unslash( $_POST['wcpaei_acf_cols'] ) )
			: array();

		$category     = isset( $_POST['wcpaei_category'] ) ? sanitize_text_field( wp_unslash( $_POST['wcpaei_category'] ) ) : '';
		$status       = isset( $_POST['wcpaei_status'] ) ? sanitize_text_field( wp_unslash( $_POST['wcpaei_status'] ) ) : 'all';
		$type         = isset( $_POST['wcpaei_type'] ) ? sanitize_text_field( wp_unslash( $_POST['wcpaei_type'] ) ) : 'all';
		$stock_status = isset( $_POST['wcpaei_stock_status'] ) ? sanitize_text_field( wp_unslash( $_POST['wcpaei_stock_status'] ) ) : 'all';
		$delimiter    = isset( $_POST['wcpaei_delimiter'] ) ? sanitize_text_field( wp_unslash( $_POST['wcpaei_delimiter'] ) ) : ',';
		$include_bom  = ! empty( $_POST['wcpaei_bom'] );

		WCPAEI_Exporter::export(
			array(
				'category'      => $category,
				'status'        => $status,
				'type'          => $type,
				'stock_status'  => $stock_status,
				'selected_core' => $selected_core,
				'selected_acf'  => $selected_acf,
				'delimiter'     => $delimiter,
				'include_bom'   => $include_bom,
			)
		);
	}

	/**
	 * Handle direct sample template CSV download.
	 */
	public function handle_download_template() {
		check_admin_referer( 'wcpaei_template_action', 'wcpaei_template_nonce' );

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'wc-product-acf-export-import' ) );
		}

		WCPAEI_Exporter::download_sample_template();
	}
}
