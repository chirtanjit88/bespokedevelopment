<?php
/**
 * The Template for displaying all single products
 *
 * @package Bespoke_Gifting
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

get_header( 'shop' );

while ( have_posts() ) :
    the_post();

    global $product;
    if ( empty( $product ) || ! is_a( $product, 'WC_Product' ) ) {
        $product = wc_get_product( get_the_ID() );
    }

    $product_id = get_the_ID();
    $raw_title  = get_the_title();

    // 1. Category Pretitle (Dynamic from product_cat)
    $category_pretitle = '';
    $terms             = get_the_terms( $product_id, 'product_cat' );
    if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
        foreach ( $terms as $term ) {
            if ( 'uncategorized' !== $term->slug ) {
                $category_pretitle = strtoupper( $term->name );
                break;
            }
        }
    }

    // 2. Title with 2-line formatting
    if ( strpos( $raw_title, "\n" ) !== false ) {
        $product_title_html = nl2br( esc_html( $raw_title ) );
    } elseif ( strpos( $raw_title, 'Corporate Gift' ) !== false ) {
        $product_title_html = str_replace( 'Corporate Gift', 'Corporate<br>Gift', esc_html( $raw_title ) );
    } elseif ( strpos( $raw_title, 'Conference Gift' ) !== false ) {
        $product_title_html = str_replace( 'Conference Gift', 'Conference<br>Gift', esc_html( $raw_title ) );
    } else {
        $words = explode( ' ', $raw_title );
        if ( count( $words ) >= 3 ) {
            $mid                = (int) ceil( count( $words ) / 2 );
            $product_title_html = esc_html( implode( ' ', array_slice( $words, 0, $mid ) ) ) . '<br>' . esc_html( implode( ' ', array_slice( $words, $mid ) ) );
        } else {
            $product_title_html = esc_html( $raw_title );
        }
    }

    // 3. Hero Paragraph Description (Dynamic from WooCommerce short description)
    $hero_desc = $product ? trim( (string) $product->get_short_description() ) : '';

    // 4. Stock Status (Dynamic from WooCommerce)
    $is_in_stock = $product ? $product->is_in_stock() : true;
    $stock_label = $is_in_stock ? __( 'In Stock', 'bespoke-gifting' ) : __( 'Out of Stock', 'bespoke-gifting' );

    // 5. Gallery Images (Dynamic: Featured Image + Gallery Images)
    $featured_id     = $product ? $product->get_image_id() : 0;
    $gallery_img_ids = $product ? $product->get_gallery_image_ids() : array();

    $all_image_ids = array();
    if ( $featured_id ) {
        $all_image_ids[] = (int) $featured_id;
    }
    if ( ! empty( $gallery_img_ids ) ) {
        foreach ( $gallery_img_ids as $gid ) {
            $gid = (int) $gid;
            if ( $gid && ! in_array( $gid, $all_image_ids, true ) ) {
                $all_image_ids[] = $gid;
            }
        }
    }

    $thumb_images = array();
    foreach ( $all_image_ids as $img_id ) {
        $img_url = wp_get_attachment_image_url( $img_id, 'full' );
        if ( $img_url ) {
            $thumb_images[] = $img_url;
        }
    }

    $main_gallery_src = ! empty( $thumb_images ) ? $thumb_images[0] : wc_placeholder_img_src( 'full' );

    // 6. Overview Tab Fields (Dynamic from ACF + WooCommerce content)
    $overview_heading     = function_exists( 'get_field' ) ? trim( (string) get_field( 'overview_heading' ) ) : '';
    $custom_overview_desc = function_exists( 'get_field' ) ? trim( (string) get_field( 'overview_description' ) ) : '';
    $raw_long_desc        = trim( (string) get_the_content() );
    $final_overview_desc  = ! empty( $custom_overview_desc ) ? $custom_overview_desc : $raw_long_desc;
    $checklist_items      = function_exists( 'get_field' ) ? get_field( 'overview_checklist' ) : array();
    $checklist_items      = is_array( $checklist_items ) ? array_values( array_filter( $checklist_items, function ( $item ) {
        return ! empty( $item['feature_text'] );
    } ) ) : array();

    // 7. What's Inside Fields (Dynamic from ACF)
    $whats_inside_title = function_exists( 'get_field' ) ? trim( (string) get_field( 'whats_inside_title' ) ) : '';
    $inside_items       = function_exists( 'get_field' ) ? get_field( 'whats_inside_items' ) : array();
    $inside_items       = is_array( $inside_items ) ? array_values( array_filter( $inside_items, function ( $item ) {
        return ! empty( $item['item_title'] ) || ! empty( $item['item_image'] ) || ! empty( $item['item_quantity'] );
    } ) ) : array();

    // 8. Specifications Fields (Dynamic from ACF + WooCommerce attributes)
    $specs_title = function_exists( 'get_field' ) ? trim( (string) get_field( 'specs_title' ) ) : '';

    $custom_dims  = function_exists( 'get_field' ) ? trim( (string) get_field( 'spec_box_dimensions' ) ) : '';
    $display_dims = '';
    if ( ! empty( $custom_dims ) ) {
        $display_dims = $custom_dims;
    } elseif ( $product ) {
        $dims = $product->get_dimensions( false );
        if ( ! empty( $dims ) && ( ! empty( $dims['length'] ) || ! empty( $dims['width'] ) || ! empty( $dims['height'] ) ) ) {
            $display_dims = $product->get_dimensions();
        }
    }

    $custom_weight  = function_exists( 'get_field' ) ? trim( (string) get_field( 'spec_weight' ) ) : '';
    $display_weight = '';
    if ( ! empty( $custom_weight ) ) {
        $display_weight = $custom_weight;
    } elseif ( $product ) {
        $raw_weight = $product->get_weight();
        if ( ! empty( $raw_weight ) ) {
            $display_weight = $raw_weight . ' ' . get_option( 'woocommerce_weight_unit', 'kg' );
        }
    }

    $display_packaging  = function_exists( 'get_field' ) ? trim( (string) get_field( 'spec_packaging' ) ) : '';
    $display_shelf_life = function_exists( 'get_field' ) ? trim( (string) get_field( 'spec_shelf_life' ) ) : '';
    $display_moq        = function_exists( 'get_field' ) ? trim( (string) get_field( 'spec_moq' ) ) : '';

    $additional_specs = function_exists( 'get_field' ) ? get_field( 'additional_specs' ) : array();
    $additional_specs = is_array( $additional_specs ) ? array_values( array_filter( $additional_specs, function ( $spec ) {
        return ! empty( $spec['label'] ) && ! empty( $spec['value'] );
    } ) ) : array();

    $has_specs = ! empty( $display_dims ) || ! empty( $display_weight ) || ! empty( $display_packaging ) || ! empty( $display_shelf_life ) || ! empty( $display_moq ) || ! empty( $additional_specs );

    // 9. Shipping & Delivery Fields (Dynamic from ACF)
    $shipping_heading = function_exists( 'get_field' ) ? trim( (string) get_field( 'shipping_heading' ) ) : '';
    $shipping_content = function_exists( 'get_field' ) ? trim( (string) get_field( 'shipping_content' ) ) : '';
    $has_shipping     = ! empty( $shipping_heading ) || ! empty( $shipping_content );

    $has_overview = ! empty( $overview_heading ) || ! empty( $final_overview_desc ) || ! empty( $checklist_items ) || ! empty( $inside_items ) || $has_specs;

    // 10. Product FAQs (Dynamic from ACF)
    $product_faqs = function_exists( 'get_field' ) ? get_field( 'product_faqs' ) : array();
    $product_faqs = is_array( $product_faqs ) ? array_values( array_filter( $product_faqs, function ( $faq ) {
        return ! empty( $faq['question'] );
    } ) ) : array();

    // 11. Related Products (Dynamic from WooCommerce)
    $related_ids = function_exists( 'wc_get_related_products' ) ? wc_get_related_products( $product_id, 5 ) : array();
    if ( empty( $related_ids ) && function_exists( 'wc_get_products' ) ) {
        $related_ids = wc_get_products( array(
            'status'  => 'publish',
            'limit'   => 5,
            'exclude' => array( $product_id ),
            'return'  => 'ids',
        ) );
    }
    ?>

    <main id="primary" class="site-main product-details-main">
        <!-- ==========================================================================
             PRODUCT DETAILS HERO & GALLERY SECTION
             ========================================================================== -->
        <section class="product-details-hero" data-aos="fade-up">
            <div class="container-fluid px-lg-5 px-3">
                <div class="row g-4 g-lg-5 align-items-center">
                    <!-- Left: Product Image Gallery -->
                    <div class="col-lg-7">
                        <div class="d-flex flex-column-reverse flex-sm-row gap-3">
                            <?php if ( count( $thumb_images ) > 1 ) : ?>
                                <!-- Vertical Thumbnail Column -->
                                <div class="gallery-thumbs-col d-flex flex-row flex-sm-column justify-content-start">
                                    <?php foreach ( $thumb_images as $idx => $turl ) : ?>
                                        <div class="gallery-thumb-item <?php echo 0 === $idx ? 'active' : ''; ?>" title="<?php echo esc_attr( sprintf( __( 'View Image %d', 'bespoke-gifting' ), $idx + 1 ) ); ?>">
                                            <img src="<?php echo esc_url( $turl ); ?>" alt="<?php echo esc_attr( $raw_title . ' ' . ( $idx + 1 ) ); ?>">
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>

                            <!-- Main Large Featured Image -->
                            <div class="gallery-main-wrapper flex-grow-1">
                                <img id="mainGalleryImg" src="<?php echo esc_url( $main_gallery_src ); ?>" alt="<?php echo esc_attr( $raw_title ); ?>" loading="eager">
                                <button class="product-wishlist-btn" aria-label="<?php esc_attr_e( 'Add to Wishlist', 'bespoke-gifting' ); ?>" title="<?php esc_attr_e( 'Add to Wishlist', 'bespoke-gifting' ); ?>" data-product-id="<?php echo esc_attr( $product_id ); ?>">
                                    <i class="bi bi-heart"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Right: Product Purchase & Overview Info -->
                    <div class="col-lg-5">
                        <div class="ps-lg-2">
                            <?php if ( ! empty( $category_pretitle ) ) : ?>
                                <span class="section-pretitle mb-2"><?php echo esc_html( $category_pretitle ); ?></span>
                            <?php endif; ?>

                            <h1 class="product-detail-title">
                                <?php echo $product_title_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                            </h1>

                            <?php if ( ! empty( $hero_desc ) ) : ?>
                                <p>
                                    <?php echo wp_kses_post( $hero_desc ); ?>
                                </p>
                            <?php endif; ?>

                            <!-- Stock Availability Badge -->
                            <div class="stock-status-badge">
                                <span class="stock-dot" <?php echo ! $is_in_stock ? 'style="background-color: #d9534f;"' : ''; ?>></span>
                                <?php echo esc_html( $stock_label ); ?>
                            </div>

                            <!-- Quantity Selector -->
                            <div class="quantity-control-group">
                                <label for="qtyInput"><?php esc_html_e( 'Quantity', 'bespoke-gifting' ); ?></label>
                                <div class="quantity-counter">
                                    <button type="button" id="btnQtyPlus" aria-label="<?php esc_attr_e( 'Increase quantity', 'bespoke-gifting' ); ?>">+</button>
                                    <input type="text" id="qtyInput" value="1" readonly>
                                    <button type="button" id="btnQtyMinus" aria-label="<?php esc_attr_e( 'Decrease quantity', 'bespoke-gifting' ); ?>">−</button>
                                </div>
                            </div>

                            <!-- Action CTAs -->
                            <div class="mt-2">
                                <?php
                                $is_wcce_active = class_exists( 'WCCE_Catalog_Mode' ) && WCCE_Catalog_Mode::is_product_in_catalog_mode( $product );
                                if ( $is_wcce_active ) :
                                    $btn_featured_id = $product ? $product->get_image_id() : 0;
                                    $btn_img_url     = $btn_featured_id ? wp_get_attachment_image_url( $btn_featured_id, 'woocommerce_thumbnail' ) : $main_gallery_src;
                                    $btn_price_html  = $product ? wp_strip_all_tags( $product->get_price_html() ) : '';
                                    $btn_is_variable = ( $product && $product->is_type( 'variable' ) ) ? '1' : '0';
                                    $btn_sku         = $product ? $product->get_sku() : '';
                                    $btn_url         = get_permalink( $product_id );
                                ?>
                                    <button type="button"
                                            class="btn-detail-enquire wcce-enquire-btn wcce-context-single"
                                            data-product-id="<?php echo esc_attr( $product_id ); ?>"
                                            data-product-title="<?php echo esc_attr( $raw_title ); ?>"
                                            data-product-url="<?php echo esc_url( $btn_url ); ?>"
                                            data-product-sku="<?php echo esc_attr( $btn_sku ); ?>"
                                            data-product-image="<?php echo esc_url( $btn_img_url ); ?>"
                                            data-product-price="<?php echo esc_attr( $btn_price_html ); ?>"
                                            data-is-variable="<?php echo esc_attr( $btn_is_variable ); ?>"
                                            aria-label="<?php echo esc_attr( sprintf( __( 'Enquire about %s', 'bespoke-gifting' ), $raw_title ) ); ?>">
                                        <?php esc_html_e( 'ENQUIRE NOW', 'bespoke-gifting' ); ?> <i class="bi bi-arrow-right ms-1"></i>
                                    </button>
                                <?php else : ?>
                                    <button type="button" class="btn-detail-enquire" data-bs-toggle="modal" data-bs-target="#enquireModal" data-product-title="<?php echo esc_attr( $raw_title ); ?>">
                                        <?php esc_html_e( 'ENQUIRE NOW', 'bespoke-gifting' ); ?> <i class="bi bi-arrow-right ms-1"></i>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <?php if ( $has_overview || $has_shipping ) : ?>
            <!-- ==========================================================================
                 TABS: OVERVIEW & SHIPPING
                 ========================================================================== -->
            <section class="product-tabs-section" data-aos="fade-up">
                <div class="container-fluid px-lg-5 px-3">
                    <!-- Navigation Tabs -->
                    <div class="product-nav-tabs">
                        <?php if ( $has_overview ) : ?>
                            <a class="product-tab-link active" data-tab="overview"><?php esc_html_e( 'Overview', 'bespoke-gifting' ); ?></a>
                        <?php endif; ?>
                        <?php if ( $has_shipping ) : ?>
                            <a class="product-tab-link <?php echo ! $has_overview ? 'active' : ''; ?>" data-tab="shipping"><?php esc_html_e( 'Shipping & Delivery', 'bespoke-gifting' ); ?></a>
                        <?php endif; ?>
                    </div>

                    <?php if ( $has_overview ) : ?>
                        <!-- Tab Content: Overview -->
                        <div id="overviewTabContent">
                            <div class="row g-4 g-lg-5 align-items-start">
                                <?php if ( ! empty( $overview_heading ) || ! empty( $final_overview_desc ) || ! empty( $checklist_items ) ) : ?>
                                    <!-- Column 1: Value Proposition & Checklist -->
                                    <div class="col-lg-4 col-md-6">
                                        <?php if ( ! empty( $overview_heading ) ) : ?>
                                            <h3 class="specs-section-title">
                                                <?php echo esc_html( $overview_heading ); ?>
                                            </h3>
                                        <?php endif; ?>

                                        <?php if ( ! empty( $final_overview_desc ) ) : ?>
                                            <div class="overview-description">
                                                <?php echo wp_kses_post( $final_overview_desc ); ?>
                                            </div>
                                        <?php endif; ?>

                                        <?php if ( ! empty( $checklist_items ) ) : ?>
                                            <div class="checklist-features">
                                                <?php foreach ( $checklist_items as $c_item ) : ?>
                                                    <div class="checklist-feature-item">
                                                        <i class="bi bi-check-square-fill"></i>
                                                        <span><?php echo esc_html( $c_item['feature_text'] ); ?></span>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>

                                <?php if ( ! empty( $inside_items ) ) : ?>
                                    <!-- Column 2: What's Inside Itemized List -->
                                    <div class="col-lg-4 col-md-6">
                                        <?php if ( ! empty( $whats_inside_title ) ) : ?>
                                            <h3 class="specs-section-title"><?php echo esc_html( $whats_inside_title ); ?></h3>
                                        <?php endif; ?>
                                        <ul class="inside-items-list">
                                            <?php foreach ( $inside_items as $i_item ) :
                                                $item_img_src = '';
                                                if ( ! empty( $i_item['item_image'] ) ) {
                                                    if ( is_array( $i_item['item_image'] ) && ! empty( $i_item['item_image']['url'] ) ) {
                                                        $item_img_src = $i_item['item_image']['url'];
                                                    } elseif ( is_numeric( $i_item['item_image'] ) ) {
                                                        $item_img_src = wp_get_attachment_image_url( $i_item['item_image'], 'thumbnail' );
                                                    } elseif ( is_string( $i_item['item_image'] ) ) {
                                                        $item_img_src = $i_item['item_image'];
                                                    }
                                                }
                                                $item_title = ! empty( $i_item['item_title'] ) ? $i_item['item_title'] : '';
                                                $item_qty   = ! empty( $i_item['item_quantity'] ) ? $i_item['item_quantity'] : '';
                                            ?>
                                                <li class="inside-item">
                                                    <?php if ( ! empty( $item_img_src ) ) : ?>
                                                        <img src="<?php echo esc_url( $item_img_src ); ?>" alt="<?php echo esc_attr( $item_title ); ?>" class="inside-item-thumb">
                                                    <?php endif; ?>
                                                    <div>
                                                        <?php if ( ! empty( $item_title ) ) : ?>
                                                            <div class="inside-item-title"><?php echo esc_html( $item_title ); ?></div>
                                                        <?php endif; ?>
                                                        <?php if ( ! empty( $item_qty ) ) : ?>
                                                            <div class="inside-item-qty"><?php echo esc_html( $item_qty ); ?></div>
                                                        <?php endif; ?>
                                                    </div>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>
                                <?php endif; ?>

                                <?php if ( $has_specs ) : ?>
                                    <!-- Column 3: Product Specifications Table -->
                                    <div class="col-lg-4 col-md-12">
                                        <div class="specs-table-card">
                                            <?php if ( ! empty( $specs_title ) ) : ?>
                                                <h3 class="specs-section-title mb-3" style="font-size: 1.25rem;"><?php echo esc_html( $specs_title ); ?></h3>
                                            <?php endif; ?>
                                            <?php if ( ! empty( $display_dims ) ) : ?>
                                                <div class="specs-table-row">
                                                    <span class="spec-label"><?php esc_html_e( 'Box Dimensions', 'bespoke-gifting' ); ?></span>
                                                    <span class="spec-value"><?php echo esc_html( $display_dims ); ?></span>
                                                </div>
                                            <?php endif; ?>
                                            <?php if ( ! empty( $display_weight ) ) : ?>
                                                <div class="specs-table-row">
                                                    <span class="spec-label"><?php esc_html_e( 'Weight', 'bespoke-gifting' ); ?></span>
                                                    <span class="spec-value"><?php echo esc_html( $display_weight ); ?></span>
                                                </div>
                                            <?php endif; ?>
                                            <?php if ( ! empty( $display_packaging ) ) : ?>
                                                <div class="specs-table-row">
                                                    <span class="spec-label"><?php esc_html_e( 'Packaging', 'bespoke-gifting' ); ?></span>
                                                    <span class="spec-value"><?php echo esc_html( $display_packaging ); ?></span>
                                                </div>
                                            <?php endif; ?>
                                            <?php if ( ! empty( $display_shelf_life ) ) : ?>
                                                <div class="specs-table-row">
                                                    <span class="spec-label"><?php esc_html_e( 'Shelf Life', 'bespoke-gifting' ); ?></span>
                                                    <span class="spec-value"><?php echo esc_html( $display_shelf_life ); ?></span>
                                                </div>
                                            <?php endif; ?>
                                            <?php if ( ! empty( $display_moq ) ) : ?>
                                                <div class="specs-table-row">
                                                    <span class="spec-label"><?php esc_html_e( 'Minimum Order Quantity', 'bespoke-gifting' ); ?></span>
                                                    <span class="spec-value"><?php echo esc_html( $display_moq ); ?></span>
                                                </div>
                                            <?php endif; ?>
                                            <?php foreach ( $additional_specs as $aspec ) : ?>
                                                <div class="specs-table-row">
                                                    <span class="spec-label"><?php echo esc_html( $aspec['label'] ); ?></span>
                                                    <span class="spec-value"><?php echo esc_html( $aspec['value'] ); ?></span>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if ( $has_shipping ) : ?>
                        <!-- Tab Content: Shipping & Delivery -->
                        <div id="shippingTabContent" <?php echo $has_overview ? 'style="display: none;"' : ''; ?>>
                            <div class="p-4 bg-warm-light border">
                                <?php if ( ! empty( $shipping_heading ) ) : ?>
                                    <h4 class="font-serif mb-3"><?php echo esc_html( $shipping_heading ); ?></h4>
                                <?php endif; ?>
                                <?php if ( ! empty( $shipping_content ) ) : ?>
                                    <div class="shipping-custom-content">
                                        <?php echo wp_kses_post( $shipping_content ); ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        <?php endif; ?>

        <?php if ( ! empty( $product_faqs ) ) : ?>
            <!-- ==========================================================================
                 VISITOR FAQS (Dynamic from ACF)
                 ========================================================================== -->
            <section class="faqs-section" data-aos="fade-up">
                <div class="container-fluid px-lg-5 px-3">
                    <div class="row align-items-center g-5">
                        <!-- Left Accordion FAQs -->
                        <div class="col-lg-7">
                            <div class="mb-4">
                                <span class="section-pretitle"><?php esc_html_e( "FAQ'S", 'bespoke-gifting' ); ?></span>
                                <h2 class="section-title"><?php esc_html_e( 'Visitor FAQs', 'bespoke-gifting' ); ?></h2>
                            </div>

                            <div class="accordion faq-accordion" id="faqAccordion">
                                <?php foreach ( $product_faqs as $f_idx => $faq ) :
                                    $heading_id  = 'heading_custom_' . $f_idx;
                                    $collapse_id = 'collapse_custom_' . $f_idx;
                                ?>
                                    <div class="accordion-item">
                                        <h2 class="accordion-header" id="<?php echo esc_attr( $heading_id ); ?>">
                                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#<?php echo esc_attr( $collapse_id ); ?>" aria-expanded="false" aria-controls="<?php echo esc_attr( $collapse_id ); ?>">
                                                <?php echo esc_html( strtoupper( $faq['question'] ) ); ?>
                                            </button>
                                        </h2>
                                        <div id="<?php echo esc_attr( $collapse_id ); ?>" class="accordion-collapse collapse" aria-labelledby="<?php echo esc_attr( $heading_id ); ?>" data-bs-parent="#faqAccordion">
                                            <div class="accordion-body">
                                                <?php echo wp_kses_post( $faq['answer'] ?? '' ); ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <!-- Right Showcase Image -->
                        <div class="col-lg-5">
                            <div class="faq-image-container">
                                <img src="<?php echo esc_url( $main_gallery_src ); ?>" alt="<?php echo esc_attr( $raw_title ); ?>" class="img-fluid" loading="lazy">
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        <?php endif; ?>

        <?php if ( ! empty( $related_ids ) ) : ?>
            <!-- ==========================================================================
                 YOU MAY ALSO LIKE (Dynamic Related WooCommerce Products)
                 ========================================================================== -->
            <section class="related-products-section" data-aos="fade-up">
                <div class="container-fluid px-lg-5 px-3">
                    <h2 class="related-section-title"><?php esc_html_e( 'You May Also Like', 'bespoke-gifting' ); ?></h2>

                    <div id="relatedCarousel" class="owl-carousel owl-theme">
                        <?php foreach ( $related_ids as $rel_id ) :
                            $rel_product = wc_get_product( $rel_id );
                            if ( ! $rel_product ) {
                                continue;
                            }
                            $rel_img_id = $rel_product->get_image_id();
                            $rel_img    = $rel_img_id ? wp_get_attachment_image_url( $rel_img_id, 'large' ) : wc_placeholder_img_src( 'large' );
                            $rel_title  = $rel_product->get_name();
                            $rel_url    = get_permalink( $rel_id );
                        ?>
                            <div class="item">
                                <div class="related-hamper-card">
                                    <div class="related-img-wrapper">
                                        <img src="<?php echo esc_url( $rel_img ); ?>" alt="<?php echo esc_attr( $rel_title ); ?>" loading="lazy">
                                    </div>
                                    <div class="related-card-body">
                                        <h3 class="related-card-title"><?php echo esc_html( $rel_title ); ?></h3>
                                        <a href="<?php echo esc_url( $rel_url ); ?>" class="btn-hamper">
                                            <i class="bi bi-cart3"></i> <?php esc_html_e( 'View Product', 'bespoke-gifting' ); ?>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>
        <?php endif; ?>
    </main>

    <?php
endwhile;

get_footer( 'shop' );
