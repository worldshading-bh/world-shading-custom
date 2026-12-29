<?php
/**
 * WoodMart renders the cart table before the separate shipping calculator widget.
 * Process its signed address submission before either widget reads the cart.
 */
namespace WorldShading\Custom\CartShipping;

defined( 'ABSPATH' ) || exit;

function prepare_destination(): void {
	if ( empty( $_POST['calc_shipping'] ) || ! is_cart() || ! WC()->cart || ! WC()->customer ) {
		return;
	}
	$nonce = $_POST['woocommerce-shipping-calculator-nonce'] ?? '';
	if ( ! is_string( $nonce ) || ! wp_verify_nonce( wp_unslash( $nonce ), 'woocommerce-shipping-calculator' ) ) {
		return;
	}

	wc_maybe_define_constant( 'WOOCOMMERCE_CART', true );
	// Consume the submit flag once so the totals widget cannot save the address twice.
	unset( $_POST['calc_shipping'] );
	\WC_Shortcode_Cart::calculate_shipping();
	WC()->cart->calculate_totals();
}
add_action( 'template_redirect', __NAMESPACE__ . '\prepare_destination', 20 );
