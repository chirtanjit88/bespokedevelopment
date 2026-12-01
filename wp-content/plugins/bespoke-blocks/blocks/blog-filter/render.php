<?php
/**
 * Block: Blog Category Filter & Search Bar Template
 * Reference: html/blog.html lines 128-150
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
$source_mode        = function_exists( 'get_field' ) ? ( get_field( 'source_mode' ) ?: 'auto' ) : 'auto';
$selected_cats      = function_exists( 'get_field' ) ? get_field( 'selected_categories' ) : null;
$show_all_pill      = function_exists( 'get_field' ) ? get_field( 'show_all_pill' ) : null;
$all_label          = function_exists( 'get_field' ) ? get_field( 'all_label' ) : '';
$enable_search      = function_exists( 'get_field' ) ? get_field( 'enable_search' ) : null;
$search_placeholder = function_exists( 'get_field' ) ? get_field( 'search_placeholder' ) : '';
$is_sticky          = function_exists( 'get_field' ) ? get_field( 'is_sticky' ) : null;

// Defaults
if ( null === $show_all_pill ) {
    $show_all_pill = true;
}
if ( empty( $all_label ) ) {
    $all_label = __( 'All Articles', 'bespoke-blocks' );
}
if ( null === $enable_search ) {
    $enable_search = true;
}
if ( empty( $search_placeholder ) ) {
    $search_placeholder = __( 'Search articles...', 'bespoke-blocks' );
}
if ( null === $is_sticky ) {
    $is_sticky = true;
}

// 2. Resolve Category List
$categories_to_display = array();

if ( 'custom' === $source_mode && ! empty( $selected_cats ) ) {
    if ( is_array( $selected_cats ) ) {
        foreach ( $selected_cats as $cat_item ) {
            if ( is_object( $cat_item ) && isset( $cat_item->term_id ) ) {
                $categories_to_display[] = $cat_item;
            } elseif ( is_numeric( $cat_item ) ) {
                $term_obj = get_term( (int) $cat_item, 'category' );
                if ( $term_obj && ! is_wp_error( $term_obj ) ) {
                    $categories_to_display[] = $term_obj;
                }
            }
        }
    }
}

// Auto fallback: query published blog categories
if ( empty( $categories_to_display ) ) {
    $raw_cats = get_terms( array(
        'taxonomy'   => 'category',
        'hide_empty' => false,
        'orderby'    => 'name',
        'order'      => 'ASC',
    ) );

    if ( ! empty( $raw_cats ) && ! is_wp_error( $raw_cats ) ) {
        foreach ( $raw_cats as $cat ) {
            if ( 'uncategorized' !== $cat->slug && $cat->count > 0 ) {
                $categories_to_display[] = $cat;
            }
        }
        // If all categories have 0 posts, still show non-uncategorized
        if ( empty( $categories_to_display ) ) {
            foreach ( $raw_cats as $cat ) {
                if ( 'uncategorized' !== $cat->slug ) {
                    $categories_to_display[] = $cat;
                }
            }
        }
    }
}

// 3. Classes and Wrapper Attributes
$class_name = 'blog-filter-section bespoke-blog-filter-block';
if ( ! empty( $block['className'] ) ) {
    $class_name .= ' ' . $block['className'];
}

$style_attr = '';
if ( $is_preview ) {
    // In backend editor preview, avoid absolute/sticky overlaying editor controls
    $style_attr = ' style="position: relative; top: auto; z-index: 1;"';
} elseif ( ! $is_sticky ) {
    $style_attr = ' style="position: static; box-shadow: none;"';
}

$anchor = ! empty( $block['anchor'] ) ? ' id="' . esc_attr( $block['anchor'] ) . '"' : '';
?>

<section class="<?php echo esc_attr( $class_name ); ?>"<?php echo $anchor; ?><?php echo $style_attr; ?>>
    <div class="container-fluid px-lg-5 px-3">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <!-- Filter Buttons -->
            <div class="blog-filter-pills" id="blogFilterContainer">
                <?php if ( $show_all_pill ) : ?>
                    <button type="button" class="blog-filter-btn active" data-filter="all">
                        <?php echo esc_html( $all_label ); ?>
                    </button>
                <?php endif; ?>

                <?php foreach ( $categories_to_display as $cat ) : ?>
                    <button type="button" class="blog-filter-btn" data-filter="<?php echo esc_attr( $cat->slug ); ?>">
                        <?php echo esc_html( $cat->name ); ?>
                    </button>
                <?php endforeach; ?>
            </div>

            <!-- Quick Search -->
            <?php if ( $enable_search ) : ?>
                <div class="blog-search-box">
                    <input type="text" id="blogSearchInput" placeholder="<?php echo esc_attr( $search_placeholder ); ?>" aria-label="<?php esc_attr_e( 'Search articles', 'bespoke-blocks' ); ?>">
                    <i class="bi bi-search blog-search-icon" aria-hidden="true"></i>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>
