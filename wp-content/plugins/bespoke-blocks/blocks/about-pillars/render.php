<?php
/**
 * Block: About Pillars / What Guides Us Template.
 * Reference: D:\xamppnew\htdocs\md_gifting\html\about.html (Lines 196-260)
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
$section_pretitle = function_exists( 'get_field' ) ? get_field( 'section_pretitle' ) : '';
$section_title    = function_exists( 'get_field' ) ? get_field( 'section_title' ) : '';
$pillars          = function_exists( 'get_field' ) ? get_field( 'pillars' ) : null;

// Gutenberg Backend Editor Preview Placeholder when empty
if ( empty( $section_title ) && empty( $section_pretitle ) && ( empty( $pillars ) || ! is_array( $pillars ) ) ) {
    if ( $is_preview ) {
        ?>
        <div class="about-pillars-section py-5 text-center bg-light border p-4">
            <h3 class="mb-2"><?php esc_html_e( 'About Pillars Block', 'bespoke-blocks' ); ?></h3>
            <p class="text-muted mb-0"><?php esc_html_e( 'Configure Section Pretitle, Title, and add Pillars in the block settings panel.', 'bespoke-blocks' ); ?></p>
        </div>
        <?php
    }
    return;
}

// 2. Setup CSS classes and attributes
$class_name = 'about-pillars-section';
if ( ! empty( $block['className'] ) ) {
    $class_name .= ' ' . $block['className'];
}

$anchor = ! empty( $block['anchor'] ) ? ' id="' . esc_attr( $block['anchor'] ) . '"' : '';

$total_pillars = is_array( $pillars ) ? count( $pillars ) : 0;
$col_class     = 'col-lg-3 col-md-6';
if ( 3 === $total_pillars ) {
    $col_class = 'col-lg-4 col-md-6';
} elseif ( 2 === $total_pillars ) {
    $col_class = 'col-lg-6 col-md-6';
} elseif ( 1 === $total_pillars ) {
    $col_class = 'col-lg-8 mx-auto';
}
?>

<!-- ==========================================================================
     THE FOUR PILLARS OF BESPOKE CURATION (Exact Match: html/about.html)
     ========================================================================== -->
<section<?php echo $anchor; ?> class="<?php echo esc_attr( $class_name ); ?>">
    <div class="container-fluid px-lg-5 px-3">
        
        <?php if ( ! empty( $section_pretitle ) || ! empty( $section_title ) ) : ?>
            <div class="text-center mb-5" data-aos="fade-up">
                <?php if ( ! empty( $section_pretitle ) ) : ?>
                    <span class="section-pretitle"><?php echo wp_kses_post( $section_pretitle ); ?></span>
                <?php endif; ?>

                <?php if ( ! empty( $section_title ) ) : ?>
                    <h2 class="section-title"><?php echo wp_kses_post( $section_title ); ?></h2>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if ( ! empty( $pillars ) && is_array( $pillars ) ) : ?>
            <div class="row g-4">
                <?php foreach ( $pillars as $index => $pillar ) : ?>
                    <?php
                    $title       = ! empty( $pillar['title'] ) ? $pillar['title'] : '';
                    $description = ! empty( $pillar['description'] ) ? $pillar['description'] : '';
                    $icon_class_raw = ! empty( $pillar['icon_class'] ) ? $pillar['icon_class'] : '';
                    $icon_class     = '';
                    if ( is_array( $icon_class_raw ) ) {
                        $icon_class = ! empty( $icon_class_raw['value'] ) ? trim( (string) $icon_class_raw['value'] ) : '';
                    } elseif ( is_string( $icon_class_raw ) ) {
                        $icon_class = trim( $icon_class_raw );
                    }
                    $icon_image  = ! empty( $pillar['icon_image'] ) ? $pillar['icon_image'] : null;
                    $delay       = ( $index + 1 ) * 100;

                    // Resolve image icon if uploaded
                    $icon_image_url = '';
                    if ( is_array( $icon_image ) && ! empty( $icon_image['url'] ) ) {
                        $icon_image_url = $icon_image['url'];
                    } elseif ( is_numeric( $icon_image ) ) {
                        $icon_image_url = wp_get_attachment_image_url( $icon_image, 'thumbnail' );
                    } elseif ( is_string( $icon_image ) && ! empty( $icon_image ) ) {
                        $icon_image_url = $icon_image;
                    }

                    // Normalize Bootstrap icon class
                    if ( empty( $icon_image_url ) && ! empty( $icon_class ) ) {
                        if ( false === strpos( $icon_class, 'bi ' ) && 0 !== strpos( $icon_class, 'bi-' ) ) {
                            $icon_class = 'bi-' . $icon_class;
                        }
                        if ( false === strpos( $icon_class, 'bi ' ) ) {
                            $icon_class = 'bi ' . $icon_class;
                        }
                    }
                    ?>
                    <div class="<?php echo esc_attr( $col_class ); ?>" data-aos="fade-up" data-aos-delay="<?php echo esc_attr( $delay ); ?>">
                        <div class="pillar-card">
                            <?php if ( ! empty( $icon_image_url ) || ! empty( $icon_class ) ) : ?>
                                <div class="pillar-card-icon">
                                    <?php if ( ! empty( $icon_image_url ) ) : ?>
                                        <img src="<?php echo esc_url( $icon_image_url ); ?>" alt="<?php echo esc_attr( $title ); ?>" style="width: 28px; height: 28px; object-fit: contain;">
                                    <?php else : ?>
                                        <i class="<?php echo esc_attr( $icon_class ); ?>"></i>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>

                            <?php if ( ! empty( $title ) ) : ?>
                                <h3><?php echo wp_kses_post( $title ); ?></h3>
                            <?php endif; ?>

                            <?php if ( ! empty( $description ) ) : ?>
                                <p><?php echo wp_kses_post( $description ); ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    </div>
</section>
