<?php
/**
 * Enquiry Form and Modal Renderer
 *
 * Renders frontend "Enquire Now" buttons, product enquiry modal dialog,
 * and associated asset enqueueing.
 *
 * @package WCCE
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WCCE_Enquiry_Form {

	/**
	 * Flag to prevent rendering modal multiple times.
	 *
	 * @var bool
	 */
	private static $modal_rendered = false;

	/**
	 * Initialize form hooks and shortcodes.
	 */
	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_action( 'wp_footer', array( __CLASS__, 'render_modal_in_footer' ) );

		// Shortcodes.
		add_shortcode( 'wcce_enquiry_button', array( __CLASS__, 'shortcode_button' ) );
		add_shortcode( 'wcce_enquiry_form', array( __CLASS__, 'shortcode_form' ) );
	}

	/**
	 * Enqueue frontend CSS and JavaScript.
	 */
	public static function enqueue_assets() {
		// Only enqueue on WooCommerce pages, singular products, or if shortcode / product block is present.
		if ( ! is_woocommerce() && ! is_product() && ! is_shop() && ! is_product_category() && ! is_product_tag() ) {
			// Still enqueue if page content has shortcode, product listing block, or products page template.
			global $post;
			$has_custom_listing = is_a( $post, 'WP_Post' ) && (
				( function_exists( 'has_block' ) && has_block( 'bespoke/product-listing', $post ) ) ||
				has_shortcode( $post->post_content, 'wcce_enquiry_button' ) ||
				has_shortcode( $post->post_content, 'wcce_enquiry_form' ) ||
				is_page_template( 'template-products.php' ) ||
				( isset( $post->post_name ) && 'products' === $post->post_name )
			);

			if ( ! $has_custom_listing ) {
				return;
			}
		}

		wp_enqueue_style(
			'wcce-frontend-style',
			WCCE_URL . 'assets/css/frontend.css',
			array(),
			WCCE_VERSION
		);

		wp_enqueue_script(
			'wcce-frontend-script',
			WCCE_URL . 'assets/js/frontend.js',
			array( 'jquery' ),
			WCCE_VERSION,
			true
		);

		$settings     = get_option( 'wcce_settings', array() );
		$enable_popup = isset( $settings['enable_popup'] ) ? $settings['enable_popup'] : 'yes';
		$fallback_url = '';

		if ( 'redirect' === ( isset( $settings['popup_fallback'] ) ? $settings['popup_fallback'] : 'inline' ) ) {
			$page_id = ! empty( $settings['enquiry_page_id'] ) ? absint( $settings['enquiry_page_id'] ) : 0;
			if ( $page_id ) {
				$fallback_url = get_permalink( $page_id );
			}
		}

		wp_localize_script(
			'wcce-frontend-script',
			'wcce_ajax',
			array(
				'ajax_url'     => admin_url( 'admin-ajax.php' ),
				'nonce'        => wp_create_nonce( 'wcce_enquiry_nonce' ),
				'enable_popup' => ( 'yes' === $enable_popup ),
				'fallback_url' => $fallback_url,
				'i18n'         => array(
					'select_variation' => __( 'Please select all product options before inquiring.', 'wc-catalog-enquiry' ),
					'sending'          => __( 'Sending enquiry...', 'wc-catalog-enquiry' ),
					'submit'           => isset( $settings['submit_btn_label'] ) && ! empty( $settings['submit_btn_label'] ) ? $settings['submit_btn_label'] : __( 'Submit Enquiry', 'wc-catalog-enquiry' ),
					'name_required'    => __( 'Please enter your full name.', 'wc-catalog-enquiry' ),
					'email_required'   => __( 'Please enter a valid email address.', 'wc-catalog-enquiry' ),
					'phone_required'   => __( 'Please enter your phone number.', 'wc-catalog-enquiry' ),
					'message_required' => __( 'Please enter your message or question.', 'wc-catalog-enquiry' ),
					'privacy_required' => __( 'You must consent to the privacy policy to submit.', 'wc-catalog-enquiry' ),
					'network_error'    => __( 'A network error occurred. Please check your connection and try again.', 'wc-catalog-enquiry' ),
				),
			)
		);
	}

	/**
	 * Output enquiry button in product loops (shop, category, tags, related).
	 */
	public static function render_loop_enquiry_button() {
		global $product;
		if ( ! $product instanceof WC_Product ) {
			return;
		}

		if ( ! WCCE_Catalog_Mode::is_product_in_catalog_mode( $product ) ) {
			woocommerce_template_loop_add_to_cart();
			return;
		}

		echo self::get_enquiry_button_html( $product, 'loop' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Output enquiry button on single product page.
	 */
	public static function render_single_enquiry_button() {
		global $product;
		if ( ! $product instanceof WC_Product ) {
			return;
		}

		if ( ! WCCE_Catalog_Mode::is_product_in_catalog_mode( $product ) ) {
			return;
		}

		echo self::get_enquiry_button_html( $product, 'single' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Generate HTML markup for the Enquire Now button.
	 *
	 * @param WC_Product $product Product object.
	 * @param string     $context Context ('loop', 'single', 'shortcode').
	 * @return string Button HTML.
	 */
	public static function get_enquiry_button_html( $product, $context = 'loop' ) {
		if ( ! $product instanceof WC_Product ) {
			return '';
		}

		$settings   = get_option( 'wcce_settings', array() );
		$btn_label  = ! empty( $settings['button_label'] ) ? $settings['button_label'] : __( 'Enquire Now', 'wc-catalog-enquiry' );
		$custom_cls = ! empty( $settings['btn_custom_class'] ) ? ' ' . esc_attr( $settings['btn_custom_class'] ) : '';

		$product_id    = $product->get_id();
		$product_title = $product->get_name();
		$product_url   = $product->get_permalink();
		$is_variable   = $product->is_type( 'variable' ) ? '1' : '0';
		$sku           = $product->get_sku();

		// Get product image URL.
		$image_id  = $product->get_image_id();
		$image_url = $image_id ? wp_get_attachment_image_url( $image_id, 'woocommerce_thumbnail' ) : wc_placeholder_img_src();

		// Price string (formatted if visible).
		$price_html = wp_strip_all_tags( $product->get_price_html() );

		$classes = 'button wcce-enquire-btn wcce-context-' . esc_attr( $context ) . $custom_cls;

		$html  = '<div class="wcce-button-wrapper wcce-wrapper-' . esc_attr( $context ) . '">';
		$html .= sprintf(
			'<button type="button" class="%s" data-product-id="%d" data-product-title="%s" data-product-url="%s" data-product-sku="%s" data-product-image="%s" data-product-price="%s" data-is-variable="%s" aria-label="%s">',
			esc_attr( $classes ),
			absint( $product_id ),
			esc_attr( $product_title ),
			esc_url( $product_url ),
			esc_attr( $sku ),
			esc_url( $image_url ),
			esc_attr( $price_html ),
			esc_attr( $is_variable ),
			esc_attr( sprintf( /* translators: %s: product title */ __( 'Enquire about %s', 'wc-catalog-enquiry' ), $product_title ) )
		);
		$html .= '<span class="wcce-btn-icon" aria-hidden="true"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg></span>';
		$html .= '<span class="wcce-btn-text">' . esc_html( $btn_label ) . '</span>';
		$html .= '</button>';
		$html .= '</div>';

		return $html;
	}

	/**
	 * Shortcode to output enquiry button.
	 * [wcce_enquiry_button product_id="123"]
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public static function shortcode_button( $atts ) {
		$atts = shortcode_atts(
			array(
				'product_id' => 0,
			),
			$atts,
			'wcce_enquiry_button'
		);

		$product_id = absint( $atts['product_id'] );
		if ( ! $product_id ) {
			global $product;
			if ( $product instanceof WC_Product ) {
				$product_id = $product->get_id();
			}
		}

		if ( ! $product_id ) {
			return '';
		}

		$product = wc_get_product( $product_id );
		if ( ! $product ) {
			return '';
		}

		return self::get_enquiry_button_html( $product, 'shortcode' );
	}

	/**
	 * Shortcode to render inline enquiry form.
	 * [wcce_enquiry_form product_id="123"]
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public static function shortcode_form( $atts ) {
		$atts = shortcode_atts(
			array(
				'product_id' => 0,
			),
			$atts,
			'wcce_enquiry_form'
		);

		$product_id = absint( $atts['product_id'] );
		$product    = null;

		if ( $product_id ) {
			$product = wc_get_product( $product_id );
		} else {
			global $product;
		}

		ob_start();
		self::render_form_fields( $product, 'inline' );
		return ob_get_clean();
	}

	/**
	 * Render the popup modal markup in the footer once.
	 */
	public static function render_modal_in_footer() {
		if ( self::$modal_rendered ) {
			return;
		}

		$settings = get_option( 'wcce_settings', array() );

		// If popup is strictly disabled and fallback is redirect, modal is not needed.
		if ( isset( $settings['enable_popup'] ) && 'no' === $settings['enable_popup'] && 'redirect' === ( isset( $settings['popup_fallback'] ) ? $settings['popup_fallback'] : '' ) ) {
			return;
		}

		self::$modal_rendered = true;

		$modal_title    = ! empty( $settings['modal_title'] ) ? $settings['modal_title'] : __( 'Product Enquiry', 'wc-catalog-enquiry' );
		$modal_subtitle = ! empty( $settings['modal_subtitle'] ) ? $settings['modal_subtitle'] : __( 'Please complete the form below and our team will contact you.', 'wc-catalog-enquiry' );
		?>
		<div id="wcce-modal-overlay" class="wcce-modal-overlay" role="dialog" aria-modal="true" aria-labelledby="wcce-modal-title" style="display: none;">
			<div class="wcce-modal-backdrop" tabindex="-1"></div>
			
			<div class="wcce-modal-container" role="document">
				<div class="wcce-modal-header">
					<div class="wcce-header-text">
						<span class="wcce-badge-tag"><?php esc_html_e( 'Direct Inquiry', 'wc-catalog-enquiry' ); ?></span>
						<h3 id="wcce-modal-title" class="wcce-modal-title"><?php echo esc_html( $modal_title ); ?></h3>
						<p class="wcce-modal-subtitle"><?php echo esc_html( $modal_subtitle ); ?></p>
					</div>
					<button type="button" class="wcce-modal-close" id="wcce-modal-close" aria-label="<?php esc_attr_e( 'Close dialog', 'wc-catalog-enquiry' ); ?>">
						<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
							<line x1="18" y1="6" x2="6" y2="18"></line>
							<line x1="6" y1="6" x2="18" y2="18"></line>
						</svg>
					</button>
				</div>

				<div class="wcce-modal-body">
					<!-- Active Product Preview Card -->
					<div class="wcce-product-summary-card" id="wcce-modal-product-summary">
						<div class="wcce-product-summary-thumb">
							<img id="wcce-modal-product-img" src="<?php echo esc_url( wc_placeholder_img_src() ); ?>" alt="" />
						</div>
						<div class="wcce-product-summary-details">
							<h4 id="wcce-modal-product-title" class="wcce-product-summary-name"></h4>
							<div class="wcce-product-summary-meta">
								<span id="wcce-modal-product-sku" class="wcce-sku-badge" style="display: none;"></span>
								<span id="wcce-modal-variation-badge" class="wcce-variation-badge" style="display: none;"></span>
							</div>
						</div>
					</div>

					<!-- Form Content -->
					<?php self::render_form_fields( null, 'modal' ); ?>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Render enquiry form input fields.
	 *
	 * @param WC_Product|null $product Optional product.
	 * @param string          $context 'modal' or 'inline'.
	 */
	public static function render_form_fields( $product = null, $context = 'modal' ) {
		$settings        = get_option( 'wcce_settings', array() );
		$require_phone   = ( isset( $settings['require_phone'] ) ? $settings['require_phone'] : 'yes' ) === 'yes';
		$enable_address  = ( isset( $settings['enable_address'] ) ? $settings['enable_address'] : 'yes' ) === 'yes';
		$require_privacy = ( isset( $settings['require_privacy'] ) ? $settings['require_privacy'] : 'no' ) === 'yes';
		$privacy_text    = ! empty( $settings['privacy_text'] ) ? $settings['privacy_text'] : __( 'I agree to the privacy policy and consent to being contacted.', 'wc-catalog-enquiry' );
		$submit_label    = ! empty( $settings['submit_btn_label'] ) ? $settings['submit_btn_label'] : __( 'Submit Enquiry', 'wc-catalog-enquiry' );

		$product_id        = $product instanceof WC_Product ? $product->get_id() : 0;
		$product_name      = $product instanceof WC_Product ? $product->get_name() : '';
		$form_id           = 'wcce-enquiry-form-' . esc_attr( $context );
		?>
		<form id="<?php echo esc_attr( $form_id ); ?>" class="wcce-enquiry-form wcce-form-<?php echo esc_attr( $context ); ?>" method="post" novalidate>
			
			<!-- Security & Context Hidden Fields -->
			<?php wp_nonce_field( 'wcce_enquiry_nonce', 'wcce_nonce' ); ?>
			<input type="hidden" name="action" value="wcce_submit_enquiry" />
			<input type="hidden" name="wcce_product_id" id="<?php echo esc_attr( $context ); ?>-wcce-product-id" value="<?php echo absint( $product_id ); ?>" />
			<input type="hidden" name="wcce_variation_id" id="<?php echo esc_attr( $context ); ?>-wcce-variation-id" value="0" />
			<input type="hidden" name="wcce_variation_details" id="<?php echo esc_attr( $context ); ?>-wcce-variation-details" value="" />
			
			<!-- Anti-Spam Honeypot Field (Hidden for bots) -->
			<div class="wcce-field-honeypot" style="display:none !important; visibility:hidden !important;" aria-hidden="true">
				<label for="<?php echo esc_attr( $context ); ?>-wcce-website"><?php esc_html_e( 'Leave this field blank', 'wc-catalog-enquiry' ); ?></label>
				<input type="text" name="wcce_website" id="<?php echo esc_attr( $context ); ?>-wcce-website" value="" autocomplete="off" tabindex="-1" />
			</div>

			<!-- Form Alerts Container -->
			<div class="wcce-form-notice" style="display: none;" role="alert"></div>

			<!-- Product Name Field (Read-Only) -->
			<div class="wcce-form-group wcce-group-product">
				<label for="<?php echo esc_attr( $context ); ?>-wcce-product-name" class="wcce-label">
					<?php esc_html_e( 'Enquiring For Product', 'wc-catalog-enquiry' ); ?>
				</label>
				<div class="wcce-input-wrapper">
					<input type="text" id="<?php echo esc_attr( $context ); ?>-wcce-product-name" class="wcce-input wcce-input-readonly" value="<?php echo esc_attr( $product_name ); ?>" readonly />
					<span class="wcce-input-icon">
						<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path><line x1="3" y1="6" x2="21" y2="6"></line><path d="M16 10a4 4 0 0 1-8 0"></path></svg>
					</span>
				</div>
			</div>

			<!-- Customer Name & Email (Row) -->
			<div class="wcce-form-row">
				<div class="wcce-form-group">
					<label for="<?php echo esc_attr( $context ); ?>-wcce-customer-name" class="wcce-label">
						<?php esc_html_e( 'Your Name', 'wc-catalog-enquiry' ); ?> <span class="wcce-required">*</span>
					</label>
					<input type="text" name="wcce_customer_name" id="<?php echo esc_attr( $context ); ?>-wcce-customer-name" class="wcce-input" placeholder="<?php esc_attr_e( 'e.g. John Doe', 'wc-catalog-enquiry' ); ?>" required />
				</div>

				<div class="wcce-form-group">
					<label for="<?php echo esc_attr( $context ); ?>-wcce-customer-email" class="wcce-label">
						<?php esc_html_e( 'Email Address', 'wc-catalog-enquiry' ); ?> <span class="wcce-required">*</span>
					</label>
					<input type="email" name="wcce_customer_email" id="<?php echo esc_attr( $context ); ?>-wcce-customer-email" class="wcce-input" placeholder="<?php esc_attr_e( 'name@example.com', 'wc-catalog-enquiry' ); ?>" required />
				</div>
			</div>

			<!-- Phone & Optional Address (Row) -->
			<div class="wcce-form-row">
				<div class="wcce-form-group">
					<label for="<?php echo esc_attr( $context ); ?>-wcce-customer-phone" class="wcce-label">
						<?php esc_html_e( 'Phone Number', 'wc-catalog-enquiry' ); ?> <?php echo $require_phone ? '<span class="wcce-required">*</span>' : ''; ?>
					</label>
					<input type="tel" name="wcce_customer_phone" id="<?php echo esc_attr( $context ); ?>-wcce-customer-phone" class="wcce-input" placeholder="<?php esc_attr_e( '+1 (555) 000-0000', 'wc-catalog-enquiry' ); ?>" <?php echo $require_phone ? 'required' : ''; ?> />
				</div>

				<?php if ( $enable_address ) : ?>
				<div class="wcce-form-group">
					<label for="<?php echo esc_attr( $context ); ?>-wcce-customer-address" class="wcce-label">
						<?php esc_html_e( 'Location / Delivery Address', 'wc-catalog-enquiry' ); ?>
					</label>
					<input type="text" name="wcce_customer_address" id="<?php echo esc_attr( $context ); ?>-wcce-customer-address" class="wcce-input" placeholder="<?php esc_attr_e( 'City, Postal Code, or Address', 'wc-catalog-enquiry' ); ?>" />
				</div>
				<?php endif; ?>
			</div>

			<!-- Customer Message -->
			<div class="wcce-form-group">
				<label for="<?php echo esc_attr( $context ); ?>-wcce-message" class="wcce-label">
					<?php esc_html_e( 'Message / Enquiry Details', 'wc-catalog-enquiry' ); ?> <span class="wcce-required">*</span>
				</label>
				<textarea name="wcce_message" id="<?php echo esc_attr( $context ); ?>-wcce-message" class="wcce-textarea" rows="4" placeholder="<?php esc_attr_e( 'Provide quantity, requirements, timeline, or any questions...', 'wc-catalog-enquiry' ); ?>" required></textarea>
			</div>

			<!-- Privacy Checkbox -->
			<?php if ( $require_privacy ) : ?>
			<div class="wcce-form-group wcce-privacy-group">
				<label class="wcce-checkbox-label">
					<input type="checkbox" name="wcce_privacy_consent" id="<?php echo esc_attr( $context ); ?>-wcce-privacy-consent" value="1" required />
					<span class="wcce-checkbox-text"><?php echo wp_kses_post( $privacy_text ); ?></span>
				</label>
			</div>
			<?php endif; ?>

			<!-- Submit Button & Loader -->
			<div class="wcce-form-footer">
				<button type="submit" class="wcce-submit-btn" id="<?php echo esc_attr( $context ); ?>-wcce-submit-btn">
					<span class="wcce-submit-spinner" style="display: none;" aria-hidden="true">
						<svg class="wcce-spinner-svg" viewBox="0 0 50 50">
							<circle class="wcce-spinner-path" cx="25" cy="25" r="20" fill="none" stroke-width="5"></circle>
						</svg>
					</span>
					<span class="wcce-submit-btn-text"><?php echo esc_html( $submit_label ); ?></span>
				</button>
			</div>
		</form>
		<?php
	}
}
