<?php
/** A separate delivery address only applies to packages being delivered. */
defined( 'ABSPATH' ) || exit;

add_action( 'woocommerce_before_checkout_process', static function () {
    if ( empty( $_POST['ship_to_different_address'] ) || empty( $_POST['shipping_method'] ) || ! is_array( $_POST['shipping_method'] ) ) {
        return;
    }
    $packages = WC()->shipping()->calculate_shipping( WC()->cart->get_shipping_packages() );
    if ( ! $packages ) {
        return;
    }
    foreach ( $packages as $index => $package ) {
        $id = $_POST['shipping_method'][ $index ] ?? '';
        if ( ! is_string( $id ) || ! isset( $package['rates'][ $id ] ) || 'local_pickup' !== $package['rates'][ $id ]->get_method_id() ) {
            return;
        }
    }
    // Let native checkout use its billing-address path, including payment validation.
    unset( $_POST['ship_to_different_address'] );
} );

add_action( 'wp_enqueue_scripts', static function () {
    if ( function_exists( 'is_checkout' ) && is_checkout() && ! is_wc_endpoint_url() ) {
        wp_enqueue_script( 'wsc-pickup-address', plugins_url( '../../assets/js/pickup-address.js', __FILE__ ), array( 'wc-checkout' ), '1.18.12', true );
    }
} );
