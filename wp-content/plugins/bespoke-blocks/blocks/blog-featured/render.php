<?php
/**
 * Block: Featured Blog Article Template
 * Reference: html/blog.html lines 154-203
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
$content_source  = function_exists( 'get_field' ) ? ( get_field( 'content_source' ) ?: 'post' ) : 'post';
$selected_post   = function_exists( 'get_field' ) ? get_field( 'selected_post' ) : null;
$primary_badge   = function_exists( 'get_field' ) ? get_field( 'primary_badge' ) : '';
$secondary_badge = function_exists( 'get_field' ) ? get_field( 'secondary_badge' ) : '';
$custom_image    = function_exists( 'get_field' ) ? get_field( 'featured_image' ) : null;
$custom_title    = function_exists( 'get_field' ) ? get_field( 'article_title' ) : '';
$custom_excerpt  = function_exists( 'get_field' ) ? get_field( 'article_excerpt' ) : '';
$custom_author   = function_exists( 'get_field' ) ? get_field( 'author_name' ) : '';
$custom_date     = function_exists( 'get_field' ) ? get_field( 'published_date' ) : '';
$custom_readtime = function_exists( 'get_field' ) ? get_field( 'reading_time' ) : '';
$button_text     = function_exists( 'get_field' ) ? get_field( 'button_text' ) : '';
$button_url      = function_exists( 'get_field' ) ? get_field( 'button_url' ) : '';

// 2. Resolve WordPress Post Object if applicable
$post_obj = null;

if ( 'post' === $content_source && ! empty( $selected_post ) ) {
    if ( is_object( $selected_post ) && isset( $selected_post->ID ) ) {
        $post_obj = $selected_post;
    } elseif ( is_numeric( $selected_post ) ) {
        $post_obj = get_post( (int) $selected_post );
    }
} elseif ( 'latest' === $content_source ) {
    $sticky_posts = get_option( 'sticky_posts' );
    $query_args   = array(
        'posts_per_page'      => 1,
        'post_status'         => 'publish',
        'ignore_sticky_posts' => 0,
    );
    if ( ! empty( $sticky_posts ) ) {
        $query_args['post__in'] = $sticky_posts;
    }
    $latest_query = new WP_Query( $query_args );
    if ( $latest_query->have_posts() ) {
        $post_obj = $latest_query->posts[0];
    } else {
        // Fallback to latest published post
        $fallback_query = new WP_Query( array(
            'posts_per_page' => 1,
            'post_status'    => 'publish',
        ) );
        if ( $fallback_query->have_posts() ) {
            $post_obj = $fallback_query->posts[0];
        }
    }
    wp_reset_postdata();
}

// 3. Fallback resolution for each field
$title = ! empty( $custom_title ) ? $custom_title : ( $post_obj ? get_the_title( $post_obj ) : '' );

$excerpt = '';
if ( ! empty( $custom_excerpt ) ) {
    $excerpt = $custom_excerpt;
} elseif ( $post_obj ) {
    if ( has_excerpt( $post_obj ) ) {
        $excerpt = get_the_excerpt( $post_obj );
    } else {
        $excerpt = wp_trim_words( wp_strip_all_tags( $post_obj->post_content ), 32, '...' );
    }
}

$permalink = ! empty( $button_url ) ? $button_url : ( $post_obj ? get_permalink( $post_obj ) : '#' );
$cta_label = ! empty( $button_text ) ? $button_text : __( 'READ FULL STORY', 'bespoke-blocks' );

// Primary badge default
if ( empty( $primary_badge ) ) {
    $primary_badge = __( 'FEATURED STORY', 'bespoke-blocks' );
}

// Secondary badge (category tag)
if ( empty( $secondary_badge ) && $post_obj ) {
    $categories = get_the_category( $post_obj->ID );
    if ( ! empty( $categories ) && ! is_wp_error( $categories ) ) {
        $secondary_badge = strtoupper( $categories[0]->name );
    }
}

// Publication Date
$date_display = '';
if ( ! empty( $custom_date ) ) {
    $date_display = $custom_date;
} elseif ( $post_obj ) {
    $date_display = get_the_date( 'F d, Y', $post_obj );
}

// Author Name
$author_display = '';
if ( ! empty( $custom_author ) ) {
    $author_display = $custom_author;
} elseif ( $post_obj ) {
    $author_display = get_the_author_meta( 'display_name', $post_obj->post_author );
}

// Reading Time
$read_time_display = '';
if ( ! empty( $custom_readtime ) ) {
    $read_time_display = $custom_readtime;
} elseif ( $post_obj && ! empty( $post_obj->post_content ) ) {
    $word_count = str_word_count( wp_strip_all_tags( $post_obj->post_content ) );
    $minutes    = max( 1, (int) ceil( $word_count / 200 ) );
    /* translators: %d: estimated reading time in minutes */
    $read_time_display = sprintf( __( '%d Min Read', 'bespoke-blocks' ), $minutes );
}

// Image Resolution
$image_url = '';
$image_alt = ! empty( $title ) ? $title : __( 'Featured Article', 'bespoke-blocks' );

if ( ! empty( $custom_image ) ) {
    if ( is_array( $custom_image ) && ! empty( $custom_image['url'] ) ) {
        $image_url = $custom_image['url'];
        if ( ! empty( $custom_image['alt'] ) ) {
            $image_alt = $custom_image['alt'];
        }
    } elseif ( is_numeric( $custom_image ) ) {
        $image_url = wp_get_attachment_image_url( $custom_image, 'full' );
        $alt_meta  = get_post_meta( $custom_image, '_wp_attachment_image_alt', true );
        if ( $alt_meta ) {
            $image_alt = $alt_meta;
        }
    } elseif ( is_string( $custom_image ) ) {
        $image_url = $custom_image;
    }
} elseif ( $post_obj && has_post_thumbnail( $post_obj ) ) {
    $thumb_id  = get_post_thumbnail_id( $post_obj );
    $image_url = wp_get_attachment_image_url( $thumb_id, 'full' );
    $alt_meta  = get_post_meta( $thumb_id, '_wp_attachment_image_alt', true );
    if ( $alt_meta ) {
        $image_alt = $alt_meta;
    }
}

// Gutenberg Backend Editor Placeholder
if ( empty( $title ) && empty( $image_url ) && $is_preview ) {
    ?>
    <div class="blog-featured-section py-5 text-center bg-light border p-4">
        <h3 class="mb-2"><?php esc_html_e( 'Featured Blog Article Block', 'bespoke-blocks' ); ?></h3>
        <p class="text-muted mb-0"><?php esc_html_e( 'Select a blog post or enter custom content in the block inspector panel.', 'bespoke-blocks' ); ?></p>
    </div>
    <?php
    return;
}

if ( empty( $title ) && empty( $image_url ) ) {
    return;
}

$class_name = 'blog-featured-section bespoke-blog-featured-block';
if ( ! empty( $block['className'] ) ) {
    $class_name .= ' ' . $block['className'];
}

$anchor = ! empty( $block['anchor'] ) ? ' id="' . esc_attr( $block['anchor'] ) . '"' : '';
?>

<section class="<?php echo esc_attr( $class_name ); ?>"<?php echo $anchor; ?> data-aos="fade-up">
    <div class="container-fluid px-lg-5 px-3">
        <div class="featured-blog-card">
            <div class="row g-0">
                <!-- Featured Visual -->
                <div class="col-lg-7">
                    <div class="featured-img-wrap">
                        <?php if ( ! empty( $image_url ) ) : ?>
                            <a href="<?php echo esc_url( $permalink ); ?>" tabindex="-1" aria-hidden="true">
                                <img src="<?php echo esc_url( $image_url ); ?>" alt="<?php echo esc_attr( $image_alt ); ?>" loading="lazy">
                            </a>
                        <?php else : ?>
                            <div class="bg-secondary w-100 h-100 min-vh-50 d-flex align-items-center justify-content-center text-white-50">
                                <i class="bi bi-image fs-1"></i>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Featured Body -->
                <div class="col-lg-5">
                    <div class="featured-content-wrap">
                        <?php if ( ! empty( $primary_badge ) || ! empty( $secondary_badge ) ) : ?>
                            <div class="mb-3">
                                <?php if ( ! empty( $primary_badge ) ) : ?>
                                    <span class="blog-badge"><?php echo esc_html( $primary_badge ); ?></span>
                                <?php endif; ?>
                                <?php if ( ! empty( $secondary_badge ) ) : ?>
                                    <span class="blog-badge blog-badge-outline ms-1"><?php echo esc_html( $secondary_badge ); ?></span>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <?php if ( ! empty( $date_display ) || ! empty( $read_time_display ) || ! empty( $author_display ) ) : ?>
                            <div class="blog-meta-inline">
                                <?php if ( ! empty( $date_display ) ) : ?>
                                    <span><i class="bi bi-calendar3"></i> <?php echo esc_html( $date_display ); ?></span>
                                <?php endif; ?>

                                <?php if ( ! empty( $date_display ) && ! empty( $read_time_display ) ) : ?>
                                    <span class="meta-dot">●</span>
                                <?php endif; ?>

                                <?php if ( ! empty( $read_time_display ) ) : ?>
                                    <span><i class="bi bi-clock"></i> <?php echo esc_html( $read_time_display ); ?></span>
                                <?php endif; ?>

                                <?php if ( ( ! empty( $date_display ) || ! empty( $read_time_display ) ) && ! empty( $author_display ) ) : ?>
                                    <span class="meta-dot">●</span>
                                <?php endif; ?>

                                <?php if ( ! empty( $author_display ) ) : ?>
                                    <span>
                                        <?php
                                        $display_author_text = ( 0 === stripos( $author_display, 'By' ) ) ? $author_display : 'By ' . $author_display;
                                        echo esc_html( $display_author_text );
                                        ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <?php if ( ! empty( $title ) ) : ?>
                            <h2 class="featured-title">
                                <a href="<?php echo esc_url( $permalink ); ?>"><?php echo esc_html( $title ); ?></a>
                            </h2>
                        <?php endif; ?>

                        <?php if ( ! empty( $excerpt ) ) : ?>
                            <p class="featured-excerpt">
                                <?php echo esc_html( $excerpt ); ?>
                            </p>
                        <?php endif; ?>

                        <div>
                            <a href="<?php echo esc_url( $permalink ); ?>" class="blog-read-more-btn">
                                <?php echo esc_html( $cta_label ); ?>
                                <svg width="18" height="12" viewBox="0 0 18 12" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <line x1="1" y1="6" x2="16" y2="6"></line>
                                    <polyline points="11 1 16 6 11 11"></polyline>
                                </svg>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
