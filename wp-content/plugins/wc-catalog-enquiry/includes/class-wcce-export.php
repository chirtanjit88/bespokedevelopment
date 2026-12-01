<?php
/**
 * CSV Exporter for Customer Enquiries
 *
 * Handles export generation, streaming download, and capability verification.
 *
 * @package WCCE
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WCCE_Export {

	/**
	 * Initialize export listener.
	 */
	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'process_export_request' ) );
	}

	/**
	 * Process CSV export action if requested by authorized admin.
	 */
	public static function process_export_request() {
		if ( ! isset( $_GET['action'] ) || 'wcce_export_enquiries' !== $_GET['action'] ) {
			return;
		}

		// Security: Capability & Nonce check.
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to export enquiries.', 'wc-catalog-enquiry' ) );
		}

		check_admin_referer( 'wcce_export_enquiries_nonce', 'wcce_nonce' );

		// Parse filter parameters from GET request.
		$status     = isset( $_GET['status'] ) ? sanitize_text_field( wp_unslash( $_GET['status'] ) ) : '';
		$search     = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
		$start_date = isset( $_GET['start_date'] ) ? sanitize_text_field( wp_unslash( $_GET['start_date'] ) ) : '';
		$end_date   = isset( $_GET['end_date'] ) ? sanitize_text_field( wp_unslash( $_GET['end_date'] ) ) : '';

		$query_args = array(
			'per_page'   => 10000, // Export batch
			'paged'      => 1,
			'status'     => $status,
			'search'     => $search,
			'start_date' => $start_date,
			'end_date'   => $end_date,
			'orderby'    => 'id',
			'order'      => 'DESC',
		);

		$enquiries = WCCE_Enquiry_Storage::get_enquiries( $query_args );

		// Clean output buffer to ensure clean CSV file.
		if ( ob_get_level() ) {
			ob_end_clean();
		}

		$filename = sprintf( 'wc-catalog-enquiries-%s.csv', gmdate( 'Y-m-d-His' ) );

		header( 'Content-Type: text/csv; charset=UTF-8' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
		header( 'Pragma: no-cache' );
		header( 'Expires: 0' );

		$output = fopen( 'php://output', 'w' );

		// Output UTF-8 Byte Order Mark (BOM) so Excel opens UTF-8 text properly.
		fprintf( $output, chr( 0xEF ) . chr( 0xBB ) . chr( 0xBF ) );

		// Header Row.
		fputcsv(
			$output,
			array(
				'Enquiry ID',
				'Date / Time',
				'Status',
				'Customer Name',
				'Customer Email',
				'Customer Phone',
				'Address / Location',
				'Product ID',
				'Product Name',
				'Variation Details',
				'Product URL',
				'Customer Message',
				'IP Address',
			)
		);

		if ( ! empty( $enquiries ) ) {
			foreach ( $enquiries as $enquiry ) {
				fputcsv(
					$output,
					array(
						$enquiry->id,
						$enquiry->created_at,
						ucfirst( str_replace( '_', ' ', $enquiry->status ) ),
						$enquiry->customer_name,
						$enquiry->customer_email,
						$enquiry->customer_phone,
						$enquiry->customer_address,
						$enquiry->product_id,
						$enquiry->product_name,
						$enquiry->variation_details,
						$enquiry->product_url,
						$enquiry->message,
						$enquiry->ip_address,
					)
				);
			}
		}

		fclose( $output );
		exit;
	}
}
