<?php
/**
 * Block: Product Categories Grid Template.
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

$wrapper_id = ! empty( $block['anchor'] ) ? $block['anchor'] : 'categoriesSection-' . ( $block['id'] ?? uniqid() );
$class_name = 'categories-section bespoke-categories-block';
if ( ! empty( $block['className'] ) ) {
    $class_name .= ' ' . $block['className'];
}

// 1. ACF Header Fields
$pretitle      = function_exists( 'get_field' ) ? ( get_field( 'section_pretitle' ) ?: get_field( 'pretitle' ) ) : '';
$title         = function_exists( 'get_field' ) ? ( get_field( 'section_title' ) ?: ( get_field( 'title' ) ?: get_field( 'heading' ) ) ) : '';
$view_all_link = function_exists( 'get_field' ) ? get_field( 'view_all_link' ) : null;

// Resolve View All Link (ACF Link field)
$view_all_url    = '';
$view_all_title  = '';
$view_all_target = '_self';

if ( is_array( $view_all_link ) && ! empty( $view_all_link['url'] ) ) {
    $view_all_url    = $view_all_link['url'];
    $view_all_title  = ! empty( $view_all_link['title'] ) ? $view_all_link['title'] : '';
    $view_all_target = ! empty( $view_all_link['target'] ) ? $view_all_link['target'] : '_self';
} elseif ( is_string( $view_all_link ) && ! empty( $view_all_link ) ) {
    $view_all_url   = $view_all_link;
    $view_all_title = esc_html__( 'View All Categories', 'bespoke-blocks' );
}

// 2. Fetch all product categories directly from WordPress
$taxonomy = taxonomy_exists( 'product_cat' ) ? 'product_cat' : 'category';
$terms    = get_terms( array(
    'taxonomy'   => $taxonomy,
    'hide_empty' => false,
) );
?>

<section id="<?php echo esc_attr( $wrapper_id ); ?>" class="<?php echo esc_attr( $class_name ); ?>">
    <div class="container-fluid px-lg-5 px-3">
        
        <!-- Section Header (Rendered via ACF fields) -->
        <?php if ( $pretitle || $title || ( $view_all_url && $view_all_title ) ) : ?>
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-4 mb-md-5" data-aos="fade-up">
                <div>
                    <?php if ( $pretitle ) : ?>
                        <span class="section-pretitle"><?php echo wp_kses_post( $pretitle ); ?></span>
                    <?php endif; ?>
                    <?php if ( $title ) : ?>
                        <h2 class="section-title"><?php echo wp_kses_post( nl2br( $title ) ); ?></h2>
                    <?php endif; ?>
                </div>
                <?php if ( $view_all_url && $view_all_title ) : ?>
                    <div class="mt-3 mt-md-0">
                        <a href="<?php echo esc_url( $view_all_url ); ?>" target="<?php echo esc_attr( $view_all_target ); ?>" class="text-dark fw-semibold text-decoration-none d-inline-flex align-items-center gap-2">
                            <?php echo wp_kses_post( $view_all_title ); ?> <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <!-- Dynamic Category Cards Grid -->
        <?php if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) : ?>
            <div class="row g-4">
                <?php foreach ( $terms as $term ) : 
                    // Exclude default uncategorized term
                    if ( 'uncategorized' === $term->slug ) {
                        continue;
                    }

                    $term_name = $term->name;
                    $term_link = get_term_link( $term );

                    // Retrieve Category Thumbnail Image
                    $thumbnail_id = get_term_meta( $term->term_id, 'thumbnail_id', true ) ?: get_term_meta( $term->term_id, 'image', true );
                    $img_url      = $thumbnail_id ? wp_get_attachment_image_url( $thumbnail_id, 'large' ) : '';
                ?>
                    <div class="col-lg-4 col-md-6" data-aos="fade-up">
                        <a href="<?php echo esc_url( $term_link ); ?>" class="category-card">
                            <?php if ( $img_url ) : ?>
                                <div class="card-img-wrapper">
                                    <img src="<?php echo esc_url( $img_url ); ?>" alt="<?php echo esc_attr( $term_name ); ?>" loading="lazy">
                                </div>
                            <?php endif; ?>
                            
                            <div class="card-info">
                                <h3 class="category-title"><?php echo esc_html( $term_name ); ?></h3>
                                <span class="category-link-text"><?php esc_html_e( 'View Categories', 'bespoke-blocks' ); ?></span>
                            </div>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    </div>
</section>
