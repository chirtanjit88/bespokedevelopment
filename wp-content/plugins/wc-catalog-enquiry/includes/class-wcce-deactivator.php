<?php
/**
 * Plugin Deactivator
 *
 * Handles tasks performed when the plugin is deactivated.
 *
 * @package WCCE
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WCCE_Deactivator {

	/**
	 * Run deactivation routines.
	 */
	public static function deactivate() {
		// Clean up any transient locks or temporary caches.
		delete_transient( 'wcce_cache_catalog_categories' );
		flush_rewrite_rules();
	}
}
