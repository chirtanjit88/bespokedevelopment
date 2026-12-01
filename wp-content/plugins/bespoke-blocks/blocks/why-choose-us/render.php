<?php
/**
 * Block: Why Choose Us / About Showcase Template.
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

$wrapper_id = ! empty( $block['anchor'] ) ? $block['anchor'] : 'whySection-' . ( $block['id'] ?? uniqid() );
$class_name = 'why-section bespoke-why-block';
if ( ! empty( $block['className'] ) ) {
    $class_name .= ' ' . $block['className'];
}

// 1. Retrieve ACF Fields
$showcase_img_field = function_exists( 'get_field' ) ? get_field( 'showcase_image' ) : null;
$leaf_img_field     = function_exists( 'get_field' ) ? get_field( 'decorative_leaf_image' ) : null;
$section_pretitle   = function_exists( 'get_field' ) ? get_field( 'section_pretitle' ) : '';
$section_title      = function_exists( 'get_field' ) ? get_field( 'section_title' ) : '';
$description        = function_exists( 'get_field' ) ? get_field( 'description' ) : '';
$features           = function_exists( 'get_field' ) ? get_field( 'features' ) : null;
$button_field       = function_exists( 'get_field' ) ? get_field( 'button' ) : null;

// Gutenberg Backend Editor Preview Placeholder
if ( empty( $showcase_img_field ) && empty( $section_title ) && empty( $description ) && $is_preview ) {
    ?>
    <div class="why-section py-5 text-center bg-light border p-4">
        <h3 class="mb-2"><?php esc_html_e( 'Why Choose Us / About Showcase', 'bespoke-blocks' ); ?></h3>
        <p class="text-muted mb-0"><?php esc_html_e( 'Configure ACF fields in the block settings to populate this section.', 'bespoke-blocks' ); ?></p>
    </div>
    <?php
    return;
}

if ( empty( $showcase_img_field ) && empty( $section_title ) && empty( $description ) ) {
    return;
}

// Resolve Showcase Image URL & Alt
$showcase_url = '';
$showcase_alt = '';

if ( is_array( $showcase_img_field ) && ! empty( $showcase_img_field['url'] ) ) {
    $showcase_url = $showcase_img_field['url'];
    $showcase_alt = ! empty( $showcase_img_field['alt'] ) ? $showcase_img_field['alt'] : '';
} elseif ( is_numeric( $showcase_img_field ) ) {
    $showcase_url = wp_get_attachment_image_url( $showcase_img_field, 'full' );
    $showcase_alt = get_post_meta( $showcase_img_field, '_wp_attachment_image_alt', true );
} elseif ( is_string( $showcase_img_field ) && ! empty( $showcase_img_field ) ) {
    $showcase_url = $showcase_img_field;
}

// Resolve Decorative Leaf Image URL
$leaf_url = '';
if ( is_array( $leaf_img_field ) && ! empty( $leaf_img_field['url'] ) ) {
    $leaf_url = $leaf_img_field['url'];
} elseif ( is_numeric( $leaf_img_field ) ) {
    $leaf_url = wp_get_attachment_image_url( $leaf_img_field, 'full' );
} elseif ( is_string( $leaf_img_field ) && ! empty( $leaf_img_field ) ) {
    $leaf_url = $leaf_img_field;
}

// Resolve Button (ACF Link field)
$btn_url    = '';
$btn_title  = '';
$btn_target = '_self';

if ( is_array( $button_field ) && ! empty( $button_field['url'] ) ) {
    $btn_url    = $button_field['url'];
    $btn_title  = ! empty( $button_field['title'] ) ? $button_field['title'] : '';
    $btn_target = ! empty( $button_field['target'] ) ? $button_field['target'] : '_self';
} elseif ( is_string( $button_field ) && ! empty( $button_field ) ) {
    $btn_url = $button_field;
}
?>

<section id="<?php echo esc_attr( $wrapper_id ); ?>" class="<?php echo esc_attr( $class_name ); ?>">
    <!-- Decorative Botanical Leaf on Right -->
    <?php if ( $leaf_url ) : ?>
        <img src="<?php echo esc_url( $leaf_url ); ?>" alt="" class="why-leaves-right" aria-hidden="true">
    <?php endif; ?>

    <div class="container-fluid p-0">
        <div class="row g-0 align-items-center">
            
            <!-- Left Hamper Showcase Image: Flush to Left Viewport Edge -->
            <?php if ( $showcase_url ) : ?>
                <div class="col-lg-6 ps-0" data-aos="fade-right">
                    <div class="why-showcase-wrapper">
                        <img src="<?php echo esc_url( $showcase_url ); ?>" alt="<?php echo esc_attr( $showcase_alt ); ?>" class="why-showcase-img" loading="lazy">
                    </div>
                </div>
            <?php endif; ?>

            <!-- Right Content & Feature Badges -->
            <div class="<?php echo $showcase_url ? 'col-lg-6' : 'col-lg-10 mx-auto'; ?>" data-aos="fade-left">
                <div class="why-content-wrapper">
                    <?php if ( $section_pretitle ) : ?>
                        <span class="section-pretitle"><?php echo wp_kses_post( $section_pretitle ); ?></span>
                    <?php endif; ?>

                    <?php if ( $section_title ) : ?>
                        <h2 class="why-heading">
                            <?php echo wp_kses_post( nl2br( $section_title ) ); ?>
                        </h2>
                    <?php endif; ?>

                    <?php if ( $description ) : ?>
                        <div class="why-description">
                            <?php echo wp_kses_post( $description ); ?>
                        </div>
                    <?php endif; ?>

                    <!-- Feature Badges Grid -->
                    <?php if ( ! empty( $features ) && is_array( $features ) ) : ?>
                        <div class="why-features-grid">
                            <?php foreach ( $features as $feat ) : 
                                $feat_title = ! empty( $feat['title'] ) ? $feat['title'] : '';
                                $feat_icon  = ! empty( $feat['icon'] ) ? $feat['icon'] : null;

                                // Resolve Icon Image URL
                                $icon_url = '';
                                if ( is_array( $feat_icon ) && ! empty( $feat_icon['url'] ) ) {
                                    $icon_url = $feat_icon['url'];
                                } elseif ( is_numeric( $feat_icon ) ) {
                                    $icon_url = wp_get_attachment_image_url( $feat_icon, 'thumbnail' );
                                } elseif ( is_string( $feat_icon ) && ( preg_match( '/\.(png|jpg|jpeg|svg|webp)$/i', $feat_icon ) || strpos( $feat_icon, '/' ) !== false ) ) {
                                    $icon_url = $feat_icon;
                                }
                            ?>
                                <div class="feature-badge-item">
                                    <?php if ( $icon_url ) : ?>
                                        <img src="<?php echo esc_url( $icon_url ); ?>" alt="<?php echo esc_attr( wp_strip_all_tags( $feat_title ) ); ?>" class="feature-badge-icon">
                                    <?php elseif ( is_string( $feat_icon ) && ! empty( $feat_icon ) ) : ?>
                                        <i class="<?php echo esc_attr( $feat_icon ); ?> feature-badge-icon fs-2 text-gold"></i>
                                    <?php endif; ?>
                                    
                                    <?php if ( $feat_title ) : ?>
                                        <span class="feature-badge-title"><?php echo wp_kses_post( nl2br( $feat_title ) ); ?></span>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <!-- CTA Button -->
                    <?php if ( $btn_url && $btn_title ) : ?>
                        <div>
                            <a href="<?php echo esc_url( $btn_url ); ?>" target="<?php echo esc_attr( $btn_target ); ?>" class="btn-our-story">
                                <?php echo wp_kses_post( $btn_title ); ?> <span class="arrow">&rarr;</span>
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </div>
</section>
