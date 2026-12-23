<?php
namespace WorldShading\Custom\CustomerEmailAccess;

use Automattic\WooCommerce\Internal\CustomerEmailVerification\EmailVerificationService;
use Automattic\WooCommerce\StoreApi\Routes\V1\Checkout;

defined( 'ABSPATH' ) || exit;

const REQUIRED = '_ws_storefront_email_verification_required';

// WooCommerce creates customers from several places, including social providers.
// Enroll only the three storefront forms while creating the user.
function enroll( $data ) {
    $callers = array(
        'WC_Form_Handler' => 'process_registration',
        'WC_Checkout'     => 'process_customer',
        Checkout::class   => 'process_customer',
    );
    foreach ( debug_backtrace( DEBUG_BACKTRACE_IGNORE_ARGS, 18 ) as $frame ) {
        $class = $frame['class'] ?? '';
        if ( isset( $callers[ $class ] ) && $callers[ $class ] === $frame['function'] ) {
            $data['meta_input'][ REQUIRED ] = '1';
            if ( 'process_customer' === $frame['function'] ) {
                // Checkout sets the cookie directly, including in the Store API.
                // Keep its in-request order/customer association for payment processing.
                add_filter( 'send_auth_cookies', __NAMESPACE__ . '\\checkout_cookie', PHP_INT_MAX, 6 );
            }
            break;
        }
    }
    return $data;
}
add_filter( 'woocommerce_new_customer_data', __NAMESPACE__ . '\\enroll' );

function pending( $id ) {
    if ( ! get_user_meta( $id, REQUIRED, true ) ) {
        return false;
    }
    if ( ! class_exists( EmailVerificationService::class ) ) {
        return true;
    }
    return ! wc_get_container()->get( EmailVerificationService::class )->is_verified( (int) $id );
}

function checkout_cookie( $send, $expire, $expiration, $id, $scheme, $token ) {
    if ( ! pending( $id ) ) {
        return $send;
    }
    if ( $token ) {
        \WP_Session_Tokens::get_instance( $id )->destroy( $token );
    }
    return false;
}

function register_session( $allow, $id ) {
    return $allow && ! pending( $id );
}
add_filter( 'woocommerce_registration_auth_new_customer', __NAMESPACE__ . '\\register_session', PHP_INT_MAX, 2 );

function resend_link() {
    return sprintf(
        '<a href="%s">%s</a>',
        esc_url( add_query_arg( 'ws-registration', 'resend', wc_lostpassword_url() ) ),
        esc_html__( 'Resend verification link', 'ws-customer-email-access' )
    );
}

// Credentials must already be valid before revealing that verification is pending.
function check_password_login( $user ) {
    if ( $user instanceof \WP_User && pending( $user->ID ) ) {
        return new \WP_Error(
            'ws_email_pending',
            esc_html__( 'Set your password using the link in your email before signing in.', 'ws-customer-email-access' ) . ' ' . resend_link()
        );
    }
    return $user;
}
add_filter( 'authenticate', __NAMESPACE__ . '\\check_password_login', PHP_INT_MAX );

function show_resend() {
    echo '<p class="ws-verification-resend">' . resend_link() . '</p>'; // Escaped in resend_link().
}
add_action( 'woocommerce_login_form_end', __NAMESPACE__ . '\\show_resend' );
add_action( 'woocommerce_register_form_end', __NAMESPACE__ . '\\show_resend' );

require_once __DIR__ . '/registration-copy.php';
