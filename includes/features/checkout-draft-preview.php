<?php
/** Focused checkout: native published layout and guarded administrator preview. */
defined( 'ABSPATH' ) || exit;

function wsc_checkout_preview_authorized() {
    return isset( $_GET['wsc_checkout_preview'] ) && is_string( $_GET['wsc_checkout_preview'] ) && '33098' === $_GET['wsc_checkout_preview']
        && is_user_logged_in() && current_user_can( 'manage_options' ) && current_user_can( 'edit_post', 33098 ) && current_user_can( 'edit_post', 33099 )
        && 'woodmart' === get_template() && 'draft' === get_post_status( 33098 ) && 'draft' === get_post_status( 33099 )
        && 'woodmart_layout' === get_post_type( 33098 ) && 'woodmart_layout' === get_post_type( 33099 )
        && function_exists( 'is_checkout' ) && is_checkout() && ! is_order_received_page() && ! is_wc_endpoint_url( 'order-pay' );
}

/** Follow the native layout selection so restoring the old layout also restores its design. */
function wsc_checkout_public_enabled() {
    if ( 'woodmart' !== get_template() || ! function_exists( 'is_checkout' ) || ! is_checkout()
        || is_order_received_page() || is_wc_endpoint_url( 'order-pay' )
        || 'publish' !== get_post_status( 33098 ) || 'publish' !== get_post_status( 33099 )
        || ! class_exists( '\\XTS\\Modules\\Layouts\\Main' ) ) { return false; }
    $layouts = \XTS\Modules\Layouts\Main::get_instance();
    return 33098 === (int) $layouts->get_layout_id( 'checkout_form' ) && 33099 === (int) $layouts->get_layout_id( 'checkout_content' );
}

/** Always reject a flagged preview submission, including native checkout AJAX. */
function wsc_checkout_preview_block_order( $data, $errors ) {
    if ( ( isset( $_POST['wsc_checkout_preview'] ) && '33098' === $_POST['wsc_checkout_preview'] )
        || ( isset( $_GET['wsc_checkout_preview'] ) && '33098' === $_GET['wsc_checkout_preview'] ) ) {
        $errors->add( 'wsc_checkout_preview', 'This is a design preview. Orders cannot be placed here. Please return to the standard checkout to order.' );
    }
}
add_action( 'woocommerce_after_checkout_validation', 'wsc_checkout_preview_block_order', 10, 2 );

/** Presentation only: preserve all native keys, validation and required flags. */
function wsc_checkout_preview_fields( $fields ) {
    if ( empty( $fields['billing'] ) ) { return $fields; }
    foreach ( $fields['billing'] as $key => &$field ) {
        $type = isset( $field['type'] ) ? $field['type'] : 'text';
        if ( in_array( $type, array( 'text', 'email', 'tel', 'password', 'select', 'country', 'state', 'textarea' ), true ) ) {
            $field['class'] = isset( $field['class'] ) ? $field['class'] : array();
            if ( ! in_array( 'wsc-field', $field['class'], true ) ) { $field['class'][] = 'wsc-field'; }
        }
        if ( 'billing_address_2' === $key ) { $field['label_class'] = array(); }
    }
    unset( $field );
    if ( isset( $fields['billing']['billing_email'] ) ) { $fields['billing']['billing_email']['priority'] = 1; }
    if ( isset( $fields['billing']['billing_country'] ) ) { $fields['billing']['billing_country']['priority'] = 5; }
    return $fields;
}

function wsc_checkout_preview_delivery_heading( $html, $key ) {
    // WooCommerce sorts .form-row nodes again when the country changes.
    return 'billing_email' === $key ? $html . '<h2 class="form-row form-row-wide wsc-delivery-heading" data-priority="2">Delivery</h2>' : $html;
}

add_action( 'wp', static function () {
    $preview = wsc_checkout_preview_authorized();
    if ( ! $preview && ! wsc_checkout_public_enabled() ) { return; }
    if ( ! defined( 'DONOTCACHEPAGE' ) ) { define( 'DONOTCACHEPAGE', true ); }
    nocache_headers();
    header( 'X-Robots-Tag: noindex, nofollow, noarchive', true );
    if ( $preview ) {
        // Preview only: native layout selection correctly rejects unpublished drafts.
        if ( class_exists( '\\XTS\\Modules\\Layouts\\Main' ) ) {
            \XTS\Modules\Layouts\Main::get_instance()->set_is_custom_layout( true );
        }
        if ( class_exists( '\\XTS\\Modules\\Layouts\\Checkout' ) ) {
            remove_filter( 'template_include', array( \XTS\Modules\Layouts\Checkout::get_instance(), 'override_template' ), 20 );
        }
        add_filter( 'template_include', static function () { return __DIR__ . '/checkout-preview-template.php'; }, 99 );
        add_filter( 'woocommerce_get_checkout_url', static function ( $url ) { return add_query_arg( 'wsc_checkout_preview', 33098, $url ); } );
    } elseif ( isset( $_GET['wsc_checkout_preview'] ) && is_string( $_GET['wsc_checkout_preview'] ) && '33098' === $_GET['wsc_checkout_preview'] ) {
        // Old review links become the canonical checkout after publication.
        add_action( 'template_redirect', static function () { wp_safe_redirect( wc_get_checkout_url() ); exit; }, 1 );
    }
    add_filter( 'body_class', static function ( $classes ) use ( $preview ) { $classes[] = 'wsc-checkout-draft'; $classes[] = $preview ? 'wsc-checkout-preview' : 'wsc-checkout-live'; return $classes; } );
    add_filter( 'woocommerce_checkout_fields', 'wsc_checkout_preview_fields', 99 );
    add_filter( 'woocommerce_form_field', 'wsc_checkout_preview_delivery_heading', 99, 2 );
    add_action( 'wp_head', static function () {
        echo '<style id="wsc-checkout-preview">';
        readfile( dirname( __DIR__, 2 ) . '/assets/css/checkout-draft.css' );
        echo '</style>';
    }, 110 );
    add_action( 'wp_body_open', static function () {
        echo '<header class="wsc-checkout-header"><a href="' . esc_url( home_url( '/' ) ) . '" aria-label="World Shading home"><img src="' . esc_url( home_url( '/wp-content/uploads/2025/12/WS_logo_resized.svg' ) ) . '" alt="World Shading" width="168" height="68"></a><a class="wsc-back-cart" href="' . esc_url( wc_get_cart_url() ) . '">← Back to cart</a></header>';
    }, 20 );
    add_action( 'wp_footer', static function () {
        echo '<script id="wsc-checkout-preview-script">';
        readfile( dirname( __DIR__, 2 ) . '/assets/js/checkout-draft.js' );
        readfile( dirname( __DIR__, 2 ) . '/assets/js/checkout-coupon.js' );
        echo '</script>';
    }, 100 );
}, 5 );
