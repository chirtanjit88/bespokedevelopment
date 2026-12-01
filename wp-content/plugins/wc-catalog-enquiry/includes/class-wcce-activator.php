<?php
/**
 * Plugin Activator
 *
 * Handles database table installation, initial options, and migration hooks upon activation.
 *
 * @package WCCE
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WCCE_Activator {

	/**
	 * Database schema version.
	 */
	const DB_VERSION = '1.0.0';

	/**
	 * Execute activation routines.
	 */
	public static function activate() {
		self::create_tables();
		self::set_default_options();
		update_option( 'wcce_db_version', self::DB_VERSION );
	}

	/**
	 * Create or update the enquiries database table.
	 */
	public static function create_tables() {
		global $wpdb;

		$table_name      = $wpdb->prefix . 'wcce_enquiries';
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table_name} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			product_id bigint(20) unsigned NOT NULL DEFAULT 0,
			variation_id bigint(20) unsigned NOT NULL DEFAULT 0,
			product_name varchar(255) NOT NULL DEFAULT '',
			product_url text NOT NULL,
			variation_details text DEFAULT NULL,
			customer_name varchar(150) NOT NULL DEFAULT '',
			customer_email varchar(150) NOT NULL DEFAULT '',
			customer_phone varchar(50) NOT NULL DEFAULT '',
			customer_address text DEFAULT NULL,
			message longtext NOT NULL,
			status varchar(50) NOT NULL DEFAULT 'new',
			ip_address varchar(45) NOT NULL DEFAULT '',
			user_agent text DEFAULT NULL,
			created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			updated_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			PRIMARY KEY  (id),
			KEY product_id (product_id),
			KEY variation_id (variation_id),
			KEY status (status),
			KEY customer_email (customer_email),
			KEY created_at (created_at)
		) {$charset_collate};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );
	}

	/**
	 * Register default plugin options if none exist.
	 */
	public static function set_default_options() {
		$existing = get_option( 'wcce_settings' );
		if ( false !== $existing && is_array( $existing ) ) {
			return;
		}

		$admin_email = get_option( 'admin_email', 'admin@example.com' );
		$blog_name   = get_option( 'blogname', 'Our Store' );

		$defaults = array(
			// General Settings
			'catalog_mode_enabled'         => 'yes',
			'replace_cart_with_enquiry'    => 'yes',
			'button_label'                 => __( 'Enquire Now', 'wc-catalog-enquiry' ),
			'enable_popup'                 => 'yes',
			'popup_fallback'               => 'inline',
			'enquiry_page_id'              => 0,

			// Catalog Mode Settings
			'hide_cart_button_shop'        => 'yes',
			'hide_cart_button_single'      => 'yes',
			'hide_prices'                  => 'no',
			'hide_cart_checkout'           => 'no',
			'apply_to_categories'          => array(),
			'excluded_products'            => array(),

			// Button Styling
			'btn_bg_color'                 => '#1e293b',
			'btn_text_color'               => '#ffffff',
			'btn_hover_bg_color'           => '#0f172a',
			'btn_hover_text_color'         => '#ffffff',
			'btn_border_radius'            => '6',
			'btn_custom_class'             => '',

			// Enquiry Form Settings
			'modal_title'                  => __( 'Product Enquiry', 'wc-catalog-enquiry' ),
			'modal_subtitle'               => __( 'Please complete the form below and our team will contact you.', 'wc-catalog-enquiry' ),
			'require_phone'                => 'yes',
			'enable_address'               => 'yes',
			'require_privacy'              => 'no',
			'privacy_text'                 => __( 'I agree to the privacy policy and consent to having my enquiry processed.', 'wc-catalog-enquiry' ),
			'submit_btn_label'             => __( 'Submit Enquiry', 'wc-catalog-enquiry' ),
			'success_message'              => __( 'Thank you! Your enquiry has been submitted successfully. Our team will get back to you shortly.', 'wc-catalog-enquiry' ),

			// Email Notifications
			'admin_email_recipient'        => $admin_email,
			'admin_email_subject'          => sprintf( /* translators: 1: Product Name, 2: Customer Name */ __( 'New Product Enquiry: {product_name} - {customer_name}', 'wc-catalog-enquiry' ) ),
			'sender_name'                  => $blog_name,
			'sender_email'                 => $admin_email,
			'customer_confirmation_enable' => 'yes',
			'customer_email_subject'       => sprintf( /* translators: %s Product Name */ __( 'We Received Your Product Enquiry: {product_name}', 'wc-catalog-enquiry' ) ),
			'customer_email_message'       => __( "Dear {customer_name},\n\nThank you for reaching out to us. We have received your enquiry regarding {product_name} and our team will review your message promptly.\n\nWarm regards,\n{site_title}", 'wc-catalog-enquiry' ),

			// Data Retention & Security
			'delete_data_on_uninstall'     => 'no',
			'rate_limit_enabled'           => 'yes',
			'rate_limit_count'             => 5,
			'rate_limit_window'            => 10, // minutes
		);

		update_option( 'wcce_settings', $defaults );
	}
}
