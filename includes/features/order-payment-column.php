<?php
namespace WorldShading\Custom\OrderPaymentColumn;

defined( 'ABSPATH' ) || exit;

function columns( $columns ) {
    $result = array();
    foreach ( $columns as $key => $label ) {
        $result[ $key ] = $label;
        if ( 'order_status' === $key ) {
            $result['wsc_payment'] = __( 'Payment', 'woocommerce' );
        }
    }
    return $result;
}

function render( $column, $order ) {
    if ( 'wsc_payment' !== $column ) {
        return;
    }
    $order = wc_get_order( $order );
    if ( ! $order instanceof \WC_Order ) {
        return;
    }
    $refunded = (float) $order->get_total_refunded();
    $method = $order->get_payment_method_title();
    if ( $order->has_status( 'refunded' ) || ( $refunded > 0 && $refunded >= (float) $order->get_total() ) ) {
        $label = __( 'Refunded', 'woocommerce' );
    } elseif ( $refunded > 0 ) {
        $label = __( 'Partially refunded', 'woocommerce' );
    } elseif ( 'cod' === $order->get_payment_method() ) {
        // WooCommerce can populate the paid date before cash is collected.
        $label = __( 'Cash on delivery', 'woocommerce' );
        $method = '';
    } elseif ( 0.0 === (float) $order->get_total() ) {
        $label = __( 'No payment required', 'world-shading-custom' );
    } elseif ( $order->get_date_paid( 'edit' ) ) {
        $label = __( 'Paid', 'woocommerce' );
    } else {
        $label = __( 'No payment recorded', 'world-shading-custom' );
    }
    echo esc_html( $label );
    if ( $method ) {
        echo '<br><small>' . esc_html( sprintf( __( 'via %s', 'woocommerce' ), $method ) ) . '</small>';
    }
}
add_filter( 'manage_woocommerce_page_wc-orders_columns', __NAMESPACE__ . '\columns', 20 );
add_action( 'manage_woocommerce_page_wc-orders_custom_column', __NAMESPACE__ . '\render', 20, 2 );
add_filter( 'manage_edit-shop_order_columns', __NAMESPACE__ . '\columns', 20 );
add_action( 'manage_shop_order_posts_custom_column', __NAMESPACE__ . '\render', 20, 2 );
