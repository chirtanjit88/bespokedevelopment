<?php
/**
 * Product Importer Engine for WooCommerce with ACF Support
 *
 * @package WC_Product_ACF_Export_Import
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WCPAEI_Importer {

	/**
	 * Detect CSV delimiter from first line of file.
	 *
	 * @param string $file_path Path to file.
	 * @return string Delimiter (',', ';', or "\t").
	 */
	public static function detect_delimiter( $file_path ) {
		$handle = fopen( $file_path, 'r' );
		if ( ! $handle ) {
			return ',';
		}

		$first_line = fgets( $handle );
		fclose( $handle );

		if ( false === $first_line ) {
			return ',';
		}

		$delimiters = array( ',', ';', "\t" );
		$counts     = array();

		foreach ( $delimiters as $delim ) {
			$counts[ $delim ] = substr_count( $first_line, $delim );
		}

		arsort( $counts );
		reset( $counts );
		$best_delim = key( $counts );

		return $counts[ $best_delim ] > 0 ? $best_delim : ',';
	}

	/**
	 * Parse CSV header and preview first few rows for column mapping.
	 *
	 * @param string $file_path Path to CSV.
	 * @param string $delimiter Delimiter or 'auto'.
	 * @param int    $preview_limit Number of preview rows.
	 * @return array
	 */
	public static function inspect_csv( $file_path, $delimiter = 'auto', $preview_limit = 5 ) {
		if ( ! file_exists( $file_path ) || ! is_readable( $file_path ) ) {
			return new WP_Error( 'file_not_found', __( 'File not found or unreadable.', 'wc-product-acf-export-import' ) );
		}

		if ( 'auto' === $delimiter || empty( $delimiter ) ) {
			$delimiter = self::detect_delimiter( $file_path );
		}

		$handle = fopen( $file_path, 'r' );
		if ( ! $handle ) {
			return new WP_Error( 'open_failed', __( 'Could not open CSV file.', 'wc-product-acf-export-import' ) );
		}

		// Read headers (RFC 4180: empty escape char so \" inside JSON doesn't break CSV quoting).
		$headers = fgetcsv( $handle, 0, $delimiter, '"', '' );
		if ( empty( $headers ) || ! is_array( $headers ) ) {
			fclose( $handle );
			return new WP_Error( 'empty_csv', __( 'CSV file is empty or headers could not be read.', 'wc-product-acf-export-import' ) );
		}

		// Strip UTF-8 BOM on first item if present.
		$headers[0] = preg_replace( '/[\xEF\xBB\xBF]/', '', $headers[0] );
		$headers    = array_map( 'trim', $headers );

		$preview_rows = array();
		$row_count    = 0;

		while ( ( $row = fgetcsv( $handle, 0, $delimiter, '"', '' ) ) !== false ) {
			if ( count( $row ) === 1 && null === $row[0] ) {
				continue; // Skip empty line.
			}
			$row_count++;
			if ( count( $preview_rows ) < $preview_limit ) {
				$preview_rows[] = array_map( 'trim', $row );
			}
		}

		fclose( $handle );

		$suggested_mapping = self::suggest_mappings( $headers );

		return array(
			'delimiter'    => $delimiter,
			'headers'      => $headers,
			'preview_rows' => $preview_rows,
			'total_rows'   => $row_count,
			'mapping'      => $suggested_mapping,
		);
	}

	/**
	 * Suggest column mappings based on CSV headers.
	 *
	 * @param array $headers List of CSV header strings.
	 * @return array
	 */
	public static function suggest_mappings( $headers ) {
		$core_cols  = WCPAEI_Exporter::get_core_columns();
		$acf_fields = WCPAEI_ACF_Handler::get_product_fields( false );
		if ( empty( $acf_fields ) ) {
			$acf_fields = WCPAEI_ACF_Handler::get_product_fields( true );
		}

		$mapping = array();

		// Aliases for friendly matching.
		$aliases = array(
			'id'                => array( 'id', 'product id', 'post id', 'item id' ),
			'sku'               => array( 'sku', 'product sku', 'item sku', 'code' ),
			'name'              => array( 'name', 'product name', 'title', 'product title', 'post title' ),
			'slug'              => array( 'slug', 'product slug', 'post name' ),
			'status'            => array( 'status', 'product status', 'post status' ),
			'featured'          => array( 'featured', 'is featured', 'is featured?' ),
			'short_description' => array( 'short description', 'excerpt', 'product short description' ),
			'description'       => array( 'description', 'content', 'product description', 'body' ),
			'regular_price'     => array( 'regular price', 'price', 'regular_price' ),
			'sale_price'        => array( 'sale price', 'sale_price' ),
			'stock_quantity'    => array( 'stock', 'stock quantity', 'quantity', 'qty' ),
			'stock_status'      => array( 'stock status', 'in stock?', 'stock_status' ),
			'categories'        => array( 'categories', 'category', 'product categories', 'product category' ),
			'tags'              => array( 'tags', 'product tags' ),
			'featured_image'    => array( 'featured image', 'image', 'featured_image', 'images' ),
			'gallery_images'    => array( 'gallery images', 'gallery', 'additional images' ),
			'weight'            => array( 'weight' ),
			'length'            => array( 'length' ),
			'width'             => array( 'width' ),
			'height'            => array( 'height' ),
		);

		foreach ( $headers as $index => $header ) {
			$clean = strtolower( trim( $header ) );

			// 1. Check if explicitly prefixed with 'acf:'.
			if ( strpos( $clean, 'acf:' ) === 0 ) {
				$acf_name = substr( trim( $header ), 4 );
				if ( isset( $acf_fields[ $acf_name ] ) ) {
					$mapping[ $index ] = array(
						'type'   => 'acf',
						'target' => $acf_name,
						'label'  => '[ACF] ' . $acf_fields[ $acf_name ]['label'],
					);
					continue;
				}
			}

			// 2. Direct match with ACF field name.
			if ( isset( $acf_fields[ $clean ] ) ) {
				$mapping[ $index ] = array(
					'type'   => 'acf',
					'target' => $clean,
					'label'  => '[ACF] ' . $acf_fields[ $clean ]['label'],
				);
				continue;
			}

			// 3. Match with ACF field label.
			$matched_acf_by_label = false;
			foreach ( $acf_fields as $f_name => $f_def ) {
				if ( strtolower( $f_def['label'] ) === $clean ) {
					$mapping[ $index ] = array(
						'type'   => 'acf',
						'target' => $f_name,
						'label'  => '[ACF] ' . $f_def['label'],
					);
					$matched_acf_by_label = true;
					break;
				}
			}
			if ( $matched_acf_by_label ) {
				continue;
			}

			// 4. Match with Core Columns or Aliases.
			$matched_core = false;
			foreach ( $aliases as $core_key => $alias_list ) {
				if ( in_array( $clean, $alias_list, true ) ) {
					$mapping[ $index ] = array(
						'type'   => 'core',
						'target' => $core_key,
						'label'  => '[WooCommerce] ' . $core_cols[ $core_key ],
					);
					$matched_core = true;
					break;
				}
			}
			if ( $matched_core ) {
				continue;
			}

			// 5. Default to ignore if unrecognised.
			$mapping[ $index ] = array(
				'type'   => 'ignore',
				'target' => '',
				'label'  => __( '-- Do Not Import --', 'wc-product-acf-export-import' ),
			);
		}

		return $mapping;
	}

	/**
	 * Process a batch of rows from a CSV file.
	 *
	 * @param string $file_path Path to uploaded CSV.
	 * @param int    $offset    Starting row offset (0-indexed after header).
	 * @param int    $batch_size Number of rows to process in this chunk.
	 * @param array  $mapping   Column mapping definitions.
	 * @param array  $options   Import configuration options.
	 * @return array
	 */
	public static function process_batch( $file_path, $offset, $batch_size, $mapping, $options ) {
		$delimiter = ! empty( $options['delimiter'] ) && 'auto' !== $options['delimiter']
			? $options['delimiter']
			: self::detect_delimiter( $file_path );

		$handle = fopen( $file_path, 'r' );
		if ( ! $handle ) {
			return array(
				'error' => __( 'Could not open CSV file.', 'wc-product-acf-export-import' ),
			);
		}

		// Skip header (RFC 4180: empty escape char so \" inside JSON doesn't break CSV quoting).
		$header = fgetcsv( $handle, 0, $delimiter, '"', '' );

		// Skip rows up to offset.
		$current_row = 0;
		while ( $current_row < $offset && ( fgetcsv( $handle, 0, $delimiter, '"', '' ) ) !== false ) {
			$current_row++;
		}

		$processed = 0;
		$created   = 0;
		$updated   = 0;
		$skipped   = 0;
		$errors    = 0;
		$logs      = array();

		$acf_fields = WCPAEI_ACF_Handler::get_product_fields( true );

		while ( $processed < $batch_size && ( $row = fgetcsv( $handle, 0, $delimiter, '"', '' ) ) !== false ) {
			if ( count( $row ) === 1 && null === $row[0] ) {
				$current_row++;
				continue; // Skip blank line.
			}

			$row_number = $current_row + 1; // 1-based data row.
			$result = self::import_single_row( $row, $mapping, $options, $acf_fields, $row_number );

			$logs[] = $result;

			switch ( $result['status'] ) {
				case 'created':
					$created++;
					break;
				case 'updated':
					$updated++;
					break;
				case 'skipped':
					$skipped++;
					break;
				case 'error':
					$errors++;
					break;
			}

			$processed++;
			$current_row++;
		}

		// Check if EOF reached.
		$is_finished = feof( $handle );
		fclose( $handle );

		return array(
			'processed'   => $processed,
			'created'     => $created,
			'updated'     => $updated,
			'skipped'     => $skipped,
			'errors'      => $errors,
			'next_offset' => $current_row,
			'is_finished' => $is_finished,
			'logs'        => $logs,
		);
	}

	/**
	 * Import or update a single product row.
	 *
	 * @param array $row        Row cell values.
	 * @param array $mapping    Column mapping array.
	 * @param array $options    Import options.
	 * @param array $acf_fields ACF field definitions.
	 * @param int   $row_number Row index for logging.
	 * @return array Result entry.
	 */
	public static function import_single_row( $row, $mapping, $options, $acf_fields, $row_number ) {
		$core_data = array();
		$acf_data  = array();

		// Parse mapped values.
		foreach ( $mapping as $col_idx => $map_info ) {
			if ( ! isset( $row[ $col_idx ] ) ) {
				continue;
			}
			$raw_val = trim( $row[ $col_idx ] );

			// Normalize string mapping format (e.g. "core:sku" or "acf:overview_heading").
			if ( is_string( $map_info ) ) {
				if ( strpos( $map_info, 'core:' ) === 0 ) {
					$map_info = array(
						'type'   => 'core',
						'target' => substr( $map_info, 5 ),
					);
				} elseif ( strpos( $map_info, 'acf:' ) === 0 ) {
					$map_info = array(
						'type'   => 'acf',
						'target' => substr( $map_info, 4 ),
					);
				} else {
					$map_info = array(
						'type'   => 'ignore',
						'target' => '',
					);
				}
			}

			if ( ! is_array( $map_info ) || empty( $map_info['type'] ) ) {
				continue;
			}

			if ( 'core' === $map_info['type'] && ! empty( $map_info['target'] ) ) {
				$core_data[ $map_info['target'] ] = $raw_val;
			} elseif ( 'acf' === $map_info['type'] && ! empty( $map_info['target'] ) ) {
				$acf_data[ $map_info['target'] ] = $raw_val;
			}
		}

		$match_by       = $options['match_by'] ?? 'sku';
		$update_action  = $options['update_action'] ?? 'update_and_create';
		$download_media = ! empty( $options['download_images'] );

		// 1. Locate existing product.
		$product_id = 0;
		$product    = null;

		if ( 'sku' === $match_by && ! empty( $core_data['sku'] ) ) {
			$product_id = wc_get_product_id_by_sku( $core_data['sku'] );
		} elseif ( 'id' === $match_by && ! empty( $core_data['id'] ) ) {
			$cand_id = (int) $core_data['id'];
			if ( 'product' === get_post_type( $cand_id ) ) {
				$product_id = $cand_id;
			}
		} elseif ( 'name' === $match_by && ! empty( $core_data['name'] ) ) {
			$existing_post = get_page_by_title( $core_data['name'], OBJECT, 'product' );
			if ( $existing_post ) {
				$product_id = $existing_post->ID;
			}
		}

		// Fallback: if SKU match was selected but product wasn't found by SKU, and an ID is present, try ID.
		if ( ! $product_id && ! empty( $core_data['id'] ) && is_numeric( $core_data['id'] ) ) {
			$cand_id = (int) $core_data['id'];
			if ( 'product' === get_post_type( $cand_id ) ) {
				$product_id = $cand_id;
			}
		}

		$is_update = ( $product_id > 0 );

		// Check update actions.
		if ( $is_update && 'create_only' === $update_action ) {
			return array(
				'status'     => 'skipped',
				'row'        => $row_number,
				'product_id' => $product_id,
				'sku'        => $core_data['sku'] ?? '',
				'name'       => $core_data['name'] ?? '',
				'message'    => sprintf( __( 'Row %d: Skipped existing product #%d (mode: create only).', 'wc-product-acf-export-import' ), $row_number, $product_id ),
			);
		}

		if ( ! $is_update && 'update_only' === $update_action ) {
			return array(
				'status'     => 'skipped',
				'row'        => $row_number,
				'product_id' => 0,
				'sku'        => $core_data['sku'] ?? '',
				'name'       => $core_data['name'] ?? '',
				'message'    => sprintf( __( 'Row %d: Skipped non-existing product "%s" (mode: update only).', 'wc-product-acf-export-import' ), $row_number, esc_html( $core_data['name'] ?? 'Unknown' ) ),
			);
		}

		// 2. Instantiate or load Product.
		if ( $is_update ) {
			$product = wc_get_product( $product_id );
			if ( ! $product ) {
				return array(
					'status'     => 'error',
					'row'        => $row_number,
					'product_id' => $product_id,
					'message'    => sprintf( __( 'Row %d: Failed to load WooCommerce product #%d.', 'wc-product-acf-export-import' ), $row_number, $product_id ),
				);
			}
		} else {
			// Require at least a Name or SKU to create a new product.
			if ( empty( $core_data['name'] ) && empty( $core_data['sku'] ) ) {
				return array(
					'status'     => 'error',
					'row'        => $row_number,
					'message'    => sprintf( __( 'Row %d: Skipped. A product Name or SKU is required to create a new product.', 'wc-product-acf-export-import' ), $row_number ),
				);
			}

			$prod_type = ! empty( $core_data['type'] ) ? sanitize_text_field( $core_data['type'] ) : 'simple';
			$classname = WC_Product_Factory::get_product_classname( 0, $prod_type );
			if ( ! class_exists( $classname ) ) {
				$classname = 'WC_Product_Simple';
			}
			$product = new $classname();
			$product->set_status( ! empty( $core_data['status'] ) ? sanitize_text_field( $core_data['status'] ) : 'publish' );
		}

		// 3. Set Core WooCommerce Product attributes.
		if ( isset( $core_data['name'] ) && '' !== $core_data['name'] ) {
			$product->set_name( sanitize_text_field( $core_data['name'] ) );
		}
		if ( isset( $core_data['sku'] ) && '' !== $core_data['sku'] ) {
			try {
				$product->set_sku( sanitize_text_field( $core_data['sku'] ) );
			} catch ( Exception $e ) {
				// SKU might exist on another product.
			}
		}
		if ( isset( $core_data['slug'] ) && '' !== $core_data['slug'] ) {
			$product->set_slug( sanitize_title( $core_data['slug'] ) );
		}
		if ( isset( $core_data['status'] ) && '' !== $core_data['status'] ) {
			$product->set_status( sanitize_text_field( $core_data['status'] ) );
		}
		if ( isset( $core_data['featured'] ) ) {
			$product->set_featured( in_array( strtolower( $core_data['featured'] ), array( '1', 'yes', 'true' ), true ) );
		}
		if ( isset( $core_data['catalog_visibility'] ) && '' !== $core_data['catalog_visibility'] ) {
			$product->set_catalog_visibility( sanitize_text_field( $core_data['catalog_visibility'] ) );
		}
		if ( isset( $core_data['short_description'] ) ) {
			$product->set_short_description( wp_kses_post( $core_data['short_description'] ) );
		}
		if ( isset( $core_data['description'] ) ) {
			$product->set_description( wp_kses_post( $core_data['description'] ) );
		}
		if ( isset( $core_data['regular_price'] ) && '' !== $core_data['regular_price'] ) {
			$product->set_regular_price( sanitize_text_field( $core_data['regular_price'] ) );
		}
		if ( isset( $core_data['sale_price'] ) ) {
			$product->set_sale_price( sanitize_text_field( $core_data['sale_price'] ) );
		}
		if ( isset( $core_data['manage_stock'] ) ) {
			$product->set_manage_stock( in_array( strtolower( $core_data['manage_stock'] ), array( '1', 'yes', 'true' ), true ) );
		}
		if ( isset( $core_data['stock_quantity'] ) && '' !== $core_data['stock_quantity'] ) {
			$product->set_stock_quantity( (int) $core_data['stock_quantity'] );
		}
		if ( isset( $core_data['stock_status'] ) && '' !== $core_data['stock_status'] ) {
			$product->set_stock_status( sanitize_text_field( $core_data['stock_status'] ) );
		}
		if ( isset( $core_data['backorders'] ) && '' !== $core_data['backorders'] ) {
			$product->set_backorders( sanitize_text_field( $core_data['backorders'] ) );
		}
		if ( isset( $core_data['weight'] ) ) {
			$product->set_weight( sanitize_text_field( $core_data['weight'] ) );
		}
		if ( isset( $core_data['length'] ) ) {
			$product->set_length( sanitize_text_field( $core_data['length'] ) );
		}
		if ( isset( $core_data['width'] ) ) {
			$product->set_width( sanitize_text_field( $core_data['width'] ) );
		}
		if ( isset( $core_data['height'] ) ) {
			$product->set_height( sanitize_text_field( $core_data['height'] ) );
		}

		// Categories.
		if ( isset( $core_data['categories'] ) && '' !== $core_data['categories'] ) {
			$cat_names = array_filter( array_map( 'trim', explode( ',', $core_data['categories'] ) ) );
			$cat_ids   = array();
			foreach ( $cat_names as $cname ) {
				$term = get_term_by( 'name', $cname, 'product_cat' );
				if ( $term && ! is_wp_error( $term ) ) {
					$cat_ids[] = $term->term_id;
				} else {
					// Create category if non-existent.
					$new_term = wp_insert_term( $cname, 'product_cat' );
					if ( ! is_wp_error( $new_term ) && isset( $new_term['term_id'] ) ) {
						$cat_ids[] = $new_term['term_id'];
					}
				}
			}
			$product->set_category_ids( $cat_ids );
		}

		// Tags.
		if ( isset( $core_data['tags'] ) && '' !== $core_data['tags'] ) {
			$tag_names = array_filter( array_map( 'trim', explode( ',', $core_data['tags'] ) ) );
			$tag_ids   = array();
			foreach ( $tag_names as $tname ) {
				$term = get_term_by( 'name', $tname, 'product_tag' );
				if ( $term && ! is_wp_error( $term ) ) {
					$tag_ids[] = $term->term_id;
				} else {
					$new_term = wp_insert_term( $tname, 'product_tag' );
					if ( ! is_wp_error( $new_term ) && isset( $new_term['term_id'] ) ) {
						$tag_ids[] = $new_term['term_id'];
					}
				}
			}
			$product->set_tag_ids( $tag_ids );
		}

		// Save product to database to ensure ID is available for attachments and ACF.
		try {
			$saved_id = $product->save();
		} catch ( Exception $e ) {
			return array(
				'status'  => 'error',
				'row'     => $row_number,
				'message' => sprintf( __( 'Row %d: Save error: %s', 'wc-product-acf-export-import' ), $row_number, $e->getMessage() ),
			);
		}

		if ( ! $saved_id ) {
			return array(
				'status'  => 'error',
				'row'     => $row_number,
				'message' => sprintf( __( 'Row %d: Failed to save product to database.', 'wc-product-acf-export-import' ), $row_number ),
			);
		}

		// 4. Handle Featured Image and Gallery Images if provided.
		$re_save_needed = false;
		if ( isset( $core_data['featured_image'] ) && '' !== $core_data['featured_image'] ) {
			$feat_id = WCPAEI_ACF_Handler::resolve_image_id( $core_data['featured_image'], $saved_id, $download_media );
			if ( $feat_id ) {
				$product->set_image_id( $feat_id );
				$re_save_needed = true;
			}
		}

		if ( isset( $core_data['gallery_images'] ) && '' !== $core_data['gallery_images'] ) {
			$g_urls = array_filter( array_map( 'trim', explode( ',', $core_data['gallery_images'] ) ) );
			$g_ids  = array();
			foreach ( $g_urls as $gu ) {
				$aid = WCPAEI_ACF_Handler::resolve_image_id( $gu, $saved_id, $download_media );
				if ( $aid ) {
					$g_ids[] = $aid;
				}
			}
			if ( ! empty( $g_ids ) ) {
				$product->set_gallery_image_ids( $g_ids );
				$re_save_needed = true;
			}
		}

		if ( $re_save_needed ) {
			$product->save();
		}

		// 5. Update ACF Fields.
		$acf_updated_count = 0;
		$updated_fields    = array();

		foreach ( $acf_data as $field_name => $field_val ) {
			if ( isset( $acf_fields[ $field_name ] ) ) {
				$ok = WCPAEI_ACF_Handler::save_field_from_import( $acf_fields[ $field_name ], $field_val, $saved_id, $download_media );
				if ( $ok ) {
					$acf_updated_count++;
					$updated_fields[] = $field_name;
				}
			}
		}

		$status = $is_update ? 'updated' : 'created';
		$action_label = $is_update ? __( 'Updated', 'wc-product-acf-export-import' ) : __( 'Created', 'wc-product-acf-export-import' );

		$msg = sprintf(
			__( 'Row %d: %s product "%s" (ID: #%d, SKU: %s). %d ACF field(s) saved.', 'wc-product-acf-export-import' ),
			$row_number,
			$action_label,
			esc_html( $product->get_name() ),
			$saved_id,
			esc_html( $product->get_sku() ),
			$acf_updated_count
		);

		return array(
			'status'       => $status,
			'row'          => $row_number,
			'product_id'   => $saved_id,
			'sku'          => $product->get_sku(),
			'name'         => $product->get_name(),
			'acf_count'    => $acf_updated_count,
			'acf_fields'   => $updated_fields,
			'message'      => $msg,
		);
	}
}
