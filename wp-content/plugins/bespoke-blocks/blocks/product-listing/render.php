<?php
/**
 * Block: Product Listing Grid & Filters Template
 * Reference: html/products.html
 *
 * @param array  $block      The block settings and attributes.
 * @param string $content    The block inner HTML (empty).
 * @param bool   $is_preview True during backend preview render.
 * @param int    $post_id    The post ID the block is rendering on.
 *
 * @package Bespoke_Blocks
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

// 1. Retrieve ACF Fields (Strictly no static fallbacks)
$filters_header_title     = function_exists( 'get_field' ) ? get_field( 'filters_header_title' ) : '';
$products_per_page        = function_exists( 'get_field' ) ? get_field( 'products_per_page' ) : '';
$enable_category_filter   = function_exists( 'get_field' ) ? get_field( 'enable_category_filter' ) : false;
$category_filter_title    = function_exists( 'get_field' ) ? get_field( 'category_filter_title' ) : '';
$enable_occasion_filter   = function_exists( 'get_field' ) ? get_field( 'enable_occasion_filter' ) : false;
$occasion_filter_title    = function_exists( 'get_field' ) ? get_field( 'occasion_filter_title' ) : '';
$occasion_items           = function_exists( 'get_field' ) ? get_field( 'occasion_items' ) : null;
$enable_feature_filter    = function_exists( 'get_field' ) ? get_field( 'enable_feature_filter' ) : false;
$feature_filter_title     = function_exists( 'get_field' ) ? get_field( 'feature_filter_title' ) : '';
$feature_items            = function_exists( 'get_field' ) ? get_field( 'feature_items' ) : null;
$clear_filters_btn_text   = function_exists( 'get_field' ) ? get_field( 'clear_filters_button_text' ) : '';
$view_details_btn_text    = function_exists( 'get_field' ) ? get_field( 'view_details_button_text' ) : '';
$enquiry_btn_text         = function_exists( 'get_field' ) ? get_field( 'enquiry_button_text' ) : '';

$per_page_num = ! empty( $products_per_page ) ? (int) $products_per_page : 12;

// 2. Query WooCommerce Products
$products_list = array();
if ( function_exists( 'wc_get_products' ) ) {
    $products_list = wc_get_products( array(
        'status'  => 'publish',
        'limit'   => -1,
        'orderby' => 'date',
        'order'   => 'DESC',
    ) );
}

$total_products = count( $products_list );

// 3. Query WooCommerce Categories for Filter Sidebar
$product_categories = array();
if ( function_exists( 'get_terms' ) ) {
    $raw_cats = get_terms( array(
        'taxonomy'   => 'product_cat',
        'hide_empty' => false,
    ) );
    if ( ! is_wp_error( $raw_cats ) && ! empty( $raw_cats ) ) {
        foreach ( $raw_cats as $cat ) {
            if ( 'uncategorized' !== $cat->slug ) {
                $product_categories[] = $cat;
            }
        }
    }
}

$active_cat_param = isset( $_GET['category'] ) ? sanitize_title( wp_unslash( $_GET['category'] ) ) : '';

$matching_initial_count = $total_products;
if ( ! empty( $active_cat_param ) ) {
    $matching_initial_count = 0;
    foreach ( $products_list as $prod ) {
        $terms = get_the_terms( $prod->get_id(), 'product_cat' );
        if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
            foreach ( $terms as $t ) {
                if ( $t->slug === $active_cat_param ) {
                    $matching_initial_count++;
                    break;
                }
            }
        }
    }
}

$class_name = 'listing-main-section';
if ( ! empty( $block['className'] ) ) {
    $class_name .= ' ' . $block['className'];
}

$anchor = ! empty( $block['anchor'] ) ? ' id="' . esc_attr( $block['anchor'] ) . '"' : '';
?>

<!-- ==========================================================================
     MAIN PRODUCT LISTING SECTION (Exact Match with html/products.html)
     ========================================================================== -->
<section<?php echo $anchor; ?> class="<?php echo esc_attr( $class_name ); ?>">
    <div class="container-fluid px-lg-5 px-3">
        <!-- Filter Header Bar -->
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 pb-2 border-bottom">
            <div>
                <?php if ( ! empty( $filters_header_title ) ) : ?>
                    <h2 class="filters-header-title mb-0"><?php echo esc_html( $filters_header_title ); ?></h2>
                <?php endif; ?>
            </div>
            <div class="d-flex align-items-center gap-3 mt-2 mt-md-0">
                <span id="productCountText" class="text-muted small fw-medium" data-total="<?php echo esc_attr( $total_products ); ?>" data-perpage="<?php echo esc_attr( $per_page_num ); ?>">
                    <?php
                    $initial_shown = min( $per_page_num, $matching_initial_count );
                    if ( $matching_initial_count === 0 ) {
                        esc_html_e( 'No products matching filters', 'bespoke-blocks' );
                    } else {
                        /* translators: 1: start number, 2: end number, 3: total products */
                        printf( esc_html__( 'Showing 1-%1$d of %2$d products', 'bespoke-blocks' ), $initial_shown, $matching_initial_count );
                    }
                    ?>
                </span>
                <div class="d-flex align-items-center gap-2">
                    <label for="sortSelect" class="small fw-semibold text-nowrap"><?php esc_html_e( 'Sort by:', 'bespoke-blocks' ); ?></label>
                    <select id="sortSelect" class="form-select listing-sort-select">
                        <option value="featured" selected><?php esc_html_e( 'Featured', 'bespoke-blocks' ); ?></option>
                        <option value="price_asc"><?php esc_html_e( 'Price: Low to High', 'bespoke-blocks' ); ?></option>
                        <option value="price_desc"><?php esc_html_e( 'Price: High to Low', 'bespoke-blocks' ); ?></option>
                        <option value="date_desc"><?php esc_html_e( 'Newest Arrivals', 'bespoke-blocks' ); ?></option>
                    </select>
                </div>
            </div>
        </div>

        <div class="row g-4 align-items-start">
            <!-- ==========================================
                 LEFT SIDEBAR: FILTERS
                 ========================================== -->
            <div class="col-lg-3 col-md-4">
                <div class="filter-sidebar-card">
                    <?php if ( $enable_category_filter && ! empty( $product_categories ) ) : ?>
                        <!-- CATEGORIES -->
                        <?php if ( ! empty( $category_filter_title ) ) : ?>
                            <h3 class="filter-group-title"><?php echo esc_html( $category_filter_title ); ?></h3>
                        <?php endif; ?>
                        <ul class="filter-checkbox-list">
                            <?php foreach ( $product_categories as $index => $cat ) : 
                                $cat_id     = 'catFilter_' . esc_attr( $cat->slug );
                                $is_checked = ( ! empty( $active_cat_param ) && $active_cat_param === $cat->slug );
                            ?>
                                <li class="filter-checkbox-item">
                                    <input class="form-check-input category-filter" type="checkbox" id="<?php echo esc_attr( $cat_id ); ?>" data-category="<?php echo esc_attr( $cat->slug ); ?>" <?php checked( $is_checked ); ?>>
                                    <label for="<?php echo esc_attr( $cat_id ); ?>">
                                        <span><?php echo esc_html( strtoupper( $cat->name ) ); ?></span>
                                        <span class="count-badge">(<?php echo esc_html( $cat->count ); ?>)</span>
                                    </label>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>

                    <?php if ( $enable_occasion_filter && ! empty( $occasion_items ) ) : ?>
                        <?php if ( $enable_category_filter && ! empty( $product_categories ) ) : ?>
                            <div class="filter-divider"></div>
                        <?php endif; ?>
                        <!-- OCCASION -->
                        <?php if ( ! empty( $occasion_filter_title ) ) : ?>
                            <h3 class="filter-group-title"><?php echo esc_html( $occasion_filter_title ); ?></h3>
                        <?php endif; ?>
                        <ul class="filter-checkbox-list">
                            <?php foreach ( $occasion_items as $o_index => $occ ) : 
                                $occ_name = ! empty( $occ['name'] ) ? $occ['name'] : '';
                                $occ_slug = ! empty( $occ['slug'] ) ? sanitize_title( $occ['slug'] ) : sanitize_title( $occ_name );
                                if ( empty( $occ_name ) ) {
                                    continue;
                                }
                                $occ_id = 'occFilter_' . $o_index . '_' . esc_attr( $occ_slug );
                            ?>
                                <li class="filter-checkbox-item">
                                    <input class="form-check-input occasion-filter" type="checkbox" id="<?php echo esc_attr( $occ_id ); ?>" data-occasion="<?php echo esc_attr( $occ_slug ); ?>">
                                    <label for="<?php echo esc_attr( $occ_id ); ?>"><?php echo esc_html( strtoupper( $occ_name ) ); ?></label>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>

                    <?php if ( $enable_feature_filter && ! empty( $feature_items ) ) : ?>
                        <?php if ( ( $enable_category_filter && ! empty( $product_categories ) ) || ( $enable_occasion_filter && ! empty( $occasion_items ) ) ) : ?>
                            <div class="filter-divider"></div>
                        <?php endif; ?>
                        <!-- KEY FEATURES -->
                        <?php if ( ! empty( $feature_filter_title ) ) : ?>
                            <h3 class="filter-group-title"><?php echo esc_html( $feature_filter_title ); ?></h3>
                        <?php endif; ?>
                        <ul class="filter-checkbox-list">
                            <?php foreach ( $feature_items as $f_index => $feat ) : 
                                $feat_name = ! empty( $feat['name'] ) ? $feat['name'] : '';
                                $feat_slug = ! empty( $feat['slug'] ) ? sanitize_title( $feat['slug'] ) : sanitize_title( $feat_name );
                                if ( empty( $feat_name ) ) {
                                    continue;
                                }
                                $feat_id = 'featFilter_' . $f_index . '_' . esc_attr( $feat_slug );
                            ?>
                                <li class="filter-checkbox-item">
                                    <input class="form-check-input feature-filter" type="checkbox" id="<?php echo esc_attr( $feat_id ); ?>" data-feature="<?php echo esc_attr( $feat_slug ); ?>">
                                    <label for="<?php echo esc_attr( $feat_id ); ?>"><?php echo esc_html( strtoupper( $feat_name ) ); ?></label>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>

                    <!-- Clear Filters Button -->
                    <?php if ( ! empty( $clear_filters_btn_text ) ) : ?>
                        <button id="clearFiltersBtn" class="btn-clear-filters" type="button">
                            <i class="bi bi-arrow-counterclockwise"></i> <?php echo esc_html( $clear_filters_btn_text ); ?>
                        </button>
                    <?php endif; ?>
                </div>
            </div>

            <!-- ==========================================
                 RIGHT: 3-COLUMN PRODUCT GRID
                 ========================================== -->
            <div class="col-lg-9 col-md-8">
                <div class="row g-4" id="productsGrid">
                    <?php
                    if ( ! empty( $products_list ) ) :
                        foreach ( $products_list as $prod_idx => $product ) :
                            $prod_id    = $product->get_id();
                            $prod_name  = $product->get_name();
                            $prod_desc  = $product->get_short_description();
                            if ( empty( $prod_desc ) ) {
                                $prod_desc = wp_trim_words( $product->get_description(), 16, '...' );
                            }
                            $prod_url   = get_permalink( $prod_id );
                            $prod_img_id = $product->get_image_id();
                            $prod_img   = $prod_img_id ? wp_get_attachment_image_url( $prod_img_id, 'large' ) : wc_placeholder_img_src();
                            $prod_price = (float) $product->get_price();
                            $prod_date  = $product->get_date_created() ? $product->get_date_created()->getTimestamp() : 0;

                            // Retrieve category terms and build slug attribute string
                            $cat_terms = get_the_terms( $prod_id, 'product_cat' );
                            $cat_slugs = array();
                            $primary_cat_name = '';
                            if ( ! empty( $cat_terms ) && ! is_wp_error( $cat_terms ) ) {
                                foreach ( $cat_terms as $ct ) {
                                    if ( 'uncategorized' !== $ct->slug ) {
                                        $cat_slugs[] = $ct->slug;
                                        if ( empty( $primary_cat_name ) ) {
                                            $primary_cat_name = $ct->name;
                                        }
                                    }
                                }
                            }
                            $cat_data_attr = implode( ' ', $cat_slugs );

                            $is_initial_visible = true;
                            if ( ! empty( $active_cat_param ) ) {
                                $is_initial_visible = in_array( $active_cat_param, $cat_slugs, true );
                            }
                            ?>
                            <div class="col-xl-4 col-md-6 product-item-col" 
                                 data-category="<?php echo esc_attr( $cat_data_attr ); ?>" 
                                 data-price="<?php echo esc_attr( $prod_price ); ?>" 
                                 data-date="<?php echo esc_attr( $prod_date ); ?>" 
                                 data-index="<?php echo esc_attr( $prod_idx ); ?>"
                                 <?php echo ! $is_initial_visible ? 'style="display:none;"' : ''; ?>>
                                <div class="product-grid-card">
                                    <div class="product-thumb-wrapper">
                                        <img src="<?php echo esc_url( $prod_img ); ?>" alt="<?php echo esc_attr( $prod_name ); ?>" loading="lazy">
                                        <button class="product-wishlist-btn" aria-label="<?php esc_attr_e( 'Add to Wishlist', 'bespoke-blocks' ); ?>" title="<?php esc_attr_e( 'Wishlist', 'bespoke-blocks' ); ?>" data-product-id="<?php echo esc_attr( $prod_id ); ?>">
                                            <i class="bi bi-heart"></i>
                                        </button>
                                    </div>
                                    <div class="product-card-body">
                                        <?php if ( ! empty( $primary_cat_name ) ) : ?>
                                            <span class="product-category-tag"><?php echo esc_html( strtoupper( $primary_cat_name ) ); ?></span>
                                        <?php endif; ?>
                                        <h3 class="product-card-title"><?php echo esc_html( $prod_name ); ?></h3>
                                        <?php if ( ! empty( $prod_desc ) ) : ?>
                                            <p><?php echo wp_kses_post( $prod_desc ); ?></p>
                                        <?php endif; ?>
                                        <div class="product-card-actions">
                                            <?php if ( ! empty( $view_details_btn_text ) ) : ?>
                                                <a href="<?php echo esc_url( $prod_url ); ?>" class="btn-card-details"><?php echo esc_html( $view_details_btn_text ); ?></a>
                                            <?php endif; ?>
                                            <?php if ( ! empty( $enquiry_btn_text ) ) : ?>
                                                <?php
                                                $is_card_wcce_active = class_exists( 'WCCE_Catalog_Mode' ) && WCCE_Catalog_Mode::is_product_in_catalog_mode( $product );
                                                if ( $is_card_wcce_active ) :
                                                    $card_price_html  = $product ? wp_strip_all_tags( $product->get_price_html() ) : '';
                                                    $card_is_variable = ( $product && $product->is_type( 'variable' ) ) ? '1' : '0';
                                                    $card_sku         = $product ? $product->get_sku() : '';
                                                ?>
                                                    <button type="button" 
                                                            class="btn-card-enquiry wcce-enquire-btn wcce-context-loop" 
                                                            data-product-id="<?php echo esc_attr( $prod_id ); ?>" 
                                                            data-product-title="<?php echo esc_attr( $prod_name ); ?>" 
                                                            data-product-url="<?php echo esc_url( $prod_url ); ?>" 
                                                            data-product-sku="<?php echo esc_attr( $card_sku ); ?>" 
                                                            data-product-image="<?php echo esc_url( $prod_img ); ?>" 
                                                            data-product-price="<?php echo esc_attr( $card_price_html ); ?>" 
                                                            data-is-variable="<?php echo esc_attr( $card_is_variable ); ?>"
                                                            aria-label="<?php echo esc_attr( sprintf( __( 'Enquire about %s', 'bespoke-blocks' ), $prod_name ) ); ?>">
                                                        <?php echo esc_html( $enquiry_btn_text ); ?>
                                                    </button>
                                                <?php else : ?>
                                                    <button type="button" class="btn-card-enquiry" data-bs-toggle="modal" data-bs-target="#enquireModal" data-product-title="<?php echo esc_attr( $prod_name ); ?>">
                                                        <?php echo esc_html( $enquiry_btn_text ); ?>
                                                    </button>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php
                        endforeach;
                    else :
                        ?>
                        <div class="col-12 py-5 text-center">
                            <p class="text-muted fs-5 mb-0"><?php esc_html_e( 'No products found.', 'bespoke-blocks' ); ?></p>
                        </div>
                        <?php
                    endif;
                    ?>
                </div>

                <!-- Custom Pagination -->
                <div class="listing-pagination" id="listingPagination">
                    <!-- Populated dynamically via JS based on products count -->
                </div>
            </div>
        </div>
    </div>
</section>
