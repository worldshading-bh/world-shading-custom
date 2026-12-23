<?php
namespace WorldShading\Custom\GoogleVerification;

use Automattic\WooCommerce\Internal\CustomerEmailVerification\EmailVerificationService;
use WOODMART_CORE\Inc\Auth;

defined( 'ABSPATH' ) || exit;

// WoodMart Core 1.1.11 has no provider-specific success action. Only accept the
// direct, validated process_auth_callback -> register_or_login -> WC path.
// Never read query parameters or persist the callback, cookie or credentials.
function verified_address(): string {
    $stack = debug_backtrace( DEBUG_BACKTRACE_IGNORE_ARGS, 14 );
    foreach ( $stack as $n => $frame ) {
        if ( 'wc_set_customer_auth_cookie' !== $frame['function'] ) {
            continue;
        }
        $login = $stack[ $n + 1 ] ?? array();
        $callback = $stack[ $n + 2 ] ?? array();
        if ( Auth::class !== ( $login['class'] ?? '' ) || 'register_or_login' !== $login['function']
            || Auth::class !== ( $callback['class'] ?? '' ) || 'process_auth_callback' !== $callback['function']
            || 'wp_set_auth_cookie' !== ( $stack[ $n - 1 ]['function'] ?? '' ) ) {
            return '';
        }
        // Only inspect arguments after recognizing the exact callback chain.
        $auth = debug_backtrace( 0, $n + 2 )[ $n + 1 ]['args'][0]['auth'] ?? null;
        // OpauthStrategy::recursiveGetObjectVars converts boolean true to integer 1.
        $raw = $auth['raw'] ?? null;
        if ( ! is_array( $raw ) || 'Google' !== ( $auth['provider'] ?? '' )
            || empty( $raw['id'] ) || $raw['id'] !== ( $auth['uid'] ?? null )
            || ! in_array( $raw['verified_email'] ?? null, array( true, 1 ), true ) ) {
            return '';
        }
        $email = $raw['email'] ?? '';
        if ( ! is_string( $email ) || ! is_email( $email ) || $email !== ( $auth['info']['email'] ?? null ) ) {
            return '';
        }
        // Third-party mailboxes without a Google Workspace domain can change owners.
        $domain = strtolower( substr( strrchr( $email, '@' ), 1 ) );
        $hd = $raw['hd'] ?? '';
        if ( ! in_array( $domain, array( 'gmail.com', 'googlemail.com' ), true )
            && ( ! is_string( $hd ) || '' === trim( $hd ) ) ) {
            return '';
        }
        return $email;
    }
    return '';
}

function confirm_on_login( $cookie, $expire, $expiration, $user_id ): void {
    $id = (int) $user_id;
    if ( $id <= 0 || $id !== get_current_user_id() || ! function_exists( 'wc_get_container' ) ) {
        return;
    }
    try {
        $email = verified_address();
        if ( '' === $email || ! class_exists( EmailVerificationService::class ) ) {
            return;
        }
        $service = wc_get_container()->get( EmailVerificationService::class );
        // WooCommerce compares the proven address with the current user again,
        // invalidates pending links and fires its normal guest-order linking event.
        $service->mark_verified( $id, $email );
    } catch ( \Throwable $error ) {
        // Never log request details or interrupt sign-in if a dependency changes.
        error_log( 'World Shading: Google email verification integration unavailable.' );
    }
}
add_action( 'set_logged_in_cookie', __NAMESPACE__ . '\confirm_on_login', 10, 4 );

