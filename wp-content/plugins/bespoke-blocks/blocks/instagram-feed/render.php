<?php
/**
 * Block: Instagram Feed / Gallery Template.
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

$unique_id  = ! empty( $block['id'] ) ? $block['id'] : uniqid();
$wrapper_id = ! empty( $block['anchor'] ) ? $block['anchor'] : 'instaSection-' . $unique_id;

$class_name = 'instagram-section bespoke-instagram-block';
if ( ! empty( $block['className'] ) ) {
    $class_name .= ' ' . $block['className'];
}

// 1. Retrieve ACF Fields
$feed_source      = function_exists( 'get_field' ) ? ( get_field( 'feed_source' ) ?: 'manual' ) : 'manual';
$access_token     = function_exists( 'get_field' ) ? trim( (string) ( get_field( 'instagram_access_token' ) ?: get_field( 'access_token' ) ) ) : '';
$posts_limit      = function_exists( 'get_field' ) ? ( (int) ( get_field( 'number_of_posts' ) ?: get_field( 'posts_limit' ) ) ?: 4 ) : 4;
$section_title    = function_exists( 'get_field' ) ? get_field( 'section_title' ) : '';
$section_subtitle = function_exists( 'get_field' ) ? get_field( 'section_subtitle' ) : '';
$manual_posts     = function_exists( 'get_field' ) ? ( get_field( 'instagram_posts' ) ?: get_field( 'posts' ) ) : null;

// 2. Fetch Posts (API or Manual)
$feed_posts = array();

if ( 'api' === $feed_source || ( ! empty( $access_token ) && 'manual' !== $feed_source ) ) {
    if ( ! empty( $access_token ) ) {
        $transient_key = 'bespoke_ig_' . substr( md5( $access_token . '_' . $posts_limit ), 0, 20 );
        $cached_posts  = get_transient( $transient_key );

        if ( false !== $cached_posts && is_array( $cached_posts ) ) {
            $feed_posts = $cached_posts;
        } else {
            $api_url  = add_query_arg(
                array(
                    'fields'       => 'id,caption,media_type,media_url,permalink,thumbnail_url',
                    'access_token' => $access_token,
                    'limit'        => $posts_limit,
                ),
                'https://graph.instagram.com/me/media'
            );

            $response = wp_remote_get( $api_url, array( 'timeout' => 15 ) );

            if ( ! is_wp_error( $response ) && 200 === wp_remote_retrieve_response_code( $response ) ) {
                $body = json_decode( wp_remote_retrieve_body( $response ), true );
                if ( ! empty( $body['data'] ) && is_array( $body['data'] ) ) {
                    foreach ( $body['data'] as $item ) {
                        $image_url = '';
                        if ( isset( $item['media_type'] ) && 'VIDEO' === $item['media_type'] && ! empty( $item['thumbnail_url'] ) ) {
                            $image_url = $item['thumbnail_url'];
                        } elseif ( ! empty( $item['media_url'] ) ) {
                            $image_url = $item['media_url'];
                        }

                        if ( $image_url ) {
                            $feed_posts[] = array(
                                'image_url' => $image_url,
                                'post_url'  => ! empty( $item['permalink'] ) ? $item['permalink'] : 'https://instagram.com',
                                'caption'   => ! empty( $item['caption'] ) ? $item['caption'] : '',
                            );
                        }
                    }
                    set_transient( $transient_key, $feed_posts, 4 * HOUR_IN_SECONDS );
                }
            }
        }
    }
}

// Fallback to manual posts if API returned nothing or manual mode is selected
if ( empty( $feed_posts ) && ! empty( $manual_posts ) && is_array( $manual_posts ) ) {
    foreach ( $manual_posts as $post_item ) {
        $img_field = ! empty( $post_item['post_image'] ) ? $post_item['post_image'] : ( ! empty( $post_item['image'] ) ? $post_item['image'] : ( ! empty( $post_item['photo'] ) ? $post_item['photo'] : null ) );
        $img_url   = '';
        $caption   = ! empty( $post_item['caption'] ) ? $post_item['caption'] : '';
        $post_url  = ! empty( $post_item['post_url'] ) ? $post_item['post_url'] : ( ! empty( $post_item['url'] ) ? $post_item['url'] : 'https://instagram.com' );

        if ( is_array( $img_field ) && ! empty( $img_field['url'] ) ) {
            $img_url = $img_field['url'];
            if ( empty( $caption ) && ! empty( $img_field['alt'] ) ) {
                $caption = $img_field['alt'];
            }
        } elseif ( is_numeric( $img_field ) ) {
            $img_url = wp_get_attachment_image_url( $img_field, 'large' );
            if ( empty( $caption ) ) {
                $caption = get_post_meta( $img_field, '_wp_attachment_image_alt', true );
            }
        } elseif ( is_string( $img_field ) && ! empty( $img_field ) ) {
            $img_url = $img_field;
        }

        if ( $img_url ) {
            $feed_posts[] = array(
                'image_url' => $img_url,
                'post_url'  => $post_url,
                'caption'   => $caption,
            );
        }
    }
}

// Gutenberg Backend Editor Preview Placeholder
if ( empty( $feed_posts ) && empty( $section_title ) && $is_preview ) {
    ?>
    <div class="instagram-section py-5 text-center bg-light border p-4">
        <h3 class="mb-2"><?php esc_html_e( 'Instagram Feed Block', 'bespoke-blocks' ); ?></h3>
        <p class="text-muted mb-0"><?php esc_html_e( 'Provide an Instagram Access Token or add manual posts in the block settings panel.', 'bespoke-blocks' ); ?></p>
    </div>
    <?php
    return;
}

if ( empty( $feed_posts ) && empty( $section_title ) ) {
    return;
}
?>

<section id="<?php echo esc_attr( $wrapper_id ); ?>" class="<?php echo esc_attr( $class_name ); ?>">
    <div class="container-fluid px-lg-5 px-3">
        <?php if ( $section_title || $section_subtitle ) : ?>
            <div class="text-center mb-4" data-aos="fade-up">
                <?php if ( $section_title ) : ?>
                    <h2 class="section-title mb-1"><?php echo wp_kses_post( nl2br( $section_title ) ); ?></h2>
                <?php endif; ?>

                <?php if ( $section_subtitle ) : ?>
                    <p class="instagram-subtitle"><?php echo wp_kses_post( nl2br( $section_subtitle ) ); ?></p>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if ( ! empty( $feed_posts ) ) : ?>
            <div class="row g-3" data-aos="fade-up">
                <?php foreach ( $feed_posts as $post ) : 
                    $post_link = ! empty( $post['post_url'] ) ? $post['post_url'] : 'https://instagram.com';
                    $post_img  = ! empty( $post['image_url'] ) ? $post['image_url'] : '';
                    $caption   = ! empty( $post['caption'] ) ? $post['caption'] : __( 'Instagram Post', 'bespoke-blocks' );
                ?>
                    <div class="col-6 col-md-3">
                        <a href="<?php echo esc_url( $post_link ); ?>" target="_blank" rel="noopener noreferrer" class="insta-card">
                            <img src="<?php echo esc_url( $post_img ); ?>" alt="<?php echo esc_attr( wp_strip_all_tags( $caption ) ); ?>" loading="lazy">
                            <div class="insta-overlay">
                                <i class="bi bi-instagram"></i>
                            </div>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
