<?php
/**
 * Block: Inner Page Hero Banner Template
 * Reference: D:\xamppnew\htdocs\md_gifting\html\about.html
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

// 1. Retrieve ACF Fields
$pretitle    = function_exists( 'get_field' ) ? get_field( 'section_pretitle' ) : '';
$title       = function_exists( 'get_field' ) ? get_field( 'section_title' ) : '';
$description = function_exists( 'get_field' ) ? get_field( 'description' ) : '';
$image_field = function_exists( 'get_field' ) ? get_field( 'showcase_image' ) : null;

// Gutenberg Backend Editor Preview Placeholder when no fields are set
if ( empty( $title ) && empty( $pretitle ) && empty( $description ) && empty( $image_field ) && $is_preview ) {
    ?>
    <div class="about-hero-section py-5 text-center bg-light border p-4">
        <h3 class="mb-2"><?php esc_html_e( 'Inner Page Hero Banner', 'bespoke-blocks' ); ?></h3>
        <p class="text-muted mb-0"><?php esc_html_e( 'Configure Pretitle, Title, Description and Showcase Image in the block settings panel.', 'bespoke-blocks' ); ?></p>
    </div>
    <?php
    return;
}

if ( empty( $title ) && empty( $pretitle ) && empty( $description ) && empty( $image_field ) ) {
    return;
}

// 2. Resolve Showcase Image URL and Alt
$image_url = '';
$image_alt = '';

if ( is_array( $image_field ) && ! empty( $image_field['url'] ) ) {
    $image_url = $image_field['url'];
    $image_alt = ! empty( $image_field['alt'] ) ? $image_field['alt'] : ( ! empty( $title ) ? wp_strip_all_tags( $title ) : '' );
} elseif ( is_numeric( $image_field ) ) {
    $image_url = wp_get_attachment_image_url( $image_field, 'full' );
    $image_alt = get_post_meta( $image_field, '_wp_attachment_image_alt', true );
} elseif ( is_string( $image_field ) && ! empty( $image_field ) ) {
    $image_url = $image_field;
}

$current_slug = ! empty( $post_id ) ? get_post_field( 'post_name', $post_id ) : '';
$is_listing = ( 'products' === $current_slug || 'shop' === $current_slug || is_page( 'products' ) || ( function_exists( 'is_shop' ) && is_shop() ) || ( function_exists( 'is_product_taxonomy' ) && is_product_taxonomy() ) || ( ! empty( $block['className'] ) && strpos( $block['className'], 'listing' ) !== false ) );
$section_class = $is_listing ? 'listing-hero-section' : 'about-hero-section';
$bg_img_class  = $is_listing ? 'listing-hero-bg-img' : 'about-hero-bg-img';
$pretitle_class = $is_listing ? 'listing-hero-pretitle' : 'about-hero-pretitle';
$title_class   = $is_listing ? 'listing-hero-title' : 'about-hero-title';

$class_name = $section_class;
if ( ! empty( $block['className'] ) ) {
    $class_name .= ' ' . $block['className'];
}

$anchor = ! empty( $block['anchor'] ) ? ' id="' . esc_attr( $block['anchor'] ) . '"' : '';
?>

<!-- ==========================================================================
     HERO BANNER (Exact Match with html/products.html & html/about.html)
     ========================================================================== -->
<section<?php echo $anchor; ?> class="<?php echo esc_attr( $class_name ); ?>" data-aos="fade-up">
    <!-- Right Bleed Showcase Image (Exact Figma Match) -->
    <?php if ( ! empty( $image_url ) ) : ?>
        <div class="<?php echo esc_attr( $bg_img_class ); ?>">
            <img src="<?php echo esc_url( $image_url ); ?>" alt="<?php echo esc_attr( $image_alt ); ?>" loading="eager">
        </div>
    <?php endif; ?>

    <div class="container-fluid px-lg-5 px-3 position-relative" style="z-index: 2;">
        <div class="row align-items-center">
            <div class="col-lg-6 col-md-8">
                <?php if ( ! empty( $pretitle ) ) : ?>
                    <span class="<?php echo esc_attr( $pretitle_class ); ?>"><?php echo wp_kses_post( $pretitle ); ?></span>
                <?php endif; ?>

                <?php if ( ! empty( $title ) ) : ?>
                    <h1 class="<?php echo esc_attr( $title_class ); ?>"><?php echo wp_kses_post( $title ); ?></h1>
                <?php endif; ?>

                <?php if ( ! empty( $description ) ) : ?>
                    <p><?php echo wp_kses_post( $description ); ?></p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
