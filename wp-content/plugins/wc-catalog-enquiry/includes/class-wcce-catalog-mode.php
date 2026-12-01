<?php
/**
 * Catalog Mode Logic and Hooks
 *
 * Intercepts WooCommerce buying mechanisms, hides cart buttons and prices,
 * and enforces catalog mode rules.
 *
 * @package WCCE
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WCCE_Catalog_Mode {

	/**
	 * Cached settings.
	 *
	 * @var array
	 */
	private static $settings = null;

	/**
	 * Initialize catalog mode hooks.
	 */
	public static function init() {
		self::$settings = get_option( 'wcce_settings', array() );

		if ( ! self::is_enabled() ) {
			return;
		}

		// Cart and checkout page redirects.
		add_action( 'template_redirect', array( __CLASS__, 'handle_cart_checkout_redirect' ) );

		// Price hiding.
		if ( self::get_setting( 'hide_prices' ) === 'yes' ) {
			add_filter( 'woocommerce_get_price_html', array( __CLASS__, 'filter_price_html' ), 99, 2 );
			add_filter( 'woocommerce_variable_price_html', array( __CLASS__, 'filter_price_html' ), 99, 2 );
			add_filter( 'woocommerce_cart_item_price', array( __CLASS__, 'filter_price_html' ), 99, 2 );
			add_filter( 'woocommerce_cart_item_subtotal', array( __CLASS__, 'filter_price_html' ), 99, 2 );
		}

		// Shop / Archive Loop button modifications.
		if ( self::get_setting( 'hide_cart_button_shop' ) === 'yes' ) {
			add_action( 'wp', array( __CLASS__, 'setup_shop_loop_hooks' ) );
			add_filter( 'woocommerce_loop_add_to_cart_link', array( __CLASS__, 'filter_loop_add_to_cart_link' ), 99, 3 );
		}

		// Single Product page button modifications.
		if ( self::get_setting( 'hide_cart_button_single' ) === 'yes' ) {
			add_action( 'wp', array( __CLASS__, 'setup_single_product_hooks' ) );
		}

		// Prevent direct cart addition via URL or POST if product is in catalog mode.
		add_filter( 'woocommerce_add_to_cart_validation', array( __CLASS__, 'validate_add_to_cart' ), 10, 3 );

		// Custom CSS injection for button styling and cleanup.
		add_action( 'wp_head', array( __CLASS__, 'inject_custom_styles' ), 100 );
	}

	/**
	 * Check if global catalog mode is enabled.
	 *
	 * @return bool
	 */
	public static function is_enabled() {
		return self::get_setting( 'catalog_mode_enabled', 'yes' ) === 'yes';
	}

	/**
	 * Get setting by key with fallback.
	 *
	 * @param string $key     Setting key.
	 * @param mixed  $default Default value.
	 * @return mixed
	 */
	public static function get_setting( $key, $default = '' ) {
		if ( is_null( self::$settings ) ) {
			self::$settings = get_option( 'wcce_settings', array() );
		}
		return isset( self::$settings[ $key ] ) ? self::$settings[ $key ] : $default;
	}

	/**
	 * Check if a specific product is subjected to catalog mode rules.
	 *
	 * @param int|WC_Product $product Product ID or WC_Product object.
	 * @return bool
	 */
	public static function is_product_in_catalog_mode( $product = null ) {
		if ( ! self::is_enabled() ) {
			return false;
		}

		if ( is_numeric( $product ) ) {
			$product = wc_get_product( $product );
		} elseif ( empty( $product ) ) {
			global $product;
		}

		if ( ! $product instanceof WC_Product ) {
			return true;
		}

		$product_id = $product->get_id();

		// Check exclusion list.
		$excluded_products = self::get_setting( 'excluded_products', array() );
		if ( is_array( $excluded_products ) && in_array( (string) $product_id, array_map( 'strval', $excluded_products ), true ) ) {
			return false;
		}

		// Check category inclusion rule.
		$categories = self::get_setting( 'apply_to_categories', array() );
		if ( ! empty( $categories ) && is_array( $categories ) ) {
			$term_ids = array_map( 'absint', $categories );
			if ( ! empty( $term_ids ) ) {
				$in_cat = has_term( $term_ids, 'product_cat', $product_id );
				return (bool) $in_cat;
			}
		}

		return true;
	}

	/**
	 * Redirect Cart and Checkout pages if enabled in settings.
	 */
	public static function handle_cart_checkout_redirect() {
		if ( wp_doing_ajax() || is_admin() ) {
			return;
		}

		if ( self::get_setting( 'hide_cart_checkout' ) !== 'yes' ) {
			return;
		}

		if ( function_exists( 'is_cart' ) && function_exists( 'is_checkout' ) ) {
			if ( is_cart() || is_checkout() ) {
				$shop_url = wc_get_page_permalink( 'shop' );
				if ( ! $shop_url ) {
					$shop_url = home_url( '/' );
				}

				wp_safe_redirect( $shop_url );
				exit;
			}
		}
	}

	/**
	 * Filter price HTML on frontend for catalog products.
	 *
	 * @param string     $price   Original price HTML.
	 * @param WC_Product $product WooCommerce product object.
	 * @return string
	 */
	public static function filter_price_html( $price, $product = null ) {
		if ( is_admin() && ! wp_doing_ajax() ) {
			return $price;
		}

		if ( self::is_product_in_catalog_mode( $product ) ) {
			return '';
		}

		return $price;
	}

	/**
	 * Setup loop hooks for Shop and Archive pages.
	 */
	public static function setup_shop_loop_hooks() {
		if ( is_admin() && ! wp_doing_ajax() ) {
			return;
		}

		// Remove default loop add to cart action.
		remove_action( 'woocommerce_after_shop_loop_item', 'woocommerce_template_loop_add_to_cart', 10 );

		// If enquiry button replacement is enabled, add our enquiry button.
		if ( self::get_setting( 'replace_cart_with_enquiry' ) === 'yes' ) {
			add_action( 'woocommerce_after_shop_loop_item', array( 'WCCE_Enquiry_Form', 'render_loop_enquiry_button' ), 10 );
		}
	}

	/**
	 * Filter loop add-to-cart link to replace with enquiry button or empty string.
	 *
	 * @param string     $link    Original link HTML.
	 * @param WC_Product $product WooCommerce product object.
	 * @param array      $args    Arguments.
	 * @return string
	 */
	public static function filter_loop_add_to_cart_link( $link, $product, $args = array() ) {
		if ( ! self::is_product_in_catalog_mode( $product ) ) {
			return $link;
		}

		if ( self::get_setting( 'replace_cart_with_enquiry' ) === 'yes' ) {
			return WCCE_Enquiry_Form::get_enquiry_button_html( $product );
		}

		return '';
	}

	/**
	 * Setup hooks for single product pages.
	 */
	public static function setup_single_product_hooks() {
		if ( is_admin() && ! wp_doing_ajax() ) {
			return;
		}

		if ( ! is_product() ) {
			return;
		}

		global $post;
		$product_id = $post ? $post->ID : 0;
		if ( ! $product_id || ! self::is_product_in_catalog_mode( $product_id ) ) {
			return;
		}

		$product = wc_get_product( $product_id );
		if ( ! $product ) {
			return;
		}

		if ( $product->is_type( 'variable' ) ) {
			// For variable products: keep attribute selectors, replace the variation add-to-cart button.
			remove_action( 'woocommerce_single_variation', 'woocommerce_single_variation_add_to_cart_button', 20 );

			if ( self::get_setting( 'replace_cart_with_enquiry' ) === 'yes' ) {
				add_action( 'woocommerce_single_variation', array( 'WCCE_Enquiry_Form', 'render_single_enquiry_button' ), 20 );
			}
		} else {
			// For simple and other product types:
			remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_add_to_cart', 30 );

			if ( self::get_setting( 'replace_cart_with_enquiry' ) === 'yes' ) {
				add_action( 'woocommerce_single_product_summary', array( 'WCCE_Enquiry_Form', 'render_single_enquiry_button' ), 30 );
			}
		}
	}

	/**
	 * Prevent direct add to cart validation for catalog products.
	 *
	 * @param bool $passed     Validation status.
	 * @param int  $product_id Product ID.
	 * @param int  $quantity   Quantity.
	 * @return bool
	 */
	public static function validate_add_to_cart( $passed, $product_id, $quantity ) {
		if ( self::is_product_in_catalog_mode( $product_id ) ) {
			wc_add_notice(
				__( 'Direct purchases are currently disabled for this product. Please use the Enquire Now option.', 'wc-catalog-enquiry' ),
				'error'
			);
			return false;
		}
		return $passed;
	}

	/**
	 * Inject dynamic CSS variables and fallback styles into page header.
	 */
	public static function inject_custom_styles() {
		$bg_color       = sanitize_hex_color( self::get_setting( 'btn_bg_color', '#1e293b' ) );
		$text_color     = sanitize_hex_color( self::get_setting( 'btn_text_color', '#ffffff' ) );
		$hover_bg       = sanitize_hex_color( self::get_setting( 'btn_hover_bg_color', '#0f172a' ) );
		$hover_text     = sanitize_hex_color( self::get_setting( 'btn_hover_text_color', '#ffffff' ) );
		$border_radius  = absint( self::get_setting( 'btn_border_radius', 6 ) );
		$hide_cart_shop = self::get_setting( 'hide_cart_button_shop' ) === 'yes';
		$hide_cart_sngl = self::get_setting( 'hide_cart_button_single' ) === 'yes';
		$hide_prices    = self::get_setting( 'hide_prices' ) === 'yes';

		?>
		<style id="wcce-custom-styles">
			:root {
				--wcce-btn-bg: <?php echo esc_attr( $bg_color ); ?>;
				--wcce-btn-text: <?php echo esc_attr( $text_color ); ?>;
				--wcce-btn-hover-bg: <?php echo esc_attr( $hover_bg ); ?>;
				--wcce-btn-hover-text: <?php echo esc_attr( $hover_text ); ?>;
				--wcce-btn-radius: <?php echo esc_attr( $border_radius ); ?>px;
			}
			<?php if ( $hide_cart_shop ) : ?>
			.woocommerce ul.products li.product .add_to_cart_button:not(.wcce-enquire-btn) {
				display: none !important;
			}
			<?php endif; ?>
			<?php if ( $hide_cart_sngl ) : ?>
			.single-product form.cart .single_add_to_cart_button:not(.wcce-enquire-btn),
			.single-product form.cart .quantity {
				display: none !important;
			}
			<?php endif; ?>
			<?php if ( $hide_prices ) : ?>
			.wcce-catalog-product .price,
			.single-product .summary .price {
				display: none !important;
			}
			<?php endif; ?>
		</style>
		<?php
	}
}
