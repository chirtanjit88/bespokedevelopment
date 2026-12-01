<?php
/**
 * Block: Custom Gift Solution Banner Template
 * Reference: html/products.html lines 548-577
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
$gift_icon_field = function_exists( 'get_field' ) ? get_field( 'gift_icon' ) : null;
$pretitle        = function_exists( 'get_field' ) ? get_field( 'section_pretitle' ) : '';
$title           = function_exists( 'get_field' ) ? get_field( 'section_title' ) : '';
$description     = function_exists( 'get_field' ) ? get_field( 'description' ) : '';
$button_text     = function_exists( 'get_field' ) ? get_field( 'button_text' ) : '';
$button_url      = function_exists( 'get_field' ) ? get_field( 'button_url' ) : '';
$botanical_field = function_exists( 'get_field' ) ? get_field( 'botanical_image' ) : null;

// Gutenberg Backend Editor Preview Placeholder when no fields are set
if ( empty( $title ) && empty( $pretitle ) && empty( $description ) && empty( $button_text ) && $is_preview ) {
    ?>
    <div class="custom-solution-banner py-5 text-center bg-dark text-white border p-4">
        <h3 class="mb-2 text-white"><?php esc_html_e( 'Custom Gift Solution Banner', 'bespoke-blocks' ); ?></h3>
        <p class="text-muted mb-0"><?php esc_html_e( 'Configure Pretitle, Title, Description, Button and Images in the block settings panel.', 'bespoke-blocks' ); ?></p>
    </div>
    <?php
    return;
}

if ( empty( $title ) && empty( $pretitle ) && empty( $description ) && empty( $button_text ) && empty( $gift_icon_field ) ) {
    return;
}

// 2. Resolve Images
$gift_icon_url = '';
$gift_icon_alt = '';
if ( is_array( $gift_icon_field ) && ! empty( $gift_icon_field['url'] ) ) {
    $gift_icon_url = $gift_icon_field['url'];
    $gift_icon_alt = ! empty( $gift_icon_field['alt'] ) ? $gift_icon_field['alt'] : '';
} elseif ( is_numeric( $gift_icon_field ) ) {
    $gift_icon_url = wp_get_attachment_image_url( $gift_icon_field, 'full' );
    $gift_icon_alt = get_post_meta( $gift_icon_field, '_wp_attachment_image_alt', true );
} elseif ( is_string( $gift_icon_field ) && ! empty( $gift_icon_field ) ) {
    $gift_icon_url = $gift_icon_field;
}

$botanical_url = '';
if ( is_array( $botanical_field ) && ! empty( $botanical_field['url'] ) ) {
    $botanical_url = $botanical_field['url'];
} elseif ( is_numeric( $botanical_field ) ) {
    $botanical_url = wp_get_attachment_image_url( $botanical_field, 'full' );
} elseif ( is_string( $botanical_field ) && ! empty( $botanical_field ) ) {
    $botanical_url = $botanical_field;
}

$is_modal = ! empty( $button_url ) && ( strpos( $button_url, '#enquire' ) !== false );
$btn_href = ! empty( $button_url ) ? $button_url : '#enquireModal';

$class_name = 'custom-solution-banner position-relative';
if ( ! empty( $block['className'] ) ) {
    $class_name .= ' ' . $block['className'];
}

$anchor = ! empty( $block['anchor'] ) ? ' id="' . esc_attr( $block['anchor'] ) . '"' : '';
?>

<!-- ==========================================================================
     CUSTOM GIFT SOLUTION BANNER (Exact Match with html/products.html)
     ========================================================================== -->
<section<?php echo $anchor; ?> class="<?php echo esc_attr( $class_name ); ?>" data-aos="fade-up">
    <div class="container-fluid px-lg-5 px-3 position-relative" style="z-index: 2;">
        <div class="row align-items-center justify-content-between g-4">
            <!-- Left Gift Icon & Text -->
            <div class="col-lg-9 col-md-8 d-flex align-items-center gap-4">
                <?php if ( ! empty( $gift_icon_url ) ) : ?>
                    <div class="d-none d-sm-block flex-shrink-0">
                        <img src="<?php echo esc_url( $gift_icon_url ); ?>" alt="<?php echo esc_attr( $gift_icon_alt ); ?>" class="custom-solution-gift-icon" aria-hidden="true">
                    </div>
                <?php endif; ?>
                <div>
                    <?php if ( ! empty( $pretitle ) ) : ?>
                        <span class="custom-solution-pretitle"><?php echo esc_html( $pretitle ); ?></span>
                    <?php endif; ?>

                    <?php if ( ! empty( $title ) ) : ?>
                        <h2 class="custom-solution-title"><?php echo wp_kses_post( $title ); ?></h2>
                    <?php endif; ?>

                    <?php if ( ! empty( $description ) ) : ?>
                        <p><?php echo wp_kses_post( $description ); ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Right Button -->
            <?php if ( ! empty( $button_text ) ) : ?>
                <div class="col-lg-3 col-md-4 text-md-end">
                    <a href="<?php echo esc_url( $btn_href ); ?>" <?php echo $is_modal ? 'data-bs-toggle="modal"' : ''; ?> class="custom-solution-btn">
                        <?php echo esc_html( $button_text ); ?>
                        <svg width="18" height="14" viewBox="0 0 18 14" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M1 7H17M17 7L11 1M17 7L11 13" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Botanical Corner Illustration (Full-Bleed Right Match) -->
    <?php if ( ! empty( $botanical_url ) ) : ?>
        <img src="<?php echo esc_url( $botanical_url ); ?>" alt="" class="custom-solution-botanical" aria-hidden="true">
    <?php endif; ?>
</section>
