<?php
/**
 * ACF / SCF Field Handler for WooCommerce Product Export & Import
 *
 * Handles discovery, formatting, parsing, image resolution, and saving of ACF fields.
 *
 * @package WC_Product_ACF_Export_Import
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WCPAEI_ACF_Handler {

	/**
	 * Check if ACF or Secure Custom Fields is active.
	 *
	 * @return bool
	 */
	public static function is_acf_active() {
		return function_exists( 'acf_get_field_groups' ) || function_exists( 'get_field' );
	}

	/**
	 * Get all ACF field groups assigned to the 'product' post type.
	 *
	 * @param bool $all_groups If true, returns all field groups regardless of location.
	 * @return array
	 */
	public static function get_product_field_groups( $all_groups = false ) {
		if ( ! self::is_acf_active() ) {
			return array();
		}

		if ( $all_groups ) {
			return function_exists( 'acf_get_field_groups' ) ? acf_get_field_groups() : array();
		}

		$product_groups = array();

		if ( function_exists( 'acf_get_field_groups' ) ) {
			// First, try ACF's built-in location filter.
			$filtered = acf_get_field_groups( array( 'post_type' => 'product' ) );
			if ( ! empty( $filtered ) ) {
				foreach ( $filtered as $g ) {
					$product_groups[ $g['key'] ] = $g;
				}
			}

			// Also inspect all groups to catch any custom or JSON-based location rules.
			$all = acf_get_field_groups();
			if ( ! empty( $all ) ) {
				foreach ( $all as $group ) {
					if ( isset( $product_groups[ $group['key'] ] ) ) {
						continue;
					}

					if ( empty( $group['location'] ) || ! is_array( $group['location'] ) ) {
						continue;
					}

					foreach ( $group['location'] as $rule_group ) {
						if ( ! is_array( $rule_group ) ) {
							continue;
						}
						foreach ( $rule_group as $rule ) {
							if ( isset( $rule['param'], $rule['operator'], $rule['value'] ) ) {
								if ( 'post_type' === $rule['param'] && '==' === $rule['operator'] && 'product' === $rule['value'] ) {
									$product_groups[ $group['key'] ] = $group;
									break 2;
								}
							}
						}
					}
				}
			}
		}

		return array_values( $product_groups );
	}

	/**
	 * Retrieve all individual ACF fields applicable to products.
	 * Flattens groups, ignoring non-data presentation fields (tab, accordion, message).
	 *
	 * @param bool $include_all_groups Whether to check all groups.
	 * @return array Keyed by field name (or field key if no name).
	 */
	public static function get_product_fields( $include_all_groups = false ) {
		if ( ! self::is_acf_active() ) {
			return array();
		}

		$groups = self::get_product_field_groups( $include_all_groups );
		if ( empty( $groups ) && ! $include_all_groups ) {
			// Fallback to all groups if no group was strictly assigned to 'product'.
			$groups = self::get_product_field_groups( true );
		}

		$fields_map = array();

		$ignored_types = array( 'tab', 'accordion', 'message', 'endpoint' );

		foreach ( $groups as $group ) {
			$group_fields = function_exists( 'acf_get_fields' ) ? acf_get_fields( $group['key'] ) : array();
			if ( empty( $group_fields ) && ! empty( $group['fields'] ) ) {
				$group_fields = $group['fields'];
			}

			if ( empty( $group_fields ) || ! is_array( $group_fields ) ) {
				continue;
			}

			foreach ( $group_fields as $field ) {
				if ( in_array( $field['type'], $ignored_types, true ) ) {
					continue;
				}

				if ( empty( $field['name'] ) ) {
					continue;
				}

				$field['group_title'] = $group['title'];
				$field['group_key']   = $group['key'];

				$fields_map[ $field['name'] ] = $field;
			}
		}

		return $fields_map;
	}

	/**
	 * Format an ACF field value into a clean, portable string for CSV export.
	 *
	 * @param array $field      ACF field definition.
	 * @param int   $product_id WooCommerce product post ID.
	 * @return string Formatted CSV cell value.
	 */
	public static function format_field_for_export( $field, $product_id ) {
		if ( ! self::is_acf_active() ) {
			return '';
		}

		$field_name = $field['name'];
		$field_type = $field['type'] ?? 'text';

		// Get unformatted raw value first to inspect data structure accurately.
		$raw_value = get_field( $field_name, $product_id, false );

		if ( null === $raw_value || false === $raw_value || '' === $raw_value ) {
			return '';
		}

		switch ( $field_type ) {
			case 'text':
			case 'textarea':
			case 'wysiwyg':
			case 'number':
			case 'range':
			case 'email':
			case 'url':
			case 'password':
			case 'oembed':
			case 'color_picker':
			case 'date_picker':
			case 'date_time_picker':
			case 'time_picker':
				return is_scalar( $raw_value ) ? (string) $raw_value : wp_json_encode( $raw_value );

			case 'true_false':
				return ! empty( $raw_value ) ? '1' : '0';

			case 'image':
			case 'file':
				if ( is_numeric( $raw_value ) ) {
					$url = wp_get_attachment_url( (int) $raw_value );
					return $url ? $url : (string) $raw_value;
				}
				if ( is_array( $raw_value ) && ! empty( $raw_value['url'] ) ) {
					return $raw_value['url'];
				}
				return is_string( $raw_value ) ? $raw_value : '';

			case 'gallery':
				if ( is_array( $raw_value ) ) {
					$urls = array();
					foreach ( $raw_value as $item ) {
						if ( is_numeric( $item ) ) {
							$u = wp_get_attachment_url( (int) $item );
							if ( $u ) {
								$urls[] = $u;
							}
						} elseif ( is_array( $item ) && ! empty( $item['url'] ) ) {
							$urls[] = $item['url'];
						} elseif ( is_string( $item ) ) {
							$urls[] = $item;
						}
					}
					return implode( ', ', $urls );
				}
				return '';

			case 'select':
			case 'radio':
			case 'button_group':
				if ( is_array( $raw_value ) ) {
					return implode( ', ', $raw_value );
				}
				return (string) $raw_value;

			case 'checkbox':
				if ( is_array( $raw_value ) ) {
					return implode( ', ', $raw_value );
				}
				return (string) $raw_value;

			case 'repeater':
				// Use formatted value to resolve subfield names cleanly.
				$rows = get_field( $field_name, $product_id, true );
				if ( empty( $rows ) || ! is_array( $rows ) ) {
					return '';
				}

				// Resolve any nested image / file IDs to full URLs for seamless portability.
				$sub_fields_map = array();
				if ( ! empty( $field['sub_fields'] ) && is_array( $field['sub_fields'] ) ) {
					foreach ( $field['sub_fields'] as $sub ) {
						$sub_fields_map[ $sub['name'] ] = $sub['type'];
					}
				}

				$cleaned_rows = array();
				foreach ( $rows as $row ) {
					if ( ! is_array( $row ) ) {
						continue;
					}
					$row_cleaned = array();
					foreach ( $row as $k => $v ) {
						$type = $sub_fields_map[ $k ] ?? 'text';
						if ( in_array( $type, array( 'image', 'file' ), true ) ) {
							if ( is_numeric( $v ) ) {
								$u = wp_get_attachment_url( (int) $v );
								$row_cleaned[ $k ] = $u ? $u : $v;
							} elseif ( is_array( $v ) && ! empty( $v['url'] ) ) {
								$row_cleaned[ $k ] = $v['url'];
							} else {
								$row_cleaned[ $k ] = $v;
							}
						} else {
							$row_cleaned[ $k ] = $v;
						}
					}
					$cleaned_rows[] = $row_cleaned;
				}

				return wp_json_encode( $cleaned_rows, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );

			case 'group':
				$group_val = get_field( $field_name, $product_id, true );
				return is_array( $group_val ) ? wp_json_encode( $group_val, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) : (string) $group_val;

			case 'post_object':
			case 'relationship':
				if ( is_array( $raw_value ) ) {
					$ids = array();
					foreach ( $raw_value as $item ) {
						if ( is_object( $item ) && isset( $item->ID ) ) {
							$ids[] = $item->ID;
						} elseif ( is_numeric( $item ) ) {
							$ids[] = (int) $item;
						}
					}
					return implode( ', ', $ids );
				} elseif ( is_object( $raw_value ) && isset( $raw_value->ID ) ) {
					return (string) $raw_value->ID;
				}
				return (string) $raw_value;

			case 'taxonomy':
				if ( is_array( $raw_value ) ) {
					$terms = array();
					foreach ( $raw_value as $t ) {
						if ( is_object( $t ) && isset( $t->name ) ) {
							$terms[] = $t->name;
						} elseif ( is_numeric( $t ) ) {
							$term_obj = get_term( (int) $t );
							$terms[] = $term_obj && ! is_wp_error( $term_obj ) ? $term_obj->name : (string) $t;
						} else {
							$terms[] = (string) $t;
						}
					}
					return implode( ', ', $terms );
				} elseif ( is_numeric( $raw_value ) ) {
					$term_obj = get_term( (int) $raw_value );
					return $term_obj && ! is_wp_error( $term_obj ) ? $term_obj->name : (string) $raw_value;
				}
				return (string) $raw_value;

			default:
				if ( is_array( $raw_value ) || is_object( $raw_value ) ) {
					return wp_json_encode( $raw_value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
				}
				return (string) $raw_value;
		}
	}

	/**
	 * Parse raw CSV cell string and update ACF field on the product.
	 *
	 * @param array  $field           ACF field definition.
	 * @param string $raw_value       Raw cell value from CSV.
	 * @param int    $product_id      WooCommerce product ID.
	 * @param bool   $download_images Whether to download/sideload external images.
	 * @return bool True if updated, false otherwise.
	 */
	public static function save_field_from_import( $field, $raw_value, $product_id, $download_images = true ) {
		if ( ! self::is_acf_active() ) {
			return false;
		}

		$field_key  = ! empty( $field['key'] ) ? $field['key'] : $field['name'];
		$field_type = $field['type'] ?? 'text';
		$raw_value  = is_string( $raw_value ) ? trim( $raw_value ) : $raw_value;

		// If value is empty, update with empty or delete.
		if ( '' === $raw_value || null === $raw_value ) {
			update_field( $field_key, '', $product_id );
			return true;
		}

		switch ( $field_type ) {
			case 'text':
			case 'url':
			case 'email':
			case 'password':
			case 'color_picker':
			case 'date_picker':
			case 'date_time_picker':
			case 'time_picker':
				return (bool) update_field( $field_key, sanitize_text_field( $raw_value ), $product_id );

			case 'textarea':
				return (bool) update_field( $field_key, sanitize_textarea_field( $raw_value ), $product_id );

			case 'wysiwyg':
				return (bool) update_field( $field_key, wp_kses_post( $raw_value ), $product_id );

			case 'number':
			case 'range':
				$num = is_numeric( $raw_value ) ? ( strpos( $raw_value, '.' ) !== false ? (float) $raw_value : (int) $raw_value ) : 0;
				return (bool) update_field( $field_key, $num, $product_id );

			case 'true_false':
				$bool_val = in_array( strtolower( (string) $raw_value ), array( '1', 'yes', 'true', 'on', 'y' ), true ) ? 1 : 0;
				return (bool) update_field( $field_key, $bool_val, $product_id );

			case 'image':
			case 'file':
				$attach_id = self::resolve_image_id( $raw_value, $product_id, $download_images );
				return (bool) update_field( $field_key, $attach_id ? $attach_id : '', $product_id );

			case 'gallery':
				$urls = array_filter( array_map( 'trim', explode( ',', (string) $raw_value ) ) );
				$ids  = array();
				foreach ( $urls as $u ) {
					$aid = self::resolve_image_id( $u, $product_id, $download_images );
					if ( $aid ) {
						$ids[] = $aid;
					}
				}
				return (bool) update_field( $field_key, $ids, $product_id );

			case 'checkbox':
				$items = array_filter( array_map( 'trim', explode( ',', (string) $raw_value ) ) );
				return (bool) update_field( $field_key, $items, $product_id );

			case 'select':
				if ( ! empty( $field['multiple'] ) ) {
					$items = array_filter( array_map( 'trim', explode( ',', (string) $raw_value ) ) );
					return (bool) update_field( $field_key, $items, $product_id );
				}
				return (bool) update_field( $field_key, sanitize_text_field( $raw_value ), $product_id );

			case 'repeater':
				$parsed_rows = array();
				$decoded = json_decode( (string) $raw_value, true );

				if ( is_array( $decoded ) ) {
					$parsed_rows = $decoded;
				} else {
					// Fallback for simple single-subfield repeaters formatted like "Item 1 | Item 2 | Item 3".
					if ( ! empty( $field['sub_fields'] ) && count( $field['sub_fields'] ) === 1 ) {
						$single_sub_name = $field['sub_fields'][0]['name'];
						$pipe_parts = explode( '|', (string) $raw_value );
						foreach ( $pipe_parts as $p_item ) {
							$p_item = trim( $p_item );
							if ( '' !== $p_item ) {
								$parsed_rows[] = array( $single_sub_name => $p_item );
							}
						}
					}
				}

				if ( empty( $parsed_rows ) ) {
					return (bool) update_field( $field_key, array(), $product_id );
				}

				// Resolve any nested image subfields.
				$sub_fields_map = array();
				if ( ! empty( $field['sub_fields'] ) && is_array( $field['sub_fields'] ) ) {
					foreach ( $field['sub_fields'] as $sub ) {
						$sub_fields_map[ $sub['name'] ] = $sub['type'];
					}
				}

				$final_rows = array();
				foreach ( $parsed_rows as $row ) {
					if ( ! is_array( $row ) ) {
						continue;
					}
					$row_clean = array();
					foreach ( $row as $rk => $rv ) {
						$type = $sub_fields_map[ $rk ] ?? 'text';
						if ( in_array( $type, array( 'image', 'file' ), true ) && ! empty( $rv ) ) {
							$aid = self::resolve_image_id( $rv, $product_id, $download_images );
							$row_clean[ $rk ] = $aid ? $aid : $rv;
						} else {
							$row_clean[ $rk ] = $rv;
						}
					}
					$final_rows[] = $row_clean;
				}

				return (bool) update_field( $field_key, $final_rows, $product_id );

			case 'group':
				$decoded = json_decode( (string) $raw_value, true );
				if ( is_array( $decoded ) ) {
					return (bool) update_field( $field_key, $decoded, $product_id );
				}
				return false;

			default:
				$decoded = json_decode( (string) $raw_value, true );
				$val = ( is_array( $decoded ) ) ? $decoded : $raw_value;
				return (bool) update_field( $field_key, $val, $product_id );
		}
	}

	/**
	 * Resolve an image identifier (URL, filename, or numeric ID) to a WordPress media attachment ID.
	 * Optionally downloads external images via WordPress media sideloading.
	 *
	 * @param mixed $value            Image URL, path, or Attachment ID.
	 * @param int   $product_id       Parent product ID for attachment.
	 * @param bool  $download_external Whether to download external images into Media Library.
	 * @return int Attachment ID or 0 if not found/failed.
	 */
	public static function resolve_image_id( $value, $product_id = 0, $download_external = true ) {
		if ( empty( $value ) ) {
			return 0;
		}

		// 1. If already numeric and valid attachment.
		if ( is_numeric( $value ) ) {
			$post = get_post( (int) $value );
			if ( $post && 'attachment' === $post->post_type ) {
				return (int) $value;
			}
		}

		$url = trim( (string) $value );

		// 2. Try attachment_url_to_postid.
		$found_id = attachment_url_to_postid( $url );
		if ( $found_id ) {
			return (int) $found_id;
		}

		// 3. Search database by file basename in _wp_attached_file.
		$file_basename = basename( parse_url( $url, PHP_URL_PATH ) );
		if ( ! empty( $file_basename ) ) {
			global $wpdb;
			$like_str = '%' . $wpdb->esc_like( $file_basename );
			$matched_id = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_wp_attached_file' AND meta_value LIKE %s LIMIT 1",
					$like_str
				)
			);
			if ( $matched_id ) {
				return (int) $matched_id;
			}
		}

		// 4. If external URL and downloading is enabled.
		if ( $download_external && filter_var( $url, FILTER_VALIDATE_URL ) ) {
			require_once ABSPATH . 'wp-admin/includes/media.php';
			require_once ABSPATH . 'wp-admin/includes/file.php';
			require_once ABSPATH . 'wp-admin/includes/image.php';

			$attach_id = media_sideload_image( $url, $product_id, '', 'id' );
			if ( ! is_wp_error( $attach_id ) && is_numeric( $attach_id ) ) {
				return (int) $attach_id;
			}
		}

		return 0;
	}
}
