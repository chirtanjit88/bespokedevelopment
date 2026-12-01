<?php
/**
 * Block: Statistics Bar Strip Template.
 * Reference: D:\xamppnew\htdocs\md_gifting\html\about.html (Lines 170-194)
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
$stats = function_exists( 'get_field' ) ? get_field( 'stats' ) : null;

// Gutenberg Backend Editor Preview Placeholder when no stats are added
if ( empty( $stats ) || ! is_array( $stats ) ) {
    if ( $is_preview ) {
        ?>
        <div class="about-stats-section py-5 text-center border p-4" style="background-color: var(--primary-wine, #250508); color: #FFFFFF;">
            <h3 class="mb-2" style="color: var(--primary-gold, #B57F34);"><?php esc_html_e( 'Statistics Bar Strip', 'bespoke-blocks' ); ?></h3>
            <p class="mb-0" style="color: rgba(255, 255, 255, 0.85);"><?php esc_html_e( 'Add statistics numbers and labels in the block settings panel.', 'bespoke-blocks' ); ?></p>
        </div>
        <?php
    }
    return;
}

// 2. Setup CSS classes and attributes
$class_name = 'about-stats-section';
if ( ! empty( $block['className'] ) ) {
    $class_name .= ' ' . $block['className'];
}

$anchor = ! empty( $block['anchor'] ) ? ' id="' . esc_attr( $block['anchor'] ) . '"' : '';

$total_stats = count( $stats );
$col_class   = 'col-6 col-lg-3';
if ( 3 === $total_stats ) {
    $col_class = 'col-6 col-lg-4';
} elseif ( 2 === $total_stats ) {
    $col_class = 'col-6 col-lg-6';
} elseif ( 1 === $total_stats ) {
    $col_class = 'col-12';
}
?>

<!-- ==========================================================================
     STATISTICS BAR (Wine & Gold Contrast - Exact Match: html/about.html)
     ========================================================================== -->
<section<?php echo $anchor; ?> class="<?php echo esc_attr( $class_name ); ?>" data-aos="fade-up" data-aos-duration="700">
    <div class="container-fluid px-lg-5 px-3">
        <div class="row g-4 justify-content-between align-items-center">
            <?php foreach ( $stats as $index => $stat ) : ?>
                <?php
                $stat_number  = ! empty( $stat['stat_number'] ) ? $stat['stat_number'] : '';
                $stat_label   = ! empty( $stat['stat_label'] ) ? $stat['stat_label'] : '';
                $is_last      = ( $index === $total_stats - 1 );
                $border_class = $is_last ? '' : ' about-stat-border';
                $delay        = ( $index + 1 ) * 100;
                ?>
                <div class="<?php echo esc_attr( $col_class . ' about-stat-item' . $border_class ); ?>" data-aos="fade-up" data-aos-delay="<?php echo esc_attr( $delay ); ?>">
                    <?php if ( ! empty( $stat_number ) ) : ?>
                        <div class="about-stat-number"><?php echo esc_html( $stat_number ); ?></div>
                    <?php endif; ?>

                    <?php if ( ! empty( $stat_label ) ) : ?>
                        <p><?php echo wp_kses_post( $stat_label ); ?></p>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
