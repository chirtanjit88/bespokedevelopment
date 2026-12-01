<?php
/**
 * Bespoke Gifting functions and definitions
 *
 * @package Bespoke_Gifting
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

/**
 * Theme setup
 */
function bespoke_gifting_setup() {
    // Enable WooCommerce theme support.
    add_theme_support( 'woocommerce' );

    // Add default posts and comments RSS feed links to head.
    add_theme_support( 'automatic-feed-links' );

    // Let WordPress manage the document title.
    add_theme_support( 'title-tag' );

    // Enable support for Post Thumbnails on posts and pages.
    add_theme_support( 'post-thumbnails' );

    // Custom Logo support
    add_theme_support(
        'custom-logo',
        array(
            'height'      => 60,
            'width'       => 200,
            'flex-width'  => true,
            'flex-height' => true,
        )
    );

    // Switch default core markup to HTML5.
    add_theme_support(
        'html5',
        array(
            'search-form',
            'comment-form',
            'comment-list',
            'gallery',
            'caption',
            'style',
            'script',
        )
    );

    // Register navigation menus
    register_nav_menus(
        array(
            'primary'      => esc_html__( 'Primary Menu', 'bespoke-gifting' ),
            'footer_quick' => esc_html__( 'Footer Quick Links', 'bespoke-gifting' ),
            'footer_care'  => esc_html__( 'Footer Customer Care', 'bespoke-gifting' ),
        )
    );

    // Disable block template editing in Gutenberg so editor only edits page content
    remove_theme_support( 'block-templates' );
}
add_action( 'after_setup_theme', 'bespoke_gifting_setup' );

/**
 * Register ACF Options Page for Theme Options
 */
if ( function_exists( 'acf_add_options_page' ) ) {
    acf_add_options_page(
        array(
            'page_title' => __( 'Theme Options', 'bespoke-gifting' ),
            'menu_title' => __( 'Theme Options', 'bespoke-gifting' ),
            'menu_slug'  => 'theme-options',
            'capability' => 'edit_posts',
            'redirect'   => false,
            'icon_url'   => 'dashicons-admin-generic',
            'position'   => 20,
        )
    );
}

/**
 * Enqueue scripts and styles.
 */
function bespoke_gifting_scripts() {
    // Theme stylesheet
    wp_enqueue_style( 'bespoke-gifting-style', get_stylesheet_uri(), array(), '1.0.0' );

    // Bootstrap 5 CSS
    wp_enqueue_style( 'bootstrap-css', 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css', array(), '5.3.3' );

    // Bootstrap Icons
    wp_enqueue_style( 'bootstrap-icons', 'https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css', array(), '1.11.3' );

    // Owl Carousel 2 CSS
    wp_enqueue_style( 'owl-carousel-css', 'https://cdnjs.cloudflare.com/ajax/libs/OwlCarousel2/2.3.4/assets/owl.carousel.min.css', array(), '2.3.4' );
    wp_enqueue_style( 'owl-carousel-theme', 'https://cdnjs.cloudflare.com/ajax/libs/OwlCarousel2/2.3.4/assets/owl.theme.default.min.css', array( 'owl-carousel-css' ), '2.3.4' );

    // AOS CSS
    wp_enqueue_style( 'aos-css', 'https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.css', array(), '2.3.4' );

    // Custom Assets CSS
    wp_enqueue_style( 'bespoke-custom-css', get_template_directory_uri() . '/assets/css/style.css', array( 'bootstrap-css' ), filemtime( get_template_directory() . '/assets/css/style.css' ) );

    // jQuery (WordPress core bundled jQuery)
    wp_enqueue_script( 'jquery' );

    // Bootstrap 5 Bundle JS
    wp_enqueue_script( 'bootstrap-js', 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js', array(), '5.3.3', true );

    // Owl Carousel 2 JS
    wp_enqueue_script( 'owl-carousel-js', 'https://cdnjs.cloudflare.com/ajax/libs/OwlCarousel2/2.3.4/owl.carousel.min.js', array( 'jquery' ), '2.3.4', true );

    // AOS JS
    wp_enqueue_script( 'aos-js', 'https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.js', array(), '2.3.4', true );

    // Custom Assets JS
    wp_enqueue_script( 'bespoke-custom-js', get_template_directory_uri() . '/assets/js/main.js', array( 'jquery', 'bootstrap-js' ), filemtime( get_template_directory() . '/assets/js/main.js' ), true );
}
add_action( 'wp_enqueue_scripts', 'bespoke_gifting_scripts' );

/**
 * Add Bootstrap nav classes to wp_nav_menu items
 */
function bespoke_gifting_nav_menu_classes( $classes, $item, $args ) {
    if ( isset( $args->theme_location ) && 'primary' === $args->theme_location ) {
        $classes[] = 'nav-item';
        if ( in_array( 'current-menu-item', $classes, true ) ) {
            $classes[] = 'active';
        }
    }
    return $classes;
}
add_filter( 'nav_menu_css_class', 'bespoke_gifting_nav_menu_classes', 10, 3 );

/**
 * Add Bootstrap nav-link class to menu anchors
 */
function bespoke_gifting_nav_menu_link_attributes( $atts, $item, $args ) {
    if ( isset( $args->theme_location ) && 'primary' === $args->theme_location ) {
        $atts['class'] = ! empty( $atts['class'] ) ? $atts['class'] . ' nav-link' : 'nav-link';
        if ( in_array( 'current-menu-item', $item->classes, true ) ) {
            $atts['class'] .= ' active';
        }
    }
    return $atts;
}
add_filter( 'nav_menu_link_attributes', 'bespoke_gifting_nav_menu_link_attributes', 10, 3 );
/**
 * SVG Upload Support
 */
function allow_svg_img( $svg_mime ) {
	$svg_mime['svg'] = 'image/svg+xml';
	return $svg_mime;
}
add_filter( 'upload_mimes', 'allow_svg_img' );

/**
 * Dynamic Year Shortcode [year]
 */
function year_shortcode() {
	return date_i18n( 'Y' );
}
add_shortcode( 'year', 'year_shortcode' );