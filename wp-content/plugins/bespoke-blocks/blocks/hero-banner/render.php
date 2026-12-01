<?php
/**
 * Block: Hero Banner Carousel Template.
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

$wrapper_id = ! empty( $block['anchor'] ) ? $block['anchor'] : 'heroSection-' . ( $block['id'] ?? uniqid() );
$class_name = 'hero-section bespoke-hero-block';
if ( ! empty( $block['className'] ) ) {
    $class_name .= ' ' . $block['className'];
}

// 1. Retrieve hero slides from ACF / SCF repeater
$slides = function_exists( 'get_field' ) ? ( get_field( 'hero_slides' ) ?: get_field( 'slides' ) ) : null;

// Gutenberg Backend Editor Preview Placeholder
if ( empty( $slides ) && $is_preview ) {
    ?>
    <div class="hero-section py-5 text-center bg-light border p-4">
        <h3 class="mb-2"><?php esc_html_e( 'Hero Banner Carousel', 'bespoke-blocks' ); ?></h3>
        <p class="text-muted mb-0"><?php esc_html_e( 'Add slides in the block settings panel.', 'bespoke-blocks' ); ?></p>
    </div>
    <?php
    return;
}

if ( empty( $slides ) ) {
    return;
}
?>

<section id="<?php echo esc_attr( $wrapper_id ); ?>" class="<?php echo esc_attr( $class_name ); ?>">
    <div id="heroCarousel" class="owl-carousel owl-theme hero-carousel">
        <?php foreach ( $slides as $index => $slide ) : 
            $title_prefix    = ! empty( $slide['title_prefix'] ) ? $slide['title_prefix'] : '';
            $title_highlight = ! empty( $slide['title_highlight'] ) ? $slide['title_highlight'] : '';
            $description     = ! empty( $slide['description'] ) ? $slide['description'] : '';
            $buttons         = ! empty( $slide['buttons'] ) && is_array( $slide['buttons'] ) ? $slide['buttons'] : array();
            $bg_image        = ! empty( $slide['background_image'] ) ? $slide['background_image'] : ( ! empty( $slide['image'] ) ? $slide['image'] : null );

            // Background image resolution
            $bg_url = '';
            if ( is_array( $bg_image ) && ! empty( $bg_image['url'] ) ) {
                $bg_url = $bg_image['url'];
            } elseif ( is_numeric( $bg_image ) ) {
                $bg_url = wp_get_attachment_image_url( $bg_image, 'full' );
            } elseif ( is_string( $bg_image ) && ! empty( $bg_image ) ) {
                $bg_url = $bg_image;
            }

            $bg_layer_style = $bg_url ? ' style="background-image: url(' . esc_url( $bg_url ) . ');"' : '';
        ?>
            <div class="hero-slide">
                <div class="hero-bg-layer"<?php echo $bg_layer_style; // phpcs:ignore ?>></div>
                <div class="container-fluid px-lg-5 px-3">
                    <div class="row align-items-center">
                        <div class="col-xl-6 col-lg-7">
                            <div class="hero-content">
                                <?php if ( $title_prefix || $title_highlight ) : ?>
                                    <h1 class="hero-title">
                                        <?php if ( $title_prefix ) : ?>
                                            <?php echo wp_kses_post( nl2br( $title_prefix ) ); ?>
                                        <?php endif; ?>
                                        <?php if ( $title_highlight ) : ?>
                                            <?php if ( $title_prefix ) : ?><br><?php endif; ?>
                                            <span class="highlight"><?php echo wp_kses_post( nl2br( $title_highlight ) ); ?></span>
                                        <?php endif; ?>
                                    </h1>
                                <?php endif; ?>

                                <?php if ( $description ) : ?>
                                    <div class="hero-desc">
                                        <?php echo wp_kses_post( $description ); ?>
                                    </div>
                                <?php endif; ?>

                                <?php if ( ! empty( $buttons ) ) : ?>
                                    <div class="hero-cta-group">
                                        <?php foreach ( $buttons as $btn_index => $btn_item ) : 
                                            $btn = ! empty( $btn_item['button'] ) ? $btn_item['button'] : null;
                                            if ( empty( $btn ) ) {
                                                continue;
                                            }

                                            $btn_url    = is_array( $btn ) && ! empty( $btn['url'] ) ? $btn['url'] : ( is_string( $btn ) ? $btn : '#' );
                                            $btn_title  = is_array( $btn ) && ! empty( $btn['title'] ) ? $btn['title'] : '';
                                            $btn_target = is_array( $btn ) && ! empty( $btn['target'] ) ? $btn['target'] : '_self';
                                            $is_modal   = ( strpos( $btn_url, '#enquire' ) !== false || $btn_url === '#enquireModal' );
                                            $btn_class  = ( $btn_index === 0 ) ? 'btn-gold' : 'btn-wine';
                                        ?>
                                            <a href="<?php echo esc_url( $btn_url ); ?>" 
                                               <?php if ( $is_modal ) : ?>data-bs-toggle="modal"<?php endif; ?> 
                                               target="<?php echo esc_attr( $btn_target ); ?>" 
                                               class="<?php echo esc_attr( $btn_class ); ?>">
                                                <?php echo wp_kses_post( $btn_title ); ?>
                                                <?php if ( $btn_index === 0 ) : ?>
                                                    <i class="bi bi-arrow-right"></i>
                                                <?php endif; ?>
                                            </a>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Hero Slide Pill Indicators -->
    <?php if ( count( $slides ) > 1 ) : ?>
        <div class="hero-dots" role="tablist" aria-label="<?php esc_attr_e( 'Hero carousel pagination', 'bespoke-blocks' ); ?>">
            <?php foreach ( $slides as $dot_index => $slide ) : ?>
                <button class="hero-dot<?php echo 0 === $dot_index ? ' active' : ''; ?>" 
                        data-slide="<?php echo esc_attr( $dot_index ); ?>" 
                        aria-label="<?php echo esc_attr( sprintf( __( 'Slide %d', 'bespoke-blocks' ), $dot_index + 1 ) ); ?>" 
                        role="tab" 
                        <?php if ( 0 === $dot_index ) : ?>aria-selected="true"<?php endif; ?>></button>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
