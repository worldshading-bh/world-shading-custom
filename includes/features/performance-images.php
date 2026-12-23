<?php
/** Image delivery configuration; original media and attachment IDs remain intact. */
defined( 'ABSPATH' ) || exit;

// EWWW otherwise encodes PNG WebP copies losslessly, retaining multi-megabyte photos.
// Use its configured WebP quality for delivery copies; PNG originals stay unchanged.
if ( ! defined( 'EWWW_IMAGE_OPTIMIZER_LOSSY_PNG2WEBP' ) ) {
    define( 'EWWW_IMAGE_OPTIMIZER_LOSSY_PNG2WEBP', true );
}

/** Match gallery sources to the responsive product layout and defer other slides. */
function wsc_product_gallery_image_params( $attributes, $attachment_id, $image_size, $main_image ) {
    if ( ! function_exists( 'is_product' ) || ! is_product() ) {
        return $attributes;
    }
    $attributes['sizes'] = '(max-width: 767px) 100vw, (max-width: 1024px) 60vw, 40vw';
    if ( ! $main_image ) {
        $attributes['loading'] = 'lazy';
        $attributes['decoding'] = 'async';
        unset( $attributes['fetchpriority'] );
    }
    return $attributes;
}
add_filter( 'woocommerce_gallery_image_html_attachment_image_params', 'wsc_product_gallery_image_params', 20, 4 );

/** WoodMart builds its own gallery parameters instead of the WooCommerce hook. */
function wsc_woodmart_gallery_image_attributes( $attributes, $attachment, $size ) {
    if ( empty( $attributes['data-large_image'] ) ) {
        return $attributes;
    }
    $main_image = isset( $attributes['class'] ) && false !== strpos( $attributes['class'], 'wp-post-image' );
    return wsc_product_gallery_image_params( $attributes, $attachment->ID, $size, $main_image );
}
add_filter( 'wp_get_attachment_image_attributes', 'wsc_woodmart_gallery_image_attributes', 30, 3 );

/** Product galleries already use native loading; avoid a second JS image observer.
 * EWWW constructs its parser on init, before WooCommerce query conditionals work.
 * Match the store's canonical English/Arabic product paths at that early hook.
 */
function wsc_product_ewww_lazy_loading( $enabled, $uri ) {
    $path = parse_url( (string) $uri, PHP_URL_PATH );
    if ( is_string( $path ) && preg_match( '~^/(?:ar/)?product/[^/]+/?$~D', $path ) ) {
        return false;
    }
    return $enabled;
}
add_filter( 'eio_do_lazyload', 'wsc_product_ewww_lazy_loading', 20, 2 );

/** Discover the rendered gallery cover from the document head, before WebP JS. */
function wsc_product_image_preload( $resources ) {
    if ( ! function_exists( 'is_product' ) || ! is_product() || ! function_exists( 'wc_get_product' ) ) {
        return $resources;
    }
    $product = wc_get_product( get_queried_object_id() );
    if ( ! $product || ! $product->get_image_id() ) {
        return $resources;
    }
    // get_image_id() intentionally honors the published layout's gallery-cover filter.
    $id = $product->get_image_id();
    $image = wp_get_attachment_image_src( $id, 'woocommerce_single' );
    if ( ! $image ) {
        return $resources;
    }
    $url = $image[0];
    $srcset = wp_get_attachment_image_srcset( $id, 'woocommerce_single' );
    $is_webp = false;
    global $eio_js_webp;
    if ( is_object( $eio_js_webp ) && is_callable( array( $eio_js_webp, 'filter_image_url' ) ) && is_callable( array( $eio_js_webp, 'srcset_replace' ) ) ) {
        $webp_url = $eio_js_webp->filter_image_url( $url );
        // EWWW only rewrites an image's srcset when its main src has a WebP copy.
        if ( $webp_url && $webp_url !== $url ) {
            $webp_srcset = $srcset ? $eio_js_webp->srcset_replace( $srcset ) : false;
            $is_webp = true;
            $url = $webp_url;
            $srcset = $webp_srcset ? $webp_srcset : $srcset;
        }
    }
    foreach ( $resources as $resource ) {
        if ( isset( $resource['href'] ) && $resource['href'] === $url ) {
            return $resources;
        }
    }
    $preload = array( 'href' => $url, 'as' => 'image' );
    if ( $srcset ) {
        $preload['imagesrcset'] = $srcset;
        $preload['imagesizes'] = '(max-width: 767px) 100vw, (max-width: 1024px) 60vw, 40vw';
    }
    if ( $is_webp ) {
        // Older browsers skip this hint and retain EWWW's original-format fallback.
        $preload['type'] = 'image/webp';
    }
    $resources[] = $preload;
    return $resources;
}
add_filter( 'wp_preload_resources', 'wsc_product_image_preload', 20 );

/** The native EWWW inline-variation helper does not cover AJAX-loaded variations. */
add_action( 'wp_enqueue_scripts', static function () {
    if ( ! function_exists( 'is_product' ) || ! is_product() || ! function_exists( 'ewww_image_optimizer_webp_available' ) ) {
        return;
    }
    $file = dirname( __DIR__, 2 ) . '/assets/js/performance-variation-images.js';
    if ( is_readable( $file ) ) {
        wp_add_inline_script( 'wc-add-to-cart-variation', file_get_contents( $file ), 'before' );
    }
}, 100 );
