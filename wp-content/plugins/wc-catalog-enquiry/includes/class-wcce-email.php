<?php
/**
 * Email Notification Service
 *
 * Handles admin notification alerts and customer acknowledgement emails
 * with responsive HTML templates.
 *
 * @package WCCE
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WCCE_Email {

	/**
	 * Send admin notification email.
	 *
	 * @param array      $enquiry Enquiry data record.
	 * @param WC_Product $product Authoritative WooCommerce product object.
	 * @return bool
	 */
	public static function send_admin_notification( $enquiry, $product ) {
		$settings = get_option( 'wcce_settings', array() );

		$recipient = ! empty( $settings['admin_email_recipient'] ) ? sanitize_email( $settings['admin_email_recipient'] ) : get_option( 'admin_email' );
		if ( ! is_email( $recipient ) ) {
			return false;
		}

		$sender_name  = ! empty( $settings['sender_name'] ) ? $settings['sender_name'] : get_bloginfo( 'name' );
		$sender_email = ! empty( $settings['sender_email'] ) ? sanitize_email( $settings['sender_email'] ) : get_option( 'admin_email' );

		// Subject template replacement.
		$subject_template = ! empty( $settings['admin_email_subject'] )
			? $settings['admin_email_subject']
			: __( 'New Product Enquiry: {product_name} - {customer_name}', 'wc-catalog-enquiry' );

		$subject = self::replace_placeholders( $subject_template, $enquiry, $product );

		// Headers.
		$headers = array(
			'Content-Type: text/html; charset=UTF-8',
			sprintf( 'From: %s <%s>', esc_attr( $sender_name ), esc_attr( $sender_email ) ),
			sprintf( 'Reply-To: %s <%s>', esc_attr( $enquiry['customer_name'] ), esc_attr( $enquiry['customer_email'] ) ),
		);

		// HTML Email Body.
		$body = self::get_admin_email_html( $enquiry, $product );

		return wp_mail( $recipient, $subject, $body, $headers );
	}

	/**
	 * Send customer confirmation email if enabled.
	 *
	 * @param array      $enquiry Enquiry data record.
	 * @param WC_Product $product Authoritative WooCommerce product object.
	 * @return bool
	 */
	public static function send_customer_confirmation( $enquiry, $product ) {
		$settings = get_option( 'wcce_settings', array() );

		$is_enabled = ( isset( $settings['customer_confirmation_enable'] ) ? $settings['customer_confirmation_enable'] : 'yes' ) === 'yes';
		if ( ! $is_enabled ) {
			return false;
		}

		$recipient = sanitize_email( $enquiry['customer_email'] );
		if ( ! is_email( $recipient ) ) {
			return false;
		}

		$sender_name  = ! empty( $settings['sender_name'] ) ? $settings['sender_name'] : get_bloginfo( 'name' );
		$sender_email = ! empty( $settings['sender_email'] ) ? sanitize_email( $settings['sender_email'] ) : get_option( 'admin_email' );

		$subject_template = ! empty( $settings['customer_email_subject'] )
			? $settings['customer_email_subject']
			: __( 'We Received Your Product Enquiry: {product_name}', 'wc-catalog-enquiry' );

		$subject = self::replace_placeholders( $subject_template, $enquiry, $product );

		$headers = array(
			'Content-Type: text/html; charset=UTF-8',
			sprintf( 'From: %s <%s>', esc_attr( $sender_name ), esc_attr( $sender_email ) ),
		);

		$body = self::get_customer_email_html( $enquiry, $product );

		return wp_mail( $recipient, $subject, $body, $headers );
	}

	/**
	 * Replace dynamic placeholder tokens in text.
	 *
	 * @param string     $text    Raw text.
	 * @param array      $enquiry Enquiry data.
	 * @param WC_Product $product Product object.
	 * @return string
	 */
	public static function replace_placeholders( $text, $enquiry, $product ) {
		$placeholders = array(
			'{product_name}'  => $enquiry['product_name'],
			'{product_id}'    => $enquiry['product_id'],
			'{product_url}'   => $enquiry['product_url'],
			'{customer_name}' => $enquiry['customer_name'],
			'{customer_email}'=> $enquiry['customer_email'],
			'{customer_phone}'=> $enquiry['customer_phone'],
			'{enquiry_id}'    => isset( $enquiry['id'] ) ? $enquiry['id'] : '',
			'{site_title}'    => get_bloginfo( 'name' ),
			'{site_url}'      => home_url(),
		);

		return strtr( $text, $placeholders );
	}

	/**
	 * Build responsive HTML template for Admin Notification.
	 *
	 * @param array      $enquiry Enquiry data.
	 * @param WC_Product $product Product object.
	 * @return string
	 */
	private static function get_admin_email_html( $enquiry, $product ) {
		$site_title   = get_bloginfo( 'name' );
		$product_img  = '';
		if ( $product instanceof WC_Product ) {
			$img_id = $product->get_image_id();
			if ( $img_id ) {
				$product_img = wp_get_attachment_image_url( $img_id, 'medium' );
			}
		}

		$date_time = current_time( 'F j, Y, g:i a' );

		ob_start();
		?>
		<!DOCTYPE html>
		<html>
		<head>
			<meta charset="UTF-8">
			<meta name="viewport" content="width=device-width, initial-scale=1.0">
			<title><?php esc_html_e( 'New Product Enquiry', 'wc-catalog-enquiry' ); ?></title>
			<style>
				body { margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; background-color: #f1f5f9; color: #1e293b; -webkit-font-smoothing: antialiased; }
				.wrapper { width: 100%; max-width: 620px; margin: 30px auto; background: #ffffff; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 14px rgba(0,0,0,0.06); border: 1px solid #e2e8f0; }
				.header { background: #0f172a; color: #ffffff; padding: 28px 32px; text-align: left; }
				.header h1 { margin: 0; font-size: 20px; font-weight: 600; letter-spacing: -0.02em; }
				.header p { margin: 6px 0 0 0; font-size: 13px; color: #94a3b8; }
				.content { padding: 32px; }
				.section-title { font-size: 14px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: #64748b; margin: 0 0 16px 0; border-bottom: 2px solid #f1f5f9; padding-bottom: 6px; }
				.product-card { display: table; width: 100%; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 16px; margin-bottom: 24px; }
				.product-thumb { display: table-cell; width: 80px; vertical-align: middle; }
				.product-thumb img { width: 70px; height: 70px; object-fit: cover; border-radius: 6px; border: 1px solid #cbd5e1; display: block; }
				.product-info { display: table-cell; vertical-align: middle; padding-left: 16px; }
				.product-title { font-size: 16px; font-weight: 600; color: #0f172a; margin: 0 0 4px 0; text-decoration: none; }
				.product-meta { font-size: 13px; color: #64748b; margin: 2px 0; }
				.info-table { width: 100%; border-collapse: collapse; margin-bottom: 24px; }
				.info-table th { width: 35%; text-align: left; padding: 10px 12px; background: #f8fafc; border: 1px solid #e2e8f0; font-size: 13px; color: #475569; font-weight: 600; }
				.info-table td { padding: 10px 12px; border: 1px solid #e2e8f0; font-size: 13px; color: #0f172a; }
				.message-box { background: #f8fafc; border-left: 4px solid #2563eb; padding: 16px; border-radius: 0 8px 8px 0; margin-bottom: 24px; font-size: 14px; line-height: 1.6; color: #334155; }
				.btn-action { display: inline-block; background: #2563eb; color: #ffffff !important; padding: 10px 20px; border-radius: 6px; text-decoration: none; font-size: 13px; font-weight: 600; }
				.footer { background: #f8fafc; padding: 20px 32px; text-align: center; font-size: 12px; color: #94a3b8; border-top: 1px solid #e2e8f0; }
			</style>
		</head>
		<body>
			<div class="wrapper">
				<div class="header">
					<h1><?php esc_html_e( 'New Product Enquiry Received', 'wc-catalog-enquiry' ); ?></h1>
					<p><?php echo esc_html( $site_title ); ?> &bull; <?php echo esc_html( $date_time ); ?></p>
				</div>
				<div class="content">
					<div class="section-title"><?php esc_html_e( 'Product Details', 'wc-catalog-enquiry' ); ?></div>
					<div class="product-card">
						<?php if ( ! empty( $product_img ) ) : ?>
							<div class="product-thumb">
								<img src="<?php echo esc_url( $product_img ); ?>" alt="<?php echo esc_attr( $enquiry['product_name'] ); ?>" />
							</div>
						<?php endif; ?>
						<div class="product-info">
							<a href="<?php echo esc_url( $enquiry['product_url'] ); ?>" class="product-title" target="_blank"><?php echo esc_html( $enquiry['product_name'] ); ?></a>
							<div class="product-meta"><strong><?php esc_html_e( 'Product ID:', 'wc-catalog-enquiry' ); ?></strong> #<?php echo esc_html( $enquiry['product_id'] ); ?></div>
							<?php if ( ! empty( $enquiry['variation_details'] ) ) : ?>
								<div class="product-meta"><strong><?php esc_html_e( 'Variation:', 'wc-catalog-enquiry' ); ?></strong> <?php echo esc_html( $enquiry['variation_details'] ); ?></div>
							<?php endif; ?>
						</div>
					</div>

					<div class="section-title"><?php esc_html_e( 'Customer Information', 'wc-catalog-enquiry' ); ?></div>
					<table class="info-table">
						<tr>
							<th><?php esc_html_e( 'Full Name', 'wc-catalog-enquiry' ); ?></th>
							<td><strong><?php echo esc_html( $enquiry['customer_name'] ); ?></strong></td>
						</tr>
						<tr>
							<th><?php esc_html_e( 'Email Address', 'wc-catalog-enquiry' ); ?></th>
							<td><a href="mailto:<?php echo esc_attr( $enquiry['customer_email'] ); ?>"><?php echo esc_html( $enquiry['customer_email'] ); ?></a></td>
						</tr>
						<tr>
							<th><?php esc_html_e( 'Phone Number', 'wc-catalog-enquiry' ); ?></th>
							<td><a href="tel:<?php echo esc_attr( $enquiry['customer_phone'] ); ?>"><?php echo esc_html( $enquiry['customer_phone'] ); ?></a></td>
						</tr>
						<?php if ( ! empty( $enquiry['customer_address'] ) ) : ?>
						<tr>
							<th><?php esc_html_e( 'Address / Location', 'wc-catalog-enquiry' ); ?></th>
							<td><?php echo nl2br( esc_html( $enquiry['customer_address'] ) ); ?></td>
						</tr>
						<?php endif; ?>
						<tr>
							<th><?php esc_html_e( 'IP Address', 'wc-catalog-enquiry' ); ?></th>
							<td><?php echo esc_html( $enquiry['ip_address'] ); ?></td>
						</tr>
					</table>

					<div class="section-title"><?php esc_html_e( 'Customer Message', 'wc-catalog-enquiry' ); ?></div>
					<div class="message-box">
						<?php echo nl2br( esc_html( $enquiry['message'] ) ); ?>
					</div>

					<div style="text-align: center; margin-top: 24px;">
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=wc-catalog-enquiries' ) ); ?>" class="btn-action">
							<?php esc_html_e( 'Manage Enquiries in Dashboard', 'wc-catalog-enquiry' ); ?> &rarr;
						</a>
					</div>
				</div>
				<div class="footer">
					&copy; <?php echo esc_html( gmdate( 'Y' ) ); ?> <?php echo esc_html( $site_title ); ?>. <?php esc_html_e( 'Catalog Mode Enquiry Notification.', 'wc-catalog-enquiry' ); ?>
				</div>
			</div>
		</body>
		</html>
		<?php
		return ob_get_clean();
	}

	/**
	 * Build responsive HTML template for Customer Confirmation.
	 *
	 * @param array      $enquiry Enquiry data.
	 * @param WC_Product $product Product object.
	 * @return string
	 */
	private static function get_customer_email_html( $enquiry, $product ) {
		$settings   = get_option( 'wcce_settings', array() );
		$site_title = get_bloginfo( 'name' );

		$custom_msg = ! empty( $settings['customer_email_message'] )
			? $settings['customer_email_message']
			: sprintf(
				/* translators: 1: Customer Name, 2: Product Name, 3: Site Title */
				__( "Dear {customer_name},\n\nThank you for reaching out to us regarding {product_name}. We have safely received your enquiry and our team will get in touch with you promptly.\n\nWarm regards,\n{site_title}", 'wc-catalog-enquiry' )
			);

		$parsed_message = self::replace_placeholders( $custom_msg, $enquiry, $product );

		ob_start();
		?>
		<!DOCTYPE html>
		<html>
		<head>
			<meta charset="UTF-8">
			<meta name="viewport" content="width=device-width, initial-scale=1.0">
			<title><?php esc_html_e( 'Enquiry Confirmation', 'wc-catalog-enquiry' ); ?></title>
			<style>
				body { margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; background-color: #f8fafc; color: #1e293b; }
				.wrapper { width: 100%; max-width: 600px; margin: 30px auto; background: #ffffff; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 14px rgba(0,0,0,0.06); border: 1px solid #e2e8f0; }
				.header { background: #1e293b; color: #ffffff; padding: 28px 32px; text-align: center; }
				.header h1 { margin: 0; font-size: 20px; font-weight: 600; }
				.content { padding: 32px; line-height: 1.6; font-size: 14px; color: #334155; }
				.summary-card { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 16px; margin: 20px 0; }
				.summary-card h4 { margin: 0 0 6px 0; font-size: 15px; color: #0f172a; }
				.summary-meta { font-size: 13px; color: #64748b; margin: 2px 0; }
				.footer { background: #f8fafc; padding: 20px 32px; text-align: center; font-size: 12px; color: #94a3b8; border-top: 1px solid #e2e8f0; }
			</style>
		</head>
		<body>
			<div class="wrapper">
				<div class="header">
					<h1><?php echo esc_html( $site_title ); ?></h1>
				</div>
				<div class="content">
					<p><?php echo nl2br( esc_html( $parsed_message ) ); ?></p>
					
					<div class="summary-card">
						<h4><?php echo esc_html( $enquiry['product_name'] ); ?></h4>
						<?php if ( ! empty( $enquiry['variation_details'] ) ) : ?>
							<div class="summary-meta"><?php echo esc_html( $enquiry['variation_details'] ); ?></div>
						<?php endif; ?>
					</div>

					<p><?php esc_html_e( 'If you have any urgent questions or updates, simply reply directly to this email.', 'wc-catalog-enquiry' ); ?></p>
				</div>
				<div class="footer">
					&copy; <?php echo esc_html( gmdate( 'Y' ) ); ?> <?php echo esc_html( $site_title ); ?>. <?php esc_html_e( 'All rights reserved.', 'wc-catalog-enquiry' ); ?>
				</div>
			</div>
		</body>
		</html>
		<?php
		return ob_get_clean();
	}
}
