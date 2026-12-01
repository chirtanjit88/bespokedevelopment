<?php
/**
 * Block: Curation Journey / Process Steps Template.
 * Reference: D:\xamppnew\htdocs\md_gifting\html\about.html (Lines 262-318)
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
$steps            = function_exists( 'get_field' ) ? get_field( 'process_steps' ) : null;

// Gutenberg Backend Editor Preview Placeholder when empty
if ( empty( $section_title ) && empty( $section_pretitle ) && ( empty( $steps ) || ! is_array( $steps ) ) ) {
    if ( $is_preview ) {
        ?>
        <div class="about-process-section py-5 text-center bg-light border p-4">
            <h3 class="mb-2"><?php esc_html_e( 'Curation Journey Block', 'bespoke-blocks' ); ?></h3>
            <p class="text-muted mb-0"><?php esc_html_e( 'Configure Section Pretitle, Title, and add Process Steps in the block settings panel.', 'bespoke-blocks' ); ?></p>
        </div>
        <?php
    }
    return;
}

// 2. Setup CSS classes and attributes
$class_name = 'about-process-section';
if ( ! empty( $block['className'] ) ) {
    $class_name .= ' ' . $block['className'];
}

$anchor = ! empty( $block['anchor'] ) ? ' id="' . esc_attr( $block['anchor'] ) . '"' : '';

$total_steps = is_array( $steps ) ? count( $steps ) : 0;
$col_class   = 'col-lg-3 col-md-6';
if ( 3 === $total_steps ) {
    $col_class = 'col-lg-4 col-md-6';
} elseif ( 2 === $total_steps ) {
    $col_class = 'col-lg-6 col-md-6';
} elseif ( 1 === $total_steps ) {
    $col_class = 'col-lg-8 mx-auto';
}
?>

<!-- ==========================================================================
     THE CURATION JOURNEY / PROCESS (Exact Match: html/about.html)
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

        <?php if ( ! empty( $steps ) && is_array( $steps ) ) : ?>
            <div class="row g-4">
                <?php foreach ( $steps as $index => $step ) : ?>
                    <?php
                    $step_num    = ! empty( $step['step_number'] ) ? $step['step_number'] : sprintf( '%02d', $index + 1 );
                    $title       = ! empty( $step['title'] ) ? $step['title'] : '';
                    $description = ! empty( $step['description'] ) ? $step['description'] : '';
                    $delay       = ( $index + 1 ) * 100;
                    ?>
                    <div class="<?php echo esc_attr( $col_class ); ?>" data-aos="fade-up" data-aos-delay="<?php echo esc_attr( $delay ); ?>">
                        <div class="process-card">
                            <?php if ( ! empty( $step_num ) ) : ?>
                                <div class="process-number"><?php echo esc_html( $step_num ); ?></div>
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
