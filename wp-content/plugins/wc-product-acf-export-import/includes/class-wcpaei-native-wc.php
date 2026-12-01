<?php
/**
 * Native WooCommerce CSV Exporter and Importer Integration
 *
 * Hooks into WooCommerce's default Tools/Products Export & Import workflows
 * so ACF fields are seamlessly available in standard WooCommerce exports/imports as well.
 *
 * @package WC_Product_ACF_Export_Import
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WCPAEI_Native_WC {

	/**
	 * Constructor. Registers hooks.
	 */
	public function __construct() {
		// Native Exporter hooks.
		add_filter( 'woocommerce_product_export_column_names', array( $this, 'register_export_columns' ), 20 );
		add_filter( 'woocommerce_product_export_product_default_columns', array( $this, 'register_default_export_columns' ), 20 );
		add_filter( 'woocommerce_product_export_row_data', array( $this, 'filter_export_row_data' ), 20, 3 );

		// Native Importer hooks.
		add_filter( 'woocommerce_csv_product_post_columns', array( $this, 'register_importer_columns' ), 20 );
		add_action( 'woocommerce_product_import_inserted_product_object', array( $this, 'handle_native_import_save' ), 20, 2 );
	}

	/**
	 * Helper to get active product fields.
	 *
	 * @return array
	 */
	private function get_fields() {
		$fields = WCPAEI_ACF_Handler::get_product_fields( false );
		return ! empty( $fields ) ? $fields : WCPAEI_ACF_Handler::get_product_fields( true );
	}

	/**
	 * Add ACF columns to WooCommerce's native CSV Exporter column list.
	 *
	 * @param array $columns Existing columns.
	 * @return array
	 */
	public function register_export_columns( $columns ) {
		$acf_fields = $this->get_fields();
		foreach ( $acf_fields as $name => $field ) {
			$col_key = 'wcpaei_acf_' . $name;
			$columns[ $col_key ] = sprintf( __( 'ACF: %s (%s)', 'wc-product-acf-export-import' ), $field['label'], $name );
		}
		return $columns;
	}

	/**
	 * Set whether ACF columns are checked by default in native exporter.
	 *
	 * @param array $columns Default columns.
	 * @return array
	 */
	public function register_default_export_columns( $columns ) {
		$acf_fields = $this->get_fields();
		foreach ( $acf_fields as $name => $field ) {
			$col_key = 'wcpaei_acf_' . $name;
			$columns[ $col_key ] = sprintf( __( 'ACF: %s (%s)', 'wc-product-acf-export-import' ), $field['label'], $name );
		}
		return $columns;
	}

	/**
	 * Populate ACF values in WooCommerce native export row.
	 *
	 * @param array      $row      Row data.
	 * @param WC_Product $product  Product object.
	 * @param object     $exporter Exporter instance.
	 * @return array
	 */
	public function filter_export_row_data( $row, $product, $exporter ) {
		$acf_fields = $this->get_fields();
		$product_id = $product->get_id();

		foreach ( $acf_fields as $name => $field ) {
			$col_key = 'wcpaei_acf_' . $name;
			$row[ $col_key ] = WCPAEI_ACF_Handler::format_field_for_export( $field, $product_id );
		}

		return $row;
	}

	/**
	 * Add ACF columns to WooCommerce's native CSV Importer column mapping options.
	 *
	 * @param array $columns Importer columns.
	 * @return array
	 */
	public function register_importer_columns( $columns ) {
		$acf_fields = $this->get_fields();
		foreach ( $acf_fields as $name => $field ) {
			$col_key = 'wcpaei_acf_' . $name;
			$columns[ $col_key ] = sprintf( __( 'ACF: %s (%s)', 'wc-product-acf-export-import' ), $field['label'], $name );
		}
		return $columns;
	}

	/**
	 * Save ACF fields when a product is created or updated through WooCommerce native CSV Importer.
	 *
	 * @param WC_Product $product Saved product.
	 * @param array      $data    Row data passed from importer.
	 */
	public function handle_native_import_save( $product, $data ) {
		if ( ! $product || ! is_a( $product, 'WC_Product' ) ) {
			return;
		}

		$product_id = $product->get_id();
		$acf_fields = WCPAEI_ACF_Handler::get_product_fields( true );

		foreach ( $data as $key => $val ) {
			$field_name = '';

			if ( strpos( $key, 'wcpaei_acf_' ) === 0 ) {
				$field_name = substr( $key, 11 );
			} elseif ( strpos( $key, 'acf:' ) === 0 ) {
				$field_name = substr( $key, 4 );
			} elseif ( isset( $acf_fields[ $key ] ) ) {
				$field_name = $key;
			}

			if ( ! empty( $field_name ) && isset( $acf_fields[ $field_name ] ) ) {
				WCPAEI_ACF_Handler::save_field_from_import( $acf_fields[ $field_name ], $val, $product_id, true );
			}
		}
	}
}
