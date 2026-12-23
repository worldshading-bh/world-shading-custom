<?php

defined( 'ABSPATH' ) || exit;

/**
 * Resolve missing product-category thumbnails on the storefront.
 */
function wsc_category_image_fallback( $value, $term_id, $meta_key ) {
    if ( null !== $value || 'thumbnail_id' !== $meta_key || is_admin() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
        return $value;
    }

    // Reading the full metadata map bypasses this key-specific fallback.
    $metadata = get_term_meta( $term_id );
    if ( (int) ( $metadata['thumbnail_id'][0] ?? 0 ) > 0 ) {
        return $value;
    }

    $category = get_term( $term_id, 'product_cat' );
    if ( ! $category instanceof WP_Term || ! $category->parent ) {
        return $value;
    }

    $parent_metadata = get_term_meta( $category->parent );
    $parent_image_id = (int) ( $parent_metadata['thumbnail_id'][0] ?? 0 );

    return $parent_image_id > 0 ? array( (string) $parent_image_id ) : $value;
}

add_filter( 'get_term_metadata', 'wsc_category_image_fallback', 10, 3 );
