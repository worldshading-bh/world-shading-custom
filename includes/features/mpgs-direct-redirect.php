<?php
/** Start Fingent Hosted Checkout from the existing checkout, without its receipt-page hop. */
defined( 'ABSPATH' ) || exit;

function wsc_mpgs_redirect_gateway() {
    if ( ! defined( 'MG_ENTERPRISE_MODULE_VERSION' ) || version_compare( MG_ENTERPRISE_MODULE_VERSION, '1.5.4.1', '<' )
        || version_compare( MG_ENTERPRISE_MODULE_VERSION, '1.6', '>=' ) || ! function_exists( 'WC' )
        || ! class_exists( '\Fingent\Mastercard\Controller\UtilityController' ) ) { return null; }
    $gateways = WC()->payment_gateways()->payment_gateways();
    $gateway = $gateways['mastercard_gateway'] ?? null;
    return $gateway && 'hosted-checkout' === $gateway->method && method_exists( $gateway, 'use_embedded' ) && ! $gateway->use_embedded() ? $gateway : null;
}

function wsc_mpgs_direct_result( $result, $order_id ) {
    // Only the native validated checkout request with our frontend ready may opt in.
    if ( ! wp_doing_ajax() || ! isset( $_POST['wsc_mpgs_direct'] ) || '1' !== $_POST['wsc_mpgs_direct']
        || ! is_array( $result ) || 'success' !== ( $result['result'] ?? '' ) || empty( $result['redirect'] )
        || ! wsc_mpgs_redirect_gateway() ) { return $result; }
    $order = wc_get_order( $order_id );
    if ( ! $order instanceof WC_Order || 'mastercard_gateway' !== $order->get_payment_method() || ! $order->needs_payment() ) { return $result; }
    try {
        $utility = \Fingent\Mastercard\Controller\UtilityController::get_instance();
        $result['wsc_mpgs'] = array(
            'sessionUrl' => $utility->get_create_checkout_session_url( $order->get_id() ),
            'orderToken' => $utility->get_order_rest_token( $order->get_id() ),
            'scriptUrl'  => $utility->get_hosted_checkout_js(),
            'cancelUrl'  => $order->get_cancel_order_url(),
        );
    } catch ( \Throwable $error ) {
        // Keep the vendor's working redirect; never interrupt order processing.
    }
    return $result;
}
add_filter( 'woocommerce_payment_successful_result', 'wsc_mpgs_direct_result', 20, 2 );

add_action( 'wp_enqueue_scripts', static function () {
    if ( ! function_exists( 'wsc_checkout_public_enabled' ) || ! wsc_checkout_public_enabled() || ! wsc_mpgs_redirect_gateway() ) { return; }
    wp_enqueue_script( 'wsc-mpgs-direct', plugins_url( 'assets/js/mpgs-direct-redirect.js', dirname( __DIR__, 2 ) . '/world-shading-custom.php' ), array( 'wc-checkout' ), '1.11.6', true );
}, 30 );
