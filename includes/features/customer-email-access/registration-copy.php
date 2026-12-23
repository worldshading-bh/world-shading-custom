<?php
namespace WorldShading\Custom\CustomerEmailAccess;

defined( 'ABSPATH' ) || exit;

function copy_for_locale( $english, $arabic ) {
    return strpos( get_locale(), 'ar' ) === 0 ? $arabic : $english;
}

function storefront_copy( $translation, $source ) {
    switch ( $source ) {
        case 'A link to set a new password will be sent to your email address.':
            return copy_for_locale( 'We’ll email you a link to verify your address and choose your password.', 'سنرسل إليك رابطًا عبر البريد الإلكتروني لتأكيد عنوانك واختيار كلمة المرور.' );
        case 'Your account was created successfully and a password has been sent to your email address.':
            return copy_for_locale( 'Check your inbox for an email from World Shading. Follow the link to choose your password and finish setting up your account.', 'تحقّق من بريدك الوارد بحثًا عن رسالة من وورلد شيدينغ. اتبع الرابط لاختيار كلمة المرور وإكمال إعداد حسابك.' );
        case 'Reset password':
            if ( isset( $_GET['ws-registration'] ) && 'resend' === $_GET['ws-registration'] ) {
                return copy_for_locale( 'Send setup link', 'إرسال رابط الإعداد' );
            }
    }
    return $translation;
}
add_filter( 'gettext_woocommerce', __NAMESPACE__ . '\storefront_copy', 20, 2 );

add_filter( 'woocommerce_lost_password_message', function ( $message ) {
    if ( isset( $_GET['ws-registration'] ) && 'resend' === $_GET['ws-registration'] ) {
        return copy_for_locale( 'Enter the email address you registered with to request a fresh setup link.', 'أدخل البريد الإلكتروني الذي سجّلت به لطلب رابط إعداد جديد.' );
    }
    return $message;
} );

function setup_subject( $subject, $user ) {
    return $user instanceof \WP_User && pending( $user->ID )
        ? copy_for_locale( 'Finish setting up your World Shading account', 'أكمل إعداد حسابك في وورلد شيدينغ' )
        : $subject;
}

function setup_heading( $heading, $user ) {
    return $user instanceof \WP_User && pending( $user->ID )
        ? copy_for_locale( 'Welcome to World Shading', 'مرحبًا بك في وورلد شيدينغ' )
        : $heading;
}

foreach ( array( 'customer_new_account', 'customer_reset_password' ) as $notification ) {
    add_filter( 'woocommerce_email_subject_' . $notification, __NAMESPACE__ . '\setup_subject', 20, 2 );
    add_filter( 'woocommerce_email_heading_' . $notification, __NAMESPACE__ . '\setup_heading', 20, 2 );
}

add_filter( 'wc_get_template', function ( $template, $name, $args ) {
    if ( in_array( $name, array( 'emails/customer-new-account.php', 'emails/plain/customer-new-account.php',
        'emails/customer-reset-password.php', 'emails/plain/customer-reset-password.php' ), true )
        && isset( $args['email']->object->ID ) && pending( $args['email']->object->ID ) ) {
        return __DIR__ . '/setup-email.php';
    }
    return $template;
}, 20, 3 );
