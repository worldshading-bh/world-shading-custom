<?php
/** Attribute-level defaults for the native WoodMart variable product form. */
namespace WorldShading\AttributeSwatches;

defined( 'ABSPATH' ) || exit;

function style( $id, $slug ) {
	return get_option( 'wsc_attribute_swatch_' . $id, 'size' === $slug ? 'text' : 'term' );
}

function field( $edit ) {
	$id = $edit ? absint( $_GET['edit'] ?? 0 ) : 0;
	$attribute = $id ? wc_get_attribute( $id ) : null;
	$current = $attribute ? style( $id, wc_attribute_taxonomy_slug( $attribute->slug ) ) : 'term';
	$label = '<label for="wsc-attribute-swatch">' . esc_html__( 'Default swatch type', 'world-shading-custom' ) . '</label>';
	echo $edit ? '<tr class="form-field"><td colspan="2">' : '<div class="form-field">';
	echo '<div style="max-width:100%;min-width:0">';
	echo '<div>' . $label . '</div>';
	wp_nonce_field( 'wsc_attribute_swatch_' . $id, 'wsc_swatch_default_nonce', false );
	echo '<select id="wsc-attribute-swatch" name="wsc_attribute_swatch" style="box-sizing:border-box;width:100%;min-width:0;max-width:100%">';
	foreach ( array(
		'term'  => __( 'Use term swatch settings', 'world-shading-custom' ),
		'text'  => __( 'Text swatch', 'world-shading-custom' ),
		'color' => __( 'Color swatch', 'world-shading-custom' ),
		'image' => __( 'Image swatch', 'world-shading-custom' ),
	) as $key => $name ) {
		echo '<option value="' . esc_attr( $key ) . '" ' . selected( $key, $current, false ) . '>' . esc_html( $name ) . '</option>';
	}
	echo '</select><p class="description">' . esc_html__( 'Applies to existing and new values on product forms. Color and image swatches use the color or image assigned to each term. Product variation image overrides take priority.', 'world-shading-custom' ) . '</p>';
	echo '</div>';
	echo $edit ? '</td></tr>' : '</div>';
}

function save( $id, $nonce_id ) {
	$value = $_POST['wsc_attribute_swatch'] ?? '';
	$nonce = $_POST['wsc_swatch_default_nonce'] ?? '';
	if ( current_user_can( 'manage_product_terms' ) && is_string( $nonce ) && wp_verify_nonce( $nonce, 'wsc_attribute_swatch_' . $nonce_id )
		&& in_array( $value, array( 'term', 'text', 'color', 'image' ), true ) ) {
		update_option( 'wsc_attribute_swatch_' . $id, $value, false );
	}
}

// Called inside WoodMart's native variation template, after the product image override.
function metadata( $value, $term_id, $key, $single ) {
	if ( null !== $value || ! in_array( $key, array( 'not_dropdown', 'color', 'image' ), true ) ) {
		return $value;
	}
	$term = get_term( $term_id );
	if ( ! $term instanceof \WP_Term || ! taxonomy_is_product_attribute( $term->taxonomy ) ) {
		return $value;
	}
	$id = wc_attribute_taxonomy_id_by_name( $term->taxonomy );
	$style = style( $id, wc_attribute_taxonomy_slug( $term->taxonomy ) );
	if ( 'term' === $style || $style === $key ) {
		return $value;
	}
	// A label is also the fallback for a missing term color or image.
	$result = 'not_dropdown' === $key ? 'on' : '';
	return array( $result );
}

add_action( 'woocommerce_after_edit_attribute_fields', static function () { field( true ); } );
add_action( 'woocommerce_after_add_attribute_fields', static function () { field( false ); } );
add_action( 'woocommerce_attribute_added', static function ( $id ) { save( $id, 0 ); } );
add_action( 'woocommerce_attribute_updated', static function ( $id ) { save( $id, $id ); } );
add_action( 'woocommerce_attribute_deleted', static function ( $id ) { delete_option( 'wsc_attribute_swatch_' . $id ); } );
