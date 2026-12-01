<?php
/**
 * Plugin Name:       WooCommerce Catalog Mode & Product Enquiry
 * Plugin URI:        https://example.com/plugins/wc-catalog-enquiry
 * Description:       Converts WooCommerce into a high-performance Catalog Mode store with custom Enquire Now buttons, interactive popup modals, email alerts, and administrative enquiry management.
 * Version:           1.0.0
 * Author:            Chiranjit Das
 * Author URI:        https://example.com
 * Text Domain:       wc-catalog-enquiry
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
define( 'WCCE_VERSION', '1.0.0' );
define( 'WCCE_FILE', __FILE__ );
define( 'WCCE_PATH', plugin_dir_path( __FILE__ ) );
define( 'WCCE_URL', plugin_dir_url( __FILE__ ) );
define( 'WCCE_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Main plugin class bootstrap.
 */
final class WC_Catalog_Enquiry {

	/**
	 * Single instance of the class.
	 *
	 * @var WC_Catalog_Enquiry|null
	 */
	private static $instance = null;

	/**
	 * Main instance accessor.
	 *
	 * @return WC_Catalog_Enquiry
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
		$this->includes();
		$this->init_hooks();
	}

	/**
	 * Include required core files.
	 */
	private function includes() {
		require_once WCCE_PATH . 'includes/class-wcce-activator.php';
		require_once WCCE_PATH . 'includes/class-wcce-deactivator.php';
		require_once WCCE_PATH . 'includes/class-wcce-enquiry-storage.php';
		require_once WCCE_PATH . 'includes/class-wcce-catalog-mode.php';
		require_once WCCE_PATH . 'includes/class-wcce-enquiry-form.php';
		require_once WCCE_PATH . 'includes/class-wcce-ajax.php';
		require_once WCCE_PATH . 'includes/class-wcce-email.php';
		require_once WCCE_PATH . 'includes/class-wcce-export.php';

		if ( is_admin() ) {
			require_once WCCE_PATH . 'includes/class-wcce-admin.php';
		}
	}

	/**
	 * Hook into WordPress and WooCommerce lifecycles.
	 */
	private function init_hooks() {
		register_activation_hook( WCCE_FILE, array( 'WCCE_Activator', 'activate' ) );
		register_deactivation_hook( WCCE_FILE, array( 'WCCE_Deactivator', 'deactivate' ) );

		add_action( 'plugins_loaded', array( $this, 'on_plugins_loaded' ) );
		add_action( 'init', array( $this, 'load_textdomain' ) );
		add_action( 'before_woocommerce_init', array( $this, 'declare_hpos_compatibility' ) );
	}

	/**
	 * Declare WooCommerce High-Performance Order Storage (HPOS) compatibility.
	 */
	public function declare_hpos_compatibility() {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', WCCE_FILE, true );
		}
	}

	/**
	 * Check dependencies and initialize features.
	 */
	public function on_plugins_loaded() {
		// Check if WooCommerce is installed and active.
		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action( 'admin_notices', array( $this, 'woocommerce_missing_notice' ) );
			return;
		}

		// Initialize components.
		WCCE_Catalog_Mode::init();
		WCCE_Enquiry_Form::init();
		WCCE_AJAX::init();
		WCCE_Export::init();

		if ( is_admin() ) {
			WCCE_Admin::init();
		}
	}

	/**
	 * Load plugin textdomain for i18n translations.
	 */
	public function load_textdomain() {
		load_plugin_textdomain( 'wc-catalog-enquiry', false, dirname( WCCE_BASENAME ) . '/languages/' );
	}

	/**
	 * Display admin notice if WooCommerce is inactive.
	 */
	public function woocommerce_missing_notice() {
		?>
		<div class="notice notice-error is-dismissible">
			<p>
				<strong><?php esc_html_e( 'WooCommerce Catalog Mode & Product Enquiry', 'wc-catalog-enquiry' ); ?></strong>
				<?php esc_html_e( 'requires WooCommerce to be installed and activated.', 'wc-catalog-enquiry' ); ?>
			</p>
		</div>
		<?php
	}
}

/**
 * Global helper function to retrieve plugin instance.
 *
 * @return WC_Catalog_Enquiry
 */
function wcce() {
	return WC_Catalog_Enquiry::get_instance();
}

// Launch plugin.
wcce();
