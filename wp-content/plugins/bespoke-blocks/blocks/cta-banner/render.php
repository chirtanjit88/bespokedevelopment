<?php
/**
 * Block: CTA Banner / Promo Banner Template.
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

$unique_id  = ! empty( $block['id'] ) ? $block['id'] : uniqid();
$wrapper_id = ! empty( $block['anchor'] ) ? $block['anchor'] : 'ctaBanner-' . $unique_id;

$class_name = 'promo-banner-section bespoke-cta-block';
if ( ! empty( $block['className'] ) ) {
    $class_name .= ' ' . $block['className'];
}

// 1. Retrieve ACF Fields
$bg_image_field   = function_exists( 'get_field' ) ? get_field( 'background_image' ) : null;
$section_pretitle = function_exists( 'get_field' ) ? get_field( 'section_pretitle' ) : '';
$section_title    = function_exists( 'get_field' ) ? get_field( 'section_title' ) : '';
$description      = function_exists( 'get_field' ) ? get_field( 'description' ) : '';
$button_field     = function_exists( 'get_field' ) ? get_field( 'button' ) : null;

// Gutenberg Backend Editor Preview Placeholder
if ( empty( $section_title ) && empty( $description ) && empty( $bg_image_field ) && $is_preview ) {
    ?>
    <div class="promo-banner-section py-5 text-center bg-dark text-white border p-4">
        <h3 class="mb-2 text-white"><?php esc_html_e( 'CTA Promo Banner Block', 'bespoke-blocks' ); ?></h3>
        <p class="text-muted mb-0"><?php esc_html_e( 'Configure pretitle, title, description, button and background image in the block settings panel.', 'bespoke-blocks' ); ?></p>
    </div>
    <?php
    return;
}

if ( empty( $section_title ) && empty( $description ) && empty( $bg_image_field ) ) {
    return;
}

// Resolve Background Image URL
$bg_image_url = '';
if ( is_array( $bg_image_field ) && ! empty( $bg_image_field['url'] ) ) {
    $bg_image_url = $bg_image_field['url'];
} elseif ( is_numeric( $bg_image_field ) ) {
    $bg_image_url = wp_get_attachment_image_url( $bg_image_field, 'full' );
} elseif ( is_string( $bg_image_field ) && ! empty( $bg_image_field ) ) {
    $bg_image_url = $bg_image_field;
}

$section_style = '';
if ( $bg_image_url ) {
    $section_style = 'background-image: url(' . esc_url( $bg_image_url ) . ');';
}

// Resolve Button (ACF Link field)
$btn_url    = '';
$btn_title  = '';
$btn_target = '_self';

if ( is_array( $button_field ) && ! empty( $button_field['url'] ) ) {
    $btn_url    = $button_field['url'];
    $btn_title  = ! empty( $button_field['title'] ) ? $button_field['title'] : '';
    $btn_target = ! empty( $button_field['target'] ) ? $button_field['target'] : '_self';
} elseif ( is_string( $button_field ) && ! empty( $button_field ) ) {
    $btn_url = $button_field;
}
?>

<section id="<?php echo esc_attr( $wrapper_id ); ?>" class="<?php echo esc_attr( $class_name ); ?>" <?php echo $section_style ? 'style="' . esc_attr( $section_style ) . '"' : ''; ?>>
    <div class="container-fluid px-lg-5 px-3">
        <div class="row align-items-center" data-aos="fade-up">
            <div class="col-lg-7 col-xl-6">
                <div class="promo-content">
                    <?php if ( $section_pretitle ) : ?>
                        <span class="promo-pretitle"><?php echo wp_kses_post( $section_pretitle ); ?></span>
                    <?php endif; ?>

                    <?php if ( $section_title ) : ?>
                        <h2 class="promo-title">
                            <?php echo wp_kses_post( nl2br( $section_title ) ); ?>
                        </h2>
                    <?php endif; ?>

                    <?php if ( $description ) : ?>
                        <div class="promo-desc">
                            <?php echo wp_kses_post( $description ); ?>
                        </div>
                    <?php endif; ?>

                    <?php if ( $btn_url && $btn_title ) : ?>
                        <a href="<?php echo esc_url( $btn_url ); ?>" target="<?php echo esc_attr( $btn_target ); ?>" class="btn-gold">
                            <?php echo wp_kses_post( $btn_title ); ?> <i class="bi bi-arrow-right"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>
