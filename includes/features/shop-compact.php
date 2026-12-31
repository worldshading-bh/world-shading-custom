<?php
/** Compact native WooCommerce shop and category introduction. */
defined( 'ABSPATH' ) || exit;

function wsc_shop_compact_enabled() {
    return ! is_admin() && 'woodmart' === get_template()
        && function_exists( 'is_shop' ) && function_exists( 'is_product_taxonomy' )
        && ( is_shop() || is_product_taxonomy() );
}

add_action( 'wp', static function () {
    if ( ! wsc_shop_compact_enabled() ) { return; }
    add_filter( 'body_class', static function ( $classes ) { $classes[] = 'wsc-shop-compact'; return $classes; } );
    add_action( 'wp_enqueue_scripts', static function () {
        wp_enqueue_style( 'wsc-shop-compact', plugins_url( 'assets/css/shop-compact.css', dirname( __DIR__, 2 ) . '/world-shading-custom.php' ), array(), '1.0.10' );
    }, 30 );
}, 6 );
