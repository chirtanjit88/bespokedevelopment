<?php
/**
 * Admin Settings and Management Controller
 *
 * Registers WooCommerce submenus, manages tabbed settings interface,
 * handles settings sanitization, and provides admin AJAX handlers.
 *
 * @package WCCE
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WCCE_Admin {

	/**
	 * List table instance.
	 *
	 * @var WCCE_Enquiries_List_Table|null
	 */
	private static $list_table = null;

	/**
	 * Initialize admin hooks.
	 */
	public static function init() {
		require_once WCCE_PATH . 'includes/class-wcce-enquiries-list-table.php';

		add_action( 'admin_menu', array( __CLASS__, 'register_admin_menus' ), 60 );
		add_action( 'admin_init', array( __CLASS__, 'save_settings' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );

		// Admin AJAX for quick enquiry status update.
		add_action( 'wp_ajax_wcce_update_enquiry_status', array( __CLASS__, 'ajax_update_status' ) );
	}

	/**
	 * Register menu items under WooCommerce menu.
	 */
	public static function register_admin_menus() {
		// 1. Settings page: WooCommerce -> Catalog Enquiry.
		add_submenu_page(
			'woocommerce',
			__( 'Catalog Enquiry Settings', 'wc-catalog-enquiry' ),
			__( 'Catalog Enquiry', 'wc-catalog-enquiry' ),
			'manage_woocommerce',
			'wc-catalog-enquiry',
			array( __CLASS__, 'render_settings_page' )
		);

		// 2. Enquiries page: WooCommerce -> Product Enquiries.
		$hook = add_submenu_page(
			'woocommerce',
			__( 'Product Enquiries', 'wc-catalog-enquiry' ),
			__( 'Product Enquiries', 'wc-catalog-enquiry' ),
			'manage_woocommerce',
			'wc-catalog-enquiries',
			array( __CLASS__, 'render_enquiries_page' )
		);

		add_action( "load-{$hook}", array( __CLASS__, 'init_list_table' ) );
	}

	/**
	 * Initialize List Table on screen load.
	 */
	public static function init_list_table() {
		self::$list_table = new WCCE_Enquiries_List_Table();
	}

	/**
	 * Enqueue admin styles and scripts.
	 *
	 * @param string $hook Screen hook.
	 */
	public static function enqueue_assets( $hook ) {
		if ( false === strpos( $hook, 'wc-catalog-enquiry' ) && false === strpos( $hook, 'wc-catalog-enquiries' ) ) {
			return;
		}

		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_style( 'wcce-admin-style', WCCE_URL . 'assets/css/admin.css', array(), WCCE_VERSION );

		wp_enqueue_script(
			'wcce-admin-script',
			WCCE_URL . 'assets/js/admin.js',
			array( 'jquery', 'wp-color-picker' ),
			WCCE_VERSION,
			true
		);

		wp_localize_script(
			'wcce-admin-script',
			'wcce_admin_vars',
			array(
				'ajax_url' => admin_url( 'admin-ajax.php' ),
				'nonce'    => wp_create_nonce( 'wcce_admin_nonce' ),
				'i18n'     => array(
					'saved'         => __( 'Status updated successfully.', 'wc-catalog-enquiry' ),
					'error'         => __( 'Failed to update status. Please try again.', 'wc-catalog-enquiry' ),
					'confirm_delete'=> __( 'Are you sure you want to delete this enquiry?', 'wc-catalog-enquiry' ),
				),
			)
		);
	}

	/**
	 * Render settings page.
	 */
	public static function render_settings_page() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Unauthorized access.', 'wc-catalog-enquiry' ) );
		}

		$current_tab = isset( $_GET['tab'] ) ? sanitize_text_field( wp_unslash( $_GET['tab'] ) ) : 'general';
		$settings    = get_option( 'wcce_settings', array() );

		$tabs = array(
			'general'   => __( 'General Settings', 'wc-catalog-enquiry' ),
			'catalog'   => __( 'Catalog Mode', 'wc-catalog-enquiry' ),
			'button'    => __( 'Button Styling', 'wc-catalog-enquiry' ),
			'form'      => __( 'Enquiry Form', 'wc-catalog-enquiry' ),
			'email'     => __( 'Email Notifications', 'wc-catalog-enquiry' ),
			'retention' => __( 'Data & Privacy', 'wc-catalog-enquiry' ),
		);
		?>
		<div class="wrap wcce-admin-wrap">
			<h1 class="wcce-admin-heading">
				<span class="dashicons dashicons-store" style="font-size: 28px; width: 28px; height: 28px; margin-right: 8px;"></span>
				<?php esc_html_e( 'WooCommerce Catalog Mode & Product Enquiry', 'wc-catalog-enquiry' ); ?>
				<span class="wcce-badge-ver">v<?php echo esc_html( WCCE_VERSION ); ?></span>
			</h1>

			<?php if ( isset( $_GET['settings-updated'] ) ) : ?>
				<div class="notice notice-success is-dismissible">
					<p><?php esc_html_e( 'Configuration settings saved successfully.', 'wc-catalog-enquiry' ); ?></p>
				</div>
			<?php endif; ?>

			<nav class="nav-tab-wrapper wcce-nav-tabs">
				<?php foreach ( $tabs as $tab_key => $tab_title ) : ?>
					<a href="<?php echo esc_url( add_query_arg( 'tab', $tab_key, admin_url( 'admin.php?page=wc-catalog-enquiry' ) ) ); ?>" class="nav-tab <?php echo ( $current_tab === $tab_key ) ? 'nav-tab-active' : ''; ?>">
						<?php echo esc_html( $tab_title ); ?>
					</a>
				<?php endforeach; ?>
			</nav>

			<form method="post" action="" class="wcce-settings-form">
				<?php wp_nonce_field( 'wcce_save_settings_nonce', 'wcce_settings_nonce_field' ); ?>
				<input type="hidden" name="wcce_tab" value="<?php echo esc_attr( $current_tab ); ?>" />

				<div class="wcce-tab-content card">
					<?php
					switch ( $current_tab ) {
						case 'catalog':
							self::render_catalog_tab( $settings );
							break;
						case 'button':
							self::render_button_tab( $settings );
							break;
						case 'form':
							self::render_form_tab( $settings );
							break;
						case 'email':
							self::render_email_tab( $settings );
							break;
						case 'retention':
							self::render_retention_tab( $settings );
							break;
						case 'general':
						default:
							self::render_general_tab( $settings );
							break;
					}
					?>
				</div>

				<p class="submit">
					<button type="submit" name="wcce_save_settings" class="button button-primary button-hero">
						<span class="dashicons dashicons-saved" style="vertical-align: middle;"></span>
						<?php esc_html_e( 'Save All Settings', 'wc-catalog-enquiry' ); ?>
					</button>
				</p>
			</form>
		</div>
		<?php
	}

	/**
	 * Tab 1: General Settings.
	 */
	private static function render_general_tab( $settings ) {
		$catalog_enabled = isset( $settings['catalog_mode_enabled'] ) ? $settings['catalog_mode_enabled'] : 'yes';
		$replace_cart    = isset( $settings['replace_cart_with_enquiry'] ) ? $settings['replace_cart_with_enquiry'] : 'yes';
		$btn_label       = isset( $settings['button_label'] ) ? $settings['button_label'] : __( 'Enquire Now', 'wc-catalog-enquiry' );
		$enable_popup    = isset( $settings['enable_popup'] ) ? $settings['enable_popup'] : 'yes';
		$popup_fallback  = isset( $settings['popup_fallback'] ) ? $settings['popup_fallback'] : 'inline';
		$page_id         = isset( $settings['enquiry_page_id'] ) ? absint( $settings['enquiry_page_id'] ) : 0;
		?>
		<table class="form-table">
			<tr>
				<th scope="row"><?php esc_html_e( 'Enable Catalog Mode', 'wc-catalog-enquiry' ); ?></th>
				<td>
					<label class="wcce-switch">
						<input type="checkbox" name="catalog_mode_enabled" value="yes" <?php checked( $catalog_enabled, 'yes' ); ?> />
						<span class="wcce-slider"></span>
					</label>
					<p class="description"><?php esc_html_e( 'Master toggle to convert your WooCommerce store into catalog mode.', 'wc-catalog-enquiry' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Replace Add to Cart Button', 'wc-catalog-enquiry' ); ?></th>
				<td>
					<label class="wcce-switch">
						<input type="checkbox" name="replace_cart_with_enquiry" value="yes" <?php checked( $replace_cart, 'yes' ); ?> />
						<span class="wcce-slider"></span>
					</label>
					<p class="description"><?php esc_html_e( 'Replaces Add to Cart buttons with the Enquire Now button across the store.', 'wc-catalog-enquiry' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Enquiry Button Label', 'wc-catalog-enquiry' ); ?></th>
				<td>
					<input type="text" name="button_label" value="<?php echo esc_attr( $btn_label ); ?>" class="regular-text" />
					<p class="description"><?php esc_html_e( 'Text displayed on the enquiry button (e.g., "Enquire Now", "Request a Quote").', 'wc-catalog-enquiry' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Enable Enquiry Modal Popup', 'wc-catalog-enquiry' ); ?></th>
				<td>
					<label class="wcce-switch">
						<input type="checkbox" name="enable_popup" value="yes" <?php checked( $enable_popup, 'yes' ); ?> />
						<span class="wcce-slider"></span>
					</label>
					<p class="description"><?php esc_html_e( 'When enabled, clicking the enquiry button opens the modern popup modal.', 'wc-catalog-enquiry' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Fallback When Popup Disabled', 'wc-catalog-enquiry' ); ?></th>
				<td>
					<select name="popup_fallback">
						<option value="inline" <?php selected( $popup_fallback, 'inline' ); ?>><?php esc_html_e( 'Display Form Inline (Shortcode)', 'wc-catalog-enquiry' ); ?></option>
						<option value="redirect" <?php selected( $popup_fallback, 'redirect' ); ?>><?php esc_html_e( 'Redirect to Dedicated Page', 'wc-catalog-enquiry' ); ?></option>
					</select>
					<p class="description"><?php esc_html_e( 'Choose what happens when the popup modal is deactivated.', 'wc-catalog-enquiry' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Dedicated Enquiry Page', 'wc-catalog-enquiry' ); ?></th>
				<td>
					<?php
					wp_dropdown_pages(
						array(
							'name'              => 'enquiry_page_id',
							'selected'          => $page_id,
							'show_option_none'  => __( '&mdash; Select Page &mdash;', 'wc-catalog-enquiry' ),
							'option_none_value' => '0',
						)
					);
					?>
					<p class="description"><?php esc_html_e( 'Destination page if redirect fallback is selected above. Place [wcce_enquiry_form] on that page.', 'wc-catalog-enquiry' ); ?></p>
				</td>
			</tr>
		</table>
		<?php
	}

	/**
	 * Tab 2: Catalog Mode Settings.
	 */
	private static function render_catalog_tab( $settings ) {
		$hide_shop      = isset( $settings['hide_cart_button_shop'] ) ? $settings['hide_cart_button_shop'] : 'yes';
		$hide_single    = isset( $settings['hide_cart_button_single'] ) ? $settings['hide_cart_button_single'] : 'yes';
		$hide_prices    = isset( $settings['hide_prices'] ) ? $settings['hide_prices'] : 'no';
		$hide_checkout  = isset( $settings['hide_cart_checkout'] ) ? $settings['hide_cart_checkout'] : 'no';
		$selected_cats  = isset( $settings['apply_to_categories'] ) && is_array( $settings['apply_to_categories'] ) ? array_map( 'absint', $settings['apply_to_categories'] ) : array();
		$excluded_prods = isset( $settings['excluded_products'] ) && is_array( $settings['excluded_products'] ) ? array_map( 'absint', $settings['excluded_products'] ) : array();

		// Fetch all product categories.
		$categories = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => false,
			)
		);
		?>
		<table class="form-table">
			<tr>
				<th scope="row"><?php esc_html_e( 'Hide Cart on Shop & Archives', 'wc-catalog-enquiry' ); ?></th>
				<td>
					<label class="wcce-switch">
						<input type="checkbox" name="hide_cart_button_shop" value="yes" <?php checked( $hide_shop, 'yes' ); ?> />
						<span class="wcce-slider"></span>
					</label>
					<p class="description"><?php esc_html_e( 'Hides Add to Cart buttons on the main shop, category archives, and tag pages.', 'wc-catalog-enquiry' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Hide Cart on Single Product Pages', 'wc-catalog-enquiry' ); ?></th>
				<td>
					<label class="wcce-switch">
						<input type="checkbox" name="hide_cart_button_single" value="yes" <?php checked( $hide_single, 'yes' ); ?> />
						<span class="wcce-slider"></span>
					</label>
					<p class="description"><?php esc_html_e( 'Hides Add to Cart buttons on individual product detail pages.', 'wc-catalog-enquiry' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Hide Product Prices Globally', 'wc-catalog-enquiry' ); ?></th>
				<td>
					<label class="wcce-switch">
						<input type="checkbox" name="hide_prices" value="yes" <?php checked( $hide_prices, 'yes' ); ?> />
						<span class="wcce-slider"></span>
					</label>
					<p class="description"><?php esc_html_e( 'Hides product prices across loops, archives, and single product views.', 'wc-catalog-enquiry' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Hide Cart & Checkout Pages', 'wc-catalog-enquiry' ); ?></th>
				<td>
					<label class="wcce-switch">
						<input type="checkbox" name="hide_cart_checkout" value="yes" <?php checked( $hide_checkout, 'yes' ); ?> />
						<span class="wcce-slider"></span>
					</label>
					<p class="description"><?php esc_html_e( 'Redirects visits to cart and checkout directly back to the store catalog.', 'wc-catalog-enquiry' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Apply to Specific Categories Only', 'wc-catalog-enquiry' ); ?></th>
				<td>
					<div class="wcce-multiselect-box">
						<?php if ( ! empty( $categories ) && ! is_wp_error( $categories ) ) : ?>
							<?php foreach ( $categories as $cat ) : ?>
								<label class="wcce-checkbox-item">
									<input type="checkbox" name="apply_to_categories[]" value="<?php echo esc_attr( $cat->term_id ); ?>" <?php checked( in_array( $cat->term_id, $selected_cats, true ) ); ?> />
									<?php echo esc_html( $cat->name ); ?> (<?php echo esc_html( $cat->count ); ?>)
								</label>
							<?php endforeach; ?>
						<?php else : ?>
							<p><?php esc_html_e( 'No product categories found.', 'wc-catalog-enquiry' ); ?></p>
						<?php endif; ?>
					</div>
					<p class="description"><?php esc_html_e( 'Leave all unchecked to apply Catalog Mode to all store categories.', 'wc-catalog-enquiry' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Exclude Selected Products', 'wc-catalog-enquiry' ); ?></th>
				<td>
					<input type="text" name="excluded_products" value="<?php echo esc_attr( implode( ', ', $excluded_prods ) ); ?>" class="regular-text" placeholder="<?php esc_attr_e( 'e.g. 101, 102, 105', 'wc-catalog-enquiry' ); ?>" />
					<p class="description"><?php esc_html_e( 'Comma-separated list of product IDs that should remain normal purchasable products (excluded from catalog mode).', 'wc-catalog-enquiry' ); ?></p>
				</td>
			</tr>
		</table>
		<?php
	}

	/**
	 * Tab 3: Button Styling.
	 */
	private static function render_button_tab( $settings ) {
		$bg_color      = isset( $settings['btn_bg_color'] ) ? $settings['btn_bg_color'] : '#1e293b';
		$text_color    = isset( $settings['btn_text_color'] ) ? $settings['btn_text_color'] : '#ffffff';
		$hover_bg      = isset( $settings['btn_hover_bg_color'] ) ? $settings['btn_hover_bg_color'] : '#0f172a';
		$hover_text    = isset( $settings['btn_hover_text_color'] ) ? $settings['btn_hover_text_color'] : '#ffffff';
		$border_radius = isset( $settings['btn_border_radius'] ) ? $settings['btn_border_radius'] : 6;
		$custom_class  = isset( $settings['btn_custom_class'] ) ? $settings['btn_custom_class'] : '';
		?>
		<table class="form-table">
			<tr>
				<th scope="row"><?php esc_html_e( 'Button Background Color', 'wc-catalog-enquiry' ); ?></th>
				<td>
					<input type="text" name="btn_bg_color" value="<?php echo esc_attr( $bg_color ); ?>" class="wcce-color-picker" />
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Button Text Color', 'wc-catalog-enquiry' ); ?></th>
				<td>
					<input type="text" name="btn_text_color" value="<?php echo esc_attr( $text_color ); ?>" class="wcce-color-picker" />
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Button Hover Background Color', 'wc-catalog-enquiry' ); ?></th>
				<td>
					<input type="text" name="btn_hover_bg_color" value="<?php echo esc_attr( $hover_bg ); ?>" class="wcce-color-picker" />
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Button Hover Text Color', 'wc-catalog-enquiry' ); ?></th>
				<td>
					<input type="text" name="btn_hover_text_color" value="<?php echo esc_attr( $hover_text ); ?>" class="wcce-color-picker" />
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Border Radius (px)', 'wc-catalog-enquiry' ); ?></th>
				<td>
					<input type="number" name="btn_border_radius" value="<?php echo esc_attr( $border_radius ); ?>" min="0" max="50" class="small-text" /> px
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Custom CSS Classes', 'wc-catalog-enquiry' ); ?></th>
				<td>
					<input type="text" name="btn_custom_class" value="<?php echo esc_attr( $custom_class ); ?>" class="regular-text" placeholder="e.g. custom-enquire-btn shadow-md" />
					<p class="description"><?php esc_html_e( 'Optional additional CSS classes for matching your theme styling.', 'wc-catalog-enquiry' ); ?></p>
				</td>
			</tr>
		</table>
		<?php
	}

	/**
	 * Tab 4: Enquiry Form Settings.
	 */
	private static function render_form_tab( $settings ) {
		$modal_title     = isset( $settings['modal_title'] ) ? $settings['modal_title'] : __( 'Product Enquiry', 'wc-catalog-enquiry' );
		$modal_subtitle  = isset( $settings['modal_subtitle'] ) ? $settings['modal_subtitle'] : __( 'Please complete the form below and our team will contact you.', 'wc-catalog-enquiry' );
		$require_phone   = isset( $settings['require_phone'] ) ? $settings['require_phone'] : 'yes';
		$enable_address  = isset( $settings['enable_address'] ) ? $settings['enable_address'] : 'yes';
		$require_privacy = isset( $settings['require_privacy'] ) ? $settings['require_privacy'] : 'no';
		$privacy_text    = isset( $settings['privacy_text'] ) ? $settings['privacy_text'] : __( 'I agree to the privacy policy and consent to having my enquiry processed.', 'wc-catalog-enquiry' );
		$submit_btn      = isset( $settings['submit_btn_label'] ) ? $settings['submit_btn_label'] : __( 'Submit Enquiry', 'wc-catalog-enquiry' );
		$success_msg     = isset( $settings['success_message'] ) ? $settings['success_message'] : __( 'Thank you! Your enquiry has been submitted successfully. Our team will get back to you shortly.', 'wc-catalog-enquiry' );
		?>
		<table class="form-table">
			<tr>
				<th scope="row"><?php esc_html_e( 'Modal Dialog Heading', 'wc-catalog-enquiry' ); ?></th>
				<td>
					<input type="text" name="modal_title" value="<?php echo esc_attr( $modal_title ); ?>" class="large-text" />
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Modal Dialog Subtitle', 'wc-catalog-enquiry' ); ?></th>
				<td>
					<input type="text" name="modal_subtitle" value="<?php echo esc_attr( $modal_subtitle ); ?>" class="large-text" />
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Require Phone Number', 'wc-catalog-enquiry' ); ?></th>
				<td>
					<label class="wcce-switch">
						<input type="checkbox" name="require_phone" value="yes" <?php checked( $require_phone, 'yes' ); ?> />
						<span class="wcce-slider"></span>
					</label>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Enable Address / Location Field', 'wc-catalog-enquiry' ); ?></th>
				<td>
					<label class="wcce-switch">
						<input type="checkbox" name="enable_address" value="yes" <?php checked( $enable_address, 'yes' ); ?> />
						<span class="wcce-slider"></span>
					</label>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Require Privacy Consent Checkbox', 'wc-catalog-enquiry' ); ?></th>
				<td>
					<label class="wcce-switch">
						<input type="checkbox" name="require_privacy" value="yes" <?php checked( $require_privacy, 'yes' ); ?> />
						<span class="wcce-slider"></span>
					</label>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Privacy Consent Notice Text', 'wc-catalog-enquiry' ); ?></th>
				<td>
					<textarea name="privacy_text" rows="2" class="large-text"><?php echo esc_textarea( $privacy_text ); ?></textarea>
					<p class="description"><?php esc_html_e( 'HTML links allowed, e.g. <a href="/privacy-policy">Privacy Policy</a>.', 'wc-catalog-enquiry' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Submit Button Label', 'wc-catalog-enquiry' ); ?></th>
				<td>
					<input type="text" name="submit_btn_label" value="<?php echo esc_attr( $submit_btn ); ?>" class="regular-text" />
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Submission Success Message', 'wc-catalog-enquiry' ); ?></th>
				<td>
					<textarea name="success_message" rows="3" class="large-text"><?php echo esc_textarea( $success_msg ); ?></textarea>
				</td>
			</tr>
		</table>
		<?php
	}

	/**
	 * Tab 5: Email Notifications.
	 */
	private static function render_email_tab( $settings ) {
		$admin_recipient   = isset( $settings['admin_email_recipient'] ) ? $settings['admin_email_recipient'] : get_option( 'admin_email' );
		$admin_subject     = isset( $settings['admin_email_subject'] ) ? $settings['admin_email_subject'] : 'New Product Enquiry: {product_name} - {customer_name}';
		$sender_name       = isset( $settings['sender_name'] ) ? $settings['sender_name'] : get_bloginfo( 'name' );
		$sender_email      = isset( $settings['sender_email'] ) ? $settings['sender_email'] : get_option( 'admin_email' );
		$customer_confirm  = isset( $settings['customer_confirmation_enable'] ) ? $settings['customer_confirmation_enable'] : 'yes';
		$customer_subject  = isset( $settings['customer_email_subject'] ) ? $settings['customer_email_subject'] : 'We Received Your Product Enquiry: {product_name}';
		$customer_message  = isset( $settings['customer_email_message'] ) ? $settings['customer_email_message'] : "Dear {customer_name},\n\nThank you for reaching out to us. We have received your enquiry regarding {product_name} and our team will review your message promptly.\n\nWarm regards,\n{site_title}";
		?>
		<table class="form-table">
			<tr>
				<th scope="row"><?php esc_html_e( 'Admin Recipient Email', 'wc-catalog-enquiry' ); ?></th>
				<td>
					<input type="email" name="admin_email_recipient" value="<?php echo esc_attr( $admin_recipient ); ?>" class="regular-text" />
					<p class="description"><?php esc_html_e( 'Address where new enquiry notifications are sent.', 'wc-catalog-enquiry' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Admin Email Subject', 'wc-catalog-enquiry' ); ?></th>
				<td>
					<input type="text" name="admin_email_subject" value="<?php echo esc_attr( $admin_subject ); ?>" class="large-text" />
					<p class="description"><?php esc_html_e( 'Tags available: {product_name}, {product_id}, {customer_name}, {enquiry_id}, {site_title}.', 'wc-catalog-enquiry' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Sender (From) Name', 'wc-catalog-enquiry' ); ?></th>
				<td>
					<input type="text" name="sender_name" value="<?php echo esc_attr( $sender_name ); ?>" class="regular-text" />
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Sender (From) Email', 'wc-catalog-enquiry' ); ?></th>
				<td>
					<input type="email" name="sender_email" value="<?php echo esc_attr( $sender_email ); ?>" class="regular-text" />
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Customer Confirmation Email', 'wc-catalog-enquiry' ); ?></th>
				<td>
					<label class="wcce-switch">
						<input type="checkbox" name="customer_confirmation_enable" value="yes" <?php checked( $customer_confirm, 'yes' ); ?> />
						<span class="wcce-slider"></span>
					</label>
					<p class="description"><?php esc_html_e( 'Sends an automated receipt acknowledgement email back to the inquiring customer.', 'wc-catalog-enquiry' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Customer Email Subject', 'wc-catalog-enquiry' ); ?></th>
				<td>
					<input type="text" name="customer_email_subject" value="<?php echo esc_attr( $customer_subject ); ?>" class="large-text" />
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Customer Email Body Message', 'wc-catalog-enquiry' ); ?></th>
				<td>
					<textarea name="customer_email_message" rows="5" class="large-text"><?php echo esc_textarea( $customer_message ); ?></textarea>
					<p class="description"><?php esc_html_e( 'Tags available: {customer_name}, {product_name}, {site_title}.', 'wc-catalog-enquiry' ); ?></p>
				</td>
			</tr>
		</table>
		<?php
	}

	/**
	 * Tab 6: Data Retention & Privacy.
	 */
	private static function render_retention_tab( $settings ) {
		$delete_on_uninstall = isset( $settings['delete_data_on_uninstall'] ) ? $settings['delete_data_on_uninstall'] : 'no';
		$rate_limit_enabled  = isset( $settings['rate_limit_enabled'] ) ? $settings['rate_limit_enabled'] : 'yes';
		$rate_limit_count    = isset( $settings['rate_limit_count'] ) ? $settings['rate_limit_count'] : 5;
		$rate_limit_window   = isset( $settings['rate_limit_window'] ) ? $settings['rate_limit_window'] : 10;
		?>
		<table class="form-table">
			<tr>
				<th scope="row"><?php esc_html_e( 'Delete Data on Plugin Uninstall', 'wc-catalog-enquiry' ); ?></th>
				<td>
					<label class="wcce-switch">
						<input type="checkbox" name="delete_data_on_uninstall" value="yes" <?php checked( $delete_on_uninstall, 'yes' ); ?> />
						<span class="wcce-slider"></span>
					</label>
					<p class="description" style="color: #dc2626;">
						<?php esc_html_e( 'WARNING: If enabled, all customer enquiry records and configuration tables will be permanently deleted upon plugin uninstallation.', 'wc-catalog-enquiry' ); ?>
					</p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Enable Spam Rate Limiting', 'wc-catalog-enquiry' ); ?></th>
				<td>
					<label class="wcce-switch">
						<input type="checkbox" name="rate_limit_enabled" value="yes" <?php checked( $rate_limit_enabled, 'yes' ); ?> />
						<span class="wcce-slider"></span>
					</label>
					<p class="description"><?php esc_html_e( 'Throttles repeated submissions from the same IP address to prevent spam bot flooding.', 'wc-catalog-enquiry' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Maximum Submissions Allowed', 'wc-catalog-enquiry' ); ?></th>
				<td>
					<input type="number" name="rate_limit_count" value="<?php echo esc_attr( $rate_limit_count ); ?>" min="1" max="50" class="small-text" />
					<?php esc_html_e( 'submissions per IP window', 'wc-catalog-enquiry' ); ?>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Rate Limit Window (Minutes)', 'wc-catalog-enquiry' ); ?></th>
				<td>
					<input type="number" name="rate_limit_window" value="<?php echo esc_attr( $rate_limit_window ); ?>" min="1" max="1440" class="small-text" />
					<?php esc_html_e( 'minutes', 'wc-catalog-enquiry' ); ?>
				</td>
			</tr>
		</table>
		<?php
	}

	/**
	 * Save settings form submission with sanitization.
	 */
	public static function save_settings() {
		if ( ! isset( $_POST['wcce_save_settings'] ) ) {
			return;
		}

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Unauthorized access.', 'wc-catalog-enquiry' ) );
		}

		check_admin_referer( 'wcce_save_settings_nonce', 'wcce_settings_nonce_field' );

		$existing = get_option( 'wcce_settings', array() );
		$tab      = isset( $_POST['wcce_tab'] ) ? sanitize_text_field( wp_unslash( $_POST['wcce_tab'] ) ) : 'general';

		switch ( $tab ) {
			case 'general':
				$existing['catalog_mode_enabled']      = isset( $_POST['catalog_mode_enabled'] ) ? 'yes' : 'no';
				$existing['replace_cart_with_enquiry'] = isset( $_POST['replace_cart_with_enquiry'] ) ? 'yes' : 'no';
				$existing['button_label']              = isset( $_POST['button_label'] ) ? sanitize_text_field( wp_unslash( $_POST['button_label'] ) ) : __( 'Enquire Now', 'wc-catalog-enquiry' );
				$existing['enable_popup']              = isset( $_POST['enable_popup'] ) ? 'yes' : 'no';
				$existing['popup_fallback']            = isset( $_POST['popup_fallback'] ) ? sanitize_text_field( wp_unslash( $_POST['popup_fallback'] ) ) : 'inline';
				$existing['enquiry_page_id']           = isset( $_POST['enquiry_page_id'] ) ? absint( $_POST['enquiry_page_id'] ) : 0;
				break;

			case 'catalog':
				$existing['hide_cart_button_shop']   = isset( $_POST['hide_cart_button_shop'] ) ? 'yes' : 'no';
				$existing['hide_cart_button_single'] = isset( $_POST['hide_cart_button_single'] ) ? 'yes' : 'no';
				$existing['hide_prices']             = isset( $_POST['hide_prices'] ) ? 'yes' : 'no';
				$existing['hide_cart_checkout']      = isset( $_POST['hide_cart_checkout'] ) ? 'yes' : 'no';

				$cats = isset( $_POST['apply_to_categories'] ) ? array_map( 'absint', (array) $_POST['apply_to_categories'] ) : array();
				$existing['apply_to_categories'] = array_filter( $cats );

				$raw_excluded = isset( $_POST['excluded_products'] ) ? sanitize_text_field( wp_unslash( $_POST['excluded_products'] ) ) : '';
				if ( ! empty( $raw_excluded ) ) {
					$parts = array_map( 'trim', explode( ',', $raw_excluded ) );
					$existing['excluded_products'] = array_filter( array_map( 'absint', $parts ) );
				} else {
					$existing['excluded_products'] = array();
				}
				break;

			case 'button':
				$existing['btn_bg_color']         = isset( $_POST['btn_bg_color'] ) ? sanitize_hex_color( wp_unslash( $_POST['btn_bg_color'] ) ) : '#1e293b';
				$existing['btn_text_color']       = isset( $_POST['btn_text_color'] ) ? sanitize_hex_color( wp_unslash( $_POST['btn_text_color'] ) ) : '#ffffff';
				$existing['btn_hover_bg_color']   = isset( $_POST['btn_hover_bg_color'] ) ? sanitize_hex_color( wp_unslash( $_POST['btn_hover_bg_color'] ) ) : '#0f172a';
				$existing['btn_hover_text_color'] = isset( $_POST['btn_hover_text_color'] ) ? sanitize_hex_color( wp_unslash( $_POST['btn_hover_text_color'] ) ) : '#ffffff';
				$existing['btn_border_radius']    = isset( $_POST['btn_border_radius'] ) ? absint( $_POST['btn_border_radius'] ) : 6;
				$existing['btn_custom_class']     = isset( $_POST['btn_custom_class'] ) ? sanitize_text_field( wp_unslash( $_POST['btn_custom_class'] ) ) : '';
				break;

			case 'form':
				$existing['modal_title']       = isset( $_POST['modal_title'] ) ? sanitize_text_field( wp_unslash( $_POST['modal_title'] ) ) : '';
				$existing['modal_subtitle']    = isset( $_POST['modal_subtitle'] ) ? sanitize_text_field( wp_unslash( $_POST['modal_subtitle'] ) ) : '';
				$existing['require_phone']     = isset( $_POST['require_phone'] ) ? 'yes' : 'no';
				$existing['enable_address']    = isset( $_POST['enable_address'] ) ? 'yes' : 'no';
				$existing['require_privacy']   = isset( $_POST['require_privacy'] ) ? 'yes' : 'no';
				$existing['privacy_text']      = isset( $_POST['privacy_text'] ) ? wp_kses_post( wp_unslash( $_POST['privacy_text'] ) ) : '';
				$existing['submit_btn_label']  = isset( $_POST['submit_btn_label'] ) ? sanitize_text_field( wp_unslash( $_POST['submit_btn_label'] ) ) : '';
				$existing['success_message']   = isset( $_POST['success_message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['success_message'] ) ) : '';
				break;

			case 'email':
				$existing['admin_email_recipient']        = isset( $_POST['admin_email_recipient'] ) ? sanitize_email( wp_unslash( $_POST['admin_email_recipient'] ) ) : '';
				$existing['admin_email_subject']          = isset( $_POST['admin_email_subject'] ) ? sanitize_text_field( wp_unslash( $_POST['admin_email_subject'] ) ) : '';
				$existing['sender_name']                  = isset( $_POST['sender_name'] ) ? sanitize_text_field( wp_unslash( $_POST['sender_name'] ) ) : '';
				$existing['sender_email']                 = isset( $_POST['sender_email'] ) ? sanitize_email( wp_unslash( $_POST['sender_email'] ) ) : '';
				$existing['customer_confirmation_enable'] = isset( $_POST['customer_confirmation_enable'] ) ? 'yes' : 'no';
				$existing['customer_email_subject']       = isset( $_POST['customer_email_subject'] ) ? sanitize_text_field( wp_unslash( $_POST['customer_email_subject'] ) ) : '';
				$existing['customer_email_message']       = isset( $_POST['customer_email_message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['customer_email_message'] ) ) : '';
				break;

			case 'retention':
				$existing['delete_data_on_uninstall'] = isset( $_POST['delete_data_on_uninstall'] ) ? 'yes' : 'no';
				$existing['rate_limit_enabled']       = isset( $_POST['rate_limit_enabled'] ) ? 'yes' : 'no';
				$existing['rate_limit_count']         = isset( $_POST['rate_limit_count'] ) ? absint( $_POST['rate_limit_count'] ) : 5;
				$existing['rate_limit_window']        = isset( $_POST['rate_limit_window'] ) ? absint( $_POST['rate_limit_window'] ) : 10;
				break;
		}

		update_option( 'wcce_settings', $existing );

		$redirect_url = add_query_arg(
			array(
				'page'             => 'wc-catalog-enquiry',
				'tab'              => $tab,
				'settings-updated' => 'true',
			),
			admin_url( 'admin.php' )
		);

		wp_safe_redirect( $redirect_url );
		exit;
	}

	/**
	 * Render Product Enquiries Management page.
	 */
	public static function render_enquiries_page() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Unauthorized access.', 'wc-catalog-enquiry' ) );
		}

		if ( ! self::$list_table ) {
			self::$list_table = new WCCE_Enquiries_List_Table();
		}

		self::$list_table->prepare_items();
		?>
		<div class="wrap wcce-enquiries-admin-wrap">
			<h1 class="wp-heading-inline">
				<span class="dashicons dashicons-email-alt" style="font-size: 28px; width: 28px; height: 28px; margin-right: 8px;"></span>
				<?php esc_html_e( 'Product Enquiries', 'wc-catalog-enquiry' ); ?>
			</h1>

			<hr class="wp-header-end" />

			<form id="wcce-enquiries-table-form" method="get">
				<input type="hidden" name="page" value="wc-catalog-enquiries" />
				<?php
				self::$list_table->views();
				self::$list_table->search_box( __( 'Search Enquiries', 'wc-catalog-enquiry' ), 'wcce-search' );
				self::$list_table->display();
				?>
			</form>

			<!-- Quick View Modal for Admin -->
			<div id="wcce-admin-modal-overlay" class="wcce-admin-modal-overlay" style="display: none;">
				<div class="wcce-admin-modal-backdrop"></div>
				<div class="wcce-admin-modal-dialog">
					<div class="wcce-admin-modal-header">
						<h3 id="wcce-admin-modal-title"><?php esc_html_e( 'Enquiry Details', 'wc-catalog-enquiry' ); ?></h3>
						<button type="button" class="wcce-admin-modal-close" id="wcce-admin-modal-close">&times;</button>
					</div>
					<div class="wcce-admin-modal-body" id="wcce-admin-modal-content">
						<!-- Injected via JavaScript -->
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Admin AJAX handler to update enquiry status directly.
	 */
	public static function ajax_update_status() {
		check_ajax_referer( 'wcce_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized.', 'wc-catalog-enquiry' ) ), 403 );
		}

		$id     = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		$status = isset( $_POST['status'] ) ? sanitize_text_field( wp_unslash( $_POST['status'] ) ) : '';

		if ( ! $id || empty( $status ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid parameters.', 'wc-catalog-enquiry' ) ) );
		}

		$updated = WCCE_Enquiry_Storage::update_status( $id, $status );

		if ( $updated ) {
			wp_send_json_success( array( 'message' => __( 'Status updated.', 'wc-catalog-enquiry' ) ) );
		} else {
			wp_send_json_error( array( 'message' => __( 'Could not update status.', 'wc-catalog-enquiry' ) ) );
		}
	}
}
