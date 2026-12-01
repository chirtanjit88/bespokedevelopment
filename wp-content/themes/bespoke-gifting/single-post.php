<?php
/**
 * The template for displaying all single posts
 *
 * Reference: html/blog-details.html
 *
 * @package Bespoke_Gifting
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

get_header();

while ( have_posts() ) :
    the_post();
    $post_id         = get_the_ID();
    $post_title      = get_the_title();
    $post_permalink  = get_permalink();
    $post_excerpt    = get_the_excerpt();
    $post_date       = get_the_date( 'F j, Y' );
    $author_id       = get_the_author_meta( 'ID' );
    $author_name     = get_the_author_meta( 'display_name' );
    $author_bio      = get_the_author_meta( 'description' );
    $author_avatar   = get_avatar_url( $author_id, array( 'size' => 180 ) );
    
    // Default fallback bio if author description is empty
    if ( empty( $author_bio ) ) {
        $author_bio = __( 'With over twelve years dedicated to the luxury design and bespoke gifting industry, our curation specialists redefine executive hospitality, royal celebration hampers, and sustainable presentation for prominent business houses and private estates.', 'bespoke-gifting' );
    }

    // Categories
    $categories  = get_the_category();
    $primary_cat = ! empty( $categories ) ? $categories[0] : null;
    $cat_names   = array();
    if ( ! empty( $categories ) ) {
        foreach ( $categories as $c ) {
            $cat_names[] = $c->name;
        }
    }
    $hero_pretitle = ! empty( $cat_names ) ? implode( ' & ', array_slice( $cat_names, 0, 2 ) ) : __( 'JOURNAL & EDITORIAL', 'bespoke-gifting' );

    // Reading time calculation (approx 200 words per minute)
    $clean_content = wp_strip_all_tags( get_the_content() );
    $word_count    = str_word_count( $clean_content );
    $reading_time  = max( 1, (int) ceil( $word_count / 200 ) );

    // Blog Archive URL
    $blog_page_id  = get_option( 'page_for_posts' );
    $blog_page_url = $blog_page_id ? get_permalink( $blog_page_id ) : home_url( '/blog/' );

    // Hero Background image (check ACF or featured image fallback or contact-hero.png)
    $hero_bg_img = get_template_directory_uri() . '/assets/images/contact-hero.png';

    // Format Hero Title: highlight second clause if colon exists
    if ( strpos( $post_title, ':' ) !== false ) {
        $parts = explode( ':', $post_title, 2 );
        $hero_title_html = esc_html( trim( $parts[0] ) ) . '<br><span class="highlight">' . esc_html( trim( $parts[1] ) ) . '</span>';
    } else {
        $hero_title_html = esc_html( $post_title );
    }

    // Process Content & Extract Headings for Table of Contents
    $raw_content = apply_filters( 'the_content', get_the_content() );
    $headings    = array();
    $toc_counter = 0;

    $processed_content = preg_replace_callback(
        '/<h2([^>]*)>(.*?)<\/h2>/i',
        function ( $matches ) use ( &$headings, &$toc_counter ) {
            $toc_counter++;
            $attrs = $matches[1];
            $title = wp_strip_all_tags( $matches[2] );
            
            // Extract or generate ID
            if ( preg_match( '/id=[\'"]([^\'"]+)[\'"]/i', $attrs, $id_match ) ) {
                $slug = $id_match[1];
            } else {
                $slug = sanitize_title( $title );
                if ( empty( $slug ) ) {
                    $slug = 'section-' . $toc_counter;
                }
                $attrs .= ' id="' . esc_attr( $slug ) . '"';
            }

            $headings[] = array(
                'id'    => $slug,
                'title' => $title,
            );

            return '<h2' . $attrs . '>' . $matches[2] . '</h2>';
        },
        $raw_content
    );

    // Social Sharing URL Encoded
    $share_url   = rawurlencode( $post_permalink );
    $share_title = rawurlencode( html_entity_decode( $post_title, ENT_QUOTES, 'UTF-8' ) );
    ?>

    <main id="primary" class="site-main">

        <!-- ==========================================================================
             BLOG DETAIL HERO BANNER (Exact Match like Products & Contact Page)
             ========================================================================== -->
        <section class="blog-detail-hero-section" data-aos="fade-up">
            <!-- Right Bleed Showcase Image -->
            <div class="blog-detail-hero-bg-img">
                <img src="<?php echo esc_url( $hero_bg_img ); ?>" alt="<?php echo esc_attr( $post_title ); ?>" loading="eager">
            </div>

            <div class="container-fluid px-lg-5 px-3 position-relative" style="z-index: 2;">
                <div class="row align-items-center">
                    <div class="col-lg-7 col-xl-6">
                        <span class="blog-detail-hero-pretitle"><?php echo esc_html( strtoupper( $hero_pretitle ) ); ?></span>
                        <h1 class="blog-detail-hero-title">
                            <?php echo $hero_title_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        </h1>
                        <?php if ( ! empty( $post_excerpt ) ) : ?>
                            <p><?php echo esc_html( $post_excerpt ); ?></p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </section>

        <!-- ==========================================================================
             ARTICLE EDITORIAL BODY & SIDEBAR
             ========================================================================== -->
        <section class="article-body-section pt-5 pb-5" data-aos="fade-up">
            <div class="container-fluid px-lg-5 px-3">
                
                <!-- Breadcrumb & Social Share Header Bar -->
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 pb-4 mb-4 border-bottom">
                    <nav aria-label="<?php esc_attr_e( 'Breadcrumb', 'bespoke-gifting' ); ?>">
                        <div class="article-breadcrumb mb-0">
                            <a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'bespoke-gifting' ); ?></a>
                            <span class="article-breadcrumb-sep">/</span>
                            <a href="<?php echo esc_url( $blog_page_url ); ?>"><?php esc_html_e( 'Journal', 'bespoke-gifting' ); ?></a>
                            <?php if ( $primary_cat ) : ?>
                                <span class="article-breadcrumb-sep">/</span>
                                <a href="<?php echo esc_url( get_category_link( $primary_cat->term_id ) ); ?>"><?php echo esc_html( $primary_cat->name ); ?></a>
                            <?php endif; ?>
                            <span class="article-breadcrumb-sep">/</span>
                            <span class="text-truncate" style="max-width: 320px; display: inline-block; vertical-align: bottom;"><?php the_title(); ?></span>
                        </div>
                    </nav>

                    <div class="article-share-links">
                        <span class="article-share-label"><?php esc_html_e( 'Share:', 'bespoke-gifting' ); ?></span>
                        <a href="https://www.linkedin.com/sharing/share-offsite/?url=<?php echo $share_url; ?>" target="_blank" rel="noopener noreferrer" class="share-btn" title="<?php esc_attr_e( 'Share on LinkedIn', 'bespoke-gifting' ); ?>" aria-label="<?php esc_attr_e( 'Share on LinkedIn', 'bespoke-gifting' ); ?>">
                            <i class="bi bi-linkedin"></i>
                        </a>
                        <a href="https://api.whatsapp.com/send?text=<?php echo $share_title . '%20' . $share_url; ?>" target="_blank" rel="noopener noreferrer" class="share-btn" title="<?php esc_attr_e( 'Share on WhatsApp', 'bespoke-gifting' ); ?>" aria-label="<?php esc_attr_e( 'Share on WhatsApp', 'bespoke-gifting' ); ?>">
                            <i class="bi bi-whatsapp"></i>
                        </a>
                        <a href="https://twitter.com/intent/tweet?url=<?php echo $share_url; ?>&text=<?php echo $share_title; ?>" target="_blank" rel="noopener noreferrer" class="share-btn" title="<?php esc_attr_e( 'Share on Twitter / X', 'bespoke-gifting' ); ?>" aria-label="<?php esc_attr_e( 'Share on Twitter / X', 'bespoke-gifting' ); ?>">
                            <i class="bi bi-twitter-x"></i>
                        </a>
                        <button type="button" class="share-btn" title="<?php esc_attr_e( 'Copy Link', 'bespoke-gifting' ); ?>" aria-label="<?php esc_attr_e( 'Copy Link', 'bespoke-gifting' ); ?>" onclick="navigator.clipboard.writeText(window.location.href); alert('<?php echo esc_js( __( 'Article link copied to clipboard!', 'bespoke-gifting' ) ); ?>');">
                            <i class="bi bi-link-45deg"></i>
                        </button>
                    </div>
                </div>

                <div class="row">
                    <!-- Main Content Column -->
                    <div class="col-lg-8">
                        
                        <!-- Author Meta Info -->
                        <div class="article-author-info mb-4">
                            <img src="<?php echo esc_url( $author_avatar ?: get_template_directory_uri() . '/assets/images/about-showcase.png' ); ?>" alt="<?php echo esc_attr( $author_name ); ?>" class="article-author-img">
                            <div>
                                <div class="article-author-name"><?php echo esc_html( $author_name ); ?></div>
                                <div class="article-author-meta">
                                    <?php esc_html_e( 'Senior Curation Specialist', 'bespoke-gifting' ); ?> &bull; <?php printf( esc_html__( 'Published %s', 'bespoke-gifting' ), esc_html( $post_date ) ); ?> &bull; <?php printf( esc_html__( '%d Min Read', 'bespoke-gifting' ), $reading_time ); ?>
                                </div>
                            </div>
                        </div>

                        <!-- Featured Editorial Visual -->
                        <?php if ( has_post_thumbnail() ) : 
                            $thumb_id = get_post_thumbnail_id();
                            $caption  = wp_get_attachment_caption( $thumb_id );
                        ?>
                            <div class="article-hero-visual mb-4">
                                <?php the_post_thumbnail( 'full', array( 'alt' => esc_attr( $post_title ), 'class' => 'img-fluid w-100' ) ); ?>
                                <?php if ( ! empty( $caption ) ) : ?>
                                    <p><?php echo esc_html( $caption ); ?></p>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <!-- Article Body -->
                        <article class="article-body">
                            <?php echo $processed_content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

                            <!-- Article Tags & Social Share Footer -->
                            <div class="article-tags-share-footer">
                                <div class="article-tag-list">
                                    <span class="fw-bold me-2 small text-uppercase"><?php esc_html_e( 'Tags:', 'bespoke-gifting' ); ?></span>
                                    <?php
                                    $tags = get_the_tags();
                                    if ( ! empty( $tags ) ) {
                                        foreach ( $tags as $tag_item ) {
                                            echo '<a href="' . esc_url( get_tag_link( $tag_item->term_id ) ) . '" class="article-tag-item">#' . esc_html( $tag_item->name ) . '</a> ';
                                        }
                                    } elseif ( ! empty( $categories ) ) {
                                        foreach ( $categories as $cat_item ) {
                                            echo '<a href="' . esc_url( get_category_link( $cat_item->term_id ) ) . '" class="article-tag-item">#' . esc_html( $cat_item->name ) . '</a> ';
                                        }
                                    }
                                    ?>
                                </div>

                                <div class="article-share-links">
                                    <span class="article-share-label"><?php esc_html_e( 'Share:', 'bespoke-gifting' ); ?></span>
                                    <a href="https://www.linkedin.com/sharing/share-offsite/?url=<?php echo $share_url; ?>" target="_blank" rel="noopener noreferrer" class="share-btn" title="<?php esc_attr_e( 'Share on LinkedIn', 'bespoke-gifting' ); ?>" aria-label="<?php esc_attr_e( 'Share on LinkedIn', 'bespoke-gifting' ); ?>">
                                        <i class="bi bi-linkedin"></i>
                                    </a>
                                    <a href="https://api.whatsapp.com/send?text=<?php echo $share_title . '%20' . $share_url; ?>" target="_blank" rel="noopener noreferrer" class="share-btn" title="<?php esc_attr_e( 'Share on WhatsApp', 'bespoke-gifting' ); ?>" aria-label="<?php esc_attr_e( 'Share on WhatsApp', 'bespoke-gifting' ); ?>">
                                        <i class="bi bi-whatsapp"></i>
                                    </a>
                                    <a href="https://twitter.com/intent/tweet?url=<?php echo $share_url; ?>&text=<?php echo $share_title; ?>" target="_blank" rel="noopener noreferrer" class="share-btn" title="<?php esc_attr_e( 'Share on Twitter / X', 'bespoke-gifting' ); ?>" aria-label="<?php esc_attr_e( 'Share on Twitter / X', 'bespoke-gifting' ); ?>">
                                        <i class="bi bi-twitter-x"></i>
                                    </a>
                                </div>
                            </div>

                            <!-- Author Bio Card -->
                            <div class="article-author-card">
                                <img src="<?php echo esc_url( $author_avatar ?: get_template_directory_uri() . '/assets/images/about-showcase.png' ); ?>" alt="<?php echo esc_attr( $author_name ); ?>" class="author-card-avatar">
                                <div>
                                    <h4 class="author-card-title"><?php echo esc_html( $author_name ); ?></h4>
                                    <div class="author-card-role"><?php esc_html_e( 'Head of Bespoke Curation • Mridalia', 'bespoke-gifting' ); ?></div>
                                    <p class="author-card-bio">
                                        <?php echo esc_html( $author_bio ); ?>
                                    </p>
                                </div>
                            </div>

                            <!-- Article Pagination / Prev Next Row -->
                            <?php
                            $prev_post = get_previous_post();
                            $next_post = get_next_post();
                            ?>
                            <?php if ( ! empty( $prev_post ) || ! empty( $next_post ) ) : ?>
                                <div class="article-nav-row">
                                    <?php if ( ! empty( $prev_post ) ) : ?>
                                        <a href="<?php echo esc_url( get_permalink( $prev_post->ID ) ); ?>" class="article-nav-card">
                                            <span class="nav-direction-label"><i class="bi bi-arrow-left me-1"></i> <?php esc_html_e( 'Previous Article', 'bespoke-gifting' ); ?></span>
                                            <h5 class="nav-article-heading"><?php echo esc_html( get_the_title( $prev_post->ID ) ); ?></h5>
                                        </a>
                                    <?php else : ?>
                                        <div class="article-nav-card opacity-0 pointer-events-none d-none d-md-block"></div>
                                    <?php endif; ?>

                                    <?php if ( ! empty( $next_post ) ) : ?>
                                        <a href="<?php echo esc_url( get_permalink( $next_post->ID ) ); ?>" class="article-nav-card text-end">
                                            <span class="nav-direction-label"><?php esc_html_e( 'Next Article', 'bespoke-gifting' ); ?> <i class="bi bi-arrow-right ms-1"></i></span>
                                            <h5 class="nav-article-heading"><?php echo esc_html( get_the_title( $next_post->ID ) ); ?></h5>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>

                        </article>
                    </div>

                    <!-- Right Sidebar Column (Sticky on scroll) -->
                    <div class="col-lg-4">
                        <aside class="blog-sidebar blog-sidebar-sticky">

                            <!-- Table of Contents Widget -->
                            <?php if ( ! empty( $headings ) ) : ?>
                                <div class="blog-sidebar-widget toc-widget">
                                    <div class="toc-header-wrap">
                                        <div>
                                            <span class="toc-pretitle"><?php esc_html_e( 'ARTICLE GUIDE', 'bespoke-gifting' ); ?></span>
                                            <h4 class="toc-title"><?php esc_html_e( 'Table of Contents', 'bespoke-gifting' ); ?></h4>
                                        </div>
                                        <div class="toc-icon-badge">
                                            <i class="bi bi-list-nested"></i>
                                        </div>
                                    </div>
                                    <ul class="toc-list">
                                        <?php foreach ( $headings as $idx => $heading_item ) : ?>
                                            <li>
                                                <a href="#<?php echo esc_attr( $heading_item['id'] ); ?>" class="<?php echo $idx === 0 ? 'active' : ''; ?>">
                                                    <span class="toc-number"><?php echo sprintf( '%02d', $idx + 1 ); ?></span>
                                                    <span class="toc-text"><?php echo esc_html( $heading_item['title'] ); ?></span>
                                                    <i class="bi bi-chevron-right toc-arrow"></i>
                                                </a>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            <?php endif; ?>

                            <!-- Category Sidebar Widget -->
                            <?php
                            $all_categories = get_categories( array(
                                'hide_empty' => false,
                                'orderby'    => 'count',
                                'order'      => 'DESC',
                            ) );
                            if ( ! empty( $all_categories ) ) :
                                $total_published = wp_count_posts( 'post' )->publish;
                            ?>
                                <div class="blog-sidebar-widget category-widget">
                                    <div class="toc-header-wrap">
                                        <div>
                                            <span class="toc-pretitle"><?php esc_html_e( 'EXPLORE TOPICS', 'bespoke-gifting' ); ?></span>
                                            <h4 class="toc-title"><?php esc_html_e( 'Blog Categories', 'bespoke-gifting' ); ?></h4>
                                        </div>
                                        <div class="toc-icon-badge">
                                            <i class="bi bi-grid-3x3-gap"></i>
                                        </div>
                                    </div>
                                    <ul class="sidebar-category-list">
                                        <?php foreach ( $all_categories as $cat_obj ) : 
                                            $is_current_cat = has_category( $cat_obj->term_id, $post_id );
                                        ?>
                                            <li>
                                                <a href="<?php echo esc_url( get_category_link( $cat_obj->term_id ) ); ?>" class="sidebar-category-link <?php echo $is_current_cat ? 'active' : ''; ?>">
                                                    <span class="category-name">
                                                        <i class="bi <?php echo $is_current_cat ? 'bi-folder2-open' : 'bi-folder2'; ?> me-2 text-gold"></i>
                                                        <?php echo esc_html( $cat_obj->name ); ?>
                                                    </span>
                                                    <span class="category-count"><?php echo sprintf( '%02d', $cat_obj->count ); ?></span>
                                                </a>
                                            </li>
                                        <?php endforeach; ?>
                                        <li>
                                            <a href="<?php echo esc_url( $blog_page_url ); ?>" class="sidebar-category-link">
                                                <span class="category-name">
                                                    <i class="bi bi-collection me-2 text-gold"></i>
                                                    <?php esc_html_e( 'All Articles & Insights', 'bespoke-gifting' ); ?>
                                                </span>
                                                <span class="category-count"><?php echo sprintf( '%02d', $total_published ); ?></span>
                                            </a>
                                        </li>
                                    </ul>
                                </div>
                            <?php endif; ?>

                            <!-- Corporate Hamper Consultation CTA -->
                            <div class="sidebar-cta-box">
                                <i class="bi bi-gem sidebar-cta-icon"></i>
                                <h4 class="sidebar-cta-title"><?php esc_html_e( 'Need Tailored Corporate Hampers?', 'bespoke-gifting' ); ?></h4>
                                <p class="sidebar-cta-desc">
                                    <?php esc_html_e( 'Work directly with our senior curation specialists to design branded bespoke hampers for your executives, clients, and partners.', 'bespoke-gifting' ); ?>
                                </p>
                                <a href="#enquireModal" data-bs-toggle="modal" class="btn-sidebar-cta">
                                    <?php esc_html_e( 'CONSULT OUR CURATOR', 'bespoke-gifting' ); ?> <i class="bi bi-arrow-right ms-1"></i>
                                </a>
                            </div>

                        </aside>
                    </div>

                </div>
            </div>
        </section>

        <!-- ==========================================================================
             RELATED ARTICLES SECTION
             ========================================================================== -->
        <?php
        $related_args = array(
            'post_type'           => 'post',
            'posts_per_page'      => 3,
            'post__not_in'        => array( $post_id ),
            'ignore_sticky_posts' => 1,
        );

        if ( $primary_cat ) {
            $related_args['category__in'] = array( $primary_cat->term_id );
        }

        $related_query = new WP_Query( $related_args );

        // Fallback to recent posts if category has no other posts
        if ( ! $related_query->have_posts() ) {
            unset( $related_args['category__in'] );
            $related_query = new WP_Query( $related_args );
        }

        if ( $related_query->have_posts() ) :
        ?>
            <section class="related-stories-section" data-aos="fade-up">
                <div class="container-fluid px-lg-5 px-3">
                    <div class="text-center mb-5">
                        <span class="section-pretitle"><?php esc_html_e( 'CONTINUE READING', 'bespoke-gifting' ); ?></span>
                        <h2 class="section-title"><?php esc_html_e( 'You May Also Enjoy', 'bespoke-gifting' ); ?></h2>
                    </div>

                    <div class="row g-4">
                        <?php
                        while ( $related_query->have_posts() ) :
                            $related_query->the_post();
                            $rel_id         = get_the_ID();
                            $rel_cats       = get_the_category();
                            $rel_cat_name   = ! empty( $rel_cats ) ? strtoupper( $rel_cats[0]->name ) : __( 'EDITORIAL', 'bespoke-gifting' );
                            $rel_date       = get_the_date( 'M d, Y' );
                            $rel_word_count = str_word_count( wp_strip_all_tags( get_the_content() ) );
                            $rel_read_time  = max( 1, (int) ceil( $rel_word_count / 200 ) );
                            $rel_img_url    = has_post_thumbnail() ? get_the_post_thumbnail_url( $rel_id, 'large' ) : get_template_directory_uri() . '/assets/images/blog-featured.jpg';
                        ?>
                            <div class="col-lg-4 col-md-6">
                                <div class="blog-grid-card">
                                    <div class="blog-grid-img-wrap">
                                        <span class="blog-badge blog-grid-badge"><?php echo esc_html( $rel_cat_name ); ?></span>
                                        <a href="<?php the_permalink(); ?>">
                                            <img src="<?php echo esc_url( $rel_img_url ); ?>" alt="<?php echo esc_attr( get_the_title() ); ?>" loading="lazy">
                                        </a>
                                    </div>
                                    <div class="blog-grid-body">
                                        <div class="blog-grid-meta">
                                            <span><i class="bi bi-calendar3"></i> <?php echo esc_html( $rel_date ); ?></span>
                                            <span>•</span>
                                            <span><?php printf( esc_html__( '%d Min Read', 'bespoke-gifting' ), $rel_read_time ); ?></span>
                                        </div>
                                        <h3 class="blog-grid-title">
                                            <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                                        </h3>
                                        <p>
                                            <?php echo esc_html( wp_trim_words( get_the_excerpt(), 18 ) ); ?>
                                        </p>
                                        <div class="blog-grid-footer">
                                            <a href="<?php the_permalink(); ?>" class="blog-read-more-btn">
                                                <?php esc_html_e( 'READ ARTICLE', 'bespoke-gifting' ); ?> <i class="bi bi-arrow-right"></i>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; wp_reset_postdata(); ?>
                    </div>
                </div>
            </section>
        <?php endif; ?>

        <!-- ==========================================================================
             INSTAGRAM GALLERY (Follow Us @Mridalia)
             ========================================================================== -->
        <section class="instagram-section" data-aos="fade-up">
            <div class="container-fluid px-lg-5 px-3">
                <div class="text-center mb-4">
                    <h2 class="section-title mb-1"><?php esc_html_e( 'Follow Us @Mridalia', 'bespoke-gifting' ); ?></h2>
                    <p><?php esc_html_e( 'GETTING INSPIRATION | BEHIND THE SCENES | HAPPY MOMENT', 'bespoke-gifting' ); ?></p>
                </div>

                <div class="row g-3">
                    <?php
                    $insta_images = array(
                        'insta-1.png',
                        'insta-2.png',
                        'insta-3.png',
                        'insta-4.png',
                    );
                    foreach ( $insta_images as $idx => $img_name ) :
                    ?>
                        <div class="col-6 col-md-3">
                            <a href="https://instagram.com" target="_blank" rel="noopener noreferrer" class="insta-card">
                                <img src="<?php echo esc_url( get_template_directory_uri() . '/assets/images/' . $img_name ); ?>" alt="<?php printf( esc_attr__( 'Mridalia Instagram Post %d', 'bespoke-gifting' ), $idx + 1 ); ?>" loading="lazy">
                                <div class="insta-overlay">
                                    <i class="bi bi-instagram"></i>
                                </div>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <!-- ==========================================================================
             NEWSLETTER BAR (Stay Updated - Exact Figma Match)
             ========================================================================== -->
        <section class="newsletter-section" data-aos="fade-up">
            <div class="container-fluid px-lg-5 px-3">
                <div class="newsletter-row">
                    <!-- Left Gift Line Art -->
                    <div class="newsletter-col-gift-left d-none d-lg-block">
                        <img src="<?php echo esc_url( get_template_directory_uri() . '/assets/images/news-gift-1.png' ); ?>" alt="" class="newsletter-gift-left" aria-hidden="true" loading="lazy">
                    </div>

                    <!-- Center Text -->
                    <div class="newsletter-col-text">
                        <span class="newsletter-tag"><?php esc_html_e( 'STAY UPDATED', 'bespoke-gifting' ); ?></span>
                        <h3 class="newsletter-heading"><?php esc_html_e( 'Get Gifting Ideas & Special Offers', 'bespoke-gifting' ); ?></h3>
                    </div>

                    <!-- Subscribe Form -->
                    <div class="newsletter-col-form">
                        <form id="newsletterForm" class="newsletter-form-wrapper" action="#" method="POST" onsubmit="event.preventDefault(); alert('<?php echo esc_js( __( 'Thank you for subscribing to Mridalia Journal!', 'bespoke-gifting' ) ); ?>'); this.reset();">
                            <input type="email" class="newsletter-input" placeholder="<?php esc_attr_e( 'Enter Your Email Address', 'bespoke-gifting' ); ?>" required>
                            <button type="submit" class="newsletter-btn">
                                <?php esc_html_e( 'SUBSCRIBE', 'bespoke-gifting' ); ?> <i class="bi bi-arrow-right"></i>
                            </button>
                        </form>
                    </div>

                    <!-- Right Gift Line Art -->
                    <div class="newsletter-col-gift-right d-none d-xl-flex">
                        <div class="newsletter-gift-right">
                            <img src="<?php echo esc_url( get_template_directory_uri() . '/assets/images/news-gift-2.png' ); ?>" alt="" class="news-gift-2" aria-hidden="true" loading="lazy">
                            <img src="<?php echo esc_url( get_template_directory_uri() . '/assets/images/news-gift-3.png' ); ?>" alt="" class="news-gift-3" aria-hidden="true" loading="lazy">
                        </div>
                    </div>
                </div>
            </div>
        </section>

    </main>

<?php
endwhile;

get_footer();
