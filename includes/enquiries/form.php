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

wp_enqueue_style( 'wsc-enquiry', plugins_url( 'enquiry.css', __FILE__ ), array(), '1.18.24' );

wp_enqueue_script( 'wsc-enquiry', plugins_url( 'enquiry.js', __FILE__ ), array( 'jquery' ), '1.18.24', true );

wp_localize_script( 'wsc-enquiry', 'wscEnquiryText', array(

	'send' => __( 'Send enquiry', DOMAIN ), 'code' => __( 'Send code', DOMAIN ),

	'verify' => __( 'Verify & send enquiry', DOMAIN ), 'sent' => __( 'Check your email for the verification code.', DOMAIN ),

	'saved' => __( 'Enquiry received. Your reference is %s.', DOMAIN ),

	'sending' => __( 'Sending enquiry...', DOMAIN ), 'sendingCode' => __( 'Sending code...', DOMAIN ),
	'error' => __( 'Unable to complete the request. Please try again.', DOMAIN ),

) );

?>

<form class="wsc-enquiry" <?php if ( ! empty( $mixed ) ) { echo 'data-mixed hidden'; } ?> data-product="<?php echo esc_attr( $product->get_id() ); ?>" action="<?php echo esc_url( \WC_AJAX::get_endpoint( 'wsc_enquiry' ) ); ?>" method="post">

	<?php foreach ( $product->is_type( 'variable' ) ? $product->get_variation_attributes() : array() as $name => $choices ) : ?>

	<?php if ( ! empty( $mixed ) ) : ?>

	<input type="hidden" name="options[<?php echo esc_attr( wc_variation_attribute_name( $name ) ); ?>]">

	<?php continue; endif; ?>

    <?php if ( in_array( $name, (array) $product->get_meta( \WSC_Variation_Image_Swatches::SETTINGS ), true ) ) :
        $images = (array) $product->get_meta( \WSC_Variation_Image_Swatches::MAP );
        $default = $product->get_variation_default_attribute( $name );
        if ( function_exists( 'woodmart_enqueue_inline_style' ) ) {
            woodmart_enqueue_inline_style( 'woo-mod-swatches-base' );
            woodmart_enqueue_inline_style( 'woo-mod-swatches-style-4' );
        }
        ?>
        <div><strong><?php echo esc_html( wc_attribute_label( $name, $product ) ); ?></strong></div>
        <div class="wd-swatches-product wd-swatches-single wd-bg-style-4 wd-text-style-4 wd-dis-style-3 wd-size-large wd-shape-rounded" role="radiogroup" aria-label="<?php echo esc_attr( wc_attribute_label( $name, $product ) ); ?>">
        <?php foreach ( $choices as $choice ) :
            $term = get_term_by( 'slug', $choice, $name );
            $image_id = $term ? ( $images[ $term->term_id ] ?? get_term_meta( $term->term_id, 'image', true ) ) : 0;
            $label = option_label( $name, $choice );
            $image_id = is_array( $image_id ) ? ( $image_id['id'] ?? 0 ) : $image_id;
            $image = $image_id ? wp_get_attachment_image( (int) $image_id, 'woocommerce_thumbnail', false, array( 'alt' => $label ) ) : '';
            ?>
            <label style="margin:0" class="wd-swatch <?php echo $image ? 'wd-bg' : 'wd-text'; ?><?php echo $default === $choice ? ' wd-active' : ''; ?>" title="<?php echo esc_attr( $label ); ?>">
                <input type="radio" class="screen-reader-text" required name="options[<?php echo esc_attr( wc_variation_attribute_name( $name ) ); ?>]" value="<?php echo esc_attr( $choice ); ?>" aria-label="<?php echo esc_attr( $label ); ?>" <?php checked( $default, $choice ); ?>>
                <?php if ( $image ) : ?><span class="wd-swatch-bg"><?php echo $image; ?></span><?php endif; ?>
                <span class="wd-swatch-text"><?php echo esc_html( $label ); ?></span>
            </label>
        <?php endforeach; ?>
        </div>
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

	<div class="wsc-enquiry-actions">
		<?php woocommerce_quantity_input( array(
			'input_name' => 'quantity', 'input_value' => 1, 'min_value' => 1,
			'max_value' => 2147483647, 'step' => 1, 'readonly' => false,
		), $product ); ?>
	<button type="button" data-open-enquiry class="single_add_to_cart_button button alt" disabled><svg aria-hidden="true" focusable="false" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"><path d="M21 11.5a8.5 8.5 0 0 1-8.5 8.5H9l-5.5 2 1.3-5A8.5 8.5 0 1 1 21 11.5Z"/><path d="M8 10h8M8 14h5"/></svg> <span data-label><?php esc_html_e( 'Send enquiry', DOMAIN ); ?></span></button>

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



