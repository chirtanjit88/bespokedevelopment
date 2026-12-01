<?php
/**
 * Enquiries List Table
 *
 * Implements standard WordPress admin list table for managing product enquiries,
 * pagination, filtering, searching, bulk actions, and modal details.
 *
 * @package WCCE
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

class WCCE_Enquiries_List_Table extends WP_List_Table {

	/**
	 * Constructor.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'singular' => 'enquiry',
				'plural'   => 'enquiries',
				'ajax'     => false,
			)
		);
	}

	/**
	 * Define table columns.
	 *
	 * @return array
	 */
	public function get_columns() {
		return array(
			'cb'       => '<input type="checkbox" />',
			'id'       => __( 'ID', 'wc-catalog-enquiry' ),
			'customer' => __( 'Customer', 'wc-catalog-enquiry' ),
			'product'  => __( 'Product', 'wc-catalog-enquiry' ),
			'message'  => __( 'Message', 'wc-catalog-enquiry' ),
			'status'   => __( 'Status', 'wc-catalog-enquiry' ),
			'date'     => __( 'Date', 'wc-catalog-enquiry' ),
			'actions'  => __( 'Actions', 'wc-catalog-enquiry' ),
		);
	}

	/**
	 * Define sortable columns.
	 *
	 * @return array
	 */
	public function get_sortable_columns() {
		return array(
			'id'       => array( 'id', false ),
			'customer' => array( 'customer_name', false ),
			'date'     => array( 'created_at', true ),
			'status'   => array( 'status', false ),
		);
	}

	/**
	 * Define bulk actions.
	 *
	 * @return array
	 */
	public function get_bulk_actions() {
		return array(
			'bulk_delete'            => __( 'Delete', 'wc-catalog-enquiry' ),
			'mark_status_new'        => __( 'Mark as New', 'wc-catalog-enquiry' ),
			'mark_status_in_progress'=> __( 'Mark as In Progress', 'wc-catalog-enquiry' ),
			'mark_status_responded'  => __( 'Mark as Responded', 'wc-catalog-enquiry' ),
			'mark_status_closed'     => __( 'Mark as Closed', 'wc-catalog-enquiry' ),
		);
	}

	/**
	 * Define views / status filters with count badges.
	 *
	 * @return array
	 */
	protected function get_views() {
		$counts       = WCCE_Enquiry_Storage::get_counts_by_status();
		$current_view = isset( $_GET['status'] ) ? sanitize_text_field( wp_unslash( $_GET['status'] ) ) : 'all';
		$base_url     = admin_url( 'admin.php?page=wc-catalog-enquiries' );

		$statuses = array(
			'all'         => __( 'All', 'wc-catalog-enquiry' ),
			'new'         => __( 'New', 'wc-catalog-enquiry' ),
			'in_progress' => __( 'In Progress', 'wc-catalog-enquiry' ),
			'responded'   => __( 'Responded', 'wc-catalog-enquiry' ),
			'closed'      => __( 'Closed', 'wc-catalog-enquiry' ),
		);

		$views = array();
		foreach ( $statuses as $key => $label ) {
			$count = isset( $counts[ $key ] ) ? $counts[ $key ] : 0;
			$url   = 'all' === $key ? $base_url : add_query_arg( 'status', $key, $base_url );
			$class = ( $current_view === $key ) ? 'class="current"' : '';

			$views[ $key ] = sprintf(
				'<a href="%s" %s>%s <span class="count">(%d)</span></a>',
				esc_url( $url ),
				$class,
				esc_html( $label ),
				absint( $count )
			);
		}

		return $views;
	}

	/**
	 * Extra controls between bulk actions and pagination (date filters & CSV export).
	 *
	 * @param string $which 'top' or 'bottom'.
	 */
	protected function extra_tablenav( $which ) {
		if ( 'top' !== $which ) {
			return;
		}

		$start_date = isset( $_GET['start_date'] ) ? sanitize_text_field( wp_unslash( $_GET['start_date'] ) ) : '';
		$end_date   = isset( $_GET['end_date'] ) ? sanitize_text_field( wp_unslash( $_GET['end_date'] ) ) : '';

		// Export CSV URL keeping current filters.
		$export_url = add_query_arg(
			array(
				'action'     => 'wcce_export_enquiries',
				'wcce_nonce' => wp_create_nonce( 'wcce_export_enquiries_nonce' ),
				'status'     => isset( $_GET['status'] ) ? sanitize_text_field( wp_unslash( $_GET['status'] ) ) : '',
				's'          => isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '',
				'start_date' => $start_date,
				'end_date'   => $end_date,
			),
			admin_url( 'admin.php' )
		);
		?>
		<div class="alignleft actions wcce-filter-actions">
			<label for="wcce-filter-start-date" class="screen-reader-text"><?php esc_html_e( 'Start Date', 'wc-catalog-enquiry' ); ?></label>
			<input type="date" name="start_date" id="wcce-filter-start-date" value="<?php echo esc_attr( $start_date ); ?>" placeholder="YYYY-MM-DD" title="<?php esc_attr_e( 'From date', 'wc-catalog-enquiry' ); ?>" />

			<label for="wcce-filter-end-date" class="screen-reader-text"><?php esc_html_e( 'End Date', 'wc-catalog-enquiry' ); ?></label>
			<input type="date" name="end_date" id="wcce-filter-end-date" value="<?php echo esc_attr( $end_date ); ?>" placeholder="YYYY-MM-DD" title="<?php esc_attr_e( 'To date', 'wc-catalog-enquiry' ); ?>" />

			<?php submit_button( __( 'Filter Dates', 'wc-catalog-enquiry' ), 'button', 'filter_action', false ); ?>

			<a href="<?php echo esc_url( $export_url ); ?>" class="button button-secondary wcce-btn-export">
				<span class="dashicons dashicons-download" style="vertical-align: middle; margin-top: -2px;"></span>
				<?php esc_html_e( 'Export to CSV', 'wc-catalog-enquiry' ); ?>
			</a>
		</div>
		<?php
	}

	/**
	 * Checkbox column.
	 *
	 * @param object $item Row item.
	 * @return string
	 */
	protected function column_cb( $item ) {
		return sprintf( '<input type="checkbox" name="enquiry_id[]" value="%d" />', absint( $item->id ) );
	}

	/**
	 * ID column.
	 *
	 * @param object $item Row item.
	 * @return string
	 */
	protected function column_id( $item ) {
		return '<strong>#' . absint( $item->id ) . '</strong>';
	}

	/**
	 * Customer column.
	 *
	 * @param object $item Row item.
	 * @return string
	 */
	protected function column_customer( $item ) {
		$html  = '<div class="wcce-customer-col">';
		$html .= '<strong class="wcce-customer-name">' . esc_html( $item->customer_name ) . '</strong>';
		$html .= '<div class="wcce-customer-contact">';
		$html .= '<a href="mailto:' . esc_attr( $item->customer_email ) . '">' . esc_html( $item->customer_email ) . '</a>';
		if ( ! empty( $item->customer_phone ) ) {
			$html .= ' &bull; <a href="tel:' . esc_attr( $item->customer_phone ) . '">' . esc_html( $item->customer_phone ) . '</a>';
		}
		$html .= '</div>';
		if ( ! empty( $item->customer_address ) ) {
			$html .= '<div class="wcce-customer-address"><small>' . esc_html( wp_trim_words( $item->customer_address, 8 ) ) . '</small></div>';
		}
		$html .= '</div>';

		return $html;
	}

	/**
	 * Product column.
	 *
	 * @param object $item Row item.
	 * @return string
	 */
	protected function column_product( $item ) {
		$product = wc_get_product( $item->product_id );
		$thumb   = wc_placeholder_img_src();

		if ( $product instanceof WC_Product ) {
			$img_id = $product->get_image_id();
			if ( $img_id ) {
				$thumb = wp_get_attachment_image_url( $img_id, 'thumbnail' );
			}
		}

		$edit_link = get_edit_post_link( $item->product_id );

		$html  = '<div class="wcce-product-col">';
		$html .= '<img src="' . esc_url( $thumb ) . '" class="wcce-table-thumb" alt="" />';
		$html .= '<div class="wcce-product-meta">';
		
		if ( $edit_link ) {
			$html .= '<a href="' . esc_url( $edit_link ) . '" class="wcce-product-link" target="_blank">' . esc_html( $item->product_name ) . '</a>';
		} else {
			$html .= '<span class="wcce-product-link">' . esc_html( $item->product_name ) . '</span>';
		}

		if ( ! empty( $item->variation_details ) ) {
			$html .= '<div class="wcce-product-variation"><span class="dashicons dashicons-tag"></span> ' . esc_html( $item->variation_details ) . '</div>';
		}
		$html .= '</div>';
		$html .= '</div>';

		return $html;
	}

	/**
	 * Message column.
	 *
	 * @param object $item Row item.
	 * @return string
	 */
	protected function column_message( $item ) {
		$snippet = wp_trim_words( $item->message, 12, '...' );
		return '<span class="wcce-message-snippet" title="' . esc_attr( $item->message ) . '">' . esc_html( $snippet ) . '</span>';
	}

	/**
	 * Status column.
	 *
	 * @param object $item Row item.
	 * @return string
	 */
	protected function column_status( $item ) {
		$status_classes = array(
			'new'         => 'wcce-status-new',
			'in_progress' => 'wcce-status-progress',
			'responded'   => 'wcce-status-responded',
			'closed'      => 'wcce-status-closed',
		);

		$cls   = isset( $status_classes[ $item->status ] ) ? $status_classes[ $item->status ] : 'wcce-status-new';
		$label = ucfirst( str_replace( '_', ' ', $item->status ) );

		return sprintf( '<span class="wcce-status-badge %s">%s</span>', esc_attr( $cls ), esc_html( $label ) );
	}

	/**
	 * Date column.
	 *
	 * @param object $item Row item.
	 * @return string
	 */
	protected function column_date( $item ) {
		$time = strtotime( $item->created_at );
		return sprintf(
			'<span title="%s">%s<br><small>%s</small></span>',
			esc_attr( $item->created_at ),
			esc_html( date_i18n( 'M j, Y', $time ) ),
			esc_html( date_i18n( 'g:i a', $time ) )
		);
	}

	/**
	 * Actions column.
	 *
	 * @param object $item Row item.
	 * @return string
	 */
	protected function column_actions( $item ) {
		$delete_url = wp_nonce_url(
			add_query_arg(
				array(
					'page'   => 'wc-catalog-enquiries',
					'action' => 'delete',
					'id'     => $item->id,
				),
				admin_url( 'admin.php' )
			),
			'wcce_delete_enquiry_' . $item->id
		);

		// JSON encoded payload for quick view modal.
		$item_json = esc_attr( wp_json_encode( $item ) );

		$html  = '<div class="wcce-row-actions">';
		$html .= sprintf(
			'<button type="button" class="button button-small wcce-btn-view" data-enquiry="%s" title="%s"><span class="dashicons dashicons-visibility"></span> %s</button>',
			$item_json,
			esc_attr__( 'View Enquiry Details', 'wc-catalog-enquiry' ),
			esc_html__( 'View', 'wc-catalog-enquiry' )
		);
		$html .= sprintf(
			'<a href="%s" class="button button-small wcce-btn-delete" onclick="return confirm(\'%s\');" title="%s"><span class="dashicons dashicons-trash"></span></a>',
			esc_url( $delete_url ),
			esc_attr__( 'Are you sure you want to delete this enquiry?', 'wc-catalog-enquiry' ),
			esc_attr__( 'Delete', 'wc-catalog-enquiry' )
		);
		$html .= '</div>';

		return $html;
	}

	/**
	 * Query database and prepare items for the list table.
	 */
	public function prepare_items() {
		$per_page = 20;
		$columns  = $this->get_columns();
		$hidden   = array();
		$sortable = $this->get_sortable_columns();

		$this->_column_headers = array( $columns, $hidden, $sortable );

		// Process single or bulk actions.
		$this->process_bulk_action();

		// Parameters.
		$current_page = $this->get_pagenum();
		$status       = isset( $_GET['status'] ) && 'all' !== $_GET['status'] ? sanitize_text_field( wp_unslash( $_GET['status'] ) ) : '';
		$search       = isset( $_REQUEST['s'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['s'] ) ) : '';
		$start_date   = isset( $_GET['start_date'] ) ? sanitize_text_field( wp_unslash( $_GET['start_date'] ) ) : '';
		$end_date     = isset( $_GET['end_date'] ) ? sanitize_text_field( wp_unslash( $_GET['end_date'] ) ) : '';
		$orderby      = isset( $_GET['orderby'] ) ? sanitize_text_field( wp_unslash( $_GET['orderby'] ) ) : 'id';
		$order        = isset( $_GET['order'] ) ? sanitize_text_field( wp_unslash( $_GET['order'] ) ) : 'DESC';

		$query_args = array(
			'per_page'   => $per_page,
			'paged'      => $current_page,
			'status'     => $status,
			'search'     => $search,
			'start_date' => $start_date,
			'end_date'   => $end_date,
			'orderby'    => $orderby,
			'order'      => $order,
		);

		$total_items = WCCE_Enquiry_Storage::count_enquiries( $query_args );
		$this->items = WCCE_Enquiry_Storage::get_enquiries( $query_args );

		$this->set_pagination_args(
			array(
				'total_items' => $total_items,
				'per_page'    => $per_page,
				'total_pages' => ceil( $total_items / $per_page ),
			)
		);
	}

	/**
	 * Process bulk and single actions.
	 */
	public function process_bulk_action() {
		// Single Delete.
		if ( 'delete' === $this->current_action() && isset( $_GET['id'] ) ) {
			$id = absint( $_GET['id'] );
			check_admin_referer( 'wcce_delete_enquiry_' . $id );

			if ( ! current_user_can( 'manage_woocommerce' ) ) {
				wp_die( esc_html__( 'Unauthorized access.', 'wc-catalog-enquiry' ) );
			}

			WCCE_Enquiry_Storage::delete( $id );
			wp_safe_redirect( remove_query_arg( array( 'action', 'id', '_wpnonce' ) ) );
			exit;
		}

		// Bulk Actions.
		$action = $this->current_action();
		if ( ! $action || ! isset( $_POST['enquiry_id'] ) ) {
			return;
		}

		check_admin_referer( 'bulk-' . $this->_args['plural'] );

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Unauthorized access.', 'wc-catalog-enquiry' ) );
		}

		$ids = array_map( 'absint', (array) $_POST['enquiry_id'] );

		if ( 'bulk_delete' === $action ) {
			WCCE_Enquiry_Storage::bulk_delete( $ids );
		} elseif ( 0 === strpos( $action, 'mark_status_' ) ) {
			$status = str_replace( 'mark_status_', '', $action );
			WCCE_Enquiry_Storage::bulk_update_status( $ids, $status );
		}

		wp_safe_redirect( remove_query_arg( array( 'action', 'action2', '_wpnonce' ) ) );
		exit;
	}
}
