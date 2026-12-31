<?php
namespace WorldShading\Enquiries;
defined( 'ABSPATH' ) || exit;

add_action( 'woocommerce_product_after_variable_attributes', function ( $index, $data, $post ) {
	printf( '<p class="form-row form-row-full"><input type="hidden" name="wsc_enquiry_variation_editor[%1$d]" value="1"><label><input type="checkbox" name="wsc_enquiry_variation[%1$d]" value="yes" %2$s> %3$s</label></p>',
		(int) $index, checked( 'yes', get_post_meta( $post->ID, META, true ), false ), esc_html__( 'Enquiry only for this variation', DOMAIN ) );
}, 10, 3 );
add_action( 'woocommerce_admin_process_variation_object', function ( $variation, $index ) {
	if ( isset( $_POST['wsc_enquiry_variation_editor'][ $index ] ) ) {
		$variation->update_meta_data( META, isset( $_POST['wsc_enquiry_variation'][ $index ] ) ? 'yes' : 'no' );
	}
}, 10, 2 );

function has_enquiry_variations( $parent ) {
	global $wpdb;
	return $parent && $parent->is_type( 'variable' ) && $wpdb->get_var( $wpdb->prepare(
		"SELECT 1 FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON m.post_id=p.ID
		WHERE p.post_parent=%d AND p.post_type='product_variation' AND p.post_status='publish'
		AND ((m.meta_key=%s AND m.meta_value='yes') OR (m.meta_key='_stock_status' AND m.meta_value='outofstock')) LIMIT 1", $parent->get_id(), META ) );
}
// The inline variation list omits sold-out options when catalogue stock hiding is enabled.
add_filter( 'woocommerce_ajax_variation_threshold', function ( $limit, $parent ) {
	if ( 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' ) && ( enabled( $parent ) || has_enquiry_variations( $parent ) ) ) {
		return 0;
	}
	return $limit;
}, 999, 2 );

add_filter( 'woocommerce_variation_is_visible', function ( $visible, $id, $parent, $variation ) {
	return $visible || ( 'publish' === $variation->get_status() && enabled( $variation ) );
}, 10, 4 );
add_filter( 'woocommerce_available_variation', function ( $data, $parent, $variation ) {
	if ( 'publish' === $variation->get_status() && enabled( $variation ) ) {
		$data['wsc_enquiry'] = true;
		// Enquiry-only is a sales policy, not evidence that the option sold out.
		$data['wsc_sold_out'] = 'outofstock' === $variation->get_stock_status() && ! manually_enabled( $variation );
	}
	if ( manually_enabled( $variation ) ) {
		$data['price_html'] = '';
		$data['availability_html'] = '';
	}
	return $data;
}, 999, 3 );
add_filter( 'woocommerce_variation_prices_price', function ( $price, $variation ) {
	return manually_enabled( $variation ) ? '' : $price;
}, 999, 2 );
add_action( 'woocommerce_after_add_to_cart_form', function () {
	global $product;
	if ( $product && $product->is_type( 'variable' ) && ( enabled( $product ) || has_enquiry_variations( $product ) ) ) {
		$mixed = true;
		include __DIR__ . '/form.php';
	}
} );
