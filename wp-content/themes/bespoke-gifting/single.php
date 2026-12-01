<?php
/**
 * The single template router
 *
 * Routes single products to woocommerce/single-product.php
 * and standard blog posts to single-post.php.
 *
 * @package Bespoke_Gifting
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

if ( is_singular( 'product' ) ) {
    require __DIR__ . '/woocommerce/single-product.php';
    return;
}

require __DIR__ . '/single-post.php';
