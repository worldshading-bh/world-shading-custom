<?php

namespace WorldShading\Enquiries;

defined( 'ABSPATH' ) || exit;

global $product;

// Quick-view fragments may be injected after footer scripts have already run.

if ( wp_doing_ajax() && ! wp_script_is( 'wsc-enquiry', 'done' ) ) {

	printf( '<a class="button" href="%s">%s</a>', esc_url( $product->get_permalink() ), esc_html__( 'Choose options and enquire', DOMAIN ) );

	return;

}

wp_enqueue_style( 'wsc-enquiry', plugins_url( 'enquiry.css', __FILE__ ), array(), '1.17.0' );

wp_enqueue_script( 'wsc-enquiry', plugins_url( 'enquiry.js', __FILE__ ), array( 'jquery' ), '1.17.0', true );

wp_localize_script( 'wsc-enquiry', 'wscEnquiryText', array(

	'send' => __( 'Send enquiry', DOMAIN ), 'code' => __( 'Send code', DOMAIN ),

	'verify' => __( 'Verify & send enquiry', DOMAIN ), 'sent' => __( 'Check your email for the verification code.', DOMAIN ),

	'saved' => __( 'Enquiry received. Your reference is #%s.', DOMAIN ),

	'error' => __( 'Unable to complete the request. Please try again.', DOMAIN ),

) );

?>

<form class="wsc-enquiry" <?php if ( ! empty( $mixed ) ) { echo 'data-mixed hidden'; } ?> data-product="<?php echo esc_attr( $product->get_id() ); ?>" action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" method="post">

	<?php foreach ( $product->is_type( 'variable' ) ? $product->get_variation_attributes() : array() as $name => $choices ) : ?>

	<?php if ( ! empty( $mixed ) ) : ?>

	<input type="hidden" name="options[<?php echo esc_attr( wc_variation_attribute_name( $name ) ); ?>]">

	<?php continue; endif; ?>

	<p><label><?php echo esc_html( wc_attribute_label( $name, $product ) ); ?>

		<select name="options[<?php echo esc_attr( wc_variation_attribute_name( $name ) ); ?>]" required>

			<option value=""><?php esc_html_e( 'Choose an option', DOMAIN ); ?></option>

			<?php foreach ( $choices as $choice ) : ?>

				<option value="<?php echo esc_attr( $choice ); ?>" <?php selected( $product->get_variation_default_attribute( $name ), $choice ); ?>><?php echo esc_html( option_label( $name, $choice ) ); ?></option>

			<?php endforeach; ?>

		</select>

	</label></p>

	<?php endforeach; ?>

	<p hidden data-email><label><?php esc_html_e( 'Email address', DOMAIN ); ?> <input name="email" type="email" maxlength="254" autocomplete="email" disabled required></label></p>

	<p hidden data-code><label><?php esc_html_e( 'Verification code', DOMAIN ); ?> <input name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" disabled required></label></p>

	<div class="wsc-enquiry-actions">
		<?php woocommerce_quantity_input( array(
			'input_name' => 'quantity', 'input_value' => 1, 'min_value' => 1,
			'max_value' => 2147483647, 'step' => 1, 'readonly' => false,
		), $product ); ?>
	<button type="submit" class="single_add_to_cart_button button alt" disabled><?php esc_html_e( 'Send enquiry', DOMAIN ); ?></button>

	</div>
	<button type="button" data-resend hidden><?php esc_html_e( 'Request another code', DOMAIN ); ?></button>

	<span role="status" aria-live="polite"></span>

	<noscript><?php esc_html_e( 'Enable JavaScript to send an enquiry.', DOMAIN ); ?></noscript>

</form>



