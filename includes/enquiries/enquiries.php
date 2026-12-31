<?php
namespace WorldShading\Enquiries;
defined( 'ABSPATH' ) || exit;

const META = '_wsc_enquiry_only';
const DOMAIN = 'world-shading-custom';

require_once __DIR__ . '/storage.php';
require_once __DIR__ . '/submission.php';
require_once __DIR__ . '/admin.php';
require_once __DIR__ . '/account.php';

/** Shared artwork for product actions and the My Account mask. */
function enquiry_icon( $compact_only = false ) {
	$style = $compact_only ? ' style="display:none"' : '';
	return '<svg xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"' . $style . '>'
		. '<path d="M21.5 11.5a9.5 9.5 0 0 1-9.5 9.5 10 10 0 0 1-4.25-.98L2.5 21.5l1.46-5.08A9.5 9.5 0 1 1 21.5 11.5Z"/>'
		. '<path d="M9.4 9a2.65 2.65 0 0 1 5.2.65c0 2.05-2.6 2.12-2.6 3.8"/>'
		. '<circle cx="12" cy="16.5" r="1.05" fill="currentColor" stroke="none"/></svg>';
}

function manually_enabled( $product ) {
	if ( ! $product instanceof \WC_Product ) {
		return false;
	}
	if ( 'yes' === $product->get_meta( META, true ) ) {
		return true;
	}
	$id = $product->is_type( 'variation' ) ? $product->get_parent_id() : $product->get_id();
	return 'yes' === get_post_meta( $id, META, true );
}

// Use WooCommerce's effective status, including the on-backorder state.
function enabled( $product ) {
	return $product instanceof \WC_Product && ( ! $product->is_in_stock() || manually_enabled( $product ) );
}

add_action( 'add_meta_boxes_product', function () {
	add_meta_box( 'wsc-enquiry-mode', __( 'Product enquiries', DOMAIN ), function ( $post ) {
		echo '<input type="hidden" name="wsc_enquiry_editor" value="1">';
		printf( '<label><input type="checkbox" name="%s" value="yes" %s> %s</label>',
			esc_attr( META ), checked( 'yes', get_post_meta( $post->ID, META, true ), false ), esc_html__( 'Enquiry only', DOMAIN ) );
		echo '<p>' . esc_html__( 'Accept enquiries for this product. Pricing and ERP mapping are optional.', DOMAIN ) . '</p>';
	}, 'product', 'side' );
} );
add_action( 'woocommerce_admin_process_product_object', function ( $product ) {
	if ( isset( $_POST['wsc_enquiry_editor'] ) ) {
		$product->update_meta_data( META, isset( $_POST[ META ] ) ? 'yes' : 'no' );
	}
} );

require_once __DIR__ . '/variations.php';

function purchasable( $value, $product ) {
	return enabled( $product ) ? false : $value;
}
add_filter( 'woocommerce_is_purchasable', __NAMESPACE__ . '\purchasable', 999, 2 );
add_filter( 'woocommerce_variation_is_purchasable', __NAMESPACE__ . '\purchasable', 999, 2 );
add_filter( 'woocommerce_add_to_cart_validation', function ( $valid, $id, $qty, $variation_id = 0 ) {
	if ( enabled( wc_get_product( $variation_id ?: $id ) ) ) {
		wc_add_notice( __( 'This product is available by enquiry.', DOMAIN ), 'error' );
		return false;
	}
	return $valid;
}, 999, 4 );
add_filter( 'woocommerce_get_price_html', function ( $html, $product ) {
	return manually_enabled( $product ) ? '' : $html;
}, 999, 2 );
add_filter( 'woocommerce_structured_data_product', function ( $data, $product ) {
	if ( manually_enabled( $product ) ) {
		unset( $data['offers'] );
	}
	return $data;
}, 999, 2 );
add_filter( 'woocommerce_loop_add_to_cart_link', function ( $link, $product ) {
	if ( ! enabled( $product ) ) {
		return $link;
	}
	$url = esc_url( $product->get_permalink() );
	$text = esc_html__( 'Enquire', DOMAIN );
	return sprintf(
		'<a class="button wsc-card-enquiry" href="%1$s" aria-label="%2$s">%4$s<span>%3$s</span></a>',
		$url, esc_attr( sprintf( __( 'Enquire about %s', DOMAIN ), $product->get_name() ) ), $text, enquiry_icon( true )
	);
}, 999, 2 );

// Keep the product layout's add-to-cart placement, including a WoodMart layout widget.
// WooCommerce can skip the grouped/external template before the template filter runs.
add_action( 'wp_loaded', function () {
	foreach ( array( 'grouped', 'external' ) as $type ) {
		$callback = 'woocommerce_' . $type . '_add_to_cart';
		$priority = has_action( $callback, $callback );
		if ( false !== $priority ) {
			remove_action( $callback, $callback, $priority );
			add_action( $callback, function () use ( $callback ) {
				global $product;
				if ( enabled( $product ) ) {
					include __DIR__ . '/form.php';
				} else {
					$callback();
				}
			}, $priority );
		}
	}
} );
add_filter( 'wc_get_template', function ( $path, $name ) {
	global $product;
	if ( in_array( $name, array( 'single-product/add-to-cart/simple.php',
		'single-product/add-to-cart/grouped.php', 'single-product/add-to-cart/external.php' ), true ) && enabled( $product ) ) {
		return __DIR__ . '/form.php';
	}
	return $path;
}, 999, 2 );

// WoodMart can finish the Elementor cart widget with just a stock notice,
// before WooCommerce asks for an add-to-cart template.
add_filter( 'elementor/widget/render_content', function ( $content, $widget ) {
	if ( 'wd_single_product_add_to_cart' !== $widget->get_name() || ! is_product()
		|| false !== strpos( $content, 'class="wsc-enquiry"' ) ) {
		return $content;
	}
	$product = wc_get_product( get_queried_object_id() );
	if ( ! $product || ! enabled( $product ) || 'publish' !== $product->get_status()
		|| post_password_required( $product->get_id() ) ) {
		return $content;
	}
	if ( $product->is_type( 'variable' ) && false !== strpos( $content, 'variations_form' ) ) {
		return $content;
	}
	ob_start();
	if ( $product->is_type( 'variable' ) ) {
		woocommerce_variable_add_to_cart();
	} else {
		include __DIR__ . '/form.php';
	}
	return $content . ob_get_clean();
}, 99, 2 );

function option_label( $key, $value ) {
	if ( taxonomy_exists( $key ) ) {
		$term = get_term_by( 'slug', $value, $key );
		if ( $term ) {
			return $term->name;
		}
	}
	return $value;
}

