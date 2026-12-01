<?php
/**
 * Enquiry Storage Handler
 *
 * Encapsulates database CRUD operations and querying for customer enquiries.
 *
 * @package WCCE
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WCCE_Enquiry_Storage {

	/**
	 * Table name without prefix.
	 */
	const TABLE_NAME = 'wcce_enquiries';

	/**
	 * Allowed enquiry status values.
	 *
	 * @return array
	 */
	public static function get_allowed_statuses() {
		return array(
			'new'         => __( 'New', 'wc-catalog-enquiry' ),
			'in_progress' => __( 'In Progress', 'wc-catalog-enquiry' ),
			'responded'   => __( 'Responded', 'wc-catalog-enquiry' ),
			'closed'      => __( 'Closed', 'wc-catalog-enquiry' ),
		);
	}

	/**
	 * Retrieve full table name with WordPress prefix.
	 *
	 * @return string
	 */
	public static function get_table_name() {
		global $wpdb;
		return $wpdb->prefix . self::TABLE_NAME;
	}

	/**
	 * Insert a new enquiry into the database.
	 *
	 * @param array $data Enquiry data.
	 * @return int|false Inserted ID on success, false on failure.
	 */
	public static function insert( $data ) {
		global $wpdb;

		$now = current_time( 'mysql' );

		$defaults = array(
			'product_id'         => 0,
			'variation_id'       => 0,
			'product_name'       => '',
			'product_url'        => '',
			'variation_details'  => '',
			'customer_name'      => '',
			'customer_email'     => '',
			'customer_phone'     => '',
			'customer_address'   => '',
			'message'            => '',
			'status'             => 'new',
			'ip_address'         => '',
			'user_agent'         => '',
			'created_at'         => $now,
			'updated_at'         => $now,
		);

		$parsed = wp_parse_args( $data, $defaults );

		$format = array(
			'%d', // product_id
			'%d', // variation_id
			'%s', // product_name
			'%s', // product_url
			'%s', // variation_details
			'%s', // customer_name
			'%s', // customer_email
			'%s', // customer_phone
			'%s', // customer_address
			'%s', // message
			'%s', // status
			'%s', // ip_address
			'%s', // user_agent
			'%s', // created_at
			'%s', // updated_at
		);

		$result = $wpdb->insert( self::get_table_name(), $parsed, $format );

		if ( false === $result ) {
			return false;
		}

		return (int) $wpdb->insert_id;
	}

	/**
	 * Retrieve a single enquiry by its primary key ID.
	 *
	 * @param int $id Enquiry ID.
	 * @return object|null Enquiry row or null if not found.
	 */
	public static function get( $id ) {
		global $wpdb;
		$id = absint( $id );
		if ( ! $id ) {
			return null;
		}

		$table = self::get_table_name();
		// Prepared statement for security.
		return $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d LIMIT 1", $id ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		);
	}

	/**
	 * Update an enquiry's status.
	 *
	 * @param int    $id     Enquiry ID.
	 * @param string $status New status string.
	 * @return bool True on success, false on failure.
	 */
	public static function update_status( $id, $status ) {
		global $wpdb;
		$id = absint( $id );
		if ( ! $id ) {
			return false;
		}

		$allowed = self::get_allowed_statuses();
		if ( ! array_key_exists( $status, $allowed ) ) {
			return false;
		}

		$result = $wpdb->update(
			self::get_table_name(),
			array(
				'status'     => $status,
				'updated_at' => current_time( 'mysql' ),
			),
			array( 'id' => $id ),
			array( '%s', '%s' ),
			array( '%d' )
		);

		return false !== $result;
	}

	/**
	 * Delete a single enquiry by ID.
	 *
	 * @param int $id Enquiry ID.
	 * @return bool True on success, false on failure.
	 */
	public static function delete( $id ) {
		global $wpdb;
		$id = absint( $id );
		if ( ! $id ) {
			return false;
		}

		$result = $wpdb->delete(
			self::get_table_name(),
			array( 'id' => $id ),
			array( '%d' )
		);

		return false !== $result;
	}

	/**
	 * Bulk delete enquiries.
	 *
	 * @param array $ids Array of enquiry IDs.
	 * @return int Number of deleted rows.
	 */
	public static function bulk_delete( $ids ) {
		global $wpdb;
		if ( empty( $ids ) || ! is_array( $ids ) ) {
			return 0;
		}

		$sanitized_ids = array_map( 'absint', $ids );
		$sanitized_ids = array_filter( $sanitized_ids );

		if ( empty( $sanitized_ids ) ) {
			return 0;
		}

		$placeholders = implode( ',', array_fill( 0, count( $sanitized_ids ), '%d' ) );
		$table        = self::get_table_name();

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
		$query = $wpdb->prepare( "DELETE FROM {$table} WHERE id IN ({$placeholders})", $sanitized_ids );

		return $wpdb->query( $query ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	/**
	 * Bulk update status for multiple enquiries.
	 *
	 * @param array  $ids    Array of enquiry IDs.
	 * @param string $status New status string.
	 * @return int Number of updated rows.
	 */
	public static function bulk_update_status( $ids, $status ) {
		global $wpdb;
		if ( empty( $ids ) || ! is_array( $ids ) ) {
			return 0;
		}

		$allowed = self::get_allowed_statuses();
		if ( ! array_key_exists( $status, $allowed ) ) {
			return 0;
		}

		$sanitized_ids = array_map( 'absint', $ids );
		$sanitized_ids = array_filter( $sanitized_ids );

		if ( empty( $sanitized_ids ) ) {
			return 0;
		}

		$placeholders = implode( ',', array_fill( 0, count( $sanitized_ids ), '%d' ) );
		$table        = self::get_table_name();
		$now          = current_time( 'mysql' );

		// Build params array: status, updated_at, then all IDs.
		$params = array_merge( array( $status, $now ), $sanitized_ids );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
		$query = $wpdb->prepare( "UPDATE {$table} SET status = %s, updated_at = %s WHERE id IN ({$placeholders})", $params );

		return $wpdb->query( $query ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	/**
	 * Query enquiries with pagination, filters, and search.
	 *
	 * @param array $args Query arguments.
	 * @return array Array of enquiry row objects.
	 */
	public static function get_enquiries( $args = array() ) {
		global $wpdb;

		$defaults = array(
			'per_page'   => 20,
			'paged'      => 1,
			'status'     => '',
			'search'     => '',
			'product_id' => 0,
			'orderby'    => 'id',
			'order'      => 'DESC',
			'start_date' => '',
			'end_date'   => '',
		);

		$params = wp_parse_args( $args, $defaults );
		$table  = self::get_table_name();

		$where_clauses = array( '1=1' );
		$query_params  = array();

		// Status filter.
		if ( ! empty( $params['status'] ) && array_key_exists( $params['status'], self::get_allowed_statuses() ) ) {
			$where_clauses[] = 'status = %s';
			$query_params[]  = $params['status'];
		}

		// Product filter.
		if ( ! empty( $params['product_id'] ) ) {
			$where_clauses[] = 'product_id = %d';
			$query_params[]  = absint( $params['product_id'] );
		}

		// Search keyword filter.
		if ( ! empty( $params['search'] ) ) {
			$search_like     = '%' . $wpdb->esc_like( trim( $params['search'] ) ) . '%';
			$where_clauses[] = '(customer_name LIKE %s OR customer_email LIKE %s OR customer_phone LIKE %s OR product_name LIKE %s OR message LIKE %s)';
			$query_params[]  = $search_like;
			$query_params[]  = $search_like;
			$query_params[]  = $search_like;
			$query_params[]  = $search_like;
			$query_params[]  = $search_like;
		}

		// Date filters.
		if ( ! empty( $params['start_date'] ) ) {
			$where_clauses[] = 'created_at >= %s';
			$query_params[]  = $params['start_date'] . ' 00:00:00';
		}

		if ( ! empty( $params['end_date'] ) ) {
			$where_clauses[] = 'created_at <= %s';
			$query_params[]  = $params['end_date'] . ' 23:59:59';
		}

		$where_sql = implode( ' AND ', $where_clauses );

		// Validate orderby to avoid SQL injection.
		$allowed_orderby = array( 'id', 'created_at', 'customer_name', 'product_name', 'status' );
		$orderby         = in_array( $params['orderby'], $allowed_orderby, true ) ? $params['orderby'] : 'id';
		$order           = 'ASC' === strtoupper( $params['order'] ) ? 'ASC' : 'DESC';

		// Pagination.
		$per_page = max( 1, absint( $params['per_page'] ) );
		$paged    = max( 1, absint( $params['paged'] ) );
		$offset   = ( $paged - 1 ) * $per_page;

		$sql = "SELECT * FROM {$table} WHERE {$where_sql} ORDER BY {$orderby} {$order} LIMIT %d OFFSET %d";
		$query_params[] = $per_page;
		$query_params[] = $offset;

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
		$prepared_sql = $wpdb->prepare( $sql, $query_params );

		return $wpdb->get_results( $prepared_sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	/**
	 * Count total enquiries matching arguments.
	 *
	 * @param array $args Query arguments.
	 * @return int Total matching records.
	 */
	public static function count_enquiries( $args = array() ) {
		global $wpdb;

		$defaults = array(
			'status'     => '',
			'search'     => '',
			'product_id' => 0,
			'start_date' => '',
			'end_date'   => '',
		);

		$params = wp_parse_args( $args, $defaults );
		$table  = self::get_table_name();

		$where_clauses = array( '1=1' );
		$query_params  = array();

		if ( ! empty( $params['status'] ) && array_key_exists( $params['status'], self::get_allowed_statuses() ) ) {
			$where_clauses[] = 'status = %s';
			$query_params[]  = $params['status'];
		}

		if ( ! empty( $params['product_id'] ) ) {
			$where_clauses[] = 'product_id = %d';
			$query_params[]  = absint( $params['product_id'] );
		}

		if ( ! empty( $params['search'] ) ) {
			$search_like     = '%' . $wpdb->esc_like( trim( $params['search'] ) ) . '%';
			$where_clauses[] = '(customer_name LIKE %s OR customer_email LIKE %s OR customer_phone LIKE %s OR product_name LIKE %s OR message LIKE %s)';
			$query_params[]  = $search_like;
			$query_params[]  = $search_like;
			$query_params[]  = $search_like;
			$query_params[]  = $search_like;
			$query_params[]  = $search_like;
		}

		if ( ! empty( $params['start_date'] ) ) {
			$where_clauses[] = 'created_at >= %s';
			$query_params[]  = $params['start_date'] . ' 00:00:00';
		}

		if ( ! empty( $params['end_date'] ) ) {
			$where_clauses[] = 'created_at <= %s';
			$query_params[]  = $params['end_date'] . ' 23:59:59';
		}

		$where_sql = implode( ' AND ', $where_clauses );
		$sql       = "SELECT COUNT(*) FROM {$table} WHERE {$where_sql}";

		if ( ! empty( $query_params ) ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
			$sql = $wpdb->prepare( $sql, $query_params );
		}

		return (int) $wpdb->get_var( $sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	/**
	 * Get breakdown of counts grouped by status.
	 *
	 * @return array Associative array of status => count.
	 */
	public static function get_counts_by_status() {
		global $wpdb;
		$table = self::get_table_name();

		$statuses = array_keys( self::get_allowed_statuses() );
		$counts   = array(
			'all' => 0,
		);

		foreach ( $statuses as $st ) {
			$counts[ $st ] = 0;
		}

		$results = $wpdb->get_results( "SELECT status, COUNT(*) as count FROM {$table} GROUP BY status" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		if ( ! empty( $results ) ) {
			foreach ( $results as $row ) {
				if ( isset( $counts[ $row->status ] ) ) {
					$counts[ $row->status ] = (int) $row->count;
				}
				$counts['all'] += (int) $row->count;
			}
		}

		return $counts;
	}
}
