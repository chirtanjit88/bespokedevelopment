<?php
/**
 * Block: Newsletter Subscription Template.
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
$wrapper_id = ! empty( $block['anchor'] ) ? $block['anchor'] : 'newsletterSection-' . $unique_id;

$class_name = 'newsletter-section bespoke-newsletter-block';
if ( ! empty( $block['className'] ) ) {
    $class_name .= ' ' . $block['className'];
}

// 1. Retrieve ACF Fields
$section_pretitle   = function_exists( 'get_field' ) ? ( get_field( 'section_pretitle' ) ?: ( get_field( 'newsletter_tag' ) ?: get_field( 'tag' ) ) ) : '';
$section_title      = function_exists( 'get_field' ) ? ( get_field( 'section_title' ) ?: ( get_field( 'newsletter_heading' ) ?: get_field( 'title' ) ) ) : '';
$left_image_field   = function_exists( 'get_field' ) ? ( get_field( 'left_gift_line_art' ) ?: ( get_field( 'left_gift_image' ) ?: get_field( 'left_image' ) ) ) : null;
$right_img_1_field  = function_exists( 'get_field' ) ? ( get_field( 'right_gift_line_art_1' ) ?: ( get_field( 'right_gift_image_1' ) ?: get_field( 'right_image_1' ) ) ) : null;
$right_img_2_field  = function_exists( 'get_field' ) ? ( get_field( 'right_gift_line_art_2' ) ?: ( get_field( 'right_gift_image_2' ) ?: get_field( 'right_image_2' ) ) ) : null;
$input_placeholder  = function_exists( 'get_field' ) ? ( get_field( 'input_placeholder' ) ?: get_field( 'placeholder' ) ) : '';
$button_text        = function_exists( 'get_field' ) ? ( get_field( 'button_text' ) ?: get_field( 'button_label' ) ) : '';
$form_shortcode     = function_exists( 'get_field' ) ? get_field( 'form_shortcode' ) : '';

// Gutenberg Backend Editor Preview Placeholder
if ( empty( $section_title ) && empty( $section_pretitle ) && empty( $form_shortcode ) && $is_preview ) {
    ?>
    <div class="newsletter-section py-5 text-center bg-light border p-4">
        <h3 class="mb-2"><?php esc_html_e( 'Newsletter Subscription Block', 'bespoke-blocks' ); ?></h3>
        <p class="text-muted mb-0"><?php esc_html_e( 'Configure title, pretitle, and form settings in the block settings panel.', 'bespoke-blocks' ); ?></p>
    </div>
    <?php
    return;
}

if ( empty( $section_title ) && empty( $section_pretitle ) && empty( $form_shortcode ) ) {
    return;
}

// Helper to resolve Image URL
$resolve_img_url = function( $field ) {
    if ( is_array( $field ) && ! empty( $field['url'] ) ) {
        return $field['url'];
    } elseif ( is_numeric( $field ) ) {
        return wp_get_attachment_image_url( $field, 'full' );
    } elseif ( is_string( $field ) && ! empty( $field ) ) {
        return $field;
    }
    return '';
};

$left_img_url   = $resolve_img_url( $left_image_field );
$right_1_img_url = $resolve_img_url( $right_img_1_field );
$right_2_img_url = $resolve_img_url( $right_img_2_field );
?>

<section id="<?php echo esc_attr( $wrapper_id ); ?>" class="<?php echo esc_attr( $class_name ); ?>">
    <div class="container-fluid px-lg-5 px-3">
        <div class="newsletter-row">
            
            <!-- Left Gift Line Art -->
            <?php if ( $left_img_url ) : ?>
                <div class="newsletter-col-gift-left d-none d-lg-block">
                    <img src="<?php echo esc_url( $left_img_url ); ?>" alt="" class="newsletter-gift-left" aria-hidden="true" loading="lazy">
                </div>
            <?php endif; ?>

            <!-- Center Text -->
            <?php if ( $section_pretitle || $section_title ) : ?>
                <div class="newsletter-col-text">
                    <?php if ( $section_pretitle ) : ?>
                        <span class="newsletter-tag"><?php echo wp_kses_post( $section_pretitle ); ?></span>
                    <?php endif; ?>

                    <?php if ( $section_title ) : 
                        $display_title = html_entity_decode( preg_replace( '/\\\\?u0026/i', '&', (string) $section_title ), ENT_QUOTES, 'UTF-8' );
                    ?>
                        <h3 class="newsletter-heading"><?php echo wp_kses_post( nl2br( $display_title ) ); ?></h3>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <!-- Subscribe Form Column -->
            <div class="newsletter-col-form">
                <?php if ( ! empty( $form_shortcode ) ) : ?>
                    <div class="newsletter-shortcode-wrapper">
                        <?php echo do_shortcode( $form_shortcode ); ?>
                    </div>
                <?php else : ?>
                    <form id="newsletterForm-<?php echo esc_attr( $unique_id ); ?>" class="newsletter-form-wrapper" action="#" method="POST">
                        <input type="email" 
                               name="email" 
                               class="newsletter-input" 
                               placeholder="<?php echo esc_attr( $input_placeholder ?: __( 'Enter Your Email Address', 'bespoke-blocks' ) ); ?>" 
                               required>
                        <button type="submit" class="newsletter-btn">
                            <?php echo wp_kses_post( $button_text ?: __( 'SUBSCRIBE', 'bespoke-blocks' ) ); ?> <i class="bi bi-arrow-right"></i>
                        </button>
                    </form>
                <?php endif; ?>
            </div>

            <!-- Right Gift Line Art -->
            <?php if ( $right_1_img_url || $right_2_img_url ) : ?>
                <div class="newsletter-col-gift-right d-none d-xl-flex">
                    <div class="newsletter-gift-right">
                        <?php if ( $right_1_img_url ) : ?>
                            <img src="<?php echo esc_url( $right_1_img_url ); ?>" alt="" class="news-gift-2" aria-hidden="true" loading="lazy">
                        <?php endif; ?>
                        <?php if ( $right_2_img_url ) : ?>
                            <img src="<?php echo esc_url( $right_2_img_url ); ?>" alt="" class="news-gift-3" aria-hidden="true" loading="lazy">
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

        </div>
    </div>
</section>
