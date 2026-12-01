<?php
/**
 * Plugin Name:       WooCommerce Product ACF Export & Import
 * Plugin URI:        https://example.com/plugins/wc-product-acf-export-import
 * Description:       High-performance CSV export and import for WooCommerce products with full fidelity support for Advanced Custom Fields (ACF / SCF), repeaters, image sideloading, specifications, and native WooCommerce CSV integration.
 * Version:           1.0.0
 * Author:            Chiranjit Das
 * Author URI:        https://example.com
 * Text Domain:       wc-product-acf-export-import
 * Domain Path:       /languages
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * WC requires at least: 5.0
 * WC tested up to:   9.5
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

// Define Plugin Constants.
define( 'WCPAEI_VERSION', '1.0.0' );
define( 'WCPAEI_FILE', __FILE__ );
define( 'WCPAEI_PATH', plugin_dir_path( __FILE__ ) );
define( 'WCPAEI_URL', plugin_dir_url( __FILE__ ) );
define( 'WCPAEI_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Main Plugin Bootstrap Class.
 */
final class WC_Product_ACF_Export_Import {

	/**
	 * Single instance of the class.
	 *
	 * @var WC_Product_ACF_Export_Import|null
	 */
	private static $instance = null;

	/**
	 * Main instance accessor.
	 *
	 * @return WC_Product_ACF_Export_Import
	 */
	public static function get_instance() {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		$this->init_compatibility();
		add_action( 'plugins_loaded', array( $this, 'init' ), 20 );
		register_activation_hook( __FILE__, array( $this, 'activate' ) );
		register_deactivation_hook( __FILE__, array( $this, 'deactivate' ) );
	}

	/**
	 * Declare High-Performance Order Storage (HPOS) and product features compatibility.
	 */
	private function init_compatibility() {
		add_action(
			'before_woocommerce_init',
			function() {
				if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
					\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
				}
			}
		);
	}

	/**
	 * Initialize plugin components after plugins are loaded.
	 */
	public function init() {
		// Verify WooCommerce is active.
		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action( 'admin_notices', array( $this, 'notice_woocommerce_missing' ) );
			return;
		}

		$this->includes();
		$this->init_hooks();
	}

	/**
	 * Include required files.
	 */
	private function includes() {
		require_once WCPAEI_PATH . 'includes/class-wcpaei-acf-handler.php';
		require_once WCPAEI_PATH . 'includes/class-wcpaei-exporter.php';
		require_once WCPAEI_PATH . 'includes/class-wcpaei-importer.php';
		require_once WCPAEI_PATH . 'includes/class-wcpaei-native-wc.php';
		require_once WCPAEI_PATH . 'includes/class-wcpaei-ajax.php';

		if ( is_admin() ) {
			require_once WCPAEI_PATH . 'includes/class-wcpaei-admin.php';
		}
	}

	/**
	 * Initialize runtime hooks.
	 */
	private function init_hooks() {
		// Instantiate AJAX and Native integrations.
		new WCPAEI_Ajax();
		new WCPAEI_Native_WC();

		if ( is_admin() ) {
			new WCPAEI_Admin();
			add_filter( 'plugin_action_links_' . WCPAEI_BASENAME, array( $this, 'add_action_links' ) );
		}
	}

	/**
	 * Add direct action links to plugin row in Plugins table.
	 *
	 * @param array $links Current action links.
	 * @return array
	 */
	public function add_action_links( $links ) {
		$custom_links = array(
			'<a href="' . esc_url( admin_url( 'edit.php?post_type=product&page=wc-product-acf-export-import' ) ) . '">' . esc_html__( 'Export / Import', 'wc-product-acf-export-import' ) . '</a>',
		);
		return array_merge( $custom_links, $links );
	}

	/**
	 * Admin notice if WooCommerce is not active.
	 */
	public function notice_woocommerce_missing() {
		?>
		<div class="notice notice-error is-dismissible">
			<p><?php esc_html_e( 'WooCommerce Product ACF Export & Import requires WooCommerce to be installed and active.', 'wc-product-acf-export-import' ); ?></p>
		</div>
		<?php
	}

	/**
	 * Plugin activation callback.
	 */
	public function activate() {
		// Ensure temporary directory exists and is secured.
		if ( class_exists( 'WCPAEI_Ajax' ) ) {
			WCPAEI_Ajax::get_temp_dir();
		}
	}

	/**
	 * Plugin deactivation callback.
	 */
	public function deactivate() {
		// Cleanup if needed.
	}
}

/**
 * Bootstrap the plugin.
 */
function wc_product_acf_export_import() {
	return WC_Product_ACF_Export_Import::get_instance();
}

wc_product_acf_export_import();

