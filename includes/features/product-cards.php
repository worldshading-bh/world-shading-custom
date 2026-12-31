<?php
/** WoodMart can render WooCommerce cards on any page, including via AJAX. */
defined( 'ABSPATH' ) || exit;

add_action( 'wp_enqueue_scripts', static function () {
	if ( 'woodmart' !== get_template() || ! class_exists( 'WooCommerce' ) ) {
		return;
	}
	wp_enqueue_style(
		'wsc-product-cards',
		plugins_url( 'assets/css/product-cards.css', dirname( __DIR__, 2 ) . '/world-shading-custom.php' ),
		array(),
		'1.0.0'
	);
}, 30 );
