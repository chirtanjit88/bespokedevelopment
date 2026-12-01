<?php
/**
 * Block Registration Engine
 *
 * @package Bespoke_Blocks
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

class Bespoke_Block_Registrar {

    /**
     * Scan and register all blocks located in /blocks directory.
     */
    public static function register_blocks() {
        // Ensure register_block_type exists
        if ( ! function_exists( 'register_block_type' ) ) {
            return;
        }

        $blocks_dir = BESPOKE_BLOCKS_PATH . 'blocks';

        if ( ! is_dir( $blocks_dir ) ) {
            return;
        }

        $block_folders = glob( $blocks_dir . '/*', GLOB_ONLYDIR );

        if ( empty( $block_folders ) ) {
            return;
        }

        foreach ( $block_folders as $block_path ) {
            $block_json = $block_path . '/block.json';

            if ( file_exists( $block_json ) ) {
                register_block_type( $block_path );
            }
        }
    }
}
