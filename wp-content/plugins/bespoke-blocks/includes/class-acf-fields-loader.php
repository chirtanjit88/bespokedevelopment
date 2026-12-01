<?php
/**
 * ACF Fields & JSON Synchronization Loader
 *
 * @package Bespoke_Blocks
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

class Bespoke_ACF_Fields_Loader {

    /**
     * Constructor
     */
    public function __construct() {
        // ACF JSON Save Point
        add_filter( 'acf/settings/save_json', array( $this, 'set_acf_json_save_point' ) );

        // ACF JSON Load Point
        add_filter( 'acf/settings/load_json', array( $this, 'add_acf_json_load_point' ) );
    }

    /**
     * Save ACF Field Groups as JSON inside the plugin
     *
     * @param string $path Default save path.
     * @return string Modified save path.
     */
    public function set_acf_json_save_point( $path ) {
        $plugin_json_path = BESPOKE_BLOCKS_PATH . 'acf-json';
        if ( is_dir( $plugin_json_path ) ) {
            return $plugin_json_path;
        }
        return $path;
    }

    /**
     * Add plugin's acf-json directory to load points.
     *
     * @param array $paths Default load paths.
     * @return array Modified load paths.
     */
    public function add_acf_json_load_point( $paths ) {
        $plugin_json_path = BESPOKE_BLOCKS_PATH . 'acf-json';
        if ( is_dir( $plugin_json_path ) ) {
            $paths[] = $plugin_json_path;
        }
        return $paths;
    }
}

new Bespoke_ACF_Fields_Loader();
