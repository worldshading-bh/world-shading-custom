<?php
namespace WorldShading\Custom\OrderPrecision;
defined( 'ABSPATH' ) || exit;

// WC_Abstract_Order::set_total() rounds even when hydrating a stored order.
// FOX can still be using its two-decimal USD default during that first load.
// wc_get_price_decimals supplies no order argument, so inspect only the
// immediate setter and never change precision for cart or other currencies.
function decimals( $value ) {
    // The standalone plugin may still be active during an upgrade or rollback.
    if ( (int) $value >= 3 || function_exists( 'WorldShading\\OrderPrecision\\decimals' ) ) {
        return $value;
    }
    $stack = debug_backtrace( DEBUG_BACKTRACE_IGNORE_ARGS | DEBUG_BACKTRACE_PROVIDE_OBJECT, 8 );
    foreach ( $stack as $index => $frame ) {
        if ( 'wc_get_price_decimals' === $frame['function'] ) {
            $caller = $stack[ $index + 1 ] ?? array();
            if ( 'set_total' === ( $caller['function'] ?? '' ) && ( $caller['object'] ?? null ) instanceof \WC_Abstract_Order ) {
                return 'BHD' === $caller['object']->get_currency( 'edit' ) ? 3 : $value;
            }
            break;
        }
    }
    return $value;
}
add_filter( 'wc_get_price_decimals', __NAMESPACE__ . '\decimals', PHP_INT_MAX );
