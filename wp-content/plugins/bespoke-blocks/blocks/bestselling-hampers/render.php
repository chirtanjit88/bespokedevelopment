<?php
/**
 * Block: Bestselling Hampers Slider Template.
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

$wrapper_id = ! empty( $block['anchor'] ) ? $block['anchor'] : 'bestselling';
$class_name = 'bestselling-section bespoke-bestselling-block';
if ( ! empty( $block['className'] ) ) {
    $class_name .= ' ' . $block['className'];
}

// 1. Retrieve ACF Fields
$section_pretitle   = function_exists( 'get_field' ) ? ( get_field( 'section_pretitle' ) ?: get_field( 'pretitle' ) ) : '';
$section_title      = function_exists( 'get_field' ) ? ( get_field( 'section_title' ) ?: get_field( 'title' ) ) : '';
$product_source     = function_exists( 'get_field' ) ? get_field( 'product_source' ) : 'automatic';
$selected_products  = function_exists( 'get_field' ) ? get_field( 'selected_products' ) : null;
$number_of_products = function_exists( 'get_field' ) ? ( (int) get_field( 'number_of_products' ) ?: 8 ) : 8;

// 2. Fetch Products based on mode
$products_list = array();

if ( 'manual' === $product_source && ! empty( $selected_products ) ) {
    if ( ! is_array( $selected_products ) ) {
        $selected_products = array( $selected_products );
    }

    foreach ( $selected_products as $p ) {
        if ( is_array( $p ) && isset( $p['product'] ) ) {
            $p = $p['product'];
        }
        $p_id = is_object( $p ) ? $p->ID : (int) $p;
        $wc_product = function_exists( 'wc_get_product' ) ? wc_get_product( $p_id ) : null;
        if ( $wc_product && 'publish' === $wc_product->get_status() ) {
            $products_list[] = $wc_product;
        }
    }
} else {
    // Automatic Best Sellers query via WooCommerce
    if ( function_exists( 'wc_get_products' ) ) {
        $products_list = wc_get_products( array(
            'status'   => 'publish',
            'limit'    => $number_of_products,
            'orderby'  => 'total_sales',
            'order'    => 'DESC',
        ) );

        // Fallback to recent products if no sales exist yet
        if ( empty( $products_list ) ) {
            $products_list = wc_get_products( array(
                'status'  => 'publish',
                'limit'   => $number_of_products,
                'orderby' => 'date',
                'order'   => 'DESC',
            ) );
        }
    }
}

// Gutenberg Backend Editor Preview Placeholder
if ( empty( $products_list ) && $is_preview ) {
    ?>
    <div class="bestselling-section py-5 text-center bg-light border p-4">
        <h3 class="mb-2"><?php esc_html_e( 'Bestselling Hampers Slider', 'bespoke-blocks' ); ?></h3>
        <p class="text-muted mb-0"><?php esc_html_e( 'No published products found to display. Configure products in the block settings.', 'bespoke-blocks' ); ?></p>
    </div>
    <?php
    return;
}

if ( empty( $products_list ) ) {
    return;
}
?>

<section id="<?php echo esc_attr( $wrapper_id ); ?>" class="<?php echo esc_attr( $class_name ); ?>">
    <div class="container-fluid px-lg-5 px-3">
        
        <!-- Section Header with Owl Nav Arrows -->
        <div class="d-flex justify-content-between align-items-end mb-4 mb-md-5">
            <div>
                <?php if ( $section_pretitle ) : ?>
                    <span class="section-pretitle"><?php echo wp_kses_post( $section_pretitle ); ?></span>
                <?php endif; ?>
                <?php if ( $section_title ) : ?>
                    <h2 class="section-title"><?php echo wp_kses_post( nl2br( $section_title ) ); ?></h2>
                <?php endif; ?>
            </div>
            
            <!-- Custom Carousel Navigation Buttons -->
            <div class="carousel-nav-arrows">
                <button id="hamperPrev" class="carousel-nav-btn" aria-label="<?php esc_attr_e( 'Previous Slide', 'bespoke-blocks' ); ?>">
                    <i class="bi bi-chevron-left"></i>
                </button>
                <button id="hamperNext" class="carousel-nav-btn btn-filled" aria-label="<?php esc_attr_e( 'Next Slide', 'bespoke-blocks' ); ?>">
                    <i class="bi bi-chevron-right"></i>
                </button>
            </div>
        </div>

        <!-- Owl Carousel Slider -->
        <div id="bestsellingCarousel" class="owl-carousel owl-theme">
            <?php foreach ( $products_list as $product ) : 
                $product_id        = $product->get_id();
                $product_title     = $product->get_name();
                $product_permalink = $product->get_permalink();
                $image_id          = $product->get_image_id();
                $image_url         = $image_id ? wp_get_attachment_image_url( $image_id, 'large' ) : wc_placeholder_img_src( 'large' );
            ?>
                <div class="item">
                    <div class="hamper-card">
                        <div class="hamper-img-wrapper">
                            <a href="<?php echo esc_url( $product_permalink ); ?>">
                                <img src="<?php echo esc_url( $image_url ); ?>" alt="<?php echo esc_attr( $product_title ); ?>" loading="lazy">
                            </a>
                        </div>
                        <div class="hamper-body">
                            <h3 class="hamper-title">
                                <a href="<?php echo esc_url( $product_permalink ); ?>" class="text-inherit text-decoration-none">
                                    <?php echo esc_html( $product_title ); ?>
                                </a>
                            </h3>
                            <a href="<?php echo esc_url( $product_permalink ); ?>" class="btn-hamper">
                                <i class="bi bi-cart3"></i> <?php esc_html_e( 'View Product', 'bespoke-blocks' ); ?>
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

    </div>
</section>
