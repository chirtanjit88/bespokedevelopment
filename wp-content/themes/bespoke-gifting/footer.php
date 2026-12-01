<?php
/**
 * The template for displaying the footer
 *
 * Contains the closing of the #content div and all content after.
 *
 * @package Bespoke_Gifting
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

// 1. Retrieve ACF Footer Fields from Theme Options
$footer_logo     = function_exists( 'get_field' ) ? get_field( 'footer_logo', 'option' ) : null;
$footer_content  = function_exists( 'get_field' ) ? ( get_field( 'footer_contnet', 'option' ) ?: get_field( 'footer_content', 'option' ) ) : null;
$social_icons    = function_exists( 'get_field' ) ? get_field( 'social_icons', 'option' ) : null;
$phone_field     = function_exists( 'get_field' ) ? get_field( 'phone', 'option' ) : null;
$email_field     = function_exists( 'get_field' ) ? get_field( 'email', 'option' ) : null;
$address_field   = function_exists( 'get_field' ) ? get_field( 'address', 'option' ) : null;
$copyright_text  = function_exists( 'get_field' ) ? get_field( 'copyright_text', 'option' ) : null;
$tagline_field   = function_exists( 'get_field' ) ? get_field( 'tagline', 'option' ) : null;

// Resolve Footer Logo URL & Alt
$footer_logo_url = '';
$footer_logo_alt = get_bloginfo( 'name' );

if ( is_array( $footer_logo ) && ! empty( $footer_logo['url'] ) ) {
    $footer_logo_url = $footer_logo['url'];
    if ( ! empty( $footer_logo['alt'] ) ) {
        $footer_logo_alt = $footer_logo['alt'];
    }
} elseif ( is_numeric( $footer_logo ) ) {
    $footer_logo_url = wp_get_attachment_image_url( $footer_logo, 'full' );
    $alt = get_post_meta( $footer_logo, '_wp_attachment_image_alt', true );
    if ( $alt ) {
        $footer_logo_alt = $alt;
    }
} elseif ( is_string( $footer_logo ) && ! empty( $footer_logo ) ) {
    $footer_logo_url = $footer_logo;
}

// Resolve Phone Link
$phone_url    = '';
$phone_title  = '';
$phone_target = '_self';

if ( is_array( $phone_field ) && ! empty( $phone_field['url'] ) ) {
    $phone_url    = $phone_field['url'];
    $phone_title  = ! empty( $phone_field['title'] ) ? $phone_field['title'] : $phone_url;
    $phone_target = ! empty( $phone_field['target'] ) ? $phone_field['target'] : '_self';
} elseif ( is_string( $phone_field ) && ! empty( $phone_field ) ) {
    $phone_title = $phone_field;
    $phone_url   = 'tel:' . preg_replace( '/[^\d+]/', '', $phone_field );
}

// Resolve Email Link
$email_url    = '';
$email_title  = '';
$email_target = '_self';

if ( is_array( $email_field ) && ! empty( $email_field['url'] ) ) {
    $email_url    = $email_field['url'];
    $email_title  = ! empty( $email_field['title'] ) ? $email_field['title'] : $email_url;
    $email_target = ! empty( $email_field['target'] ) ? $email_field['target'] : '_self';
} elseif ( is_string( $email_field ) && ! empty( $email_field ) ) {
    $email_title = $email_field;
    $email_url   = 'mailto:' . sanitize_email( $email_field );
}
?>

<footer id="contact" class="site-footer">
    <div class="container-fluid px-lg-5 px-3">
        <div class="row g-4 justify-content-between">
            
            <!-- Col 1: About & Social -->
            <div class="col-lg-4 col-md-6 mb-4 mb-lg-0">
                <?php if ( $footer_logo_url ) : ?>
                    <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="d-inline-block mb-3">
                        <img src="<?php echo esc_url( $footer_logo_url ); ?>" alt="<?php echo esc_attr( $footer_logo_alt ); ?>" class="footer-logo">
                    </a>
                <?php endif; ?>
                
                <?php if ( ! empty( $footer_content ) ) : ?>
                    <div class="footer-description">
                        <?php echo wp_kses_post( $footer_content ); ?>
                    </div>
                <?php endif; ?>

                <?php if ( ! empty( $social_icons ) && is_array( $social_icons ) ) : ?>
                    <div class="footer-social-links">
                        <?php foreach ( $social_icons as $item ) : 
                            $icon_data = ! empty( $item['icon'] ) ? $item['icon'] : '';
                            $link_data = ! empty( $item['social_media_url'] ) ? $item['social_media_url'] : '';
                            
                            $soc_url    = '#';
                            $soc_target = '_blank';
                            $soc_title  = '';

                            if ( is_array( $link_data ) ) {
                                $soc_url    = ! empty( $link_data['url'] ) ? $link_data['url'] : '#';
                                $soc_title  = ! empty( $link_data['title'] ) ? $link_data['title'] : '';
                                $soc_target = ! empty( $link_data['target'] ) ? $link_data['target'] : '_blank';
                            } elseif ( is_string( $link_data ) && ! empty( $link_data ) ) {
                                $soc_url = $link_data;
                            }
                        ?>
                            <a href="<?php echo esc_url( $soc_url ); ?>" class="footer-social-icon" target="<?php echo esc_attr( $soc_target ); ?>" rel="noopener noreferrer" <?php if ( $soc_title ) : ?>aria-label="<?php echo esc_attr( $soc_title ); ?>" title="<?php echo esc_attr( $soc_title ); ?>"<?php endif; ?>>
                                <?php
                                if ( is_array( $icon_data ) && ! empty( $icon_data['url'] ) ) {
                                    echo '<img src="' . esc_url( $icon_data['url'] ) . '" alt="' . esc_attr( $soc_title ?: 'Social Icon' ) . '">';
                                } elseif ( is_string( $icon_data ) && ( preg_match( '/\.(png|jpg|jpeg|svg|webp)$/i', $icon_data ) || strpos( $icon_data, '/' ) !== false ) ) {
                                    echo '<img src="' . esc_url( $icon_data ) . '" alt="' . esc_attr( $soc_title ?: 'Social Icon' ) . '">';
                                } elseif ( is_string( $icon_data ) && strpos( $icon_data, '<svg' ) !== false ) {
                                    echo $icon_data; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                                } elseif ( is_string( $icon_data ) && ! empty( $icon_data ) ) {
                                    echo '<i class="' . esc_attr( $icon_data ) . '"></i>';
                                } else {
                                    echo '<i class="bi bi-link-45deg"></i>';
                                }
                                ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Col 2: Quick Links -->
            <div class="col-lg-2 col-md-3 col-6 mb-4 mb-lg-0">
                <h4 class="footer-title"><?php esc_html_e( 'QUICK LINKS', 'bespoke-gifting' ); ?></h4>
                <?php
                if ( has_nav_menu( 'footer_quick' ) ) {
                    wp_nav_menu( array(
                        'theme_location' => 'footer_quick',
                        'container'      => false,
                        'menu_class'     => 'footer-links-list',
                        'fallback_cb'    => '__return_false',
                        'depth'          => 1,
                    ) );
                } else {
                    ?>
                    <ul class="footer-links-list">
                        <li><a href="<?php echo esc_url( home_url( '/' ) ); ?>">HOME</a></li>
                        <li><a href="<?php echo esc_url( home_url( '/products/?category=customized-corporate-gift' ) ); ?>">CORPORATE GIFTS</a></li>
                        <li><a href="<?php echo esc_url( home_url( '/products/?category=corporate-event-gifting' ) ); ?>">EVENT GIFTS</a></li>
                        <li><a href="<?php echo esc_url( home_url( '/blogs/' ) ); ?>">BLOG &amp; JOURNAL</a></li>
                        <li><a href="<?php echo esc_url( home_url( '/about-us/' ) ); ?>">ABOUT US</a></li>
                        <li><a href="<?php echo esc_url( home_url( '/contact-us/' ) ); ?>">CONTACT</a></li>
                    </ul>
                    <?php
                }
                ?>
            </div>

            <!-- Col 3: Customer Care -->
            <div class="col-lg-2 col-md-3 col-6 mb-4 mb-lg-0">
                <h4 class="footer-title"><?php esc_html_e( 'CUSTOMER CARE', 'bespoke-gifting' ); ?></h4>
                <?php
                if ( has_nav_menu( 'footer_care' ) ) {
                    wp_nav_menu( array(
                        'theme_location' => 'footer_care',
                        'container'      => false,
                        'menu_class'     => 'footer-links-list',
                        'fallback_cb'    => '__return_false',
                        'depth'          => 1,
                    ) );
                } else {
                    ?>
                    <ul class="footer-links-list">
                        <li><a href="<?php echo esc_url( home_url( '/#faqAccordion' ) ); ?>">FAQS</a></li>
                        <li><a href="#">SHIPPING POLICY</a></li>
                        <li><a href="#">RETURNS &amp; EXCHANGE</a></li>
                        <li><a href="#">TERMS OF SERVICE</a></li>
                        <li><a href="#">PRIVACY POLICY</a></li>
                    </ul>
                    <?php
                }
                ?>
            </div>

            <!-- Col 4: Contact Info -->
            <?php if ( $phone_title || $email_title || ! empty( $address_field ) ) : ?>
                <div class="col-lg-4 col-md-6 mb-4 mb-lg-0">
                    <?php if ( $phone_title ) : ?>
                        <div class="footer-contact-item">
                            <img src="<?php echo esc_url( get_template_directory_uri() . '/assets/images/icon-phone.png' ); ?>" alt="<?php esc_attr_e( 'Phone', 'bespoke-gifting' ); ?>">
                            <div>
                                <a href="<?php echo esc_url( $phone_url ); ?>" target="<?php echo esc_attr( $phone_target ); ?>" class="footer-contact-link">
                                    <?php echo esc_html( $phone_title ); ?>
                                </a>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if ( $email_title ) : ?>
                        <div class="footer-contact-item">
                            <img src="<?php echo esc_url( get_template_directory_uri() . '/assets/images/icon-mail.png' ); ?>" alt="<?php esc_attr_e( 'Email', 'bespoke-gifting' ); ?>">
                            <div>
                                <a href="<?php echo esc_url( $email_url ); ?>" target="<?php echo esc_attr( $email_target ); ?>" class="footer-contact-link">
                                    <?php echo esc_html( $email_title ); ?>
                                </a>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if ( ! empty( $address_field ) ) : ?>
                        <div class="footer-contact-item align-items-start">
                            <img src="<?php echo esc_url( get_template_directory_uri() . '/assets/images/icon-location.png' ); ?>" alt="<?php esc_attr_e( 'Location', 'bespoke-gifting' ); ?>" class="footer-location-icon">
                            <div class="footer-address-text">
                                <?php echo wp_kses_post( $address_field ); ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

        </div>
    </div>
</footer>

<!-- Copyright Bar -->
<?php if ( ! empty( $copyright_text ) || ! empty( $tagline_field ) ) : ?>
    <div class="copyright-bar">
        <div class="container-fluid px-lg-5 px-3">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-2">
                <?php if ( ! empty( $copyright_text ) ) : ?>
                    <div>
                        <?php echo wp_kses_post( $copyright_text ); ?>
                    </div>
                <?php endif; ?>

                <?php if ( ! empty( $tagline_field ) ) : ?>
                    <div>
                        <?php echo wp_kses_post( $tagline_field ); ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- Back to Top Button -->
<button id="backToTop" class="back-to-top" aria-label="<?php esc_attr_e( 'Back to Top', 'bespoke-gifting' ); ?>">
    <i class="bi bi-chevron-up"></i>
</button>

<!-- Modals -->
<div class="modal fade" id="enquireModal" tabindex="-1" aria-labelledby="enquireModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-0 border-0 shadow-lg">
            <div class="modal-header border-0 pb-0">
                <div>
                    <span class="section-pretitle mb-1"><?php esc_html_e( 'GET IN TOUCH', 'bespoke-gifting' ); ?></span>
                    <h3 class="modal-title font-serif" id="enquireModalLabel"><?php esc_html_e( 'Request A Tailored Quote', 'bespoke-gifting' ); ?></h3>
                </div>
                <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="<?php esc_attr_e( 'Close', 'bespoke-gifting' ); ?>"></button>
            </div>
            <div class="modal-body p-4">
                <form id="enquireForm">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-uppercase"><?php esc_html_e( 'Your Name', 'bespoke-gifting' ); ?></label>
                        <input type="text" class="form-control rounded-0" placeholder="<?php esc_attr_e( 'Your Name', 'bespoke-gifting' ); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-uppercase"><?php esc_html_e( 'Email Address', 'bespoke-gifting' ); ?></label>
                        <input type="email" class="form-control rounded-0" placeholder="<?php esc_attr_e( 'Email Address', 'bespoke-gifting' ); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-uppercase"><?php esc_html_e( 'Phone / WhatsApp', 'bespoke-gifting' ); ?></label>
                        <input type="tel" class="form-control rounded-0" placeholder="<?php esc_attr_e( 'Phone number', 'bespoke-gifting' ); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-uppercase"><?php esc_html_e( 'Occasion / Gifting Category', 'bespoke-gifting' ); ?></label>
                        <input type="text" class="form-control rounded-0" placeholder="<?php esc_attr_e( 'Gifting Category', 'bespoke-gifting' ); ?>">
                    </div>
                    <div class="mb-4">
                        <label class="form-label small fw-semibold text-uppercase"><?php esc_html_e( 'Message / Quantity / Budget', 'bespoke-gifting' ); ?></label>
                        <textarea class="form-control rounded-0" rows="3" placeholder="<?php esc_attr_e( 'Tell us about your requirements...', 'bespoke-gifting' ); ?>"></textarea>
                    </div>
                    <button type="submit" class="btn-gold w-100 justify-content-center">
                        <?php esc_html_e( 'SUBMIT ENQUIRY', 'bespoke-gifting' ); ?> <i class="bi bi-arrow-right"></i>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="searchModal" tabindex="-1" aria-labelledby="searchModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-0 border-0 shadow-lg">
            <div class="modal-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="modal-title font-serif" id="searchModalLabel"><?php esc_html_e( 'Search', 'bespoke-gifting' ); ?></h5>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="<?php esc_attr_e( 'Close', 'bespoke-gifting' ); ?>"></button>
                </div>
                <form role="search" method="get" class="input-group" action="<?php echo esc_url( home_url( '/' ) ); ?>">
                    <input type="search" class="form-control rounded-0 py-2" placeholder="<?php esc_attr_e( 'Search...', 'bespoke-gifting' ); ?>" value="<?php echo get_search_query(); ?>" name="s">
                    <button class="btn-gold px-4" type="submit"><i class="bi bi-search"></i></button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php wp_footer(); ?>
</body>
</html>
