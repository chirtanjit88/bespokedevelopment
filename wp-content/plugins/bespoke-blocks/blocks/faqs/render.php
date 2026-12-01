<?php
/**
 * Block: Visitor FAQs / Accordion Template.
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

$unique_id    = ! empty( $block['id'] ) ? $block['id'] : uniqid();
$wrapper_id   = ! empty( $block['anchor'] ) ? $block['anchor'] : 'faqsSection-' . $unique_id;
$accordion_id = 'faqAccordion-' . $unique_id;

$class_name = 'faqs-section bespoke-faqs-block';
if ( ! empty( $block['className'] ) ) {
    $class_name .= ' ' . $block['className'];
}

// 1. Retrieve ACF Fields
$section_pretitle = function_exists( 'get_field' ) ? get_field( 'section_pretitle' ) : '';
$section_title    = function_exists( 'get_field' ) ? get_field( 'section_title' ) : '';
$faq_items        = function_exists( 'get_field' ) ? get_field( 'faq_items' ) : null;
$side_image_field = function_exists( 'get_field' ) ? get_field( 'side_image' ) : null;

// Gutenberg Backend Editor Preview Placeholder
if ( empty( $section_title ) && empty( $faq_items ) && $is_preview ) {
    ?>
    <div class="faqs-section py-5 text-center bg-light border p-4">
        <h3 class="mb-2"><?php esc_html_e( 'Visitor FAQs / Accordion Block', 'bespoke-blocks' ); ?></h3>
        <p class="text-muted mb-0"><?php esc_html_e( 'Add FAQ items and configure section headings in the block settings panel.', 'bespoke-blocks' ); ?></p>
    </div>
    <?php
    return;
}

if ( empty( $section_title ) && empty( $faq_items ) ) {
    return;
}

// Resolve Side Image URL & Alt
$side_img_url = '';
$side_img_alt = '';

if ( is_array( $side_image_field ) && ! empty( $side_image_field['url'] ) ) {
    $side_img_url = $side_image_field['url'];
    $side_img_alt = ! empty( $side_image_field['alt'] ) ? $side_image_field['alt'] : '';
} elseif ( is_numeric( $side_image_field ) ) {
    $side_img_url = wp_get_attachment_image_url( $side_image_field, 'large' );
    $side_img_alt = get_post_meta( $side_image_field, '_wp_attachment_image_alt', true );
} elseif ( is_string( $side_image_field ) && ! empty( $side_image_field ) ) {
    $side_img_url = $side_image_field;
}

$faq_count = ( ! empty( $faq_items ) && is_array( $faq_items ) ) ? count( $faq_items ) : 0;
?>

<section id="<?php echo esc_attr( $wrapper_id ); ?>" class="<?php echo esc_attr( $class_name ); ?>">
    <div class="container-fluid px-lg-5 px-3">
        <div class="row align-items-center g-5">
            
            <!-- Left Accordion FAQs Column -->
            <div class="<?php echo $side_img_url ? 'col-lg-7' : 'col-lg-10 mx-auto'; ?>">
                <?php if ( $section_pretitle || $section_title ) : ?>
                    <div class="mb-4">
                        <?php if ( $section_pretitle ) : ?>
                            <span class="section-pretitle"><?php echo wp_kses_post( $section_pretitle ); ?></span>
                        <?php endif; ?>
                        <?php if ( $section_title ) : ?>
                            <h2 class="section-title"><?php echo wp_kses_post( nl2br( $section_title ) ); ?></h2>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <?php if ( $faq_count > 0 ) : ?>
                    <div class="accordion faq-accordion" id="<?php echo esc_attr( $accordion_id ); ?>">
                        <?php foreach ( $faq_items as $index => $item ) : 
                            $question    = ! empty( $item['question'] ) ? $item['question'] : '';
                            $answer      = ! empty( $item['answer'] ) ? $item['answer'] : '';
                            $heading_id  = 'heading-' . $unique_id . '-' . $index;
                            $collapse_id = 'collapse-' . $unique_id . '-' . $index;
                            $is_first    = ( 0 === $index );
                        ?>
                            <div class="accordion-item">
                                <h2 class="accordion-header" id="<?php echo esc_attr( $heading_id ); ?>">
                                    <button class="accordion-button <?php echo $is_first ? '' : 'collapsed'; ?>" 
                                            type="button" 
                                            data-bs-toggle="collapse" 
                                            data-bs-target="#<?php echo esc_attr( $collapse_id ); ?>" 
                                            aria-expanded="<?php echo $is_first ? 'true' : 'false'; ?>" 
                                            aria-controls="<?php echo esc_attr( $collapse_id ); ?>">
                                        <?php echo wp_kses_post( $question ); ?>
                                    </button>
                                </h2>
                                <div id="<?php echo esc_attr( $collapse_id ); ?>" 
                                     class="accordion-collapse collapse <?php echo $is_first ? 'show' : ''; ?>" 
                                     aria-labelledby="<?php echo esc_attr( $heading_id ); ?>" 
                                     data-bs-parent="#<?php echo esc_attr( $accordion_id ); ?>">
                                    <div class="accordion-body">
                                        <?php echo wp_kses_post( $answer ); ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Right Showcase Image -->
            <?php if ( $side_img_url ) : ?>
                <div class="col-lg-5">
                    <div class="faq-image-container">
                        <img src="<?php echo esc_url( $side_img_url ); ?>" alt="<?php echo esc_attr( wp_strip_all_tags( $side_img_alt ?: $section_title ) ); ?>" class="img-fluid" loading="lazy">
                    </div>
                </div>
            <?php endif; ?>

        </div>
    </div>
</section>
