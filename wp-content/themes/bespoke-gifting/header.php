<?php
/**
 * The header for our theme
 *
 * Displays all of the <head> section and everything up until <main>
 *
 * @package Bespoke_Gifting
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

// 1. Retrieve ACF Header Fields from Theme Options
$logo_field           = function_exists( 'get_field' ) ? get_field( 'logo', 'option' ) : null;
$enquire_button_field = function_exists( 'get_field' ) ? get_field( 'enquire_button', 'option' ) : null;

// Resolve Logo URL & Alt
$logo_url = '';
$logo_alt = get_bloginfo( 'name' );

if ( is_array( $logo_field ) && ! empty( $logo_field['url'] ) ) {
    $logo_url = $logo_field['url'];
    if ( ! empty( $logo_field['alt'] ) ) {
        $logo_alt = $logo_field['alt'];
    }
} elseif ( is_numeric( $logo_field ) ) {
    $logo_url = wp_get_attachment_image_url( $logo_field, 'full' );
    $alt      = get_post_meta( $logo_field, '_wp_attachment_image_alt', true );
    if ( $alt ) {
        $logo_alt = $alt;
    }
} elseif ( is_string( $logo_field ) && ! empty( $logo_field ) ) {
    $logo_url = $logo_field;
}

// Resolve Enquire Button (ACF Link Field)
$btn_title  = '';
$btn_url    = '';
$btn_target = '_self';
$is_modal   = false;

if ( is_array( $enquire_button_field ) && ! empty( $enquire_button_field['url'] ) ) {
    $btn_url    = $enquire_button_field['url'];
    $btn_title  = ! empty( $enquire_button_field['title'] ) ? $enquire_button_field['title'] : '';
    $btn_target = ! empty( $enquire_button_field['target'] ) ? $enquire_button_field['target'] : '_self';
    $is_modal   = ( strpos( $btn_url, '#enquire' ) !== false );
} elseif ( is_string( $enquire_button_field ) && ! empty( $enquire_button_field ) ) {
    $btn_url   = $enquire_button_field;
    $btn_title = esc_html__( 'Enquire', 'bespoke-gifting' );
    $is_modal  = ( strpos( $btn_url, '#enquire' ) !== false );
}
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<header class="site-header">
    <nav class="navbar navbar-expand-lg py-2">
        <div class="container-fluid px-lg-5 px-3">
            <!-- Brand Logo -->
            <a class="navbar-brand py-0 me-4" href="<?php echo esc_url( home_url( '/' ) ); ?>">
                <img src="<?php echo esc_url( get_template_directory_uri() . '/assets/images/logo.png' ); ?>" alt="<?php echo esc_attr( $logo_alt ); ?>" class="navbar-brand-logo">
            </a>

            <!-- Mobile Toggler -->
            <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#primaryNavbar" aria-controls="primaryNavbar" aria-label="<?php esc_attr_e( 'Toggle navigation', 'bespoke-gifting' ); ?>">
                <i class="bi bi-list fs-2 text-dark"></i>
            </button>

            <!-- Offcanvas Mobile Menu / Desktop Navbar -->
            <div class="offcanvas offcanvas-end offcanvas-lg bespoke-mobile-offcanvas flex-grow-1" tabindex="-1" id="primaryNavbar" aria-labelledby="primaryNavbarLabel">
                <div class="offcanvas-header d-lg-none border-bottom px-4 py-3">
                    <a class="navbar-brand py-0" href="<?php echo esc_url( home_url( '/' ) ); ?>" id="primaryNavbarLabel">
                        <img src="<?php echo esc_url( get_template_directory_uri() . '/assets/images/logo.png' ); ?>" alt="<?php echo esc_attr( $logo_alt ); ?>" class="navbar-brand-logo">
                    </a>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="offcanvas" aria-label="<?php esc_attr_e( 'Close', 'bespoke-gifting' ); ?>"></button>
                </div>
                <div class="offcanvas-body d-lg-flex align-items-lg-center justify-content-lg-between px-4 px-lg-0 py-4 py-lg-0">
                <?php
                $is_home     = is_front_page() || is_home();
                $is_products = is_singular( 'product' ) || is_post_type_archive( 'product' ) || is_page( 'products' ) || is_tax( 'product_cat' );
                $is_about    = is_page( 'about' ) || is_page( 'about-us' );
                $is_blog     = ( is_singular( 'post' ) || is_home() || is_page( 'blog' ) || is_page( 'blogs' ) ) && ! is_front_page();
                $is_contact  = is_page( 'contact' ) || is_page( 'contact-us' );
                ?>
                <ul class="navbar-nav mx-auto mb-2 mb-lg-0">
                    <li class="nav-item">
                        <a class="nav-link <?php echo $is_home ? 'active' : ''; ?>" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'bespoke-gifting' ); ?></a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo esc_url( home_url( '/products/?category=customized-corporate-gift' ) ); ?>"><?php esc_html_e( 'Corporate Gifts', 'bespoke-gifting' ); ?></a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo esc_url( home_url( '/products/?category=corporate-event-gifting' ) ); ?>"><?php esc_html_e( 'Event Gifts', 'bespoke-gifting' ); ?></a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle <?php echo $is_products ? 'active' : ''; ?>" href="<?php echo esc_url( home_url( '/products/' ) ); ?>" id="productsDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <?php esc_html_e( 'Products', 'bespoke-gifting' ); ?> <svg class="nav-chevron-svg" width="10" height="6" viewBox="0 0 10 6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M1 1.5L5 4.5L9 1.5"/></svg>
                        </a>
                        <ul class="dropdown-menu border-0 shadow-sm rounded-0" aria-labelledby="productsDropdown">
                            <li><a class="dropdown-item py-2" href="<?php echo esc_url( home_url( '/products/' ) ); ?>"><?php esc_html_e( 'All Products', 'bespoke-gifting' ); ?></a></li>
                            <li><a class="dropdown-item py-2" href="<?php echo esc_url( home_url( '/products/?category=gift-hamper' ) ); ?>"><?php esc_html_e( 'Gift Hamper', 'bespoke-gifting' ); ?></a></li>
                            <li><a class="dropdown-item py-2" href="<?php echo esc_url( home_url( '/products/?category=customized-corporate-gift' ) ); ?>"><?php esc_html_e( 'Customized Corporate Gift', 'bespoke-gifting' ); ?></a></li>
                            <li><a class="dropdown-item py-2" href="<?php echo esc_url( home_url( '/products/?category=home-decor' ) ); ?>"><?php esc_html_e( 'Home Decor', 'bespoke-gifting' ); ?></a></li>
                            <li><a class="dropdown-item py-2" href="<?php echo esc_url( home_url( '/products/?category=thought-full-gifts' ) ); ?>"><?php esc_html_e( 'Thought Full Gifts', 'bespoke-gifting' ); ?></a></li>
                            <li><a class="dropdown-item py-2" href="<?php echo esc_url( home_url( '/products/?category=invitation-hamper' ) ); ?>"><?php esc_html_e( 'Invitation Hamper', 'bespoke-gifting' ); ?></a></li>
                            <li><a class="dropdown-item py-2" href="<?php echo esc_url( home_url( '/products/?category=corporate-event-gifting' ) ); ?>"><?php esc_html_e( 'Corporate Event Gifting', 'bespoke-gifting' ); ?></a></li>
                        </ul>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $is_about ? 'active' : ''; ?>" href="<?php echo esc_url( home_url( '/about-us/' ) ); ?>"><?php esc_html_e( 'About Us', 'bespoke-gifting' ); ?></a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $is_blog ? 'active' : ''; ?>" href="<?php echo esc_url( home_url( '/blogs/' ) ); ?>"><?php esc_html_e( 'Blog', 'bespoke-gifting' ); ?></a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $is_contact ? 'active' : ''; ?>" href="<?php echo esc_url( home_url( '/contact-us/' ) ); ?>"><?php esc_html_e( 'Contact', 'bespoke-gifting' ); ?></a>
                    </li>
                </ul>

                <!-- Header Right Utilities & CTA (Exact Match html/product-details.html) -->
                <div class="d-flex align-items-center gap-3 mt-3 mt-lg-0">
                    <button class="header-action-btn" aria-label="<?php esc_attr_e( 'Search', 'bespoke-gifting' ); ?>" data-bs-toggle="modal" data-bs-target="#searchModal" title="<?php esc_attr_e( 'Search', 'bespoke-gifting' ); ?>">
                        <svg class="header-icon-svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="10.5" cy="10.5" r="6.5" />
                            <line x1="15.5" y1="15.5" x2="20.5" y2="20.5" />
                        </svg>
                    </button>

                    <a href="#enquireModal" data-bs-toggle="modal" class="btn-header-enquire ms-2">
                        <?php echo ! empty( $btn_title ) ? esc_html( $btn_title ) : esc_html__( 'ENQUIRE NOW', 'bespoke-gifting' ); ?>
                        <svg class="btn-enquire-arrow" width="16" height="12" viewBox="0 0 16 12" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="1" y1="6" x2="14" y2="6"></line>
                            <polyline points="9 1.5 14 6 9 10.5"></polyline>
                        </svg>
                    </a>
                </div>
                </div>
            </div>
        </div>
    </nav>
</header>
