<?php
/**
 * Block: Contact Details & Form Section Template.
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

// 1. Retrieve ACF Fields
$details_pretitle    = function_exists( 'get_field' ) ? get_field( 'details_pretitle' ) : '';
$details_title       = function_exists( 'get_field' ) ? get_field( 'details_title' ) : '';
$details_description = function_exists( 'get_field' ) ? get_field( 'details_description' ) : '';

$phone_number        = function_exists( 'get_field' ) ? get_field( 'phone_number' ) : '';
$phone_hours         = function_exists( 'get_field' ) ? get_field( 'phone_hours' ) : '';
$phone_icon          = function_exists( 'get_field' ) ? get_field( 'phone_icon' ) : '';

$email_address       = function_exists( 'get_field' ) ? get_field( 'email_address' ) : '';
$email_note          = function_exists( 'get_field' ) ? get_field( 'email_note' ) : '';
$email_icon          = function_exists( 'get_field' ) ? get_field( 'email_icon' ) : '';

$office_address      = function_exists( 'get_field' ) ? get_field( 'office_address' ) : '';
$address_icon        = function_exists( 'get_field' ) ? get_field( 'address_icon' ) : '';

$social_heading      = function_exists( 'get_field' ) ? get_field( 'social_heading' ) : '';
$social_links        = function_exists( 'get_field' ) ? get_field( 'social_links' ) : null;

$form_pretitle       = function_exists( 'get_field' ) ? get_field( 'form_pretitle' ) : '';
$form_title          = function_exists( 'get_field' ) ? get_field( 'form_title' ) : '';
$form_shortcode      = function_exists( 'get_field' ) ? get_field( 'form_shortcode' ) : '';

// Fallback to Theme Options only if block fields are empty
if ( empty( $phone_number ) && function_exists( 'get_field' ) ) {
    $opt_phone = get_field( 'phone', 'option' );
    if ( is_array( $opt_phone ) && ! empty( $opt_phone['title'] ) ) {
        $phone_number = $opt_phone['title'];
    } elseif ( is_string( $opt_phone ) ) {
        $phone_number = $opt_phone;
    }
}
if ( empty( $email_address ) && function_exists( 'get_field' ) ) {
    $opt_email = get_field( 'email', 'option' );
    if ( is_array( $opt_email ) && ! empty( $opt_email['title'] ) ) {
        $email_address = $opt_email['title'];
    } elseif ( is_string( $opt_email ) ) {
        $email_address = $opt_email;
    }
}
if ( empty( $office_address ) && function_exists( 'get_field' ) ) {
    $opt_addr = get_field( 'address', 'option' );
    if ( ! empty( $opt_addr ) ) {
        $office_address = $opt_addr;
    }
}
if ( empty( $social_links ) && function_exists( 'get_field' ) ) {
    $opt_socials = get_field( 'social_icons', 'option' );
    if ( ! empty( $opt_socials ) && is_array( $opt_socials ) ) {
        $social_links = array();
        foreach ( $opt_socials as $s_item ) {
            $link_data = ! empty( $s_item['social_media_url'] ) ? $s_item['social_media_url'] : null;
            $icon_data = ! empty( $s_item['icon'] ) ? $s_item['icon'] : 'bi-link-45deg';
            $s_url     = is_array( $link_data ) && ! empty( $link_data['url'] ) ? $link_data['url'] : ( is_string( $link_data ) ? $link_data : '#' );
            $s_label   = is_array( $link_data ) && ! empty( $link_data['title'] ) ? $link_data['title'] : 'Social Link';
            $social_links[] = array(
                'url'   => $s_url,
                'icon'  => is_string( $icon_data ) ? $icon_data : 'bi-link-45deg',
                'label' => $s_label,
            );
        }
    }
}

// Gutenberg Backend Editor Preview Placeholder when completely empty
if ( empty( $details_title ) && empty( $details_description ) && empty( $form_title ) && empty( $form_shortcode ) && $is_preview ) {
    ?>
    <div class="contact-content-section py-5 text-center bg-light border p-4">
        <h3 class="mb-2"><?php esc_html_e( 'Contact Details & Form Block', 'bespoke-blocks' ); ?></h3>
        <p class="text-muted mb-0"><?php esc_html_e( 'Configure Contact Details and Form Shortcode in the block settings panel.', 'bespoke-blocks' ); ?></p>
    </div>
    <?php
    return;
}

if ( empty( $details_title ) && empty( $details_description ) && empty( $form_title ) && empty( $form_shortcode ) ) {
    return;
}

// 2. Setup CSS Classes and Unique ID
$unique_id  = ! empty( $block['id'] ) ? $block['id'] : uniqid();
$wrapper_id = ! empty( $block['anchor'] ) ? $block['anchor'] : 'contactContentSection-' . $unique_id;

$class_name = 'contact-content-section bespoke-contact-block';
if ( ! empty( $block['className'] ) ) {
    $class_name .= ' ' . $block['className'];
}

$clean_phone = preg_replace( '/[^\d+]/', '', (string) $phone_number );
?>

<section id="<?php echo esc_attr( $wrapper_id ); ?>" class="<?php echo esc_attr( $class_name ); ?>" data-aos="fade-up">
    <div class="container-fluid px-lg-5 px-3">
        <div class="row g-4 g-lg-5">
            
            <!-- Left Column: Contact Details -->
            <div class="col-lg-5">
                <div class="contact-details-col">
                    <?php if ( $details_pretitle ) : ?>
                        <span class="contact-section-pretitle"><?php echo esc_html( $details_pretitle ); ?></span>
                    <?php endif; ?>

                    <?php if ( $details_title ) : ?>
                        <h2 class="contact-section-title"><?php echo esc_html( $details_title ); ?></h2>
                    <?php endif; ?>

                    <?php if ( $details_description ) : ?>
                        <p class="contact-section-desc">
                            <?php echo wp_kses_post( nl2br( preg_replace( '/<br\s*\/?>/i', "\n", (string) $details_description ) ) ); ?>
                        </p>
                    <?php endif; ?>

                    <!-- Contact Information List with Dividers -->
                    <?php if ( $phone_number || $email_address || $office_address ) : ?>
                        <div class="contact-info-list">
                            
                            <!-- Phone -->
                            <?php if ( $phone_number ) : ?>
                                <div class="contact-info-item">
                                    <div class="contact-info-icon" aria-hidden="true">
                                        <i class="bi <?php echo esc_attr( $phone_icon ?: 'bi-telephone-fill' ); ?>"></i>
                                    </div>
                                    <div class="contact-info-text">
                                        <a href="tel:<?php echo esc_attr( $clean_phone ); ?>" class="contact-info-primary"><?php echo esc_html( $phone_number ); ?></a>
                                        <?php if ( $phone_hours ) : ?>
                                            <span class="contact-info-secondary"><?php echo esc_html( $phone_hours ); ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <!-- Email -->
                            <?php if ( $email_address ) : ?>
                                <div class="contact-info-item">
                                    <div class="contact-info-icon" aria-hidden="true">
                                        <i class="bi <?php echo esc_attr( $email_icon ?: 'bi-envelope-fill' ); ?>"></i>
                                    </div>
                                    <div class="contact-info-text">
                                        <a href="mailto:<?php echo esc_attr( sanitize_email( $email_address ) ); ?>" class="contact-info-primary"><?php echo esc_html( $email_address ); ?></a>
                                        <?php if ( $email_note ) : ?>
                                            <span class="contact-info-secondary"><?php echo esc_html( $email_note ); ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <!-- Office Address -->
                            <?php if ( $office_address ) : ?>
                                <div class="contact-info-item">
                                    <div class="contact-info-icon" aria-hidden="true">
                                        <i class="bi <?php echo esc_attr( $address_icon ?: 'bi-geo-alt-fill' ); ?>"></i>
                                    </div>
                                    <div class="contact-info-text">
                                        <span class="contact-info-primary"><?php echo wp_kses_post( nl2br( preg_replace( '/<br\s*\/?>/i', "\n", (string) $office_address ) ) ); ?></span>
                                    </div>
                                </div>
                            <?php endif; ?>

                        </div>
                    <?php endif; ?>

                    <!-- Social Links -->
                    <?php if ( ! empty( $social_links ) && is_array( $social_links ) ) : ?>
                        <div class="contact-social-wrapper">
                            <?php if ( $social_heading ) : ?>
                                <h3 class="contact-social-title"><?php echo esc_html( $social_heading ); ?></h3>
                            <?php endif; ?>

                            <div class="contact-social-links">
                                <?php foreach ( $social_links as $item ) :
                                    $s_url   = ! empty( $item['url'] ) ? $item['url'] : '#';
                                    $s_icon  = ! empty( $item['icon'] ) ? $item['icon'] : 'bi-link-45deg';
                                    $s_label = ! empty( $item['label'] ) ? $item['label'] : 'Social Link';
                                ?>
                                    <a href="<?php echo esc_url( $s_url ); ?>" class="contact-social-btn" aria-label="<?php echo esc_attr( $s_label ); ?>" title="<?php echo esc_attr( $s_label ); ?>" target="_blank" rel="noopener noreferrer">
                                        <i class="bi <?php echo esc_attr( $s_icon ); ?>"></i>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                </div>
            </div>

            <!-- Right Column: Contact Form Card (Rendered from Shortcode) -->
            <div class="col-lg-7">
                <div class="contact-form-card">
                    <?php if ( $form_pretitle ) : ?>
                        <span class="contact-card-pretitle"><?php echo esc_html( $form_pretitle ); ?></span>
                    <?php endif; ?>

                    <?php if ( $form_title ) : ?>
                        <h2 class="contact-card-title"><?php echo esc_html( $form_title ); ?></h2>
                    <?php endif; ?>

                    <?php if ( ! empty( $form_shortcode ) ) : ?>
                        <div class="contact-shortcode-wrapper">
                            <?php echo do_shortcode( $form_shortcode ); ?>
                        </div>
                    <?php elseif ( $is_preview ) : ?>
                        <div class="contact-shortcode-placeholder p-4 text-center bg-white border border-dashed rounded my-3">
                            <i class="bi bi-code-square fs-2 text-warning d-block mb-2"></i>
                            <h5 class="mb-1"><?php esc_html_e( 'Contact Form Shortcode', 'bespoke-blocks' ); ?></h5>
                            <p class="text-muted small mb-0"><?php esc_html_e( 'Please enter your form shortcode in the block settings panel (e.g. [contact-form-7 id="..."] or [wpforms id="..."]).', 'bespoke-blocks' ); ?></p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </div>
</section>
