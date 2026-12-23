<?php
namespace WorldShading\QuantityPerAdd;

defined( 'ABSPATH' ) || exit;

const LIMIT_META = '_wsc_max_qty_per_add';

function is_metre_variation( $product ) {
	return $product instanceof \WC_Product_Variation && 'meter' === strtolower( $product->get_attribute( 'pa_size' ) );
}

function quantity_limit( $product ) {
	static $limits;
	if ( ! $product instanceof \WC_Product || ! $product->is_type( array( 'simple', 'variation' ) ) ) {
		return 0;
	}
	$override = $product->get_meta( LIMIT_META, true, 'edit' );
	if ( '' !== $override ) {
		return (int) $override;
	}
	if ( ! is_metre_variation( $product ) ) {
		return 0;
	}
	$legacy = $product->get_meta( '_ws_max_cut_metres', true, 'edit' );
	if ( '' !== $legacy ) {
		return (int) $legacy;
	}
	$limits = $limits ?? require __DIR__ . '/fabric-roll-defaults.php';
	$rule = $limits[ $product->get_id() ] ?? null;
	return $rule && $rule[0] === $product->get_sku() ? $rule[1] : 0;
}

function render_limit( $product, $name, $wrapper ) {
	woocommerce_wp_text_input( array(
		'id'                => 'wsc_max_qty_' . $product->get_id(),
		'name'              => $name,
		'label'             => __( 'Max qty per add', 'world-shading-custom' ),
		'description'       => __( 'Maximum quantity for one cart line. Each separate addition creates a new line. For Meter items, enter whole metres. Leave blank for no limit.', 'world-shading-custom' ),
		'desc_tip'          => true,
		'wrapper_class'     => $wrapper,
		'type'              => 'number',
		'custom_attributes' => array( 'min' => '1', 'step' => '1' ),
		'value'             => quantity_limit( $product ) ?: '',
	) );
}

add_action( 'woocommerce_product_after_variable_attributes', function ( $loop, $data, $post ) {
	render_limit( wc_get_product( $post->ID ), 'wsc_max_qty[' . $loop . ']', 'form-row form-row-full' );
}, 10, 3 );

add_action( 'woocommerce_product_options_inventory_product_data', function () {
	global $product_object;
	if ( $product_object instanceof \WC_Product ) {
		render_limit( $product_object, 'wsc_simple_max_qty', 'show_if_simple' );
	}
} );

function save_limit( $product, $raw ) {
	$value = is_string( $raw ) ? trim( $raw ) : null;
	$limit = '' === $value ? 0 : filter_var( $value, FILTER_VALIDATE_INT, array( 'options' => array( 'min_range' => 1 ) ) );
	if ( false === $limit ) {
		\WC_Admin_Meta_Boxes::add_error( __( 'Max qty per add must be a positive whole number or blank.', 'world-shading-custom' ) );
		return;
	}
	if ( $limit !== quantity_limit( $product ) ) {
		$product->update_meta_data( LIMIT_META, (string) $limit );
	}
}

add_action( 'woocommerce_admin_process_variation_object', function ( $product, $loop ) {
	if ( isset( $_POST['wsc_max_qty'][ $loop ] ) ) {
		save_limit( $product, wp_unslash( $_POST['wsc_max_qty'][ $loop ] ) );
	}
}, 10, 2 );

add_action( 'woocommerce_admin_process_product_object', function ( $product ) {
	if ( $product->is_type( 'simple' ) && isset( $_POST['wsc_simple_max_qty'] ) ) {
		save_limit( $product, wp_unslash( $_POST['wsc_simple_max_qty'] ) );
	}
} );

function limited_max( $max, $limit ) {
	return $max > 0 ? min( $max, $limit ) : $limit;
}

function limit_message( $limit, $product ) {
	if ( ! is_metre_variation( $product ) ) {
		return sprintf( __( 'You can add up to %d at a time.', 'world-shading-custom' ), $limit );
	}
	return sprintf( __( 'Each cut can be up to %d m. Add another cut separately.', 'world-shading-custom' ), $limit );
}

add_filter( 'woocommerce_available_variation', function ( $data, $parent, $variation ) {
	if ( $limit = quantity_limit( $variation ) ) {
		$data['max_qty'] = limited_max( $data['max_qty'], $limit );
		$data['variation_description'] .= '<p>' . esc_html( limit_message( $limit, $variation ) ) . '</p>';
	}
	return $data;
}, 20, 3 );

add_filter( 'woocommerce_quantity_input_args', function ( $args, $product ) {
	if ( $limit = quantity_limit( $product ) ) {
		$args['max_value'] = limited_max( $args['max_value'], $limit );
	}
	return $args;
}, 20, 2 );

add_filter( 'woocommerce_store_api_product_quantity_maximum', function ( $max, $product ) {
	$limit = quantity_limit( $product );
	return $limit ? limited_max( $max, $limit ) : $max;
}, 20, 2 );

add_filter( 'woocommerce_add_cart_item_data', function ( $data, $product_id, $variation_id ) {
	if ( quantity_limit( wc_get_product( $variation_id ?: $product_id ) ) ) {
		$data['ws_cut_id'] = wp_generate_uuid4();
	}
	return $data;
}, 10, 3 );

add_filter( 'woocommerce_add_to_cart_validation', function ( $valid, $product_id, $quantity, $variation_id = 0 ) {
	$product = wc_get_product( $variation_id ?: $product_id );
	$limit = quantity_limit( $product );
	if ( $limit && $quantity > $limit ) {
		wc_add_notice( limit_message( $limit, $product ), 'error' );
		return false;
	}
	return $valid;
}, 10, 4 );

add_action( 'woocommerce_store_api_validate_add_to_cart', function ( $product, $request ) {
	$limit = quantity_limit( $product );
	if ( $limit && $request['quantity'] > $limit ) {
		throw new \Automattic\WooCommerce\StoreApi\Exceptions\RouteException( 'wsc_quantity_limit', limit_message( $limit, $product ), 400 );
	}
}, 10, 2 );

add_filter( 'woocommerce_update_cart_validation', function ( $valid, $key, $line, $quantity ) {
	$limit = quantity_limit( $line['data'] );
	if ( $limit && $quantity > $limit ) {
		wc_add_notice( limit_message( $limit, $line['data'] ), 'error' );
		return false;
	}
	return $valid;
}, 10, 4 );

// A shopper may return with a cart created before the pilot.
add_action( 'woocommerce_check_cart_items', function () {
	foreach ( WC()->cart->get_cart() as $line ) {
		$limit = quantity_limit( $line['data'] );
		if ( $limit && $line['quantity'] > $limit ) {
			wc_add_notice( limit_message( $limit, $line['data'] ), 'error' );
			break;
		}
	}
} );

add_filter( 'woocommerce_get_item_data', function ( $details, $line ) {
	if ( is_metre_variation( $line['data'] ) && quantity_limit( $line['data'] ) ) {
		$details[] = array( 'key' => __( 'Cut length', 'world-shading-custom' ), 'value' => $line['quantity'] . ' m' );
	}
	return $details;
}, 10, 2 );

add_action( 'woocommerce_checkout_create_order_line_item', function ( $item, $key, $line ) {
	if ( is_metre_variation( $line['data'] ) && quantity_limit( $line['data'] ) ) {
		$item->add_meta_data( 'Cut length', $line['quantity'] . ' m', true );
	}
}, 10, 3 );
