<?php
/**
 * Block: Master Curators / Team Showcase Template.
 * Reference: D:\xamppnew\htdocs\md_gifting\html\about.html (Lines 320-380)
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
$members          = function_exists( 'get_field' ) ? get_field( 'team_members' ) : null;

// Gutenberg Backend Editor Preview Placeholder when empty
if ( empty( $section_title ) && empty( $section_pretitle ) && ( empty( $members ) || ! is_array( $members ) ) ) {
    if ( $is_preview ) {
        ?>
        <div class="about-team-section py-5 text-center bg-light border p-4">
            <h3 class="mb-2"><?php esc_html_e( 'Master Curators / Team Block', 'bespoke-blocks' ); ?></h3>
            <p class="text-muted mb-0"><?php esc_html_e( 'Configure Section Pretitle, Title, and add Team Members in the block settings panel.', 'bespoke-blocks' ); ?></p>
        </div>
        <?php
    }
    return;
}

// 2. Setup CSS classes and attributes
$class_name = 'about-team-section';
if ( ! empty( $block['className'] ) ) {
    $class_name .= ' ' . $block['className'];
}

$anchor = ! empty( $block['anchor'] ) ? ' id="' . esc_attr( $block['anchor'] ) . '"' : '';

$total_members = is_array( $members ) ? count( $members ) : 0;
$col_class     = 'col-lg-4 col-md-6';
if ( 4 === $total_members ) {
    $col_class = 'col-lg-3 col-md-6';
} elseif ( 2 === $total_members ) {
    $col_class = 'col-lg-5 col-md-6';
} elseif ( 1 === $total_members ) {
    $col_class = 'col-lg-6 col-md-8';
}
?>

<!-- ==========================================================================
     MEET OUR MASTER CURATORS (Exact Match: html/about.html)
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

        <?php if ( ! empty( $members ) && is_array( $members ) ) : ?>
            <div class="row g-4 justify-content-center">
                <?php foreach ( $members as $index => $member ) : ?>
                    <?php
                    $name        = ! empty( $member['name'] ) ? $member['name'] : '';
                    $role        = ! empty( $member['role'] ) ? $member['role'] : '';
                    $bio         = ! empty( $member['bio'] ) ? $member['bio'] : '';
                    $photo_field = ! empty( $member['photo'] ) ? $member['photo'] : null;
                    $delay       = ( $index + 1 ) * 100;

                    // Resolve member photo URL and alt
                    $photo_url = '';
                    $photo_alt = ! empty( $name ) ? $name : '';

                    if ( is_array( $photo_field ) && ! empty( $photo_field['url'] ) ) {
                        $photo_url = $photo_field['url'];
                        if ( ! empty( $photo_field['alt'] ) ) {
                            $photo_alt = $photo_field['alt'];
                        }
                    } elseif ( is_numeric( $photo_field ) ) {
                        $photo_url = wp_get_attachment_image_url( $photo_field, 'large' );
                        $alt_meta  = get_post_meta( $photo_field, '_wp_attachment_image_alt', true );
                        if ( ! empty( $alt_meta ) ) {
                            $photo_alt = $alt_meta;
                        }
                    } elseif ( is_string( $photo_field ) && ! empty( $photo_field ) ) {
                        $photo_url = $photo_field;
                    }
                    ?>
                    <div class="<?php echo esc_attr( $col_class ); ?>" data-aos="fade-up" data-aos-delay="<?php echo esc_attr( $delay ); ?>">
                        <div class="team-card">
                            <?php if ( ! empty( $photo_url ) ) : ?>
                                <div class="team-img-wrap">
                                    <img src="<?php echo esc_url( $photo_url ); ?>" alt="<?php echo esc_attr( $photo_alt ); ?>" loading="lazy">
                                </div>
                            <?php endif; ?>

                            <div class="team-body">
                                <?php if ( ! empty( $name ) ) : ?>
                                    <h3><?php echo wp_kses_post( $name ); ?></h3>
                                <?php endif; ?>

                                <?php if ( ! empty( $role ) ) : ?>
                                    <span class="team-role"><?php echo esc_html( $role ); ?></span>
                                <?php endif; ?>

                                <?php if ( ! empty( $bio ) ) : ?>
                                    <p><?php echo wp_kses_post( $bio ); ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    </div>
</section>
