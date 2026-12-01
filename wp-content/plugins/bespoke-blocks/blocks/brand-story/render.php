<?php
/**
 * Block: Brand Story / Philosophy Template.
 * Reference: D:\xamppnew\htdocs\md_gifting\html\about.html (Lines 125-168)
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
$image_position   = function_exists( 'get_field' ) ? get_field( 'image_position' ) : 'left';
$image_field      = function_exists( 'get_field' ) ? get_field( 'showcase_image' ) : null;
$custom_image_alt = function_exists( 'get_field' ) ? get_field( 'custom_image_alt' ) : '';
$badge_number     = function_exists( 'get_field' ) ? get_field( 'badge_number' ) : '';
$badge_label      = function_exists( 'get_field' ) ? get_field( 'badge_label' ) : '';
$section_pretitle = function_exists( 'get_field' ) ? get_field( 'section_pretitle' ) : '';
$section_title    = function_exists( 'get_field' ) ? get_field( 'section_title' ) : '';
$story_before     = function_exists( 'get_field' ) ? get_field( 'story_paragraphs_before' ) : '';
$quote_text       = function_exists( 'get_field' ) ? get_field( 'quote_text' ) : '';
$quote_author     = function_exists( 'get_field' ) ? get_field( 'quote_author' ) : '';
$story_after      = function_exists( 'get_field' ) ? get_field( 'story_paragraphs_after' ) : '';

// Normalise position (default: left)
$image_position = ( 'right' === $image_position ) ? 'right' : 'left';

// Gutenberg Backend Editor Preview Placeholder when no content is configured
if ( empty( $section_title ) && empty( $section_pretitle ) && empty( $story_before ) && empty( $quote_text ) && empty( $story_after ) && empty( $image_field ) ) {
    if ( $is_preview ) {
        ?>
        <div class="about-story-section py-5 text-center bg-light border p-4">
            <h3 class="mb-2"><?php esc_html_e( 'Brand Story / Philosophy Showcase', 'bespoke-blocks' ); ?></h3>
            <p class="text-muted mb-0"><?php esc_html_e( 'Configure Image, Layout Position (Left/Right), Narrative, and Pullquote in the block settings panel.', 'bespoke-blocks' ); ?></p>
        </div>
        <?php
    }
    return;
}

// 2. Resolve Showcase Image URL and Alt
$image_url = '';
$image_alt = '';

if ( is_array( $image_field ) && ! empty( $image_field['url'] ) ) {
    $image_url = $image_field['url'];
    $image_alt = ! empty( $image_field['alt'] ) ? $image_field['alt'] : ( ! empty( $section_title ) ? wp_strip_all_tags( $section_title ) : '' );
} elseif ( is_numeric( $image_field ) ) {
    $image_url = wp_get_attachment_image_url( $image_field, 'full' );
    $image_alt = get_post_meta( $image_field, '_wp_attachment_image_alt', true );
} elseif ( is_string( $image_field ) && ! empty( $image_field ) ) {
    $image_url = $image_field;
}

if ( ! empty( $custom_image_alt ) ) {
    $image_alt = $custom_image_alt;
}

// Dynamic classes and animations based on Image Position (Left vs Right)
$class_name = 'about-story-section';
if ( 'right' === $image_position ) {
    $class_name .= ' image-position-right';
}
if ( ! empty( $block['className'] ) ) {
    $class_name .= ' ' . $block['className'];
}

$anchor = ! empty( $block['anchor'] ) ? ' id="' . esc_attr( $block['anchor'] ) . '"' : '';

$row_classes = 'row align-items-center g-5';
if ( 'right' === $image_position ) {
    $row_classes .= ' flex-lg-row-reverse';
    $img_aos      = 'fade-left';
    $story_aos    = 'fade-right';
} else {
    $img_aos   = 'fade-right';
    $story_aos = 'fade-left';
}
?>

<!-- ==========================================================================
     BRAND STORY / PHILOSOPHY SECTION (Exact Match: html/about.html)
     ========================================================================== -->
<section<?php echo $anchor; ?> class="<?php echo esc_attr( $class_name ); ?>">
    <div class="container-fluid px-lg-5 px-3">
        <div class="<?php echo esc_attr( $row_classes ); ?>">
            
            <!-- Image Showcase Column with Floating Badge -->
            <?php if ( ! empty( $image_url ) ) : ?>
                <div class="col-lg-6" data-aos="<?php echo esc_attr( $img_aos ); ?>" data-aos-duration="800">
                    <div class="about-image-wrapper">
                        <img src="<?php echo esc_url( $image_url ); ?>" alt="<?php echo esc_attr( $image_alt ); ?>" loading="lazy">
                        
                        <?php if ( ! empty( $badge_number ) || ! empty( $badge_label ) ) : ?>
                            <div class="about-badge-floating">
                                <?php if ( ! empty( $badge_number ) ) : ?>
                                    <span class="badge-number"><?php echo esc_html( $badge_number ); ?></span>
                                <?php endif; ?>
                                <?php if ( ! empty( $badge_label ) ) : ?>
                                    <span class="badge-label"><?php echo esc_html( $badge_label ); ?></span>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Story Narrative Column -->
            <div class="<?php echo ! empty( $image_url ) ? 'col-lg-6' : 'col-lg-10 mx-auto'; ?>" data-aos="<?php echo esc_attr( $story_aos ); ?>" data-aos-duration="800" data-aos-delay="100">
                <div class="about-story-col">
                    <?php if ( ! empty( $section_pretitle ) ) : ?>
                        <span class="section-pretitle"><?php echo wp_kses_post( $section_pretitle ); ?></span>
                    <?php endif; ?>

                    <?php if ( ! empty( $section_title ) ) : ?>
                        <h2><?php echo wp_kses_post( $section_title ); ?></h2>
                    <?php endif; ?>

                    <?php if ( ! empty( $story_before ) ) : ?>
                        <?php
                        $formatted_before = ( false === strpos( $story_before, '<p>' ) ) ? wpautop( $story_before ) : $story_before;
                        echo wp_kses_post( $formatted_before );
                        ?>
                    <?php endif; ?>

                    <!-- Pullquote Callout -->
                    <?php if ( ! empty( $quote_text ) ) : ?>
                        <div class="about-quote-box">
                            <p><?php echo wp_kses_post( $quote_text ); ?></p>
                            <?php if ( ! empty( $quote_author ) ) : ?>
                                <span class="about-quote-author"><?php echo esc_html( $quote_author ); ?></span>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <?php if ( ! empty( $story_after ) ) : ?>
                        <?php
                        $formatted_after = ( false === strpos( $story_after, '<p>' ) ) ? wpautop( $story_after ) : $story_after;
                        echo wp_kses_post( $formatted_after );
                        ?>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </div>
</section>
