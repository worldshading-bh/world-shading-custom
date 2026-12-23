<?php
/** Native WoodMart/WooCommerce form wrapper for the authorized saved drafts. */
defined( 'ABSPATH' ) || exit;
if ( ! wsc_checkout_preview_authorized() ) { return; }
get_header();
echo '<div class="wd-content-area site-content"><div class="woocommerce entry-content">';
echo '<div class="wsc-checkout-intro"><h1 class="screen-reader-text">Checkout</h1><span class="wsc-preview-note">Design preview · orders are disabled</span></div>';
echo woodmart_get_post_content( 33099 ); // Trusted administrator-authored Elementor content.
if ( ! WC()->checkout()->is_registration_enabled() && WC()->checkout()->is_registration_required() && ! is_user_logged_in() ) {
    echo wp_kses_post( apply_filters( 'woocommerce_checkout_must_be_logged_in_message', __( 'You must be logged in to checkout.', 'woocommerce' ) ) );
} else {
    echo '<form name="checkout" method="post" class="checkout woocommerce-checkout wd-checkout-form" action="' . esc_url( wc_get_checkout_url() ) . '" enctype="multipart/form-data" aria-label="Checkout">';
    echo '<input type="hidden" name="wsc_checkout_preview" value="33098">';
    echo woodmart_get_post_content( 33098 );
    echo '</form>';
}
echo '</div></div>';
get_footer();
