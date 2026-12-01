<?php
/**
 * Product Exporter Engine for WooCommerce with ACF Support
 *
 * @package WC_Product_ACF_Export_Import
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WCPAEI_Exporter {

	/**
	 * Get standard WooCommerce core product export columns.
	 *
	 * @return array Key => Label
	 */
	public static function get_core_columns() {
		return array(
			'id'                 => __( 'ID', 'wc-product-acf-export-import' ),
			'type'               => __( 'Type', 'wc-product-acf-export-import' ),
			'sku'                => __( 'SKU', 'wc-product-acf-export-import' ),
			'name'               => __( 'Name', 'wc-product-acf-export-import' ),
			'slug'               => __( 'Slug', 'wc-product-acf-export-import' ),
			'status'             => __( 'Status', 'wc-product-acf-export-import' ),
			'featured'           => __( 'Is Featured?', 'wc-product-acf-export-import' ),
			'catalog_visibility' => __( 'Catalog Visibility', 'wc-product-acf-export-import' ),
			'short_description'  => __( 'Short Description', 'wc-product-acf-export-import' ),
			'description'        => __( 'Description', 'wc-product-acf-export-import' ),
			'regular_price'      => __( 'Regular Price', 'wc-product-acf-export-import' ),
			'sale_price'         => __( 'Sale Price', 'wc-product-acf-export-import' ),
			'manage_stock'       => __( 'Manage Stock?', 'wc-product-acf-export-import' ),
			'stock_quantity'     => __( 'Stock Quantity', 'wc-product-acf-export-import' ),
			'stock_status'       => __( 'Stock Status', 'wc-product-acf-export-import' ),
			'backorders'         => __( 'Backorders Allowed', 'wc-product-acf-export-import' ),
			'weight'             => __( 'Weight', 'wc-product-acf-export-import' ),
			'length'             => __( 'Length', 'wc-product-acf-export-import' ),
			'width'              => __( 'Width', 'wc-product-acf-export-import' ),
			'height'             => __( 'Height', 'wc-product-acf-export-import' ),
			'categories'         => __( 'Categories', 'wc-product-acf-export-import' ),
			'tags'               => __( 'Tags', 'wc-product-acf-export-import' ),
			'featured_image'     => __( 'Featured Image', 'wc-product-acf-export-import' ),
			'gallery_images'     => __( 'Gallery Images', 'wc-product-acf-export-import' ),
		);
	}

	/**
	 * Run export and stream/download CSV file.
	 *
	 * @param array $args Export arguments (filters, selected columns, delimiter).
	 */
	public static function export( $args = array() ) {
		// Verify permissions.
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'wc-product-acf-export-import' ) );
		}

		$defaults = array(
			'category'         => '',
			'status'           => 'all',
			'type'             => 'all',
			'stock_status'     => 'all',
			'selected_core'    => array_keys( self::get_core_columns() ),
			'selected_acf'     => array_keys( WCPAEI_ACF_Handler::get_product_fields() ),
			'delimiter'        => ',',
			'include_bom'      => true,
			'limit'            => -1,
			'offset'           => 0,
		);

		$params = wp_parse_args( $args, $defaults );

		// Clean output buffer.
		if ( ob_get_length() ) {
			ob_end_clean();
		}

		$filename = 'products-acf-export-' . gmdate( 'Y-m-d-His' ) . '.csv';

		header( 'Content-Type: text/csv; charset=UTF-8' );
		header( 'Content-Disposition: attachment; filename="' . esc_attr( $filename ) . '"' );
		header( 'Pragma: no-cache' );
		header( 'Expires: 0' );

		$output = fopen( 'php://output', 'w' );

		// Write UTF-8 BOM for Microsoft Excel compatibility.
		if ( ! empty( $params['include_bom'] ) ) {
			fputs( $output, "\xEF\xBB\xBF" );
		}

		// Build Headers.
		$core_cols = self::get_core_columns();
		$headers   = array();

		foreach ( $params['selected_core'] as $col_key ) {
			if ( isset( $core_cols[ $col_key ] ) ) {
				$headers[] = $col_key;
			}
		}

		$acf_fields = WCPAEI_ACF_Handler::get_product_fields( true );
		foreach ( $params['selected_acf'] as $acf_name ) {
			if ( isset( $acf_fields[ $acf_name ] ) ) {
				$headers[] = 'acf:' . $acf_name;
			}
		}

		fputcsv( $output, $headers, $params['delimiter'], '"', '' );

		// Query Products.
		$query_args = array(
			'limit'    => $params['limit'],
			'offset'   => $params['offset'],
			'orderby'  => 'ID',
			'order'    => 'ASC',
			'return'   => 'ids',
			'paginate' => false,
		);

		if ( 'all' !== $params['status'] && ! empty( $params['status'] ) ) {
			$query_args['status'] = $params['status'];
		}

		if ( 'all' !== $params['type'] && ! empty( $params['type'] ) ) {
			$query_args['type'] = $params['type'];
		}

		if ( 'all' !== $params['stock_status'] && ! empty( $params['stock_status'] ) ) {
			$query_args['stock_status'] = $params['stock_status'];
		}

		if ( ! empty( $params['category'] ) && 'all' !== $params['category'] ) {
			$query_args['category'] = array( $params['category'] );
		}

		$product_ids = wc_get_products( $query_args );

		if ( ! empty( $product_ids ) ) {
			foreach ( $product_ids as $pid ) {
				$product = wc_get_product( $pid );
				if ( ! $product ) {
					continue;
				}

				$row = array();

				// Core columns.
				foreach ( $params['selected_core'] as $col_key ) {
					if ( ! isset( $core_cols[ $col_key ] ) ) {
						continue;
					}
					$row[] = self::get_product_core_value( $product, $col_key );
				}

				// ACF columns.
				foreach ( $params['selected_acf'] as $acf_name ) {
					if ( ! isset( $acf_fields[ $acf_name ] ) ) {
						continue;
					}
					$row[] = WCPAEI_ACF_Handler::format_field_for_export( $acf_fields[ $acf_name ], $pid );
				}

				fputcsv( $output, $row, $params['delimiter'], '"', '' );
			}
		}

		fclose( $output );
		exit;
	}

	/**
	 * Extract core WooCommerce value for product.
	 *
	 * @param WC_Product $product WooCommerce product object.
	 * @param string     $col_key Column identifier.
	 * @return string
	 */
	public static function get_product_core_value( $product, $col_key ) {
		switch ( $col_key ) {
			case 'id':
				return (string) $product->get_id();
			case 'type':
				return (string) $product->get_type();
			case 'sku':
				return (string) $product->get_sku();
			case 'name':
				return (string) $product->get_name();
			case 'slug':
				return (string) $product->get_slug();
			case 'status':
				return (string) $product->get_status();
			case 'featured':
				return $product->is_featured() ? '1' : '0';
			case 'catalog_visibility':
				return (string) $product->get_catalog_visibility();
			case 'short_description':
				return (string) $product->get_short_description();
			case 'description':
				return (string) $product->get_description();
			case 'regular_price':
				return (string) $product->get_regular_price();
			case 'sale_price':
				return (string) $product->get_sale_price();
			case 'manage_stock':
				return $product->get_manage_stock() ? '1' : '0';
			case 'stock_quantity':
				return (string) $product->get_stock_quantity();
			case 'stock_status':
				return (string) $product->get_stock_status();
			case 'backorders':
				return (string) $product->get_backorders();
			case 'weight':
				return (string) $product->get_weight();
			case 'length':
				return (string) $product->get_length();
			case 'width':
				return (string) $product->get_width();
			case 'height':
				return (string) $product->get_height();
			case 'categories':
				$cat_ids = $product->get_category_ids();
				$cats = array();
				foreach ( $cat_ids as $cid ) {
					$term = get_term( $cid, 'product_cat' );
					if ( $term && ! is_wp_error( $term ) ) {
						$cats[] = $term->name;
					}
				}
				return implode( ', ', $cats );
			case 'tags':
				$tag_ids = $product->get_tag_ids();
				$tags = array();
				foreach ( $tag_ids as $tid ) {
					$term = get_term( $tid, 'product_tag' );
					if ( $term && ! is_wp_error( $term ) ) {
						$tags[] = $term->name;
					}
				}
				return implode( ', ', $tags );
			case 'featured_image':
				$img_id = $product->get_image_id();
				return $img_id ? (string) wp_get_attachment_url( $img_id ) : '';
			case 'gallery_images':
				$g_ids = $product->get_gallery_image_ids();
				$g_urls = array();
				foreach ( $g_ids as $gid ) {
					$u = wp_get_attachment_url( $gid );
					if ( $u ) {
						$g_urls[] = $u;
					}
				}
				return implode( ', ', $g_urls );
			default:
				return '';
		}
	}

	/**
	 * Generate a downloadable sample CSV template containing core fields and all ACF fields with realistic examples.
	 */
	public static function download_sample_template() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'wc-product-acf-export-import' ) );
		}

		if ( ob_get_length() ) {
			ob_end_clean();
		}

		header( 'Content-Type: text/csv; charset=UTF-8' );
		header( 'Content-Disposition: attachment; filename="sample-wc-product-acf-template.csv"' );
		header( 'Pragma: no-cache' );
		header( 'Expires: 0' );

		$output = fopen( 'php://output', 'w' );
		fputs( $output, "\xEF\xBB\xBF" ); // UTF-8 BOM

		$core_cols  = self::get_core_columns();
		$acf_fields = WCPAEI_ACF_Handler::get_product_fields( false );
		if ( empty( $acf_fields ) ) {
			$acf_fields = WCPAEI_ACF_Handler::get_product_fields( true );
		}

		$headers = array();
		$sample_row = array();

		// Core Columns and sample data.
		$core_samples = array(
			'id'                 => '',
			'type'               => 'simple',
			'sku'                => 'GIFT-SAMPLE-101',
			'name'               => 'Artisanal Celebration Hamper',
			'slug'               => 'artisanal-celebration-hamper',
			'status'             => 'publish',
			'featured'           => '1',
			'catalog_visibility' => 'visible',
			'short_description'  => 'Curated luxury gourmet assortment in a handcrafted keepsake box.',
			'description'        => '<p>Experience the finest blend of handpicked treats and artisanal treats designed to celebrate milestone moments.</p>',
			'regular_price'      => '3500',
			'sale_price'         => '3200',
			'manage_stock'       => '1',
			'stock_quantity'     => '50',
			'stock_status'       => 'instock',
			'backorders'         => 'no',
			'weight'             => '1.5',
			'length'             => '32',
			'width'              => '24',
			'height'             => '10',
			'categories'         => 'Corporate Hampers, Festive Gifts',
			'tags'               => 'Luxury, Corporate, Gourmet',
			'featured_image'     => 'https://images.unsplash.com/photo-1549465220-1a8b9238cd48',
			'gallery_images'     => 'https://images.unsplash.com/photo-1513519245088-0e12902e5a38, https://images.unsplash.com/photo-1512909006721-3d6018887383',
		);

		foreach ( $core_cols as $key => $label ) {
			$headers[] = $key;
			$sample_row[] = $core_samples[ $key ] ?? '';
		}

		// ACF Fields and dynamic sample data.
		foreach ( $acf_fields as $name => $f ) {
			$headers[] = 'acf:' . $name;
			$sample_row[] = self::generate_field_sample_value( $f );
		}

		fputcsv( $output, $headers, ',', '"', '' );
		fputcsv( $output, $sample_row, ',', '"', '' );

		fclose( $output );
		exit;
	}

	/**
	 * Generate sample mock value for an ACF field based on type and subfields.
	 *
	 * @param array $field ACF field definition.
	 * @return string
	 */
	public static function generate_field_sample_value( $field ) {
		$type = $field['type'] ?? 'text';
		$name = $field['name'] ?? '';

		switch ( $type ) {
			case 'text':
				if ( ! empty( $field['default_value'] ) ) {
					return (string) $field['default_value'];
				}
				if ( strpos( $name, 'moq' ) !== false ) {
					return '10 units';
				}
				if ( strpos( $name, 'dimension' ) !== false ) {
					return '32 cm (L) x 25 cm (W) x 8 cm (H)';
				}
				if ( strpos( $name, 'weight' ) !== false ) {
					return 'Approx 1.2 kg';
				}
				return 'Sample ' . ( $field['label'] ?? 'Text' );

			case 'textarea':
				return 'Comprehensive overview details and product highlights crafted for luxury corporate gifting.';

			case 'wysiwyg':
				return '<p>Pan-India express logistics with temperature-controlled protective packaging and white-glove corporate delivery.</p>';

			case 'number':
				return '10';

			case 'true_false':
				return '1';

			case 'image':
				return 'https://images.unsplash.com/photo-1549465220-1a8b9238cd48';

			case 'gallery':
				return 'https://images.unsplash.com/photo-1549465220-1a8b9238cd48, https://images.unsplash.com/photo-1513519245088-0e12902e5a38';

			case 'repeater':
				if ( ! empty( $field['sub_fields'] ) && is_array( $field['sub_fields'] ) ) {
					$sample_item = array();
					foreach ( $field['sub_fields'] as $sub ) {
						$stype = $sub['type'] ?? 'text';
						$sname = $sub['name'];
						if ( 'image' === $stype ) {
							$sample_item[ $sname ] = 'https://images.unsplash.com/photo-1544787219-7f47ccb76574';
						} elseif ( 'wysiwyg' === $stype ) {
							$sample_item[ $sname ] = '<p>Detailed answer or description for this entry.</p>';
						} elseif ( strpos( $sname, 'qty' ) !== false || strpos( $sname, 'quantity' ) !== false ) {
							$sample_item[ $sname ] = '(150g)';
						} elseif ( strpos( $sname, 'title' ) !== false || strpos( $sname, 'item' ) !== false ) {
							$sample_item[ $sname ] = 'Twinings English Breakfast Tea';
						} elseif ( strpos( $sname, 'question' ) !== false ) {
							$sample_item[ $sname ] = 'Can we customize the hamper branding with our logo?';
						} elseif ( strpos( $sname, 'answer' ) !== false ) {
							$sample_item[ $sname ] = 'Yes, custom logo debossing and personalized cards are available for orders over 10 units.';
						} elseif ( strpos( $sname, 'label' ) !== false ) {
							$sample_item[ $sname ] = 'Branding Technique';
						} elseif ( strpos( $sname, 'value' ) !== false ) {
							$sample_item[ $sname ] = 'Gold Foil Debossing';
						} else {
							$sample_item[ $sname ] = 'Artisanal handcrafted selection';
						}
					}
					return wp_json_encode( array( $sample_item ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
				}
				return '[{"feature_text":"Handpicked premium quality gourmet selection"}]';

			case 'select':
			case 'radio':
				if ( ! empty( $field['choices'] ) && is_array( $field['choices'] ) ) {
					$keys = array_keys( $field['choices'] );
					return (string) reset( $keys );
				}
				return 'default';

			case 'checkbox':
				if ( ! empty( $field['choices'] ) && is_array( $field['choices'] ) ) {
					$keys = array_slice( array_keys( $field['choices'] ), 0, 2 );
					return implode( ', ', $keys );
				}
				return 'option1, option2';

			default:
				return 'Sample value';
		}
	}
}
