<?php
/**
 * ACF Icon Picker - Bootstrap Icons Extension
 *
 * Adds Bootstrap Icons to ACF's native Icon Picker field type.
 *
 * @package Bespoke_Blocks
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

class Bespoke_ACF_Bootstrap_Icons {

    /**
     * Cached icons array.
     *
     * @var array
     */
    private static $icons_cache = null;

    /**
     * Constructor.
     */
    public function __construct() {
        // Register Bootstrap Icons tab in ACF Icon Picker
        add_filter( 'acf/fields/icon_picker/tabs', array( $this, 'register_tab' ) );

        // Provide Bootstrap Icons list for the tab
        add_filter( 'acf/fields/icon_picker/bi/icons', array( $this, 'get_icons' ) );
        add_filter( 'acf/fields/icon_picker/bootstrap_icons/icons', array( $this, 'get_icons' ) );

        // Enqueue Bootstrap Icons stylesheet in WP Admin & Gutenberg Editor
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
        add_action( 'enqueue_block_editor_assets', array( $this, 'enqueue_admin_assets' ) );
    }

    /**
     * Register 'bi' tab in ACF Icon Picker tabs list.
     *
     * @param array $tabs Available tabs.
     * @return array
     */
    public function register_tab( $tabs ) {
        $tabs['bi'] = esc_html__( 'Bootstrap Icons', 'bespoke-blocks' );
        return $tabs;
    }

    /**
     * Return list of Bootstrap Icons formatted for ACF Icon Picker.
     *
     * @param array $icons Existing icons.
     * @return array
     */
    public function get_icons( $icons ) {
        if ( null !== self::$icons_cache ) {
            return self::$icons_cache;
        }

        $json_file = BESPOKE_BLOCKS_PATH . 'assets/bootstrap-icons.json';

        if ( file_exists( $json_file ) ) {
            $data = json_decode( file_get_contents( $json_file ), true );
            if ( is_array( $data ) && ! empty( $data ) ) {
                self::$icons_cache = $data;
                return self::$icons_cache;
            }
        }

        return $icons;
    }

    /**
     * Enqueue Bootstrap Icons and picker styling for WordPress Admin.
     */
    public function enqueue_admin_assets() {
        // Enqueue Bootstrap Icons CSS in admin
        wp_enqueue_style(
            'bootstrap-icons-admin',
            'https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css',
            array(),
            '1.11.3'
        );

        // Styling for ACF Icon Picker grid and preview
        $custom_css = "
            .acf-field-icon-picker .acf-icon-list .bi.acf-icon-picker-list-icon,
            .acf-field-icon-picker .acf-icon-list .bootstrap_icons.acf-icon-picker-list-icon {
                font-family: 'bootstrap-icons' !important;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 18px;
                color: #2c3338;
            }
            .acf-field-icon-picker .acf-icon-list .bi.acf-icon-picker-list-icon::before,
            .acf-field-icon-picker .acf-icon-list .bootstrap_icons.acf-icon-picker-list-icon::before {
                font-family: 'bootstrap-icons' !important;
                font-style: normal;
                line-height: 1;
                vertical-align: middle;
            }
            .acf-field-icon-picker .acf-icon-list .bi.acf-icon-picker-list-icon:hover {
                color: #2271b1;
            }
        ";

        wp_add_inline_style( 'bootstrap-icons-admin', $custom_css );
    }
}

new Bespoke_ACF_Bootstrap_Icons();
