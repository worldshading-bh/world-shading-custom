<?php

namespace WorldShading\Enquiries;

defined( 'ABSPATH' ) || exit;

if ( ! isset( $product ) ) {
	global $product;
}

// Quick-view fragments may be injected after footer scripts have already run.

if ( wp_doing_ajax() && ! wp_script_is( 'wsc-enquiry', 'done' ) ) {

	printf( '<a class="button" href="%s">%s</a>', esc_url( $product->get_permalink() ), esc_html__( 'Choose options and enquire', DOMAIN ) );

	return;

}

wp_enqueue_style( 'wsc-enquiry', plugins_url( 'enquiry.css', __FILE__ ), array(), '1.18.29' );

wp_enqueue_script( 'wsc-enquiry', plugins_url( 'enquiry.js', __FILE__ ), array( 'jquery' ), '1.18.35', true );

wp_localize_script( 'wsc-enquiry', 'wscEnquiryText', array(

	'send' => __( 'Send enquiry', DOMAIN ), 'code' => __( 'Send code', DOMAIN ),

	'verify' => __( 'Verify & send enquiry', DOMAIN ), 'sent' => __( 'Check your email for the verification code.', DOMAIN ),

	'saved' => __( 'Enquiry received. Your reference is %s.', DOMAIN ),

	'sending' => __( 'Sending enquiry...', DOMAIN ), 'sendingCode' => __( 'Sending code...', DOMAIN ),
	'error' => __( 'Unable to complete the request. Please try again.', DOMAIN ),

) );

?>

<form class="wsc-enquiry" <?php if ( ! empty( $mixed ) ) { echo enabled( $product ) ? 'data-native-enquiry data-whole-variable hidden' : 'data-native-enquiry hidden'; } ?> data-product="<?php echo esc_attr( $product->get_id() ); ?>" action="<?php echo esc_url( \WC_AJAX::get_endpoint( 'wsc_enquiry' ) ); ?>" method="post">

	<?php foreach ( $product->is_type( 'variable' ) ? $product->get_variation_attributes() : array() as $name => $choices ) : ?>

	<input type="hidden" name="options[<?php echo esc_attr( wc_variation_attribute_name( $name ) ); ?>]">
	<?php endforeach; ?>

	<?php if ( ! empty( $mixed ) ) : ?>
		<p class="stock out-of-stock" data-wsc-sold-out aria-live="polite" hidden><?php esc_html_e( 'Sold out', DOMAIN ); ?></p>
	<?php elseif ( $product->is_type( 'simple' ) && is_product() && get_queried_object_id() === $product->get_id()
		&& 'outofstock' === $product->get_stock_status() && ! manually_enabled( $product ) ) : ?>
		<p class="stock out-of-stock"><?php esc_html_e( 'Sold out', DOMAIN ); ?></p>
	<?php endif; ?>
	<div class="wsc-enquiry-actions">
		<?php woocommerce_quantity_input( array(
			'input_name' => 'quantity', 'input_value' => 1, 'min_value' => 1,
			'max_value' => 2147483647, 'step' => 1, 'readonly' => false,
		), $product ); ?>
	<button type="button" data-open-enquiry class="single_add_to_cart_button button alt" disabled><?php echo enquiry_icon(); ?> <span data-label><?php esc_html_e( 'Send enquiry', DOMAIN ); ?></span></button>

	</div>
	<span role="status" aria-live="polite" tabindex="-1"></span>
	<dialog class="wsc-enquiry-confirmation" data-review aria-label="<?php esc_attr_e( 'Your enquiry', DOMAIN ); ?>">
		<h2><?php esc_html_e( 'Your enquiry', DOMAIN ); ?></h2>
		<dl class="wsc-enquiry-preview">
			<dt><?php esc_html_e( 'Product', DOMAIN ); ?></dt>
			<dd><?php echo esc_html( $product->get_name() ); ?></dd>
			<?php foreach ( $product->is_type( 'variable' ) ? array_keys( $product->get_variation_attributes() ) : array() as $name ) : ?>
				<dt><?php echo esc_html( wc_attribute_label( $name, $product ) ); ?></dt>
				<dd data-preview-option="<?php echo esc_attr( wc_variation_attribute_name( $name ) ); ?>"></dd>
			<?php endforeach; ?>
			<dt><?php esc_html_e( 'Quantity', DOMAIN ); ?></dt>
			<dd data-preview-quantity></dd>
		</dl>
	<p><label><?php esc_html_e( 'Additional notes (optional)', DOMAIN ); ?>
		<textarea name="customer_note" rows="3" maxlength="2000" placeholder="<?php esc_attr_e( 'For example, dimensions or a preferred delivery date.', DOMAIN ); ?>"></textarea>
	</label></p>

	<p hidden data-email><label><?php esc_html_e( 'Email address', DOMAIN ); ?> <input name="email" type="email" maxlength="254" autocomplete="email" disabled required></label><br><small><?php esc_html_e( 'We will email you a verification code.', DOMAIN ); ?></small></p>

	<p hidden data-code><label><?php esc_html_e( 'Verification code', DOMAIN ); ?> <input name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" disabled required></label></p>

		<button type="submit" class="button btn-color-primary" data-label><?php esc_html_e( 'Send enquiry', DOMAIN ); ?></button>
		<button type="button" class="button" data-cancel><?php esc_html_e( 'Cancel', DOMAIN ); ?></button>
		<button type="button" data-resend hidden><?php esc_html_e( 'Request another code', DOMAIN ); ?></button>
		<span role="status" aria-live="polite"></span>
	</dialog>
	<template data-confirmation>
		<dialog class="wsc-enquiry-confirmation" aria-label="<?php esc_attr_e( 'Enquiry received', DOMAIN ); ?>">
			<h2><?php esc_html_e( 'Enquiry received', DOMAIN ); ?></h2>
			<p><?php esc_html_e( 'Thank you. Our team will get back to you by email about pricing and availability.', DOMAIN ); ?></p>
			<p><?php esc_html_e( 'Your reference', DOMAIN ); ?> <strong data-reference></strong></p>
			<button type="button" class="button alt" autofocus><?php esc_html_e( 'Done', DOMAIN ); ?></button>
		</dialog>
	</template>

	<noscript><?php esc_html_e( 'Enable JavaScript to send an enquiry.', DOMAIN ); ?></noscript>

</form>



