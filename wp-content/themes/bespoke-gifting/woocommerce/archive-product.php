<?php
/**
 * The Template for displaying product archives, including the main shop page
 * and product category / tag taxonomy archives.
 *
 * @package Bespoke_Gifting
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

get_header( 'shop' );

// Retrieve Current Queried Object for category/tag archives
$current_term    = get_queried_object();
$page_pretitle   = __( 'OUR PRODUCTS', 'bespoke-gifting' );
$page_title      = __( 'Thoughtful Gifts<br>For <span class="highlight">Every Occasion</span>', 'bespoke-gifting' );
$page_desc       = __( 'Explore our curated collection of premium corporate gifts, crafted to make your brand, relationships and special moments truly memorable.', 'bespoke-gifting' );
$active_cat_slug = '';

if ( is_product_category() && ! empty( $current_term->name ) ) {
    $page_pretitle   = __( 'CURATED COLLECTION', 'bespoke-gifting' );
    $cat_name        = $current_term->name;
    $words           = explode( ' ', trim( $cat_name ) );
    if ( count( $words ) > 1 ) {
        $last_word   = array_pop( $words );
        $page_title  = esc_html( implode( ' ', $words ) ) . ' <span class="highlight">' . esc_html( $last_word ) . '</span>';
    } else {
        $page_title  = '<span class="highlight">' . esc_html( $cat_name ) . '</span>';
    }
    if ( ! empty( $current_term->description ) ) {
        $page_desc   = $current_term->description;
    }
    $active_cat_slug = $current_term->slug;
} elseif ( is_product_tag() && ! empty( $current_term->name ) ) {
    $page_pretitle   = __( 'TAGGED COLLECTION', 'bespoke-gifting' );
    $tag_name        = $current_term->name;
    $words           = explode( ' ', trim( $tag_name ) );
    if ( count( $words ) > 1 ) {
        $last_word   = array_pop( $words );
        $page_title  = esc_html( implode( ' ', $words ) ) . ' <span class="highlight">' . esc_html( $last_word ) . '</span>';
    } else {
        $page_title  = '<span class="highlight">' . esc_html( $tag_name ) . '</span>';
    }
    if ( ! empty( $current_term->description ) ) {
        $page_desc   = $current_term->description;
    }
} elseif ( isset( $_GET['category'] ) ) {
    $active_cat_slug = sanitize_title( wp_unslash( $_GET['category'] ) );
}

// 1. Fetch all products to support instant client-side filtering, sorting & pagination
$total_products_count = 0;
$products_list        = array();
if ( function_exists( 'wc_get_products' ) ) {
    $products_list = wc_get_products( array(
        'status'  => 'publish',
        'limit'   => -1,
        'orderby' => 'date',
        'order'   => 'DESC',
    ) );
    $total_products_count = count( $products_list );
}

// Count products matching active category for initial count label
$matching_initial_count = 0;
if ( ! empty( $active_cat_slug ) ) {
    foreach ( $products_list as $prod ) {
        $terms = get_the_terms( $prod->get_id(), 'product_cat' );
        if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
            foreach ( $terms as $t ) {
                if ( $t->slug === $active_cat_slug ) {
                    $matching_initial_count++;
                    break;
                }
            }
        }
    }
} else {
    $matching_initial_count = $total_products_count;
}

// 2. Fetch categories for sidebar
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
?>

<main id="primary" class="site-main">
    <!-- Hero Banner -->
    <section class="listing-hero-section" data-aos="fade-up">
        <div class="listing-hero-bg-img">
            <img src="<?php echo esc_url( get_template_directory_uri() . '/assets/images/listing-hero.png' ); ?>" alt="<?php esc_attr_e( 'Curated Bespoke Gift Hampers', 'bespoke-gifting' ); ?>" loading="eager">
        </div>
        <div class="container-fluid px-lg-5 px-3 position-relative" style="z-index: 2;">
            <div class="row align-items-center">
                <div class="col-lg-6 col-md-8">
                    <span class="listing-hero-pretitle"><?php echo esc_html( $page_pretitle ); ?></span>
                    <h1 class="listing-hero-title"><?php echo wp_kses_post( $page_title ); ?></h1>
                    <p><?php echo wp_kses_post( $page_desc ); ?></p>
                </div>
            </div>
        </div>
    </section>

    <!-- Main Listing Section -->
    <section class="listing-main-section">
        <div class="container-fluid px-lg-5 px-3">
            <!-- Filter Header Bar -->
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 pb-2 border-bottom">
                <div>
                    <h2 class="filters-header-title mb-0"><?php esc_html_e( 'FILTERS OPTIONS', 'bespoke-gifting' ); ?></h2>
                </div>
                <div class="d-flex align-items-center gap-3 mt-2 mt-md-0">
                    <span id="productCountText" class="text-muted small fw-medium" data-total="<?php echo esc_attr( $total_products_count ); ?>" data-perpage="12">
                        <?php
                        $initial_shown = min( 12, $matching_initial_count );
                        if ( $matching_initial_count === 0 ) {
                            esc_html_e( 'No products matching filters', 'bespoke-gifting' );
                        } else {
                            printf( esc_html__( 'Showing 1-%1$d of %2$d products', 'bespoke-gifting' ), $initial_shown, $matching_initial_count );
                        }
                        ?>
                    </span>
                    <div class="d-flex align-items-center gap-2">
                        <label for="sortSelect" class="small fw-semibold text-nowrap"><?php esc_html_e( 'Sort by:', 'bespoke-gifting' ); ?></label>
                        <select id="sortSelect" class="form-select listing-sort-select">
                            <option value="featured" selected><?php esc_html_e( 'Featured', 'bespoke-gifting' ); ?></option>
                            <option value="price_asc"><?php esc_html_e( 'Price: Low to High', 'bespoke-gifting' ); ?></option>
                            <option value="price_desc"><?php esc_html_e( 'Price: High to Low', 'bespoke-gifting' ); ?></option>
                            <option value="date_desc"><?php esc_html_e( 'Newest Arrivals', 'bespoke-gifting' ); ?></option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="row g-4 align-items-start">
                <!-- Filter Sidebar -->
                <div class="col-lg-3 col-md-4">
                    <div class="filter-sidebar-card">
                        <?php if ( ! empty( $product_categories ) ) : ?>
                            <h3 class="filter-group-title"><?php esc_html_e( 'CATEGORIES', 'bespoke-gifting' ); ?></h3>
                            <ul class="filter-checkbox-list">
                                <?php foreach ( $product_categories as $cat ) : 
                                    $cat_id     = 'catFilter_' . esc_attr( $cat->slug );
                                    $is_checked = ( ! empty( $active_cat_slug ) && $active_cat_slug === $cat->slug );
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
                            <div class="filter-divider"></div>
                        <?php endif; ?>

                        <h3 class="filter-group-title"><?php esc_html_e( 'OCCASION', 'bespoke-gifting' ); ?></h3>
                        <ul class="filter-checkbox-list">
                            <li class="filter-checkbox-item">
                                <input class="form-check-input occasion-filter" type="checkbox" id="occDiwali" data-occasion="diwali">
                                <label for="occDiwali"><?php esc_html_e( 'DIWALI', 'bespoke-gifting' ); ?></label>
                            </li>
                            <li class="filter-checkbox-item">
                                <input class="form-check-input occasion-filter" type="checkbox" id="occChristmas" data-occasion="christmas">
                                <label for="occChristmas"><?php esc_html_e( 'CHRISTMAS', 'bespoke-gifting' ); ?></label>
                            </li>
                            <li class="filter-checkbox-item">
                                <input class="form-check-input occasion-filter" type="checkbox" id="occNewYear" data-occasion="newyear">
                                <label for="occNewYear"><?php esc_html_e( 'NEW YEAR', 'bespoke-gifting' ); ?></label>
                            </li>
                            <li class="filter-checkbox-item">
                                <input class="form-check-input occasion-filter" type="checkbox" id="occWedding" data-occasion="wedding">
                                <label for="occWedding"><?php esc_html_e( 'WEDDING', 'bespoke-gifting' ); ?></label>
                            </li>
                            <li class="filter-checkbox-item">
                                <input class="form-check-input occasion-filter" type="checkbox" id="occCorporateEvents" data-occasion="corporate">
                                <label for="occCorporateEvents"><?php esc_html_e( 'CORPORATE EVENTS', 'bespoke-gifting' ); ?></label>
                            </li>
                        </ul>

                        <div class="filter-divider"></div>

                        <h3 class="filter-group-title"><?php esc_html_e( 'KEY FEATURES', 'bespoke-gifting' ); ?></h3>
                        <ul class="filter-checkbox-list">
                            <li class="filter-checkbox-item">
                                <input class="form-check-input feature-filter" type="checkbox" id="featPackaging" data-feature="packaging">
                                <label for="featPackaging"><?php esc_html_e( 'PREMIUM PACKAGING', 'bespoke-gifting' ); ?></label>
                            </li>
                            <li class="filter-checkbox-item">
                                <input class="form-check-input feature-filter" type="checkbox" id="featBranding" data-feature="branding">
                                <label for="featBranding"><?php esc_html_e( 'CUSTOM BRANDING', 'bespoke-gifting' ); ?></label>
                            </li>
                            <li class="filter-checkbox-item">
                                <input class="form-check-input feature-filter" type="checkbox" id="featEco" data-feature="eco">
                                <label for="featEco"><?php esc_html_e( 'ECO-FRIENDLY', 'bespoke-gifting' ); ?></label>
                            </li>
                            <li class="filter-checkbox-item">
                                <input class="form-check-input feature-filter" type="checkbox" id="featDelivery" data-feature="delivery">
                                <label for="featDelivery"><?php esc_html_e( 'PAN INDIA DELIVERY', 'bespoke-gifting' ); ?></label>
                            </li>
                        </ul>

                        <button id="clearFiltersBtn" class="btn-clear-filters" type="button">
                            <i class="bi bi-arrow-counterclockwise"></i> <?php esc_html_e( 'CLEAR FILTERS', 'bespoke-gifting' ); ?>
                        </button>
                    </div>
                </div>

                <!-- Product Grid -->
                <div class="col-lg-9 col-md-8">
                    <div class="row g-4" id="productsGrid">
                        <?php
                        if ( ! empty( $products_list ) ) :
                            foreach ( $products_list as $prod_idx => $product ) :
                                $prod_id     = $product->get_id();
                                $prod_name   = $product->get_name();
                                $prod_desc   = $product->get_short_description();
                                if ( empty( $prod_desc ) ) {
                                    $prod_desc = wp_trim_words( $product->get_description(), 16, '...' );
                                }
                                $prod_url    = get_permalink( $prod_id );
                                $prod_img_id = $product->get_image_id();
                                $prod_img    = $prod_img_id ? wp_get_attachment_image_url( $prod_img_id, 'large' ) : wc_placeholder_img_src();
                                $prod_price  = (float) $product->get_price();
                                $prod_date   = $product->get_date_created() ? $product->get_date_created()->getTimestamp() : 0;

                                $cat_terms   = get_the_terms( $prod_id, 'product_cat' );
                                $cat_slugs   = array();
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
                                if ( ! empty( $active_cat_slug ) ) {
                                    $is_initial_visible = in_array( $active_cat_slug, $cat_slugs, true );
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
                                            <button class="product-wishlist-btn" aria-label="<?php esc_attr_e( 'Add to Wishlist', 'bespoke-gifting' ); ?>" title="<?php esc_attr_e( 'Wishlist', 'bespoke-gifting' ); ?>" data-product-id="<?php echo esc_attr( $prod_id ); ?>">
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
                                                <a href="<?php echo esc_url( $prod_url ); ?>" class="btn-card-details"><?php esc_html_e( 'View Details', 'bespoke-gifting' ); ?></a>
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
                                                            aria-label="<?php echo esc_attr( sprintf( __( 'Enquire about %s', 'bespoke-gifting' ), $prod_name ) ); ?>">
                                                        <?php esc_html_e( 'Send Enquiry', 'bespoke-gifting' ); ?>
                                                    </button>
                                                <?php else : ?>
                                                    <button type="button" class="btn-card-enquiry" data-bs-toggle="modal" data-bs-target="#enquireModal" data-product-title="<?php echo esc_attr( $prod_name ); ?>">
                                                        <?php esc_html_e( 'Send Enquiry', 'bespoke-gifting' ); ?>
                                                    </button>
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
                                <p class="text-muted fs-5 mb-0"><?php esc_html_e( 'No products found matching your selection.', 'bespoke-gifting' ); ?></p>
                            </div>
                            <?php
                        endif;
                        ?>
                    </div>

                    <div class="listing-pagination" id="listingPagination">
                        <!-- Populated dynamically by JS -->
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Bottom Custom Solution Banner -->
    <section class="custom-solution-banner position-relative" data-aos="fade-up">
        <div class="container-fluid px-lg-5 px-3 position-relative" style="z-index: 2;">
            <div class="row align-items-center justify-content-between g-4">
                <div class="col-lg-9 col-md-8 d-flex align-items-center gap-4">
                    <div class="d-none d-sm-block flex-shrink-0">
                        <img src="<?php echo esc_url( get_template_directory_uri() . '/assets/images/cta-gift-icon.png' ); ?>" alt="" class="custom-solution-gift-icon" aria-hidden="true">
                    </div>
                    <div>
                        <span class="custom-solution-pretitle"><?php esc_html_e( 'NEED A CUSTOM GIFT SOLUTION?', 'bespoke-gifting' ); ?></span>
                        <h2 class="custom-solution-title"><?php esc_html_e( "Let's Create Something Meaningful Together", 'bespoke-gifting' ); ?></h2>
                        <p><?php esc_html_e( 'Have a special request or need a customized gift? Get in touch with our team.', 'bespoke-gifting' ); ?></p>
                    </div>
                </div>
                <div class="col-lg-3 col-md-4 text-md-end">
                    <a href="#enquireModal" data-bs-toggle="modal" class="custom-solution-btn">
                        <?php esc_html_e( 'ENQUIRE NOW', 'bespoke-gifting' ); ?>
                        <svg width="18" height="14" viewBox="0 0 18 14" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M1 7H17M17 7L11 1M17 7L11 13" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </a>
                </div>
            </div>
        </div>
        <img src="<?php echo esc_url( get_template_directory_uri() . '/assets/images/cta-botanical.png' ); ?>" alt="" class="custom-solution-botanical" aria-hidden="true">
    </section>
</main>

<?php
get_footer( 'shop' );
