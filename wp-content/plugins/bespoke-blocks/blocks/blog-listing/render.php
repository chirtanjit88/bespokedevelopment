<?php
/**
 * Block: Blog Articles Grid & Sidebar Template
 * Reference: html/blog.html lines 205-514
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

// 1. Grid & Query Settings
$posts_per_page    = function_exists( 'get_field' ) ? get_field( 'posts_per_page' ) : 6;
$order_by          = function_exists( 'get_field' ) ? ( get_field( 'order_by' ) ?: 'date' ) : 'date';
$exclude_sticky    = function_exists( 'get_field' ) ? get_field( 'exclude_sticky' ) : true;
$read_more_text    = function_exists( 'get_field' ) ? ( get_field( 'read_more_text' ) ?: __( 'READ ARTICLE', 'bespoke-blocks' ) ) : __( 'READ ARTICLE', 'bespoke-blocks' );
$enable_pagination = function_exists( 'get_field' ) ? get_field( 'enable_pagination' ) : true;

$per_page_num = ! empty( $posts_per_page ) ? (int) $posts_per_page : 6;
if ( null === $exclude_sticky ) {
    $exclude_sticky = true;
}
if ( null === $enable_pagination ) {
    $enable_pagination = true;
}

// 2. Sidebar Settings
$enable_sidebar   = function_exists( 'get_field' ) ? get_field( 'enable_sidebar' ) : true;
$sidebar_position = function_exists( 'get_field' ) ? ( get_field( 'sidebar_position' ) ?: 'right' ) : 'right';
if ( null === $enable_sidebar ) {
    $enable_sidebar = true;
}

// Curator Widget
$enable_curator      = function_exists( 'get_field' ) ? get_field( 'enable_curator_widget' ) : true;
$curator_title       = function_exists( 'get_field' ) ? ( get_field( 'curator_widget_title' ) ?: __( 'From The Curator', 'bespoke-blocks' ) ) : __( 'From The Curator', 'bespoke-blocks' );
$curator_avatar_f    = function_exists( 'get_field' ) ? get_field( 'curator_avatar' ) : null;
$curator_name        = function_exists( 'get_field' ) ? ( get_field( 'curator_name' ) ?: 'Arundhati Sen' ) : 'Arundhati Sen';
$curator_designation = function_exists( 'get_field' ) ? ( get_field( 'curator_designation' ) ?: 'Head of Bespoke Curation' ) : 'Head of Bespoke Curation';
$curator_quote       = function_exists( 'get_field' ) ? ( get_field( 'curator_quote' ) ?: '"True gifting is an art form. It is the language of honor, gratitude, and lasting connection. Welcome to our journal."' ) : '"True gifting is an art form. It is the language of honor, gratitude, and lasting connection. Welcome to our journal."';
if ( null === $enable_curator ) {
    $enable_curator = true;
}

// Trending Stories Widget
$enable_trending = function_exists( 'get_field' ) ? get_field( 'enable_trending_widget' ) : true;
$trending_title  = function_exists( 'get_field' ) ? ( get_field( 'trending_widget_title' ) ?: __( 'Trending Stories', 'bespoke-blocks' ) ) : __( 'Trending Stories', 'bespoke-blocks' );
$trending_source = function_exists( 'get_field' ) ? ( get_field( 'trending_source' ) ?: 'auto' ) : 'auto';
$trending_posts  = function_exists( 'get_field' ) ? get_field( 'trending_posts' ) : null;
$trending_limit  = function_exists( 'get_field' ) ? ( (int) get_field( 'trending_limit' ) ?: 4 ) : 4;
if ( null === $enable_trending ) {
    $enable_trending = true;
}

// Corporate Catalogue CTA Box
$enable_cta    = function_exists( 'get_field' ) ? get_field( 'enable_cta_widget' ) : true;
$cta_icon      = function_exists( 'get_field' ) ? ( get_field( 'cta_icon' ) ?: 'bi-box2-heart' ) : 'bi-box2-heart';
$cta_title     = function_exists( 'get_field' ) ? ( get_field( 'cta_title' ) ?: __( 'Planning Corporate Gifting?', 'bespoke-blocks' ) ) : __( 'Planning Corporate Gifting?', 'bespoke-blocks' );
$cta_desc      = function_exists( 'get_field' ) ? ( get_field( 'cta_description' ) ?: __( 'Download our curated 2024-25 Corporate Catalogue & Bespoke Lookbook for bulk order solutions.', 'bespoke-blocks' ) ) : __( 'Download our curated 2024-25 Corporate Catalogue & Bespoke Lookbook for bulk order solutions.', 'bespoke-blocks' );
$cta_btn_text  = function_exists( 'get_field' ) ? ( get_field( 'cta_button_text' ) ?: __( 'REQUEST CATALOGUE', 'bespoke-blocks' ) ) : __( 'REQUEST CATALOGUE', 'bespoke-blocks' );
$cta_btn_url   = function_exists( 'get_field' ) ? ( get_field( 'cta_button_url' ) ?: '#enquireModal' ) : '#enquireModal';
if ( null === $enable_cta ) {
    $enable_cta = true;
}

// Topics / Tag Cloud Widget
$enable_tags    = function_exists( 'get_field' ) ? get_field( 'enable_tags_widget' ) : true;
$tags_title     = function_exists( 'get_field' ) ? ( get_field( 'tags_widget_title' ) ?: __( 'Explore Topics', 'bespoke-blocks' ) ) : __( 'Explore Topics', 'bespoke-blocks' );
$tags_source    = function_exists( 'get_field' ) ? ( get_field( 'tags_source' ) ?: 'auto' ) : 'auto';
$custom_tags    = function_exists( 'get_field' ) ? get_field( 'custom_tags' ) : null;
if ( null === $enable_tags ) {
    $enable_tags = true;
}

// 3. Resolve Current Page
if ( get_query_var( 'paged' ) ) {
    $current_paged = get_query_var( 'paged' );
} elseif ( get_query_var( 'page' ) ) {
    $current_paged = get_query_var( 'page' );
} else {
    $current_paged = 1;
}

// 4. Build WP_Query for Articles Grid
$sticky_ids = get_option( 'sticky_posts' );
$query_args = array(
    'post_type'      => 'post',
    'post_status'    => 'publish',
    'posts_per_page' => $per_page_num,
    'paged'          => $current_paged,
);

if ( $exclude_sticky && ! empty( $sticky_ids ) ) {
    $query_args['post__not_in'] = $sticky_ids;
}

if ( 'popular' === $order_by ) {
    $query_args['orderby'] = 'comment_count';
    $query_args['order']   = 'DESC';
} elseif ( 'title' === $order_by ) {
    $query_args['orderby'] = 'title';
    $query_args['order']   = 'ASC';
} else {
    $query_args['orderby'] = 'date';
    $query_args['order']   = 'DESC';
}

$blog_query = new WP_Query( $query_args );

// Image resolver helper
$resolve_img = function( $field ) {
    if ( is_array( $field ) && ! empty( $field['url'] ) ) {
        return array( 'url' => $field['url'], 'alt' => ( ! empty( $field['alt'] ) ? $field['alt'] : '' ) );
    } elseif ( is_numeric( $field ) ) {
        return array(
            'url' => wp_get_attachment_image_url( $field, 'full' ),
            'alt' => get_post_meta( $field, '_wp_attachment_image_alt', true ),
        );
    } elseif ( is_string( $field ) && ! empty( $field ) ) {
        return array( 'url' => $field, 'alt' => '' );
    }
    return array( 'url' => '', 'alt' => '' );
};

$curator_avatar_info = $resolve_img( $curator_avatar_f );
$curator_avatar_url  = $curator_avatar_info['url'];

// 5. Classes & Wrapper
$class_name = 'blog-main-section bespoke-blog-listing-block';
if ( ! empty( $block['className'] ) ) {
    $class_name .= ' ' . $block['className'];
}

$anchor = ! empty( $block['anchor'] ) ? ' id="' . esc_attr( $block['anchor'] ) . '"' : '';

$grid_col_class = $enable_sidebar ? 'col-lg-8' : 'col-lg-12';
$side_col_class = 'col-lg-4';
?>

<section class="<?php echo esc_attr( $class_name ); ?>"<?php echo $anchor; ?> data-aos="fade-up">
    <div class="container-fluid px-lg-5 px-3">
        <div class="row <?php echo ( 'left' === $sidebar_position && $enable_sidebar ) ? 'flex-lg-row-reverse' : ''; ?>">
            <!-- Articles Grid Column -->
            <div class="<?php echo esc_attr( $grid_col_class ); ?>">
                <div class="row g-4" id="blogPostsGrid">
                    <?php
                    if ( $blog_query->have_posts() ) :
                        while ( $blog_query->have_posts() ) :
                            $blog_query->the_post();
                            $post_id    = get_the_ID();
                            $categories = get_the_category( $post_id );
                            $primary_cat = ! empty( $categories ) ? $categories[0] : null;
                            $cat_slug    = $primary_cat ? $primary_cat->slug : 'all';
                            $cat_name    = $primary_cat ? $primary_cat->name : '';

                            // Calculate reading time
                            $word_count = str_word_count( wp_strip_all_tags( get_the_content() ) );
                            $read_min   = max( 1, (int) ceil( $word_count / 200 ) );

                            // Post thumbnail
                            $thumb_url = has_post_thumbnail( $post_id ) ? get_the_post_thumbnail_url( $post_id, 'large' ) : '';
                            $thumb_alt = get_the_title();
                            ?>
                            <div class="col-md-6 blog-post-item" data-category="<?php echo esc_attr( $cat_slug ); ?>">
                                <div class="blog-grid-card">
                                    <div class="blog-grid-img-wrap">
                                        <?php if ( ! empty( $cat_name ) ) : ?>
                                            <span class="blog-badge blog-grid-badge"><?php echo esc_html( strtoupper( $cat_name ) ); ?></span>
                                        <?php endif; ?>
                                        <a href="<?php the_permalink(); ?>">
                                            <?php if ( ! empty( $thumb_url ) ) : ?>
                                                <img src="<?php echo esc_url( $thumb_url ); ?>" alt="<?php echo esc_attr( $thumb_alt ); ?>" loading="lazy">
                                            <?php else : ?>
                                                <div class="bg-secondary w-100 h-100 d-flex align-items-center justify-content-center text-white-50">
                                                    <i class="bi bi-image fs-1"></i>
                                                </div>
                                            <?php endif; ?>
                                        </a>
                                    </div>
                                    <div class="blog-grid-body">
                                        <div class="blog-grid-meta">
                                            <span><i class="bi bi-calendar3"></i> <?php echo esc_html( get_the_date( 'M d, Y' ) ); ?></span>
                                            <span>•</span>
                                            <span><?php echo esc_html( sprintf( __( '%d Min Read', 'bespoke-blocks' ), $read_min ) ); ?></span>
                                        </div>
                                        <h3 class="blog-grid-title">
                                            <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                                        </h3>
                                        <p class="blog-grid-excerpt">
                                            <?php
                                            if ( has_excerpt() ) {
                                                echo esc_html( wp_trim_words( get_the_excerpt(), 20, '...' ) );
                                            } else {
                                                echo esc_html( wp_trim_words( wp_strip_all_tags( get_the_content() ), 20, '...' ) );
                                            }
                                            ?>
                                        </p>
                                        <div class="blog-grid-footer">
                                            <a href="<?php the_permalink(); ?>" class="blog-read-more-btn">
                                                <?php echo esc_html( $read_more_text ); ?> <i class="bi bi-arrow-right"></i>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php
                        endwhile;
                        wp_reset_postdata();
                    else :
                        ?>
                        <div class="col-12 py-5 text-center">
                            <p class="text-muted"><?php esc_html_e( 'No blog articles found matching your criteria.', 'bespoke-blocks' ); ?></p>
                        </div>
                        <?php
                    endif;
                    ?>
                </div>

                <!-- Dynamic Pagination -->
                <?php if ( $enable_pagination && $blog_query->max_num_pages > 1 ) : ?>
                    <div class="blog-pagination-wrapper">
                        <?php
                        $big = 999999999;
                        $page_links = paginate_links( array(
                            'base'      => str_replace( $big, '%#%', esc_url( get_pagenum_link( $big ) ) ),
                            'format'    => '?paged=%#%',
                            'current'   => max( 1, $current_paged ),
                            'total'     => $blog_query->max_num_pages,
                            'prev_text' => '<i class="bi bi-arrow-left me-1"></i> ' . __( 'Prev', 'bespoke-blocks' ),
                            'next_text' => __( 'Next', 'bespoke-blocks' ) . ' <i class="bi bi-arrow-right ms-1"></i>',
                            'type'      => 'array',
                            'end_size'  => 2,
                            'mid_size'  => 1,
                        ) );

                        if ( ! empty( $page_links ) ) {
                            foreach ( $page_links as $link ) {
                                // Add button classes to match design
                                if ( strpos( $link, 'current' ) !== false ) {
                                    $link = preg_replace( '/<span class=[\'"][^\'"]*current[^\'"]*[\'"]>(.*?)<\/span>/', '<button class="blog-page-btn active">$1</button>', $link );
                                } elseif ( strpos( $link, 'next' ) !== false ) {
                                    $link = str_replace( 'class="next page-numbers"', 'class="blog-page-btn next-btn"', $link );
                                    $link = str_replace( 'class=\'next page-numbers\'', 'class="blog-page-btn next-btn"', $link );
                                } elseif ( strpos( $link, 'prev' ) !== false ) {
                                    $link = str_replace( 'class="prev page-numbers"', 'class="blog-page-btn prev-btn"', $link );
                                    $link = str_replace( 'class=\'prev page-numbers\'', 'class="blog-page-btn prev-btn"', $link );
                                } else {
                                    $link = str_replace( 'class="page-numbers"', 'class="blog-page-btn"', $link );
                                    $link = str_replace( 'class=\'page-numbers\'', 'class="blog-page-btn"', $link );
                                }
                                echo $link; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                            }
                        }
                        ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Sidebar Column -->
            <?php if ( $enable_sidebar ) : ?>
                <div class="<?php echo esc_attr( $side_col_class ); ?>">
                    <aside class="blog-sidebar">

                        <!-- 1. Curator Widget -->
                        <?php if ( $enable_curator ) : ?>
                            <div class="blog-sidebar-widget curator-widget">
                                <?php if ( ! empty( $curator_title ) ) : ?>
                                    <h4 class="sidebar-widget-title"><?php echo esc_html( $curator_title ); ?></h4>
                                <?php endif; ?>

                                <?php if ( ! empty( $curator_avatar_url ) ) : ?>
                                    <img src="<?php echo esc_url( $curator_avatar_url ); ?>" alt="<?php echo esc_attr( $curator_name ); ?>" class="curator-avatar" loading="lazy">
                                <?php endif; ?>

                                <?php if ( ! empty( $curator_name ) ) : ?>
                                    <h5 class="curator-name"><?php echo esc_html( $curator_name ); ?></h5>
                                <?php endif; ?>

                                <?php if ( ! empty( $curator_designation ) ) : ?>
                                    <p class="curator-role"><?php echo esc_html( $curator_designation ); ?></p>
                                <?php endif; ?>

                                <?php if ( ! empty( $curator_quote ) ) : ?>
                                    <p class="curator-desc"><?php echo esc_html( $curator_quote ); ?></p>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <!-- 2. Trending Stories Widget -->
                        <?php if ( $enable_trending ) : ?>
                            <div class="blog-sidebar-widget">
                                <?php if ( ! empty( $trending_title ) ) : ?>
                                    <h4 class="sidebar-widget-title"><?php echo esc_html( $trending_title ); ?></h4>
                                <?php endif; ?>

                                <?php
                                $trending_items = array();
                                if ( 'manual' === $trending_source && ! empty( $trending_posts ) ) {
                                    foreach ( $trending_posts as $tp ) {
                                        if ( is_object( $tp ) ) {
                                            $trending_items[] = $tp;
                                        } elseif ( is_numeric( $tp ) ) {
                                            $trending_items[] = get_post( (int) $tp );
                                        }
                                    }
                                } else {
                                    // Auto query popular / recent posts
                                    $trending_query = new WP_Query( array(
                                        'post_type'      => 'post',
                                        'post_status'    => 'publish',
                                        'posts_per_page' => $trending_limit,
                                        'orderby'        => 'date',
                                        'order'          => 'DESC',
                                    ) );
                                    if ( $trending_query->have_posts() ) {
                                        $trending_items = $trending_query->posts;
                                    }
                                    wp_reset_postdata();
                                }

                                if ( ! empty( $trending_items ) ) :
                                    foreach ( $trending_items as $t_post ) :
                                        $t_thumb = has_post_thumbnail( $t_post->ID ) ? get_the_post_thumbnail_url( $t_post->ID, 'thumbnail' ) : '';
                                        ?>
                                        <div class="trending-post-item">
                                            <div class="trending-post-thumb">
                                                <a href="<?php echo esc_url( get_permalink( $t_post->ID ) ); ?>">
                                                    <?php if ( ! empty( $t_thumb ) ) : ?>
                                                        <img src="<?php echo esc_url( $t_thumb ); ?>" alt="<?php echo esc_attr( get_the_title( $t_post->ID ) ); ?>" loading="lazy">
                                                    <?php else : ?>
                                                        <div class="bg-secondary w-100 h-100 d-flex align-items-center justify-content-center text-white-50">
                                                            <i class="bi bi-image"></i>
                                                        </div>
                                                    <?php endif; ?>
                                                </a>
                                            </div>
                                            <div class="trending-post-info">
                                                <span class="trending-post-date"><?php echo esc_html( strtoupper( get_the_date( 'F d, Y', $t_post->ID ) ) ); ?></span>
                                                <h5 class="trending-post-title">
                                                    <a href="<?php echo esc_url( get_permalink( $t_post->ID ) ); ?>">
                                                        <?php echo esc_html( get_the_title( $t_post->ID ) ); ?>
                                                    </a>
                                                </h5>
                                            </div>
                                        </div>
                                        <?php
                                    endforeach;
                                endif;
                                ?>
                            </div>
                        <?php endif; ?>

                        <!-- 3. Corporate Catalogue CTA Box -->
                        <?php if ( $enable_cta ) : ?>
                            <div class="sidebar-cta-box mb-4">
                                <?php if ( ! empty( $cta_icon ) ) : ?>
                                    <i class="<?php echo esc_attr( $cta_icon ); ?> sidebar-cta-icon" aria-hidden="true"></i>
                                <?php endif; ?>

                                <?php if ( ! empty( $cta_title ) ) : ?>
                                    <h4 class="sidebar-cta-title"><?php echo esc_html( $cta_title ); ?></h4>
                                <?php endif; ?>

                                <?php if ( ! empty( $cta_desc ) ) : ?>
                                    <p class="sidebar-cta-desc"><?php echo esc_html( $cta_desc ); ?></p>
                                <?php endif; ?>

                                <?php if ( ! empty( $cta_btn_text ) ) : ?>
                                    <a href="<?php echo esc_url( $cta_btn_url ); ?>" <?php echo ( '#enquireModal' === $cta_btn_url ) ? 'data-bs-toggle="modal"' : ''; ?> class="btn-sidebar-cta">
                                        <?php echo esc_html( $cta_btn_text ); ?> <i class="bi bi-arrow-right ms-1"></i>
                                    </a>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <!-- 4. Explore Topics / Tag Cloud -->
                        <?php if ( $enable_tags ) : ?>
                            <div class="blog-sidebar-widget">
                                <?php if ( ! empty( $tags_title ) ) : ?>
                                    <h4 class="sidebar-widget-title"><?php echo esc_html( $tags_title ); ?></h4>
                                <?php endif; ?>

                                <div class="tag-cloud-list">
                                    <?php
                                    if ( 'custom' === $tags_source && ! empty( $custom_tags ) && is_array( $custom_tags ) ) {
                                        foreach ( $custom_tags as $ctag ) {
                                            $t_lbl = ! empty( $ctag['tag_label'] ) ? $ctag['tag_label'] : '';
                                            $t_url = ! empty( $ctag['tag_url'] ) ? $ctag['tag_url'] : '#';
                                            if ( ! empty( $t_lbl ) ) {
                                                $t_display = ( 0 === strpos( $t_lbl, '#' ) ) ? $t_lbl : '#' . $t_lbl;
                                                echo '<a href="' . esc_url( $t_url ) . '" class="tag-cloud-item">' . esc_html( $t_display ) . '</a>';
                                            }
                                        }
                                    } else {
                                        // Auto query WordPress post tags
                                        $wp_tags = get_tags( array(
                                            'hide_empty' => true,
                                            'number'     => 12,
                                        ) );
                                        if ( ! empty( $wp_tags ) && ! is_wp_error( $wp_tags ) ) {
                                            foreach ( $wp_tags as $wptag ) {
                                                echo '<a href="' . esc_url( get_tag_link( $wptag->term_id ) ) . '" class="tag-cloud-item">#' . esc_html( $wptag->name ) . '</a>';
                                            }
                                        } else {
                                            // Fallback tags if no tags assigned yet
                                            $fallback_tags = array( 'CorporateGifting', 'FestiveHampers', 'EcoLuxury', 'WeddingInvites', 'ArtisanalSweets', 'ExecutiveGifts', 'KeepsakeBoxes', 'BrandEtiquette' );
                                            foreach ( $fallback_tags as $ft ) {
                                                echo '<a href="#" class="tag-cloud-item">#' . esc_html( $ft ) . '</a>';
                                            }
                                        }
                                    }
                                    ?>
                                </div>
                            </div>
                        <?php endif; ?>

                    </aside>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>
