<?php
/**
 * Plugin Name:       Bespoke Gifting Gutenberg Blocks
 * Plugin URI:        https://example.com/bespoke-blocks
 * Description:       Custom Gutenberg Blocks with Advanced Custom Fields (ACF) integration for Bespoke Gifting.
 * Version:           1.0.0
 * Author:            Bespoke Gifting
 * Author URI:        https://example.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       bespoke-blocks
 * Domain Path:       /languages
 *
 * @package           Bespoke_Blocks
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

// Plugin Constants
define( 'BESPOKE_BLOCKS_VERSION', '1.0.0' );
define( 'BESPOKE_BLOCKS_PATH', plugin_dir_path( __FILE__ ) );
define( 'BESPOKE_BLOCKS_URL', plugin_dir_url( __FILE__ ) );

/**
 * Main Bespoke Blocks Class
 */
final class Bespoke_Blocks {

    /**
     * Single instance of the class
     *
     * @var Bespoke_Blocks
     */
    private static $instance = null;

    /**
     * Main Instance.
     */
    public static function instance() {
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
     * Include required files.
     */
    private function includes() {
        require_once BESPOKE_BLOCKS_PATH . 'includes/class-block-registrar.php';
        require_once BESPOKE_BLOCKS_PATH . 'includes/class-acf-fields-loader.php';
        require_once BESPOKE_BLOCKS_PATH . 'includes/class-acf-bootstrap-icons.php';
    }

    /**
     * Initialize WordPress & ACF hooks.
     */
    private function init_hooks() {
        add_action( 'plugins_loaded', array( $this, 'check_dependencies' ) );
        add_filter( 'block_categories_all', array( $this, 'register_block_categories' ), 10, 2 );
        add_action( 'init', array( 'Bespoke_Block_Registrar', 'register_blocks' ), 5 );
    }

    /**
     * Check if ACF Pro / ACF functions are active.
     */
    public function check_dependencies() {
        if ( ! function_exists( 'acf_register_block_type' ) && ! function_exists( 'get_field' ) ) {
            add_action( 'admin_notices', array( $this, 'acf_missing_notice' ) );
        }
    }

    /**
     * Admin notice when ACF is not active.
     */
    public function acf_missing_notice() {
        ?>
        <div class="notice notice-warning is-dismissible">
            <p>
                <strong><?php esc_html_e( 'Bespoke Gifting Blocks:', 'bespoke-blocks' ); ?></strong>
                <?php esc_html_e( 'Advanced Custom Fields (ACF PRO) is required for custom Gutenberg blocks to render fields and options in the editor.', 'bespoke-blocks' ); ?>
            </p>
        </div>
        <?php
    }

    /**
     * Register Custom Gutenberg Block Category.
     *
     * @param array                   $categories Existing block categories.
     * @param WP_Block_Editor_Context $context    Block editor context.
     * @return array Modified block categories.
     */
    public function register_block_categories( $categories, $context ) {
        // Prepend our custom category to top of the block inserter
        array_unshift(
            $categories,
            array(
                'slug'  => 'bespoke-blocks',
                'title' => esc_html__( 'Bespoke Gifting Blocks', 'bespoke-blocks' ),
                'icon'  => 'gift',
            )
        );
        return $categories;
    }
}

/**
 * Initialize Plugin.
 */
function bespoke_blocks_init() {
    return Bespoke_Blocks::instance();
}
bespoke_blocks_init();
