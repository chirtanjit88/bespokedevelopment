<?php
/**
 * Block: Testimonials Carousel Template.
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

$unique_id   = ! empty( $block['id'] ) ? $block['id'] : uniqid();
$wrapper_id  = ! empty( $block['anchor'] ) ? $block['anchor'] : 'testimonialsSection-' . $unique_id;
$carousel_id = 'testimonialsCarousel-' . $unique_id;
$dots_id     = 'testimonialDots-' . $unique_id;

$class_name = 'testimonials-section bespoke-testimonials-block';
if ( ! empty( $block['className'] ) ) {
    $class_name .= ' ' . $block['className'];
}

// 1. Retrieve ACF Fields
$section_pretitle = function_exists( 'get_field' ) ? get_field( 'section_pretitle' ) : '';
$section_title    = function_exists( 'get_field' ) ? get_field( 'section_title' ) : '';
$left_leaf_field  = function_exists( 'get_field' ) ? get_field( 'left_leaf_image' ) : null;
$right_leaf_field = function_exists( 'get_field' ) ? get_field( 'right_leaf_image' ) : null;
$testimonials     = function_exists( 'get_field' ) ? get_field( 'testimonials' ) : null;

// Gutenberg Backend Editor Preview Placeholder
if ( empty( $section_title ) && empty( $testimonials ) && $is_preview ) {
    ?>
    <div class="testimonials-section py-5 text-center bg-light border p-4">
        <h3 class="mb-2"><?php esc_html_e( 'Testimonials Carousel Block', 'bespoke-blocks' ); ?></h3>
        <p class="text-muted mb-0"><?php esc_html_e( 'Configure section title and add testimonials in the block settings panel.', 'bespoke-blocks' ); ?></p>
    </div>
    <?php
    return;
}

if ( empty( $section_title ) && empty( $testimonials ) ) {
    return;
}

// Resolve Left Leaf Image URL
$left_leaf_url = '';
if ( is_array( $left_leaf_field ) && ! empty( $left_leaf_field['url'] ) ) {
    $left_leaf_url = $left_leaf_field['url'];
} elseif ( is_numeric( $left_leaf_field ) ) {
    $left_leaf_url = wp_get_attachment_image_url( $left_leaf_field, 'full' );
} elseif ( is_string( $left_leaf_field ) && ! empty( $left_leaf_field ) ) {
    $left_leaf_url = $left_leaf_field;
}

// Resolve Right Leaf Image URL
$right_leaf_url = '';
if ( is_array( $right_leaf_field ) && ! empty( $right_leaf_field['url'] ) ) {
    $right_leaf_url = $right_leaf_field['url'];
} elseif ( is_numeric( $right_leaf_field ) ) {
    $right_leaf_url = wp_get_attachment_image_url( $right_leaf_field, 'full' );
} elseif ( is_string( $right_leaf_field ) && ! empty( $right_leaf_field ) ) {
    $right_leaf_url = $right_leaf_field;
}

$testimonials_count = ( ! empty( $testimonials ) && is_array( $testimonials ) ) ? count( $testimonials ) : 0;
?>

<section id="<?php echo esc_attr( $wrapper_id ); ?>" class="<?php echo esc_attr( $class_name ); ?>">
    <!-- Decorative Botanical Leaves Framing the Section -->
    <?php if ( $left_leaf_url ) : ?>
        <img src="<?php echo esc_url( $left_leaf_url ); ?>" alt="" class="testimonial-leaves-left" aria-hidden="true">
    <?php endif; ?>

    <?php if ( $right_leaf_url ) : ?>
        <img src="<?php echo esc_url( $right_leaf_url ); ?>" alt="" class="testimonial-leaves-right" aria-hidden="true">
    <?php endif; ?>

    <div class="testimonials-container position-relative" data-aos="fade-up">
        <?php if ( $section_pretitle || $section_title ) : ?>
            <div class="text-center mb-4 mb-md-5">
                <?php if ( $section_pretitle ) : ?>
                    <span class="section-pretitle"><?php echo wp_kses_post( $section_pretitle ); ?></span>
                <?php endif; ?>

                <?php if ( $section_title ) : ?>
                    <h2 class="section-title"><?php echo wp_kses_post( nl2br( $section_title ) ); ?></h2>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <!-- Testimonials Owl Carousel Slider -->
        <?php if ( $testimonials_count > 0 ) : ?>
            <div id="<?php echo esc_attr( $carousel_id ); ?>" class="owl-carousel owl-theme testimonials-carousel">
                <?php foreach ( $testimonials as $index => $item ) : 
                    $author_name = ! empty( $item['author_name'] ) ? $item['author_name'] : '';
                    $author_role = ! empty( $item['author_role'] ) ? $item['author_role'] : '';
                    $review_text = ! empty( $item['review_text'] ) ? $item['review_text'] : '';
                    $rating_val  = isset( $item['star_rating'] ) && $item['star_rating'] !== '' ? intval( $item['star_rating'] ) : 5;
                    $rating_val  = max( 1, min( 5, $rating_val ) );
                    $stars_str   = str_repeat( '★', $rating_val ) . str_repeat( '☆', 5 - $rating_val );
                ?>
                    <div class="item">
                        <div class="testimonial-card">
                            <div class="stars-rating" aria-label="<?php echo esc_attr( sprintf( __( '%d out of 5 stars', 'bespoke-blocks' ), $rating_val ) ); ?>">
                                <?php echo esc_html( $stars_str ); ?>
                            </div>

                            <?php if ( ! empty( $review_text ) ) : ?>
                                <div class="testimonial-quote">
                                    <?php echo wp_kses_post( $review_text ); ?>
                                </div>
                            <?php endif; ?>

                            <?php if ( $author_name ) : ?>
                                <h4 class="testimonial-author">
                                    <?php echo wp_kses_post( $author_name ); ?>
                                    <?php if ( $author_role ) : ?>
                                        <span class="d-block text-muted fs-6 fw-normal mt-1"><?php echo wp_kses_post( $author_role ); ?></span>
                                    <?php endif; ?>
                                </h4>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Custom Navigation Dots (matching Figma design) -->
            <?php if ( $testimonials_count > 1 ) : 
                $dots_count = min( 3, $testimonials_count );
            ?>
                <div id="<?php echo esc_attr( $dots_id ); ?>" class="testimonial-custom-dots">
                    <?php for ( $d = 0; $d < $dots_count; $d++ ) : ?>
                        <button class="test-dot <?php echo $d === 0 ? 'active' : ''; ?>" data-slide="<?php echo esc_attr( $d ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Testimonial Slide %d', 'bespoke-blocks' ), $d + 1 ) ); ?>">
                            <span></span>
                        </button>
                    <?php endfor; ?>
                </div>
            <?php endif; ?>

            <script>
            (function($) {
                $(function() {
                    var $carousel = $('#<?php echo esc_js( $carousel_id ); ?>');
                    var $dotsWrap = $('#<?php echo esc_js( $dots_id ); ?>');

                    if ($carousel.length && typeof $.fn.owlCarousel === 'function') {
                        $carousel.owlCarousel({
                            startPosition: 0,
                            loop: <?php echo $testimonials_count > 3 ? 'true' : 'false'; ?>,
                            margin: 28,
                            nav: false,
                            dots: false,
                            smartSpeed: 600,
                            responsive: {
                                0: { items: 1, margin: 16 },
                                768: { items: 2, margin: 20 },
                                1200: { items: 3, margin: 28 }
                            }
                        });

                        $dotsWrap.find('.test-dot').on('click', function() {
                            var slideIndex = parseInt($(this).data('slide'), 10);
                            $carousel.trigger('to.owl.carousel', [slideIndex, 500]);
                            $dotsWrap.find('.test-dot').removeClass('active');
                            $(this).addClass('active');
                        });

                        $carousel.on('changed.owl.carousel', function(event) {
                            var current = 0;
                            if (event.item && typeof event.item.index !== 'undefined') {
                                current = event.item.index;
                            }
                            var totalDots = $dotsWrap.find('.test-dot').length;
                            var activeDot = current % (totalDots || 1);
                            $dotsWrap.find('.test-dot').removeClass('active');
                            $dotsWrap.find('.test-dot').eq(activeDot).addClass('active');
                        });
                    }
                });
            })(jQuery);
            </script>
        <?php endif; ?>
    </div>
</section>
