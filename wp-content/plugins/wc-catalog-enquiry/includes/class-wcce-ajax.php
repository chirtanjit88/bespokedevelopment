<?php
/**
 * AJAX Handler for Enquiry Submissions
 *
 * Implements security checks, nonces, honeypot, rate limiting,
 * server-side authoritative product verification, database recording,
 * and email notifications.
 *
 * @package WCCE
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WCCE_AJAX {

	/**
	 * Initialize AJAX hooks.
	 */
	public static function init() {
		add_action( 'wp_ajax_wcce_submit_enquiry', array( __CLASS__, 'handle_enquiry_submission' ) );
		add_action( 'wp_ajax_nopriv_wcce_submit_enquiry', array( __CLASS__, 'handle_enquiry_submission' ) );
	}

	/**
	 * Process form submission.
	 */
	public static function handle_enquiry_submission() {
		// 1. Verify Nonce.
		if ( ! check_ajax_referer( 'wcce_enquiry_nonce', 'wcce_nonce', false ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Security verification failed. Please refresh the page and try again.', 'wc-catalog-enquiry' ) ),
				403
			);
		}

		$settings = get_option( 'wcce_settings', array() );

		// 2. Anti-spam Honeypot Check.
		if ( ! empty( $_POST['wcce_website'] ) ) {
			// Honeypot field filled by bot: simulate successful response to discard silently.
			wp_send_json_success(
				array( 'message' => __( 'Your enquiry has been received.', 'wc-catalog-enquiry' ) )
			);
		}

		// 3. Client IP and Rate Limiting.
		$ip_address = self::get_client_ip();
		if ( ! empty( $settings['rate_limit_enabled'] ) && 'yes' === $settings['rate_limit_enabled'] ) {
			$limit_count  = ! empty( $settings['rate_limit_count'] ) ? absint( $settings['rate_limit_count'] ) : 5;
			$limit_window = ! empty( $settings['rate_limit_window'] ) ? absint( $settings['rate_limit_window'] ) : 10; // in minutes
			$transient_key = 'wcce_rate_' . md5( $ip_address );
			$current_hits  = (int) get_transient( $transient_key );

			if ( $current_hits >= $limit_count ) {
				wp_send_json_error(
					array( 'message' => __( 'You have submitted too many requests recently. Please wait a few moments before trying again.', 'wc-catalog-enquiry' ) ),
					429
				);
			}

			set_transient( $transient_key, $current_hits + 1, $limit_window * MINUTE_IN_SECONDS );
		}

		// 4. Validate & Sanitize Input Fields.
		$customer_name    = isset( $_POST['wcce_customer_name'] ) ? sanitize_text_field( wp_unslash( $_POST['wcce_customer_name'] ) ) : '';
		$customer_email   = isset( $_POST['wcce_customer_email'] ) ? sanitize_email( wp_unslash( $_POST['wcce_customer_email'] ) ) : '';
		$customer_phone   = isset( $_POST['wcce_customer_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['wcce_customer_phone'] ) ) : '';
		$customer_address = isset( $_POST['wcce_customer_address'] ) ? sanitize_textarea_field( wp_unslash( $_POST['wcce_customer_address'] ) ) : '';
		$message          = isset( $_POST['wcce_message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['wcce_message'] ) ) : '';
		$privacy_consent  = isset( $_POST['wcce_privacy_consent'] ) ? 1 : 0;
		$product_id       = isset( $_POST['wcce_product_id'] ) ? absint( $_POST['wcce_product_id'] ) : 0;
		$variation_id     = isset( $_POST['wcce_variation_id'] ) ? absint( $_POST['wcce_variation_id'] ) : 0;

		// Required Name Check.
		if ( empty( $customer_name ) ) {
			wp_send_json_error( array( 'message' => __( 'Please enter your full name.', 'wc-catalog-enquiry' ) ) );
		}

		// Required Email Check.
		if ( empty( $customer_email ) || ! is_email( $customer_email ) ) {
			wp_send_json_error( array( 'message' => __( 'Please enter a valid email address.', 'wc-catalog-enquiry' ) ) );
		}

		// Phone Check.
		$require_phone = ( isset( $settings['require_phone'] ) ? $settings['require_phone'] : 'yes' ) === 'yes';
		if ( $require_phone && empty( $customer_phone ) ) {
			wp_send_json_error( array( 'message' => __( 'Please enter your phone number.', 'wc-catalog-enquiry' ) ) );
		}

		// Message Check.
		if ( empty( $message ) ) {
			wp_send_json_error( array( 'message' => __( 'Please provide your message or enquiry details.', 'wc-catalog-enquiry' ) ) );
		}

		// Privacy Check.
		$require_privacy = ( isset( $settings['require_privacy'] ) ? $settings['require_privacy'] : 'no' ) === 'yes';
		if ( $require_privacy && ! $privacy_consent ) {
			wp_send_json_error( array( 'message' => __( 'You must accept the privacy policy to proceed.', 'wc-catalog-enquiry' ) ) );
		}

		// 5. Authoritative Product Validation.
		if ( ! $product_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid product reference. Please select a valid product.', 'wc-catalog-enquiry' ) ) );
		}

		$product = wc_get_product( $product_id );
		if ( ! $product instanceof WC_Product ) {
			wp_send_json_error( array( 'message' => __( 'The selected product does not exist in our store.', 'wc-catalog-enquiry' ) ) );
		}

		// Authoritative product values (never trust user POST for these).
		$auth_product_name = $product->get_name();
		$auth_product_url  = $product->get_permalink();
		$variation_details = '';

		// 6. Handle Variable Product & Variation Validation.
		if ( $product->is_type( 'variable' ) ) {
			if ( $variation_id ) {
				$variation_obj = wc_get_product( $variation_id );
				if ( ! $variation_obj instanceof WC_Product_Variation || (int) $variation_obj->get_parent_id() !== $product_id ) {
					wp_send_json_error( array( 'message' => __( 'Invalid product variation selected.', 'wc-catalog-enquiry' ) ) );
				}

				// Authoritative variation attributes.
				$formatted_attrs = $variation_obj->get_formatted_variation_attributes( true );
				$variation_details = $formatted_attrs ? $formatted_attrs : sprintf( __( 'Variation #%d', 'wc-catalog-enquiry' ), $variation_id );
			} else {
				// No variation was selected on a variable product.
				// Check if submitted from single page where variation selection was required.
				$submitted_var_text = isset( $_POST['wcce_variation_details'] ) ? sanitize_text_field( wp_unslash( $_POST['wcce_variation_details'] ) ) : '';
				if ( ! empty( $submitted_var_text ) ) {
					$variation_details = $submitted_var_text;
				}
			}
		}

		// 7. Store in Database.
		$user_agent = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';

		$enquiry_data = array(
			'product_id'        => $product_id,
			'variation_id'      => $variation_id,
			'product_name'      => $auth_product_name,
			'product_url'       => $auth_product_url,
			'variation_details' => $variation_details,
			'customer_name'     => $customer_name,
			'customer_email'    => $customer_email,
			'customer_phone'    => $customer_phone,
			'customer_address'  => $customer_address,
			'message'           => $message,
			'status'            => 'new',
			'ip_address'        => $ip_address,
			'user_agent'        => $user_agent,
		);

		$enquiry_id = WCCE_Enquiry_Storage::insert( $enquiry_data );

		if ( ! $enquiry_id ) {
			wp_send_json_error( array( 'message' => __( 'Failed to save your enquiry. Please try again or contact us directly.', 'wc-catalog-enquiry' ) ) );
		}

		// Append enquiry ID to data payload.
		$enquiry_data['id'] = $enquiry_id;

		// 8. Dispatch Email Notifications.
		WCCE_Email::send_admin_notification( $enquiry_data, $product );
		WCCE_Email::send_customer_confirmation( $enquiry_data, $product );

		// 9. Return JSON Success.
		$success_msg = ! empty( $settings['success_message'] )
			? $settings['success_message']
			: __( 'Thank you! Your enquiry has been submitted successfully. Our team will contact you shortly.', 'wc-catalog-enquiry' );

		wp_send_json_success(
			array(
				'message'    => $success_msg,
				'enquiry_id' => $enquiry_id,
			)
		);
	}

	/**
	 * Retrieve client IP address safely.
	 *
	 * @return string
	 */
	public static function get_client_ip() {
		$ip = '';
		if ( ! empty( $_SERVER['HTTP_CLIENT_IP'] ) ) {
			$ip = sanitize_text_field( wp_unslash( $_SERVER['HTTP_CLIENT_IP'] ) );
		} elseif ( ! empty( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) {
			$raw_ips = explode( ',', sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) );
			$ip      = trim( $raw_ips[0] );
		} elseif ( ! empty( $_SERVER['REMOTE_ADDR'] ) ) {
			$ip = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) );
		}

		return filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '127.0.0.1';
	}
}
