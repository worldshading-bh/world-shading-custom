<?php
namespace WorldShading\Custom\CustomerEmailAccess;

defined( 'ABSPATH' ) || exit;

$url = $set_password_url ?? add_query_arg(
    array( 'key' => $reset_key, 'id' => $user_id, 'login' => rawurlencode( $user_login ) ),
    wc_get_account_endpoint_url( 'lost-password' )
);
$intro = copy_for_locale( 'Choose a password to finish setting up your account. This confirms your email address so you can sign in and follow your orders.', 'اختر كلمة مرور لإكمال إعداد حسابك. بهذه الخطوة تؤكّد بريدك الإلكتروني لتتمكّن من تسجيل الدخول ومتابعة طلباتك.' );
$button = copy_for_locale( 'Set my password', 'تعيين كلمة المرور' );
$note = copy_for_locale( 'If you didn’t request this account, you can ignore this email.', 'إذا لم تطلب إنشاء هذا الحساب، يمكنك تجاهل هذه الرسالة.' );
if ( $plain_text ) {
    echo wp_strip_all_tags( $email_heading . "\n\n" . $intro . "\n\n" . $button . "\n" . esc_url_raw( $url ) . "\n\n" . $note . "\n" );
    return;
}
do_action( 'woocommerce_email_header', $email_heading, $email );
?>
<p style="margin:0 0 24px;font-size:16px;line-height:1.6"><?php echo esc_html( $intro ); ?></p>
<table role="presentation" border="0" cellpadding="0" cellspacing="0"><tr>
<td bgcolor="#222457" style="border-radius:5px;mso-padding-alt:13px 24px">
<a href="<?php echo esc_url( $url ); ?>" style="background:#222457;color:#ffffff;display:inline-block;padding:13px 24px;border-radius:5px;font-size:16px;font-weight:bold;text-decoration:none"><?php echo esc_html( $button ); ?></a>
</td></tr></table>
<p style="margin:28px 0 0;color:#565866;font-size:13px;line-height:1.5"><?php echo esc_html( $note ); ?></p>
<?php do_action( 'woocommerce_email_footer', $email );
